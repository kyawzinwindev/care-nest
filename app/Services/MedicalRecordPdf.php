<?php

namespace App\Services;

use App\Models\Appointment;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class MedicalRecordPdf
{
    /**
     * Thai marks sit above and below letters, so the PDF needs a Thai font (Garuda comes with
     * mPDF) and a library that positions them. Otherwise tone marks cover the vowels.
     */
    public function render(Appointment $appointment): string
    {
        $pdf = new Mpdf([
            'format' => 'A4',
            'tempDir' => storage_path('framework/cache/mpdf'),
            'default_font' => 'garuda',
        ]);

        $pdf->SetTitle('CareNest Medical Record');
        $pdf->WriteHTML(view('medical_record_pdf', ['appointment' => $appointment])->render());

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
