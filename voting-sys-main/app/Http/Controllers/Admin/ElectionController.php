<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ElectionModel;
use Illuminate\Support\Str;
use App\Models\SchoolYearModel;
use Illuminate\Support\Facades\DB;
use App\Models\CandidatesModel;
use App\Models\Vote;

class ElectionController extends Controller
{
   public function index()
{
    $elections = ElectionModel::orderByDesc('id')->get();
    $schoolYears = SchoolYearModel::orderByDesc('id')->get(); // or however you want

    return view('admin.election.index', compact('elections', 'schoolYears'));
}


    public function recoveryPhrase()
    {
        $wordBank = [
            'river','lamp','piano','gold','cloud','stone','orange','tiger','paper','wind','forest','echo',
            'mint','cable','storm','glass','orbit','novel','hazel','carbon','frost','violet','drift','zen',
            'atom','beam','copper','delta','ember','flame','grain','honey','iris','jungle','knot','leaf',
            'saffron','mirror','rocket','silk','comet','shale','meadow','magnet','cobalt','shadow','pixel','sugar'
        ];

        $count = 12;
        $phrase = collect($wordBank)->shuffle()->take($count)->values()->all();

        return response()->json([
            'phrase' => $phrase,
            'json'   => json_encode($phrase, JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function store(Request $request)
    {
        $electionID = Str::uuid()->toString();
        $activeSYid = SchoolYearModel::where('is_active', true)->value('id');
        $validated = $request->validate([
            'organization_name'    => 'required|string|max:255',
            'start_date'           => 'required|date',
            'end_date'             => 'required|date|after_or_equal:start_date',
            'recovery_phrase_json' => 'required|json',
            'logo'                 => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $decoded = json_decode($validated['recovery_phrase_json'], true);
        if (!is_array($decoded)) {
            return back()->withErrors(['recovery_phrase_json' => 'Recovery phrase must be a JSON array.'])->withInput();
        }

        // Save logo if uploaded
        if ($request->hasFile('logo')) {
            $file     = $request->file('logo');
            $slug     = Str::slug($validated['organization_name']);
            $ext      = strtolower($file->getClientOriginalExtension());
            $filename = $slug . '.' . $ext;
            $file->move(public_path('assets/organizations-logos'), $filename);
        }

        $payload = [
            'election_uuid'      => $electionID,
            'organization_name'  => $validated['organization_name'],
            'school_year_id'     => $activeSYid,
            'recovery_phrase'    => $decoded,
            'start_date'         => $validated['start_date'],
            'end_date'           => $validated['end_date'],
        ];

        ElectionModel::create($payload);

        return redirect()->route('admin.elections.index')->with('success', 'Election created successfully.');
    }

    public function update(Request $request, ElectionModel $election)
{
    $validated = $request->validate([
        'organization_name'    => 'required|string|max:255',
        
        'start_date'           => 'required|date',
        'end_date'             => 'required|date|after_or_equal:start_date',
        'status'               => 'required|in:upcoming,ongoing,completed',
        'recovery_phrase_json' => 'required|json',
    ]);

    $decoded = json_decode($validated['recovery_phrase_json'], true);
    if (!is_array($decoded)) {
        return back()->withErrors(['recovery_phrase_json' => 'Recovery phrase must be a JSON array.'])->withInput();
    }

    $election->update([
        'organization_name' => $validated['organization_name'],
        
        'start_date'        => $validated['start_date'],
        'end_date'          => $validated['end_date'],
        'status'            => $validated['status'],
        'recovery_phrase'   => $decoded,
    ]);

    return redirect()->route('admin.elections.index')->with('success', 'Election updated successfully.');
}


   public function destroy(ElectionModel $election)
    {
        DB::transaction(function () use ($election) {

            // ✅ If you have relations, delete related data first to avoid FK constraint errors.
            // Uncomment what matches your schema:

            // Example tables:
            CandidatesModel::where('election_id', $election->id)->delete();
            Vote::where('election_id', $election->id)->delete();

         
          

            // Finally delete election
            $election->delete();
        });

        return redirect()->route('admin.elections.index')->with('success', 'Election deleted successfully.');
    }
}
