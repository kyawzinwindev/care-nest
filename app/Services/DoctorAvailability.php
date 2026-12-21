<?php

namespace App\Services;

use App\Enums\TimeSlotStatus;
use App\Models\Schedule;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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
     * The first time a patient could book, or null when nothing is free.
     */
    public function nextSlot(int $doctorId): ?TimeSlot
    {
        return $this->freeSlots()->where('schedules.doctor_id', $doctorId)
            ->lazy(50)
            ->first(fn (TimeSlot $slot) => $slot->startsAt()->isFuture());
    }

    /**
     * The next free time of each doctor who offers a treatment, soonest first.
     *
     * @return Collection<int, TimeSlot>
     */
    public function soonest(int $limit): Collection
    {
        return $this->freeSlots()
            ->whereHas('schedule.doctor.services')
            ->with('schedule.doctor.user')
            ->lazy(100)
            ->filter(fn (TimeSlot $slot) => $slot->startsAt()->isFuture())
            ->unique(fn (TimeSlot $slot) => $slot->schedule->doctor_id)
            ->take($limit)
            ->values()
            ->collect();
    }

    /**
     * Available slots from today on, in date and time order.
     */
    private function freeSlots(): Builder
    {
        return TimeSlot::where('time_slots.status', TimeSlotStatus::AVAILABLE)
            ->whereHas('schedule', fn ($query) => $query
                ->open()
                ->where('date', '>=', now(config('clinic.timezone'))->format('Y-m-d')))
            ->with('schedule')
            ->join('schedules', 'schedules.id', '=', 'time_slots.schedule_id')
            ->orderBy('schedules.date')
            ->orderBy('time_slots.start_time')
            ->orderBy('time_slots.id')
            ->select('time_slots.*');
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
