@use(LagrichMohamed\MoroccoBusinessKit\InvoiceCondition)
@php($title = 'Vérifier un ICE ou un RIB marocain | morocco-business-kit')
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ __('home.lead') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="morocco-business-kit">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ __('home.lead') }}">
    <meta property="og:image" content="{{ asset('og-image.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Carnet de factures avec l’ICE d’exemple 999000001000075 et un tampon bleu « BIEN FORMÉ »">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ __('home.lead') }}">
    <meta name="twitter:image" content="{{ asset('og-image.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<svg width="0" height="0" class="absolute" aria-hidden="true"><filter id="worn-ink" x="-5%" y="-5%" width="110%" height="110%"><feTurbulence type="fractalNoise" baseFrequency=".045" numOctaves="2" seed="4" result="n"/><feDisplacementMap in="SourceGraphic" in2="n" scale="2" result="d"/><feTurbulence type="fractalNoise" baseFrequency=".7" numOctaves="2" seed="9"/><feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -7 5.3"/><feComposite in="d" operator="in"/></filter></svg>

<header class="gutter on-desk pt-5">
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
        <p class="font-bold">morocco-business-kit</p>
        <div class="flex items-center gap-1" role="group" aria-label="Langue / Language / اللغة" id="languages">
            @foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'عربي'] as $locale => $name)
                <button type="button" data-locale="{{ $locale }}" lang="{{ $locale }}" aria-pressed="{{ $locale === app()->getLocale() ? 'true' : 'false' }}" class="min-h-11 min-w-11 cursor-pointer px-2 aria-pressed:underline aria-pressed:font-bold underline-offset-4 decoration-2">{{ $name }}</button>
            @endforeach
        </div>
    </div>
</header>

<main class="overflow-x-clip">
    <section class="gutter on-desk pt-6 pb-14 md:pb-20">
        <div class="grid items-end gap-x-10 gap-y-3 md:grid-cols-[minmax(0,1fr)_minmax(0,340px)]">
            <h1 class="narrow text-[clamp(44px,7.4vw,92px)] font-black leading-[.92] text-balance" data-text="title">{{ __('home.title') }}</h1>
            <div class="pb-1">
                <p class="max-w-[42ch] text-[17px]" data-text="lead">{{ __('home.lead') }}</p>
                <a href="#package" class="mt-1 inline-flex min-h-11 items-center font-bold underline decoration-2 underline-offset-4" data-text="to_package">{{ __('home.to_package') }}</a>
            </div>
        </div>

        <div class="mt-8">
            <div class="flex gap-1 ps-0 md:ps-[84px]" role="tablist" id="tabs">
                @foreach (['ice' => 'bg-white-sheet', 'rib' => 'bg-mint-sheet', 'tva' => 'bg-yellow-sheet', 'invoice' => 'bg-kraft-sheet'] as $tab => $background)
                    <button type="button" role="tab" id="tab-{{ $tab }}" aria-controls="sheet" data-tab="{{ $tab }}" class="{{ $background }} text-ink narrow min-h-12 cursor-pointer rounded-t-md px-3 text-2xl font-extrabold min-[420px]:px-5 md:px-8" data-text="tab_{{ $tab }}">{{ __("home.tab_{$tab}") }}</button>
                @endforeach
            </div>

            <div class="book">
                <div class="sheet-behind" id="sheet-last" style="transform: translate(15px, 21px)"></div>
                <div class="sheet-behind" id="sheet-back" style="transform: translate(10px, 14px)"></div>
                <div class="sheet-behind" id="sheet-middle" style="transform: translate(5px, 7px)"></div>
                <div class="sheet text-ink" id="sheet" role="tabpanel">
                    <div class="holes" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

                    <div id="number-panel">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                            <label for="number" class="narrow text-3xl font-extrabold" id="number-label">{{ __('home.label.ice') }}</label>
                            <span class="text-soft" id="digit-count"></span>
                        </div>
                        <div class="cells-container relative mt-5" dir="ltr">
                            <div class="cells" id="cells" aria-hidden="true"></div>
                            <input id="number" inputmode="numeric" autocomplete="off" spellcheck="false" class="pointer-events-none absolute inset-0 h-full w-full text-[16px] opacity-0" aria-describedby="message">
                        </div>
                        <div class="mt-7 grid items-center gap-6 md:min-h-[176px] md:grid-cols-[1fr_auto]">
                            <div>
                                <p class="max-w-[46ch] text-xl font-bold leading-snug" id="message" aria-live="polite"></p>
                                <p class="mt-1 max-w-[56ch] text-soft" id="note"></p>
                                <div class="mt-1" id="official-check" hidden>
                                    <a href="https://www.ice.gov.ma" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center font-semibold underline decoration-2 underline-offset-4" data-text="official_check">{{ __('home.official_check') }}</a>
                                    <p class="max-w-[56ch] text-soft" data-text="official_hint">{{ __('home.official_hint') }}</p>
                                </div>
                                <dl class="mt-4 grid gap-2" id="bank-details"></dl>
                                <div class="mt-4 flex flex-wrap gap-x-5 gap-y-1">
                                    <x-text-button id="example-good" text="example_good" />
                                    <x-text-button id="example-bad" text="example_bad" />
                                    <x-text-button id="clear" text="clear" />
                                </div>
                            </div>
                            <div class="w-full max-w-[280px] justify-self-center md:w-[290px] md:max-w-none md:justify-self-end" id="stamp"></div>
                        </div>
                    </div>

                    <div id="tva-panel" hidden>
                        <div class="grid gap-x-14 gap-y-7 md:grid-cols-[1fr_1.15fr]">
                            <div class="grid content-start gap-5">
                                <div>
                                    <label for="amount" class="narrow block text-3xl font-extrabold" data-text="amount">{{ __('home.amount') }}</label>
                                    <div class="mt-2 flex items-baseline gap-2 border-b-2 border-ink" dir="ltr">
                                        <input id="amount" inputmode="decimal" autocomplete="off" value="1250.50" aria-describedby="amount-error" class="font-type w-full bg-transparent py-1 text-4xl font-bold outline-offset-4">
                                        <span class="font-bold">MAD</span>
                                    </div>
                                    <p class="text-pen mt-1 min-h-6 font-semibold" id="amount-error" aria-live="polite"></p>
                                </div>
                                <fieldset class="flex flex-wrap gap-2">
                                    <legend class="mb-1 font-semibold" data-text="amount_kind">{{ __('home.amount_kind') }}</legend>
                                    <x-choice name="from" value="ht" checked>HT</x-choice>
                                    <x-choice name="from" value="ttc">TTC</x-choice>
                                </fieldset>
                                <fieldset class="flex flex-wrap gap-2">
                                    <legend class="mb-1 font-semibold" data-text="rate">{{ __('home.rate') }}</legend>
                                    @foreach($tvaRates as $rate)
                                        <x-choice name="rate" :value="$rate->value" :checked="$loop->first">{{ $rate->value }} %</x-choice>
                                    @endforeach
                                </fieldset>
                            </div>
                            <div class="self-start">
                                <div class="border-2 border-ink">
                                    <div class="flex items-baseline justify-between gap-4 border-b border-ink px-4 py-3"><span class="font-semibold">Total HT</span><output class="font-type text-2xl font-bold" id="total-ht" dir="ltr"></output></div>
                                    <div class="flex items-baseline justify-between gap-4 border-b border-ink px-4 py-3"><span class="font-semibold">TVA <span id="total-rate" dir="ltr"></span></span><output class="font-type text-2xl font-bold" id="total-tva" dir="ltr"></output></div>
                                    <div class="bg-ink text-yellow-sheet flex flex-wrap items-baseline justify-between gap-x-4 px-4 py-4"><span class="font-bold">Total TTC</span><output class="font-type text-[clamp(28px,5vw,42px)] font-bold leading-none" id="total-ttc" dir="ltr"></output></div>
                                </div>
                                <p class="mt-4" id="total-words" lang="fr" dir="ltr"></p>
                            </div>
                        </div>
                        <p class="mt-6 max-w-[64ch] text-soft" data-text="tva_note">{{ __('home.tva_note') }}</p>
                    </div>

                    <div id="invoice-panel" hidden>
                        <h2 class="narrow text-3xl font-extrabold" data-text="invoice_title">{{ __('home.invoice_title') }}</h2>
                        <p class="mt-1 max-w-[64ch] text-soft" data-text="invoice_scope">{{ __('home.invoice_scope') }}</p>
                        <div class="mt-5 flex flex-wrap gap-x-10 gap-y-4">
                            <fieldset class="flex flex-wrap content-start gap-2">
                                <legend class="mb-1 font-semibold" data-text="client">{{ __('home.client') }}</legend>
                                <x-choice name="client" :value="InvoiceCondition::ClientIsBusiness->value" checked><span data-text="client_business">{{ __('home.client_business') }}</span></x-choice>
                                <x-choice name="client" value=""><span data-text="client_private">{{ __('home.client_private') }}</span></x-choice>
                            </fieldset>
                            <fieldset class="flex flex-wrap content-start gap-2">
                                <legend class="mb-1 font-semibold" data-text="sale">{{ __('home.sale') }}</legend>
                                <x-choice name="sale" :value="InvoiceCondition::TvaCharged->value" checked><span data-text="sale_taxed">{{ __('home.sale_taxed') }}</span></x-choice>
                                <x-choice name="sale" :value="InvoiceCondition::TvaExempt->value"><span data-text="sale_exempt">{{ __('home.sale_exempt') }}</span></x-choice>
                            </fieldset>
                            <fieldset class="flex flex-wrap content-start gap-2">
                                <legend class="mb-1 font-semibold" data-text="trade_register">{{ __('home.trade_register') }}</legend>
                                <x-choice name="trade_register" :value="InvoiceCondition::SellerInTradeRegister->value" checked><span data-text="yes">{{ __('home.yes') }}</span></x-choice>
                                <x-choice name="trade_register" value=""><span data-text="no">{{ __('home.no') }}</span></x-choice>
                            </fieldset>
                        </div>
                        <div class="mt-7 grid gap-x-14 gap-y-7 md:grid-cols-[1.15fr_1fr]">
                            <fieldset>
                                <legend class="mb-1 font-semibold" data-text="invoice_tick">{{ __('home.invoice_tick') }}</legend>
                                @foreach($invoiceItems as $item)
                                    <label class="flex min-h-11 cursor-pointer items-center gap-3 border-b border-(--rule) py-2 leading-snug" data-item="{{ $item['key'] }}">
                                        <input type="checkbox" value="{{ $item['key'] }}" autocomplete="off" class="size-5 shrink-0 cursor-pointer accent-ink scheme-light">
                                        <span>{{ $item['labels'][app()->getLocale()] }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                            <div class="self-start md:sticky md:top-6">
                                <p class="text-xl font-bold leading-snug" id="invoice-message" aria-live="polite"></p>
                                <p class="mt-1 text-soft" id="invoice-note"></p>
                                <ul class="mt-2" id="missing-items"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="package" class="bg-carbon text-oncarbon on-desk py-14 md:py-20">
        <div class="gutter">
            <div>
                <h2 class="narrow text-[clamp(34px,5vw,60px)] font-black leading-none text-balance" data-text="package_title">{{ __('home.package_title') }}</h2>
                <p class="mt-3 max-w-[60ch] text-[17px]" data-text="package_text">{{ __('home.package_text') }}</p>
                <div class="mt-8 grid gap-10 md:grid-cols-2">
                    <div>
                        <h3 class="text-xl font-bold" data-text="forms_title">{{ __('home.forms_title') }}</h3>
                        <x-copy-line>composer require lagrichmohamed/morocco-business-kit</x-copy-line>
                        <pre class="font-type mt-4 overflow-x-auto leading-relaxed" dir="ltr"><code>$request->validate([
    'ice' => ['required', new IceRule],
    'rib' => ['required', new RibRule],
]);</code></pre>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold" data-text="agents_title">{{ __('home.agents_title') }}</h3>
                        <p class="mt-3 max-w-[52ch]" data-text="agents_text">{{ __('home.agents_text') }}</p>
                        <div class="font-type mt-4 border-y border-oncarbon/40 py-3" dir="ltr"><p>check-ice&nbsp; 999000001000075 &nbsp;<b>✓</b></p><p>check-ice&nbsp; 999000001000172 &nbsp;<b>✓</b></p><p>check-ice&nbsp; 999000001000076 &nbsp;<b>✗</b></p></div>
                        @production
                            <p class="mt-4 font-semibold" data-text="mcp_address">{{ __('home.mcp_address') }}</p>
                            <x-copy-line>{{ route('mcp') }}</x-copy-line>
                        @endproduction
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="gutter on-desk py-8">
    <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
        <p class="max-w-[62ch]" data-text="footer">{{ __('home.footer') }}</p>
        <div class="flex flex-wrap items-center gap-x-8">
            <a class="flex min-h-11 items-center underline underline-offset-4" href="https://github.com/LagrichMohamed/morocco-business-kit/issues/new?template=feature.yml" data-text="suggest_idea">{{ __('home.suggest_idea') }}</a>
            <a class="flex min-h-11 items-center gap-2 font-bold underline underline-offset-4" href="https://github.com/LagrichMohamed/morocco-business-kit">GitHub: LagrichMohamed</a>
        </div>
    </div>
</footer>

<script type="application/json" id="page-data">@json(['texts' => $texts, 'banks' => $banks, 'invoiceItems' => $invoiceItems])</script>
</body>
</html>
