<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Voters Login</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    [x-cloak] { display: none !important; }

    @keyframes fp-scan {
      0%   { transform: translateY(-42px); opacity: 1; }
      50%  { transform: translateY(42px);  opacity: 1; }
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
  class="h-full overflow-hidden text-white bg-no-repeat bg-cover bg-center"
  style="background-image: url('{{ asset('/assets/bgloginreg.png') }}');"
  x-data="fingerprintLogin()"
  x-cloak
>
  {{-- Toast container — screen center --}}
  <div class="fixed inset-0 z-50 flex items-center justify-center pointer-events-none">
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
        <span class="shrink-0 mt-0.5" x-text="{'success':'✓','error':'✕','warning':'⚠','info':'ℹ'}[toast.type]"></span>
        <span class="flex-1 leading-snug" x-text="toast.message"></span>
        <button @click="removeToast(toast.id)" class="shrink-0 opacity-50 hover:opacity-100 transition-opacity">✕</button>
      </div>
    </template>
    </div>
  </div>
  {{-- Full-height overlay + scroll container --}}
  <div class="h-full relative">
    <div class="absolute inset-0 bg-green-950/70 pointer-events-none"></div>

    <div class="relative h-full overflow-y-auto flex items-center justify-center p-4">
      <div class="w-full max-w-sm my-auto">

        {{-- Header --}}
        <div class="text-center mb-4 sm:mb-6">
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Voters Login</h1>
          <p class="mt-1 text-slate-300 text-sm">Enter your ID, then tap the sensor to scan.</p>
        </div>


        {{-- Card --}}
        <div class="rounded-3xl border border-slate-700 bg-green-900/60 shadow-xl p-5 sm:p-7">
          <form id="loginForm" method="POST" action="{{ route('fingerprint.login.store') }}">
            @csrf

            {{-- ID Number --}}
            <div class="mb-4 sm:mb-6">
              <label class="block text-sm font-semibold text-slate-200 mb-1.5">ID Number</label>
              <input
                type="text"
                name="id_number"
                x-model="idNumber"
                value="{{ old('id_number') }}"
                inputmode="numeric"
                autocomplete="off"
                autofocus
                class="w-full rounded-2xl border border-slate-600 bg-slate-950/50 px-4 py-3
                       text-base text-white placeholder:text-slate-500
                       focus:outline-none focus:ring-4 focus:ring-emerald-500/30 focus:border-emerald-500"
                placeholder="e.g. 2026-00001"
                required
              />
            </div>

            @php
              $needBackup =
                session('fp_require_password', false)
                && old('id_number')
                && (old('id_number') === session('fp_login_id'));
            @endphp

            @if($needBackup)
              <div class="mb-4 rounded-2xl border border-amber-600/40 bg-amber-900/20 px-4 py-3 text-amber-200 text-sm">
                Fingerprint failed 3 times. Please enter your backup password.
              </div>

              <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-200 mb-1.5">Backup Password</label>
                <input
                  type="password"
                  name="input_password"
                  autocomplete="current-password"
                  class="w-full rounded-2xl border border-slate-600 bg-slate-950/50 px-4 py-3
                         text-base text-white placeholder:text-slate-500
                         focus:outline-none focus:ring-4 focus:ring-emerald-500/30 focus:border-emerald-500"
                  placeholder="Enter backup password"
                  required
                />
                <a href="{{ route('input_password.reset') }}"
                   class="mt-2 inline-block text-amber-300 hover:text-amber-200 underline underline-offset-4 text-sm">
                  Forgot password? Reset here
                </a>
              </div>

              <button
                type="submit"
                class="w-full rounded-2xl bg-emerald-600 hover:bg-emerald-500 font-bold text-base py-3 transition"
              >
                Login &amp; Cast Vote
              </button>

            @else

              {{-- FINGERPRINT SENSOR PAD --}}
              <div class="flex flex-col items-center">

                <p class="text-xs text-slate-400 mb-3 text-center">
                  <span x-show="!idNumber">Enter your ID number first.</span>
                  <span x-show="idNumber && !scanning && !verified">Tap the sensor to scan your fingerprint.</span>
                  <span x-show="scanning">Keep your finger on the sensor...</span>
                  <span x-show="verified" class="text-emerald-400 font-semibold">Fingerprint verified! Logging in...</span>
                </p>

                {{-- Sensor pad — scales with viewport, never overflows --}}
                <button
                  type="button"
                  class="relative rounded-full focus:outline-none transition-all duration-300 select-none"
                  style="width:min(13rem,55vw,55vh);height:min(13rem,55vw,55vh);"
                  :class="{
                    'opacity-40 cursor-not-allowed':  !idNumber || verified,
                    'cursor-pointer active:scale-95': idNumber && !scanning && !verified,
                    'ring-4 ring-offset-4 ring-offset-green-900 ring-emerald-400': scanning,
                    'ring-4 ring-offset-4 ring-offset-green-900 ring-emerald-500': verified,
                  }"
                  :disabled="!idNumber || scanning || verified"
                  @click="startScan()"
                >
                  <div
                    class="absolute inset-0 rounded-full transition-colors duration-500"
                    :class="{'bg-slate-800/60': !scanning && !verified, 'bg-emerald-950/80': scanning || verified}"
                  ></div>

                  <div x-show="scanning" class="absolute inset-1 rounded-full border-2 border-emerald-400 fp-pulse-ring"></div>
                  <div x-show="scanning" class="absolute inset-4 rounded-full border border-emerald-300 fp-pulse-ring" style="animation-delay:0.5s"></div>

                  <div class="absolute inset-0 flex items-center justify-center">
                    <div class="relative overflow-hidden" style="width:min(8rem,34vw,34vh);height:min(8rem,34vw,34vh);">
                      <svg viewBox="0 0 100 120" fill="none" xmlns="http://www.w3.org/2000/svg"
                        class="w-full h-full transition-colors duration-500"
                        :class="{'text-slate-500': !scanning && !verified, 'text-emerald-400 fp-glow': scanning || verified}">
                        <defs><clipPath id="fp-clip-login"><rect x="5" y="8" width="90" height="104" rx="10"/></clipPath></defs>
                        <g clip-path="url(#fp-clip-login)" stroke="currentColor" stroke-width="2.6" fill="none" stroke-linecap="round">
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
                      <div x-show="scanning" class="absolute left-0 right-0 h-px fp-scan-line"
                        style="top:50%;box-shadow:0 0 10px 4px rgba(16,185,129,0.6);background:rgba(16,185,129,0.95);"></div>
                    </div>
                  </div>

                  <template x-if="verified">
                    <div class="absolute bottom-4 right-4 bg-emerald-500 rounded-full p-1.5 pointer-events-none">
                      <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                      </svg>
                    </div>
                  </template>

                  <div class="absolute bottom-4 left-0 right-0 flex justify-center pointer-events-none">
                    <span class="text-[10px] font-semibold tracking-widest uppercase transition-colors duration-300"
                      :class="{'text-slate-500':!idNumber,'text-slate-300':idNumber&&!scanning&&!verified,'text-emerald-400 animate-pulse':scanning,'text-emerald-400':verified}"
                      x-text="verified?'Verified!':scanning?'Scanning...':'Tap to scan'"></span>
                  </div>
                </button>

              </div>

            @endif

            <div class="flex items-center justify-between mt-4 pt-3 border-t border-slate-700/50 text-xs">
              <a href="{{ route('fingerprint.register') }}" class="text-sky-300 hover:text-sky-200 underline underline-offset-4">
                Register fingerprint
              </a>
              <a href="{{ route('welcome') }}" class="text-slate-400 hover:text-white underline underline-offset-4">
                Back to Kiosk
              </a>
            </div>

          </form>
        </div>

        <div class="text-center mt-3 text-slate-500 text-[10px] tracking-wide uppercase">
          Touch screen ready &bull; Kiosk UI
        </div>

      </div>
    </div>
  </div>

  <script>
    document.addEventListener('click', () => {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
      }
    }, { once: true });

    function fingerprintLogin() {
      return {
        idNumber: '{{ old('id_number') }}',
        scanning: false,
        verified: false,

        toasts: [],
        _toastId: 0,
        showToast(message, type = 'info', duration = 5000) {
          const id = ++this._toastId;
          this.toasts.push({ id, message, type });
          if (duration > 0) setTimeout(() => this.removeToast(id), duration);
        },
        removeToast(id) { this.toasts = this.toasts.filter(t => t.id !== id); },

        init() {
          @if(session('success'))
            this.showToast(@js(session('success')), 'success');
          @endif
          @foreach($errors->all() as $e)
            this.showToast(@js($e), 'error');
          @endforeach
        },

        async startScan() {
          if (!this.idNumber || this.scanning || this.verified) return;

          this.scanning = true;

          try {
            const resp = await fetch('{{ route('fingerprint.scan.verify') }}', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
              },
              body: JSON.stringify({ id_number: this.idNumber }),
            });

            const data = await resp.json();

            if (!resp.ok || !data.ok) {
              this.scanning = false;
              this.showToast(data.message || 'Fingerprint scan failed. Try again.', 'error');
              return;
            }

            // Verified — flash then submit
            this.scanning = false;
            this.verified = true;
            await new Promise(r => setTimeout(r, 800));
            document.getElementById('loginForm').submit();

          } catch (e) {
            this.scanning = false;
            this.showToast('Could not reach fingerprint service. Check the Pi is on.', 'error');
          }
        },
      }
    }
  </script>
</body>
</html>
