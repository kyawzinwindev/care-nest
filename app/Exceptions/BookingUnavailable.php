<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A booking was refused for a reason that is safe to show to the patient.
 */
class BookingUnavailable extends RuntimeException {}
