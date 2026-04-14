<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\ElectionModel;
use App\Models\Vote;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash; // ✅ ADD

class FingerprintLoginController extends Controller
{
    public function show()
    {
        return view('auth.voterLogin');
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_number' => ['required', 'string'],
        ]);

        $idNumber = trim((string) $request->id_number);

        // ✅ Reset attempts if ID changed
        $sessionId = (string) $request->session()->get('fp_login_id', '');
        if ($sessionId !== $idNumber) {
            $request->session()->put('fp_login_id', $idNumber);
            $request->session()->put('fp_fail_count', 0);
            $request->session()->put('fp_require_password', false);
        }

        $failCount       = (int) $request->session()->get('fp_fail_count', 0);
        $requirePassword = (bool) $request->session()->get('fp_require_password', false);

        // User must exist
        $user = User::where('username', $idNumber)->first();
        if (!$user) {
            return back()->withErrors(['id_number' => 'ID number not found.'])->withInput();
        }

        // Fingerprint enrollment check — skipped while sensor hardware is unavailable.
        // Re-enable when the physical sensor is connected:
        //
        // if ($user->fingerprint_template === null) {
        //     return back()->withErrors([
        //         'fingerprint' => 'No fingerprint enrolled for this ID. Please register fingerprint first.',
        //     ])->withInput();
        // }

        /**
         * ✅ If fingerprint already failed 3 times, require backup password
         */
        if ($requirePassword) {
            $request->validate([
                'input_password' => ['required', 'string'],
            ]);

            if (empty($user->input_password) || !Hash::check($request->input_password, $user->input_password)) {
                return back()->withErrors([
                    'input_password' => 'Incorrect backup password.',
                ])->withInput();
            }

            // ✅ Apply the SAME election/vote restrictions before login
            $gateError = $this->checkElectionGuards($user);
            if ($gateError) {
                return back()->withErrors(['fingerprint' => $gateError])->withInput();
            }

            // ✅ success → reset attempts and login
            $this->resetFpState($request);
            Auth::guard('voter')->login($user);
            $request->session()->regenerate();

            return redirect()->route('user.dashboard')
                ->with('success', 'Logged in successfully using backup password.');
        }

        // Verify that the AJAX fingerprint scan already passed
        $verifiedAt = $request->session()->pull('fp_ajax_verified_' . $idNumber);
        if (!$verifiedAt || (now()->timestamp - (int) $verifiedAt) > 120) {
            return back()->withErrors([
                'fingerprint' => 'Fingerprint verification required. Please scan your finger first.',
            ])->withInput();
        }

        $gateError = $this->checkElectionGuards($user);
        if ($gateError) {
            return back()->withErrors(['fingerprint' => $gateError])->withInput();
        }

        $this->resetFpState($request);
        Auth::guard('voter')->login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')->with('success', 'Logged in successfully using fingerprint.');
    }

    /**
     * AJAX — scan finger and verify against the given voter ID.
     * Called by the login page JS before form submission.
     */
    public function ajaxScanVerify(Request $request)
    {
        $request->validate(['id_number' => 'required|string']);

        $idNumber = trim((string) $request->id_number);

        $user = User::where('username', $idNumber)->first();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'ID number not found.'], 404);
        }

        $base = rtrim((string) config('services.fingerprint.url'), '/');
        if ($base === '') {
            return response()->json(['ok' => false, 'message' => 'Fingerprint service URL not configured.'], 500);
        }

        try {
            $resp = Http::withHeaders([
                'X-API-KEY' => config('services.fingerprint.key'),
                'Accept'    => 'application/json',
            ])->timeout(35)->post($base . '/verify');

            $data = $resp->json() ?? [];

            if (!$resp->ok() || empty($data['ok'])) {
                return response()->json([
                    'ok'      => false,
                    'message' => $data['error'] ?? $data['message'] ?? 'Fingerprint scan failed.',
                ], 422);
            }

            if (empty($data['matched'])) {
                return response()->json(['ok' => false, 'message' => 'Fingerprint did not match any record.'], 422);
            }

            $templateNo = isset($data['template_no']) ? (int) $data['template_no'] : null;

            if ($templateNo === null) {
                return response()->json(['ok' => false, 'message' => 'Sensor did not return a template number.'], 422);
            }

            if ((int) $user->fingerprint_template !== $templateNo) {
                return response()->json(['ok' => false, 'message' => 'Fingerprint does not match this voter ID.'], 422);
            }

            // Store verified state — consumed by store()
            $request->session()->put('fp_ajax_verified_' . $idNumber, now()->timestamp);

            return response()->json(['ok' => true, 'message' => 'Fingerprint verified.']);

        } catch (ConnectionException $e) {
            return response()->json(['ok' => false, 'message' => 'Cannot reach fingerprint service. Is it running on the Pi?'], 503);
        } catch (\Throwable $e) {
            Log::error('ajaxScanVerify error', ['error' => $e->getMessage()]);
            return response()->json(['ok' => false, 'message' => 'Unexpected error: ' . $e->getMessage()], 500);
        }
    }

    public function logoutvoter(Request $request)
    {
        Auth::guard('voter')->logout();

        // ✅ reset attempt state on logout
        $request->session()->forget(['fp_login_id', 'fp_fail_count', 'fp_require_password']);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome')->with('success', 'Logged out successfully.');
    }

    /**
     * ✅ increments fail count; after 3 failures -> require password
     */
    private function failFingerprint(Request $request, string $idNumber, string $msg)
    {
        $count = (int) $request->session()->get('fp_fail_count', 0);
        $count++;

        $request->session()->put('fp_login_id', $idNumber);
        $request->session()->put('fp_fail_count', $count);

        if ($count >= 3) {
            $request->session()->put('fp_require_password', true);
            return back()->withErrors([
                'fingerprint' => 'Fingerprint failed 3 times. Please enter your backup password below.',
            ])->withInput();
        }

        $remaining = 3 - $count;

        return back()->withErrors([
            'fingerprint' => $msg . " ({$remaining} attempt(s) left before backup password is required.)",
        ])->withInput();
    }

    private function resetFpState(Request $request)
    {
        $request->session()->forget(['fp_login_id', 'fp_fail_count', 'fp_require_password']);
    }

    /**
     * ✅ your existing election restrictions (reused by fingerprint + password login)
     */
    private function checkElectionGuards(User $user): ?string
    {
        // already voted in ongoing election
        $activeElections = $user->department
            ? ElectionModel::where('organization_name', $user->department)->where('status', 'ongoing')->get()
            : collect();

        foreach ($activeElections as $election) {
            $already = Vote::where('election_id', $election->id)->where('user_id', $user->id)->exists();
            if ($already) {
                return "You have already voted in the active election for your department ({$election->organization_name}).";
            }
        }

        // upcoming election blocks login (per your rule)
        $upcomingElections = $user->department
            ? ElectionModel::where('organization_name', $user->department)->where('status', 'upcoming')->get()
            : collect();

        if ($upcomingElections->isNotEmpty()) {
            return "Cannot login. There is an upcoming election for your department. Please try again after the election starts.";
        }

        // completed election blocks login (per your rule)
        $completedElections = $user->department
            ? ElectionModel::where('organization_name', $user->department)->where('status', 'completed')->get()
            : collect();

        if ($completedElections->isNotEmpty()) {
            return "Cannot login. The election for your department has ended.";
        }

        return null;
    }
}