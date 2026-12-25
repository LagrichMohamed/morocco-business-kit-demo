<?php

it('sets no cookies', function () {
    $response = $this->get('/')->assertOk();

    expect($response->headers->getCookies())->toBeEmpty();
});
