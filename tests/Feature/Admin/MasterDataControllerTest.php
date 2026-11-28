<?php

use App\Enums\UserRole;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\JerseySize;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function adminMasterDataUser(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('lets admins create update and remove unused master data', function () {
    $admin = adminMasterDataUser();

    $city = City::factory()->create(['name' => 'Jakarta Lama']);
    $distance = Distance::factory()->create(['code' => '5K', 'km' => 5]);
    $jerseySize = JerseySize::factory()->create(['size' => 'M', 'sort_order' => 2]);

    $this->actingAs($admin)
        ->get(route('admin.master-data.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/master-data')
            ->has('cities', 1)
            ->has('distances', 1)
            ->has('jerseySizes', 1));

    $this->post(route('admin.master-data.cities.store'), ['name' => 'Bandung'])
        ->assertRedirect();
    $this->patch(route('admin.master-data.cities.update', $city), ['name' => 'Jakarta'])
        ->assertRedirect();

    $this->post(route('admin.master-data.distances.store'), ['code' => '10K', 'km' => 10])
        ->assertRedirect();
    $this->patch(route('admin.master-data.distances.update', $distance), ['code' => '5K Road', 'km' => 5.25])
        ->assertRedirect();

    $this->post(route('admin.master-data.jersey-sizes.store'), ['size' => 'xxxl', 'sort_order' => 8])
        ->assertRedirect();
    $this->patch(route('admin.master-data.jersey-sizes.update', $jerseySize), ['size' => 'M', 'sort_order' => 3])
        ->assertRedirect();

    $this->delete(route('admin.master-data.cities.destroy', $city))->assertRedirect();
    $this->delete(route('admin.master-data.distances.destroy', $distance))->assertRedirect();
    $this->delete(route('admin.master-data.jersey-sizes.destroy', $jerseySize))->assertRedirect();

    $this->assertDatabaseHas('cities', ['name' => 'Bandung']);
    $this->assertDatabaseMissing('cities', ['id' => $city->id]);
    $this->assertDatabaseHas('distances', ['code' => '10K']);
    $this->assertDatabaseMissing('distances', ['id' => $distance->id]);
    $this->assertDatabaseHas('jersey_sizes', ['size' => 'XXXL', 'sort_order' => 8]);
    $this->assertDatabaseMissing('jersey_sizes', ['id' => $jerseySize->id]);
});

it('forbids pelari from viewing admin master data', function () {
    $runner = User::factory()->create();

    $this->actingAs($runner)
        ->get(route('admin.master-data.index'))
        ->assertForbidden();
});

it('prevents deleting cities that are used by events', function () {
    $admin = adminMasterDataUser();
    $event = Event::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.master-data.cities.destroy', $event->city))
        ->assertSessionHasErrors('master_data');

    $this->assertModelExists($event->city);
});

it('prevents deleting jersey sizes that are still in use', function () {
    $admin = adminMasterDataUser();
    $jerseySize = JerseySize::factory()->create(['size' => 'L']);
    $runner = User::factory()->create();
    $runner->forceFill(['jersey_size' => 'L'])->save();

    $this->actingAs($admin)
        ->delete(route('admin.master-data.jersey-sizes.destroy', $jerseySize))
        ->assertSessionHasErrors('master_data');

    $this->assertModelExists($jerseySize);
});
