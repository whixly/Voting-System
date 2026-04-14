<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Dashboard</title>

  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="min-h-screen text-black bg-gray-100"
      x-data="{ schoolYearModal: false }"
      x-cloak>


@include('admin.components.navbar')
@include('admin.schoolYear.add')


{{--Success Message--}}
@if(session('success'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 3000)"
        class="fixed top-5 right-5 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg shadow"
        role="alert"
    >
        <strong class="font-bold">Success!</strong>
        <span class="block sm:inline">{{ session('success') }}</span>
    </div>
@endif



  

  {{-- Main Content --}}
  <main class="min-h-screen">
    <div class="p-6 max-w-7xl mx-auto">
      <div class="flex flex-col gap-2 mb-6">
       
      </div>
{{-- QUICK ACTIONS --}}
<section class="mb-6">
  <div class="bg-white rounded-xl shadow border border-gray-100 p-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
      <div>
        <h2 class="text-lg font-semibold">Quick Actions</h2>
        
      </div>

      <div class="flex flex-wrap gap-2">
        {{-- Add New School Year --}}
       <a
  href="#"
  @click.prevent="schoolYearModal = true"
  class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
>
  Add New School Year
</a>

        {{-- Add New Election --}}
        <a
          href="{{ route('admin.elections.index') }}"
          class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
        >
          View Elections
        </a>
        <a
          href="{{ route('admin.imports.index') }}"
          class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
        >
          Import Enrolled Students
        </a>
       
      </div>
    </div>
  </div>
</section>
      {{-- TOP SUMMARY CARDS --}}
      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-xl shadow p-5 border border-gray-100">
          <p class="text-sm text-gray-500">Ongoing Elections</p>
          <p class="text-2xl font-semibold mt-1">{{ $ongoingElectionsCount }}</p>
          <p class="text-xs text-gray-500 mt-2">Active elections across organizations</p>
        </div>

        <div class="bg-white rounded-xl shadow p-5 border border-gray-100">
          <p class="text-sm text-gray-500">Total Positions (All Ongoing)</p>
          <p class="text-2xl font-semibold mt-1">{{ $candidatesCount }}</p>
          <p class="text-xs text-gray-500 mt-2">Sum of positions across ongoing elections</p>
        </div>

        <div class="bg-white rounded-xl shadow p-5 border border-gray-100">
          <p class="text-sm text-gray-500">Votes Cast</p>
          <p class="text-2xl font-semibold mt-1">{{ number_format($votesCast) }}</p>
          <p class="text-xs text-gray-500 mt-2">Total votes submitted so far</p>
        </div>

       
      </section>

      {{-- ONGOING ORGANIZATION ELECTIONS --}}
     <section class="bg-white rounded-xl shadow border border-gray-100 mb-8">
  <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
    <div>
      <h2 class="text-lg font-semibold">Ongoing Organization Elections</h2>
      <p class="text-sm text-gray-500">Live data from controller (active school year).</p>
    </div>

    <div class="flex gap-2">
      <a
        href="{{ url()->current() }}"
        class="px-3 py-2 text-sm bg-gray-900 text-white rounded-lg hover:bg-gray-800"
      >
        Refresh
      </a>
      <button
        type="button"
        class="px-3 py-2 text-sm bg-white border border-gray-200 rounded-lg hover:bg-gray-50"
        disabled
        title="Export coming soon"
      >
        Export
      </button>
    </div>
  </div>

  @php
    $logoMap = [
      'Association of Computer Engineering Student'                    => 'acoes.png',
      'Association of Computer Science Student'                        => 'acoss.jpg',
      'Certified Industrial Engineering Student Organization'          => 'Certified Industrial Engineering Student Organization.jpg',
      'General Education Society'                                      => 'ges.jpg',
      'Junior Financial Executive'                                     => 'jfe.jpg',
      'Junior Institute of Electronic Engineering of the Philippines'  => 'jiee.png',
      'Junior Marketing Association'                                   => 'jma.jpg',
      'Junior Philippine Institute of Accountant'                      => 'Junior Philippine Institute of Accountant.jpg',
      'Mathematics Society'                                            => 'Mathematics Society.jpg',
      'Nightingale Society'                                            => 'Nightingale Society.jpg',
      'PnC Alibata'                                                    => 'PnCAlibata.jpg',
      'PnC English Era'                                                => 'PnCEE.jpg',
      'PnC Social Science Society'                                     => 'PnCSSS.jpg',
      'Psychology Society'                                             => 'PSYCHOLOGY SOCIETY.png',
      'Society of Information Technology Student'                      => 'sits.jpg',
    ];
  @endphp

  <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-4">
    @forelse ($ongoingElections as $e)
      @php
        $status = strtolower((string)($e['status'] ?? ''));

        $statusChip = match ($status) {
          'upcoming'   => 'bg-blue-100 text-blue-700',
          'ongoing'    => 'bg-green-100 text-green-700',
          'completed'  => 'bg-gray-100 text-gray-700',
          default      => 'bg-gray-100 text-gray-700',
        };

        // rules:
        $disableViewElection = ($status === 'upcoming');
        $disableManageCandidates = ($status === 'ongoing' || $status === 'completed');

        // ✅ TURNOUT BASED ON DESIGNATED ORGANIZATION
        // organization name shown on the card
        $org = (string)($e['organization'] ?? '');

        // votes for this organization (from controller $votesByOrg)
        $orgVotes = isset($votesByOrg[$org]) ? (int)$votesByOrg[$org] : (int)($e['votes_cast'] ?? 0);

        // voters (still global unless you implement per-org voters)
        $orgVoters = (int)($e['total_voters'] ?? 0);

        $turnout = $orgVoters > 0 ? round(($orgVotes / $orgVoters) * 100, 1) : 0;
      @endphp

      @php
        $cardLogoFile = $logoMap[trim((string)($e['organization'] ?? ''))] ?? null;
        $cardLogoUrl  = $cardLogoFile ? asset('assets/organizations-logos/' . rawurlencode($cardLogoFile)) : null;
      @endphp

      <div class="border border-gray-100 rounded-xl p-5">
        <div class="flex items-start justify-between gap-3">
          <div class="flex items-center gap-3">
            @if($cardLogoUrl)
              <img src="{{ $cardLogoUrl }}" alt="{{ $e['organization'] }}"
                   class="w-12 h-12 rounded-full object-cover border border-gray-200 bg-white shrink-0">
            @else
              <div class="w-12 h-12 rounded-full border border-gray-200 bg-gray-100 flex items-center justify-center text-[10px] text-gray-500 shrink-0">
                N/A
              </div>
            @endif
            <div>
              <p class="text-sm text-gray-500">{{ $e['organization'] }}</p>
              <p class="text-lg font-semibold">{{ $e['election_name'] }}</p>
            </div>
          </div>

          <span class="text-xs font-medium px-2 py-1 rounded-full {{ $statusChip }}">
            {{ ucfirst($status ?: '—') }}
          </span>
        </div>

        <div class="grid grid-cols-2 gap-3 mt-4 text-sm">
          <div class="bg-gray-50 rounded-lg p-3">
            <p class="text-gray-500 text-xs">Start</p>
            <p class="font-medium">{{ $e['start'] }}</p>
          </div>
          <div class="bg-gray-50 rounded-lg p-3">
            <p class="text-gray-500 text-xs">End</p>
            <p class="font-medium">{{ $e['end'] }}</p>
          </div>
          <div class="bg-gray-50 rounded-lg p-3">
            <p class="text-gray-500 text-xs">Positions</p>
            <p class="font-medium">{{ $e['positions_count'] }}</p>
          </div>
          <div class="bg-gray-50 rounded-lg p-3">
            <p class="text-gray-500 text-xs">Candidates</p>
            <p class="font-medium">{{ $e['candidates_count'] }}</p>
          </div>
        </div>

        <div class="mt-4 flex gap-2">
          {{-- View Election (Results page) --}}
          @if($disableViewElection)
            <button
              type="button"
              class="px-3 py-2 text-sm bg-blue-600 text-white rounded-lg opacity-50 cursor-not-allowed"
              disabled
              title="Results are available once the election is not upcoming."
            >
              View Election
            </button>
          @else
            <a
              href="{{ route('admin.elections.results', ['election' => $e['id']]) }}"
              class="px-3 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700"
            >
              View Election
            </a>
          @endif

          {{-- Manage Candidates --}}
          @if($disableManageCandidates)
            <button
              type="button"
              class="px-3 py-2 text-sm bg-white border border-gray-200 rounded-lg opacity-50 cursor-not-allowed"
              disabled
              title="Candidate management is disabled while ongoing or after completion."
            >
              Manage Candidates
            </button>
          @else
            <a
              href="{{ route('admin.candidates.index', ['election_id' => $e['id']]) }}"
              class="px-3 py-2 text-sm bg-white border border-gray-200 rounded-lg hover:bg-gray-50"
            >
              Manage Candidates
            </a>
          @endif
        </div>
      </div>

    @empty
      <div class="col-span-1 lg:col-span-2">
        <div class="bg-gray-50 border border-gray-100 rounded-xl p-6 text-gray-600 text-sm">
          No ongoing elections found for the active school year.
        </div>
      </div>
    @endforelse
  </div>
</section>


    
      

      {{-- VOTE LOGS (STATIC) --}}
      <section class="bg-white rounded-xl shadow border border-gray-100">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold">Vote Logs</h2>
            <p class="text-sm text-gray-500">Static table for now; connect to vote_logs table later.</p>
          </div>

        </div>

        <div class="p-5 overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr class="text-left text-gray-600 border-b border-gray-100">
                <th class="py-3 pr-4">Token</th>
                <th class="py-3 pr-4">Timestamp</th>
                <th class="py-3 pr-4">Status</th>
                
              </tr>
            </thead>
            <tbody>
              @foreach ($votes as $log)
                <tr class="border-b border-gray-50 hover:bg-gray-50">
                  <td class="py-3 pr-4 text-gray-700">{{ hash('sha256', $log['id']) }}</td>
                  <td class="py-3 pr-4 text-gray-700">{{ $log['created_at'] }}</td>
                  <td class="py-3 pr-4 font-medium text-gray-900">{{ 'Successful' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>

          <div class="mt-4 flex items-center justify-between text-sm text-gray-500">
            {{-- <p>Showing {{ count($voteLogs) }} logs (static)</p> --}}
            <div class="flex gap-2">
              <button class="px-3 py-2 border border-gray-200 rounded-lg hover:bg-gray-50">Previous</button>
              <button class="px-3 py-2 border border-gray-200 rounded-lg hover:bg-gray-50">Next</button>
            </div>
          </div>
        </div>
      </section>

    </div>
  </main>


</body>
</html>
