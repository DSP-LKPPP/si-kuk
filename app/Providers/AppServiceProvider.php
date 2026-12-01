<?php

namespace App\Providers;

use App\Integrations\AssessmentSessions\Clients\DemoAssessmentSessionApiClient;
use App\Integrations\AssessmentSessions\Contracts\AssessmentSessionApiProvider;
use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Observers\SurveyFormActivityObserver;
use App\Policies\SurveyFormActivityLogPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AssessmentSessionApiProvider::class, DemoAssessmentSessionApiClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(SurveyFormActivityLog::class, SurveyFormActivityLogPolicy::class);
        SurveyForm::observe(SurveyFormActivityObserver::class);
        SurveyFormVersion::observe(SurveyFormActivityObserver::class);
        SurveySection::observe(SurveyFormActivityObserver::class);
        SurveyQuestion::observe(SurveyFormActivityObserver::class);
        SurveyOption::observe(SurveyFormActivityObserver::class);
    }
}
