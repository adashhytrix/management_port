<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\StudentSpreadsheet;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentExportController extends Controller
{
    public function __invoke(Request $request, StudentSpreadsheet $spreadsheets): BinaryFileResponse
    {
        $request->user()->can('viewAny', Student::class) || abort(403);
        $format = $request->string('format')->lower()->toString();
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        $export = $spreadsheets->export($request->user()->institute, $format);

        return response()->download($export['path'], $export['name'], [
            'Content-Type' => $export['mime'],
        ])->deleteFileAfterSend();
    }
}
