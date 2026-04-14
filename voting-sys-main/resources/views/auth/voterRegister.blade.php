<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Fingerprint Register</title>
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
  x-data="registerPage()"
  x-cloak
>
  {{-- Toast container — screen center --}}
  <div class="fixed inset-0 z-50 flex items-center justify-center pointer-events-none">
    <div class="flex flex-col gap-2 w-full max-w-sm px-4">
      <template x-for="toast in toasts" :key="toast.id">
        <div
          class="pointer-events-auto flex items-start gap-3 rounded-2xl px-4 py-3 shadow-2xl border text-sm font-semibold"
          x-transition:enter="transition ease-out duration-300"
          x-transition:enter-start="opacity-0 scale-95"
          x-transition:enter-end="opacity-100 scale-100"
          x-transition:leave="transition ease-in duration-200"
          x-transition:leave-start="opacity-100 scale-100"
          x-transition:leave-end="opacity-0 scale-95"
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

  <div class="h-full relative">
    <div class="absolute inset-0 bg-green-950/70 pointer-events-none"></div>

    <div class="relative h-full overflow-y-auto flex items-center justify-center p-4">
      <div class="w-full max-w-3xl my-auto">

        {{-- Header --}}
        <div class="text-center mb-4">
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Voter Fingerprint Registration</h1>
          <p class="mt-1 text-sm text-slate-300">
            Fill in your details, then tap the sensor to enroll your fingerprint.
          </p>
        </div>

        {{-- Card: two-column on md+, stacked on mobile --}}
        <div class="rounded-3xl border border-slate-700 bg-green-900/60 shadow-xl p-5 sm:p-7">
          <form id="fingerprintRegisterForm" method="POST" action="{{ route('fingerprint.register.store') }}">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

              {{-- LEFT — form fields --}}
              <div class="space-y-4">

                {{-- ID Number --}}
                <div>
                  <label class="block text-sm font-semibold text-slate-100 mb-1.5">ID Number</label>
                  <input
                    name="id_number"
                    x-model="idNumber"
                    value="{{ old('id_number') }}"
                    inputmode="numeric"
                    autocomplete="off"
                    autofocus
                    class="w-full rounded-2xl border border-slate-700 bg-green-950/40 px-4 py-3
                           text-base text-white placeholder:text-slate-500
                           focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                    placeholder="e.g. 2026-00001"
                    required
                  />
                </div>

                {{-- Organization --}}
                <div>
                  <label class="block text-sm font-semibold text-slate-100 mb-1.5">Organization / Department</label>
                  <select
                    name="organization_name"
                    x-model="orgName"
                    class="w-full rounded-2xl border border-slate-700 bg-green-950/40 px-4 py-3
                           text-base text-white
                           focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                    required
                  >
                    <option value="" disabled {{ old('organization_name') ? '' : 'selected' }}>Select your organization</option>
                    @foreach([
                      'Association of Computer Engineering Student',
                      'Association of Computer Science Student',
                      'Certified Industrial Engineering Student Organization',
                      'General Education Society',
                      'Junior Financial Executive',
                      'Junior Institute of Electronic Engineering of the Philippines',
                      'Junior Marketing Association',
                      'Junior Philippine Institute of Accountant',
                      'Mathematics Society',
                      'Nightingale Society',
                      'PnC Alibata',
                      'PnC English Era',
                      'PnC Social Science Society',
                      'Psychology Society',
                      'Society of Information Technology Student',
                    ] as $org)
                      <option value="{{ $org }}" {{ old('organization_name') === $org ? 'selected' : '' }}>{{ $org }}</option>
                    @endforeach
                  </select>
                </div>

                {{-- Backup PIN --}}
                <div>
                  <label class="block text-sm font-semibold text-slate-100 mb-1.5">Backup PIN / Password</label>
                  <input
                    type="password"
                    name="input_password"
                    x-model="password"
                    value="{{ old('input_password') }}"
                    autocomplete="new-password"
                    class="w-full rounded-2xl border border-slate-700 bg-green-950/40 px-4 py-3
                           text-base text-white placeholder:text-slate-500
                           focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                    placeholder="Create a backup PIN/password"
                    required
                  />
                </div>

                {{-- Confirm PIN --}}
                <div>
                  <label class="block text-sm font-semibold text-slate-100 mb-1.5">Confirm PIN / Password</label>
                  <input
                    type="password"
                    name="input_password_confirmation"
                    x-model="passwordConfirm"
                    autocomplete="new-password"
                    class="w-full rounded-2xl border border-slate-700 bg-green-950/40 px-4 py-3
                           text-base text-white placeholder:text-slate-500
                           focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                    placeholder="Re-type the backup PIN/password"
                    required
                  />
                </div>

                {{-- Footer links --}}
                <div class="flex items-center justify-between pt-1 text-xs">
                  <a href="{{ route('fingerprint.login') }}" class="text-sky-300 hover:text-sky-200 underline underline-offset-4">
                    Back to login
                  </a>
                  <a href="{{ route('welcome') }}" class="text-slate-300 hover:text-white underline underline-offset-4">
                    Back to Kiosk
                  </a>
                </div>

              </div>

              {{-- RIGHT — fingerprint sensor pad (only visible when form is ready) --}}
              <div class="flex flex-col items-center justify-center gap-4">

                {{-- Placeholder shown while fields are incomplete --}}
                <div
                  x-show="!formReady"
                  x-transition:leave="transition ease-in duration-200"
                  x-transition:leave-start="opacity-100"
                  x-transition:leave-end="opacity-0"
                  class="flex flex-col items-center justify-center gap-3 text-center h-full py-8"
                >
                  <div class="w-24 h-24 rounded-full border-2 border-dashed border-slate-600 flex items-center justify-center">
                    <svg class="w-10 h-10 text-slate-600" fill="none" viewBox="0 0 100 120" xmlns="http://www.w3.org/2000/svg">
                      <g stroke="currentColor" stroke-width="2.6" fill="none" stroke-linecap="round">
                        <ellipse cx="50" cy="62" rx="6"  ry="5"/>
                        <ellipse cx="50" cy="62" rx="14" ry="12"/>
                        <ellipse cx="50" cy="62" rx="22" ry="20"/>
                        <ellipse cx="50" cy="62" rx="30" ry="28"/>
                      </g>
                    </svg>
                  </div>
                  <p class="text-slate-500 text-xs">Complete all fields to<br>activate the fingerprint sensor.</p>
                </div>

                {{-- Sensor pad — only shown when form is ready --}}
                <template x-if="formReady">
                  <div
                    class="flex flex-col items-center gap-4 w-full"
                    x-transition:enter="transition ease-out duration-400"
                    x-transition:enter-start="opacity-0 scale-90"
                    x-transition:enter-end="opacity-100 scale-100"
                  >

                {{-- Status text --}}
                <p class="text-sm text-center text-slate-400 min-h-[1.25rem]">
                  <span x-show="!scanning && !enrolled">Tap the sensor to enroll your fingerprint.</span>
                  <span x-show="scanning">Keep your finger on the sensor...</span>
                  <span x-show="enrolled" class="text-emerald-400 font-semibold">Fingerprint enrolled! Submitting...</span>
                </p>

                {{-- Sensor pad --}}
                <button
                  type="button"
                  class="relative rounded-full focus:outline-none transition-all duration-300 select-none"
                  style="width:min(13rem,55vw,45vh);height:min(13rem,55vw,45vh);"
                  :class="{
                    'opacity-40 cursor-not-allowed': !formReady || enrolled,
                    'cursor-pointer active:scale-95': formReady && !scanning && !enrolled,
                    'ring-4 ring-offset-4 ring-offset-green-900 ring-emerald-400': scanning,
                    'ring-4 ring-offset-4 ring-offset-green-900 ring-emerald-500': enrolled,
                  }"
                  :disabled="!formReady || scanning || enrolled"
                  @click="startEnroll()"
                >
                  {{-- Background --}}
                  <div
                    class="absolute inset-0 rounded-full transition-colors duration-500"
                    :class="{'bg-slate-800/60': !scanning && !enrolled, 'bg-emerald-950/80': scanning || enrolled}"
                  ></div>

                  {{-- Pulse rings --}}
                  <div x-show="scanning" class="absolute inset-1 rounded-full border-2 border-emerald-400 fp-pulse-ring"></div>
                  <div x-show="scanning" class="absolute inset-4 rounded-full border border-emerald-300 fp-pulse-ring" style="animation-delay:0.5s"></div>

                  {{-- SVG + scan line --}}
                  <div class="absolute inset-0 flex items-center justify-center">
                    <div class="relative overflow-hidden" style="width:min(8rem,34vw,28vh);height:min(8rem,34vw,28vh);">

                      <svg viewBox="0 0 100 120" fill="none" xmlns="http://www.w3.org/2000/svg"
                        class="w-full h-full transition-colors duration-500"
                        :class="{
                          'text-slate-500':           !scanning && !enrolled,
                          'text-emerald-400 fp-glow': scanning || enrolled,
                        }"
                      >
                        <defs><clipPath id="fp-clip-reg"><rect x="5" y="8" width="90" height="104" rx="10"/></clipPath></defs>
                        <g clip-path="url(#fp-clip-reg)" stroke="currentColor" stroke-width="2.6" fill="none" stroke-linecap="round">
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

                      {{-- Scan line --}}
                      <div x-show="scanning"
                        class="absolute left-0 right-0 h-px fp-scan-line"
                        style="top:50%;box-shadow:0 0 10px 4px rgba(16,185,129,0.6);background:rgba(16,185,129,0.95);">
                      </div>

                    </div>
                  </div>

                  {{-- Enrolled checkmark badge --}}
                  <template x-if="enrolled">
                    <div class="absolute bottom-4 right-4 bg-emerald-500 rounded-full p-1.5 pointer-events-none">
                      <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                      </svg>
                    </div>
                  </template>

                  {{-- Label --}}
                  <div class="absolute bottom-4 left-0 right-0 flex justify-center pointer-events-none">
                    <span
                      class="text-[10px] font-semibold tracking-widest uppercase transition-colors duration-300"
                      :class="{
                        'text-slate-600': !formReady,
                        'text-slate-300': formReady && !scanning && !enrolled,
                        'text-emerald-400 animate-pulse': scanning,
                        'text-emerald-400': enrolled,
                      }"
                      x-text="enrolled ? 'Enrolled!' : scanning ? 'Scanning...' : 'Tap to enroll'"
                    ></span>
                  </div>

                </button>

                {{-- Enrollment steps --}}
                <div class="w-full rounded-2xl border border-slate-700 bg-green-950/30 px-4 py-3 text-xs text-slate-300">
                  <div class="font-semibold text-slate-100 uppercase tracking-wide mb-1 text-[10px]">Steps</div>
                  <ol class="list-decimal ml-4 space-y-0.5">
                    <li>Tap the sensor pad above.</li>
                    <li>Hold your finger still while scanning.</li>
                    <li>Wait for the enrolled confirmation.</li>
                  </ol>
                </div>

                  </div>{{-- end x-if inner div --}}
                </template>{{-- end x-if="formReady" --}}

              </div>
            </div>

          </form>
        </div>

        <div class="text-center mt-3 text-slate-400 text-[10px] tracking-wide uppercase">
          Touch screen ready &bull; Full screen kiosk UI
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

    function registerPage() {
      return {
        idNumber:        '{{ old('id_number') }}',
        orgName:         '{{ old('organization_name') }}',
        password:        '',
        passwordConfirm: '',

        scanning: false,
        enrolled: false,

        get formReady() {
          return this.idNumber.trim() !== ''
            && this.orgName.trim() !== ''
            && this.password.trim() !== ''
            && this.passwordConfirm.trim() !== '';
        },

        enrollStep: 'idle', // idle | first | lift | second | done

        async startEnroll() {
          if (!this.formReady || this.scanning || this.enrolled) return;

          this.scanning   = true;
          this.enrollStep = 'first';

          try {
            // Enroll blocks ~30-60 s (sensor does 2 scans internally)
            const resp = await fetch('{{ route('fingerprint.scan.enroll') }}', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
              },
              body: JSON.stringify({}),
            });

            const data = await resp.json();

            if (!resp.ok || !data.ok) {
              this.scanning   = false;
              this.enrollStep = 'idle';
              this.showToast(data.message || 'Enrollment failed. Try again.', 'error');
              return;
            }

            this.scanning   = false;
            this.enrolled   = true;
            this.enrollStep = 'done';

            await new Promise(r => setTimeout(r, 800));
            document.getElementById('fingerprintRegisterForm').submit();

          } catch (e) {
            this.scanning   = false;
            this.enrollStep = 'idle';
            this.showToast('Could not reach fingerprint service. Check the Pi is on.', 'error');
          }
        },

        // ── Toast system ──────────────────────────────────────────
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
      };
    }
  </script>
</body>
</html>
