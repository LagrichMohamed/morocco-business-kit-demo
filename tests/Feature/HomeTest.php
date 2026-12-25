<?php

use Illuminate\Support\Arr;

beforeEach(fn () => $this->withoutVite());

it('shows the page in French by default', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="fr"', false)
        ->assertSee('Ça se voit ici.')
        ->assertSee('Attijariwafa bank')
        ->assertDontSee('Maquette');
});

it('has the same texts in every language', function () {
    $keys = fn (string $locale) => array_keys(Arr::dot(trans('home', locale: $locale)));

    expect($keys('en'))->toBe($keys('fr'))
        ->and($keys('ar'))->toBe($keys('fr'));
});

it('has no form that could send a number to the server', function () {
    $this->get('/')->assertDontSee('<form', false);
});

it('sets no cookies', function () {
    expect($this->get('/')->headers->getCookies())->toBeEmpty();
});

it('shows the public MCP address only in production', function () {
    $this->get('/')->assertDontSee(route('mcp'));

    app()->detectEnvironment(fn () => 'production');

    $this->get('/')->assertSee(route('mcp'));
});
