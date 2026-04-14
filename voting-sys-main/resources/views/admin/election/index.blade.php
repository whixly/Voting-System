{{-- resources/views/admin/election/index.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Elections</title>

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    [x-cloak] { display: none !important; }
  </style>
</head>

<body class="min-h-screen text-black bg-gray-100"
      x-data="electionIndex()"
      x-cloak>

  @include('admin.components.navbar')

  <main class="min-h-screen">
    <div class="p-6 max-w-7xl mx-auto">

      {{-- FLASH MESSAGES --}}
      @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
          {{ session('success') }}
        </div>
      @endif

      @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
          <p class="font-medium mb-2">Please fix the following:</p>
          <ul class="list-disc ml-5 space-y-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      {{-- HEADER --}}
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <div>
          {{-- <h1 class="text-2xl font-bold">Elections</h1>
          <p class="text-sm text-gray-500">Manage elections by organization and school year.</p> --}}
        </div>

        <div class="flex flex-wrap gap-2">
          <a
            href="{{ route('admin.dashboard') }}"
            class="px-4 py-2 rounded-lg border border-gray-200 bg-white text-sm font-medium hover:bg-gray-50"
          >
            ← Back
          </a>
          <button
            type="button"
            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
            @click="openAdd()"
          >
            Add Election
          </button>
        </div>
      </div>

      {{-- TABLE --}}
      <section class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
          <h2 class="text-lg font-semibold">Election List</h2>
          <p class="text-sm text-gray-500">Manage elections by organization and school year..</p>
        </div>

        @php
          // Map organization_name => filename inside /public/assets/organizations-logos/
          $logoMap = [
            'Association of Computer Engineering Student'                    => 'acoes.png',
            'Association of Computer Science Student'                        => 'acoss.jpg',
            'Certified Industrial Engineering Student Organization'          => 'Certified Industrial Engineering Student Organization.jpg',
            'General Education Society'                                      => 'ges.jpg',
            'Junior Financial Executive'                                     => 'jfe.jpg',
            'Junior Institute of Electronic Engineering of the Philippines'  => 'jiee.png',
            'Junior Marketing Association'                                   => 'jma.jpg',
            'Junior Philippine Institute of Accountant'                      => 'Junior Philippine Institute of Accountant.jpg',
            'Mathematics Society'                                            => 'Mathematics Society.jpg',
            'Nightingale Society'                                            => 'Nightingale Society.jpg',
            'PnC Alibata'                                                    => 'PnCAlibata.jpg',
            'PnC English Era'                                                => 'PnCEE.jpg',
            'PnC Social Science Society'                                     => 'PnCSSS.jpg',
            'Psychology Society'                                             => 'PSYCHOLOGY SOCIETY.png',
            'Society of Information Technology Student'                      => 'sits.jpg',
          ];

          // Status chip styles
          $statusStyles = [
            'upcoming' => 'bg-blue-100 text-blue-700',
            'ongoing' => 'bg-green-100 text-green-700',
            'completed' => 'bg-gray-100 text-gray-700',
          ];
        @endphp

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr class="text-left text-gray-600 border-b border-gray-100">
                <th class="py-3 px-5">Organizational Logos</th>
                <th class="py-3 px-5">Organization</th>
                <th class="py-3 px-5">School Year</th>
                <th class="py-3 px-5">Status</th>
                <th class="py-3 px-5">Start</th>
                <th class="py-3 px-5">End</th>
                <th class="py-3 px-5">Recovery Phrase</th>
                <th class="py-3 px-5 text-right">Actions</th>
              </tr>
            </thead>

            <tbody>
              @forelse ($elections as $e)
                @php
                  $orgName  = trim((string) $e->organization_name);
                  $logoFile = $logoMap[$orgName] ?? null;
                  $logoUrl  = $logoFile ? asset('assets/organizations-logos/' . rawurlencode($logoFile)) : null;

                  $sy = $schoolYears->firstWhere('id', $e->school_year_id);
                  $syLabel = $sy ? ($sy->school_year ?? ($sy->label ?? ($sy->name ?? ''))) : 'Unknown';

                  $statusRaw = strtolower((string) ($e->status ?? ''));
                  $chipClass = $statusStyles[$statusRaw] ?? 'bg-gray-100 text-gray-700';

                  // Rules:
                  // - if status is upcoming => disable View Results
                  // - if status is ongoing/completed => disable Add Candidates
                  $disableViewResults = in_array($statusRaw, ['ongoing', 'upcoming'], true);
                  $disableAddCandidates = in_array($statusRaw, ['ongoing', 'completed'], true);
                @endphp

                <tr class="border-b border-gray-50 hover:bg-gray-50">

                  {{-- LOGO --}}
                  <td class="py-3 px-5">
                    @if($logoUrl)
                      <img
                        src="{{ $logoUrl }}"
                        alt="{{ $orgName }} Logo"
                        class="w-10 h-10 rounded-full object-cover border border-gray-200 bg-white"
                        loading="lazy"
                      >
                    @else
                      <div class="w-10 h-10 rounded-full border border-gray-200 bg-gray-100 flex items-center justify-center text-[10px] text-gray-500">
                        N/A
                      </div>
                    @endif
                  </td>

                  {{-- ORG NAME --}}
                  <td class="py-3 px-5 font-medium text-gray-900">
                    {{ $e->organization_name }}
                  </td>

                  {{-- SCHOOL YEAR --}}
                  <td class="py-3 px-5 text-gray-700">
                    <span>{{ $sy ? ($sy->school_year ?? ($sy->label ?? $sy->name ?? '')) : 'Unknown' }} - {{ $sy ? $sy->semester : '' }}</span>
                    <span class="text-xs text-gray-400">(#{{ $e->school_year_id }})</span>
                  </td>

                  {{-- STATUS --}}
                  <td class="py-3 px-5">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $chipClass }}">
                      {{ $statusRaw ? ucfirst($statusRaw) : '—' }}
                    </span>
                  </td>

                  <td class="py-3 px-5 text-gray-700">
                    {{ \Carbon\Carbon::parse($e->start_date)->format('Y-m-d') }}
                  </td>

                  <td class="py-3 px-5 text-gray-700">
                    {{ \Carbon\Carbon::parse($e->end_date)->format('Y-m-d') }}
                  </td>

                  <td class="py-3 px-5">
                    <button
                      type="button"
                      class="text-xs px-3 py-1 rounded-lg border border-gray-200 hover:bg-gray-50"
                      data-label="{{ $e->organization_name }} — {{ $syLabel }}"
                      data-phrase='@json($e->recovery_phrase ?? [])'
                      @click="openRecoveryFromEvent($event)"
                    >
                      View
                    </button>
                  </td>

                  <td class="py-3 px-5 text-right">
                    <div class="inline-flex gap-2">

                      <button
                        type="button"
                        class="px-3 py-2 text-xs font-medium rounded-lg bg-white border border-gray-200 hover:bg-gray-50"
                        data-id="{{ $e->id }}"
                        data-uuid="{{ $e->election_uuid }}"
                        data-org="{{ e($e->organization_name) }}"
                        data-syid="{{ $e->school_year_id }}"
                        data-status="{{ e($e->status ?? '') }}"
                        data-start="{{ \Carbon\Carbon::parse($e->start_date)->format('Y-m-d') }}"
                        data-end="{{ \Carbon\Carbon::parse($e->end_date)->format('Y-m-d') }}"
                        data-phrase='@json($e->recovery_phrase ?? [])'
                        @click="openEditFromEvent($event)"
                      >
                        Edit
                      </button>

                      {{-- Add Candidates (disabled when ongoing/completed) --}}
                      @if($disableAddCandidates)
                        <button
                          type="button"
                          class="px-3 py-2 text-xs font-medium rounded-lg bg-indigo-600 text-white opacity-50 cursor-not-allowed"
                          title="Cannot add candidates when election is {{ $statusRaw }}."
                          disabled
                        >
                          Add Candidates
                        </button>
                      @else
                        <a
                          href="{{ route('admin.candidates.index', ['election_id' => $e->id]) }}"
                          class="px-3 py-2 text-xs font-medium rounded-lg bg-indigo-600 text-white hover:bg-indigo-700"
                        >
                          Add Candidates
                        </a>
                      @endif

                      {{-- View Results (disabled when upcoming) --}}
                      @if($disableViewResults)
                        <button
                          type="button"
                          class="px-3 py-2 text-xs font-medium rounded-lg bg-blue-600 text-white opacity-50 cursor-not-allowed"
                          title="Results are not available while the election is upcoming."
                          disabled
                        >
                          View Results
                        </button>
                      @else
                        <a
                          href="{{ route('admin.elections.results', ['election' => $e->id]) }}"
                          class="px-3 py-2 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
                        >
                          View Results
                        </a>
                      @endif

                      <form action="{{ route('admin.elections.destroy', ['election' => $e->id]) }}" method="POST"
      onsubmit="return confirm('Delete this election? This cannot be undone.');">
  @csrf
  @method('DELETE')
  <button type="submit"
          class="px-3 py-2 text-sm rounded-lg bg-red-600 text-white hover:bg-red-700">
    Delete
  </button>
</form>


                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="py-10 text-center text-gray-500">
                    No elections found.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  {{-- MODALS --}}
  @include('admin.election.add')
  @include('admin.election.edit')

  {{-- RECOVERY MODAL --}}
  <div
    x-show="modal.recovery.open"
    x-transition.opacity
    class="fixed inset-0 z-50"
    role="dialog"
    aria-modal="true"
    @keydown.escape.window="closeRecovery()"
  >
    <div class="absolute inset-0 bg-black/50" @click="closeRecovery()"></div>

    <div class="relative min-h-full flex items-center justify-center p-4">
      <div class="w-full max-w-lg rounded-xl bg-white shadow border border-gray-100" @click.stop>
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
          <div>
            <h2 class="text-lg font-semibold">Recovery Phrase</h2>
            <p class="text-sm text-gray-500">Protect this in production.</p>
          </div>
          <button type="button" class="rounded-lg p-2 hover:bg-gray-100" @click="closeRecovery()" aria-label="Close">
            ✕
          </button>
        </div>

        <div class="px-5 py-4">
          <p class="text-xs text-gray-500 mb-2">Election:</p>
          <p class="text-sm font-medium text-gray-900 mb-4" x-text="modal.recovery.electionLabel"></p>

          <div class="bg-gray-50 rounded-lg border border-gray-100 p-3">
            <pre class="text-xs font-mono whitespace-pre-wrap text-gray-800" x-text="modal.recovery.json"></pre>
          </div>

          <div class="mt-5 flex justify-end">
            <button
              type="button"
              class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
              @click="closeRecovery()"
            >
              Close
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Alpine --}}
  <script>
    function electionIndex() {
      return {
        modal: {
          add: { open: false },
          edit: { open: false, id: null },
          recovery: { open: false, json: '', electionLabel: '' },
          delete: { open: false, id: null, uuid: '', label: '' },
        },

        addForm: {
          organization_name: '',
          start_date: '',
          end_date: '',
          recovery_phrase_json: '',
        },

        openRecoveryFromEvent(event) {
          const btn = event.currentTarget;

          let phrase = [];
          try { phrase = JSON.parse(btn.dataset.phrase || '[]'); } catch (e) { phrase = []; }

          this.openRecovery({ label: btn.dataset.label || '', phrase });
        },

        editForm: {
          id: null,
          action: '',
          election_uuid: '',
          organization_name: '',
          school_year_id: '',
          status: '',
          start_date: '',
          end_date: '',
          recovery_phrase_json: '',
        },

        updateUrlTemplate: @json(route('admin.elections.update', ['election' => '__ID__'])),

        openEditFromEvent(event) {
          const btn = event.currentTarget;
          const id = btn.dataset.id;

          this.editForm.id = Number(id);
          this.editForm.election_uuid = btn.dataset.uuid || '';
          this.editForm.organization_name = btn.dataset.org || '';
          this.editForm.school_year_id = Number(btn.dataset.syid || 0) || '';
          this.editForm.status = (btn.dataset.status || '').toLowerCase();
          this.editForm.start_date = btn.dataset.start || '';
          this.editForm.end_date = btn.dataset.end || '';

          let phraseArr = [];
          try { phraseArr = JSON.parse(btn.dataset.phrase || '[]'); } catch (e) { phraseArr = []; }
          this.editForm.recovery_phrase_json = JSON.stringify(phraseArr, null, 2);

          this.editForm.action = this.updateUrlTemplate.replace('__ID__', id);
          this.modal.edit.open = true;
        },

        closeEdit() {
          this.modal.edit.open = false;
        },

        regenerateEditPhrase() {
          fetch("{{ route('admin.elections.recovery-phrase') }}", {
            headers: { "Accept": "application/json" }
          })
          .then(r => r.json())
          .then(data => {
            this.editForm.recovery_phrase_json = JSON.stringify(data.phrase, null, 2);
          })
          .catch(() => {
            this.editForm.recovery_phrase_json = JSON.stringify(
              ["word1","word2","word3","word4","word5","word6","word7","word8","word9","word10","word11","word12"],
              null,
              2
            );
          });
        },

        openAdd() {
          this.addForm = {
            organization_name: '',
            start_date: '',
            end_date: '',
            recovery_phrase_json: '',
          };
          this.modal.add.open = true;
          this.generateRecoveryPhrase();
        },

        closeAdd() {
          this.modal.add.open = false;
        },

        openDelete(id, uuid, orgName) {
          this.modal.delete.open = true;
          this.modal.delete.id = id;
          this.modal.delete.uuid = uuid;
          this.modal.delete.label = orgName;
        },

        openRecovery(payload) {
          this.modal.recovery.electionLabel = payload.label || '';
          this.modal.recovery.json = JSON.stringify(payload.phrase || [], null, 2);
          this.modal.recovery.open = true;
        },

        closeRecovery() {
          this.modal.recovery.open = false;
        },

        generateRecoveryPhrase() {
          fetch("{{ route('admin.elections.recovery-phrase') }}", {
            headers: { "Accept": "application/json" }
          })
          .then(r => r.json())
          .then(data => {
            this.addForm.recovery_phrase_json = JSON.stringify(data.phrase, null, 2);
          })
          .catch(() => {
            this.addForm.recovery_phrase_json = JSON.stringify(
              ["word1","word2","word3","word4","word5","word6","word7","word8","word9","word10","word11","word12"],
              null,
              2
            );
          });
        },
      }
    }
  </script>
</body>
</html>
