<?php

namespace App\Http\Controllers;

use App\InvoiceField;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use LagrichMohamed\MoroccoBusinessKit\Bank;
use LagrichMohamed\MoroccoBusinessKit\IncomeTaxWithholding;
use LagrichMohamed\MoroccoBusinessKit\StampDuty;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;
use LagrichMohamed\MoroccoBusinessKit\TvaWithholding;

class HomeController
{
    public function __invoke(): View
    {
        $invoiceItems = collect(InvoiceField::all());

        $withholdings = [
            'income_tax' => $this->describe(IncomeTaxWithholding::cases()),
            'tva' => $this->describe(TvaWithholding::cases()),
        ];

        return view('home', [
            'tvaRates' => TvaRate::cases(),
            'invoiceItems' => $invoiceItems,
            'withholdings' => $withholdings,
            'pageData' => [
                'texts' => $this->locales()
                    ->mapWithKeys(fn (string $locale) => [$locale => trans('home', locale: $locale)]),
                'banks' => collect(Bank::cases())
                    ->mapWithKeys(fn (Bank $bank) => [$bank->value => $bank->label()]),
                'invoiceItems' => $invoiceItems,
                'invoiceExample' => trans('invoice.example', locale: 'fr'),
                'invoiceExampleLines' => trans('invoice.example_lines', locale: 'fr'),
                'withholdings' => $withholdings,
                'stampDuty' => ['rate' => StampDuty::Rate, 'article' => StampDuty::Article],
            ],
        ]);
    }

    /** @param array<int, IncomeTaxWithholding|TvaWithholding> $cases */
    protected function describe(array $cases): array
    {
        return array_map(fn (IncomeTaxWithholding|TvaWithholding $case) => [
            'value' => $case->value,
            'rate' => $case->rate(),
            'article' => $case->article(),
            'labels' => $this->locales()
                ->mapWithKeys(fn (string $locale) => [$locale => $case->label($locale)])
                ->all(),
        ], $cases);
    }

    /** @return Collection<int, string> */
    protected function locales(): Collection
    {
        return collect(['fr', 'en', 'ar']);
    }
}
