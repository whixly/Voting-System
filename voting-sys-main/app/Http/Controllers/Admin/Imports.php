<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EnrolledStudent;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class Imports extends Controller
{
    public function index()
    {
        $students = EnrolledStudent::orderBy('created_at', 'desc')->get();
        return view('admin.imports.index', compact('students'));
    }

    private function cleanCsvValue($value): string
    {
        $value = (string) $value;

        // Remove UTF-8 BOM if present
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);

        // Trim spaces
        $value = trim($value);

        // If not valid UTF-8, convert from common Windows encodings to UTF-8
        if ($value !== '' && !mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8,Windows-1252,ISO-8859-1');
        }

        // Drop any remaining invalid sequences
        $fixed = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
        if ($fixed !== false) $value = $fixed;

        return $value;
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'], // 5MB
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $file = $request->file('csv_file');

        if (!$file->isValid()) {
            return back()->with('error', 'Uploaded file is not valid.');
        }

        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->with('error', 'Unable to read the uploaded CSV file.');
        }

        try {
            $rawHeader = fgetcsv($handle);
            if (!$rawHeader) {
                fclose($handle);
                return back()->with('error', 'CSV file is empty.');
            }

            // Clean and normalize headers
            $header = array_map(function ($h) {
                $h = $this->cleanCsvValue($h);
                return strtolower($h);
            }, $rawHeader);

            $required = ['id_number', 'name', 'organization_name'];
            foreach ($required as $col) {
                if (!in_array($col, $header, true)) {
                    fclose($handle);
                    return back()->with(
                        'error',
                        "CSV header missing required column: {$col}. Expected header: id_number,name,organization_name"
                    );
                }
            }

            $idx = array_flip($header);

            $created = 0;
            $updated = 0;
            $skipped = 0;

            DB::beginTransaction();

            while (($row = fgetcsv($handle)) !== false) {
                // Skip empty lines
                if (count($row) === 1 && trim((string)$row[0]) === '') {
                    $skipped++;
                    continue;
                }

                $idNumber = $this->cleanCsvValue($row[$idx['id_number']] ?? '');
                $name     = $this->cleanCsvValue($row[$idx['name']] ?? '');
                $org      = $this->cleanCsvValue($row[$idx['organization_name']] ?? '');

                if ($idNumber === '' || $name === '' || $org === '') {
                    $skipped++;
                    continue;
                }

                // Upsert by unique id_number
                $student = EnrolledStudent::where('id_number', $idNumber)->first();

                if ($student) {
                    $student->update([
                        'name' => $name,
                        'organization_name' => $org,
                    ]);
                    $updated++;
                } else {
                    EnrolledStudent::create([
                        'id_number' => $idNumber,
                        'name' => $name,
                        'organization_name' => $org,
                    ]);
                    $created++;
                }
            }

            DB::commit();
            fclose($handle);

            return redirect()
                ->route('admin.imports.index')
                ->with('success', "Import complete. Created: {$created}, Updated: {$updated}, Skipped: {$skipped}.");
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);

            // Return a safe message (avoid dumping invalid bytes)
            return back()->with('error', 'Import failed. Please ensure your CSV is saved as "CSV UTF-8" and try again.');
        }
    }
}
