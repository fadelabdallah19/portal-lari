<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\OrganizerStatus;
use App\Enums\RegistrationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $organizer_id
 * @property int $city_id
 * @property string $slug
 * @property string $name
 * @property string $description
 * @property CarbonImmutable $start_at
 * @property CarbonImmutable $registration_close
 * @property string $venue
 * @property string|null $gpx_path
 * @property EventStatus $status
 * @property string $qr_secret
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $reminder_sent_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property string|null $review_note
 * @property array<string, string>|null $documents
 * @property string|null $day_schedule
 * @property int $paid_registrations_count
 * @property int $pending_registrations_count
 * @property int $handovers_count
 * @property-read Organizer $organizer
 * @property-read City $city
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, RpcSlot> $rpcSlots
 * @property-read Collection<int, PromoCode> $promoCodes
 * @property-read Collection<int, StaffAssignment> $staffAssignments
 * @property-read Collection<int, JerseyStock> $jerseyStocks
 * @property-read Collection<int, Registration> $registrations
 * @property-read int $paid_registrations_count
 * @property-read int $pending_registrations_count
 * @property-read int $handovers_count
 */
#[Fillable([
    'organizer_id',
    'city_id',
    'slug',
    'name',
    'description',
    'day_schedule',
    'start_at',
    'registration_close',
    'venue',
    'gpx_path',
    'documents',
    'status',
    'published_at',
    'reminder_sent_at',
    'cancelled_at',
    'cancellation_reason',
    'review_note',
])]
#[Hidden(['qr_secret'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'start_at' => 'datetime',
            'registration_close' => 'date',
            'published_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'documents' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Organizer, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * Get the event start time in the venue city's timezone.
     */
    public function startAtInVenueTimezone(): CarbonImmutable
    {
        return $this->start_at->copy()->timezone($this->city->timezone());
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<PromoCode, $this>
     */
    public function promoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class);
    }

    /**
     * @return HasMany<RpcSlot, $this>
     */
    public function rpcSlots(): HasMany
    {
        return $this->hasMany(RpcSlot::class);
    }

    /**
     * @return HasMany<StaffAssignment, $this>
     */
    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class);
    }

    /**
     * @return HasMany<StaffRequest, $this>
     */
    public function staffRequests(): HasMany
    {
        return $this->hasMany(StaffRequest::class);
    }

    /**
     * @return HasMany<JerseyStock, $this>
     */
    public function jerseyStocks(): HasMany
    {
        return $this->hasMany(JerseyStock::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid]);
    }

    /**
     * Limit the query to events that may appear in the public directory.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('status', EventStatus::Published)
            ->whereHas('organizer', fn (Builder $organizerQuery) => $organizerQuery
                ->where('status', OrganizerStatus::Verified));
    }
}
