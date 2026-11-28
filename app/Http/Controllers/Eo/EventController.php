<?php

namespace App\Http\Controllers\Eo;

use App\Actions\Audit\LogAudit;
use App\Actions\Events\ImportEventResults;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportEventResultsRequest;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\StorePriceTierRequest;
use App\Http\Requests\StorePromoCodeRequest;
use App\Http\Requests\StoreRpcSlotRequest;
use App\Http\Requests\StoreStaffAssignmentRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Requests\UpdateJerseyStockRequest;
use App\Mail\EventReminder;
use App\Models\Category;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\Handover;
use App\Models\JerseySize;
use App\Models\JerseyStock;
use App\Models\PriceTier;
use App\Models\PromoCode;
use App\Models\RacepackItem;
use App\Models\Registration;
use App\Models\RpcSlot;
use App\Models\StaffAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class EventController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        Gate::authorize('viewAny', Event::class);

        $user = $request->user();

        $events = Event::query()
            ->with('city:id,name')
            ->withCount([
                'registrations as paid_registrations_count' => fn ($query) => $query
                    ->where('status', RegistrationStatus::Paid),
                'registrations as pending_registrations_count' => fn ($query) => $query
                    ->where('status', RegistrationStatus::Pending),
                'registrations as handovers_count' => fn ($query) => $query
                    ->whereHas('handover'),
            ])
            ->when($user->role !== UserRole::Admin, fn ($query) => $query
                ->whereHas('organizer', fn ($organizerQuery) => $organizerQuery
                    ->where('user_id', $user->id)))
            ->orderByDesc('start_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Event $event): array => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'city' => $event->city->name,
                'startAt' => $event->start_at->toIso8601String(),
                'status' => $event->status->value,
                'paidRegistrations' => $event->paid_registrations_count,
                'pendingRegistrations' => $event->pending_registrations_count,
                'handovers' => $event->handovers_count,
            ]);

        return Inertia::render('eo/events/index', [
            'events' => $events,
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'canCreate' => Gate::allows('create', Event::class),
        ]);
    }

    public function store(StoreEventRequest $request, LogAudit $logAudit): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $organizer = $request->user()->organizer;
        abort_if($organizer === null, 403);

        $data = $request->validated();
        $baseSlug = Str::slug($data['name']) ?: 'event';
        $slug = $baseSlug;
        $suffix = 2;

        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        $event = new Event($data);
        $event->organizer_id = $organizer->id;
        $event->slug = $slug;
        $event->status = EventStatus::Draft;
        $event->qr_secret = Str::random(64);
        $event->save();

        $logAudit->handle($request->user(), 'event.created', $event, ['slug' => $slug]);

        return to_route('eo.events.show', $event);
    }

    public function show(Event $event): InertiaResponse
    {
        Gate::authorize('view', $event);

        $event->load([
            'city:id,name',
            'categories' => fn ($query) => $query
                ->with('distance:id,code')
                ->with(['priceTiers' => fn ($priceQuery) => $priceQuery->orderBy('starts_on')])
                ->with('racepackItems:id,category_id,name')
                ->withCount('activeRegistrations'),
            'rpcSlots' => fn ($query) => $query->withCount('activeRegistrations')->orderBy('start_at'),
            'promoCodes',
            'staffAssignments.user:id,name,email',
            'jerseyStocks',
        ]);

        $today = Carbon::now()->startOfDay();
        $paidRegistrations = $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->count();
        $pendingRegistrations = $event->registrations()
            ->where('status', RegistrationStatus::Pending)
            ->count();
        $revenue = (int) $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->sum('price');
        $handovers = Handover::query()
            ->whereHas('registration', fn ($query) => $query->where('event_id', $event->id))
            ->count();

        $jerseyStocks = $event->jerseyStocks->map(function (JerseyStock $stock) use ($event): array {
            $issued = $event->registrations()
                ->where('status', RegistrationStatus::Paid)
                ->where('jersey_size', $stock->size)
                ->count();

            return [
                'size' => $stock->size,
                'prepared' => $stock->prepared,
                'issued' => $issued,
                'remaining' => max(0, $stock->prepared - $issued),
            ];
        })->values();

        return Inertia::render('eo/events/show', [
            'event' => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'description' => $event->description,
                'cityId' => $event->city_id,
                'city' => $event->city->name,
                'venue' => $event->venue,
                'startAt' => $event->start_at->toIso8601String(),
                'registrationClose' => $event->registration_close->toDateString(),
                'status' => $event->status->value,
                'gpxPath' => $event->gpx_path,
                'publishedAt' => $event->published_at?->toIso8601String(),
                'categories' => $event->categories->map(function (Category $category) use ($today): array {
                    $activePrice = $category->priceTiers
                        ->first(fn (PriceTier $priceTier) => $priceTier->starts_on->lte($today)
                            && $priceTier->ends_on->gte($today));

                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'distance' => $category->distance->code,
                        'bibPrefix' => $category->bib_prefix,
                        'quota' => $category->quota,
                        'remainingQuota' => max(0, $category->quota - $category->active_registrations_count),
                        'minAge' => $category->min_age,
                        'cutoffMinutes' => $category->cutoff_minutes,
                        'activePrice' => $activePrice?->price,
                        'priceTiers' => $category->priceTiers->map(fn (PriceTier $priceTier) => [
                            'id' => $priceTier->id,
                            'label' => $priceTier->label,
                            'price' => $priceTier->price,
                            'startsOn' => $priceTier->starts_on->toDateString(),
                            'endsOn' => $priceTier->ends_on->toDateString(),
                        ])->values()->all(),
                        'racepackItems' => $category->racepackItems->map(fn ($item) => [
                            'id' => $item->id,
                            'name' => $item->name,
                        ])->values()->all(),
                    ];
                })->values()->all(),
                'rpcSlots' => $event->rpcSlots->map(fn (RpcSlot $slot) => [
                    'id' => $slot->id,
                    'startAt' => $slot->start_at->toIso8601String(),
                    'endAt' => $slot->end_at->toIso8601String(),
                    'location' => $slot->location,
                    'capacity' => $slot->capacity,
                    'remainingCapacity' => max(0, $slot->capacity - $slot->active_registrations_count),
                ])->values()->all(),
                'promoCodes' => $event->promoCodes->map(fn (PromoCode $promoCode) => [
                    'id' => $promoCode->id,
                    'code' => $promoCode->code,
                    'type' => $promoCode->type->value,
                    'value' => $promoCode->value,
                    'maxUse' => $promoCode->max_use,
                    'used' => $promoCode->used,
                ])->values()->all(),
                'staff' => $event->staffAssignments->map(fn (StaffAssignment $assignment) => [
                    'id' => $assignment->id,
                    'name' => $assignment->user->name,
                    'email' => $assignment->user->email,
                    'desk' => $assignment->desk,
                ])->values()->all(),
                'jerseyStocks' => $jerseyStocks->all(),
                'stats' => [
                    'paidRegistrations' => $paidRegistrations,
                    'pendingRegistrations' => $pendingRegistrations,
                    'revenue' => $revenue,
                    'handovers' => $handovers,
                ],
            ],
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'distances' => Distance::query()->orderBy('km')->get(['id', 'code', 'km']),
            'jerseySizes' => JerseySize::query()->orderBy('sort_order')->orderBy('size')->pluck('size'),
            'staffCandidates' => User::query()
                ->where('role', UserRole::Staff)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event, LogAudit $logAudit): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        $logAudit->handle($request->user(), 'event.updated', $event, ['changes' => $request->validated()]);

        return back();
    }

    public function submit(Event $event, LogAudit $logAudit): RedirectResponse
    {
        Gate::authorize('submit', $event);

        if ($event->categories()->doesntExist()) {
            return back()->withErrors(['event' => 'Tambahkan minimal satu kategori sebelum mengajukan event.']);
        }

        $event->update([
            'status' => EventStatus::Submitted,
            'published_at' => null,
        ]);

        $logAudit->handle($event->organizer->user, 'event.submitted', $event);

        return back();
    }

    public function storeCategory(StoreCategoryRequest $request, Event $event, LogAudit $logAudit): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();

        if ($event->categories()->where('name', $data['name'])->exists()) {
            return back()->withErrors(['name' => 'Nama kategori sudah digunakan pada event ini.']);
        }

        if ($event->categories()->where('bib_prefix', $data['bib_prefix'])->exists()) {
            return back()->withErrors(['bib_prefix' => 'Prefix BIB sudah digunakan pada event ini.']);
        }

        $category = $event->categories()->create($data);

        $logAudit->handle($request->user(), 'category.created', $category, ['event_id' => $event->id]);

        return back();
    }

    public function updateCategory(StoreCategoryRequest $request, Event $event, Category $category): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($category->event_id === $event->id, 404);

        $category->update($request->validated());

        return back();
    }

    public function destroyCategory(Event $event, Category $category): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($category->event_id === $event->id, 404);

        if ($category->registrations()->whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Pending])->exists()) {
            return back()->withErrors(['category' => 'Kategori yang sudah memiliki pendaftaran tidak dapat dihapus.']);
        }

        $category->delete();

        return back();
    }

    public function storePriceTier(StorePriceTierRequest $request, Event $event, Category $category): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($category->event_id === $event->id, 404);

        $category->priceTiers()->create($request->validated());

        return back();
    }

    public function destroyPriceTier(Event $event, Category $category, PriceTier $priceTier): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($category->event_id === $event->id, 404);
        abort_unless($priceTier->category_id === $category->id, 404);

        $priceTier->delete();

        return back();
    }

    public function storePromoCode(StorePromoCodeRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $data['code'] = Str::upper($data['code']);

        if ($event->promoCodes()->where('code', $data['code'])->exists()) {
            return back()->withErrors(['code' => 'Kode promo sudah ada pada event ini.']);
        }

        $event->promoCodes()->create($data);

        return back();
    }

    public function destroyPromoCode(Event $event, PromoCode $promoCode): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($promoCode->event_id === $event->id, 404);

        $promoCode->delete();

        return back();
    }

    public function storeRpcSlot(StoreRpcSlotRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->rpcSlots()->create($request->validated());

        return back();
    }

    public function destroyRpcSlot(Event $event, RpcSlot $rpcSlot): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($rpcSlot->event_id === $event->id, 404);

        if ($rpcSlot->registrations()->whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Pending])->exists()) {
            return back()->withErrors(['rpc_slot' => 'Slot yang sudah dipilih peserta tidak dapat dihapus.']);
        }

        $rpcSlot->delete();

        return back();
    }

    public function storeStaff(StoreStaffAssignmentRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();
        $staffUser = User::query()->whereKey($data['user_id'])->first();

        if ($staffUser === null) {
            return back()->withErrors(['user_id' => 'Pengguna tidak ditemukan.']);
        }

        if ($staffUser->role !== UserRole::Staff) {
            return back()->withErrors(['user_id' => 'Pengguna yang dipilih bukan petugas RPC.']);
        }

        if ($event->staffAssignments()->where('user_id', $staffUser->id)->exists()) {
            return back()->withErrors(['user_id' => 'Petugas sudah ditugaskan pada event ini.']);
        }

        $event->staffAssignments()->create($data);

        return back();
    }

    public function destroyStaff(Event $event, StaffAssignment $staffAssignment): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($staffAssignment->event_id === $event->id, 404);

        $staffAssignment->delete();

        return back();
    }

    public function updateJerseyStock(UpdateJerseyStockRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        foreach ($request->validated('stocks') as $stock) {
            JerseyStock::query()->updateOrCreate(
                ['event_id' => $event->id, 'size' => $stock['size']],
                ['prepared' => $stock['prepared']],
            );
        }

        return back();
    }

    public function storeRacepackItem(Request $request, Event $event, Category $category): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($category->event_id === $event->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $category->racepackItems()->create($data);

        return back();
    }

    public function destroyRacepackItem(Event $event, Category $category, RacepackItem $racepackItem): RedirectResponse
    {
        Gate::authorize('update', $event);
        abort_unless($category->event_id === $event->id, 404);
        abort_unless($racepackItem->category_id === $category->id, 404);

        $racepackItem->delete();

        return back();
    }

    public function exportParticipants(Event $event): Response
    {
        Gate::authorize('view', $event);

        $registrations = $event->registrations()
            ->with(['category:id,name', 'rpcSlot:id,location,start_at', 'handover'])
            ->orderBy('category_id')
            ->orderBy('bib')
            ->get();

        $stream = fopen('php://temp', 'r+');

        if (! is_resource($stream)) {
            throw new \RuntimeException('Unable to prepare the participant export.');
        }

        fputcsv($stream, [
            'BIB',
            'Nama',
            'Email',
            'Kategori',
            'Jersey',
            'RPC',
            'Status',
            'Waktu Ambil',
            'Penerima',
        ]);

        foreach ($registrations as $registration) {
            fputcsv($stream, [
                $registration->bib,
                $registration->participant_name,
                $registration->participant_email,
                $registration->category->name,
                $registration->jersey_size,
                $registration->rpcSlot?->location,
                $registration->status->value,
                $registration->handover?->handed_at->toDateTimeString(),
                $registration->handover?->receiver_name,
            ]);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="participants-'.$event->slug.'.csv"',
        ]);
    }

    public function racepack(Event $event): InertiaResponse
    {
        Gate::authorize('view', $event);

        $registrations = $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->with(['category:id,name', 'rpcSlot:id,location,start_at', 'handover'])
            ->orderBy('bib')
            ->get();

        return Inertia::render('eo/events/racepack', [
            'event' => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'startAt' => $event->start_at->toIso8601String(),
                'venue' => $event->venue,
            ],
            'registrations' => $registrations->map(fn (Registration $registration): array => [
                'id' => $registration->id,
                'bib' => $registration->bib,
                'name' => $registration->participant_name,
                'category' => $registration->category->name,
                'jerseySize' => $registration->jersey_size,
                'rpcLocation' => $registration->rpcSlot?->location,
                'rpcStartAt' => $registration->rpcSlot?->start_at?->toIso8601String(),
                'handedOverAt' => $registration->handover?->handed_at?->toIso8601String(),
                'receiverName' => $registration->handover?->receiver_name,
            ])->values()->all(),
            'stats' => [
                'total' => $registrations->count(),
                'handedOver' => $registrations->filter(fn (Registration $registration) => $registration->handover !== null)->count(),
            ],
        ]);
    }

    public function sendReminders(Event $event): RedirectResponse
    {
        Gate::authorize('view', $event);

        $registrations = $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->with(['event', 'category'])
            ->get();

        $registrations->each(fn (Registration $registration) => Mail::to($registration->participant_email)
            ->send(new EventReminder($registration)));

        return back();
    }

    public function importResults(
        ImportEventResultsRequest $request,
        Event $event,
        ImportEventResults $importEventResults,
        LogAudit $logAudit,
    ): RedirectResponse {
        $resultsFile = $request->file('results_file');
        abort_unless($resultsFile instanceof UploadedFile, 422);

        $importedCount = $importEventResults->handle($event, $resultsFile);

        $logAudit->handle($request->user(), 'event.results_imported', $event, [
            'imported_count' => $importedCount,
        ]);

        return back()->with('status', "{$importedCount} hasil peserta berhasil diimpor.");
    }
}
