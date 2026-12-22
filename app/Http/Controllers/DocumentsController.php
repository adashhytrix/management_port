<?php

namespace App\Http\Controllers;

use App\Models\FeePayment;
use App\Models\Student;
use App\Services\OperationalEvents;
use Illuminate\Support\Str;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentsController extends Controller
{
    private function student(int $id): Student
    {
        Gate::authorize('view-documents');

        return Student::where('institute_id', auth()->user()->institute_id)->findOrFail($id);
    }

    public function card(int $id): Response
    {
        $student = $this->student($id);

        return response()->view('documents.card', [
            'student' => $student,
            'institute' => auth()->user()->institute,
            'hasPhoto' => $student->photo_path && Storage::disk('local')->exists($student->photo_path),
        ])->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }

    public function photo(int $id): StreamedResponse
    {
        $student = $this->student($id);
        abort_unless($student->photo_path && Storage::disk('local')->exists($student->photo_path), 404);

        return Storage::disk('local')->response($student->photo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function receipt(int $id, OperationalEvents $events): Response
    {
        Gate::authorize('view-documents');
        $institute = auth()->user()->institute;
        $payment = FeePayment::where('institute_id', $institute->id)
            ->whereHas('studentFee', fn ($query) => $query->where('institute_id', $institute->id)
                ->whereHas('student', fn ($student) => $student->where('institute_id', $institute->id)))
            ->with(['studentFee.student', 'creator', 'voider'])->findOrFail($id);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('documents.receipt', [
            'payment' => $payment,
            'fee' => $payment->studentFee,
            'student' => $payment->studentFee->student,
            'institute' => $institute,
            'timezone' => $institute->timezone ?? config('app.timezone'),
        ])->render(), 'UTF-8');
        $pdf->setPaper('a4');
        $pdf->render();
        $student = $payment->studentFee->student;
        $events->record('receipt.generated.'.$payment->id.'.'.Str::uuid(), 'receipt.generated', $payment, [
            'payment_id' => $payment->id,
            'student_id' => $student->id,
            'format' => 'pdf',
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="payment-receipt-'.$payment->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
