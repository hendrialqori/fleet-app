<?php

use App\Models\User;

test('guests are redirected to the sign-in page', function () {
    $this->get('/dashboard')->assertRedirect('/sign-in');
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')->assertOk();
});
