<?php

use App\InvoiceField;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use LagrichMohamed\MoroccoBusinessKit\Ice;
use LagrichMohamed\MoroccoBusinessKit\IncomeTaxWithholding;
use LagrichMohamed\MoroccoBusinessKit\InvoiceCheck;
use LagrichMohamed\MoroccoBusinessKit\InvoiceCondition;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;
use LagrichMohamed\MoroccoBusinessKit\StampDuty;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;
use LagrichMohamed\MoroccoBusinessKit\TvaWithholding;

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
        ->assertSee('<meta property="og:image" content="'.asset('og-image.png').'?v=4">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    expect(getimagesize(public_path('og-image.png')))->toMatchArray([0 => 1200, 1 => 630]);
});

it('shows the logo for light and dark mode', function () {
    $this->get('/')
        ->assertSee('<source srcset="'.asset('logo-dark.svg').'" media="(prefers-color-scheme: dark)">', false)
        ->assertSee('<img src="'.asset('logo-light.svg').'" alt="Morocco Business Kit" width="237" height="34"', false);

    expect(public_path('logo-dark.svg'))->toBeFile()
        ->and(public_path('logo-light.svg'))->toBeFile();
});

it('shows the icons under an address that skips old caches', function () {
    $this->get('/')
        ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'?v=2" sizes="32x32">', false)
        ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'?v=2" type="image/svg+xml">', false)
        ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'?v=2">', false);

    expect(getimagesize(public_path('apple-touch-icon.png')))->toMatchArray([0 => 180, 1 => 180]);
});

it('names the repository in the footer link', function () {
    $this->get('/')
        ->assertSee('href="https://github.com/LagrichMohamed/morocco-business-kit"', false)
        ->assertSeeText('GitHub: LagrichMohamed/morocco-business-kit');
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

it('has a place on the invoice for every item of the kit', function (InvoiceItem $item) {
    $this->get('/')
        ->assertSee("data-item=\"{$item->value}\"", false)
        ->assertViewHas('invoiceItems', fn (Collection $items) => $items->contains(
            fn (array $field) => $field['key'] === $item->value
                && $field['article'] === $item->article()
                && $field['condition'] === $item->condition()?->value
                && $field['labels'] === ['fr' => $item->label('fr'), 'en' => $item->label('en'), 'ar' => $item->label('ar')],
        ));
})->with(array_filter(InvoiceItem::cases(), fn (InvoiceItem $item) => $item !== InvoiceItem::Tva));

it('shows a plain text field for an item the page does not know', function () {
    $data = $this->get('/')->original->getData();

    $data['invoiceItems']->push([
        ...$data['invoiceItems']->firstWhere('key', InvoiceItem::Payment->value),
        'key' => 'brand_new',
        'name' => 'Nouvelle mention',
    ]);

    expect(view('home', $data)->render())
        ->toContain('Nouvelle mention')
        ->toContain('id="invoice-brand_new" type="text"');
});

it('puts an unknown item at the end of the invoice, with the label of the kit', function () {
    app('translator')->addLines(['invoice.names' => []], 'fr');

    $payment = collect(InvoiceField::all())->firstWhere('key', InvoiceItem::Payment->value);

    expect($payment['name'])->toBe(InvoiceItem::Payment->label('fr'))
        ->and($payment['place'])->toBe('end')
        ->and($payment['kind'])->toBe('text');
});

it('fills the example with made-up numbers only', function () {
    $example = trans('invoice.example', locale: 'fr');

    foreach (InvoiceItem::cases() as $item) {
        if ($item->isIce()) {
            expect($example[$item->value])->toStartWith('999')
                ->and(Ice::tryFrom($example[$item->value]))->not->toBeNull();
        }
    }

    $check = InvoiceCheck::for([
        ...Arr::except($example, ['seller_address', 'exemption']),
        'lines' => trans('invoice.example_lines', locale: 'fr'),
        'tva' => '0.00',
    ]);

    expect($check->missing())->toBe([])
        ->and($check->malformed())->toBe([]);
});

it('takes the withholding cases and the stamp duty from the kit', function () {
    $response = $this->get('/');

    foreach ([...IncomeTaxWithholding::cases(), ...TvaWithholding::cases()] as $case) {
        $response->assertSee("value=\"{$case->value}\"", false)->assertSee($case->label('fr'));
    }

    $data = $response->viewData('pageData');

    expect(array_column($data['withholdings']['income_tax'], 'rate', 'value'))->toBe(['company' => 5, 'individual' => 10])
        ->and(array_column($data['withholdings']['tva'], 'article', 'value'))->toBe([
            'with_certificate' => TvaWithholding::WithCertificate->article(),
            'without_certificate' => TvaWithholding::WithoutCertificate->article(),
        ])
        ->and($data['stampDuty'])->toBe(['rate' => StampDuty::Rate, 'article' => StampDuty::Article]);
});

it('turns off autocomplete on every invoice field', function () {
    preg_match_all('/<(?:input|select)[^>]*class="invoice-input[^>]*>/', $this->get('/')->content(), $fields);

    expect($fields[0])->not->toBeEmpty()
        ->each->toContain('autocomplete="off"');
});

it('lets visitors choose every invoice condition of the kit', function (InvoiceCondition $condition) {
    expect($this->get('/')->content())->toMatch("/type=\"radio\" name=\"[a-z_]+\" value=\"{$condition->value}\"/");
})->with(InvoiceCondition::cases());

it('says who the invoice is not for, and what it does not prove', function () {
    $this->get('/')->assertSee('auto-entrepreneurs')->assertSee('contribution professionnelle unique');

    $this->get('/')
        ->assertSee('Cela ne prouve pas que la facture est conforme.')
        ->assertSee('Rien n’est envoyé ni enregistré.');
});

it('links to the Odoo module', function () {
    $this->get('/')
        ->assertSee('href="https://github.com/LagrichMohamed/odoo-morocco"', false)
        ->assertSee('Vous utilisez Odoo ?');
});

it('invites visitors to suggest an idea', function () {
    $this->get('/')
        ->assertSee('href="https://github.com/LagrichMohamed/morocco-business-kit/issues/new?template=feature.yml"', false)
        ->assertSee('Suggérer une idée');
});

it('has one real field for the ICE or RIB', function () {
    $this->get('/')
        ->assertSee('<input id="number" type="text" inputmode="numeric"', false)
        ->assertDontSee('opacity-0');
});
