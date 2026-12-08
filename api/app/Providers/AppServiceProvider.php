<?php

namespace App\Providers;

use App\Contracts\SmsGateway;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\Sms\FakeSmsGateway;
use App\Services\Sms\TwilioSmsGateway;
use App\Support\Telephone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Pilote SMS choisi dans le .env (SMS_DRIVER=fake | twilio)
        $this->app->singleton(SmsGateway::class, function () {
            $c = config('agriconseil.sms');

            return $c['driver'] === 'twilio'
                ? new TwilioSmsGateway($c['twilio']['sid'], $c['twilio']['token'], $c['twilio']['from'], url('/api/v1/webhooks/sms'))
                : new FakeSmsGateway;
        });
    }

    public function boot(): void
    {
        // Chaque permission du rôle est une Gate : Gate::allows('sms.conseil'), @can côté Blade, etc.
        foreach (PermissionService::toutes() as $permission) {
            Gate::define($permission, fn (User $user) => PermissionService::peut($user, $permission));
        }

        // Limites contre les essais en rafale (429 + en-tête Retry-After)
        RateLimiter::for('connexion', fn (Request $r) => Limit::perMinute(config('agriconseil.auth.connexions_par_minute'))
            ->by(mb_strtolower((string) $r->input('identifiant')).'|'.$r->ip()));
        RateLimiter::for('code-sms', fn (Request $r) => Limit::perHour(config('agriconseil.auth.codes_sms_par_heure'))
            ->by('code|'.(Telephone::normaliser($r->input('telephone') ?? $r->input('identifiant')) ?? $r->ip())));
        RateLimiter::for('code-verif', fn (Request $r) => Limit::perMinute(10)
            ->by('verif|'.(Telephone::normaliser($r->input('telephone') ?? $r->input('identifiant')) ?? '').'|'.$r->ip()));
    }
}
