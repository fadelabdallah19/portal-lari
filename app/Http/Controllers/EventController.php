<?php

namespace App\Http\Controllers;

use App\Actions\Events\ResolveEventStatus;
use App\Enums\EventStatus;
use App\Enums\OrganizerStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\PriceTier;
use App\Models\RpcSlot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use League\Flysystem\UnableToCheckExistence;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    /**
     * Display the public event directory.
     */
    public function index(Request $request, ResolveEventStatus $resolveEventStatus): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'month' => ['nullable', 'date_format:Y-m'],
            'distance' => ['nullable', 'string', 'max:10'],
        ]);

        $page = max(1, $request->integer('page', 1));

        $cacheKey = 'events.directory:'.sha1((string) json_encode([
            'q' => $filters['q'] ?? '',
            'city' => $filters['city'] ?? '',
            'month' => $filters['month'] ?? '',
            'distance' => $filters['distance'] ?? '',
            'page' => $page,
        ]));

        $props = Cache::remember($cacheKey, now()->addSeconds(60), function () use ($filters, $page, $resolveEventStatus): array {
            $today = Carbon::now()->startOfDay();

            $events = Event::query()
                ->publiclyVisible()
                ->with([
                    'city:id,name',
                    'organizer:id,name',
                    'categories' => fn ($query) => $query
                        ->select(['id', 'event_id', 'distance_id', 'name', 'quota'])
                        ->with('distance:id,code')
                        ->with(['priceTiers' => fn ($query) => $query
                            ->select(['id', 'category_id', 'label', 'price', 'starts_on', 'ends_on'])])
                        ->withCount('activeRegistrations'),
                ])
                ->when(filled($filters['q'] ?? null), function (Builder $query) use ($filters) {
                    $search = $filters['q'];

                    $query->where(function (Builder $query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhereHas('organizer', fn (Builder $organizerQuery) => $organizerQuery
                                ->where('name', 'like', "%{$search}%"));
                    });
                })
                ->when(filled($filters['city'] ?? null), fn (Builder $query) => $query
                    ->whereHas('city', fn (Builder $cityQuery) => $cityQuery
                        ->where('name', $filters['city'])))
                ->when(filled($filters['month'] ?? null), function (Builder $query) use ($filters) {
                    $month = Carbon::parse($filters['month'].'-01');

                    $query->whereBetween('start_at', [
                        $month->copy()->startOfMonth(),
                        $month->copy()->endOfMonth(),
                    ]);
                })
                ->when(filled($filters['distance'] ?? null), fn (Builder $query) => $query
                    ->whereHas('categories.distance', fn (Builder $distanceQuery) => $distanceQuery
                        ->where('code', $filters['distance'])))
                ->orderBy('start_at')
                ->paginate(12, ['*'], 'page', $page)
                ->withQueryString()
                ->through(fn (Event $event) => $this->eventCard($event, $resolveEventStatus, $today));

            return [
                'events' => $events->toArray(),
                'cities' => City::query()->orderBy('name')->pluck('name')->all(),
                'distances' => Distance::query()->orderBy('km')->get(['code', 'km'])->toArray(),
                'filters' => [
                    'q' => $filters['q'] ?? '',
                    'city' => $filters['city'] ?? '',
                    'month' => $filters['month'] ?? '',
                    'distance' => $filters['distance'] ?? '',
                ],
            ];
        });

        return Inertia::render('events/index', $props);
    }

    /**
     * Display the public event detail page.
     */
    public function show(Request $request, Event $event, ResolveEventStatus $resolveEventStatus): Response
    {
        $event->loadMissing('organizer');

        abort_unless(
            $event->status === EventStatus::Published
                && $event->organizer->status === OrganizerStatus::Verified,
            404,
        );

        $event->load([
            'city:id,name',
            'categories' => fn ($query) => $query
                ->select(['id', 'event_id', 'distance_id', 'name', 'quota', 'min_age', 'cutoff_minutes'])
                ->with('distance:id,code')
                ->with(['priceTiers' => fn ($query) => $query
                    ->select(['id', 'category_id', 'label', 'price', 'starts_on', 'ends_on'])
                    ->orderBy('starts_on')])
                ->with('racepackItems:id,category_id,name')
                ->withCount('activeRegistrations'),
            'rpcSlots' => fn ($query) => $query
                ->withCount('activeRegistrations')
                ->orderBy('start_at'),
        ]);

        $today = Carbon::now()->startOfDay();
        $totalQuota = (int) $event->categories->sum('quota');
        $remainingQuota = $this->remainingQuota($event);
        $status = $resolveEventStatus->handle($event, $remainingQuota);

        return Inertia::render('events/show', [
            'event' => [
                'id' => $event->id,
                'slug' => $event->slug,
                'name' => $event->name,
                'description' => $event->description,
                'startAt' => $event->start_at->toIso8601String(),
                'registrationClose' => $event->registration_close->toDateString(),
                'venue' => $event->venue,
                'gpxPath' => $event->gpx_path,
                'daySchedule' => $event->day_schedule,
                'routeFileAvailable' => $this->gpxPath($event) !== null,
                'routeCoordinates' => $this->routeCoordinates($event),
                'resultsAvailable' => $event->registrations()
                    ->where('status', RegistrationStatus::Paid)
                    ->whereNotNull('finish_time_seconds')
                    ->exists(),
                'city' => $event->city->name,
                'organizer' => $event->organizer->name,
                'isInternal' => $request->user() !== null && $request->user()->role !== UserRole::Runner,
                'status' => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                'startingPrice' => $this->startingPrice($event->categories, $today),
                'totalQuota' => $totalQuota,
                'remainingQuota' => $remainingQuota,
                'categories' => $event->categories
                    ->map(fn (Category $category) => $this->categoryDetail($category, $today))
                    ->values()
                    ->all(),
                'rpcSlots' => $event->rpcSlots
                    ->map(fn (RpcSlot $rpcSlot) => [
                        'id' => $rpcSlot->id,
                        'startAt' => $rpcSlot->start_at->toIso8601String(),
                        'endAt' => $rpcSlot->end_at->toIso8601String(),
                        'location' => $rpcSlot->location,
                        'capacity' => $rpcSlot->capacity,
                        'remainingCapacity' => max(0, $rpcSlot->capacity - $rpcSlot->active_registrations_count),
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    public function results(Event $event): Response
    {
        $event->loadMissing(['organizer', 'city']);
        abort_unless(
            $event->status === EventStatus::Published
                && $event->organizer->status === OrganizerStatus::Verified,
            404,
        );

        $event->load([
            'categories' => fn ($query) => $query
                ->with('distance:id,code')
                ->orderBy('name'),
        ]);

        $registrations = $event->registrations()
            ->where('status', RegistrationStatus::Paid)
            ->whereNotNull('finish_time_seconds')
            ->with('category:id,name,distance_id')
            ->orderBy('category_id')
            ->orderBy('finish_rank')
            ->orderBy('finish_time_seconds')
            ->get([
                'id',
                'category_id',
                'participant_name',
                'bib',
                'finish_time_seconds',
                'finish_rank',
            ]);

        $resultsByCategory = $registrations->groupBy('category_id');

        return Inertia::render('events/results', [
            'event' => [
                'slug' => $event->slug,
                'name' => $event->name,
                'startAt' => $event->start_at->toIso8601String(),
                'venue' => $event->venue,
                'city' => $event->city->name,
                'organizer' => $event->organizer->name,
                'categories' => $event->categories
                    ->map(fn (Category $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'distance' => $category->distance->code,
                        'results' => $resultsByCategory
                            ->get($category->id, collect())
                            ->map(fn ($registration): array => [
                                'id' => $registration->id,
                                'rank' => $registration->finish_rank,
                                'bib' => $registration->bib,
                                'name' => $registration->participant_name,
                                'finishTimeSeconds' => $registration->finish_time_seconds,
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->filter(fn (array $category): bool => $category['results'] !== [])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    public function routeFile(Event $event): StreamedResponse
    {
        $event->loadMissing('organizer');
        abort_unless($event->status === EventStatus::Published && $event->organizer->status === OrganizerStatus::Verified, 404);

        $path = $this->gpxPath($event);
        abort_if($path === null, 404);

        try {
            $disk = Storage::disk();
            abort_unless($disk->exists($path), 404);

            return $disk->download($path, $event->slug.'.gpx');
        } catch (UnableToCheckExistence|UnableToReadFile|UnableToRetrieveMetadata $exception) {
            report($exception);

            abort(404);
        }
    }

    private function gpxPath(Event $event): ?string
    {
        $path = $event->documents['gpx'] ?? $event->gpx_path;

        return is_string($path) && $path !== '' ? $path : null;
    }

    /** @return array<int, array{latitude: float, longitude: float}> */
    private function routeCoordinates(Event $event): array
    {
        $path = $this->gpxPath($event);
        if ($path === null) {
            return [];
        }

        $cacheKey = sprintf(
            'events.gpx-coordinates:%d:%s',
            $event->id,
            sha1($path.'|'.($event->updated_at?->getTimestamp() ?? '')),
        );

        try {
            return Cache::remember($cacheKey, now()->addHour(), function () use ($path): array {
                $disk = Storage::disk();
                if (! $disk->exists($path)) {
                    return [];
                }

                $contents = $disk->get($path);
                if (! is_string($contents) || strlen($contents) > 10_000_000) {
                    return [];
                }

                $xml = simplexml_load_string($contents, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOBLANKS);
                if ($xml === false) {
                    return [];
                }

                $coordinates = [];
                foreach ($xml->xpath('//*[local-name()="trkpt" or local-name()="rtept"]') ?: [] as $point) {
                    $latitude = (float) ($point['lat'] ?? 0);
                    $longitude = (float) ($point['lon'] ?? 0);
                    if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                        $coordinates[] = ['latitude' => $latitude, 'longitude' => $longitude];
                    }

                    if (count($coordinates) >= 5000) {
                        break;
                    }
                }

                return $coordinates;
            });
        } catch (UnableToCheckExistence|UnableToReadFile $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * Build the card payload for an event in the directory.
     *
     * @return array<string, mixed>
     */
    private function eventCard(Event $event, ResolveEventStatus $resolveEventStatus, Carbon $today): array
    {
        $remainingQuota = $this->remainingQuota($event);
        $status = $resolveEventStatus->handle($event, $remainingQuota);

        return [
            'id' => $event->id,
            'slug' => $event->slug,
            'name' => $event->name,
            'startAt' => $event->start_at->toIso8601String(),
            'registrationClose' => $event->registration_close->toDateString(),
            'venue' => $event->venue,
            'city' => $event->city->name,
            'organizer' => $event->organizer->name,
            'status' => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            'startingPrice' => $this->startingPrice($event->categories, $today),
            'totalQuota' => (int) $event->categories->sum('quota'),
            'remainingQuota' => $remainingQuota,
            'categories' => $event->categories
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'distance' => $category->distance->code,
                    'remainingQuota' => max(0, $category->quota - $category->active_registrations_count),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Build the category payload for the event detail page.
     *
     * @return array<string, mixed>
     */
    private function categoryDetail(Category $category, Carbon $today): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'distance' => $category->distance->code,
            'quota' => $category->quota,
            'remainingQuota' => max(0, $category->quota - $category->active_registrations_count),
            'minAge' => $category->min_age,
            'cutoffMinutes' => $category->cutoff_minutes,
            'priceTiers' => $category->priceTiers
                ->map(fn (PriceTier $priceTier) => [
                    'label' => $priceTier->label,
                    'labelText' => $priceTier->label === 'early_bird' ? 'Early bird' : 'Normal',
                    'price' => $priceTier->price,
                    'startsOn' => $priceTier->starts_on->toDateString(),
                    'endsOn' => $priceTier->ends_on->toDateString(),
                    'isActive' => $priceTier->starts_on->lte($today)
                        && $priceTier->ends_on->gte($today),
                    'isUpcoming' => $priceTier->starts_on->gt($today),
                    'isEnded' => $priceTier->ends_on->lt($today),
                ])
                ->values()
                ->all(),
            'racepackItems' => $category->racepackItems->pluck('name')->values()->all(),
        ];
    }

    /**
     * Calculate the remaining quota across all categories of an event.
     */
    private function remainingQuota(Event $event): int
    {
        return (int) $event->categories->sum(
            fn (Category $category) => max(0, $category->quota - $category->active_registrations_count),
        );
    }

    /**
     * Find the lowest active price for an event, falling back to the lowest listed price.
     *
     * @param  Collection<int, Category>  $categories
     */
    private function startingPrice(Collection $categories, Carbon $today): ?int
    {
        $priceTiers = $categories->flatMap(
            fn (Category $category) => $category->priceTiers,
        );

        $activePrice = $priceTiers
            ->filter(fn (PriceTier $priceTier) => $priceTier->starts_on->lte($today)
                && $priceTier->ends_on->gte($today))
            ->min('price');

        $price = $activePrice ?? $priceTiers->min('price');

        return $price === null ? null : (int) $price;
    }
}
