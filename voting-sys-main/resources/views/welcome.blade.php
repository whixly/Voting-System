<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PNC Voting Kiosk</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>

<body
  class="min-h-screen text-white flex items-center justify-center p-6 bg-no-repeat bg-cover bg-center"
  style="background-image: url('{{ asset('/assets/background.png') }}');"
>
    {{-- Dark overlay for readability --}}
    <div class="absolute inset-0 bg-green-950/70"></div>

    <main class="relative w-full max-w-3xl">
      <div class="text-center mb-10">
  <img
    src="{{ asset('assets/biologo.png') }}"
    alt="BioconLogo"
    class="mx-auto h-40 w-auto mb-4"
  >

  <h1 class="text-2xl md:text-3xl font-bold tracking-tight">
    PnC ORGANIZATION'S VOTING KIOSK
  </h1>

  <p class="text-slate-300 mt-3 text-base md:text-lg">
    Choose an option below.
  </p>
</div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Register Voter -->
            <a href="{{ route('fingerprint.register') }}"
               class="group rounded-2xl border border-slate-700 bg-blue-900/60 hover:bg-slate-900
                      transition p-8 md:p-10 flex flex-col items-center justify-center text-center min-h-[220px]">
                
                <img
                  src="{{ asset('/assets/registerbutton.png') }}"
                  alt="Register Voter"
                  class="w-36 md:w-44 h-auto mb-5 select-none pointer-events-none"
                />

                <div class="text-2xl md:text-3xl font-semibold">
                    Register Voter
                </div>
                <div class="mt-2 text-slate-300">
                    Enroll fingerprint and link to ID.
                </div>

                <div class="mt-6 inline-flex items-center gap-2 text-slate-200 group-hover:text-white">
                    Proceed
                    <span aria-hidden="true">→</span>
                </div>
            </a>

            <!-- Cast a Vote -->
            <a href="{{ route('fingerprint.login') }}"
               class="group rounded-2xl border border-slate-700 bg-green-900/60 hover:bg-slate-900
                      transition p-8 md:p-10 flex flex-col items-center justify-center text-center min-h-[220px]">
                
                <img
                  src="{{ asset('assets/castvote-button.png') }}"
                  alt="Cast a Vote"
                  class="w-36 md:w-44 h-auto mb-5 select-none pointer-events-none"
                />

                <div class="text-2xl md:text-3xl font-semibold">
                    Cast a Vote
                </div>
                <div class="mt-2 text-slate-300">
                    Verify fingerprint to enter voting page.
                </div>

                <div class="mt-6 inline-flex items-center gap-2 text-slate-200 group-hover:text-white">
                    Proceed
                    <span aria-hidden="true">→</span>
                </div>
            </a>
        </div>

        <div class="text-center mt-10 text-slate-400 text-sm">
            <p>Touch screen ready • Full screen kiosk UI</p>
        </div>
    </main>

    {{-- Optional: request fullscreen on first user interaction --}}
    <script>
      document.addEventListener('click', () => {
        if (!document.fullscreenElement) {
          document.documentElement.requestFullscreen?.();
        }
      }, { once: true });
    </script>
</body>
</html>