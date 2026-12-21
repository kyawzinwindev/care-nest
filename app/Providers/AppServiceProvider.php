<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Blog;
use App\Models\Branch;
use App\Models\ClinicClosure;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use App\Policies\AppointmentPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BlogPolicy;
use App\Policies\BranchPolicy;
use App\Policies\ClinicClosurePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\SchedulePolicy;
use App\Policies\ServicePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Schedule::class, SchedulePolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(Blog::class, BlogPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(ClinicClosure::class, ClinicClosurePolicy::class);

        Payment::observe(\App\Observers\PaymentObserver::class);
        Appointment::observe(\App\Observers\AppointmentObserver::class);
    }
}
