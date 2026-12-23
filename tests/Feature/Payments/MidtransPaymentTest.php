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
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'payments.midtrans.server_key' => 'test-midtrans-server-key',
        'payments.midtrans.client_key' => 'test-midtrans-client-key',
        'payments.midtrans.is_production' => false,
    ]);
});

/**
 * @param  array<string, mixed>  $orderAttributes
 * @return array{order: Order, registration: Registration, user: User, event: Event}
 */
function makeMidtransPaymentOrder(array $orderAttributes = []): array
{
    $user = User::factory()->create();
    $event = Event::factory()->create();
    $category = Category::factory()->for($event)->create([
        'bib_prefix' => 'MID',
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

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function midtransWebhookPayload(Order $order, array $overrides = []): array
{
    $payload = array_merge([
        'order_id' => $order->code,
        'status_code' => '200',
        'gross_amount' => number_format($order->total, 2, '.', ''),
        'transaction_status' => 'settlement',
        'payment_type' => 'bank_transfer',
        'transaction_id' => 'midtrans-'.fake()->uuid(),
        'transaction_time' => now()->format('Y-m-d H:i:s'),
        'settlement_time' => now()->format('Y-m-d H:i:s'),
    ], $overrides);

    if (! array_key_exists('signature_key', $overrides)) {
        $payload['signature_key'] = midtransSignature($payload);
    }

    return $payload;
}

/**
 * @param  array<string, mixed>  $payload
 */
function midtransSignature(array $payload): string
{
    return hash(
        'sha512',
        (string) ($payload['order_id'] ?? '').
        (string) ($payload['status_code'] ?? '').
        (string) ($payload['gross_amount'] ?? '').
        'test-midtrans-server-key',
    );
}

/**
 * @param  array<string, mixed>  $payload
 */
function postMidtransWebhook(array $payload): TestResponse
{
    return test()->postJson(route('payments.midtrans.webhook'), $payload);
}

it('creates a midtrans sandbox transaction for qris and virtual accounts only', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'test-snap-token',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test-snap-token',
        ], 201),
    ]);
    ['order' => $order, 'user' => $user] = makeMidtransPaymentOrder();

    $this->actingAs($user)
        ->post(route('orders.payment.midtrans', $order))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/test-snap-token');

    $payment = Payment::query()->where('gateway_ref', $order->code)->first();

    expect($payment)->not->toBeNull()
        ->and($payment?->order_id)->toBe($order->id)
        ->and($payment?->status)->toBe(PaymentStatus::Pending)
        ->and($payment?->method)->toBe('midtrans')
        ->and($payment?->payload['redirect_url'])->toBe('https://app.sandbox.midtrans.com/snap/v4/redirection/test-snap-token');

    Http::assertSent(function (Request $request) use ($order): bool {
        $data = $request->data();
        $enabledPayments = $data['enabled_payments'] ?? [];

        return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-midtrans-server-key:'))
            && ($data['transaction_details']['order_id'] ?? null) === $order->code
            && (int) ($data['transaction_details']['gross_amount'] ?? 0) === $order->total
            && ($data['callbacks']['finish'] ?? null) === route('orders.payment', $order)
            && in_array('other_qris', $enabledPayments, true)
            && in_array('bca_va', $enabledPayments, true)
            && ! in_array('credit_card', $enabledPayments, true)
            && ! in_array('gopay', $enabledPayments, true);
    });
});

it('reuses the pending snap redirect url for the same order', function () {
    Http::preventStrayRequests();
    Http::fake();
    ['order' => $order, 'user' => $user] = makeMidtransPaymentOrder();

    Payment::query()->create([
        'order_id' => $order->id,
        'gateway_ref' => $order->code,
        'method' => 'midtrans',
        'amount' => $order->total,
        'status' => PaymentStatus::Pending,
        'payload' => [
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/existing-token',
        ],
        'paid_at' => null,
    ]);

    $this->actingAs($user)
        ->post(route('orders.payment.midtrans', $order))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/existing-token');

    Http::assertNothingSent();
});

it('returns a validation error when midtrans rejects the transaction', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'error_messages' => ['Access denied.'],
        ], 401),
    ]);
    ['order' => $order, 'user' => $user] = makeMidtransPaymentOrder();

    $this->actingAs($user)
        ->from(route('orders.payment', $order))
        ->post(route('orders.payment.midtrans', $order))
        ->assertRedirect(route('orders.payment', $order))
        ->assertSessionHasErrors('payment');

    expect(Payment::query()->count())->toBe(0)
        ->and($order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('marks an order paid from valid midtrans pending and settlement notifications', function () {
    Mail::fake();
    ['order' => $order, 'registration' => $registration] = makeMidtransPaymentOrder();

    postMidtransWebhook(midtransWebhookPayload($order, [
        'transaction_status' => 'pending',
        'payment_type' => 'qris',
    ]))->assertOk()->assertJsonPath('status', 'ok');

    $payment = Payment::query()->where('gateway_ref', $order->code)->first();

    expect($payment?->status)->toBe(PaymentStatus::Pending)
        ->and($order->refresh()->status)->toBe(OrderStatus::Pending);

    $settlementPayload = midtransWebhookPayload($order, [
        'transaction_status' => 'settlement',
        'payment_type' => 'bank_transfer',
    ]);

    postMidtransWebhook($settlementPayload)->assertOk()->assertJsonPath('status', 'ok');

    expect($payment?->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment?->method)->toBe('bank_transfer')
        ->and($payment?->payload['transaction_id'])->toBe($settlementPayload['transaction_id'])
        ->and($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($registration->refresh()->status)->toBe(RegistrationStatus::Paid)
        ->and($registration->refresh()->bib)->toStartWith('MID-')
        ->and(Payment::query()->where('gateway_ref', $order->code)->count())->toBe(1);

    Mail::assertQueued(RegistrationPaid::class, 1);
});

it('rejects midtrans notifications with an invalid signature', function () {
    ['order' => $order] = makeMidtransPaymentOrder();

    postMidtransWebhook(midtransWebhookPayload($order, [
        'signature_key' => 'invalid',
    ]))->assertUnauthorized();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and(Payment::query()->count())->toBe(0);
});

it('rejects a midtrans notification with a mismatched amount', function () {
    ['order' => $order] = makeMidtransPaymentOrder();

    postMidtransWebhook(midtransWebhookPayload($order, [
        'gross_amount' => '1.00',
    ]))->assertUnprocessable();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('forbids another user from starting a midtrans payment', function () {
    Http::preventStrayRequests();
    Http::fake();
    ['order' => $order] = makeMidtransPaymentOrder();
    $other = User::factory()->create();

    $this->actingAs($other)
        ->post(route('orders.payment.midtrans', $order))
        ->assertForbidden();

    Http::assertNothingSent();
});

it('rejects midtrans notifications when the server key is not configured', function () {
    config([
        'payments.midtrans.server_key' => '',
        'payments.midtrans.signature_secret_key' => '',
    ]);
    ['order' => $order] = makeMidtransPaymentOrder();

    postMidtransWebhook(midtransWebhookPayload($order))->assertStatus(503);
});

it('verifies midtrans notifications using the signature secret key when configured', function () {
    Mail::fake();
    config([
        'payments.midtrans.signature_secret_key' => 'test-signature-secret-key',
    ]);
    ['order' => $order] = makeMidtransPaymentOrder();
    $payload = midtransWebhookPayload($order);

    postMidtransWebhook($payload)->assertUnauthorized();

    $payload['signature_key'] = hash(
        'sha512',
        $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-signature-secret-key',
    );

    postMidtransWebhook($payload)->assertOk()->assertJsonPath('status', 'ok');

    expect($order->refresh()->status)->toBe(OrderStatus::Paid);
});

it('exposes the midtrans sandbox option on the payment page', function () {
    ['order' => $order, 'user' => $user] = makeMidtransPaymentOrder();

    $this->actingAs($user)
        ->get(route('orders.payment', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('midtrans.enabled', true)
            ->where('midtrans.sandbox', true)
        );
});
