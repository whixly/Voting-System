{{-- resources/views/layouts/navbar.blade.php --}}

<nav class="w-full bg-white border-b border-gray-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="h-16 flex items-center justify-between">

      {{-- LEFT: System Title --}}
      <div class="flex items-center gap-3">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 hover:opacity-80 transition">
          {{-- Optional logo --}}
          <img
            src="{{ asset('assets/logos/logo.png') }}"
            alt="System Logo"
            class="h-9 w-9 rounded-md object-contain"
          />

          <div class="leading-tight">
            <p class="text-lg font-semibold text-gray-900">
              PnC Voting Kiosk
            </p>
          </div>
        </a>
      </div>

      {{-- RIGHT: Logged-in User + Logout --}}
      <div class="flex items-center gap-3">
        <div class="text-right">
          <p class="text-sm font-medium text-gray-900">
            {{ Auth::user()->name ?? 'User' }}
          </p>
          <p class="text-xs text-gray-500">
            {{ Auth::user()->email ?? '' }}
          </p>
        </div>

        <div class="h-8 w-px bg-gray-200"></div>

        {{-- Logout Button --}}
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-gray-900 text-white hover:bg-gray-800 transition"
          >
            Logout
          </button>
        </form>
      </div>

    </div>
  </div>
</nav>
