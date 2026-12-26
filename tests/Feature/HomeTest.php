<?php

use Illuminate\Support\Arr;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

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

it('describes the page for search engines and shared links', function () {
    $title = 'Vérifier un ICE ou un RIB marocain | morocco-business-kit';

    $this->get('/')
        ->assertSee("<title>{$title}</title>", false)
        ->assertSee('<meta property="og:title" content="'.$title.'">', false)
        ->assertSee('<meta property="og:image" content="'.asset('og-image.png').'">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    expect(getimagesize(public_path('og-image.png')))->toMatchArray([0 => 1200, 1 => 630]);
});

it('links to the official ICE portal without a number', function () {
    $this->get('/')
        ->assertSee('href="https://www.ice.gov.ma" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('Vérifier que l’entreprise existe sur le site officiel')
        ->assertSee('Cliquez sur « Récupérer votre ICE », puis tapez le numéro dans le champ ICE.');
});

it('offers the TVA rates of the kit', function () {
    $rates = $this->get('/')->viewData('tvaRates');

    expect($rates)->toBe(TvaRate::cases());

    foreach ($rates as $rate) {
        $this->get('/')->assertSee("name=\"rate\" value=\"{$rate->value}\"", false);
    }
});
