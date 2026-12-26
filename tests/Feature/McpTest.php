<?php

use Illuminate\Support\Facades\Log;

function callMcp(string $method, array $params = [])
{
    return test()->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => $method,
        'params' => $params,
    ]);
}

it('offers only the ICE and TVA tools', function () {
    $tools = callMcp('tools/list')->assertOk()->json('result.tools');

    expect(array_column($tools, 'name'))->toBe(['check-ice', 'calculate-tva']);
});

it('has no RIB tool', function () {
    callMcp('tools/call', [
        'name' => 'check-rib',
        'arguments' => ['rib' => '007780000123456789012396'],
    ])->assertJsonMissingPath('result.structuredContent')->assertJsonPath('error.code', -32602);
});

it('checks an ICE', function (string $ice, bool $wellFormed) {
    callMcp('tools/call', ['name' => 'check-ice', 'arguments' => ['ice' => $ice]])
        ->assertOk()
        ->assertJsonPath('result.structuredContent.well_formed', $wellFormed);
})->with([
    ['999000001000075', true],
    ['999 000 001 0000 75', true],
    ['999000001000076', false],
    ['999000090000000', false],
]);

it('calculates TVA', function () {
    callMcp('tools/call', [
        'name' => 'calculate-tva',
        'arguments' => ['amount' => '99.99', 'from' => 'ttc', 'rate' => 10],
    ])->assertOk()->assertJsonPath('result.structuredContent', [
        'ht' => '90.90',
        'tva' => '9.09',
        'ttc' => '99.99',
    ]);
});

it('does not log inputs or set cookies', function () {
    Log::spy();

    $response = callMcp('tools/call', ['name' => 'check-ice', 'arguments' => ['ice' => '999000001000076']]);

    expect($response->headers->getCookies())->toBeEmpty();
    Log::shouldNotHaveReceived('error');
    Log::shouldNotHaveReceived('log');
});

it('limits each visitor to 60 requests a minute', function () {
    foreach (range(1, 60) as $ignored) {
        callMcp('ping')->assertOk();
    }

    callMcp('ping')->assertTooManyRequests();
});

it('does not let a visitor avoid the limit with a fake address', function () {
    foreach (range(1, 60) as $number) {
        $this->withHeader('X-Forwarded-For', "203.0.113.{$number}");
        callMcp('ping')->assertOk();
    }

    $this->withHeader('X-Forwarded-For', '203.0.113.61');
    callMcp('ping')->assertTooManyRequests();
});

it('counts each visitor separately', function () {
    foreach (range(1, 60) as $ignored) {
        callMcp('ping')->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9']);
    callMcp('ping')->assertOk();
});

it('explains in words what is missing in a call', function () {
    $text = callMcp('tools/call', ['name' => 'check-ice', 'arguments' => []])->assertOk()->json('result.content.0.text');

    expect($text)->toBe('The ice field is required.');
});
