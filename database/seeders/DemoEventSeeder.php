<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\OrganizerStatus;
use App\Enums\PromoType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\City;
use App\Models\Distance;
use App\Models\Event;
use App\Models\JerseyStock;
use App\Models\Organizer;
use App\Models\PriceTier;
use App\Models\PromoCode;
use App\Models\RacepackItem;
use App\Models\RpcSlot;
use App\Models\StaffAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoEventSeeder extends Seeder
{
    public function run(): void
    {
        $organizerUser = User::firstOrCreate(
            ['email' => 'eo@portal.test'],
            [
                'name' => 'Run ID Community',
                'password' => 'password',
            ],
        );

        $organizerUser->forceFill([
            'role' => UserRole::Organizer,
            'email_verified_at' => now(),
        ])->save();

        $organizer = Organizer::firstOrCreate(
            ['user_id' => $organizerUser->id],
            [
                'name' => 'Run ID Community',
                'status' => OrganizerStatus::Verified,
                'documents' => [],
                'verified_at' => now(),
            ],
        );

        $staffUser = User::firstOrCreate(
            ['email' => 'staff@portal.test'],
            [
                'name' => 'Petugas RPC',
                'password' => 'password',
            ],
        );

        $staffUser->forceFill([
            'role' => UserRole::Staff,
            'email_verified_at' => now(),
        ])->save();

        foreach ($this->events() as $data) {
            $city = City::firstOrCreate(['name' => $data['city']]);
            $event = Event::unguarded(fn () => Event::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'organizer_id' => $organizer->id,
                    'city_id' => $city->id,
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'start_at' => $data['start_at'],
                    'registration_close' => $data['registration_close'],
                    'venue' => $data['venue'],
                    'status' => EventStatus::Published,
                    'qr_secret' => Str::random(64),
                    'published_at' => now(),
                ],
            ));

            StaffAssignment::firstOrCreate([
                'event_id' => $event->id,
                'user_id' => $staffUser->id,
            ], [
                'desk' => 'RPC A',
            ]);

            $this->seedCategories($event, $data['categories']);
            $this->seedRacepack($event);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function events(): array
    {
        return [
            [
                'slug' => 'jakarta-city-run-2026',
                'name' => 'Jakarta City Run 2026',
                'city' => 'Jakarta',
                'venue' => 'Monas, Jakarta Pusat',
                'description' => 'Fun run 5K dan 10K menyusuri ikon kota Jakarta.',
                'start_at' => now()->addMonths(2)->setTime(6, 0),
                'registration_close' => now()->addMonth()->toDateString(),
                'categories' => [
                    ['code' => '5K', 'km' => 5.00, 'name' => '5K Fun Run', 'prefix' => '5', 'quota' => 1000, 'min_age' => 12, 'price' => 150000],
                    ['code' => '10K', 'km' => 10.00, 'name' => '10K Open', 'prefix' => '10', 'quota' => 800, 'min_age' => 15, 'price' => 250000],
                ],
            ],

            [
                'slug' => 'bandung-night-half-2026',
                'name' => 'Bandung Night Half 2026',
                'city' => 'Bandung',
                'venue' => 'Gedung Sate, Bandung',
                'description' => 'Half marathon malam hari dengan udara sejuk Bandung.',
                'start_at' => now()->addMonths(3)->setTime(19, 0),
                'registration_close' => now()->addMonths(2)->toDateString(),
                'categories' => [
                    ['code' => '10K', 'km' => 10.00, 'name' => '10K Night Run', 'prefix' => '10', 'quota' => 600, 'min_age' => 15, 'price' => 200000],
                    ['code' => 'HM', 'km' => 21.10, 'name' => 'Half Marathon', 'prefix' => '21', 'quota' => 400, 'min_age' => 18, 'price' => 350000],
                ],
            ],

            [
                'slug' => 'bali-trail-2026',
                'name' => 'Bali Trail 2026',
                'city' => 'Denpasar',
                'venue' => 'Taman Hutan Raya, Bali',
                'description' => 'Trail run 10K dan 21K dengan pemandangan alam Bali.',
                'start_at' => now()->addMonth()->setTime(5, 30),
                'registration_close' => now()->subDay()->toDateString(),
                'categories' => [
                    ['code' => '10K', 'km' => 10.00, 'name' => '10K Trail', 'prefix' => '10', 'quota' => 300, 'min_age' => 15, 'price' => 175000],
                    ['code' => 'HM', 'km' => 21.10, 'name' => '21K Trail', 'prefix' => '21', 'quota' => 200, 'min_age' => 18, 'price' => 300000],
                ],
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $categories
     */
    private function seedCategories(Event $event, array $categories): void
    {
        foreach ($categories as $data) {
            $distance = Distance::firstOrCreate(
                ['code' => $data['code']],
                ['km' => $data['km']],
            );

            $category = Category::firstOrCreate(
                ['event_id' => $event->id, 'name' => $data['name']],
                [
                    'distance_id' => $distance->id,
                    'bib_prefix' => $data['prefix'],
                    'quota' => $data['quota'],
                    'min_age' => $data['min_age'],
                    'cutoff_minutes' => $data['code'] === 'HM' ? 240 : 120,
                ],
            );

            $earlyBirdEnds = $event->registration_close->isPast()
                ? now()->subMonths(2)
                : now()->addWeek();

            PriceTier::firstOrCreate(
                ['category_id' => $category->id, 'label' => 'early_bird'],
                [
                    'price' => (int) round($data['price'] * 0.8),
                    'starts_on' => now()->subMonths(3)->toDateString(),
                    'ends_on' => $earlyBirdEnds->toDateString(),
                ],
            );

            PriceTier::firstOrCreate(
                ['category_id' => $category->id, 'label' => 'normal'],
                [
                    'price' => $data['price'],
                    'starts_on' => $earlyBirdEnds->copy()->addDay()->toDateString(),
                    'ends_on' => $event->registration_close->toDateString(),
                ],
            );

            foreach (['BIB', 'Jersey', 'Goodie Bag'] as $item) {
                RacepackItem::firstOrCreate([
                    'category_id' => $category->id,
                    'name' => $item,
                ]);
            }
        }
    }

    private function seedRacepack(Event $event): void
    {
        foreach (['S', 'M', 'L', 'XL'] as $size) {
            $stock = JerseyStock::firstOrCreate(
                ['event_id' => $event->id, 'size' => $size],
                ['prepared' => 250],
            );

            if ($stock->prepared === 0) {
                $stock->update(['prepared' => 250]);
            }
        }

        RpcSlot::firstOrCreate(
            ['event_id' => $event->id, 'location' => $event->venue.' - RPC'],
            [
                'start_at' => $event->start_at->copy()->subDays(2)->setTime(9, 0),
                'end_at' => $event->start_at->copy()->subDays(2)->setTime(17, 0),
                'capacity' => 1000,
            ],
        );

        PromoCode::firstOrCreate(
            ['event_id' => $event->id, 'code' => 'RUN10'],
            [
                'type' => PromoType::Percent,
                'value' => 10,
                'max_use' => 100,
                'used' => 0,
            ],
        );
    }
}
