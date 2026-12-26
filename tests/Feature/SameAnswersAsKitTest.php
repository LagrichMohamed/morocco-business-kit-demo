<?php

use App\InvoiceField;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Process;
use LagrichMohamed\MoroccoBusinessKit\Dirhams;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidInvoiceLine;
use LagrichMohamed\MoroccoBusinessKit\Ice;
use LagrichMohamed\MoroccoBusinessKit\IncomeTaxWithholding;
use LagrichMohamed\MoroccoBusinessKit\InvoiceCheck;
use LagrichMohamed\MoroccoBusinessKit\InvoiceTotals;
use LagrichMohamed\MoroccoBusinessKit\Rib;
use LagrichMohamed\MoroccoBusinessKit\StampDuty;
use LagrichMohamed\MoroccoBusinessKit\Tva;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;
use LagrichMohamed\MoroccoBusinessKit\TvaWithholding;
use LagrichMohamed\MoroccoBusinessKit\Withholding;

function answersInBrowser(array $examples): array
{
    $output = Process::path(base_path())
        ->input(json_encode($examples))
        ->run(['node', 'tests/js/answers.js'])
        ->throw()
        ->output();

    return json_decode($output, associative: true, flags: JSON_THROW_ON_ERROR);
}

function totalsInKit(string $method, string $amount, TvaRate $rate): ?array
{
    try {
        $tva = Tva::$method($amount, $rate);
    } catch (InvalidAmount) {
        return null;
    }

    return array_map(inCentimes(...), [$tva->ht, $tva->tva, $tva->ttc]);
}

function inCentimes(string $dirhams): int
{
    return (int) str_replace('.', '', $dirhams);
}

function withheldInKit(string $amount, TvaRate $rate, ?IncomeTaxWithholding $incomeTax, ?TvaWithholding $tva): ?array
{
    try {
        $payment = Withholding::for(Tva::fromHt($amount, $rate), incomeTax: $incomeTax, tva: $tva);
    } catch (InvalidAmount) {
        return null;
    }

    return array_map(inCentimes(...), [$payment->incomeTax, $payment->tva, $payment->netToPay]);
}

function stampDutyInKit(string $amount): ?int
{
    try {
        return inCentimes(StampDuty::forCash($amount));
    } catch (InvalidAmount) {
        return null;
    }
}

function invoiceTotalsInKit(array $lines): ?array
{
    try {
        $totals = InvoiceTotals::for($lines);
    } catch (InvalidAmount|InvalidInvoiceLine) {
        return null;
    }

    return [
        'ht' => inCentimes($totals->ht),
        'tva' => inCentimes($totals->tva),
        'ttc' => inCentimes($totals->ttc),
        'lines' => array_map(inCentimes(...), $totals->lines),
        'rates' => array_map(
            fn (array $amounts) => [$amounts['rate'], inCentimes($amounts['ht']), inCentimes($amounts['tva'])],
            $totals->rates,
        ),
    ];
}

function missingInKit(array $invoice): array
{
    $check = InvoiceCheck::for(
        [...$invoice['values'], 'lines' => $invoice['lines'], 'tva' => '0.00'],
        clientIsBusiness: in_array('client_is_business', $invoice['conditions']),
        tvaExempt: in_array('tva_exempt', $invoice['conditions']),
        sellerInTradeRegister: in_array('seller_in_trade_register', $invoice['conditions']),
    );

    return array_column($check->missing(), 'value');
}

function wordsInKit(string $amount): ?string
{
    try {
        return Dirhams::inWords($amount);
    } catch (InvalidAmount) {
        return null;
    }
}

function firstDifferences(array $examples, array $inBrowser, array $inKit): array
{
    $differences = array_filter(
        array_map(null, $examples, $inBrowser, $inKit),
        fn (array $answers) => $answers[1] !== $answers[2],
    );

    return array_map(
        fn (array $answers) => vsprintf('%s: browser %s, kit %s', array_map(json_encode(...), $answers)),
        array_slice($differences, 0, 5),
    );
}

it('gives the same answers in the browser as the installed kit', function () {
    $everyKey = array_map(fn (int $key) => sprintf('%02d', $key), range(0, 99));

    $ices = [
        ...array_map(fn (string $key) => "9990000010000{$key}", $everyKey),
        ...array_map(fn (string $key) => "9990000900000{$key}", $everyKey),
        '012345678000016', '000000000000097', '999 000 001 0000 75', '999.000.001-0000-75',
        "999\u{00A0}000001000075", '99900000100007', '9990000010000750', '99900000100007A', '٩٩٩٠٠٠٠٠١٠٠٠٠٧٥', '',
    ];

    $ribs = [
        ...array_map(fn (string $key) => "0077800001234567890123{$key}", $everyKey),
        '011780000123456789012386', '999780000123456789012341', '007 780 0001234567890123 96',
        '00778000012345678901239', '0077800001234567890123960', '00778000012345678901239A', '',
    ];

    $amounts = [
        ...array_map(strval(...), range(0, 1100)),
        ...array_map(fn (int $centimes) => sprintf('7.%02d', $centimes), range(0, 99)),
        '0.01', '0.02', '0.05', '33.33', '99.99', '1250.5', '1290.50', '80000', '200000', '380200', '1000000', '1500000',
        '80000000', '200000000.05', '1000000000', '999999999999.99',
        '1234567890123', '-1', '1.234', '1e3', '1.', 'abc', '',
    ];

    $withholdings = [];

    foreach ([null, ...IncomeTaxWithholding::cases()] as $incomeTax) {
        foreach ([null, ...TvaWithholding::cases()] as $tva) {
            $withholdings[] = [$incomeTax, $tva];
        }
    }

    $quantities = ['0', '1', '3', '0.5', '0.499', '1.005', '2.75', '12', '999.999', '1000000', '999999999999', '1.0001', '-1', ''];
    $prices = ['0', '0.01', '0.02', '0.05', '33.33', '99.99', '333.33', '1250.5', '999999999999.99', '1.005', 'abc', ''];
    $line = fn (string $quantity, string $price, int $rate) => ['description' => 'x', 'quantity' => $quantity, 'price' => $price, 'rate' => $rate];

    $lines = [
        [],
        array_fill(0, 3, $line('1', '0.02', 20)),
        [$line('3', '333.33', 20), $line('1.5', '99.99', 10), $line('2', '50.00', 0), $line('7', '0.07', 10)],
        ...array_map(fn (array $pair) => [$line(...$pair, rate: 20), $line('1', '0.03', 10)], Arr::crossJoin($quantities, $prices)),
    ];

    $items = InvoiceField::all();
    $values = array_fill_keys(array_column(array_filter($items, fn (array $item) => ! in_array($item['kind'], ['lines', 'calculated'])), 'key'), 'x');
    $invoices = [];

    foreach (Arr::crossJoin(['client_is_business', ''], ['tva_charged', 'tva_exempt'], ['seller_in_trade_register', '']) as $conditions) {
        $invoices[] = ['conditions' => $conditions, 'values' => $values, 'lines' => $lines[1]];
        $invoices[] = ['conditions' => $conditions, 'values' => array_fill_keys(array_keys($values), " \u{A0}"), 'lines' => [$line('1', '', 20)]];
    }

    $inBrowser = answersInBrowser([
        'ices' => $ices,
        'ribs' => $ribs,
        'amounts' => $amounts,
        'rates' => array_column(TvaRate::cases(), 'value'),
        'withholdings' => array_map(fn (array $pair) => [$pair[0]?->rate() ?? 0, $pair[1]?->rate() ?? 0], $withholdings),
        'stampDutyRate' => StampDuty::Rate,
        'lines' => $lines,
        'items' => $items,
        'invoices' => $invoices,
    ]);

    $inKit = [
        'ices' => array_map(fn (string $ice) => Ice::tryFrom($ice) !== null, $ices),
        'ribs' => array_map(fn (string $rib) => Rib::tryFrom($rib)?->iban(), $ribs),
        'words' => array_map(wordsInKit(...), $amounts),
        'tva' => array_map(
            fn (string $amount) => array_map(fn (TvaRate $rate) => [
                totalsInKit('fromHt', $amount, $rate),
                totalsInKit('fromTtc', $amount, $rate),
            ], TvaRate::cases()),
            $amounts,
        ),
        'withholding' => array_map(
            fn (string $amount) => array_map(
                fn (TvaRate $rate) => array_map(fn (array $pair) => withheldInKit($amount, $rate, ...$pair), $withholdings),
                TvaRate::cases(),
            ),
            $amounts,
        ),
        'stampDuty' => array_map(stampDutyInKit(...), $amounts),
        'invoiceTotals' => array_map(invoiceTotalsInKit(...), $lines),
        'missing' => array_map(missingInKit(...), $invoices),
    ];

    expect(firstDifferences($ices, $inBrowser['ices'], $inKit['ices']))->toBe([])
        ->and(firstDifferences($ribs, $inBrowser['ribs'], $inKit['ribs']))->toBe([])
        ->and(firstDifferences($amounts, $inBrowser['words'], $inKit['words']))->toBe([])
        ->and(firstDifferences($amounts, $inBrowser['tva'], $inKit['tva']))->toBe([])
        ->and(firstDifferences($amounts, $inBrowser['withholding'], $inKit['withholding']))->toBe([])
        ->and(firstDifferences($amounts, $inBrowser['stampDuty'], $inKit['stampDuty']))->toBe([])
        ->and(firstDifferences($lines, $inBrowser['invoiceTotals'], $inKit['invoiceTotals']))->toBe([])
        ->and(firstDifferences($invoices, $inBrowser['missing'], $inKit['missing']))->toBe([]);
});
