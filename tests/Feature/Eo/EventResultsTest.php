<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

function resultsAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    return $admin;
}

it('imports paid participant results and assigns finish ranks', function () {
    $admin = resultsAdmin();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();
    $first = Registration::factory()->for($event)->for($category)->paid()->create(['bib' => 'RUN001']);
    $second = Registration::factory()->for($event)->for($category)->paid()->create(['bib' => 'RUN002']);
    $file = UploadedFile::fake()->createWithContent(
        'results.csv',
        "bib,finish_time\nRUN002,01:04:18\nRUN001,00:52:31\n",
    );

    $this->actingAs($admin)
        ->post(route('eo.results.import', $event), ['results_file' => $file])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($first->refresh()->finish_time_seconds)->toBe(3151);
    expect($first->finish_rank)->toBe(1);
    expect($second->refresh()->finish_time_seconds)->toBe(3858);
    expect($second->finish_rank)->toBe(2);

    $replacementFile = UploadedFile::fake()->createWithContent(
        'results.csv',
        "bib,finish_time\nRUN002,01:03:00\n",
    );

    $this->actingAs($admin)
        ->post(route('eo.results.import', $event), ['results_file' => $replacementFile])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($first->refresh()->finish_time_seconds)->toBeNull();
    expect($second->refresh()->finish_time_seconds)->toBe(3780);
    expect($second->finish_rank)->toBe(1);
});

it('shows imported results on the participant ticket', function () {
    $admin = resultsAdmin();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();
    $runner = User::factory()->create();
    $registration = Registration::factory()->for($event)->for($category)->paid()->create([
        'user_id' => $runner->id,
        'bib' => 'RUN003',
        'finish_time_seconds' => 4020,
        'finish_rank' => 4,
    ]);

    $this->actingAs($runner)
        ->get(route('tickets.show', $registration))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tickets/show')
            ->where('registration.finishTimeSeconds', 4020)
            ->where('registration.finishRank', 4));
});

it('rejects unknown participant bibs without partially importing results', function () {
    $admin = resultsAdmin();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();
    $registration = Registration::factory()->for($event)->for($category)->paid()->create([
        'bib' => 'RUN004',
    ]);
    $file = UploadedFile::fake()->createWithContent(
        'results.csv',
        "bib,finish_time\nRUN004,00:55:00\nOTHER,01:00:00\n",
    );

    $this->actingAs($admin)
        ->from(route('eo.events.show', $event))
        ->post(route('eo.results.import', $event), ['results_file' => $file])
        ->assertSessionHasErrors('results_file');

    expect($registration->refresh()->finish_time_seconds)->toBeNull();
    expect($registration->finish_rank)->toBeNull();
});

it('forbids an organizer from importing results for another organizer event', function () {
    $event = Event::factory()->create();
    $organizer = User::factory()->create();
    $file = UploadedFile::fake()->createWithContent('results.csv', "bib,finish_time\nRUN001,00:52:31\n");

    $this->actingAs($organizer)
        ->post(route('eo.results.import', $event), ['results_file' => $file])
        ->assertForbidden();
});

it('assigns finish ranks separately for each category', function () {
    $admin = resultsAdmin();
    $event = Event::factory()->create();
    $tenK = Category::factory()->for($event)->create(['name' => '10K']);
    $fiveK = Category::factory()->for($event)->create(['name' => '5K']);
    $fastTenK = Registration::factory()->for($event)->for($tenK)->paid()->create(['bib' => 'TEN001']);
    $slowTenK = Registration::factory()->for($event)->for($tenK)->paid()->create(['bib' => 'TEN002']);
    $firstFiveK = Registration::factory()->for($event)->for($fiveK)->paid()->create(['bib' => 'FIVE001']);
    $tiedFiveK = Registration::factory()->for($event)->for($fiveK)->paid()->create(['bib' => 'FIVE002']);
    $file = UploadedFile::fake()->createWithContent(
        'results.csv',
        "bib,finish_time\nTEN002,01:10:00\nFIVE001,01:20:00\nTEN001,01:00:00\nFIVE002,01:20:00\n",
    );

    $this->actingAs($admin)
        ->post(route('eo.results.import', $event), ['results_file' => $file])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($fastTenK->refresh()->finish_rank)->toBe(1)
        ->and($slowTenK->refresh()->finish_rank)->toBe(2)
        ->and($firstFiveK->refresh()->finish_rank)->toBe(1)
        ->and($tiedFiveK->refresh()->finish_rank)->toBe(1);
});

it('publishes results grouped by category on the public results page', function () {
    $event = Event::factory()->create(['name' => 'Bandung City Run']);
    $tenK = Category::factory()->for($event)->create(['name' => '10K']);
    $fiveK = Category::factory()->for($event)->create(['name' => '5K']);
    $winner = Registration::factory()->for($event)->for($tenK)->paid()->create([
        'participant_name' => 'Pelari Cepat',
        'bib' => 'RUN010',
        'finish_time_seconds' => 3120,
        'finish_rank' => 1,
    ]);
    Registration::factory()->for($event)->for($fiveK)->paid()->create([
        'participant_name' => 'Pelari Lima',
        'bib' => 'RUN005',
        'finish_time_seconds' => 1800,
        'finish_rank' => 1,
    ]);
    Registration::factory()->for($event)->for($tenK)->paid()->create([
        'participant_name' => 'Belum Finis',
        'bib' => 'RUN011',
        'finish_time_seconds' => null,
        'finish_rank' => null,
    ]);

    $this->get(route('events.results', $event->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/results')
            ->where('event.name', 'Bandung City Run')
            ->has('event.categories', 2)
            ->where('event.categories.0.name', '10K')
            ->where('event.categories.0.results.0.id', $winner->id)
            ->where('event.categories.0.results.0.rank', 1)
            ->where('event.categories.0.results.0.finishTimeSeconds', 3120)
            ->where('event.categories.1.name', '5K'));
});

it('does not expose results for events that are not publicly visible', function () {
    $event = Event::factory()->draft()->create();

    $this->get(route('events.results', $event->slug))->assertNotFound();
});
