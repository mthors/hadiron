<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\Models\AttendanceEvidence;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function view(AttendanceEvidence $evidence): StreamedResponse
    {
        $evidence->loadMissing('attendanceEvent.employee.department');

        Gate::authorize('view', $evidence);

        if (! Storage::disk('private')->exists($evidence->storage_path)) {
            abort(404);
        }

        return Storage::disk('private')->response(
            $evidence->storage_path,
            null,
            ['Content-Type' => $evidence->mime_type],
        );
    }
}
