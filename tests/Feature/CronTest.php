<?php

it('rejects cron requests without the configured bearer secret', function () {
    config(['app.cron_secret' => 'test-cron-secret']);

    $this->get(route('cron'))->assertForbidden();
    $this->withHeader('Authorization', 'Bearer wrong-secret')
        ->get(route('cron'))
        ->assertForbidden();
});

it('runs the scheduler when the cron secret is valid', function () {
    config(['app.cron_secret' => 'test-cron-secret']);

    $this->withHeader('Authorization', 'Bearer test-cron-secret')
        ->get(route('cron'))
        ->assertOk()
        ->assertJson(['status' => 'ok', 'queue' => null]);
});
