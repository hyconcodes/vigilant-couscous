<?php

it('lists public routes in the sitemap and excludes private routes', function () {
    config(['app.url' => 'https://public.test']);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertSee(route('home'), false)
        ->assertSee(route('how-it-works'), false)
        ->assertSee(route('pricing'), false)
        ->assertDontSee('/become-a-mentor', false)
        ->assertSee(route('terms'), false)
        ->assertSee(route('privacy'), false)
        ->assertSee(route('contact'), false)
        ->assertDontSee(route('login'), false)
        ->assertDontSee(route('admin.dashboard'), false)
        ->assertDontSee(route('checkout.show', 1), false);
});

it('serves robots rules for private application areas and the sitemap', function () {
    config(['app.url' => 'https://public.test']);

    $this->get(route('robots'))
        ->assertOk()
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /studio')
        ->assertSee('Disallow: /checkout')
        ->assertSee('Disallow: /mentor')
        ->assertSee('Disallow: /api')
        ->assertSee('Disallow: /auth')
        ->assertSee('Sitemap: https://public.test/sitemap.xml');
});

it('hides the WhatsApp button when the env value is unset', function () {
    config(['services.whatsapp.channel_url' => null]);

    $this->get(route('home'))->assertDontSee('Chat on WhatsApp');
});

it('shows the WhatsApp button when the env value is a URL', function () {
    config(['services.whatsapp.channel_url' => 'https://wa.me/15550000000']);

    $this->get(route('home'))
        ->assertSee('Chat on WhatsApp')
        ->assertSee('https://wa.me/15550000000', false);
});

it('shows the configured contact email on the contact page', function () {
    config(['legal.contact_email' => 'help@public.test']);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('help@public.test')
        ->assertSee('mailto:help@public.test', false);
});
