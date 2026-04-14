<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ElectionModel;
use App\Models\CandidatesModel;
use App\Models\SchoolYearModel;
use App\Models\Vote;
use App\Models\EnrolledStudent;

class DashboardController extends Controller
{
    public function index()
    {
        $activeSchoolYear = SchoolYearModel::where('is_active', true)->first();

        $ongoingElectionsCount = 0;
        $candidatesCount       = 0;
        $votesCast             = 0;
        $votersCount           = 0;

        $ongoingElections = collect([]);
        $votesByOrg       = collect([]); // ✅ votes per organization (designated org turnout source)

        if ($activeSchoolYear) {

            // total voters (global) — adjust if you want per org voters later
            $votersCount = EnrolledStudent::count();

            // ongoing election models
            $ongoingElectionModels = ElectionModel::where('school_year_id', $activeSchoolYear->id)
                ->where('status', 'ongoing')
                ->orderBy('start_date', 'asc')
                ->get();

            $ongoingElectionsCount = $ongoingElectionModels->count();

            // total candidates in active school year
            $candidatesCount = CandidatesModel::whereHas('election', function ($q) use ($activeSchoolYear) {
                $q->where('school_year_id', $activeSchoolYear->id);
            })->count();

            // total votes cast in active school year (Vote table has election_id)
            $votesCast = Vote::join('election', 'vote.election_id', '=', 'election.id')
                ->where('election.school_year_id', $activeSchoolYear->id)
                ->count();

            // ✅ votes per organization (ALL elections in active school year)
            $votesByOrg = Vote::join('election', 'vote.election_id', '=', 'election.id')
                ->where('election.school_year_id', $activeSchoolYear->id)
                ->selectRaw('election.organization_name as org, COUNT(vote.id) as votes')
                ->groupBy('election.organization_name')
                ->pluck('votes', 'org'); // returns map: [orgName => votes]

            // cards data for your @foreach
            $ongoingElections = $ongoingElectionModels->map(function ($e) use ($votersCount, $votesByOrg) {

                $candidatesInElection = CandidatesModel::where('election_id', $e->id)->count();

                $positionsCount = CandidatesModel::where('election_id', $e->id)
                    ->distinct('position')
                    ->count('position');

                // ✅ organization-level votes (designated org turnout base)
                $orgName = (string) $e->organization_name;
                $orgVotesCast = (int) ($votesByOrg[$orgName] ?? 0);

                return [
                    'id'              => $e->id,
                    'organization'     => $e->organization_name,
                    'election_name'    => $e->organization_name, // change if you have a separate field
                    'status'           => $e->status,
                    'start'            => $e->start_date ? \Carbon\Carbon::parse($e->start_date)->format('Y-m-d') : '',
                    'end'              => $e->end_date ? \Carbon\Carbon::parse($e->end_date)->format('Y-m-d') : '',
                    'positions_count'  => $positionsCount,
                    'candidates_count' => $candidatesInElection,

                    // ✅ IMPORTANT: turnout will use this (org-based)
                    'votes_cast'       => $orgVotesCast,

                    // still global voters for now (unless you want per-org voters)
                    'total_voters'     => $votersCount,
                ];
            });
        }

        $votes= Vote::all();

        return view('admin.dashboard.index', compact(
            'activeSchoolYear',
            'ongoingElections',
            'ongoingElectionsCount',
            'candidatesCount',
            'votesCast',
            'votersCount',
            'votesByOrg', // ✅ available if you want to show a separate org table too
            'votes'
        ));
    }
}
