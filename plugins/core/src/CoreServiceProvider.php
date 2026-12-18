<?php

namespace Lasabro\Core;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Lasabro\Core\Console\CheckDeadlines;
use Lasabro\Core\Console\Heartbeat;
use Lasabro\Core\Console\LasabroFingerprint;
use Lasabro\Core\Console\Prune;
use Lasabro\Core\Console\ResetUserPasswords;
use Lasabro\Core\Models\User;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Services\Sms\AfricasTalkingSmsGateway;
use Lasabro\Core\Services\Sms\BrevoSmsGateway;
use Lasabro\Core\Services\Sms\LogSmsGateway;
use Lasabro\Core\Services\Sms\SmsGateway;
use Lasabro\Core\Support\Database\ShortNameMySqlConnection;
use Lasabro\Core\Support\Extensions;
use Lasabro\Core\Support\Lasabro\LookupDeclarationHandler;
use Lasabro\Core\Support\Lasabro\MenuVisibilityHandler;
use Lasabro\Core\Support\Lasabro\NavigationDeclarationHandler;
use Lasabro\Core\Support\Lasabro\PermissionDeclarationHandler;
use Lasabro\Core\Support\Lasabro\WidgetVisibilityHandler;
use Lasabro\Core\Support\PermissionGate;
use Lasabro\Framework\Plugin\DeclarationRegistry;
use Lasabro\Framework\PluginServiceProvider;

/**
 * Wires the core of every LASABRO edition: tenancy context, the extension registry other plugins contribute to, SMS gateway choice,
 * the short-name database connection, the declaration handlers for menu and widgets, scheduler jobs and the shared rate limiters.
 */
class CoreServiceProvider extends PluginServiceProvider
{
    protected array $commands = [CheckDeadlines::class, Heartbeat::class, LasabroFingerprint::class, Prune::class, ResetUserPasswords::class];

    protected function registerPlugin(): void
    {
        $this->app->singleton(Extensions::class);
        $this->app->scoped(OrganizationContext::class);   // fresh per request / queue job

        // SMS provider is a configuration choice (SMS_DRIVER), not a code change.
        $this->app->bind(SmsGateway::class, fn () => match (config('ops.sms.driver')) {
            'brevo' => new BrevoSmsGateway,
            'africastalking' => new AfricasTalkingSmsGateway,
            default => new LogSmsGateway,
        });

        Connection::resolverFor(
            'mysql',
            function ($connection, $database, $prefix, $config) {
                return new ShortNameMySqlConnection(
                    $connection,
                    $database,
                    $prefix,
                    $config
                );
            }
        );

        $this->app->afterResolving(DeclarationRegistry::class, function (DeclarationRegistry $registry) {
            $registry->register(new LookupDeclarationHandler);
            $registry->register(new PermissionDeclarationHandler);
            $registry->register(new MenuVisibilityHandler);
            $registry->register(new NavigationDeclarationHandler);
            $registry->register(new WidgetVisibilityHandler);
        });
    }

    protected function bootPlugin(): void
    {
        // A permission code is an ability: `$user->can('case.view_all')` answers from the organization context.
        Gate::before(fn ($user, string $ability) => PermissionGate::check($user, $ability, app(OrganizationContext::class)));

        // API tokens issued before the user model moved into this plugin are stored with the old class name; keep reading and writing that name.
        Relation::morphMap(['App\\Models\\User' => User::class], true);

        // Reset links open the SPA, not a Laravel view.
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('ops.frontend_url'), '/').'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));

        // Hardening
        if (app()->isProduction() && config('ops.security.force_https', true)) {
            URL::forceScheme('https');
        }

        // Scheduler jobs of the core.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('ops:heartbeat')->everyMinute();
            $schedule->command('ops:prune')->dailyAt('02:30')->withoutOverlapping();
        });

        RateLimiter::for('health', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);
    }
}
