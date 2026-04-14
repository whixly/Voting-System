{{-- resources/views/admin/election/edit.blade.php --}}
<div
  x-show="modal.edit.open"
  x-transition.opacity
  class="fixed inset-0 z-50"
  role="dialog"
  aria-modal="true"
  @keydown.escape.window="closeEdit()"
  x-cloak
>
  <div class="absolute inset-0 bg-black/50" @click="closeEdit()"></div>

  {{-- ✅ Make the overlay area scrollable if needed --}}
  <div class="relative min-h-full flex items-center justify-center p-4 overflow-y-auto">
    {{-- ✅ Constrain modal height to viewport --}}
    <div
      class="w-full max-w-xl rounded-xl bg-white shadow border border-gray-100 max-h-[90vh] flex flex-col"
      @click.stop
    >
      {{-- Header (fixed) --}}
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
        <div>
          <h2 class="text-lg font-semibold">Edit Election</h2>
          <p class="text-sm text-gray-500">Update election details.</p>
        </div>
        <button type="button" class="rounded-lg p-2 hover:bg-gray-100" @click="closeEdit()" aria-label="Close">
          ✕
        </button>
      </div>

      {{-- ✅ Body becomes scrollable --}}
      <div class="px-5 py-4 overflow-y-auto">
        <form method="POST" :action="editForm.action">
          @csrf
          @method('PUT')

          <div class="grid grid-cols-1 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Election UUID</label>
              <input
                type="text"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono bg-gray-50"
                x-model="editForm.election_uuid"
                readonly
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Organization Name</label>
              <input
                type="text"
                name="organization_name"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                x-model="editForm.organization_name"
                required
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">School Year</label>
              <select
                name="school_year_id"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                x-model.number="editForm.school_year_id"
                required
              >
                <option value="" disabled>Select school year</option>
                @foreach ($schoolYears as $sy)
                  @php
                    $label = ($sy->school_year ?? ($sy->label ?? ($sy->name ?? $sy->id))) . ' ' . $sy->semester;
                  @endphp
                  <option value="{{ $sy->id }}">{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Status</label>
              <select
                name="status"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                x-model="editForm.status"
                required
              >
                <option value="" disabled>Select status</option>
                <option value="upcoming">Upcoming</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
              </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">Start Date</label>
                <input
                  type="date"
                  name="start_date"
                  class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  x-model="editForm.start_date"
                  required
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">End Date</label>
                <input
                  type="date"
                  name="end_date"
                  class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  x-model="editForm.end_date"
                  required
                />
              </div>
            </div>

            <div>
              <div class="flex items-center justify-between">
                <label class="block text-sm font-medium text-gray-700">Recovery Phrase (JSON)</label>
                <button
                  type="button"
                  class="text-xs px-3 py-1 rounded-lg border border-gray-200 hover:bg-gray-50"
                  @click="regenerateEditPhrase()"
                >
                  Regenerate
                </button>
              </div>

              <textarea
                rows="4"
                name="recovery_phrase_json"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500"
                x-model="editForm.recovery_phrase_json"
                required
              ></textarea>
            </div>

            {{-- ✅ Footer buttons inside scroll area is fine,
                 but if you want them fixed, move them outside this div --}}
            <div class="mt-2 flex items-center justify-end gap-2">
              <button
                type="button"
                class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
                @click="closeEdit()"
              >
                Cancel
              </button>

              <button
                type="submit"
                class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
              >
                Update
              </button>
            </div>

          </div>
        </form>
      </div>

    </div>
  </div>
</div>
