<?php

namespace App\Support;

/**
 * Lets reviewers finish a booking without a real payment. A production site needs a second,
 * deliberate setting, so a real clinic cannot turn this on by accident.
 */
class DemoMode
{
    public static function active(): bool
    {
        return config('clinic.demo_mode')
            && (! app()->isProduction() || config('clinic.demo_in_production'));
    }
}
