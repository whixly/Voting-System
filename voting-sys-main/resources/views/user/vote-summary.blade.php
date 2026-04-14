<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Vote Summary</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
  class="h-full overflow-hidden text-white bg-no-repeat bg-cover bg-center bg-green-700"
  style="background-image: url('{{ asset('assets/voting-bg.png') }}');"
>
  <div class="h-full relative flex flex-col">
    <div class="absolute inset-0 bg-green-950/75 pointer-events-none"></div>

    {{-- Scrollable content --}}
    <div class="relative flex-1 overflow-y-auto flex items-start justify-center p-4 py-6">
      <div class="w-full max-w-lg">

        {{-- Header --}}
        <div class="text-center mb-5">
          <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-500/20 border border-emerald-500/40 mb-3">
            <svg class="w-7 h-7 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
          </div>
          <h1 class="text-2xl font-bold tracking-tight">Vote Submitted!</h1>
          <p class="mt-1 text-slate-300 text-sm">Your receipt has been printed. Please verify it matches the list below.</p>
        </div>

        {{-- Meta info --}}
        <div class="rounded-2xl border border-slate-700 bg-white/5 px-5 py-3 mb-4 flex flex-wrap gap-x-6 gap-y-1 text-sm">
          <div>
            <span class="text-slate-400">Organization:</span>
            <span class="ml-1 font-semibold text-white">{{ $summary['org'] }}</span>
          </div>
          <div>
            <span class="text-slate-400">Voter ID:</span>
            <span class="ml-1 font-mono text-white">{{ $summary['voter_id'] }}</span>
          </div>
          <div>
            <span class="text-slate-400">Cast at:</span>
            <span class="ml-1 text-white">{{ $summary['cast_at'] }}</span>
          </div>
          @if(!$summary['print_ok'])
            <div class="w-full text-amber-400 text-xs font-semibold">
              ⚠ Receipt printer did not respond. Please contact the administrator.
            </div>
          @endif
        </div>

        {{-- Vote list --}}
        <div class="rounded-2xl border border-slate-700 bg-white/5 overflow-hidden mb-5">
          <div class="px-5 py-3 border-b border-slate-700/60 bg-white/5">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Your Votes</p>
          </div>

          <ul class="divide-y divide-slate-700/50">
            @foreach($summary['rows'] as $row)
              <li class="flex items-center justify-between px-5 py-3 gap-4">
                <div class="text-xs text-slate-400 w-2/5 leading-tight">{{ $row['position'] }}</div>
                <div class="flex-1 text-right">
                  @if($row['abstain'])
                    <span class="inline-block text-xs font-bold uppercase tracking-wide text-slate-400 bg-slate-700/50 px-2 py-0.5 rounded-lg">
                      Abstain
                    </span>
                  @else
                    <span class="text-sm font-bold text-white">{{ $row['candidate'] }}</span>
                  @endif
                </div>
              </li>
            @endforeach
          </ul>
        </div>

        {{-- Instruction --}}
        <p class="text-center text-slate-400 text-xs mb-5">
          Compare this list with your printed receipt. If there is a discrepancy, contact the administrator <strong class="text-white">before</strong> leaving the kiosk.
        </p>

        {{-- Done button — logs out --}}
        <form method="POST" action="{{ route('fingerprint.logout') }}">
          @csrf
          <button
            type="submit"
            class="w-full rounded-2xl bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700
                   font-bold text-base py-4 transition"
          >
            Done — Log Out
          </button>
        </form>

      </div>
    </div>
  </div>
</body>
</html>
