<?php

namespace App\Http\Controllers;

use App\Actions\Checkout\CreateOrder;
use App\Actions\Events\ResolveEventStatus;
use App\Enums\EventStatus;
use App\Enums\OrganizerStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Requests\CheckoutRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\JerseySize;
use App\Models\PriceTier;
use App\Models\Registration;
use App\Models\RpcSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function create(Request $request, Event $event, ResolveEventStatus $resolveEventStatus): Response
    {
        $this->ensureVisible($event);
        $this->ensureNotOrganizer($request);

        $event->load([
            'city:id,name',
            'organizer:id,name',
            'categories' => fn ($query) => $query
                ->select(['id', 'event_id', 'distance_id', 'name', 'quota', 'min_age', 'cutoff_minutes'])
                ->with('distance:id,code')
                ->with(['priceTiers' => fn ($query) => $query
                    ->select(['id', 'category_id', 'label', 'price', 'starts_on', 'ends_on'])
                    ->orderBy('starts_on')])
                ->withCount('activeRegistrations'),
            'rpcSlots' => fn ($query) => $query
                ->withCount('activeRegistrations')
                ->orderBy('start_at'),
            'jerseyStocks',
        ]);

        $today = Carbon::now()->startOfDay();
        $remainingQuota = (int) $event->categories->sum(
            fn (Category $category) => max(0, $category->quota - $category->active_registrations_count),
        );
        $status = $resolveEventStatus->handle($event, $remainingQuota);

        $requestedCategoryId = $request->integer('category');
        $requestedCategory = $event->categories->firstWhere('id', $requestedCategoryId);
        $initialCategoryId = $requestedCategory !== null
            && $requestedCategory->priceTiers->contains(
                fn (PriceTier $priceTier) => $priceTier->starts_on->lte($today)
                    && $priceTier->ends_on->gte($today),
            )
                ? $requestedCategoryId
                : null;

        $preparedJerseyStock = $event->jerseyStocks->pluck('prepared', 'size');
        $usedJerseyStock = Registration::query()
            ->where('event_id', $event->id)
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid])
            ->selectRaw('jersey_size, COUNT(*) as aggregate')
            ->groupBy('jersey_size')
            ->pluck('aggregate', 'jersey_size');

        return Inertia::render('events/checkout', [
            'initialCategoryId' => $initialCategoryId,
            'event' => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'city' => $event->city->name,
                'venue' => $event->venue,
                'organizer' => $event->organizer->name,
                'startAt' => $event->start_at->toIso8601String(),
                'registrationClose' => $event->registration_close->toDateString(),
                'status' => ['value' => $status->value, 'label' => $status->label()],
                'categories' => $event->categories->map(function (Category $category) use ($today): array {
                    $activePrice = $category->priceTiers
                        ->first(fn (PriceTier $priceTier) => $priceTier->starts_on->lte($today)
                            && $priceTier->ends_on->gte($today));

                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'distance' => $category->distance->code,
                        'quota' => $category->quota,
                        'remainingQuota' => max(0, $category->quota - $category->active_registrations_count),
                        'minAge' => $category->min_age,
                        'cutoffMinutes' => $category->cutoff_minutes,
                        'price' => $activePrice?->price,
                        'priceTierLabel' => $activePrice?->label,
                    ];
                })->values()->all(),
                'rpcSlots' => $event->rpcSlots->map(fn (RpcSlot $rpcSlot) => [
                    'id' => $rpcSlot->id,
                    'startAt' => $rpcSlot->start_at->toIso8601String(),
                    'endAt' => $rpcSlot->end_at->toIso8601String(),
                    'location' => $rpcSlot->location,
                    'capacity' => $rpcSlot->capacity,
                    'remainingCapacity' => max(0, $rpcSlot->capacity - $rpcSlot->active_registrations_count),
                ])->values()->all(),
            ],
            'runner' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'phone' => $request->user()->phone,
                'birthDate' => $request->user()->birth_date?->toDateString(),
                'jerseySize' => $request->user()->jersey_size,
                'emergencyName' => $request->user()->emergency_name,
                'emergencyPhone' => $request->user()->emergency_phone,
            ],
            'jerseySizes' => JerseySize::query()
                ->orderBy('sort_order')
                ->orderBy('size')
                ->pluck('size')
                ->map(fn (string $size): array => [
                    'size' => $size,
                    'remaining' => max(0, (int) ($preparedJerseyStock[$size] ?? 0) - (int) ($usedJerseyStock[$size] ?? 0)),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(CheckoutRequest $request, Event $event, CreateOrder $createOrder): RedirectResponse
    {
        $this->ensureVisible($event);
        $this->ensureNotOrganizer($request);

        $order = $createOrder->handle($request->user(), $event, $request->checkoutData());

        return to_route('orders.payment', $order);
    }

    private function ensureVisible(Event $event): void
    {
        $event->loadMissing('organizer');

        abort_unless(
            $event->status === EventStatus::Published
                && $event->organizer->status === OrganizerStatus::Verified,
            404,
        );
    }

    private function ensureNotOrganizer(Request $request): void
    {
        abort_if(
            $request->user()?->role === UserRole::Organizer,
            403,
            'Akun penyelenggara tidak dapat mendaftar ke event.',
        );
    }
}
