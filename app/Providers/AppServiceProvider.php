<?php

/**
 * Application Service Provider
 *
 * Configures pagination rendering and binds the Course & Subject GoF Facade.
 *
 * @author Ko Soon Lee (25WMR12907) - Course & Subject Module
 */

namespace App\Providers;

use App\Facades\CourseSubjectManagementFacade;
use App\Models\ReplacementAppeal;
use App\Observers\ReplacementAppealObserver;
use App\Services\CourseModule\CourseService;
use App\Services\CourseModule\CourseSubjectService;
use App\Services\CourseModule\EnrollmentApiClient;
use App\Services\CourseModule\SubjectService;
use App\Services\CourseModule\TimetableApiClient;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CourseSubjectManagementFacade::class, function ($app) {
            return new CourseSubjectManagementFacade(
                $app->make(CourseService::class),
                $app->make(SubjectService::class),
                $app->make(CourseSubjectService::class),
                $app->make(EnrollmentApiClient::class),
                $app->make(TimetableApiClient::class),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        ReplacementAppeal::observe(ReplacementAppealObserver::class);
    }
}
