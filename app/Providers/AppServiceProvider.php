<?php

namespace App\Providers;

use App\Contracts\Flight\FlightSearchProvider;
use App\Contracts\Hotel\HotelSearchProvider;
use App\Contracts\Messaging\MapProvider;
use App\Contracts\Messaging\SmsSender;
use App\Contracts\Messaging\WhatsAppSender;
use App\Contracts\Payments\PaymentGateway;
use App\Contracts\Tour\TourSearchProvider;
use App\Contracts\Travel\DestinationResolver;
use App\Contracts\Visa\VisaInformationProvider;
use App\Http\Controllers\Admin\HomepageContentController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\SitemapController;
use App\Models\ApiToken;
use App\Models\User;
use App\Observers\CustomerMessageObserver;
use App\Services\Backup\BackupContents;
use App\Services\Content\PageState;
use App\Services\Feature\FeatureManager;
use App\Services\Feature\FeatureRegistry;
use App\Services\Flight\UnavailableFlightSearchProvider;
use App\Services\HomepageContentService;
use App\Services\Hotel\UnavailableHotelSearchProvider;
use App\Services\Integrations\UnavailableMessaging;
use App\Services\Localization\OverridableTranslationLoader;
use App\Services\Messaging\HttpSmsSender;
use App\Services\Messaging\WhatsAppCloudSender;
use App\Services\Payments\UnavailablePaymentGateway;
use App\Services\SettingService;
use App\Services\SiteFacts;
use App\Services\Tour\UnavailableTourSearchProvider;
use App\Services\Travel\TravelServiceRegistry;
use App\Services\Travel\UnavailableDestinationResolver;
use App\Services\Visa\UnavailableVisaInformationProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as IlluminateView;
use Spatie\Backup\Events\BackupManifestWasCreated;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(FeatureRegistry::class);
        $this->app->scoped(FeatureManager::class);

        $this->app->bind(PaymentGateway::class, function (Application $app): PaymentGateway {
            $class = config('payments.gateway');

            return is_string($class) && is_a($class, PaymentGateway::class, true) ? $app->make($class) : new UnavailablePaymentGateway;
        });
        $this->app->bind(SmsSender::class, HttpSmsSender::class);
        $this->app->bind(WhatsAppSender::class, WhatsAppCloudSender::class);
        $this->app->bind(MapProvider::class, UnavailableMessaging::class);

        $this->app->scoped(PageState::class);
        $this->app->extend('translation.loader', fn (Loader $loader): Loader => new OverridableTranslationLoader($loader));

        $this->app->bind(
            FlightSearchProvider::class,
            function (Application $app): FlightSearchProvider {
                $providerName = (string) config('flight.search_provider', 'unavailable');
                $providers = config('flight.providers', []);
                $providerClass = is_array($providers) ? ($providers[$providerName] ?? null) : null;
                if (! is_string($providerClass) || ! is_a($providerClass, FlightSearchProvider::class, true)) {
                    $providerClass = UnavailableFlightSearchProvider::class;
                }

                return $app->make($providerClass);
            }
        );

        $this->bindConfiguredProvider(HotelSearchProvider::class, 'travel_services.services.hotels', UnavailableHotelSearchProvider::class);
        $this->bindConfiguredDependency(DestinationResolver::class, 'travel_services.services.hotels', UnavailableDestinationResolver::class);
        $this->bindConfiguredProvider(TourSearchProvider::class, 'travel_services.services.tours', UnavailableTourSearchProvider::class);
        $this->bindConfiguredProvider(VisaInformationProvider::class, 'travel_services.services.visa', UnavailableVisaInformationProvider::class);
    }

    public function boot(): void
    {
        $this->servePublicUploadsWithoutStorageLink();

        Event::listen(BackupManifestWasCreated::class, BackupContents::class);

        foreach (CustomerMessageObserver::MODELS as $model) {
            $model::observe(CustomerMessageObserver::class);
        }

        Auth::viaRequest('egh-api-token', function (Request $request): ?User {
            $plain = $request->bearerToken();
            if (! is_string($plain) || $plain === '') {
                return null;
            }

            $token = ApiToken::findValid($plain);
            $user = $token?->user;
            if ($token === null || $user === null || ! $user->hasVerifiedEmail() || $user->mustSetUpTwoFactor()) {
                return null;
            }

            if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinutes(5))) {
                $token->forceFill(['last_used_at' => now()])->save();
            }
            $request->attributes->set('api_token', $token);

            return $user;
        });

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('api-auth', fn (Request $request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Blade::if('feature', static function (string $key): bool {
            $user = Auth::user();

            return app(FeatureManager::class)->isVisibleTo($key, $user instanceof User ? $user : null);
        });

        // Parts of a public page that Admin › Website pages can hide, move or replace. See PageState.
        Blade::directive('pageblock', static fn (string $expression): string => "<?php app(\\App\\Services\\Content\\PageState::class)->start(head([{$expression}])); ?>");
        Blade::directive('endpageblock', static fn (): string => '<?php app(\App\Services\Content\PageState::class)->stop(); ?>');
        Blade::directive('pageblocks', static fn (string $expression): string => "<?php echo app(\\App\\Services\\Content\\PageState::class)->render({$expression}); ?>");
        Blade::directive('pageimage', static fn (string $expression): string => "<?php echo e(app(\\App\\Services\\Content\\PageState::class)->image(...array_slice([{$expression}], 0, 2))); ?>");
        Blade::directive('pagelink', static fn (string $expression): string => "<?php echo e(app(\\App\\Services\\Content\\PageState::class)->link(...array_slice([{$expression}], 0, 2))); ?>");

        View::composer(['home', 'dashboard', 'layouts.site'], function (IlluminateView $view): void {
            $view->with('travelServices', app(TravelServiceRegistry::class)->all());
        });

        View::composer(['home', 'layouts.site', 'public.support'], function (IlluminateView $view): void {
            $chrome = app(HomepageContentService::class)->siteChrome();

            // Official brand/contact fallbacks. Existing admin settings still win
            // whenever they contain a non-empty value.
            if (empty($chrome['siteLogo'])) {
                $chrome['siteLogo'] = asset('images/eagle-global-hub-logo.png');
            }

            $contact = is_array($chrome['siteContact'] ?? null) ? $chrome['siteContact'] : [];
            // One phone source for the whole site: SiteFacts (setting, or the official number).
            $contact['phone'] = app(SiteFacts::class)->phoneDisplay();
            $contact['phone_e164'] = app(SiteFacts::class)->phoneE164();
            $contact['email'] = filled($contact['email'] ?? null) ? $contact['email'] : 'info@eagleglobalhub.com';
            $contact['address'] = filled($contact['address'] ?? null)
                ? $contact['address']
                : 'Mysha Chowdhury Tower, Ga-30/B, Pragati Sharani, Shahjadpur, Gulshan, Dhaka-1212';
            $chrome['siteContact'] = $contact;

            $view->with($chrome);
        });

        View::composer(['layouts.site', 'layouts.auth'], function (IlluminateView $view): void {
            $analytics = app(SettingService::class)->group('analytics');
            $metaPixelId = trim((string) ($analytics['meta_pixel_id'] ?? ''));
            $metaPixelEnabled = (bool) ($analytics['meta_pixel_enabled'] ?? false);
            $metaPixelActive = $metaPixelEnabled
                && preg_match('/^\d{5,30}$/D', $metaPixelId) === 1;

            $view->with([
                'metaPixelActive' => $metaPixelActive,
                'metaPixelId' => $metaPixelActive ? $metaPixelId : null,
            ]);
        });

        View::composer('home', function (IlluminateView $view): void {
            $view->with('homeContent', app(HomepageContentService::class)->home());
        });

        Route::post('/newsletter/subscribe', [NewsletterSubscriptionController::class, 'store'])
            ->middleware(['web', 'throttle:6,1'])
            ->name('newsletter.subscribe');
        Route::get('/sitemap.xml', SitemapController::class)
            ->middleware('web')
            ->name('sitemap');

        Route::prefix('admin/homepage')
            ->name('admin.homepage.')
            ->middleware(['web', 'auth', 'verified', 'role:admin|super-admin', 'permission:settings.view'])
            ->group(function (): void {
                Route::get('/', [HomepageContentController::class, 'index'])->name('index');
                Route::patch('/settings', [HomepageContentController::class, 'updateSettings'])->middleware('permission:settings.manage')->name('settings.update');
                Route::post('/blocks', [HomepageContentController::class, 'store'])->middleware('permission:settings.manage')->name('blocks.store');
                Route::patch('/blocks/{homepageBlock}', [HomepageContentController::class, 'update'])->middleware('permission:settings.manage')->name('blocks.update');
                Route::delete('/blocks/{homepageBlock}', [HomepageContentController::class, 'destroy'])->middleware('permission:settings.manage')->name('blocks.destroy');
            });
    }

    /** @param class-string $contract @param class-string $fallback */
    private function bindConfiguredProvider(string $contract, string $configKey, string $fallback): void
    {
        $this->app->bind($contract, function (Application $app) use ($contract, $configKey, $fallback): object {
            $providerName = (string) config($configKey.'.provider', 'unavailable');
            $providers = config($configKey.'.providers', []);
            $providerClass = is_array($providers) ? ($providers[$providerName] ?? null) : null;
            if (! is_string($providerClass) || ! is_a($providerClass, $contract, true)) {
                $providerClass = $fallback;
            }

            return $app->make($providerClass);
        });
    }

    /** @param class-string $contract @param class-string $fallback */
    private function bindConfiguredDependency(string $contract, string $configKey, string $fallback): void
    {
        $this->app->bind($contract, function (Application $app) use ($contract, $configKey, $fallback): object {
            $providerName = (string) config($configKey.'.provider', 'unavailable');
            $dependencies = config($configKey.'.provider_dependencies.'.$providerName, []);
            $dependencyClass = is_array($dependencies) ? ($dependencies[$contract] ?? null) : null;
            if (! is_string($dependencyClass) || ! is_a($dependencyClass, $contract, true)) {
                $dependencyClass = $fallback;
            }

            return $app->make($dependencyClass);
        });
    }

    /**
     * Uploaded public files normally load through the public/storage link. When
     * that link is missing (a fresh server, or a host without symlinks), point
     * their URLs at the /uploads route instead so the logo and photos still show.
     */
    private function servePublicUploadsWithoutStorageLink(): void
    {
        $linkTarget = realpath(public_path('storage'));

        if ($linkTarget !== false && $linkTarget === realpath(storage_path('app/public'))) {
            return;
        }

        config(['filesystems.disks.public.url' => rtrim((string) config('app.url'), '/').'/uploads']);
    }
}
