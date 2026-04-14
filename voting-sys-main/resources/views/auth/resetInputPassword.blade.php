<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Reset Backup Password</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
  class="min-h-screen text-white bg-no-repeat bg-cover bg-center"
  style="background-image: url('{{ asset('/assets/bgloginreg.png') }}');"
>
  <div class="min-h-screen relative">
    <div class="absolute inset-0 bg-green-950/70"></div>

    <div class="relative min-h-screen flex items-center justify-center p-6">
      <div class="w-full max-w-3xl">

        <div class="text-center mb-8">
          <h1 class="text-3xl md:text-5xl font-bold tracking-tight">Reset Password</h1>
          <p class="mt-3 text-base md:text-lg text-slate-300">
            Enter your ID number, type a new password, then <span class="text-white font-semibold">re-enter your password</span> to confirm.
          </p>
        </div>

        @if (session('success'))
          <div class="mb-6 rounded-2xl border border-emerald-700/50 bg-emerald-900/30 px-6 py-4 text-emerald-200">
            <div class="font-semibold">Success</div>
            <div class="mt-1">{{ session('success') }}</div>
          </div>
        @endif

        @if ($errors->any())
          <div class="mb-6 rounded-2xl border border-rose-700/50 bg-rose-900/30 px-6 py-4 text-rose-200">
            <div class="font-semibold mb-2">Please fix the following:</div>
            <ul class="list-disc ml-6 space-y-1">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="rounded-3xl border border-slate-700 bg-green-900/60 shadow-xl p-6 md:p-10">
          <form method="POST" action="{{ route('input_password.reset.store') }}" class="space-y-6">
            @csrf

            <div>
              <label class="block text-lg md:text-xl font-semibold text-slate-100">ID Number</label>
              <input
                type="text"
                name="id_number"
                value="{{ old('id_number') }}"
                inputmode="numeric"
                autocomplete="off"
                autofocus
                class="mt-3 w-full rounded-2xl border border-slate-700 bg-slate-950/40 px-5 py-4
                       text-lg md:text-2xl text-white placeholder:text-slate-500
                       focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                placeholder="e.g. 2026-00001"
                required
              />
            </div>

            <div>
              <label class="block text-lg md:text-xl font-semibold text-slate-100">New Password</label>
              <input
                type="password"
                name="input_password"
                autocomplete="new-password"
                class="mt-3 w-full rounded-2xl border border-slate-700 bg-slate-950/40 px-5 py-4
                       text-lg md:text-2xl text-white placeholder:text-slate-500
                       focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                placeholder="Create a new password"
                required
              />
            </div>

            <div>
              <label class="block text-lg md:text-xl font-semibold text-slate-100">Confirm New Password</label>
              <input
                type="password"
                name="input_password_confirmation"
                autocomplete="new-password"
                class="mt-3 w-full rounded-2xl border border-slate-700 bg-slate-950/40 px-5 py-4
                       text-lg md:text-2xl text-white placeholder:text-slate-500
                       focus:outline-none focus:ring-4 focus:ring-sky-500/30 focus:border-sky-500"
                placeholder="Re-type the new password"
                required
              />
              <div class="mt-3 text-slate-400 text-sm md:text-base">
                After you tap Reset, scan your enrolled fingerprint to confirm.
              </div>
            </div>

            <button
              type="submit"
              class="w-full rounded-2xl bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700
                     transition font-bold text-lg md:text-2xl py-4 md:py-5"
            >
              Reset Password 
            </button>

            <div class="flex flex-col md:flex-row items-center justify-between gap-4 pt-2">
              <a href="{{ route('fingerprint.login') }}"
                 class="text-sky-300 hover:text-sky-200 underline underline-offset-4 text-base md:text-lg">
                Back to fingerprint login
              </a>

              <a href="{{ route('welcome') }}"
                 class="text-slate-300 hover:text-white underline underline-offset-4 text-base md:text-lg">
                Back to Kiosk
              </a>
            </div>
          </form>
        </div>

        <div class="text-center mt-8 text-slate-400 text-sm md:text-base">
          Touch screen ready • Full screen kiosk UI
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
  </script>
</body>
</html>