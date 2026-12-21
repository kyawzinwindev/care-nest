<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SecureReceipts extends Command
{
    protected $signature = 'receipts:secure';

    protected $description = 'Move payment receipts from the public disk to private storage';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(Payment::RECEIPT_DISK);
        $moved = 0;

        foreach ($public->files('payments') as $path) {
            // Only remove the public copy once the private one is confirmed.
            if (! $private->exists($path)) {
                $private->put($path, $public->get($path));
            }

            if ($private->size($path) !== $public->size($path)) {
                $this->error("Skipped {$path}: the private copy does not match.");

                continue;
            }

            $public->delete($path);
            $moved++;
        }

        $this->info("Moved {$moved} receipt(s) to private storage.");

        return self::SUCCESS;
    }
}
