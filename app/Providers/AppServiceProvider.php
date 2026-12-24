<?php

namespace App\Providers;

use App\Contracts\NotificationChannelDriver;
use App\Contracts\WebPushTransport;
use App\Listeners\RemovePushSubscriptionOnLogout;
use App\Services\Notification\LogNotificationChannel;
use App\Services\Notification\MinishlinkWebPushTransport;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(NotificationChannelDriver::class, LogNotificationChannel::class);
        $this->app->bind(WebPushTransport::class, MinishlinkWebPushTransport::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Event::listen(Logout::class, RemovePushSubscriptionOnLogout::class);

        RateLimiter::for('join-class', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            return (new MailMessage)
                ->subject('Verifikasi Alamat Email - CLASSHUB')
                ->greeting('Halo, '.$notifiable->name.'!')
                ->line('Terima kasih telah mendaftar di CLASSHUB. Klik tombol di bawah ini untuk memverifikasi alamat email Anda.')
                ->action('Verifikasi Email', $url)
                ->line('Jika Anda tidak merasa membuat akun di CLASSHUB, abaikan email ini.')
                ->salutation("Salam,\nTim CLASSHUB");
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Atur Ulang Kata Sandi - CLASSHUB')
                ->greeting('Halo!')
                ->line('Anda menerima email ini karena kami menerima permintaan untuk mengatur ulang kata sandi akun CLASSHUB Anda.')
                ->action('Atur Ulang Kata Sandi', $url)
                ->line("Tautan atur ulang kata sandi ini akan kedaluwarsa dalam {$expireMinutes} menit.")
                ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.')
                ->salutation("Salam,\nTim CLASSHUB");
        });
    }
}
