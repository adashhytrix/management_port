<?php

namespace App\Services;

use App\Models\Institute;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentSpreadsheet
{
    public const HEADERS = [
        'name',
        'date_of_birth',
        'email',
        'phone',
        'address',
        'guardian_name',
        'guardian_relationship',
        'guardian_email',
        'guardian_phone',
    ];

    public function import(string $path, Institute $institute, string $extension): int
    {
        $readerType = match (strtolower($extension)) {
            'csv' => 'Csv',
            'xls' => 'Xls',
            'xlsx' => 'Xlsx',
            default => throw ValidationException::withMessages(['importFile' => 'Use a CSV, XLS, or XLSX file.']),
        };
        $reader = IOFactory::createReader($readerType);
        $reader->setReadDataOnly(true);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'student-import-');
        $readPath = $temporaryPath.'.'.strtolower($extension);
        rename($temporaryPath, $readPath);
        if (! copy($path, $readPath)) {
            @unlink($readPath);
            throw ValidationException::withMessages(['importFile' => 'The spreadsheet could not be opened. Upload it again.']);
        }
        try {
            $spreadsheet = $reader->load($readPath);
        } finally {
            @unlink($readPath);
        }

        $rows = $spreadsheet->getActiveSheet()->toArray(null, false, false, false);
        $spreadsheet->disconnectWorksheets();
        if (count($rows) < 2) {
            throw ValidationException::withMessages(['importFile' => 'Add at least one student row beneath the header row.']);
        }

        $headers = array_map(fn ($value) => $this->normalizeHeader((string) $value), array_shift($rows));
        if (! in_array('name', $headers, true)) {
            throw ValidationException::withMessages(['importFile' => 'The first row must include a name column.']);
        }

        $unknown = array_values(array_diff(array_filter($headers), self::HEADERS));
        if ($unknown !== []) {
            throw ValidationException::withMessages(['importFile' => 'Unrecognized column(s): '.implode(', ', $unknown).'. Use the exported template headers.']);
        }

        $records = [];
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $record = [];
            foreach ($headers as $column => $header) {
                if ($header !== '') {
                    $record[$header] = trim((string) ($row[$column] ?? ''));
                }
            }
            $record = array_map(fn ($value) => $value === '' ? null : $value, $record);
            if (! empty($record['date_of_birth']) && is_numeric($record['date_of_birth'])) {
                $record['date_of_birth'] = $this->parseDate($record['date_of_birth']);
            }

            $validator = Validator::make($record, [
                'name' => ['required', 'string', 'max:255'],
                'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:40'],
                'address' => ['nullable', 'string', 'max:2000'],
                'guardian_name' => ['nullable', 'string', 'max:255'],
                'guardian_relationship' => ['nullable', 'string', 'max:100'],
                'guardian_email' => ['nullable', 'email', 'max:255'],
                'guardian_phone' => ['nullable', 'string', 'max:40'],
            ]);
            if ($validator->fails()) {
                $detail = collect($validator->errors()->all())->first();
                throw ValidationException::withMessages(['importFile' => "Row {$rowNumber}: {$detail}"]);
            }

            $validated = $validator->validated();
            if (! empty($validated['date_of_birth']) && ! is_numeric($validated['date_of_birth'])) {
                $validated['date_of_birth'] = $this->parseDate($validated['date_of_birth']);
            }
            $records[] = $validated;
        }

        if ($records === []) {
            throw ValidationException::withMessages(['importFile' => 'No student rows were found.']);
        }

        DB::transaction(function () use ($institute, $records) {
            foreach ($records as $record) {
                $student = new Student($record);
                $institute->students()->save($student);
            }
        });

        return count($records);
    }

    public function export(Institute $institute, string $format): array
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        foreach (self::HEADERS as $index => $header) {
            $sheet->setCellValue([$index + 1, 1], $header);
        }
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $row = 2;
        foreach ($institute->students()->orderBy('name')->orderBy('id')->get() as $student) {
            foreach (self::HEADERS as $index => $field) {
                $value = $field === 'date_of_birth'
                    ? $student->date_of_birth?->format('Y-m-d')
                    : $student->{$field};
                $sheet->setCellValue([$index + 1, $row], $this->safeCellValue($value));
            }
            $row++;
        }
        foreach (range(1, count(self::HEADERS)) as $column) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
        }

        $path = tempnam(sys_get_temp_dir(), 'student-export-');
        if ($format === 'csv') {
            $writer = new Csv($spreadsheet);
            $writer->setUseBOM(true);
        } else {
            $writer = new Xlsx($spreadsheet);
        }
        $writer->save($path);
        $spreadsheet->disconnectWorksheets();

        return [
            'path' => $path,
            'name' => 'student-register-'.now()->format('Y-m-d').'.'.$format,
            'mime' => $format === 'csv' ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    private function normalizeHeader(string $header): string
    {
        return strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '_', $header), '_'));
    }

    private function parseDate(string $date): string
    {
        if (is_numeric($date)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $date)->format('Y-m-d');
        }

        return now()->parse($date)->format('Y-m-d');
    }

    private function safeCellValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
