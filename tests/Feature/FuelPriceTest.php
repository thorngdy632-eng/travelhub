<?php

namespace Tests\Feature;

use App\Models\FuelPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FuelPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fuel_page_shows_latest_cards_history_and_trends(): void
    {
        $user = User::factory()->create();

        FuelPrice::create([
            'province' => 'Phnom Penh',
            'fuel_type' => 'regular',
            'price' => 4000,
            'record_date' => today()->subDay()->toDateString(),
        ]);
        FuelPrice::create([
            'province' => 'Phnom Penh',
            'fuel_type' => 'regular',
            'price' => 4100,
            'record_date' => today()->toDateString(),
        ]);
        FuelPrice::create([
            'province' => 'Phnom Penh',
            'fuel_type' => 'diesel',
            'price' => 3950,
            'record_date' => today()->subDay()->toDateString(),
        ]);
        FuelPrice::create([
            'province' => 'Phnom Penh',
            'fuel_type' => 'diesel',
            'price' => 3950,
            'record_date' => today()->toDateString(),
        ]);

        $this->actingAs($user)->get('/fuel?province=Phnom+Penh')
            ->assertOk()
            ->assertSee('Fuel prices in Phnom Penh')
            ->assertSee('Regular')
            ->assertSee('4,100')
            ->assertSee('+ 100')
            ->assertSee('Diesel')
            ->assertSee('3,950')
            ->assertSee('No change');

        foreach (['daily', 'weekly', 'monthly', 'yearly'] as $period) {
            $this->actingAs($user)->get("/fuel?province=Phnom+Penh&period={$period}")
                ->assertOk()
                ->assertSee('Fuel price trend');
        }

        $filtered = $this->actingAs($user)->get('/fuel?province=Phnom+Penh&fuel_type=diesel&date='.today()->toDateString());
        $filtered->assertOk();
        $this->assertSame(1, $filtered->viewData('history')->total());
        $this->assertSame('diesel', $filtered->viewData('history')->items()[0]->fuel_type->value);

        $this->actingAs($user)->get('/fuel?province=Kep')
            ->assertOk()
            ->assertSee('No prices match. Clear the date or search.');
    }

    public function test_fuel_page_validates_query_filters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/fuel?province=Not+A+Province')->assertSessionHasErrors('province');
        $this->actingAs($user)->get('/fuel?fuel_type=water')->assertSessionHasErrors('fuel_type');
        $this->actingAs($user)->get('/fuel?period=hourly')->assertSessionHasErrors('period');
    }

    public function test_fuel_price_factory_and_seeder_match_the_new_schema(): void
    {
        $this->seed();

        $this->assertDatabaseCount('provinces', 25);
        $this->assertDatabaseCount('fuel_prices', 3000);
        $this->assertTrue(Schema::hasColumn('fuel_prices', 'province'));
        $this->assertTrue(Schema::hasColumn('fuel_prices', 'record_date'));
        $this->assertFalse(Schema::hasColumn('fuel_prices', 'province_id'));
        $this->assertFalse(Schema::hasColumn('fuel_prices', 'price_date'));
        $this->assertSame(0, DB::table('fuel_prices')->whereNull('province')->count());
        $this->assertDatabaseHas('provinces', ['name' => 'Phnom Penh', 'name_km' => 'ភ្នំពេញ']);
        $this->assertDatabaseHas('fuel_prices', ['province' => 'Phnom Penh', 'fuel_type' => 'regular']);

        $price = FuelPrice::factory()->create([
            'province' => 'Kep',
            'fuel_type' => 'premium',
            'price' => 4300,
            'record_date' => today()->subDays(45)->toDateString(),
        ]);

        $this->assertDatabaseHas('fuel_prices', ['id' => $price->id, 'province' => 'Kep', 'price' => 4300]);
    }
}
