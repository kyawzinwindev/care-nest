<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentReceiptController extends Controller
{
    public function __invoke(Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment);

        abort_unless(
            $payment->screenshot && Storage::disk(Payment::RECEIPT_DISK)->exists($payment->screenshot),
            404,
        );

        return Storage::disk(Payment::RECEIPT_DISK)->response($payment->screenshot, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
