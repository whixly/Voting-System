{{-- resources/views/admin/candidates/add.blade.php --}}
<div
  x-show="modal.candidate.open"
  x-transition.opacity
  class="fixed inset-0 z-50"
  role="dialog"
  aria-modal="true"
  @keydown.escape.window="closeCandidate()"
  x-cloak
>
  <div class="absolute inset-0 bg-black/50" @click="closeCandidate()"></div>

  {{-- ✅ overlay can scroll if content is tall --}}
  <div class="relative min-h-full flex items-center justify-center p-4 overflow-y-auto">
    {{-- ✅ Constrain modal height to viewport --}}
    <div
      class="w-full max-w-xl rounded-xl bg-white shadow border border-gray-100 max-h-[90vh] flex flex-col"
      @click.stop
    >
      {{-- Header (fixed) --}}
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
        <div>
          <h2 class="text-lg font-semibold">Add Candidate</h2>
          <p class="text-sm text-gray-500">Add a candidate to the current election.</p>
        </div>
        <button type="button" class="rounded-lg p-2 hover:bg-gray-100" @click="closeCandidate()" aria-label="Close">
          ✕
        </button>
      </div>

      {{-- ✅ Scrollable body --}}
      <div class="px-5 py-4 overflow-y-auto">
        <form
          id="addCandidateForm"
          method="POST"
          action="{{ route('admin.candidates.store') }}"
          enctype="multipart/form-data"
        >
          @csrf

          {{-- Required by schema --}}
          <input type="hidden" name="election_id" value="{{ $activeElection?->id }}">
          <input type="hidden" name="school_year_id" value="{{ $activeElection?->school_year_id }}">

          <div class="grid grid-cols-1 gap-4">

            @if(!$activeElection)
              <div class="rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                No active election found. Create/activate an election first before adding candidates.
              </div>
            @endif

            {{-- Name + Position --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">Candidate Name</label>
                <input
                  type="text"
                  name="name"
                  value="{{ old('name') }}"
                  class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  placeholder="e.g., Juan Dela Cruz"
                  required
                />
                @error('name')
                  <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">Position</label>
                <select
                  name="position"
                  class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  required
                  x-model="selectedPosition"
                >
                  <option value="" disabled @selected(!old('position'))>Select position...</option>
                  <option value="President" @selected(old('position') === 'President')>President</option>
                  <option value="Vice President for Internal Affairs" @selected(old('position') === 'Vice President for Internal Affairs')>Vice President for Internal Affairs</option>
                  <option value="Vice President for External Affairs" @selected(old('position') === 'Vice President for External Affairs')>Vice President for External Affairs</option>
                  <option value="Secretary" @selected(old('position') === 'Secretary')>Secretary</option>
                  <option value="Treasurer" @selected(old('position') === 'Treasurer')>Treasurer</option>
                  <option value="Auditor" @selected(old('position') === 'Auditor')>Auditor</option>
                  <option value="Business Manager" @selected(old('position') === 'Business Manager')>Business Manager</option>
                  <option value="Public Relations Officer" @selected(old('position') === 'Public Relations Officer')>Public Relations Officer</option>
                  <option value="1st Year Representative" @selected(old('position') === '1st Year Representative')>1st Year Representative</option>
                  <option value="2nd Year Representative" @selected(old('position') === '2nd Year Representative')>2nd Year Representative</option>
                  <option value="3rd Year Representative" @selected(old('position') === '3rd Year Representative')>3rd Year Representative</option>
                  <option value="4th Year Representative" @selected(old('position') === '4th Year Representative')>4th Year Representative</option>
                </select>

                @error('position')
                  <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
              </div>
            </div>

            {{-- Partylist --}}
            <div>
              <label class="block text-sm font-medium text-gray-700">Partylist (Optional)</label>
              <select
                name="party_list"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              >
                <option value="">Independent / No Partylist</option>

                @if(isset($partylists) && count($partylists))
                  @foreach($partylists as $p)
                    <option value="{{ $p->partylist_name }}" @selected(old('party_list') === $p->partylist_name)>
                      {{ $p->partylist_name }}
                    </option>
                  @endforeach
                @endif
              </select>

              @error('party_list')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
              @enderror

              <p class="mt-1 text-xs text-gray-500">
                Stored in <span class="font-mono">party_list</span> (string).
              </p>
            </div>

            {{-- Platform --}}
            <div>
              <label class="block text-sm font-medium text-gray-700">Platform (Optional)</label>
              <textarea
                rows="4"
                name="platform"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                placeholder="Candidate platform, promises, advocacy..."
              >{{ old('platform') }}</textarea>

              @error('platform')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
              @enderror
            </div>

            {{-- Photo Upload --}}
            <div>
              <label class="block text-sm font-medium text-gray-700">Photo (Optional)</label>
              <input
                type="file"
                name="photo"
                accept="image/*"
                class="mt-1 block w-full text-sm text-gray-700
                       file:mr-4 file:py-2 file:px-4
                       file:rounded-lg file:border-0
                       file:text-sm file:font-medium
                       file:bg-gray-900 file:text-white
                       hover:file:bg-gray-800"
              />
              @error('photo')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
              @enderror

              <p class="mt-1 text-xs text-gray-500">
                Your controller should store the image and save the resulting path into
                <span class="font-mono">photo_path</span>.
              </p>
            </div>

          </div>
        </form>
      </div>

      {{-- ✅ Sticky footer --}}
      <div class="px-5 py-4 border-t border-gray-100 bg-white shrink-0">
        <div class="flex items-center justify-end gap-2">
          <button
            type="button"
            class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
            @click="closeCandidate()"
          >
            Cancel
          </button>

          <button
            type="submit"
            form="addCandidateForm"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
            @if(!$activeElection) disabled @endif
          >
            Save
          </button>
        </div>
      </div>

    </div>
  </div>
</div>
