<?php

namespace App\Http\Controllers;

use App\Enums\Specialization;
use App\Models\Doctor;
use App\Models\Service;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Every figure here comes from the database, so the page never overstates the clinic.
     */
    public function __invoke(): View
    {
        $services = Service::whereHas('doctors')->orderBy('id')->get();

        return view('home', [
            'doctorCount' => Doctor::count(),
            'serviceCount' => $services->count(),
            'services' => $services->unique('specialization')->take(6),
            'specialties' => Specialization::cases(),
        ]);
    }
}
