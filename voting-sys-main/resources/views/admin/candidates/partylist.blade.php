
<div
  x-show="modal.partylist.open"
  x-transition.opacity
  class="fixed inset-0 z-50"
  role="dialog"
  aria-modal="true"
  @keydown.escape.window="closePartylist()"
  x-cloak
>
  <div class="absolute inset-0 bg-black/50" @click="closePartylist()"></div>

  <div class="relative min-h-full flex items-center justify-center p-4">
    <div class="w-full max-w-lg rounded-xl bg-white shadow border border-gray-100" @click.stop>
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
        <div>
          <h2 class="text-lg font-semibold">Add Partylist</h2>
          <p class="text-sm text-gray-500">Add a partylist for the current election.</p>
        </div>

        <button type="button" class="rounded-lg p-2 hover:bg-gray-100" @click="closePartylist()" aria-label="Close">
          ✕
        </button>
      </div>

      <form class="px-5 py-4" method="POST" action="{{ route('admin.candidates.storeParty') }}">
        @csrf

       
        <input type="hidden" name="election_id" value="{{ $activeElection?->id }}">
        <input type="hidden" name="school_year_id" value="{{ $activeElection?->school_year_id }}">

        <div class="grid grid-cols-1 gap-4">

          <div>
            <label class="block text-sm font-medium text-gray-700">Partylist Name</label>
            <input
              type="text"
              name="partylist_name"
              value="{{ old('partylist_name') }}"
              class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="e.g., United Students Party"
              required
            />
            @error('partylist_name')
              <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
          </div>

          <div class="rounded-lg bg-gray-50 border border-gray-100 p-3 text-sm text-gray-600">
            <p>
              Election:
              <span class="font-medium">{{ $activeElection?->organization_name ?? 'No Active Election' }}</span>
            </p>
            <p class="text-xs text-gray-500 mt-1">
              election_id: {{ $activeElection?->id ?? '—' }} • school_year_id: {{ $activeElection?->school_year_id ?? '—' }}
            </p>
          </div>

          @if(!$activeElection)
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
              No active election found. Create/activate an election first before adding a partylist.
            </div>
          @endif

        </div>

        <div class="mt-6 flex items-center justify-end gap-2">
          <button
            type="button"
            class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
            @click="closePartylist()"
          >
            Cancel
          </button>

          <button
            type="submit"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
            @if(!$activeElection) disabled @endif
          >
            Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
