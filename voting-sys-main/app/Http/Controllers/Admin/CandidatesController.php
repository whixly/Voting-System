<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ElectionModel;
use App\Models\CandidatesModel;
use App\Models\Partylist;
use App\Models\SchoolYearModel;
use Illuminate\Support\Str;
class CandidatesController extends Controller
{
public function index(Request $request)
{
    $activeSY = SchoolYearModel::where('is_active', true)->first();

    // All elections for active school year (or adjust if you want all years)
    $elections = ElectionModel::query()
        ->when($activeSY, fn($q) => $q->where('school_year_id', $activeSY->id))
        ->orderByDesc('start_date')
        ->get();

    // Choose selected election:
    // 1) query election_id
    // 2) first ongoing
    // 3) first upcoming
    // 4) first available
    $selectedElectionId = (int) $request->query('election_id', 0);

    $selectedElection = $selectedElectionId
        ? $elections->firstWhere('id', $selectedElectionId)
        : ($elections->firstWhere('status', 'ongoing')
            ?? $elections->firstWhere('status', 'upcoming')
            ?? $elections->first());

    if (!$selectedElection) {
        return view('admin.candidates.index', [
            'activeSY' => $activeSY,
            'activeElection' => null,
            'elections' => collect(),
            'selectedElectionId' => null,
            'partylists' => collect(),
            'candidatesGrouped' => collect(),
        ]);
    }

    $partylists = Partylist::where('election_id', $selectedElection->id)
        ->where('school_year_id', $selectedElection->school_year_id)
        ->orderBy('partylist_name')
        ->get();

    $candidates = CandidatesModel::where('election_id', $selectedElection->id)
        ->where('school_year_id', $selectedElection->school_year_id)
        ->orderBy('position')
        ->orderBy('name')
        ->get();

    $candidatesGrouped = $candidates->groupBy('position');

    return view('admin.candidates.index', [
        'activeSY' => $activeSY,
        // “activeElection” becomes the election being viewed/selected
        'activeElection' => $selectedElection,
        'elections' => $elections,
        'selectedElectionId' => $selectedElection->id,
        'partylists' => $partylists,
        'candidatesGrouped' => $candidatesGrouped,
    ]);
}

    public function storeParty(Request $request)
    {
        $request->validate([
            'partylist_name' => 'required|string|max:255',
            'election_id' => 'required|exists:election,id',
            'school_year_id' => 'required|exists:schoolyear,id',
        ]);

        Partylist::create([
            'partylist_name' => $request->partylist_name,
            'election_id' => $request->election_id,
            'school_year_id' => $request->school_year_id,
        ]);

        return redirect()->route('admin.candidates.index', ['election_id' => $request->election_id])
            ->with('success', 'Party List added successfully.');
    }

    public function store(Request $request)
{
    $request->validate([
        'election_id'     => 'required|exists:election,id',
        'school_year_id'  => 'required|exists:schoolyear,id',
        'name'            => 'required|string|max:255',
        'position'        => 'required|string|max:255',
        'platform'        => 'nullable|string',
        'party_list'      => 'nullable|string|max:255',

        // ✅ photo upload validation
        'photo'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

    $photoPath = null;

    if ($request->hasFile('photo')) {
        $file = $request->file('photo');

        // make sure folder exists
        $dest = public_path('candidates');
        if (!file_exists($dest)) {
            mkdir($dest, 0755, true);
        }

        // safe unique filename
        $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();

        // move to /public/candidates
        $file->move($dest, $filename);

        // store relative path in DB (for asset())
        $photoPath = 'candidates/' . $filename;
    }

    CandidatesModel::create([
        'election_id'    => $request->election_id,
        'school_year_id' => $request->school_year_id,
        'name'           => $request->name,
        'position'       => $request->position,
        'platform'       => $request->platform,
        'party_list'     => $request->party_list,
        'photo_path'     => $photoPath, // ✅ saved here
    ]);

    return redirect()
        ->route('admin.candidates.index', ['election_id' => $request->election_id])
        ->with('success', 'Candidate added successfully.');
}
}
