<?php

test('the guest landing page renders its scroll-driven laptop preview', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('data-hero-laptop-stage', false)
        ->assertSee('data-hero-copy', false)
        ->assertSee('data-laptop-lid', false)
        ->assertSee('class="device-lid-cover"', false)
        ->assertSee('class="device-screen-frame"', false)
        ->assertSee('class="float-chip chip-left"', false)
        ->assertSee('id="mockFormPreview"', false);
});
