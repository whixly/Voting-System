<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CandidatesModel;
use App\Models\ElectionModel;
use App\Models\Vote;
use App\Services\AtomPrinter;
use Illuminate\Support\Facades\Crypt;

class Results extends Controller
{
    public function show(ElectionModel $election)
    {
        [$votes, $results] = $this->computeResults($election);

        return view('admin.election.result', compact('election', 'results', 'votes'));
    }

    /**
     * ✅ PRINT ONCE: Results + Winners/Ties in ONE receipt / ONE printText() call
     */
    public function print(ElectionModel $election, AtomPrinter $printer)
    {
        [$votes, $results] = $this->computeResults($election);

        // ✅ Combined receipt (RESULTS then WINNERS/TIES)
        $text = $this->buildCombinedReceiptText($election, $results, $votes->count());

        $ok = $printer->printText($text);

        return back()->with(
            $ok ? 'success' : 'error',
            $ok
                ? 'Results + Winners/Ties sent to ATOM printer (single print).'
                : 'Failed to print results. Check printer connection/token.'
        );
    }

    /**
     * Returns: [Collection $votes, array $results]
     *
     * $results[position] = array of rows:
     *   [
     *     'candidate_id' => int|null,
     *     'name'         => string,
     *     'party_list'   => string,
     *     'votes'        => int,
     *     'is_abstain'   => bool
     *   ]
     *
     * ✅ Supports ABSTAIN stored in encrypted_ballot choices as 'abstain'
     */
    private function computeResults(ElectionModel $election): array
    {
        $votes = Vote::where('election_id', $election->id)->get();

        $candidates = CandidatesModel::where('election_id', $election->id)
            ->get()
            ->keyBy('id');

        // tally[position][candidate_id|'abstain'] = count
        $tally = [];

        foreach ($votes as $v) {
            try {
                $json    = Crypt::decryptString($v->encrypted_ballot);
                $payload = json_decode($json, true);

                $choices = $payload['choices'] ?? [];
                if (!is_array($choices)) continue;

                foreach ($choices as $positionFromPayload => $value) {
                    $posPayload = trim((string) $positionFromPayload);
                    if ($posPayload === '') continue;

                    // ✅ ABSTAIN
                    if (is_string($value) && strcasecmp(trim($value), 'abstain') === 0) {
                        // For abstain, we don't have a candidate record to canonicalize the position,
                        // so we count it under the payload's position label.
                        $tally[$posPayload]['abstain'] = ($tally[$posPayload]['abstain'] ?? 0) + 1;
                        continue;
                    }

                    // ✅ Candidate vote (must be numeric)
                    if (!is_numeric($value)) {
                        continue;
                    }

                    $candidateId = (int) $value;
                    if ($candidateId <= 0) continue;

                    if (!isset($candidates[$candidateId])) {
                        continue;
                    }

                    // ✅ Use candidate->position as canonical (prevents payload label mismatch)
                    $pos = trim((string) ($candidates[$candidateId]->position ?? $posPayload));
                    if ($pos === '') $pos = $posPayload;

                    $tally[$pos][$candidateId] = ($tally[$pos][$candidateId] ?? 0) + 1;
                }
            } catch (\Throwable $e) {
                // ignore corrupted ballots
                continue;
            }
        }

        $results = [];

        foreach ($tally as $position => $counts) {
            // Sort by votes desc (arsort works for mixed keys)
            arsort($counts);

            $results[$position] = collect($counts)->map(function ($count, $key) use ($candidates) {
                // ✅ ABSTAIN row
                if ((string) $key === 'abstain') {
                    return [
                        'candidate_id' => null,
                        'name'         => 'ABSTAIN',
                        'party_list'   => '',
                        'votes'        => (int) $count,
                        'is_abstain'   => true,
                    ];
                }

                $cid = (int) $key;
                $c   = $candidates[$cid] ?? null;

                return [
                    'candidate_id' => $cid,
                    'name'         => $c->name ?? 'Unknown',
                    'party_list'   => $c->party_list ?? 'Independent',
                    'votes'        => (int) $count,
                    'is_abstain'   => false,
                ];
            })->values()->all();
        }

        // ✅ Order positions in required order (supports P.R.O / PRO variants)
        $positionOrder = [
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

        $rank = [];
        foreach ($positionOrder as $i => $pos) {
            $rank[$pos] = $i;
        }
        // Support old labels
        $rank['P.R.O'] = $rank['Public Relations Officer'] ?? 9999;
        $rank['PRO']   = $rank['Public Relations Officer'] ?? 9999;

        uksort($results, function ($a, $b) use ($rank) {
            $a = trim((string) $a);
            $b = trim((string) $b);

            // normalize variants for ordering
            $aNorm = (strcasecmp($a, 'P.R.O') === 0 || strcasecmp($a, 'PRO') === 0) ? 'Public Relations Officer' : $a;
            $bNorm = (strcasecmp($b, 'P.R.O') === 0 || strcasecmp($b, 'PRO') === 0) ? 'Public Relations Officer' : $b;

            return ($rank[$aNorm] ?? 9999) <=> ($rank[$bNorm] ?? 9999);
        });

        return [$votes, $results];
    }

    /**
     * ✅ Combined receipt: FULL RESULTS then WINNERS/TIES (single print)
     * ✅ Supports ABSTAIN in results printing
     * ✅ Winners/Ties ignores ABSTAIN (winners must be real candidates)
     */
    private function buildCombinedReceiptText(ElectionModel $election, array $results, int $totalBallots): string
    {
        $width = 32; // 58mm typical
        $line  = str_repeat('-', $width);

        $lines = [];

        // ===== HEADER =====
        $lines[] = $this->centerLine("PNC Voting Kiosk", $width);
        $lines[] = $this->centerLine("ELECTION RESULTS", $width);
        $lines[] = $this->wrapLine("ORG: " . $election->organization_name, $width);
        $lines[] = $this->wrapLine("TIME: " . now()->format('Y-m-d H:i:s'), $width);
        $lines[] = $this->wrapLine("TOTAL BALLOTS: " . $totalBallots, $width);
        $lines[] = $line;

        if (empty($results)) {
            $lines[] = $this->wrapLine("NO VOTES YET.", $width);
            $lines[] = $line;
        } else {
            // ===== FULL RESULTS =====
            foreach ($results as $position => $items) {
                $lines[] = $this->trimToWidth(strtoupper($this->receiptPositionLabel($position)), $width);

                foreach ($items as $row) {
                    $name  = (string) ($row['name'] ?? 'Unknown');
                    $party = (string) ($row['party_list'] ?? '');
                    $votes = (int) ($row['votes'] ?? 0);

                    foreach ($this->formatNameWithVotes($name, $votes, $width) as $l) {
                        $lines[] = $l;
                    }

                    // ✅ print party only if meaningful and not ABSTAIN
                    if (trim($party) !== '') {
                        $lines[] = $this->wrapLine("  " . $party, $width);
                    }
                }

                $lines[] = $line;
            }
        }

        // ===== WINNERS / TIES =====
        $lines[] = "";
        $lines[] = $this->centerLine("WINNERS / TIES", $width);
        $lines[] = $line;

        if (empty($results)) {
            $lines[] = $this->wrapLine("NO VOTES YET.", $width);
            $lines[] = $line;
        } else {
            foreach ($results as $position => $items) {
                $posLabel = strtoupper($this->receiptPositionLabel($position));
                $lines[]  = $this->trimToWidth($posLabel, $width);

                if (!is_array($items) || count($items) === 0) {
                    $lines[] = $this->wrapLine("NO DATA.", $width);
                    $lines[] = $line;
                    continue;
                }

                // ✅ Ignore ABSTAIN for winner/tie logic
                $eligible = array_values(array_filter($items, function ($row) {
                    return empty($row['is_abstain']);
                }));

                if (count($eligible) === 0) {
                    $lines[] = $this->wrapLine("NO CANDIDATE VOTES.", $width);
                    $lines[] = $line;
                    continue;
                }

                // eligible is already in desc order because items are sorted by votes;
                // BUT abstain could have been above candidates, so re-sort eligible just in case.
                usort($eligible, function ($a, $b) {
                    return ((int) ($b['votes'] ?? 0)) <=> ((int) ($a['votes'] ?? 0));
                });

                $topVotes = (int) ($eligible[0]['votes'] ?? 0);

                if ($topVotes <= 0) {
                    $lines[] = $this->wrapLine("NO VOTES FOR THIS POSITION.", $width);
                    $lines[] = $line;
                    continue;
                }

                $winners = array_values(array_filter($eligible, function ($row) use ($topVotes) {
                    return (int) ($row['votes'] ?? 0) === $topVotes;
                }));

                if (count($winners) === 1) {
                    $w     = $winners[0];
                    $name  = (string) ($w['name'] ?? 'Unknown');
                    $party = (string) ($w['party_list'] ?? 'Independent');

                    $lines[] = $this->wrapLine("WINNER:", $width);

                    foreach ($this->formatNameWithVotes($name, $topVotes, $width) as $l) {
                        $lines[] = $l;
                    }
                    if (trim($party) !== '') {
                        $lines[] = $this->wrapLine("  " . $party, $width);
                    }
                } else {
                    $lines[] = $this->wrapLine("TIE ({$topVotes} votes):", $width);

                    foreach ($winners as $w) {
                        $name  = (string) ($w['name'] ?? 'Unknown');
                        $party = (string) ($w['party_list'] ?? 'Independent');

                        foreach ($this->formatNameWithVotes("- " . $name, $topVotes, $width) as $l) {
                            $lines[] = $l;
                        }
                        if (trim($party) !== '') {
                            $lines[] = $this->wrapLine("  " . $party, $width);
                        }
                    }
                }

                $lines[] = $line;
            }
        }

        // ===== SIGNATORY =====
        $lines[] = "";
        $lines[] = $this->centerLine("____________________________", $width);
        $lines[] = $this->centerLine("Electoral Board Chairman", $width);
        $lines[] = "";
        $lines[] = "";

        return implode("\n", $lines);
    }

    /**
     * Short labels for receipt (optional, but cleaner on 58mm)
     */
    private function receiptPositionLabel(string $pos): string
    {
        $p = trim($pos);

        // Normalize old PRO labels
        if (strcasecmp($p, 'P.R.O') === 0 || strcasecmp($p, 'PRO') === 0) {
            $p = 'Public Relations Officer';
        }

        return match ($p) {
            'Vice President for Internal Affairs' => 'VPIA',
            'Vice President for External Affairs' => 'VPEA',
            'Public Relations Officer'            => 'PRO',
            '1st Year Representative'             => '1st YR REP',
            '2nd Year Representative'             => '2nd YR REP',
            '3rd Year Representative'             => '3rd YR REP',
            '4th Year Representative'             => '4th YR REP',
            default                               => $p,
        };
    }

    /**
     * Formats: candidate name left, votes right aligned (wraps name if long)
     */
    private function formatNameWithVotes(string $name, int $votes, int $width): array
    {
        $votesStr = (string) $votes;
        $rightLen = strlen($votesStr);
        $gap      = 1;

        $nameWidth = max(1, $width - $rightLen - $gap);
        $wrapped   = $this->wrapText($name, $nameWidth);

        $out = [];
        if (count($wrapped) === 0) {
            $out[] = str_repeat(' ', $nameWidth) . ' ' . $votesStr;
            return $out;
        }

        // first line has votes on the right
        $first  = $wrapped[0];
        $spaces = max(1, $width - strlen($first) - $rightLen);
        $out[]  = $this->trimToWidth($first . str_repeat(' ', $spaces) . $votesStr, $width);

        // remaining lines indented
        for ($i = 1; $i < count($wrapped); $i++) {
            $out[] = $this->trimToWidth("  " . $wrapped[$i], $width);
        }

        return $out;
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

        if (strlen($text) > $width) $text = substr($text, 0, $width);

        $padLeft = intdiv($width - strlen($text), 2);
        return str_repeat(' ', max(0, $padLeft)) . $text;
    }
}