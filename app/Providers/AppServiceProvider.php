<?php

namespace App\Providers;

use App\Cms\Install\Installation;
use App\Cms\Languages;
use App\Cms\Settings;
use App\Cms\Theme\SiteTextLoader;
use App\Cms\Theme\ThemeManager;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ThemeManager::class);
        $this->app->extend('translation.loader', fn (Loader $files) => new SiteTextLoader($files));
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Password::defaults(fn () => Password::min(10));
        Date::macro('inSiteTime', fn () => $this->copy()->setTimezone(config('cms.timezone', 'UTC')));
        // Carbon'da 'uz' kirillcha. Livewire har so'rovda tilni qayta o'rnatadi, shuning uchun hodisani ham tinglaymiz.
        $dates = fn () => Date::setLocale(app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale());
        $dates();
        Event::listen(LocaleUpdated::class, $dates);

        // Begona domen nomi bilan yuborilgan so'rov parol havolasini o'g'irlamasligi uchun.
        Event::listen(NotificationSending::class, function (NotificationSending $event) {
            if ($event->notification instanceof ResetPassword && ! $this->app->runningUnitTests()
                && strcasecmp(request()->getHost(), (string) parse_url((string) config('app.url'), PHP_URL_HOST)) !== 0) {
                Log::warning('Parol havolasi yuborilmadi: domen .env dagi APP_URL bilan mos emas.');

                return false;
            }
        });

        // View/rout tayyor bo'lgach, so'rov kelganda ishlaydi: o'rnatilmagan tizimda bazaga murojaat yo'q.
        if (! Installation::done()) {
            return;
        }
        $this->app->booted(function () {
            try {
                static::applySettings();
            } catch (Throwable $e) {
                // Baza vaqtincha ishlamasa, konsol buyruqlari va xato sahifasi baribir ochilishi kerak.
                Log::error('Sozlamalar yuklanmadi: '.$e->getMessage());
            }
        });
    }

    public static function applySettings(): void
    {
        if ($zone = Settings::get('site.timezone')) {
            // Baza doim UTC'da, mintaqa faqat ko'rsatish va formalar uchun. Shunda uni keyin almashtirish sanalarni surmaydi.
            config(['cms.timezone' => $zone]);
            FilamentTimezone::set($zone);
        }
        if (Settings::get('mail.mailer') === 'smtp') {
            $password = (string) Settings::get('mail.password', '');
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => Settings::get('mail.host'),
                'mail.mailers.smtp.port' => (int) Settings::get('mail.port', 587),
                'mail.mailers.smtp.scheme' => (int) Settings::get('mail.port') === 465 ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => Settings::get('mail.username'),
                'mail.mailers.smtp.password' => $password === '' ? null : rescue(fn () => Crypt::decryptString($password), null, false),
                'mail.mailers.smtp.timeout' => 10,
            ]);
        } elseif (Settings::get('mail.mailer') === 'sendmail') {
            config(['mail.default' => 'sendmail']);
        } elseif (Settings::get('mail.mailer') === 'log') {
            config(['mail.default' => 'log']);
        }
        if ($from = Settings::get('mail.from') ?: Settings::get('org.email')) {
            config(['mail.from' => ['address' => $from, 'name' => Settings::text('site.title', Languages::default(), 'CMS')]]);
        }
        app(ThemeManager::class)->boot();
    }
}
