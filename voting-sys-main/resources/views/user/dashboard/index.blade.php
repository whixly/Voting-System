{{-- resources/views/user/dashboard.blade.php (Kiosk Vote) --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Voter Dashboard</title>

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    [x-cloak] { display: none !important; }

    @keyframes fp-scan {
      0%   { transform: translateY(-42px); opacity: 1; }
      48%  { opacity: 1; }
      50%  { transform: translateY(42px);  opacity: 1; }
      98%  { opacity: 1; }
      100% { transform: translateY(-42px); opacity: 1; }
    }
    @keyframes fp-pulse-ring {
      0%, 100% { transform: scale(0.94); opacity: 0.25; }
      50%       { transform: scale(1.06); opacity: 0.55; }
    }
    @keyframes fp-glow {
      0%, 100% { opacity: 0.6; }
      50%       { opacity: 1;   }
    }
    .fp-scan-line  { animation: fp-scan       2s  ease-in-out infinite; }
    .fp-pulse-ring { animation: fp-pulse-ring 1.6s ease-in-out infinite; }
    .fp-glow       { animation: fp-glow       1.6s ease-in-out infinite; }
  </style>
</head>

<body
  class="h-screen overflow-hidden text-white select-none bg-no-repeat bg-cover bg-center bg-green-700 flex flex-col"
  style="background-image: url('{{ asset('assets/voting-bg.png') }}');"
  x-data="kioskVote()"
  x-cloak
>

  {{-- Toast container — screen center --}}
  <div class="fixed inset-0 z-[70] flex items-center justify-center pointer-events-none">
    <div class="flex flex-col gap-2 w-full max-w-sm px-4">
    <template x-for="toast in toasts" :key="toast.id">
      <div
        class="pointer-events-auto flex items-start gap-3 rounded-2xl px-4 py-3 shadow-2xl border text-sm font-semibold"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        :class="{
          'bg-emerald-900 border-emerald-500/60 text-emerald-100': toast.type === 'success',
          'bg-rose-900   border-rose-500/60   text-rose-100':    toast.type === 'error',
          'bg-amber-900  border-amber-500/60  text-amber-100':   toast.type === 'warning',
          'bg-slate-800  border-slate-500/60  text-slate-100':   toast.type === 'info',
        }"
      >
        {{-- Icon --}}
        <span class="shrink-0 mt-0.5 text-base" x-text="{
          success: '✓',
          error:   '✕',
          warning: '⚠',
          info:    'ℹ',
        }[toast.type] ?? 'ℹ'"></span>

        <span class="flex-1 leading-snug" x-text="toast.message"></span>

        <button
          @click="removeToast(toast.id)"
          class="shrink-0 opacity-50 hover:opacity-100 transition-opacity text-base leading-none"
        >✕</button>
      </div>
    </template>
    </div>
  </div>

  <main class="flex-1 flex flex-col overflow-hidden">
    {{-- Top header bar --}}
    <div class="shrink-0 max-w-7xl w-full mx-auto px-3 sm:px-6 pt-3 sm:pt-5 pb-2">
      <h2 class="text-lg sm:text-2xl font-extrabold tracking-tight text-white">PnC Voting Kiosk</h2>
    </div>

    {{-- Scrollable content area --}}
    <div class="flex-1 overflow-y-auto">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 pt-2 pb-24 sm:pb-28">


      @if(!$election)
        <div class="bg-white rounded-2xl shadow border border-gray-100 p-8 text-gray-900">
          <p class="text-lg font-semibold">No election assigned for your department.</p>
          @if(!empty($message))
            <p class="text-sm text-gray-500 mt-2">{{ $message }}</p>
          @endif
          @php $deptDebug = trim((string)(auth('voter')->user()->department ?? '')); @endphp
          @if($deptDebug !== '')
            <p class="text-sm text-gray-400 mt-1">Your department on file: <span class="font-mono text-gray-700">{{ $deptDebug }}</span></p>
          @else
            <p class="text-sm text-red-500 mt-1">Your account has no department set. Please contact the administrator.</p>
          @endif
        </div>
      @else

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

          $orgName  = trim((string) ($election->organization_name ?? ''));
          $logoFile = $logoMap[$orgName] ?? null;

          // Fallback: check for a slug-named file uploaded via admin panel
          if (!$logoFile && $orgName !== '') {
              $slug = \Illuminate\Support\Str::slug($orgName);
              foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
                  if (file_exists(public_path("assets/organizations-logos/{$slug}.{$ext}"))) {
                      $logoFile = "{$slug}.{$ext}";
                      break;
                  }
              }
          }

          $logoUrl  = $logoFile ? asset('assets/organizations-logos/' . rawurlencode($logoFile)) : null;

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

        {{-- ELECTION CARD --}}
        <section class="bg-white rounded-2xl shadow border border-emerald-100 p-6 mb-6 text-gray-900">
          <div class="flex items-center gap-3 mt-1">
            @if($logoUrl)
              <img
                src="{{ $logoUrl }}"
                alt="{{ $orgName }} Logo"
                class="w-10 h-10 rounded-full object-cover border border-gray-200 bg-white"
                loading="lazy"
              >
            @else
              <div class="w-10 h-10 rounded-full border border-gray-200 bg-gray-100 flex items-center justify-center text-[10px] text-gray-500">
                N/A
              </div>
            @endif

            <h3 class="text-2xl font-bold text-gray-900">
              {{ $election->organization_name }}
            </h3>
          </div>

          <p class="text-sm text-gray-600 mt-2">
            Dates:
            <span class="font-medium">{{ \Carbon\Carbon::parse($election->start_date)->format('Y-m-d') }}</span>
            to
            <span class="font-medium">{{ \Carbon\Carbon::parse($election->end_date)->format('Y-m-d') }}</span>
            <span class="text-gray-300">•</span>
            Status: <span class="font-medium">{{ ucfirst($election->status) }}</span>
          </p>

          <div class="mt-4 flex items-center gap-2">
            <div class="text-sm text-gray-700">
              Completed: <span class="font-semibold" x-text="completed"></span>/<span class="font-semibold" x-text="total"></span>
            </div>
            <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
              <div class="h-2 bg-emerald-600" :style="`width:${total ? (completed/total*100) : 0}%`"></div>
            </div>
          </div>
        </section>

        {{-- VOTE FORM --}}
        <form id="voteForm" method="POST" action="{{ route('user.vote.store') }}" @submit="onSubmit">
          @csrf
          <input type="hidden" name="election_id" value="{{ $election->id }}"/>

          <div class="space-y-8">
          @foreach($sortedCandidatesGrouped as $position => $items)
            <section
              id="pos-{{ $loop->index }}"
              class="bg-white rounded-2xl shadow border border-emerald-100 overflow-hidden text-gray-900 scroll-mt-6"
              style="scroll-margin-top: 16px;"
            >
              <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-100">
                <div class="flex items-start justify-between gap-4">
                  <div>
                    <p class="text-sm text-emerald-700">Position</p>
                    <h4 class="text-xl font-bold text-gray-900">{{ $position }}</h4>
                    <p class="text-sm text-gray-600 mt-1">Select exactly one candidate or choose Abstain.</p>
                  </div>

                  <label
                    class="flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 cursor-pointer hover:border-emerald-400"
                    :class="(choices[@js($position)] == 'abstain') ? 'ring-4 ring-emerald-200 border-emerald-400' : ''"
                  >
                    <span class="text-sm font-semibold text-gray-700">Abstain</span>
                    <input
                      type="radio"
                      class="w-6 h-6 text-emerald-600 focus:ring-emerald-500"
                      name="choices[{{ $position }}]"
                      value="abstain"
                      required
                      @change="selectCandidate(@js($position), 'abstain', {{ $loop->index }})"
                    />
                  </label>
                </div>

                <p class="text-xs text-gray-500 mt-2">
                  Choosing Abstain means no vote for this position.
                </p>
              </div>

              <div class="p-6">
                @if($items->isEmpty())
                  <p class="text-gray-600">No candidates for this position.</p>
                @else
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($items as $c)
                      <label
                        class="block rounded-2xl border border-gray-200 p-4 cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/40 transition"
                        :class="(choices[@js($position)] == '{{ $c->id }}') ? 'ring-4 ring-emerald-200 border-emerald-400 bg-emerald-50/60' : ''"
                      >
                        <div class="flex items-start gap-4">
                          <div class="w-16 h-16 rounded-xl bg-gray-100 flex items-center justify-center overflow-hidden shrink-0 border border-gray-200">
                            @if($c->photo_path)
                              <img src="{{ asset($c->photo_path) }}" alt="photo" class="w-full h-full object-cover">
                            @else
                              <span class="text-xs text-gray-500">No Photo</span>
                            @endif
                          </div>

                          <div class="flex-1">
                            <div class="flex items-center justify-between gap-3">
                              <p class="text-lg font-extrabold text-gray-900">{{ $c->name }}</p>

                              <input
                                type="radio"
                                class="w-6 h-6 text-emerald-600 focus:ring-emerald-500"
                                name="choices[{{ $position }}]"
                                value="{{ $c->id }}"
                                required
                                @change="selectCandidate(@js($position), $event.target.value, {{ $loop->parent->index }})"
                              />
                            </div>

                            <p class="text-sm text-gray-600 mt-1">
                              Partylist: <span class="font-semibold text-gray-800">{{ $c->party_list ?: 'Independent' }}</span>
                            </p>

                            @if($c->platform)
                              <p class="text-sm text-gray-700 mt-2">
                                {{ \Illuminate\Support\Str::limit($c->platform, 120) }}
                              </p>
                            @endif
                          </div>
                        </div>
                      </label>
                    @endforeach
                  </div>
                @endif
              </div>
            </section>
          @endforeach
          </div>

          {{-- Sticky kiosk action bar --}}
          <div class="fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur border-t border-emerald-100">
            <div class="max-w-7xl mx-auto p-4 flex items-center gap-3">
              <div class="text-sm text-gray-800">
                Completed: <span class="font-bold" x-text="completed"></span>/<span class="font-bold" x-text="total"></span>
              </div>

              {{-- Cancel Voting --}}
              <button
                type="button"
                class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium text-gray-900 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="submitting || verifyingFingerprint || formLocked || cancelLocked"
                @click="handleCancelVoting()"
              >
                <span x-show="!cancelLocked">Cancel Voting</span>
                <span x-show="cancelLocked">Processing...</span>
              </button>

              {{-- Submit Vote --}}
              <button
                type="button"
                class="ml-auto px-6 py-4 rounded-2xl text-base font-bold bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="completed !== total || submitting || verifyingFingerprint || formLocked || cancelLocked"
                @click="openSubmitFlow()"
              >
                <span x-show="!verifyingFingerprint && !submitting && !formLocked">Submit Vote</span>
                <span x-show="verifyingFingerprint">Verifying Fingerprint...</span>
                <span x-show="submitting || formLocked">Submitting Vote...</span>
              </button>
            </div>
          </div>

          {{-- Fingerprint modal --}}
          <div x-show="fingerprintOpen" class="fixed inset-0 z-50 flex items-center justify-center p-6">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="!verifyingFingerprint && !formLocked && (fingerprintOpen=false)"></div>

            <div class="relative bg-white w-full max-w-sm rounded-3xl shadow-2xl border border-gray-100 p-5 sm:p-8 text-gray-900 text-center">

              <h5 class="text-2xl font-extrabold tracking-tight">Fingerprint Verification</h5>
              <p class="text-sm text-gray-500 mt-1">
                <span x-show="!verifyingFingerprint && !fingerprintError">Press and hold the sensor to scan.</span>
                <span x-show="verifyingFingerprint">Keep your finger on the sensor...</span>
                <span x-show="fingerprintError && !verifyingFingerprint">Tap the sensor to try again.</span>
              </p>

              {{-- THE SENSOR PAD — tap/click to scan --}}
              <div class="mt-5 sm:mt-7 flex justify-center">
                <button
                  type="button"
                  class="relative rounded-full focus:outline-none transition-all duration-300 select-none"
                  style="width:min(13rem,70vw);height:min(13rem,70vw);"
                  :class="{
                    'cursor-pointer active:scale-95':   !verifyingFingerprint && !formLocked && !submitting,
                    'cursor-not-allowed opacity-60':     formLocked || submitting,
                    'ring-4 ring-offset-4 ring-emerald-300': verifyingFingerprint,
                    'ring-4 ring-offset-4 ring-rose-300':    fingerprintError && !verifyingFingerprint,
                  }"
                  :disabled="verifyingFingerprint || submitting || formLocked"
                  @click="!fingerprintError ? verifyFingerprint() : retryFingerprint()"
                  title="Tap to scan fingerprint"
                >
                  {{-- Sensor background --}}
                  <div
                    class="absolute inset-0 rounded-full transition-colors duration-500"
                    :class="{
                      'bg-gray-100':    !verifyingFingerprint && !fingerprintError && !fingerprintVerified,
                      'bg-emerald-50':  verifyingFingerprint || fingerprintVerified,
                      'bg-rose-50':     fingerprintError && !verifyingFingerprint,
                    }"
                  ></div>

                  {{-- Outer pulse ring while scanning --}}
                  <div
                    x-show="verifyingFingerprint"
                    class="absolute inset-1 rounded-full border-2 border-emerald-400 fp-pulse-ring"
                  ></div>

                  {{-- Second pulse ring (staggered) --}}
                  <div
                    x-show="verifyingFingerprint"
                    class="absolute inset-3 rounded-full border border-emerald-300 fp-pulse-ring"
                    style="animation-delay:0.5s"
                  ></div>

                  {{-- Fingerprint SVG + scan line --}}
                  <div class="absolute inset-0 flex items-center justify-center">
                    <div class="relative overflow-hidden" style="width:min(8rem,42vw);height:min(8rem,42vw);">

                      <svg
                        viewBox="0 0 100 120"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        class="w-full h-full transition-colors duration-500"
                        :class="{
                          'text-gray-300':                  !verifyingFingerprint && !fingerprintError && !fingerprintVerified,
                          'text-emerald-500 fp-glow':       verifyingFingerprint || fingerprintVerified,
                          'text-rose-400':                  fingerprintError && !verifyingFingerprint,
                        }"
                      >
                        <defs>
                          <clipPath id="fp-clip-modal">
                            <rect x="5" y="8" width="90" height="104" rx="10"/>
                          </clipPath>
                        </defs>
                        <g clip-path="url(#fp-clip-modal)" stroke="currentColor" stroke-width="2.6" fill="none" stroke-linecap="round">
                          <ellipse cx="50" cy="62" rx="6"  ry="5"/>
                          <ellipse cx="50" cy="62" rx="12" ry="10"/>
                          <ellipse cx="50" cy="62" rx="18" ry="15"/>
                          <ellipse cx="50" cy="62" rx="24" ry="21"/>
                          <ellipse cx="50" cy="62" rx="30" ry="27"/>
                          <ellipse cx="50" cy="62" rx="36" ry="32"/>
                          <ellipse cx="50" cy="62" rx="42" ry="38"/>
                          <ellipse cx="50" cy="62" rx="48" ry="44"/>
                        </g>
                      </svg>

                      {{-- Scan line (sweeps while verifying) --}}
                      <div
                        x-show="verifyingFingerprint"
                        class="absolute left-0 right-0 h-px fp-scan-line"
                        style="top:50%; box-shadow:0 0 10px 4px rgba(16,185,129,0.6); background:rgba(16,185,129,0.95);"
                      ></div>
                    </div>
                  </div>

                  {{-- Success checkmark badge --}}
                  <template x-if="fingerprintVerified && !verifyingFingerprint">
                    <div class="absolute bottom-4 right-4 bg-emerald-500 rounded-full p-1.5 pointer-events-none">
                      <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                      </svg>
                    </div>
                  </template>

                  {{-- Error X badge --}}
                  <template x-if="fingerprintError && !verifyingFingerprint">
                    <div class="absolute bottom-4 right-4 bg-rose-100 rounded-full p-1.5 pointer-events-none">
                      <svg class="w-5 h-5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                      </svg>
                    </div>
                  </template>

                  {{-- Idle tap hint --}}
                  <template x-if="!verifyingFingerprint && !fingerprintError && !fingerprintVerified">
                    <div class="absolute bottom-4 left-0 right-0 flex justify-center pointer-events-none">
                      <span class="text-[11px] font-semibold text-gray-400 tracking-wide uppercase">Tap to scan</span>
                    </div>
                  </template>

                  {{-- Scanning label --}}
                  <template x-if="verifyingFingerprint">
                    <div class="absolute bottom-4 left-0 right-0 flex justify-center pointer-events-none">
                      <span class="text-[11px] font-semibold text-emerald-500 tracking-wide uppercase animate-pulse">Scanning...</span>
                    </div>
                  </template>

                  {{-- Verified label --}}
                  <template x-if="fingerprintVerified && !verifyingFingerprint">
                    <div class="absolute bottom-4 left-0 right-0 flex justify-center pointer-events-none">
                      <span class="text-[11px] font-semibold text-emerald-600 tracking-wide uppercase">Verified!</span>
                    </div>
                  </template>

                </button>
              </div>

              {{-- Error message --}}
              <p
                x-show="fingerprintError"
                class="mt-4 text-sm font-medium text-rose-600 min-h-[1.25rem]"
                x-text="fingerprintError"
              ></p>

              {{-- Cancel --}}
              <div class="mt-6">
                <button
                  type="button"
                  class="px-6 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                  :disabled="verifyingFingerprint || submitting || formLocked"
                  @click="fingerprintOpen=false"
                >
                  Cancel
                </button>
              </div>

            </div>
          </div>

          {{-- Loading overlay --}}
          <div x-show="submitting || formLocked || cancelLocked" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm">
            <div class="bg-white rounded-3xl p-8 shadow-2xl border border-gray-100 text-center max-w-xs w-full mx-4">

              {{-- Fingerprint visualization --}}
              <div class="flex justify-center mb-5">
                <div class="relative w-32 h-32 flex items-center justify-center">
                  <div class="absolute inset-0 rounded-full bg-emerald-50 fp-pulse-ring"></div>
                  <div class="relative z-10 w-20 h-20 overflow-hidden">
                    <svg viewBox="0 0 100 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full text-emerald-500 fp-glow">
                      <defs>
                        <clipPath id="fp-clip-overlay">
                          <rect x="5" y="8" width="90" height="104" rx="10"/>
                        </clipPath>
                      </defs>
                      <g clip-path="url(#fp-clip-overlay)" stroke="currentColor" stroke-width="2.6" fill="none" stroke-linecap="round">
                        <ellipse cx="50" cy="62" rx="6"  ry="5"/>
                        <ellipse cx="50" cy="62" rx="12" ry="10"/>
                        <ellipse cx="50" cy="62" rx="18" ry="15"/>
                        <ellipse cx="50" cy="62" rx="24" ry="21"/>
                        <ellipse cx="50" cy="62" rx="30" ry="27"/>
                        <ellipse cx="50" cy="62" rx="36" ry="32"/>
                        <ellipse cx="50" cy="62" rx="42" ry="38"/>
                        <ellipse cx="50" cy="62" rx="48" ry="44"/>
                      </g>
                    </svg>
                    <div
                      class="absolute left-0 right-0 h-px fp-scan-line"
                      style="top:50%; box-shadow:0 0 8px 3px rgba(16,185,129,0.55); background:rgba(16,185,129,0.9);"
                    ></div>
                  </div>
                </div>
              </div>

              <div class="text-lg font-bold text-gray-900" x-text="cancelLocked ? 'Logging out...' : 'Submitting vote...'"></div>
              <div class="text-sm text-gray-500 mt-1">Please do not close the screen.</div>

              {{-- Bouncing dots --}}
              <div class="mt-4 flex justify-center gap-1.5">
                <div class="w-2 h-2 bg-emerald-500 rounded-full animate-bounce" style="animation-delay:0ms"></div>
                <div class="w-2 h-2 bg-emerald-500 rounded-full animate-bounce" style="animation-delay:150ms"></div>
                <div class="w-2 h-2 bg-emerald-500 rounded-full animate-bounce" style="animation-delay:300ms"></div>
              </div>

            </div>
          </div>

        </form>

        {{-- LOGOUT FORM OUTSIDE voteForm --}}
        <form id="logoutForm" method="POST" action="{{ route('fingerprint.logout') }}" class="hidden">
          @csrf
        </form>

      @endif

    </div>{{-- /inner px wrapper --}}
    </div>{{-- /overflow-y-auto --}}
  </main>

  <script>
    document.addEventListener('click', () => {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
      }
    }, { once: true });

    function kioskVote() {
      return {
        choices: {},
        total: {{ $election ? $sortedCandidatesGrouped->count() : 0 }},
        completed: 0,

        submitting: false,
        formLocked: false,
        cancelLocked: false,

        fingerprintOpen: false,
        verifyingFingerprint: false,
        fingerprintVerified: false,
        autoSubmittingAfterFingerprint: false,
        fingerprintMessage: 'Press the sensor to scan.',
        fingerprintError: '',

        verifyUrl: @js($election ? route('user.vote.verify-fingerprint') : ''),
        csrfToken: @js(csrf_token()),
        electionId: @js($election ? $election->id : null),

        // ── Toast system ──────────────────────────────────────────
        toasts: [],
        _toastId: 0,

        showToast(message, type = 'info', duration = 5000) {
          const id = ++this._toastId;
          this.toasts.push({ id, message, type });
          if (duration > 0) setTimeout(() => this.removeToast(id), duration);
        },

        removeToast(id) {
          this.toasts = this.toasts.filter(t => t.id !== id);
        },
        // ─────────────────────────────────────────────────────────

        recalc() {
          let count = 0;
          @if($election)
            @foreach($sortedCandidatesGrouped as $position => $items)
              if (this.choices[@js($position)]) count++;
            @endforeach
          @endif
          this.completed = count;
        },

        selectCandidate(position, candidateId, sectionIndex) {
          if (this.formLocked || this.cancelLocked || this.submitting || this.verifyingFingerprint) return;

          this.choices[position] = String(candidateId);
          this.fingerprintVerified = false;
          this.autoSubmittingAfterFingerprint = false;
          this.recalc();

          this.$nextTick(() => {
            this.scrollToNext(sectionIndex);
          });
        },

        scrollToNext(sectionIndex) {
          const next = document.getElementById(`pos-${sectionIndex + 1}`);
          if (!next) return;
          next.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        openSubmitFlow() {
          if (this.completed !== this.total || this.submitting || this.verifyingFingerprint || this.formLocked || this.cancelLocked) {
            if (this.completed !== this.total) {
              this.showToast(`Please complete all ${this.total} position(s) before submitting. (${this.completed}/${this.total} done)`, 'warning');
            }
            return;
          }

          this.fingerprintError    = '';
          this.fingerprintVerified = false;
          this.fingerprintMessage  = 'Press the sensor to scan.';
          this.fingerprintOpen     = true;
        },

        retryFingerprint() {
          this.fingerprintError = '';
          this.fingerprintMessage = 'Press the sensor to scan.';
          this.verifyFingerprint();
        },

        async verifyFingerprint() {
          if (this.verifyingFingerprint || this.submitting || this.formLocked || this.cancelLocked) return;

          this.verifyingFingerprint = true;
          this.fingerprintError   = '';
          this.fingerprintMessage = 'Reading fingerprint...';

          // Simulate sensor scan — 3 second read
          await new Promise(r => setTimeout(r, 3000));

          // Show verified flash before closing
          this.verifyingFingerprint = false;
          this.fingerprintVerified  = true;
          this.fingerprintMessage   = 'Fingerprint verified!';

          await new Promise(r => setTimeout(r, 800));

          // Proceed to submit
          this.autoSubmittingAfterFingerprint = true;
          this.fingerprintOpen = false;
          this.formLocked      = true;
          this.submitting      = true;

          this.$nextTick(() => {
            const form = document.getElementById('voteForm');
            if (form) form.requestSubmit();
          });
        },

        handleCancelVoting() {
          if (this.cancelLocked || this.formLocked || this.submitting || this.verifyingFingerprint) return;

          const ok = confirm('Cancel voting and logout now?');
          if (!ok) return;

          this.cancelLocked = true;

          this.$nextTick(() => {
            const logoutForm = document.getElementById('logoutForm');
            if (logoutForm) {
              logoutForm.requestSubmit();
            }
          });
        },

        onSubmit(e) {
          if (!this.fingerprintVerified) {
            e.preventDefault();
            this.openSubmitFlow();
            return;
          }

          if (this.formLocked && !this.autoSubmittingAfterFingerprint) {
            e.preventDefault();
            return;
          }

          this.autoSubmittingAfterFingerprint = false;
          this.formLocked = true;
          this.submitting = true;
        },

        init() {
          this.recalc();

          // Seed toasts from server-side session/errors
          @if(session('success'))
            this.showToast(@js(session('success')), 'success');
          @endif
          @foreach($errors->all() as $e)
            this.showToast(@js($e), 'error');
          @endforeach

          history.pushState(null, '', location.href);
          window.addEventListener('popstate', () => {
            history.pushState(null, '', location.href);
          });
        }
      }
    }
  </script>

</body>
</html>