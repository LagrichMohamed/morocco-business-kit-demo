@use(LagrichMohamed\MoroccoBusinessKit\InvoiceCondition)
@use(LagrichMohamed\MoroccoBusinessKit\InvoiceItem)
@php($fields = $invoiceItems->groupBy('place'))

<h2 class="narrow text-3xl font-extrabold" data-text="invoice_title">{{ __('home.invoice_title') }}</h2>
<p class="mt-1 max-w-[64ch]" data-text="invoice_privacy">{{ __('home.invoice_privacy') }}</p>
<p class="mt-1 max-w-[64ch] text-soft" data-text="invoice_scope">{{ __('home.invoice_scope') }}</p>

<div class="mt-5 flex flex-wrap gap-x-10 gap-y-4" id="invoice-choices">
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

<div class="mt-4">
    <x-text-button id="invoice-example" text="invoice_example" />
    <x-text-button id="invoice-clear" text="clear" hidden />
</div>

<div class="mt-4 border-2 border-ink p-4 md:p-6" id="invoice" lang="fr" dir="ltr">
    <div class="grid gap-x-10 gap-y-6 md:grid-cols-2">
        <fieldset class="grid content-start gap-3">
            <legend class="mb-2 font-bold">Vendeur</legend>
            <div role="group" aria-labelledby="invoice-logo-name">
                <p class="text-[14px] text-soft" id="invoice-logo-name">Logo (facultatif)</p>
                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <img id="invoice-logo-preview" alt="" class="h-16 w-36 bg-white object-contain p-1.5" hidden>
                    <label class="has-focus-visible:outline-3 flex min-h-11 cursor-pointer items-center border-2 border-ink px-4 font-bold">
                        <input class="sr-only" type="file" id="invoice-logo" accept="image/png,image/jpeg,image/svg+xml" autocomplete="off" aria-describedby="mark-logo">
                        <span data-text="logo_choose">{{ __('home.logo_choose') }}</span>
                        <span data-text="logo_change" hidden>{{ __('home.logo_change') }}</span>
                    </label>
                    <x-text-button id="invoice-logo-remove" text="logo_remove" hidden />
                </div>
                <div aria-live="polite"><p class="mark mt-1" id="mark-logo" dir="auto"></p></div>
            </div>
            @foreach($fields['seller'] as $item)
                <x-invoice-field :$item />
                @if($item['key'] === InvoiceItem::SellerName->value)
                    <div>
                        <label for="invoice-seller_address" class="text-[14px] text-soft">Adresse (facultatif)</label>
                        <input id="invoice-seller_address" type="text" autocomplete="off" class="invoice-input">
                    </div>
                @endif
            @endforeach
        </fieldset>
        <div class="grid content-start gap-6">
            <div class="grid content-start gap-3">
                @foreach($fields['heading'] as $item)
                    <x-invoice-field :$item />
                @endforeach
            </div>
            <fieldset class="grid content-start gap-3">
                <legend class="mb-2 font-bold">Client</legend>
                @foreach($fields['client'] as $item)
                    <x-invoice-field :$item />
                @endforeach
            </fieldset>
        </div>
    </div>

    <div class="mt-7" data-item="{{ InvoiceItem::Lines->value }}">
        <ol id="invoice-lines"></ol>
        <p class="mark" id="mark-{{ InvoiceItem::Lines->value }}" dir="auto"></p>
        <button type="button" id="add-line" class="mt-1 min-h-11 cursor-pointer font-semibold underline decoration-2 underline-offset-4" data-text="add_line">{{ __('home.add_line') }}</button>
    </div>

    <dl class="ms-auto mt-4 max-w-[420px] border-2 border-ink" id="invoice-totals"></dl>
    <p class="mt-4" id="invoice-words"></p>

    <div class="mt-5 grid gap-3">
        @foreach($fields['end'] as $item)
            <x-invoice-field :$item />
        @endforeach
    </div>
</div>

<div class="mt-6">
    <p class="text-pen min-h-8 text-xl font-bold leading-snug" id="invoice-message" aria-live="polite"></p>
    <div class="mt-1 flex flex-wrap items-center gap-x-5 gap-y-2">
        <button type="button" id="print" class="min-h-12 cursor-pointer bg-ink px-5 py-2 text-start font-bold text-(--paper)" data-text="print">{{ __('home.print') }}</button>
        <button type="button" id="print-anyway" class="min-h-12 cursor-pointer border-2 border-ink px-5 py-2 text-start font-bold" data-text="print_anyway" hidden>{{ __('home.print_anyway') }}</button>
        <p class="max-w-[46ch] text-soft" data-text="print_note">{{ __('home.print_note') }}</p>
    </div>
</div>

<template id="invoice-line">
    <li class="grid grid-cols-2 items-start gap-x-4 gap-y-2 border-b border-(--rule) py-3 md:grid-cols-[minmax(0,1fr)_80px_120px_90px_120px_44px]">
        <label class="col-span-2 md:col-span-1"><span class="block text-[14px] text-soft">Désignation</span><input name="description" type="text" autocomplete="off" class="invoice-input"></label>
        <label><span class="block text-[14px] text-soft">Quantité</span><input name="quantity" type="text" inputmode="decimal" autocomplete="off" class="invoice-input text-end"></label>
        <label><span class="block text-[14px] text-soft">Prix unitaire HT</span><input name="price" type="text" inputmode="decimal" autocomplete="off" class="invoice-input text-end"></label>
        <label data-rate><span class="block text-[14px] text-soft">TVA</span>
            <select name="rate" autocomplete="off" class="invoice-input scheme-light">
                @foreach($tvaRates as $rate)
                    <option value="{{ $rate->value }}">{{ $rate->value }} %</option>
                @endforeach
            </select>
        </label>
        <div class="text-end md:col-start-5"><span class="block text-[14px] text-soft">Total HT</span><output class="font-type flex min-h-11 items-center justify-end font-bold" data-line-total></output></div>
        <button type="button" data-remove class="col-span-2 flex min-h-11 min-w-11 cursor-pointer items-center justify-end self-end md:col-span-1 md:justify-center">
            <svg width="22" height="22" aria-hidden="true" viewBox="0 0 256 256" fill="currentColor"><path d="M208.49,191.51a12,12,0,0,1-17,17L128,145,64.49,208.49a12,12,0,0,1-17-17L111,128,47.51,64.49a12,12,0,0,1,17-17L128,111l63.51-63.52a12,12,0,0,1,17,17L145,128Z"/></svg>
        </button>
        <p class="mark col-span-full" data-line-mark dir="auto"></p>
    </li>
</template>
