<?php

namespace App\Http\Controllers;

use App\Enums\Specialization;
use App\Models\Service;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Every treatment and price here comes from the database, so the page never overstates the clinic.
     */
    public function __invoke(): View
    {
        $services = Service::whereHas('doctors', fn ($query) => $query->practicing())->orderBy('id')->get();

        return view('home', [
            'startingPrices' => $services->groupBy(fn (Service $service) => $service->specialization->value)
                ->map(fn ($group) => (float) $group->min('price')),
            'services' => $services->unique('specialization')->take(6),
            'specialties' => Specialization::cases(),
        ]);
    }
}
