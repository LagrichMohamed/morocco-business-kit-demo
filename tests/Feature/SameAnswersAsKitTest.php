<?php

use Illuminate\Support\Facades\Process;
use LagrichMohamed\MoroccoBusinessKit\Dirhams;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidDirhamsAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaAmount;
use LagrichMohamed\MoroccoBusinessKit\Ice;
use LagrichMohamed\MoroccoBusinessKit\Rib;
use LagrichMohamed\MoroccoBusinessKit\Tva;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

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
    } catch (InvalidTvaAmount) {
        return null;
    }

    return array_map(
        fn (string $dirhams) => (int) str_replace('.', '', $dirhams),
        [$tva->ht, $tva->tva, $tva->ttc],
    );
}

function wordsInKit(string $amount): ?string
{
    try {
        return Dirhams::inWords($amount);
    } catch (InvalidDirhamsAmount) {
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
        '80000000', '200000000.05', '1000000000', '999999999999.99', '1000000000000', '9999999999999.99',
        '12345678901234', '-1', '1.234', '1e3', '1.', 'abc', '',
    ];

    $inBrowser = answersInBrowser([
        'ices' => $ices,
        'ribs' => $ribs,
        'amounts' => $amounts,
        'rates' => array_column(TvaRate::cases(), 'value'),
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
    ];

    expect(firstDifferences($ices, $inBrowser['ices'], $inKit['ices']))->toBe([])
        ->and(firstDifferences($ribs, $inBrowser['ribs'], $inKit['ribs']))->toBe([])
        ->and(firstDifferences($amounts, $inBrowser['words'], $inKit['words']))->toBe([])
        ->and(firstDifferences($amounts, $inBrowser['tva'], $inKit['tva']))->toBe([]);
});
