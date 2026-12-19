<?php

namespace App\Http\Controllers\InstituteAdmin;

use App\Models\Student;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentPhotoController
{
    public function __invoke(int $id): StreamedResponse
    {
        $student = Student::query()
            ->where('institute_id', auth()->user()->institute_id)
            ->findOrFail($id);
        Gate::authorize('view', $student);

        abort_unless($student->photo_path && Storage::disk('local')->exists($student->photo_path), 404);

        return Storage::disk('local')->response($student->photo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
