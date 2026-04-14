<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Candidates</title>

  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen text-black bg-gray-100"
      x-data="candidatesPage()"
      x-cloak>

  @include('admin.components.navbar')

  <main class="min-h-screen">
    <div class="p-6 max-w-7xl mx-auto">

      {{-- FLASH --}}
      @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
          {{ session('success') }}
        </div>
      @endif

      @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
          <p class="font-medium mb-2">Please fix the following:</p>
          <ul class="list-disc ml-5 space-y-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      {{-- HEADER --}}
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <div>
          <h1 class="text-2xl font-bold">Candidates</h1>
          <p class="text-sm text-gray-500">View candidates for the current election.</p>
        </div>

        <div class="flex flex-wrap gap-2">
          <a
            href="{{ route('admin.elections.index') }}"
            class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium hover:bg-gray-50"
          >
            ← Back
          </a>
          <button
            type="button"
            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg bg-white border border-gray-200 text-gray-900 hover:bg-gray-50 transition"
            @click="openPartylist()"
            :disabled="!hasElection"
            :class="!hasElection ? 'opacity-50 cursor-not-allowed' : ''"
          >
            Add Partylist
          </button>

          <button
            type="button"
            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
            @click="openCandidate()"
            :disabled="!hasElection"
            :class="!hasElection ? 'opacity-50 cursor-not-allowed' : ''"
          >
            Add Candidate
          </button>
        </div>
      </div>

      {{-- CURRENT ELECTION CARD --}}
      <section class="bg-white rounded-xl shadow border border-gray-100 p-5 mb-6">
        @if (!$activeElection)
          <div class="flex items-start justify-between gap-3">
            <div>
              <h2 class="text-lg font-semibold">No Active Election</h2>
              <p class="text-sm text-gray-500 mt-1">
                There is no election set for the active school year.
              </p>
            </div>
          </div>
        @else
          @php
            // Map organization_name => filename inside /public/assets/organizations-logos/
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

            $orgName = trim((string) $activeElection->organization_name);
            $logoFile = $logoMap[$orgName] ?? null;
            $logoUrl  = $logoFile ? asset('assets/organizations-logos/' . rawurlencode($logoFile)) : null;
          @endphp

          <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">

            <div class="flex items-start gap-3">
              {{-- LOGO beside title --}}
              @if($logoUrl)
                <img
                  src="{{ $logoUrl }}"
                  alt="{{ $orgName }} Logo"
                  class="w-36 h-36 rounded-xl object-cover  bg-white shrink-0"
                  loading="lazy"
                >
              @else
                <div class="w-12 h-12 rounded-xl border border-gray-200 bg-gray-100 flex items-center justify-center text-[10px] text-gray-500 shrink-0">
                  N/A
                </div>
              @endif

              <div>
                <p class="text-sm text-gray-500">Current Election</p>

                <h2 class="text-lg font-semibold mt-1 flex items-center gap-2">
                  {{ $activeElection->organization_name }}
                </h2>

                <p class="text-sm text-gray-600 mt-1">
                  School Year: <span class="font-medium">{{ $activeSY?->school_year ?? '—' }}</span>
                  <span class="text-gray-400">•</span>
                  Semester: <span class="font-medium">{{ $activeSY?->semester ?? '—' }}</span>
                </p>

                <p class="text-sm text-gray-600 mt-1">
                  Dates:
                  <span class="font-medium">{{ \Carbon\Carbon::parse($activeElection->start_date)->format('Y-m-d') }}</span>
                  to
                  <span class="font-medium">{{ \Carbon\Carbon::parse($activeElection->end_date)->format('Y-m-d') }}</span>
                </p>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <span class="text-xs font-medium px-2 py-1 rounded-full
                {{ $activeElection->status === 'ongoing' ? 'bg-green-100 text-green-700' : ($activeElection->status === 'upcoming' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700') }}">
                {{ ucfirst($activeElection->status) }}
              </span>
              <span class="text-xs font-mono text-gray-500">{{ $activeElection->election_uuid }}</span>
            </div>

          </div>
        @endif
      </section>

      {{-- CANDIDATES LIST --}}
      <section class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold">Candidates by Position</h2>
            <p class="text-sm text-gray-500">
              @if($activeElection)
                Loaded from database (Election ID: {{ $activeElection->id }}).
              @else
                No data available.
              @endif
            </p>
          </div>
        </div>

        <div class="p-5">
          @if(!$activeElection)
            <p class="text-sm text-gray-500">Create an election first to add candidates.</p>
          @elseif($candidatesGrouped->isEmpty())
            <p class="text-sm text-gray-500">No candidates found for this election.</p>
          @else

            @php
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

              $rank = collect($positionOrder)->flip();

              $sortedCandidatesGrouped = $candidatesGrouped->sortBy(function ($items, $pos) use ($rank) {
                $pos = trim((string) $pos);
                return $rank[$pos] ?? 9999;
              });
            @endphp

            <div class="space-y-6">
              @foreach($sortedCandidatesGrouped as $position => $items)
                <div class="border border-gray-100 rounded-xl overflow-hidden">
                  <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                    <div>
                      <p class="text-sm text-gray-500">Position</p>
                      <p class="text-base font-semibold">{{ $position }}</p>
                    </div>

                    <button
                      type="button"
                      class="px-3 py-2 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
                      @click="openCandidateForPosition({{ Illuminate\Support\Js::from(trim($position)) }})"
                    >
                      Add Candidate to this Position
                    </button>
                  </div>

                  <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                      <thead>
                        <tr class="text-left text-gray-600 border-b border-gray-100">
                          <th class="py-3 px-4">Name</th>
                          <th class="py-3 px-4">Partylist</th>
                          <th class="py-3 px-4">Platform</th>
                          <th class="py-3 px-4">Photo</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($items as $c)
                          <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-3 px-4 font-medium text-gray-900">{{ $c->name }}</td>
                            <td class="py-3 px-4 text-gray-700">{{ $c->party_list ?: 'Independent' }}</td>
                            <td class="py-3 px-4 text-gray-700">
                              {{ $c->platform ? \Illuminate\Support\Str::limit($c->platform, 80) : '—' }}
                            </td>
                            <td class="py-3 px-4 text-gray-700">
                              @if($c->photo_path)
                                <a class="text-blue-600 hover:underline" href="{{ asset($c->photo_path) }}" target="_blank">View</a>
                              @else
                                —
                              @endif
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>

                </div>
              @endforeach
            </div>
          @endif
        </div>
      </section>

    </div>
  </main>

  {{-- MODALS --}}
  @include('admin.candidates.partylist')
  @include('admin.candidates.add')

  <script>
    function candidatesPage() {
      return {
        hasElection: @json((bool) $activeElection),

        selectedElection: {
          id: @json($activeElection?->id),
          school_year_id: @json($activeElection?->school_year_id),
          organization_name: @json($activeElection?->organization_name),
        },

        modal: {
          partylist: { open: false },
          candidate: { open: false },
        },

        selectedPosition: '',

        openPartylist() {
          if (!this.hasElection) return;
          this.modal.partylist.open = true;
        },
        closePartylist() {
          this.modal.partylist.open = false;
        },

        openCandidate() {
          if (!this.hasElection) return;
          this.selectedPosition = '';
          this.modal.candidate.open = true;
        },
        openCandidateForPosition(position) {
          if (!this.hasElection) return;
          this.selectedPosition = position || '';
          this.modal.candidate.open = true;
        },
        closeCandidate() {
          this.modal.candidate.open = false;
        },
      }
    }
  </script>

</body>
</html>
