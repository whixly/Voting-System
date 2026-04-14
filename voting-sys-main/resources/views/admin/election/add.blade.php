{{-- resources/views/admin/election/add.blade.php --}}
<div
  x-show="modal.add.open"
  x-transition.opacity
  class="fixed inset-0 z-50"
  role="dialog"
  aria-modal="true"
  @keydown.escape.window="closeAdd()"
  x-cloak
>
  <div class="absolute inset-0 bg-black/50" @click="closeAdd()"></div>

  {{-- ✅ Overlay scroll if needed --}}
  <div class="relative min-h-full flex items-center justify-center p-4 overflow-y-auto">
    {{-- ✅ Modal constrained to viewport --}}
    <div
      class="w-full max-w-xl rounded-xl bg-white shadow border border-gray-100 max-h-[90vh] flex flex-col"
      @click.stop
    >
      {{-- Header (fixed) --}}
      <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
        <div>
          <h2 class="text-lg font-semibold">Add Election</h2>
        </div>
        <button type="button" class="rounded-lg p-2 hover:bg-gray-100" @click="closeAdd()" aria-label="Close">
          ✕
        </button>
      </div>

      {{-- ✅ Scrollable body --}}
      <div class="px-5 py-4 overflow-y-auto">
        @php
          $orgList = [
            ['name' => 'Association of Computer Engineering Student',                       'logo' => asset('assets/organizations-logos/acoes.png')],
            ['name' => 'Association of Computer Science Student',                           'logo' => asset('assets/organizations-logos/acoss.jpg')],
            ['name' => 'Certified Industrial Engineering Student Organization',             'logo' => asset('assets/organizations-logos/' . rawurlencode('Certified Industrial Engineering Student Organization.jpg'))],
            ['name' => 'General Education Society',                                        'logo' => asset('assets/organizations-logos/ges.jpg')],
            ['name' => 'Junior Financial Executive',                                       'logo' => asset('assets/organizations-logos/jfe.jpg')],
            ['name' => 'Junior Institute of Electronic Engineering of the Philippines',    'logo' => asset('assets/organizations-logos/jiee.png')],
            ['name' => 'Junior Marketing Association',                                     'logo' => asset('assets/organizations-logos/jma.jpg')],
            ['name' => 'Junior Philippine Institute of Accountant',                        'logo' => asset('assets/organizations-logos/' . rawurlencode('Junior Philippine Institute of Accountant.jpg'))],
            ['name' => 'Mathematics Society',                                              'logo' => asset('assets/organizations-logos/' . rawurlencode('Mathematics Society.jpg'))],
            ['name' => 'Nightingale Society',                                              'logo' => asset('assets/organizations-logos/' . rawurlencode('Nightingale Society.jpg'))],
            ['name' => 'PnC Alibata',                                                      'logo' => asset('assets/organizations-logos/PnCAlibata.jpg')],
            ['name' => 'PnC English Era',                                                  'logo' => asset('assets/organizations-logos/PnCEE.jpg')],
            ['name' => 'PnC Social Science Society',                                       'logo' => asset('assets/organizations-logos/PnCSSS.jpg')],
            ['name' => 'Psychology Society',                                               'logo' => asset('assets/organizations-logos/' . rawurlencode('PSYCHOLOGY SOCIETY.png'))],
            ['name' => 'Society of Information Technology Student',                        'logo' => asset('assets/organizations-logos/sits.jpg')],
          ];
        @endphp

        <form id="addElectionForm" method="POST" action="{{ route('admin.elections.store') }}">
          @csrf

          <div class="grid grid-cols-1 gap-4">

            {{-- Custom org picker with logos --}}
            <div
              x-data="{
                open: false,
                selected: null,
                orgs: @js($orgList),
                pick(org) {
                  this.selected = org;
                  this.open = false;
                  if (this.$parent && this.$parent.addForm !== undefined) {
                    this.$parent.addForm.organization_name = org.name;
                  }
                }
              }"
              @click.outside="open = false"
              class="relative"
            >
              <label class="block text-sm font-medium text-gray-700 mb-1">Organization Name</label>

              {{-- Hidden input for form POST --}}
              <input type="hidden" name="organization_name" :value="selected ? selected.name : ''" required>

              {{-- Trigger --}}
              <button
                type="button"
                class="w-full flex items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm bg-white hover:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-left"
                @click="open = !open"
              >
                <template x-if="selected">
                  <img :src="selected.logo" class="w-7 h-7 rounded-full object-cover shrink-0 border border-gray-100">
                </template>
                <template x-if="!selected">
                  <div class="w-7 h-7 rounded-full bg-gray-100 shrink-0"></div>
                </template>
                <span :class="selected ? 'text-gray-900' : 'text-gray-400'" x-text="selected ? selected.name : 'Select organization'"></span>
                <svg class="ml-auto w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
              </button>

              {{-- Dropdown list --}}
              <div
                x-show="open"
                x-transition
                class="absolute z-50 mt-1 w-full bg-white rounded-lg border border-gray-200 shadow-lg max-h-64 overflow-y-auto"
              >
                <template x-for="org in orgs" :key="org.name">
                  <button
                    type="button"
                    class="w-full flex items-center gap-3 px-3 py-2.5 text-sm text-left hover:bg-blue-50 transition"
                    :class="selected && selected.name === org.name ? 'bg-blue-50 font-semibold' : ''"
                    @click="pick(org)"
                  >
                    <img :src="org.logo" class="w-8 h-8 rounded-full object-cover shrink-0 border border-gray-100">
                    <span x-text="org.name" class="text-gray-800"></span>
                  </button>
                </template>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">School Year</label>
              <select
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                x-model.number="addForm.school_year_id"
                required
                name="school_year_id"
              >
                <option value="" disabled>Select school year</option>
                @foreach ($schoolYears as $sy)
                  <option value="{{ $sy->id }}">
                    {{ $sy->school_year ?? ($sy->label ?? $sy->name ?? 'Unnamed') }} - {{ $sy->semester }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">Start Date</label>
                <input
                  type="date"
                  class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  x-model="addForm.start_date"
                  required
                  name="start_date"
                />
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">End Date</label>
                <input
                  type="date"
                  class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  x-model="addForm.end_date"
                  required
                  name="end_date"
                />
              </div>
            </div>

            <div>
              <div class="flex items-center justify-between">
                <label class="block text-sm font-medium text-gray-700">Recovery Phrase (JSON)</label>

                <button
                  type="button"
                  class="text-xs px-3 py-1 rounded-lg border border-gray-200 hover:bg-gray-50"
                  @click="generateRecoveryPhrase()"
                >
                  Regenerate
                </button>
              </div>

              <textarea
                rows="4"
                class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500"
                placeholder='["word1","word2","word3","word4"]'
                x-model="addForm.recovery_phrase_json"
                required
                name="recovery_phrase_json"
              ></textarea>

              <p class="text-xs text-gray-500 mt-1">
                This will be stored in the <span class="font-mono">recovery_phrase</span> JSON column.
              </p>
            </div>
          </div>
        </form>
      </div>

      {{-- ✅ Sticky footer (always visible) --}}
      <div class="px-5 py-4 border-t border-gray-100 bg-white shrink-0">
        <div class="flex items-center justify-end gap-2">
          <button
            type="button"
            class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
            @click="closeAdd()"
          >
            Cancel
          </button>

          <button
            type="submit"
            form="addElectionForm"
            class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
          >
            Save
          </button>
        </div>
      </div>

    </div>
  </div>
</div>
