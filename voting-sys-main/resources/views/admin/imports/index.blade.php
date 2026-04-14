{{-- resources/views/admin/imports/index.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <link rel="icon" href="{{ asset('logo/smis-logo.png') }}" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Import Students</title>

  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <style>
    [x-cloak] { display: none !important; }
  </style>
</head>

<body class="min-h-screen text-black bg-gray-100"
      x-data="importStudentsPage()"
      x-cloak>

  @include('admin.components.navbar')

  <main class="min-h-screen">
    <div class="p-6 max-w-7xl mx-auto">

      {{-- FLASH --}}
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
          <h1 class="text-2xl font-bold">Import Students</h1>
          <p class="text-sm text-gray-500">Upload a CSV file to add/update enrolled students.</p>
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
            class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700"
            @click="openImport()"
          >
            Upload CSV
          </button>
        </div>
      </div>

      {{-- CSV FORMAT CARD --}}
      <section class="bg-white rounded-xl shadow border border-gray-100 p-5 mb-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-lg font-semibold">CSV Format</h2>
            <p class="text-sm text-gray-600 mt-1">
              Use the header row exactly as shown. One student per row.
            </p>
          </div>
          <button
            type="button"
            class="px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm hover:bg-gray-50"
            @click="copySample()"
          >
            Copy Sample
          </button>
        </div>

        <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="bg-gray-50 border border-gray-100 rounded-lg p-4">
            <p class="text-xs text-gray-500 mb-2 font-medium">Required header row</p>
            <pre class="text-xs font-mono whitespace-pre-wrap text-gray-800" x-text="csvHeader"></pre>
          </div>

          <div class="bg-gray-50 border border-gray-100 rounded-lg p-4">
            <p class="text-xs text-gray-500 mb-2 font-medium">Example rows</p>
            <pre class="text-xs font-mono whitespace-pre-wrap text-gray-800" x-text="csvExample"></pre>
          </div>
        </div>

        <p class="text-xs text-gray-500 mt-3">
          Note: Adjust the columns above to match your <code>enrolled_students</code> table fields.
          If you already have different field names, tell me your table columns and I’ll align this template.
        </p>
      </section>

      {{-- STUDENTS TABLE --}}
      <section class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold">Students</h2>
            <p class="text-sm text-gray-500">Loaded from database ({{ $students->count() }} records).</p>
          </div>

          <div class="flex items-center gap-2">
            <input
              type="text"
              class="w-64 max-w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
              placeholder="Search name / student no..."
              x-model="search"
            >
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr class="text-left text-gray-600 border-b border-gray-100">
                <th class="py-3 px-5">#</th>
                <th class="py-3 px-5">Student No</th>
                <th class="py-3 px-5">Name</th>
                <th class="py-3 px-5">Organization Name</th>
                
              </tr>
            </thead>

            <tbody>
              @forelse($students as $i => $s)
                {{-- simple client-side search via Alpine --}}
                <tr
                  class="border-b border-gray-50 hover:bg-gray-50"
                  x-show="matches(@js($s))"
                >
                  <td class="py-3 px-5 text-gray-500">{{ $i + 1 }}</td>

                  {{-- Change these fields to your actual EnrolledStudent columns --}}
                  <td class="py-3 px-5 font-medium text-gray-900">
                    {{ $s->id_number ?? $s->student_number ?? '—' }}
                  </td>
                  <td class="py-3 px-5 text-gray-900">
                    {{ $s->name ?? ($s->full_name ?? '—') }}
                  </td>
                  <td class="py-3 px-5 text-gray-700">
                    {{ $s->program ?? $s->organization_name ?? '—' }}
                  </td>
                 
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-10 text-center text-gray-500">
                    No students found.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      {{-- IMPORT MODAL --}}
      <div
        x-show="modal.open"
        x-transition.opacity
        class="fixed inset-0 z-50"
        role="dialog"
        aria-modal="true"
        @keydown.escape.window="closeImport()"
      >
        <div class="absolute inset-0 bg-black/50" @click="closeImport()"></div>

        <div class="relative min-h-full flex items-center justify-center p-4">
          <div class="w-full max-w-lg rounded-xl bg-white shadow border border-gray-100" @click.stop>
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
              <div>
                <h2 class="text-lg font-semibold">Upload Students CSV</h2>
                <p class="text-sm text-gray-500">CSV only. Header required.</p>
              </div>
              <button type="button" class="rounded-lg p-2 hover:bg-gray-100" @click="closeImport()" aria-label="Close">
                ✕
              </button>
            </div>

            {{-- IMPORTANT: You must create this route/controller method to handle upload --}}
            <form
              class="px-5 py-4"
              method="POST"
              action="{{ route('admin.imports.students.upload') }}"
              enctype="multipart/form-data"
              @submit="onSubmit"
            >
              @csrf

              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700">CSV File</label>
                  <input
                    type="file"
                    name="csv_file"
                    accept=".csv,text/csv"
                    class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
                    required
                  >
                  <p class="text-xs text-gray-500 mt-1">Accepted: .csv</p>
                </div>

                <div class="bg-gray-50 border border-gray-100 rounded-lg p-3">
                  <p class="text-xs text-gray-500 mb-1 font-medium">Expected header</p>
                  <pre class="text-xs font-mono whitespace-pre-wrap text-gray-800" x-text="csvHeader"></pre>
                </div>
              </div>

              <div class="mt-6 flex items-center justify-end gap-2">
                <button
                  type="button"
                  class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-200 hover:bg-gray-50"
                  @click="closeImport()"
                >
                  Cancel
                </button>

                <button
                  type="submit"
                  class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700"
                  :disabled="submitting"
                  :class="submitting ? 'opacity-60 cursor-not-allowed' : ''"
                >
                  <span x-show="!submitting">Upload</span>
                  <span x-show="submitting">Uploading...</span>
                </button>
              </div>
            </form>

          </div>
        </div>
      </div>

    </div>
  </main>

  <script>
    function importStudentsPage() {
      return {
        modal: { open: false },
        submitting: false,
        search: '',

        // ✅ edit these columns to match your EnrolledStudent table
        csvHeader: "id_number,name,organization_name",
        csvExample:
`id_number,name,organization_name
2025-0001,Juan Dela Cruz,Association of Computer Engineering Student
2025-0002,Maria Santos,General Education Society`,

        openImport() { this.modal.open = true; },
        closeImport() { this.modal.open = false; this.submitting = false; },

        onSubmit() { this.submitting = true; },

        copySample() {
          const text = this.csvExample;
          navigator.clipboard?.writeText(text).then(() => {
            alert("Sample CSV copied to clipboard.");
          }).catch(() => {
            alert("Copy failed. You can manually select and copy the sample.");
          });
        },

        // client-side search helper
        matches(student) {
          const q = (this.search || '').trim().toLowerCase();
          if (!q) return true;

          const sNo = String(student.student_no ?? student.student_number ?? '').toLowerCase();
          const name = String(student.name ?? student.full_name ?? '').toLowerCase();
          const email = String(student.email ?? '').toLowerCase();
          return sNo.includes(q) || name.includes(q) || email.includes(q);
        },
      }
    }
  </script>

</body>
</html>
