<?php

use App\Support\BusinessMath;
use Brick\Math\Exception\NumberFormatException;

test('money values are rounded to two decimals with half up', function () {
    expect(BusinessMath::roundMoney('10'))->toBe('10.00')
        ->and(BusinessMath::roundMoney('10.004'))->toBe('10.00')
        ->and(BusinessMath::roundMoney('10.005'))->toBe('10.01')
        ->and(BusinessMath::roundMoney('0.005'))->toBe('0.01');
});

test('quantity values are rounded to three decimals with half up', function () {
    expect(BusinessMath::roundQuantity('1'))->toBe('1.000')
        ->and(BusinessMath::roundQuantity('1.2344'))->toBe('1.234')
        ->and(BusinessMath::roundQuantity('1.2345'))->toBe('1.235');
});

test('line net is quantity multiplied by unit price then rounded to money scale', function () {
    expect(BusinessMath::lineNet('1', '10.00'))->toBe('10.00')
        ->and(BusinessMath::lineNet('1.234', '10.00'))->toBe('12.34')
        ->and(BusinessMath::lineNet('1', '0.005'))->toBe('0.01')
        ->and(BusinessMath::lineNet('123456.789', '9876.54'))->toBe('1219325914.83');
});

test('order total sums already rounded line net values then rounds to money scale', function () {
    $lineNets = [
        BusinessMath::lineNet('1', '0.005'),
        BusinessMath::lineNet('1', '0.005'),
        BusinessMath::lineNet('1.234', '10.00'),
    ];

    expect($lineNets)->toBe(['0.01', '0.01', '12.34'])
        ->and(BusinessMath::orderTotal($lineNets))->toBe('12.36');
});

test('order total from lines rounds each repeated line before summing', function () {
    $lines = [
        ['quantity' => '1.333', 'unit_price' => '2.555'],
        ['quantity' => '1.333', 'unit_price' => '2.555'],
        ['quantity' => '1.333', 'unit_price' => '2.555'],
    ];

    expect(BusinessMath::orderTotalFromLines($lines))->toBe('10.23');
});

test('invalid decimal strings are rejected by the deterministic decimal parser', function () {
    expect(fn () => BusinessMath::roundMoney('10,50'))
        ->toThrow(NumberFormatException::class);
});
