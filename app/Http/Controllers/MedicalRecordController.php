<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Enums\AppointmentStatus;
use App\Enums\Role;
use Illuminate\Support\Facades\Auth;
use App\Services\MedicalRecordPdf;

class MedicalRecordController extends Controller
{
    public function download(Appointment $appointment)
    {
        // 1. Ensure user is authenticated
        if (!Auth::check()) {
            abort(401, 'Unauthenticated.');
        }

        $user = Auth::user();

        // 2. Validate role and ownership (only owner patient can download)
        if ($user->role !== Role::PATIENT || !$user->patient || $user->patient->id !== $appointment->patient_id) {
            abort(403, 'Unauthorized access to this medical record.');
        }

        // 3. Validate appointment status is Finished
        if ($appointment->status !== AppointmentStatus::FINISHED) {
            abort(400, 'Medical record is only available for completed appointments.');
        }

        // 4. Load required relationships
        $appointment->load(['doctor.user', 'patient.user', 'service']);

        // Made before the response starts, so a failure cannot end in a broken file.
        $pdf = app(MedicalRecordPdf::class)->render($appointment);

        AuditLog::record('medical_record_downloaded', $appointment);

        return response()->streamDownload(
            fn () => print($pdf),
            "CareNest_Medical_Record_{$appointment->id}.pdf",
            ['Content-Type' => 'application/pdf'],
        );
    }
}
