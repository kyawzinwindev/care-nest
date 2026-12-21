<?php

namespace App\Exceptions;

use App\Enums\AppointmentStatus;
use InvalidArgumentException;

class InvalidAppointmentTransition extends InvalidArgumentException
{
    public static function between(AppointmentStatus $from, AppointmentStatus $to): self
    {
        if ($from === $to) {
            return new self(sprintf('This appointment is already %s.', strtolower($to->label())));
        }

        return new self(sprintf(
            'This appointment is %s and cannot be changed to %s.',
            strtolower($from->label()),
            strtolower($to->label()),
        ));
    }
}
