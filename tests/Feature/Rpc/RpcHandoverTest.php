<?php

use App\Actions\Tickets\TicketQrPayload;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\Handover;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * @return array{staff: User, event: Event, registration: Registration, qr: string}
 */
function makeRpcContext(bool $assignStaff = true): array
{
    $staff = User::factory()->create();
    $staff->forceFill(['role' => UserRole::Staff])->save();

    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create();
    $registration = Registration::factory()
        ->for($event)
        ->for($category)
        ->paid()
        ->create([
            'bib' => 'RPC-0001',
            'participant_name' => 'Pelari RPC',
        ]);

    if ($assignStaff) {
        $event->staffAssignments()->create([
            'user_id' => $staff->id,
            'desk' => 'Meja 1',
        ]);
    }

    $qr = app(TicketQrPayload::class)->handle($registration);

    return compact('staff', 'event', 'registration', 'qr');
}

function rpcHandoverPayload(array $context, array $overrides = []): array
{
    return array_merge([
        'event_id' => $context['event']->id,
        'registration_id' => $context['registration']->id,
        'qr_payload' => $context['qr'],
        'desk' => 'Meja 1',
        'receiver_type' => 'self',
        'receiver_name' => $context['registration']->participant_name,
        'handed_at' => now()->toIso8601String(),
        'client_uuid' => 'offline-'.fake()->unique()->uuid(),
    ], $overrides);
}

it('lets an assigned staff member scan a valid ticket', function () {
    $context = makeRpcContext();

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.scan'), [
            'event_id' => $context['event']->id,
            'qr_payload' => $context['qr'],
            'desk' => 'Meja 1',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ready')
        ->assertJsonPath('registration.bib', 'RPC-0001');
});

it('rejects scans from staff who are not assigned to the event', function () {
    $context = makeRpcContext(assignStaff: false);

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.scan'), [
            'event_id' => $context['event']->id,
            'qr_payload' => $context['qr'],
            'desk' => 'Meja 1',
        ])
        ->assertForbidden();
});

it('rejects an invalid qr payload', function () {
    $context = makeRpcContext();

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.scan'), [
            'event_id' => $context['event']->id,
            'qr_payload' => 'PLR1:1:1:invalid',
            'desk' => 'Meja 1',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('status', 'invalid');
});

it('records a unique handover and prevents a second handover', function () {
    $context = makeRpcContext();
    $payload = rpcHandoverPayload($context);

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.handover'), $payload)
        ->assertOk()
        ->assertJsonPath('status', 'handed_over');

    $this->assertDatabaseHas('handovers', [
        'registration_id' => $context['registration']->id,
        'staff_id' => $context['staff']->id,
        'receiver_type' => 'self',
    ]);

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.handover'), $payload)
        ->assertStatus(409)
        ->assertJsonPath('status', 'already_handed_over');

    expect(Handover::query()->where('registration_id', $context['registration']->id)->count())->toBe(1);
});

it('supports offline handover sync idempotently', function () {
    $context = makeRpcContext();
    $item = rpcHandoverPayload($context, [
        'client_uuid' => 'offline-fixed-uuid',
        'handed_at' => now()->subMinutes(5)->toIso8601String(),
    ]);

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.sync'), ['items' => [$item]])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'handed_over');

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.sync'), ['items' => [$item]])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'already_handed_over');

    expect(Handover::query()->count())->toBe(1)
        ->and(Handover::query()->first()->synced_offline)->toBeTrue();
});

it('rejects handover for an unpaid registration', function () {
    $context = makeRpcContext();
    $context['registration']->update(['status' => RegistrationStatus::Pending]);

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.handover'), rpcHandoverPayload($context))
        ->assertUnprocessable()
        ->assertJsonPath('status', 'invalid');
});

it('allows admins to use rpc without an assignment', function () {
    $context = makeRpcContext(assignStaff: false);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($admin)
        ->postJson(route('rpc.scan'), [
            'event_id' => $context['event']->id,
            'qr_payload' => $context['qr'],
            'desk' => 'Meja Admin',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'ready');
});

it('writes an audit log when handover is recorded', function () {
    $context = makeRpcContext();

    $this->actingAs($context['staff'])
        ->postJson(route('rpc.handover'), rpcHandoverPayload($context))
        ->assertOk();

    expect(DB::table('audit_logs')->where('action', 'handover.created')->count())->toBe(1);
});
