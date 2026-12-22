<?php

namespace App\Providers;

use App\Models\ContentPage;
use App\Models\MediaAsset;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Policies\ContentPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ShopPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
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
        // Connect to Exim over loopback, but verify the mail domain on its STARTTLS certificate.
        Mail::extend('loopback_smtp', static function (array $config) {
            $transport = Mail::createSymfonyTransport(['transport' => 'smtp'] + $config);
            $stream = $transport->getStream();
            $options = $stream->getStreamOptions();
            $options['ssl']['peer_name'] = $config['peer_name'];
            $options['ssl']['verify_peer'] = true;
            $options['ssl']['verify_peer_name'] = true;
            $options['ssl']['SNI_enabled'] = true;
            $stream->setStreamOptions($options);

            return $transport;
        });

        foreach ([ContentPage::class, MediaAsset::class] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }
        foreach ([Product::class, ProductCategory::class] as $model) {
            Gate::policy($model, ShopPolicy::class);
        }
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        View::composer('partials.home-latest-products', function (\Illuminate\View\View $view): void {
            $products = Schema::hasTable('products')
                ? Product::where('is_active', true)->latest()->orderByDesc('id')->limit(4)->get(['name', 'slug', 'images', 'price_minor'])
                : collect();

            $view->with('products', $products);
        });
        ResetPassword::createUrlUsing(fn ($user, string $token) => route('password.reset', ['token' => $token, 'email' => $user->email]));
        VerifyEmail::toMailUsing(fn ($user, string $url) => (new MailMessage)
            ->subject('Підтвердження пошти — Рідна Віра')->greeting('Вітаємо!')
            ->line('Підтвердьте електронну пошту свого облікового запису на сайті «Рідна Віра».')
            ->action('Підтвердити пошту', $url)->line('Якщо ви не створювали обліковий запис, цей лист можна проігнорувати.')
            ->salutation('Духовний центр «Рідна Віра»'));
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Відновлення пароля — Рідна Віра')->greeting('Вітаємо!')
            ->line('Ми отримали запит на зміну пароля вашого особистого кабінету.')
            ->action('Створити новий пароль', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('Посилання діє '.config('auth.passwords.users.expire', 60).' хвилин.')
            ->line('Якщо ви не надсилали запит, ваш пароль залишається без змін.')
            ->salutation('Духовний центр «Рідна Віра»'));
    }
}
