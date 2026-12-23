<?php

it('reports the database health status', function () {
    $this->getJson(route('health'))
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'checks' => [
                'database' => true,
            ],
        ]);
});
