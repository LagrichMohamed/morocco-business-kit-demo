<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use LagrichMohamed\MoroccoBusinessKit\Bank;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

class HomeController
{
    public function __invoke(): View
    {
        return view('home', [
            'texts' => collect(['fr', 'en', 'ar'])
                ->mapWithKeys(fn (string $locale) => [$locale => trans('home', locale: $locale)]),
            'banks' => collect(Bank::cases())
                ->mapWithKeys(fn (Bank $bank) => [$bank->value => $bank->label()]),
            'tvaRates' => TvaRate::cases(),
        ]);
    }
}
