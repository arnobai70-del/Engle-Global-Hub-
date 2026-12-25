<?php

namespace Tests\Feature\Travel;

use App\Contracts\Hotel\HotelSearchProvider;
use App\Models\User;
use App\Services\Integrations\ProviderStatus;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTravelServiceAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_dashboard_offers_a_quote_and_no_online_search_without_a_provider(): void
    {
        $this->actingAs($this->customer())->get(route('dashboard'))->assertOk()
            ->assertSee(route('hotels.index'), false)->assertSee(route('visa.index'), false)
            ->assertSee('Ask our team for a quote')->assertDontSee('Search online')->assertDontSee('Not Configured');
    }

    public function test_online_search_appears_after_the_provider_was_tested_and_only_with_permission(): void
    {
        $this->configureHotelProvider('dashboard-secret-must-not-render');
        app(ProviderStatus::class)->recordVerified('hotels');

        $this->actingAs($this->customer())->get(route('dashboard'))->assertOk()
            ->assertSee('Search online')->assertDontSee('dashboard-secret-must-not-render');
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertDontSee('Search online');
    }

    private function customer(): User
    {
        $customer = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $customer->assignRole('customer');

        return $customer;
    }

    private function configureHotelProvider(string $apiKey): void
    {
        config()->set('travel_services.services.hotels.enabled', true);
        config()->set(
            'travel_services.services.hotels.provider',
            'dashboard-test-provider',
        );
        config()->set(
            'travel_services.services.hotels.providers.dashboard-test-provider',
            DashboardHotelSearchProvider::class,
        );
        config()->set(
            'travel_services.services.hotels.provider_requirements.dashboard-test-provider',
            ['credentials.api_key'],
        );
        config()->set(
            'travel_services.services.hotels.credentials.api_key',
            $apiKey,
        );
    }
}

class DashboardHotelSearchProvider implements HotelSearchProvider
{
    /**
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     */
    public function search(array $criteria): array
    {
        return [];
    }
}
