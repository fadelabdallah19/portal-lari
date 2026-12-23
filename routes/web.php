<?php

use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrganizerController as AdminOrganizerController;
use App\Http\Controllers\Admin\OrganizerDocumentController;
use App\Http\Controllers\Admin\StaffRequestController as AdminStaffRequestController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Eo\DashboardController as EoDashboardController;
use App\Http\Controllers\Eo\EventController as EoEventController;
use App\Http\Controllers\Eo\EventDocumentController;
use App\Http\Controllers\Eo\OrderController as EoOrderController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrganizerApplicationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Rpc\DashboardController as RpcDashboardController;
use App\Http\Controllers\RpcController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\TicketController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');
Route::get('/cron', CronController::class)->name('cron');

Route::get('/', [EventController::class, 'index'])->name('home');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{event:slug}/results', [EventController::class, 'results'])->name('events.results');
Route::get('/events/{event:slug}/route-file', [EventController::class, 'routeFile'])->name('events.route-file');

Route::post('payments/webhook', [PaymentController::class, 'webhook'])->name('payments.webhook');
Route::post('payments/midtrans/webhook', [PaymentController::class, 'midtransWebhook'])->name('payments.midtrans.webhook');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('events/{event:slug}/checkout', [CheckoutController::class, 'create'])->name('events.checkout.create');
    Route::post('events/{event:slug}/checkout', [CheckoutController::class, 'store'])->name('events.checkout.store');

    Route::get('orders/{order}/payment', [PaymentController::class, 'show'])->name('orders.payment');
    Route::post('orders/{order}/payment/midtrans', [PaymentController::class, 'payWithMidtrans'])->name('orders.payment.midtrans');
    Route::post('orders/{order}/payment/simulate', [PaymentController::class, 'simulate'])->name('orders.payment.simulate');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('me/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('me/tickets/{registration}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('me/tickets/{registration}/pdf', [TicketController::class, 'pdf'])->name('tickets.pdf');
    Route::get('me/tickets/{registration}/calendar', [TicketController::class, 'calendar'])->name('tickets.calendar');
    Route::post('me/tickets/{registration}/proxy', [TicketController::class, 'proxy'])->name('tickets.proxy');
    Route::get('me/tickets/{registration}/proxy-letter', [TicketController::class, 'proxyLetter'])->name('tickets.proxy-letter');

    Route::get('organizer/apply', [OrganizerApplicationController::class, 'create'])->name('organizer.apply');
    Route::post('organizer/apply', [OrganizerApplicationController::class, 'store'])->name('organizer.apply.store');
});

Route::middleware(['auth', 'verified', 'role:staff,admin'])->group(function () {
    Route::get('rpc/dashboard', RpcDashboardController::class)->name('rpc.dashboard');
    Route::get('rpc', [RpcController::class, 'index'])->name('rpc.index');
    Route::post('rpc/scan', [RpcController::class, 'scan'])->middleware('throttle:60,1')->name('rpc.scan');
    Route::post('rpc/handover', [RpcController::class, 'handover'])->middleware('throttle:60,1')->name('rpc.handover');
    Route::post('rpc/sync', [RpcController::class, 'sync'])->middleware('throttle:10,1')->name('rpc.sync');
});

Route::middleware(['auth', 'verified', 'role:organizer,admin'])
    ->prefix('eo')
    ->name('eo.')
    ->group(function () {
        Route::get('/', EoDashboardController::class)->name('dashboard');
        Route::get('orders', [EoOrderController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/refund', [EoOrderController::class, 'refund'])->name('orders.refund');
        Route::get('events', [EoEventController::class, 'index'])->name('events.index');
        Route::post('events', [EoEventController::class, 'store'])->name('events.store');
        Route::get('events/{event}', [EoEventController::class, 'show'])->name('events.show');
        Route::get('events/{event}/documents/{document}', [EventDocumentController::class, 'show'])->name('events.documents.show');
        Route::patch('events/{event}', [EoEventController::class, 'update'])->name('events.update');
        Route::post('events/{event}/submit', [EoEventController::class, 'submit'])->name('events.submit');
        Route::post('events/{event}/categories', [EoEventController::class, 'storeCategory'])->name('categories.store');
        Route::patch('events/{event}/categories/{category}', [EoEventController::class, 'updateCategory'])->name('categories.update');
        Route::delete('events/{event}/categories/{category}', [EoEventController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('events/{event}/categories/{category}/price-tiers', [EoEventController::class, 'storePriceTier'])->name('price-tiers.store');
        Route::patch('events/{event}/categories/{category}/price-tiers/{priceTier}', [EoEventController::class, 'updatePriceTier'])->name('price-tiers.update');
        Route::delete('events/{event}/categories/{category}/price-tiers/{priceTier}', [EoEventController::class, 'destroyPriceTier'])->name('price-tiers.destroy');
        Route::post('events/{event}/categories/{category}/racepack-items', [EoEventController::class, 'storeRacepackItem'])->name('racepack-items.store');
        Route::delete('events/{event}/categories/{category}/racepack-items/{racepackItem}', [EoEventController::class, 'destroyRacepackItem'])->name('racepack-items.destroy');
        Route::post('events/{event}/promo-codes', [EoEventController::class, 'storePromoCode'])->name('promo-codes.store');
        Route::delete('events/{event}/promo-codes/{promoCode}', [EoEventController::class, 'destroyPromoCode'])->name('promo-codes.destroy');
        Route::post('events/{event}/rpc-slots', [EoEventController::class, 'storeRpcSlot'])->name('rpc-slots.store');
        Route::delete('events/{event}/rpc-slots/{rpcSlot}', [EoEventController::class, 'destroyRpcSlot'])->name('rpc-slots.destroy');
        Route::post('events/{event}/staff', [EoEventController::class, 'storeStaff'])->name('staff.store');
        Route::post('events/{event}/staff-requests', [EoEventController::class, 'requestStaff'])->name('staff-requests.store');
        Route::delete('events/{event}/staff/{staffAssignment}', [EoEventController::class, 'destroyStaff'])->name('staff.destroy');
        Route::patch('events/{event}/jersey-stocks', [EoEventController::class, 'updateJerseyStock'])->name('jersey-stocks.update');
        Route::get('events/{event}/participants.csv', [EoEventController::class, 'exportParticipants'])->name('participants.export');
        Route::get('events/{event}/racepack', [EoEventController::class, 'racepack'])->name('racepack');
        Route::patch('events/{event}/registrations/{registration}/racepack-status', [EoEventController::class, 'updateRacepackStatus'])->name('racepack-status.update');
        Route::post('events/{event}/reminders', [EoEventController::class, 'sendReminders'])->name('reminders');
        Route::post('events/{event}/announcements', [EoEventController::class, 'sendAnnouncement'])->name('announcements.store');
        Route::get('events/{event}/handovers/{handover}/proof', [EoEventController::class, 'handoverProof'])->name('handovers.proof');
        Route::post('events/{event}/results', [EoEventController::class, 'importResults'])->name('results.import');
    });

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/refund', [AdminOrderController::class, 'refund'])->name('orders.refund');
        Route::get('organizers', [AdminOrganizerController::class, 'index'])->name('organizers.index');
        Route::patch('organizers/{organizer}', [AdminOrganizerController::class, 'update'])->name('organizers.update');
        Route::get('organizers/{organizer}/documents/{document}', [OrganizerDocumentController::class, 'show'])->whereNumber('document')->name('organizers.documents.show');
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::get('staff-requests', [AdminStaffRequestController::class, 'index'])->name('staff-requests.index');
        Route::patch('staff-requests/{staffRequest}/approve', [AdminStaffRequestController::class, 'approve'])->name('staff-requests.approve');
        Route::patch('staff-requests/{staffRequest}/reject', [AdminStaffRequestController::class, 'reject'])->name('staff-requests.reject');
        Route::get('audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('events', [AdminEventController::class, 'index'])->name('events.index');
        Route::get('events/{event}/documents/{document}', [EventDocumentController::class, 'show'])->name('events.documents.show');
        Route::patch('events/{event}', [AdminEventController::class, 'update'])->name('events.update');
        Route::patch('events/{event}/cancel', [AdminEventController::class, 'cancel'])->name('events.cancel');
        Route::get('master-data', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::post('master-data/cities', [MasterDataController::class, 'storeCity'])->name('master-data.cities.store');
        Route::patch('master-data/cities/{city}', [MasterDataController::class, 'updateCity'])->name('master-data.cities.update');
        Route::delete('master-data/cities/{city}', [MasterDataController::class, 'destroyCity'])->name('master-data.cities.destroy');
        Route::post('master-data/distances', [MasterDataController::class, 'storeDistance'])->name('master-data.distances.store');
        Route::patch('master-data/distances/{distance}', [MasterDataController::class, 'updateDistance'])->name('master-data.distances.update');
        Route::delete('master-data/distances/{distance}', [MasterDataController::class, 'destroyDistance'])->name('master-data.distances.destroy');
        Route::post('master-data/jersey-sizes', [MasterDataController::class, 'storeJerseySize'])->name('master-data.jersey-sizes.store');
        Route::patch('master-data/jersey-sizes/{jerseySize}', [MasterDataController::class, 'updateJerseySize'])->name('master-data.jersey-sizes.update');
        Route::delete('master-data/jersey-sizes/{jerseySize}', [MasterDataController::class, 'destroyJerseySize'])->name('master-data.jersey-sizes.destroy');
    });

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
