<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Member;
use App\Policies\DivisionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Member::class, DivisionPolicy::class);
        Gate::policy(Attendance::class, DivisionPolicy::class);
        Gate::define('record-for-division', [DivisionPolicy::class, 'recordForDivision']);
    }
}
