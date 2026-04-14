{{-- resources/views/admin/election/result.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Results - {{ $election->organization_name }}</title>

  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen text-black bg-gray-100">

  @include('admin.components.navbar')

  <main class="min-h-screen">
    <div class="p-6 max-w-7xl mx-auto">

      {{-- FLASH --}}
      @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
          {{ session('success') }}
        </div>
      @endif

      @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
          {{ session('error') }}
        </div>
      @endif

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

        // Status chip styles
        $statusStyles = [
          'upcoming' => 'bg-blue-100 text-blue-700',
          'ongoing' => 'bg-green-100 text-green-700',
          'completed' => 'bg-gray-100 text-gray-700',
        ];

        $orgName  = trim((string) ($election->organization_name ?? ''));
        $logoFile = $logoMap[$orgName] ?? null;
        $logoUrl  = $logoFile ? asset('assets/organizations-logos/' . rawurlencode($logoFile)) : null;

        $status   = strtolower((string) ($election->status ?? ''));
        $chipClass = $statusStyles[$status] ?? 'bg-gray-100 text-gray-700';
      @endphp

      {{-- TOP BAR --}}
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <div>
          {{-- ✅ LOGO BESIDE TITLE --}}
         
        </div>

        <div class="flex flex-wrap gap-2">
          <a
            href="{{ route('admin.elections.index') }}"
            class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium hover:bg-gray-50"
          >
            ← Back
          </a>

          {{-- Sends receipt text to ATOM printer using Results@print --}}
          <form
            id="printResultsForm"
            method="POST"
            action="{{ route('admin.elections.results.print', ['election' => $election->id]) }}"
            class="inline"
          >
            @csrf
            <button
              id="printBtn"
              type="submit"
              class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700"
              onclick="return confirm('Print election results to the ATOM thermal printer now?')"
            >
              Print Results (ATOM)
            </button>
          </form>
        </div>
      </div>

      {{-- SUMMARY CARD --}}
      <section class="bg-white rounded-xl shadow border border-gray-100 p-5 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
          <div>
            <p class="text-sm text-gray-500">Election</p>

            {{-- ✅ LOGO ALSO BESIDE SUMMARY TITLE (optional, keeps consistent) --}}
            <div class="flex items-center gap-3 mt-1">
              @if($logoUrl)
                <img
                  src="{{ $logoUrl }}"
                  alt="{{ $orgName }} Logo"
                  class="w-9 h-9 rounded-full object-cover border border-gray-200 bg-white"
                  loading="lazy"
                >
              @else
                <div class="w-9 h-9 rounded-full border border-gray-200 bg-gray-100 flex items-center justify-center text-[10px] text-gray-500">
                  N/A
                </div>
              @endif

              <div>
                <h2 class="text-lg font-semibold">{{ $election->organization_name }}</h2>
                <p class="text-sm text-gray-600 mt-1">
                  Ballots counted: <span class="font-semibold">{{ $votes->count() }}</span>
                </p>
              </div>
            </div>
          </div>

          <div class="text-xs text-gray-500">
            Printing is server-side via ATOM (no browser print preview).
          </div>
        </div>
      </section>

      {{-- SORT POSITIONS IN REQUIRED ORDER --}}
      @php
        $positionOrder = [
          'President',
          'Vice President for Internal Affairs',
          'Vice President for External Affairs',
          'Secretary',
          'Treasurer',
          'Auditor',
          'Business Manager',
          'P.R.O',
          '1st Year Representative',
          '2nd Year Representative',
          '3rd Year Representative',
          '4th Year Representative',
        ];

        $rank = collect($positionOrder)->flip();

        // $results is an associative array: [position => items]
        $sortedResults = collect($results)->sortBy(function ($items, $pos) use ($rank) {
          $pos = trim((string) $pos);
          return $rank[$pos] ?? 9999; // unknown positions go last
        });
      @endphp

      {{-- RESULTS TABLES --}}
      <div class="space-y-6">
        @forelse($sortedResults as $position => $items)
          <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
              <div class="font-semibold">{{ $position }}</div>
              <div class="text-xs text-gray-500">
                {{ is_countable($items) ? count($items) : 0 }} candidate{{ (is_countable($items) && count($items) === 1) ? '' : 's' }}
              </div>
            </div>

            <div class="p-5 overflow-x-auto">
              <table class="min-w-full text-sm">
                <thead>
                  <tr class="text-left text-gray-600 border-b border-gray-100">
                    <th class="py-2 pr-4">Candidate</th>
                    <th class="py-2 pr-4">Partylist</th>
                    <th class="py-2 text-right">Votes</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($items as $row)
                    <tr class="border-b border-gray-50 hover:bg-gray-50">
                      <td class="py-2 pr-4 font-medium text-gray-900">{{ $row['name'] }}</td>
                      <td class="py-2 pr-4 text-gray-700">{{ $row['party_list'] }}</td>
                      <td class="py-2 text-right font-extrabold text-gray-900">{{ $row['votes'] }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="3" class="py-6 text-center text-gray-500">
                        No candidates tallied for this position yet.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        @empty
          <div class="bg-white rounded-xl shadow border border-gray-100 p-6">
            No votes yet.
          </div>
        @endforelse
      </div>

    </div>
  </main>

  <script>
    // Prevent double-click printing
    document.getElementById('printResultsForm')?.addEventListener('submit', function () {
      const btn = document.getElementById('printBtn');
      if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-not-allowed');
        btn.textContent = 'Printing...';
      }
    });
  </script>

</body>
</html>
