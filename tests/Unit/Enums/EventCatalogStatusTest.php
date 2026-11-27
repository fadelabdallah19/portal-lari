<?php

use App\Enums\EventCatalogStatus;

test('event catalog statuses expose the directory labels', function () {
    expect([
        EventCatalogStatus::ComingSoon->label(),
        EventCatalogStatus::EarlyBird->label(),
        EventCatalogStatus::Open->label(),
        EventCatalogStatus::SoldOut->label(),
        EventCatalogStatus::Closed->label(),
        EventCatalogStatus::Finished->label(),
    ])->toBe([
        'Segera dibuka',
        'Early bird',
        'Dibuka',
        'Kuota penuh',
        'Ditutup',
        'Selesai',
    ]);
});
