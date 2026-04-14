<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" href="{{ asset('assets/logo.png') }}" type="image/png" />
  <title>KIOSK Portal Login</title>
  @vite(['resources/css/app.css', 'resources/js/app.js']) {{-- Tailwind + Alpine --}}
</head>
<body class="bg-lime-950 text-white min-h-screen flex items-center justify-center">

  <div class="w-full max-w-md bg-white rounded-lg overflow-hidden shadow-lg p-8 text-gray-800">
    <div class="max-w-md mx-auto">
      <img src="{{ asset('assets/logos/logo.png') }}" alt="PNC Logo" class="mx-auto mb-2 h-52">

      <h2 class="text-2xl font-bold text-center mb-6">PNC CAMPUS VOTING SYSTEM Admin Login</h2>

    {{-- 1. ERROR MESSAGE (Red) --}}
@if ($errors->any())
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="rounded relative mb-4 px-4 py-3 bg-red-100 border border-red-400 text-red-700"
         role="alert">
        <strong class="font-bold">Whoops!</strong>
        <span class="block sm:inline">There were some problems with your input.</span>
        <ul class="mt-2 list-disc list-inside text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <span @click="show = false" class="absolute top-0 bottom-0 right-0 cursor-pointer px-4 py-3">
            <svg class="h-6 w-6 fill-current" role="button" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                <title>Close</title>
                <path d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.029a1.2 1.2 0 1 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697l-2.758 3.152 2.758 3.15a1.2 1.2 0 0 1 0 1.698z"/>
            </svg>
        </span>
    </div>
@endif

{{-- 2. SUCCESS MESSAGE (Green) --}}
@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="rounded relative mb-4 px-4 py-3 bg-green-100 border border-green-400 text-green-700"
         role="alert">
        <strong class="font-bold">Success!</strong>
        <span class="block sm:inline">{{ session('success') }}</span>
        <span @click="show = false" class="absolute top-0 bottom-0 right-0 cursor-pointer px-4 py-3">
            <svg class="h-6 w-6 fill-current" role="button" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                <title>Close</title>
                <path d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.029a1.2 1.2 0 1 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697l-2.758 3.152 2.758 3.15a1.2 1.2 0 0 1 0 1.698z"/>
            </svg>
        </span>
    </div>
@endif

{{-- 3. STATUS MESSAGE (Blue - Optional/Fallback) --}}
{{-- Laravel uses 'status' for default things like password reset links --}}
@if (session('status'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="rounded relative mb-4 px-4 py-3 bg-blue-100 border border-blue-400 text-blue-700"
         role="alert">
        <span class="block sm:inline">{{ session('status') }}</span>
        <span @click="show = false" class="absolute top-0 bottom-0 right-0 cursor-pointer px-4 py-3">
            <svg class="h-6 w-6 fill-current" role="button" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                <title>Close</title>
                <path d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.029a1.2 1.2 0 1 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697l-2.758 3.152 2.758 3.15a1.2 1.2 0 0 1 0 1.698z"/>
            </svg>
        </span>
    </div>
@endif

      <form method="POST" action="{{ route('login.submit') }}">
        @csrf

        <div class="mb-4">
          <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
          <input type="text" id="username" name="username" required autofocus
             class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-amber-500 focus:outline-none">
        </div>

        <div class="mb-4">
          <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
          <input type="password" id="password" name="password" required
                 class="w-full mt-1 px-4 py-2 border rounded-md focus:ring-2 focus:ring-amber-500 focus:outline-none">
        </div>
            <button type="submit" class="w-full group relative inline-flex h-12 items-center justify-center overflow-hidden 
            rounded-md hover:bg-amber-700 bg-amber-500 px-6 font-medium text-neutral-200">
            Login
            </button>
       
      </form>

      <span class="block text-center text-sm text-gray-600 mt-4">© 2026 PNC. All rights reserved.</span>
    </div>
  </div>

</body>
</html>
