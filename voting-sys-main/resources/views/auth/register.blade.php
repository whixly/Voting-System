<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png" />
  <title>KIOSK Portal Register</title>
  @vite(['resources/css/app.css', 'resources/js/app.js']) {{-- Tailwind + Alpine --}}
</head>
<body class="bg-blue-900 text-white min-h-screen flex items-center justify-center">

  <div class="w-full max-w-md bg-white/90 rounded-lg overflow-hidden shadow-lg p-8 text-gray-800">
    <div class="max-w-md mx-auto">
      <img src="{{ asset('assets/logo.png') }}" alt="SMIS Logo" class="mx-auto mb-2 h-16">

      <h2 class="text-2xl font-bold text-center mb-6">Create an account</h2>

      @if ($errors->any())
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)"
             class="rounded relative mb-4 px-4 py-3 bg-red-100 border border-red-400 text-red-700"
             role="alert">
          <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button @click="show = false" class="absolute top-0 bottom-0 right-0 p-3">
            <svg class="h-6 w-6 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
              <path d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.029a1.2 1.2 0 1 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697l-2.758 3.152 2.758 3.15a1.2 1.2 0 0 1 0 1.698z"/>
            </svg>
          </button>
        </div>
      @endif

      <form method="POST" action="#">
        @csrf

        <div class="mb-4">
          <label for="name" class="block text-sm font-medium text-gray-700">Full name</label>
          <input type="text" id="name" name="name" required autofocus value="{{ old('name') }}"
                 class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <div class="mb-4">
          <label for="email" class="block text-sm font-medium text-gray-700">Email address</label>
          <input type="email" id="email" name="email" required value="{{ old('email') }}"
                 class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <div class="mb-4">
          <label for="id_number" class="block text-sm font-medium text-gray-700">ID Number</label>
          <input type="number" id="id_number" name="id_number" value="{{ old('id_number') }}"
                 class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <div class="mb-4">
          <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
          <input type="password" id="password" name="password" required
                 class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <div class="mb-4">
          <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm password</label>
          <input type="password" id="password_confirmation" name="password_confirmation" required
                 class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-blue-500 focus:outline-none">
        </div>

        <button type="submit" class="w-full group relative inline-flex h-12 items-center justify-center overflow-hidden rounded-md bg-blue-800 px-6 font-medium text-neutral-200">
          <div class="mr-0 w-0 -translate-x-[100%] opacity-0 transition-all duration-200 group-hover:mr-1 group-hover:w-5 group-hover:translate-x-0 group-hover:opacity-100">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5">
              <path d="M8.14645 3.14645C8.34171 2.95118 8.65829 2.95118 8.85355 3.14645L12.8536 7.14645C13.0488 7.34171 13.0488 7.65829 12.8536 7.85355L8.85355 11.8536C8.65829 12.0488 8.34171 12.0488 8.14645 11.8536C7.95118 11.6583 7.95118 11.3417 8.14645 11.1464L11.2929 8H2.5C2.22386 8 2 7.77614 2 7.5C2 7.22386 2.22386 7 2.5 7H11.2929L8.14645 3.85355C7.95118 3.65829 7.95118 3.34171 8.14645 3.14645Z" fill="currentColor" fill-rule="evenodd" clip-rule="evenodd"></path>
            </svg>
          </div>
          <span>Create account</span>
        </button>
      </form>

      <p class="text-center text-sm text-gray-600 mt-4">Already have an account? <a href="{{ route('login') }}" class="text-blue-700">Log in</a></p>

      <span class="block text-center text-sm text-gray-600 mt-4">© 2025 LCBA. All rights reserved.<br> Version 2.0</span>
    </div>
  </div>

</body>
</html>
