<?php

namespace App\Actions\Checkout;

use App\Actions\Audit\LogAudit;
use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Enums\PromoType;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Event;
use App\Models\JerseyStock;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Registration;
use App\Models\RpcSlot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    public function __construct(
        private ResolveCategoryPrice $resolveCategoryPrice,
        private LogAudit $logAudit,
    ) {}

    /**
     * Create a pending order and hold quota for all participants.
     *
     * @param  array{
     *     category_id: int,
     *     rpc_slot_id?: int|null,
     *     promo_code?: string|null,
     *     proxy_name?: string|null,
     *     participants: array<int, array{
     *         name: string,
     *         email: string,
     *         birth_date: string,
     *         jersey_size: string,
     *         waiver: bool
     *     }>
     * }  $data
     */
    public function handle(User $user, Event $event, array $data): Order
    {
        $event->loadMissing('organizer');

        if ($event->status !== EventStatus::Published || $event->organizer->status !== OrganizerStatus::Verified) {
            throw ValidationException::withMessages([
                'event' => 'Event ini belum dibuka untuk pendaftaran.',
            ]);
        }

        if ($user->role === UserRole::Organizer) {
            throw ValidationException::withMessages([
                'event' => 'Akun penyelenggara tidak dapat mendaftar ke event.',
            ]);
        }

        if ($event->start_at->isPast() || $event->registration_close->copy()->endOfDay()->isPast()) {
            throw ValidationException::withMessages([
                'event' => 'Pendaftaran event ini sudah ditutup.',
            ]);
        }

        $participants = $data['participants'];
        $participantCount = count($participants);

        if ($participantCount === 0) {
            throw ValidationException::withMessages([
                'participants' => 'Minimal satu peserta harus didaftarkan.',
            ]);
        }

        $order = DB::transaction(function () use ($user, $event, $data, $participants, $participantCount): Order {
            $category = Category::query()
                ->where('event_id', $event->id)
                ->whereKey($data['category_id'])
                ->lockForUpdate()
                ->first();

            if ($category === null) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori tidak ditemukan pada event ini.',
                ]);
            }

            $activeRegistrations = Registration::query()
                ->where('category_id', $category->id)
                ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid])
                ->count();

            if ($activeRegistrations + $participantCount > $category->quota) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kuota kategori tidak mencukupi untuk jumlah peserta.',
                ]);
            }

            $this->validateAges($category, $participants);
            $this->validateJerseyStock($event, $participants);
            $rpcSlot = $this->resolveRpcSlot($event, $data['rpc_slot_id'] ?? null, $participantCount);
            $promoCode = $this->resolvePromoCode($event, $data['promo_code'] ?? null);

            $priceTier = $this->resolveCategoryPrice->handle($category);
            $subtotal = $priceTier->price * $participantCount;
            $discount = $this->discountFor($promoCode, $subtotal);
            $fee = (int) config('payments.fee', 0);
            $total = max(0, $subtotal - $discount + $fee);

            $order = Order::query()->create([
                'user_id' => $user->id,
                'promo_code_id' => $promoCode?->id,
                'code' => 'ORD-'.(string) Str::ulid(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'fee' => $fee,
                'total' => $total,
                'status' => OrderStatus::Pending,
                'expires_at' => now()->addHours(24),
            ]);

            if ($promoCode !== null) {
                $promoCode->increment('used');
            }

            foreach ($participants as $participant) {
                Registration::query()->create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'event_id' => $event->id,
                    'category_id' => $category->id,
                    'rpc_slot_id' => $rpcSlot?->id,
                    'participant_name' => $participant['name'],
                    'participant_email' => $participant['email'],
                    'birth_date' => $participant['birth_date'],
                    'jersey_size' => $participant['jersey_size'],
                    'bib' => null,
                    'status' => RegistrationStatus::Pending,
                    'price' => $priceTier->price,
                    'proxy_name' => $data['proxy_name'] ?? null,
                    'waiver_accepted_at' => now(),
                ]);
            }

            return $order;
        });

        $this->logAudit->handle($user, 'order.created', $order, [
            'event_id' => $event->id,
            'category_id' => $data['category_id'],
            'participants' => $participantCount,
            'total' => $order->total,
        ]);

        return $order->load('registrations');
    }

    /**
     * @param  array<int, array{birth_date: string}>  $participants
     */
    private function validateAges(Category $category, array $participants): void
    {
        foreach ($participants as $index => $participant) {
            $age = Carbon::parse($participant['birth_date'])->age;

            if ($age < $category->min_age) {
                throw ValidationException::withMessages([
                    "participants.{$index}.birth_date" => "Usia minimum kategori ini adalah {$category->min_age} tahun.",
                ]);
            }
        }
    }

    /**
     * @param  array<int, array{jersey_size: string}>  $participants
     */
    private function validateJerseyStock(Event $event, array $participants): void
    {
        $requested = collect($participants)->countBy('jersey_size');
        $stocks = JerseyStock::query()
            ->where('event_id', $event->id)
            ->whereIn('size', $requested->keys())
            ->orderBy('size')
            ->lockForUpdate()
            ->get()
            ->keyBy('size');

        $used = Registration::query()
            ->where('event_id', $event->id)
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid])
            ->whereIn('jersey_size', $requested->keys())
            ->selectRaw('jersey_size, COUNT(*) as aggregate')
            ->groupBy('jersey_size')
            ->pluck('aggregate', 'jersey_size');

        foreach ($requested as $size => $count) {
            $stock = $stocks->get($size);

            if ($stock === null) {
                throw ValidationException::withMessages([
                    'participants' => "Stok jersey ukuran {$size} belum disiapkan.",
                ]);
            }

            $remaining = $stock->prepared - (int) ($used[$size] ?? 0);

            if ($remaining < $count) {
                throw ValidationException::withMessages([
                    'participants' => "Stok jersey ukuran {$size} tidak mencukupi.",
                ]);
            }
        }
    }

    private function resolveRpcSlot(Event $event, ?int $rpcSlotId, int $participantCount): ?RpcSlot
    {
        if ($rpcSlotId === null) {
            return null;
        }

        $rpcSlot = RpcSlot::query()
            ->where('event_id', $event->id)
            ->whereKey($rpcSlotId)
            ->lockForUpdate()
            ->first();

        if ($rpcSlot === null) {
            throw ValidationException::withMessages([
                'rpc_slot_id' => 'Slot pengambilan race pack tidak ditemukan pada event ini.',
            ]);
        }

        $activeRegistrations = Registration::query()
            ->where('rpc_slot_id', $rpcSlot->id)
            ->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::Paid])
            ->count();

        if ($activeRegistrations + $participantCount > $rpcSlot->capacity) {
            throw ValidationException::withMessages([
                'rpc_slot_id' => 'Kapasitas slot pengambilan race pack tidak mencukupi.',
            ]);
        }

        return $rpcSlot;
    }

    private function resolvePromoCode(Event $event, ?string $code): ?PromoCode
    {
        if (blank($code)) {
            return null;
        }

        $promoCode = PromoCode::query()
            ->where('event_id', $event->id)
            ->whereRaw('LOWER(code) = ?', [mb_strtolower(trim($code))])
            ->lockForUpdate()
            ->first();

        if ($promoCode === null) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo tidak valid untuk event ini.',
            ]);
        }

        if ($promoCode->max_use !== null && $promoCode->used >= $promoCode->max_use) {
            throw ValidationException::withMessages([
                'promo_code' => 'Kode promo sudah mencapai batas pemakaian.',
            ]);
        }

        return $promoCode;
    }

    private function discountFor(?PromoCode $promoCode, int $subtotal): int
    {
        if ($promoCode === null) {
            return 0;
        }

        if ($promoCode->type === PromoType::Percent) {
            $percentage = min(100, max(0, $promoCode->value));

            return (int) floor($subtotal * $percentage / 100);
        }

        return min($subtotal, max(0, $promoCode->value));
    }
}
