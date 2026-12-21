<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DoctorAvailability
{
    /**
     * Upcoming dates when the doctor works, leaving out holidays and leave.
     *
     * @return Collection<int, Carbon>
     */
    public function dates(int $doctorId): Collection
    {
        return Schedule::open()
            ->where('doctor_id', $doctorId)
            ->where('date', '>=', now(config('clinic.timezone'))->format('Y-m-d'))
            ->orderBy('date')
            ->pluck('date')
            ->unique()
            ->values();
    }

    /**
     * Every slot that day that has not started, across all of the doctor's shifts.
     * Taken slots are included, so callers can show them as unavailable.
     *
     * @return Collection<int, TimeSlot>
     */
    public function slots(int $doctorId, string $date): Collection
    {
        return TimeSlot::whereHas('schedule', fn ($query) => $query
            ->open()
            ->where('doctor_id', $doctorId)
            ->whereDate('date', Carbon::parse($date)))
            ->with('schedule.branch')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (TimeSlot $slot) => $slot->startsAt()->isFuture())
            ->values();
    }
}
