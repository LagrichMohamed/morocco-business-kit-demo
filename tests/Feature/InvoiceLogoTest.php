<?php

use Illuminate\Support\Facades\Process;

function logoSteps(string $page): array
{
    static $steps = null;

    return $steps ??= json_decode(
        Process::path(base_path())->input($page)->run(['node', 'tests/js/logo-in-page.js'])->throw()->output(),
        associative: true,
        flags: JSON_THROW_ON_ERROR,
    );
}

beforeEach(function () {
    $this->steps = logoSteps($this->get('/')->content());
});

it('shows a chosen logo in the form and prints it above the seller', function () {
    expect($this->steps['start'])
        ->toMatchArray(['preview' => null, 'button' => 'Choisir une image', 'canRemove' => false, 'canClear' => false, 'logo' => null])
        ->aboveSeller->toBe(['h2', 'dl']);

    expect($this->steps['chosen'])
        ->toMatchArray(['preview' => 'blob:one.png', 'button' => 'Changer', 'canRemove' => true, 'canClear' => true, 'error' => ''])
        ->aboveSeller->toBe(['paper-logo', 'h2', 'dl'])
        ->logo->toContain('src="blob:one.png"', 'alt=""');

    expect($this->steps['changed'])->toMatchArray(['preview' => 'blob:two.png', 'error' => ''])
        ->logo->toContain('src="blob:two.png"');
});

it('keeps the logo when the next file is not an image, and says why', function () {
    expect($this->steps['unreadable'])
        ->toMatchArray(['preview' => 'blob:one.png', 'error' => 'Cette image ne s’ouvre pas. Choisissez un fichier PNG, JPG ou SVG.'])
        ->logo->toContain('src="blob:one.png"');
});

it('prints the same paper as before once the logo is gone', function (string $step) {
    expect($this->steps[$step])
        ->toMatchArray(['preview' => null, 'canRemove' => false, 'canClear' => false, 'logo' => null])
        ->paper->toBe($this->steps['start']['paper']);
})->with(['removed', 'cleared']);

it('goes back to the logo button after removing the logo', function () {
    expect($this->steps['removed']['focus'])->toBe('invoice-logo');
});

it('never puts a logo on the example', function () {
    expect($this->steps['example']['logo'])->toBeNull()
        ->and($this->steps['exampleAgain'])->toMatchArray(['preview' => null, 'logo' => null])
        ->and($this->steps['exampleAgain']['paper'])->toBe($this->steps['example']['paper']);
});

it('still prints a complete invoice when a file could not be opened as a logo', function () {
    expect($this->steps['printed'])->toBe(1);
});
