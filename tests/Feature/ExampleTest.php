<?php

use Inertia\Testing\AssertableInertia as Assert;

test('returns the public event directory', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('events/index'));
});
