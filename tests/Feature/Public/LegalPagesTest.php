<?php

it('renders the terms page with a table of contents and no placeholder banner', function () {
    $this->get(route('terms'))
        ->assertOk()
        ->assertSee('Terms of Service')
        ->assertSee('Last updated 18 December 2026')
        ->assertSee('On this page')
        ->assertSee('Acceptance of these Terms')
        ->assertSee('href="#acceptance-of-these-terms"', false)
        ->assertDontSee('[YOUR LEGAL TEXT]');
});

it('renders the privacy page with a table of contents and contact details', function () {
    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Privacy Policy')
        ->assertSee('Last updated 18 December 2026')
        ->assertSee('On this page')
        ->assertSee('Who we are and what this policy covers')
        ->assertSee('href="#who-we-are-and-what-this-policy-covers"', false)
        ->assertSee('hello@praxcamp.app')
        ->assertDontSee('[YOUR LEGAL TEXT]');
});
