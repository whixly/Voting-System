<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\ElectionModel;
use App\Models\CandidatesModel;
use App\Models\Vote;
use App\Services\AtomPrinter;

class UserDashboardController extends Controller
{
    /**
     * Position order (REQUIRED order)
     */
    private array $positionOrder = [
        'President',
        'Vice President for Internal Affairs',
        'Vice President for External Affairs',
        'Secretary',
        'Treasurer',
        'Auditor',
        'Business Manager',
        'Public Relations Officer',
        '1st Year Representative',
        '2nd Year Representative',
        '3rd Year Representative',
        '4th Year Representative',
    ];

    /**
     * Normalize DB/UI variants into one canonical label
     * so ordering + receipt formatting stays consistent.
     */
    private function normalizePosition(string $pos): string
    {
        $p = trim($pos);

        // Old DB label variants for PRO
        if (strcasecmp($p, 'P.R.O') === 0 || strcasecmp($p, 'PRO') === 0) {
            return 'Public Relations Officer';
        }

        return $p;
    }

    /**
     * For thermal receipt: shorten the position labels
     */
    private function receiptPositionLabel(string $pos): string
    {
        $p = $this->normalizePosition($pos);

        return match ($p) {
            'Vice President for Internal Affairs' => 'VPIA',
            'Vice President for External Affairs' => 'VPEA',
            '1st Year Representative'             => '1st YR REP',
            '2nd Year Representative'             => '2nd YR REP',
            '3rd Year Representative'             => '3rd YR REP',
            '4th Year Representative'             => '4th YR REP',
            'Public Relations Officer'            => 'PRO',
            default                               => $p,
        };
    }

    /**
     * Build rank map for ordering
     */
    private function positionRankMap(): array
    {
        $rank = [];
        foreach ($this->positionOrder as $i => $pos) {
            $rank[$this->normalizePosition($pos)] = $i;
        }

        // Ensure old label maps to same rank
        if (isset($rank['Public Relations Officer'])) {
            $rank['P.R.O'] = $rank['Public Relations Officer'];
            $rank['PRO']   = $rank['Public Relations Officer'];
        }

        return $rank;
    }

    /**
     * Read the logged-in user's enrolled fingerprint template number.
     * Supports multiple possible column names.
     */
    private function getUserFingerprintTemplateNo($user): ?int
    {
        foreach ([
            'fingerprint_template',
            'template_no',
            'fingerprint_id',
            'fingerprint_template_id',
        ] as $field) {
            $value = $user->{$field} ?? null;

            if ($value !== null && $value !== '' && is_numeric($value)) {
                return (int) $value;
            }
        }

        return null;
    }

    /**
     * Session key for temporary fingerprint verification before vote submit
     */
    private function voteFingerprintSessionKey(int|string $electionId, int|string $userId): string
    {
        return "vote_fp_verified_{$electionId}_{$userId}";
    }

    public function index()
    {
        $user = auth('voter')->user();
        $org  = trim((string) $user->department);

        if ($org === '') {
            return view('user.dashboard.index', [
                'election'          => null,
                'candidatesGrouped' => collect(),
                'org'               => $org,
                'message'           => 'No department set on your account.',
            ]);
        }

        // Priority: ongoing -> upcoming -> others (most recent)
        $election = ElectionModel::query()
            ->where(function ($q) use ($org) {
                $q->where('organization_name', $org)
                  ->orWhereRaw('LOWER(organization_name) = ?', [Str::lower($org)]);
            })
            ->orderByRaw("
                CASE
                    WHEN status = 'ongoing' THEN 1
                    WHEN status = 'upcoming' THEN 2
                    ELSE 3
                END
            ")
            ->orderByDesc('start_date')
            ->first();

        if (!$election) {
            return view('user.dashboard.index', [
                'election'          => null,
                'candidatesGrouped' => collect(),
                'org'               => $org,
                'message'           => "No election found for your department: {$org}.",
            ]);
        }

        // Pull candidates
        $candidates = CandidatesModel::where('election_id', $election->id)
            ->orderBy('name')
            ->get();

        // Group by DB position
        $grouped = $candidates->groupBy('position');

        // Sort grouped positions by required order
        $rank = $this->positionRankMap();

        $candidatesGrouped = $grouped->sortBy(function ($items, $pos) use ($rank) {
            $posNorm = $this->normalizePosition((string) $pos);
            return $rank[$posNorm] ?? 9999;
        });

        return view('user.dashboard.index', compact('election', 'candidatesGrouped', 'org'));
    }

    /**
     * Verify the current logged-in user's fingerprint before final vote submission.
     * Uses your existing Flask /verify API.
     */
    public function verifyFingerprintBeforeVote(Request $request)
    {
        $user = auth('voter')->user();

        $request->validate([
            'election_id' => ['required', 'integer', 'exists:election,id'],
        ]);

        $election = ElectionModel::findOrFail($request->election_id);

        // Department must match election organization
        if (trim((string) $user->department) === '' || trim((string) $election->organization_name) === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Account or election is missing organization/department.',
            ], 422);
        }

        if (Str::lower(trim($user->department)) !== Str::lower(trim($election->organization_name))) {
            return response()->json([
                'ok'      => false,
                'message' => 'You are not allowed to vote in this election.',
            ], 403);
        }

        // Prevent double voting
        $already = Vote::where('election_id', $election->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($already) {
            return response()->json([
                'ok'      => false,
                'message' => 'You have already voted for this election.',
            ], 422);
        }

        $expectedTemplateNo = $this->getUserFingerprintTemplateNo($user);

        if ($expectedTemplateNo === null) {
            return response()->json([
                'ok'      => false,
                'message' => 'This account has no saved fingerprint template number.',
            ], 422);
        }

        // ── DEV BYPASS ───────────────────────────────────────────────────────
        // Set FINGERPRINT_BYPASS=true in .env to skip the sensor for local testing.
        // Never enable this in production.
        if (config('services.fingerprint.bypass')) {
            sleep(3); // simulate sensor read time so the scan animation is visible

            $request->session()->put(
                $this->voteFingerprintSessionKey($election->id, $user->id),
                [
                    'verified'    => true,
                    'template_no' => $expectedTemplateNo,
                    'at'          => now()->timestamp,
                ]
            );

            return response()->json([
                'ok'      => true,
                'message' => 'Fingerprint verified successfully.',
            ]);
        }
        // ─────────────────────────────────────────────────────────────────────

        $base = rtrim((string) config('services.fingerprint.url'), '/');

        if ($base === '') {
            return response()->json([
                'ok'      => false,
                'message' => 'Fingerprint service URL is not configured.',
            ], 500);
        }

        $verifyUrl = $base . '/verify';

        try {
            $resp = Http::withHeaders([
                'X-API-KEY' => config('services.fingerprint.key'),
                'Accept'    => 'application/json',
            ])->timeout(45)->post($verifyUrl);

            $data = $resp->json() ?? [];

            if (!$resp->ok()) {
                return response()->json([
                    'ok'      => false,
                    'message' => $data['error'] ?? $data['message'] ?? 'Fingerprint verification service error.',
                ], 422);
            }

            $matched = (bool) ($data['matched'] ?? false);
            $templateNo = isset($data['template_no']) && is_numeric($data['template_no'])
                ? (int) $data['template_no']
                : null;

            if (!$matched) {
                return response()->json([
                    'ok'      => false,
                    'message' => $data['message'] ?? 'No fingerprint match found. Please clean the sensor.',
                ], 422);
            }

            if ($templateNo === null) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Fingerprint service did not return a template number.',
                ], 422);
            }

            if ($templateNo !== $expectedTemplateNo) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'Scanned fingerprint does not belong to the current logged-in voter.',
                ], 422);
            }

            $request->session()->put(
                $this->voteFingerprintSessionKey($election->id, $user->id),
                [
                    'verified'    => true,
                    'template_no' => $templateNo,
                    'at'          => now()->timestamp,
                ]
            );

            return response()->json([
                'ok'      => true,
                'message' => 'Fingerprint verified successfully.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Vote fingerprint verification failed', [
                'user_id'     => $user->id,
                'election_id' => $election->id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'ok'      => false,
                'message' => 'Unable to verify fingerprint right now. Please try again.',
            ], 500);
        }
    }

    public function store(Request $request, AtomPrinter $printer)
    {
        $user = auth('voter')->user();

        $request->validate([
            'election_id' => ['required', 'integer', 'exists:election,id'],
            'choices'     => ['required', 'array'],
        ]);

        $election = ElectionModel::findOrFail($request->election_id);

        // Department must match election organization
        if (trim((string) $user->department) === '' || trim((string) $election->organization_name) === '') {
            return back()->withErrors(['vote' => 'Account or election is missing organization/department.']);
        }

        if (Str::lower(trim($user->department)) !== Str::lower(trim($election->organization_name))) {
            return back()->withErrors(['vote' => 'You are not allowed to vote in this election.']);
        }

        // Prevent double voting
        $already = Vote::where('election_id', $election->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($already) {
            return back()->withErrors(['vote' => 'You have already voted for this election.']);
        }

        // Fingerprint session gate — skipped while sensor hardware is unavailable.
        // Re-enable this block when the physical sensor and Flask service are connected:
        //
        // $verifyKey   = $this->voteFingerprintSessionKey($election->id, $user->id);
        // $verifyState = $request->session()->get($verifyKey);
        // if (
        //     !$verifyState || !is_array($verifyState) || empty($verifyState['verified']) ||
        //     !isset($verifyState['at']) || ((now()->timestamp - (int) $verifyState['at']) > 120)
        // ) {
        //     $request->session()->forget($verifyKey);
        //     return back()->withErrors(['vote' => 'Fingerprint verification is required before submitting your vote.'])->withInput();
        // }
        // $request->session()->forget($verifyKey);

        // Get all distinct positions in this election
        $rawPositions = CandidatesModel::where('election_id', $election->id)
            ->select('position')
            ->distinct()
            ->pluck('position')
            ->values();

        if ($rawPositions->isEmpty()) {
            return back()->withErrors(['vote' => 'No positions/candidates configured for this election.']);
        }

        // Sort positions in required order
        $rank = $this->positionRankMap();

        $positions = $rawPositions
            ->map(fn ($p) => trim((string) $p))
            ->sortBy(function ($pos) use ($rank) {
                $posNorm = $this->normalizePosition((string) $pos);
                return $rank[$posNorm] ?? 9999;
            })
            ->values();

        // Validate each position selection
        // ✅ now supports abstain
        $finalChoices = []; // [position(DB value) => candidate_id|abstain]

        foreach ($positions as $pos) {
            // UI likely submits keys as DB position
            $cid = $request->input("choices.$pos");

            // Fallback: if UI used normalized label instead
            if ($cid === null || $cid === '') {
                $posNorm = $this->normalizePosition($pos);
                if ($posNorm !== $pos) {
                    $cid = $request->input("choices.$posNorm");
                }
            }

            if ($cid === null || $cid === '') {
                return back()->withErrors(['vote' => "Please select a candidate or abstain for: $pos"]);
            }

            // ✅ ACCEPT ABSTAIN (case-insensitive)
            if (is_string($cid) && Str::lower(trim($cid)) === 'abstain') {
                $finalChoices[$pos] = 'abstain';
                continue;
            }

            // ✅ must be a numeric candidate id if not abstain
            if (!ctype_digit((string) $cid)) {
                return back()->withErrors(['vote' => "Invalid selection for: $pos"]);
            }

            $cidInt = (int) $cid;

            // Must belong to this election + exact DB position
            $ok = CandidatesModel::where('id', $cidInt)
                ->where('election_id', $election->id)
                ->where('position', $pos)
                ->exists();

            // Handle DB/UI variant for PRO if needed
            if (!$ok) {
                $posAlt = null;
                if (strcasecmp($pos, 'Public Relations Officer') === 0) $posAlt = 'P.R.O';
                if (strcasecmp($pos, 'P.R.O') === 0)                   $posAlt = 'Public Relations Officer';

                if ($posAlt) {
                    $ok = CandidatesModel::where('id', $cidInt)
                        ->where('election_id', $election->id)
                        ->where('position', $posAlt)
                        ->exists();

                    // If OK with alt, use DB position label
                    if ($ok) $pos = $posAlt;
                }
            }

            if (!$ok) {
                return back()->withErrors(['vote' => "Invalid candidate selected for: $pos"]);
            }

            $finalChoices[$pos] = $cidInt;
        }

        // Build ballot payload (encrypted)
        // ✅ choices values can be int candidate_id OR string 'abstain'
        $payload = [
            'election_id' => $election->id,
            'org'         => $election->organization_name,
            'choices'     => $finalChoices,
            'nonce'       => (string) Str::uuid(),
            'cast_at'     => now()->toIso8601String(),
        ];

        $encrypted = Crypt::encryptString(json_encode($payload));

        $vote = Vote::create([
            'election_id'      => $election->id,
            'user_id'          => $user->id,
            'encrypted_ballot' => $encrypted,
        ]);

        // Print receipt (with short labels + correct order)
        $receiptText = $this->buildCandidateReceiptText($election, $finalChoices, $user);

        $okPrint = $printer->printText($receiptText);
        if (!$okPrint) {
            Log::warning("Receipt print failed for vote_id=" . $vote->id);
        }

        // Build human-readable summary for the verification screen
        $rank = $this->positionRankMap();

        $summaryRows = collect($finalChoices)
            ->sortBy(function ($val, $pos) use ($rank) {
                return $rank[$this->normalizePosition((string) $pos)] ?? 9999;
            })
            ->map(function ($val, $pos) {
                if ($val === 'abstain') {
                    return ['position' => $pos, 'candidate' => 'ABSTAIN', 'abstain' => true];
                }
                $cand = CandidatesModel::find((int) $val);
                $name = $cand
                    ? (trim(($cand->candidate_name ?? $cand->name ?? '') ?: trim(($cand->first_name ?? '') . ' ' . ($cand->last_name ?? ''))))
                    : 'Unknown';
                return ['position' => $pos, 'candidate' => $name ?: 'Unknown', 'abstain' => false];
            })
            ->values()
            ->toArray();

        $request->session()->put('vote_summary', [
            'org'       => $election->organization_name,
            'cast_at'   => now()->format('Y-m-d H:i:s'),
            'voter_id'  => $user->username ?? $user->id,
            'rows'      => $summaryRows,
            'print_ok'  => $okPrint,
        ]);

        return redirect()->route('user.vote.summary');
    }

    /**
     * Show the post-vote summary/verification screen.
     * Voter confirms their printed receipt matches this list, then clicks Done to log out.
     */
    public function summary(Request $request)
    {
        $summary = $request->session()->get('vote_summary');

        // If no summary in session, the voter hasn't just voted — send to dashboard
        if (!$summary) {
            return redirect()->route('user.dashboard');
        }

        return view('user.vote-summary', compact('summary'));
    }

    /**
     * Thermal-printer-friendly receipt
     * Uses REQUIRED order + SHORT labels (VPIA, VPEA, 1st YR REP, etc.)
     * ✅ Supports ABSTAIN
     */
    private function buildCandidateReceiptText($election, array $finalChoices, $user): string
    {
        $width = 32; // typical 58mm
        $line  = str_repeat('-', $width);

        $lines   = [];
        $lines[] = $this->centerLine("PNC Voting Kiosk", $width);
        $lines[] = $this->centerLine("VOTE RECEIPT", $width);
        $lines[] = $this->wrapLine("ORG: " . $election->organization_name, $width);
        $lines[] = $this->wrapLine("TIME: " . now()->format('Y-m-d H:i:s'), $width);
        $lines[] = $this->wrapLine("ID NO: " . ($user->username ?? $user->id), $width);
        $lines[] = $line;

        // Print in required order
        $rank = $this->positionRankMap();

        $orderedPositions = collect(array_keys($finalChoices))
            ->sortBy(function ($pos) use ($rank) {
                $posNorm = $this->normalizePosition((string) $pos);
                return $rank[$posNorm] ?? 9999;
            })
            ->values();

        foreach ($orderedPositions as $pos) {
            $choice = $finalChoices[$pos] ?? null;
            if ($choice === null) continue;

            // ✅ handle abstain without DB lookup
            if ($choice === 'abstain') {
                $label  = $this->receiptPositionLabel((string) $pos);
                $header = strtoupper($label) . ": ";

                $wrapped = $this->wrapText('ABSTAIN', $width - strlen($header));

                $lines[] = $this->trimToWidth($header . ($wrapped[0] ?? 'ABSTAIN'), $width);
                for ($i = 1; $i < count($wrapped); $i++) {
                    $lines[] = $this->trimToWidth(str_repeat(' ', strlen($header)) . $wrapped[$i], $width);
                }
                continue;
            }

            $cid  = (int) $choice;
            $cand = CandidatesModel::where('id', $cid)->first();

            $candName =
                ($cand->candidate_name ?? null) ? $cand->candidate_name :
                (($cand->name ?? null) ? $cand->name :
                trim(($cand->first_name ?? '') . ' ' . ($cand->last_name ?? '')));

            if (trim((string) $candName) === '') $candName = 'Unknown';

            // ✅ SHORT POSITION LABELS HERE
            $label  = $this->receiptPositionLabel((string) $pos);
            $header = strtoupper($label) . ": ";

            $wrapped = $this->wrapText($candName, $width - strlen($header));

            if (count($wrapped) > 0) {
                $lines[] = $this->trimToWidth($header . $wrapped[0], $width);
                for ($i = 1; $i < count($wrapped); $i++) {
                    $lines[] = $this->trimToWidth(str_repeat(' ', strlen($header)) . $wrapped[$i], $width);
                }
            } else {
                $lines[] = $this->trimToWidth($header . '-', $width);
            }
        }

        $lines[] = $line;
        $lines[] = "";
        $lines[] = "";

        return implode("\n", $lines);
    }

    private function wrapLine(string $text, int $width): string
    {
        $text = preg_replace("/\s+/", " ", trim($text));
        return $this->trimToWidth($text, $width);
    }

    private function trimToWidth(string $text, int $width): string
    {
        if (strlen($text) <= $width) return $text;
        return substr($text, 0, $width);
    }

    private function wrapText(string $text, int $width): array
    {
        $text = preg_replace("/\s+/", " ", trim($text));
        if ($text === '') return [];

        $words   = explode(' ', $text);
        $lines   = [];
        $current = '';

        foreach ($words as $w) {
            if ($current === '') {
                $current = $w;
            } elseif (strlen($current) + 1 + strlen($w) <= $width) {
                $current .= ' ' . $w;
            } else {
                $lines[] = $current;
                $current = $w;
            }
        }

        if ($current !== '') $lines[] = $current;

        return $lines;
    }

    private function centerLine(string $text, int $width): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') return '';

        if (strlen($text) > $width) {
            $text = substr($text, 0, $width);
        }

        $padLeft = intdiv($width - strlen($text), 2);
        return str_repeat(' ', max(0, $padLeft)) . $text;
    }
}