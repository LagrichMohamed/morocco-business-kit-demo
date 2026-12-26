<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use LagrichMohamed\MoroccoBusinessKit\Bank;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

class HomeController
{
    public function __invoke(): View
    {
        $locales = collect(['fr', 'en', 'ar']);

        return view('home', [
            'texts' => $locales
                ->mapWithKeys(fn (string $locale) => [$locale => trans('home', locale: $locale)]),
            'banks' => collect(Bank::cases())
                ->mapWithKeys(fn (Bank $bank) => [$bank->value => $bank->label()]),
            'tvaRates' => TvaRate::cases(),
            'invoiceItems' => collect(InvoiceItem::cases())
                ->map(fn (InvoiceItem $item) => [
                    'key' => $item->value,
                    'article' => $item->article(),
                    'condition' => $item->condition()?->value,
                    'labels' => $locales
                        ->mapWithKeys(fn (string $locale) => [$locale => $item->label($locale)])
                        ->all(),
                ]),
        ]);
    }
}
