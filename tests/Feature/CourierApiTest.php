<?php

namespace Tests\Feature;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_is_paginated_and_sorted_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Zahra', 'level' => 1]);
        Courier::factory()->create(['name' => 'Agung', 'level' => 2]);
        Courier::factory()->create(['name' => 'Budi', 'level' => 3]);

        $response = $this->getJson('/api/couriers?per_page=2');

        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Agung')
            ->assertJsonPath('data.1.name', 'Budi')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('last_page', 2);
    }

    public function test_index_search_matches_every_name_term(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung', 'level' => 1]);
        Courier::factory()->create(['name' => 'Budiono Hadi', 'level' => 2]);
        Courier::factory()->create(['name' => 'Agung Santoso', 'level' => 3]);

        $this->getJson('/api/couriers?search=budi+agung')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');
    }

    public function test_index_filters_multiple_levels(): void
    {
        Courier::factory()->create(['name' => 'Level 1', 'level' => 1]);
        Courier::factory()->create(['name' => 'Level 2', 'level' => 2]);
        Courier::factory()->create(['name' => 'Level 3', 'level' => 3]);
        Courier::factory()->create(['name' => 'Level 4', 'level' => 4]);

        $this->getJson('/api/couriers?level=2,3')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Level 2')
            ->assertJsonPath('data.1.name', 'Level 3');
    }

    public function test_index_can_sort_by_registration_date(): void
    {
        $now = now();
        $older = Courier::factory()->create([
            'name' => 'Zahra',
            'level' => 1,
            'created_at' => $now->copy()->subDays(2),
        ]);
        $newer = Courier::factory()->create([
            'name' => 'Agung',
            'level' => 2,
            'created_at' => $now->copy()->subDay(),
        ]);
        $latest = Courier::factory()->create([
            'name' => 'Budi',
            'level' => 3,
            'created_at' => $now,
        ]);

        $this->getJson('/api/couriers?sort=registered_at&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $latest->id)
            ->assertJsonPath('data.1.id', $newer->id)
            ->assertJsonPath('data.2.id', $older->id);
    }

    public function test_index_rejects_invalid_level_filters(): void
    {
        $this->getJson('/api/couriers?level=2,6')->assertUnprocessable();
    }

    public function test_show_returns_the_full_courier_record(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Budi Agung',
            'phone' => '08123456789',
            'email' => 'budi@example.com',
            'vehicle_type' => 'Motorcycle',
            'license_plate' => 'B 1234 XYZ',
            'level' => 3,
            'is_active' => false,
        ]);

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonPath('id', $courier->id)
            ->assertJsonPath('name', 'Budi Agung')
            ->assertJsonPath('phone', '08123456789')
            ->assertJsonPath('email', 'budi@example.com')
            ->assertJsonPath('vehicle_type', 'Motorcycle')
            ->assertJsonPath('license_plate', 'B 1234 XYZ')
            ->assertJsonPath('level', 3)
            ->assertJsonPath('is_active', false);
    }

    public function test_store_validates_and_persists_a_courier(): void
    {
        $payload = [
            'name' => 'Budi Agung',
            'phone' => '08123456789',
            'email' => 'budi@example.com',
            'vehicle_type' => 'Motorcycle',
            'license_plate' => 'B 1234 XYZ',
            'level' => 3,
            'is_active' => true,
        ];

        $this->postJson('/api/couriers', $payload)
            ->assertCreated()
            ->assertJsonPath('name', 'Budi Agung')
            ->assertJsonPath('level', 3);

        $this->assertDatabaseHas('couriers', $payload);
    }

    public function test_store_rejects_invalid_or_duplicate_data(): void
    {
        Courier::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/couriers', [
            'name' => '',
            'email' => 'taken@example.com',
            'level' => 6,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'level']);
    }

    public function test_update_validates_and_persists_courier_changes(): void
    {
        $courier = Courier::factory()->create(['name' => 'Budi', 'level' => 2]);

        $this->patchJson("/api/couriers/{$courier->id}", [
            'name' => 'Budi Agung',
            'level' => 5,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('name', 'Budi Agung')
            ->assertJsonPath('level', 5)
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'Budi Agung',
            'level' => 5,
            'is_active' => false,
        ]);
    }

    public function test_update_rejects_invalid_data_and_duplicate_contact_details(): void
    {
        $courier = Courier::factory()->create(['email' => 'first@example.com', 'level' => 2]);
        Courier::factory()->create(['email' => 'taken@example.com', 'level' => 3]);

        $this->patchJson("/api/couriers/{$courier->id}", [
            'email' => 'taken@example.com',
            'level' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'level']);
    }

    public function test_destroy_deletes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $this->deleteJson("/api/couriers/{$courier->id}")->assertNoContent();

        $this->assertDatabaseMissing('couriers', ['id' => $courier->id]);
    }
}
