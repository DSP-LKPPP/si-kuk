<?php

test('the guest landing page renders its scroll-driven laptop preview', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('data-hero-laptop-stage', false)
        ->assertSee('data-hero-copy', false)
        ->assertSee('data-laptop-lid', false)
        ->assertSee('class="device-lid-cover"', false)
        ->assertSee('class="device-screen-frame"', false)
        ->assertSee('class="float-chip chip-ask"', false)
        ->assertSee('class="float-chip chip-meaning"', false)
        ->assertSee('class="float-chip chip-privacy"', false)
        ->assertSee('class="float-chip chip-device"', false)
        ->assertSee('class="float-chip chip-impact"', false)
        ->assertSee('data-hero-voices', false)
        ->assertSee('Yang Anda dapatkan')
        ->assertSee('data-hero-ticker', false)
        ->assertSee('id="mockFormPreview"', false);
});
