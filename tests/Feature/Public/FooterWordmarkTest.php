<?php

it('renders the footer wordmark cut from a 0/1 pattern', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeHtml('id="footer-binary"')
        ->assertSeeHtml('id="footer-wordmark"')
        ->assertSeeHtml('clip-path="url(#footer-wordmark)"')
        ->assertSeeHtml('>Praxcamp</text>');
});
