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
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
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

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $expires = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Atur ulang password · Kuesioner LKPP')
                ->greeting('Halo'.(filled($notifiable->name ?? null) ? ', '.$notifiable->name : '').'!')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Kuesioner LKPP Anda.')
                ->action('Buat password baru', $url)
                ->line("Tautan ini berlaku selama {$expires} menit.")
                ->line('Jika Anda tidak meminta pengaturan ulang password, abaikan email ini. Password Anda tidak akan berubah.')
                ->salutation('Salam, Tim Kuesioner LKPP');
        });
    }
}
