<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\Specialization;
use App\Models\Doctor;
use App\Models\Service;
use App\Services\DoctorAvailability;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Every figure here comes from the database, so the page never overstates the clinic.
     */
    public function __invoke(DoctorAvailability $availability): View
    {
        $services = Service::whereHas('doctors')->orderBy('id')->get();

        // Free times are only useful while patients can book them online.
        $openings = PaymentMethod::onlineOptions() ? $availability->soonest(4) : collect();

        return view('home', [
            'openings' => $openings,
            'doctors' => $openings->isEmpty() ? Doctor::with('user')->has('services')->oldest('id')->take(4)->get() : collect(),
            'doctorCount' => Doctor::count(),
            'serviceCount' => $services->count(),
            'services' => $services->unique('specialization')->take(6),
            'specialties' => Specialization::cases(),
        ]);
    }
}
