<?php

namespace App\Support;

/**
 * Lets reviewers finish a booking without a real payment. Never active in production.
 */
class DemoMode
{
    public static function active(): bool
    {
        return config('clinic.demo_mode') && ! app()->isProduction();
    }
}
