<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\EnrolledStudent;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash; // ✅ ADD
use Illuminate\Support\Facades\DB;

class FingerprintRegisterController extends Controller
{
    public function show()
    {
        return view('auth.voterRegister');
    }

    /**
     * AJAX — trigger sensor enrollment (2 scans) before form submission.
     * Called by the register page JS when the user taps the sensor pad.
     */
    public function ajaxScanEnroll(Request $request)
    {
        $base = rtrim((string) config('services.fingerprint.url'), '/');
        if ($base === '') {
            return response()->json(['ok' => false, 'message' => 'Fingerprint service URL not configured.'], 500);
        }

        try {
            // Enrollment blocks for ~30 s (2 scans required by the sensor)
            $resp = Http::withHeaders([
                'X-API-KEY' => config('services.fingerprint.key'),
                'Accept'    => 'application/json',
            ])->timeout(70)->post($base . '/enroll');

            $data = $resp->json() ?? [];

            if (!$resp->ok() || empty($data['ok'])) {
                return response()->json([
                    'ok'      => false,
                    'message' => $data['error'] ?? $data['message'] ?? 'Enrollment failed.',
                ], 422);
            }

            $templateNo = isset($data['template_no']) ? (int) $data['template_no'] : null;
            if ($templateNo === null) {
                return response()->json(['ok' => false, 'message' => 'Sensor did not return a template number.'], 422);
            }

            // Store in session so store() can use it without re-scanning
            $request->session()->put('fp_enrolled_template', $templateNo);
            $request->session()->put('fp_enrolled_at', now()->timestamp);

            return response()->json(['ok' => true, 'template_no' => $templateNo, 'message' => 'Fingerprint enrolled.']);

        } catch (ConnectionException $e) {
            return response()->json(['ok' => false, 'message' => 'Cannot reach fingerprint service. Is it running on the Pi?'], 503);
        } catch (\Throwable $e) {
            Log::error('ajaxScanEnroll error', ['error' => $e->getMessage()]);
            return response()->json(['ok' => false, 'message' => 'Unexpected error: ' . $e->getMessage()], 500);
        }
    }

   public function store(Request $request)
{
    $request->validate([
        'id_number'         => ['required', 'string'],
        'organization_name' => ['required', 'string', 'max:255'],
        'input_password'    => ['required', 'string', 'min:4', 'max:50', 'confirmed'],
    ]);

    $idNumber = trim((string) $request->id_number);
    $orgName  = trim((string) $request->organization_name);
    $templateNo = null;
    $newlyCreatedTemplate = false;

    // ensure ID exists in enrolled_students
    $enrolled = EnrolledStudent::where('id_number', $idNumber)->first();
    if (!$enrolled) {
        return back()->withErrors([
            'id_number' => 'ID number not found in users table.'
        ])->withInput();
    }

    // DUPLICATION: already registered in users table
    $alreadyRegistered = User::where('username', $idNumber)->exists();
    if ($alreadyRegistered) {
        return back()->withErrors([
            'id_number' => 'This ID number is already registered. Please login instead.',
        ])->withInput();
    }

    // Use the template number stored by ajaxScanEnroll (real sensor scan done before this form submit)
    $enrolledAt  = (int) $request->session()->get('fp_enrolled_at', 0);
    $templateNo  = $request->session()->get('fp_enrolled_template');

    if (!$templateNo || (now()->timestamp - $enrolledAt) > 300) {
        return back()->withErrors([
            'fingerprint' => 'Fingerprint enrollment required. Please tap the sensor pad first.',
        ])->withInput();
    }

    $templateNo = (int) $templateNo;
    $request->session()->forget(['fp_enrolled_template', 'fp_enrolled_at']);

    DB::beginTransaction();
    try {
        EnrolledStudent::updateOrCreate(
            ['id_number' => $idNumber],
            ['fingerprint_template' => $templateNo, 'organization_name' => $orgName]
        );

        User::create([
            'id_number'            => $idNumber,
            'name'                 => $enrolled->name,
            'username'             => $idNumber,
            'email'                => $idNumber . '@pnc.edu.ph',
            'department'           => $orgName,
            'fingerprint_template' => $templateNo,
            'input_password'       => Hash::make($request->input_password),
            'password'             => bcrypt(Str::random(32)),
            'role'                 => 'user',
        ]);

        DB::commit();
    } catch (\Throwable $e) {
        DB::rollBack();
        return back()->withErrors(['fingerprint' => 'Registration failed: ' . $e->getMessage()])->withInput();
    }

    return redirect()->route('fingerprint.login')
        ->with('success', 'Voter registered successfully!');

    // ── SENSOR ENROLL (re-enable when hardware is ready) ─────────────────
    $base = rtrim(config('services.fingerprint.url'), '/');

    try {
        // 1) Enroll on sensor first
        $resp = Http::withHeaders([
                'X-API-KEY' => config('services.fingerprint.key'),
                'Accept' => 'application/json',
            ])
            ->timeout(30)
            ->connectTimeout(3)
            ->post($base . '/enroll');
    } catch (ConnectionException $e) {
        Log::error('Fingerprint enroll connection failed', [
            'error' => $e->getMessage(),
            'id_number' => $idNumber,
        ]);

        return back()->withErrors([
            'fingerprint' => 'Fingerprint service is unreachable. Please ensure the Python service is running. (' . $e->getMessage() . ')',
        ])->withInput();
    } catch (\Throwable $e) {
        Log::error('Fingerprint enroll unexpected error', [
            'error' => $e->getMessage(),
            'id_number' => $idNumber,
        ]);

        return back()->withErrors([
            'fingerprint' => 'Unexpected fingerprint enrollment error.',
        ])->withInput();
    }

    if (!$resp->ok()) {
        return back()->withErrors([
            'fingerprint' => 'Fingerprint service error: ' . $resp->body()
        ])->withInput();
    }

    $data = $resp->json();

    if (empty($data['ok'])) {
        return back()->withErrors([
            'fingerprint' => $data['error'] ?? 'Enrollment failed.'
        ])->withInput();
    }

    $templateNo = $data['template_no'] ?? null;
    if ($templateNo === null) {
        return back()->withErrors([
            'fingerprint' => 'No template number returned.'
        ])->withInput();
    }

    $templateNo = (int) $templateNo;

    // true only if this registration actually created a new template in the sensor
    $newlyCreatedTemplate = empty($data['already_enrolled']);

    // IMPORTANT: if sensor says this fingerprint already exists,
    // stop here and DO NOT save user / student / and DO NOT delete sensor template
    if (!empty($data['already_enrolled'])) {
        return back()->withErrors([
            'fingerprint' => 'This fingerprint is already registered to another account.',
        ])->withInput();
    }

    // Duplicate template check in users
    if (User::where('fingerprint_template', $templateNo)->exists()) {
        // cleanup only if this request created a new template
        if ($newlyCreatedTemplate) {
            $this->deleteTemplateFromSensor($templateNo);
        }

        return back()->withErrors([
            'fingerprint' => 'This fingerprint template is already linked to an existing user.',
        ])->withInput();
    }

    // If you really want to check another linked record, do it here
    if (User::where('fingerprint_template', $templateNo)
        ->where('username', '!=', $idNumber)
        ->exists()) {

        if ($newlyCreatedTemplate) {
            $this->deleteTemplateFromSensor($templateNo);
        }

        return back()->withErrors([
            'fingerprint' => 'This fingerprint template is already linked to another student record.',
        ])->withInput();
    }

    DB::beginTransaction();

    try {
        // save to enrolled_students
        // NOTE: if your real column is fingerprint_template_no, change this line accordingly
        EnrolledStudent::updateOrCreate(
            ['id_number' => $idNumber],
            ['fingerprint_template' => $templateNo]
        );

        // create user
        User::create([
            'id_number' => $idNumber,
            'name' => $enrolled->name,
            'username' => $idNumber,
            'email' => $idNumber . '@pnc.edu.ph',
            'department' => $enrolled->organization_name,
            'fingerprint_template' => $templateNo,
            'input_password' => Hash::make($request->input_password),
            'password' => bcrypt(Str::random(32)),
            'role' => 'user',
        ]);

        DB::commit();

        return redirect()->route('fingerprint.login')
            ->with('success', 'Voter registered successfully!');

    } catch (QueryException $e) {
        DB::rollBack();

        // If Laravel failed AFTER sensor enrollment, delete the just-created sensor template
        if ($newlyCreatedTemplate && $templateNo !== null) {
            $this->deleteTemplateFromSensor($templateNo);
        }

        Log::error('Fingerprint registration DB error', [
            'id_number' => $idNumber,
            'template_no' => $templateNo,
            'error' => $e->getMessage(),
        ]);

        if ((string) $e->getCode() === '23000') {
            return back()->withErrors([
                'id_number' => 'This ID number is already registered (duplicate record). Please login instead.',
            ])->withInput();
        }

        return back()->withErrors([
            'fingerprint' => 'Failed to save registration. The fingerprint template was rolled back from the sensor.',
        ])->withInput();

    } catch (\Throwable $e) {
        DB::rollBack();

        if ($newlyCreatedTemplate && $templateNo !== null) {
            $this->deleteTemplateFromSensor($templateNo);
        }

        Log::error('Fingerprint registration unexpected failure', [
            'id_number' => $idNumber,
            'template_no' => $templateNo,
            'error' => $e->getMessage(),
        ]);

        return back()->withErrors([
            'fingerprint' => 'Registration failed. The fingerprint template was rolled back from the sensor.',
        ])->withInput();
    }
}

private function deleteTemplateFromSensor(int $templateNo): void
{
    try {
        $base = rtrim(config('services.fingerprint.url'), '/');

        $resp = Http::withHeaders([
                'X-API-KEY' => config('services.fingerprint.key'),
                'Accept' => 'application/json',
            ])
            ->timeout(15)
            ->connectTimeout(3)
            ->post($base . '/delete', [
                'template_no' => $templateNo,
            ]);

        if (!$resp->ok()) {
            Log::warning('Sensor rollback delete returned non-OK response', [
                'template_no' => $templateNo,
                'status' => $resp->status(),
                'body' => $resp->body(),
            ]);
            return;
        }

        $data = $resp->json();

        if (empty($data['ok'])) {
            Log::warning('Sensor rollback delete failed', [
                'template_no' => $templateNo,
                'response' => $data,
            ]);
        }
    } catch (\Throwable $e) {
        Log::error('Failed to rollback fingerprint template from sensor', [
            'template_no' => $templateNo,
            'error' => $e->getMessage(),
        ]);
    }
}
    public function deleteFingerprint(Request $request)
    {
        $request->validate([
            'id_number' => ['required', 'string'],
        ]);

        $enrolled = EnrolledStudent::where('id_number', $request->id_number)->first();
        if (!$enrolled || $enrolled->fingerprint_template === null) {
            return back()->withErrors(['id_number' => 'No fingerprint found for this ID.']);
        }

        $templateNo = (int) $enrolled->fingerprint_template;

        $base = rtrim(config('services.fingerprint.url'), '/');
        $resp = Http::withHeaders([
            'X-API-KEY' => config('services.fingerprint.key'),
            'Accept' => 'application/json',
        ])->post($base . '/delete', [
            'template_no' => $templateNo
        ]);

        if (!$resp->ok()) {
            return back()->withErrors(['fingerprint' => 'Fingerprint service error: ' . $resp->body()]);
        }

        $data = $resp->json();
        if (empty($data['ok'])) {
            return back()->withErrors(['fingerprint' => $data['error'] ?? 'Delete failed.']);
        }

        // unlink in DB
        $enrolled->fingerprint_template = null;
        $enrolled->save();

        User::where('id_number', $request->id_number)->update(['fingerprint_template' => null]);

        return back()->with('success', "Fingerprint deleted from sensor slot #{$templateNo} and unlinked from ID.");
    }
}