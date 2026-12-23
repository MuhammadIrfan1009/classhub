<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $resetStatusMessage = 'Jika email tersebut terdaftar, tautan atur ulang kata sandi telah dikirim.';

        $this->app->bind(
            SuccessfulPasswordResetLinkRequestResponse::class,
            fn () => new class($resetStatusMessage) implements SuccessfulPasswordResetLinkRequestResponse
            {
                public function __construct(private string $status) {}

                public function toResponse($request)
                {
                    return back()->with('status', $this->status);
                }
            }
        );

        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            fn () => new class($resetStatusMessage) implements FailedPasswordResetLinkRequestResponse
            {
                public function __construct(private string $status) {}

                public function toResponse($request)
                {
                    return back()->with('status', $this->status);
                }
            }
        );

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('forgot-password', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('verification', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        $this->app->booted(function () {
            $routes = Route::getRoutes();
            $routes->refreshNameLookups();

            $routes->getByName('register.store')?->middleware('throttle:register');
            $routes->getByName('password.email')?->middleware('throttle:forgot-password');
        });
    }
}
