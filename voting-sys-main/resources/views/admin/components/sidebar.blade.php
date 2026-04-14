
<div x-data="{ 
        sidebarOpen: false, 
        sidebarHover: false,
        // Helper to check if we are on mobile or desktop for logic
        isDesktop() { return window.innerWidth >= 768 } 
     }" 
     >

  <button @click="sidebarOpen = true"
          class="md:hidden fixed top-1/2 transform -translate-y-1/2 z-50 bg-white text-blue-800 p-3 rounded shadow-lg">
    <svg class="w-6 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M9 5l7 7-7 7" />
    </svg>
  </button>

  <div x-show="sidebarOpen" x-cloak
       @click="sidebarOpen = false"
       x-transition:enter="transition-opacity ease-linear duration-300"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       x-transition:leave="transition-opacity ease-linear duration-300"
       x-transition:leave-start="opacity-100"
       x-transition:leave-end="opacity-0"
       class="fixed inset-0 bg-transparent backdrop-blur-sm bg-opacity-50 z-40 md:hidden"></div>

  <div id="sidebar"
       @mouseenter="sidebarHover = true"
       @mouseleave="sidebarHover = false"
       :class="{
          'translate-x-0': sidebarOpen, 
          '-translate-x-full': !sidebarOpen,
          'md:translate-x-0': true,
          'md:w-64': sidebarHover,
          'md:w-20': !sidebarHover
       }"
       class="fixed top-0 left-0 h-full w-64 bg-white shadow-2xl transform transition-all duration-300 ease-in-out z-50 text-sm border-r border-gray-200 overflow-hidden flex flex-col">

    {{-- Logo & Title --}}
    <div class="p-5 border-b border-cyan-700 flex flex-col items-center justify-center transition-all duration-300">
      <img src="{{ asset('assets/logo.png') }}" alt="School Logo" class="w-10 h-10 object-contain mb-2 transition-all duration-300">
      
      <h1 :class="sidebarHover ? 'opacity-100 max-h-10' : 'md:opacity-0 md:max-h-0'"
          class="text-lg font-semibold text-blue-900 tracking-wide text-center whitespace-nowrap overflow-hidden transition-all duration-300 delay-75">
          LCBA PORTAL v2
      </h1>
    </div>

    {{-- User Info --}}
    <div :class="sidebarHover ? 'opacity-100 py-4 border-b' : 'md:opacity-0 md:h-0 md:py-0 md:border-none'"
         class="p-4 border-b border-cyan-700 text-center bg-gray-50 transition-all duration-300 overflow-hidden whitespace-nowrap">
      <p class="font-medium text-gray-800">{{ Auth::user()->name }}</p>
      @if (Auth::user()->role === 'student')
        <p class="text-sm text-blue-700 font-semibold mt-1">Student</p>
      @endif
    </div>

    {{-- Navigation --}}
    <nav class="p-2 space-y-2 text-gray-700 font-medium flex-1 overflow-y-auto">
      
      <a href="{{ route('admin.dashboard') }}"
         class="group flex items-center px-2 py-2 rounded-md transition hover:bg-blue-800 hover:text-white"
         :class="!sidebarHover ? 'justify-center md:px-0' : ''">
         
         <svg class="w-6 h-6 flex-shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
         </svg>

         <span :class="sidebarHover ? 'opacity-100 w-auto ml-3' : 'md:opacity-0 md:w-0 md:ml-0'"
               class="whitespace-nowrap overflow-hidden transition-all duration-300">
             Dashboard
         </span>
      </a>

      {{-- Departments Dropdown --}}
      <div x-data="{
        open: {{ request()->routeIs('departments.*') ? 'true' : 'false' }} || JSON.parse(localStorage.getItem('departmentsOpen')) || false
      }"
      x-init="$watch('open', value => localStorage.setItem('departmentsOpen', JSON.stringify(value)))"
      class="space-y-1">
        
        <button @click="open = !open"
                class="w-full flex items-center px-2 py-2 rounded-md transition hover:bg-blue-800 hover:text-white group"
                :class="!sidebarHover ? 'justify-center md:px-0' : 'justify-between'">
           
            <div class="flex items-center">
                <svg class="w-6 h-6 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>

                <span :class="sidebarHover ? 'opacity-100 w-auto ml-3' : 'md:opacity-0 md:w-0 md:ml-0'"
                      class="whitespace-nowrap overflow-hidden transition-all duration-300">
                    Departments

                </span>
            </div>

           <svg :class="[open ? 'rotate-90' : '', sidebarHover ? 'opacity-100' : 'md:opacity-0 md:hidden']"
                class="h-4 w-4 transform transition-all duration-200"
                fill="none" stroke="currentColor" viewBox="0 0 24 24">
             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                   d="M9 5l7 7-7 7" />
           </svg>
        </button>

        <div x-show="open" x-cloak 
             class="space-y-1 overflow-hidden transition-all duration-300"
             :class="sidebarHover ? 'ml-4' : 'md:hidden ml-4'">
          
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             Association of Computer Engineering Student
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             Association of Computer Science Student
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             General Education Society
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             Junior Financial Executive
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             Junior Institute of Electronic Engineering of the Philippines
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             Junior Marketing Association
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             PnC Alibata
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             PnC English Era
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             PnC Social Science Society
          </a>
          <a href="#"
             class="block px-4 py-2 rounded-md transition hover:bg-blue-700 hover:text-white text-xs truncate
                    {{ request()->routeIs('departments.index') ? 'bg-blue-800 text-white font-semibold' : '' }}">
             Society of Information Technology Student
          </a>

        
        </div>
        <a href="{{ route('admin.dashboard') }}"
         class="group flex items-center px-2 py-2 rounded-md transition hover:bg-blue-800 hover:text-white"
         :class="!sidebarHover ? 'justify-center md:px-0' : ''">
         
         <svg class="w-6 h-6 flex-shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
             <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
         </svg>

         <span :class="sidebarHover ? 'opacity-100 w-auto ml-3' : 'md:opacity-0 md:w-0 md:ml-0'"
               class="whitespace-nowrap overflow-hidden transition-all duration-300">
             Vote Results
         </span>
      </a>
      </div>
    </nav>

   
  </div>
</div>