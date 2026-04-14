

<div
  x-show="schoolYearModal"
  x-transition.opacity
  class="fixed inset-0 z-50"
  role="dialog"
  aria-modal="true"
  @keydown.escape.window="schoolYearModal = false"
>

  <div
    class="absolute inset-0 bg-black/50"
    @click="schoolYearModal = false"
  ></div>


  <div class="relative min-h-full flex items-center justify-center p-4">
    <div
      x-transition
      class="w-full max-w-lg rounded-xl bg-white shadow border border-gray-100"
      @click.stop
    >
   
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
        <div>
          <h2 class="text-lg font-semibold">Add New School Year</h2>
          <p class="text-sm text-gray-500">Fill out the details below.</p>
        </div>

        <button
          type="button"
          class="rounded-lg p-2 hover:bg-gray-100"
          @click="schoolYearModal = false"
          aria-label="Close modal"
        >
          ✕
        </button>
      </div>

  
      <form method="POST" action="{{ route('admin.school-years.store') }}" class="px-5 py-4">
        @csrf

       
        <div class="grid grid-cols-1 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">School Year</label>
            <input
              type="text"
              name="school_year"
              placeholder="e.g., 2026-2027"
              class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              required
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">School Semester</label>
            <select
              name="school_semester"
              class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              required
            >
              <option value="" disabled selected>Select Semester</option>
                <option value="1st Semester">1st Semester</option>
                <option value="2nd Semester">2nd Semester</option>
            </select>
          </div>

        
        </div>

  
        <div class="mt-6 flex items-center justify-end gap-2">
          <button
            type="button"
            class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
            @click="schoolYearModal = false"
          >
            Cancel
          </button>

          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
          >
            Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
