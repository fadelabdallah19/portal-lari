<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Mail\RegistrationPaid;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PriceTier;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['payments.webhook_secret' => 'test-webhook-secret']);
});

/**
 * @return array{order: Order, registration: Registration, user: User, event: Event}
 */
function makePaymentOrder(array $orderAttributes = []): array
{
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create([
        'bib_prefix' => 'RUN',
    ]);
    PriceTier::factory()->for($category)->create();
    $order = Order::factory()->create(array_merge([
        'user_id' => $user->id,
        'subtotal' => 200_000,
        'discount' => 0,
        'fee' => 0,
        'total' => 200_000,
        'status' => OrderStatus::Pending,
        'expires_at' => now()->addDay(),
    ], $orderAttributes));
    $registration = Registration::factory()->for($order)->for($event)->for($category)->create([
        'user_id' => $user->id,
        'status' => RegistrationStatus::Pending,
        'bib' => null,
    ]);

    return compact('order', 'registration', 'user', 'event');
}

function paymentWebhookPayload(Order $order, array $overrides = []): array
{
    return array_merge([
        'order_code' => $order->code,
        'gateway_ref' => 'GW-'.fake()->unique()->numerify('######'),
        'amount' => $order->total,
        'method' => 'virtual_account',
        'status' => 'paid',
        'paid_at' => now()->toIso8601String(),
    ], $overrides);
}

function postSignedPaymentWebhook(Order $order, array $payload): TestResponse
{
    $raw = json_encode($payload);
    $signature = hash_hmac('sha256', $raw, (string) config('payments.webhook_secret'));

    return test()->call(
        'POST',
        route('payments.webhook'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $signature,
        ],
        $raw,
    );
}

it('marks an order paid and issues bibs through a signed webhook', function () {
    Mail::fake();
    ['order' => $order, 'registration' => $registration] = makePaymentOrder();
    $payload = paymentWebhookPayload($order);

    postSignedPaymentWebhook($order, $payload)
        ->assertOk()
        ->assertJsonPath('status', 'ok');

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Paid)
        ->and($registration->refresh()->bib)->toStartWith('RUN-')
        ->and(Payment::query()->where('gateway_ref', $payload['gateway_ref'])->first()?->status)->toBe(PaymentStatus::Paid);

    Mail::assertQueued(RegistrationPaid::class, 1);
});

it('is idempotent for repeated gateway references', function () {
    Mail::fake();
    ['order' => $order, 'registration' => $registration] = makePaymentOrder();
    $payload = paymentWebhookPayload($order);

    postSignedPaymentWebhook($order, $payload)->assertOk();
    $firstBib = $registration->refresh()->bib;

    postSignedPaymentWebhook($order, $payload)->assertOk();

    expect(Payment::query()->where('gateway_ref', $payload['gateway_ref'])->count())->toBe(1)
        ->and($registration->refresh()->bib)->toBe($firstBib)
        ->and($order->refresh()->status)->toBe(OrderStatus::Paid);

    Mail::assertQueued(RegistrationPaid::class, 1);
    expect(DB::table('audit_logs')->where('action', 'payment.paid')->count())->toBe(1);
});

it('promotes an existing pending payment to paid when the gateway confirms it', function () {
    Mail::fake();
    ['order' => $order, 'registration' => $registration] = makePaymentOrder();
    $payload = paymentWebhookPayload($order);
    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'gateway_ref' => $payload['gateway_ref'],
        'method' => 'virtual_account',
        'amount' => $order->total,
        'status' => PaymentStatus::Pending,
        'payload' => [],
        'paid_at' => null,
    ]);

    postSignedPaymentWebhook($order, $payload)->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->paid_at)->not->toBeNull()
        ->and($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->bib)->toStartWith('RUN-')
        ->and(Payment::query()->where('gateway_ref', $payload['gateway_ref'])->count())->toBe(1);

    Mail::assertQueued(RegistrationPaid::class, 1);

    postSignedPaymentWebhook($order, $payload)->assertOk();

    Mail::assertQueued(RegistrationPaid::class, 1);
    expect(DB::table('audit_logs')->where('action', 'payment.paid')->count())->toBe(1);
});

it('rejects webhooks when no secret is configured', function () {
    config(['payments.webhook_secret' => '']);

    $this->postJson(route('payments.webhook'), [])
        ->assertStatus(503);
});

it('rejects webhooks with an invalid signature', function () {
    ['order' => $order] = makePaymentOrder();
    $payload = paymentWebhookPayload($order);
    $raw = json_encode($payload);

    $this->call(
        'POST',
        route('payments.webhook'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => 'invalid',
        ],
        $raw,
    )->assertUnauthorized();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('rejects webhooks whose amount does not match the order', function () {
    ['order' => $order] = makePaymentOrder();

    postSignedPaymentWebhook($order, paymentWebhookPayload($order, [
        'amount' => 1,
    ]))->assertUnprocessable();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('does not revive an expired order through a paid webhook', function () {
    ['order' => $order] = makePaymentOrder([
        'status' => OrderStatus::Expired,
        'expires_at' => now()->subHour(),
    ]);

    postSignedPaymentWebhook($order, paymentWebhookPayload($order))
        ->assertUnprocessable();

    expect($order->refresh()->status)->toBe(OrderStatus::Expired);
});

it('does not accept payment for a pending order past its expiry', function () {
    ['order' => $order, 'registration' => $registration] = makePaymentOrder([
        'expires_at' => now()->subMinute(),
    ]);

    postSignedPaymentWebhook($order, paymentWebhookPayload($order))
        ->assertUnprocessable();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Pending)
        ->and(Payment::query()->count())->toBe(0);
});

it('allows the order owner to simulate a sandbox payment', function () {
    Mail::fake();
    ['order' => $order, 'registration' => $registration, 'user' => $user] = makePaymentOrder();

    $this->actingAs($user)
        ->post(route('orders.payment.simulate', $order))
        ->assertRedirect(route('tickets.index'));

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->bib)->not->toBeNull();

    Mail::assertQueued(RegistrationPaid::class, 1);
});

it('forbids another user from viewing or simulating the order', function () {
    ['order' => $order] = makePaymentOrder();
    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('orders.payment', $order))
        ->assertForbidden();

    $this->actingAs($other)
        ->post(route('orders.payment.simulate', $order))
        ->assertForbidden();
});
