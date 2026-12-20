<?php

namespace App\Providers;

use Spatie\Activitylog\Models\Activity;
use App\Policies\ActivityPolicy;
use BezhanSalleh\FilamentExceptions\Models\Exception;
use Filament\Notifications\Auth\ResetPassword as FilamentResetPassword;
use App\Policies\ExceptionPolicy;
use App\Models\PreOrder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Send admin reset mail immediately; production only runs a Fisho worker.
        $this->app->resolving(FilamentResetPassword::class, static function (FilamentResetPassword $notification): void {
            $notification->onConnection('sync');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\Post::observe(\App\Filament\Support\OperationsAudit::class);
        \App\Models\FishType::observe(\App\Filament\Support\OperationsAudit::class);
        \App\Models\TpiVerification::observe(\App\Filament\Support\OperationsAudit::class);

        \Illuminate\Support\Facades\RateLimiter::for('asisten-chat', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(\App\Support\AsistenReply::REQUESTS_PER_MINUTE)
                ->by('asisten-chat:user:'.$request->user()->getAuthIdentifier())
                ->response(fn (\Illuminate\Http\Request $request, array $headers) => response()->json([
                    'success' => false,
                    'message' => 'Batas request Asisten tercapai. Silakan coba kembali nanti.',
                    'data' => null,
                ], 429, $headers));
        });

        \Illuminate\Support\Facades\RateLimiter::for('external-info', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(\App\Support\ExternalInfo::REQUESTS_PER_MINUTE)
                ->by('external-info:'.$request->ip())
                ->response(fn (\Illuminate\Http\Request $request, array $headers) => response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak permintaan informasi. Silakan coba kembali nanti.',
                    'data' => null,
                ], 429, $headers));
        });

        // Production TLS terminates at the public router, before Laravel.
        if ($this->app->isProduction()) {
            \Illuminate\Support\Facades\URL::forceHttps();
        }

        Gate::before(function ($user, $ability, array $arguments) {
            // Pre-orders always use their participant policy, even for super admins.
            $subject = $arguments[0] ?? null;
            if (($subject === Activity::class || $subject instanceof Activity) && ! in_array($ability, ['view', 'viewAny'], true)) {
                return false;
            }
            if ($subject === PreOrder::class || $subject instanceof PreOrder) {
                return null;
            }

            if ($user->hasRole('super_admin')) {
                return true;
            }
        });

        /**
         * Register policies
         */
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Exception::class, ExceptionPolicy::class);
        // The installed exceptions plugin supplies its model with a leading slash.
        Gate::policy('\\'.Exception::class, ExceptionPolicy::class);

    }
}
