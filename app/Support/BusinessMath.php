<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

final class BusinessMath
{
    public const MONEY_SCALE = 2;

    public const QUANTITY_SCALE = 3;

    public static function roundMoney(BigNumber|int|string $value): string
    {
        return self::decimal($value)
            ->toScale(self::MONEY_SCALE, RoundingMode::HalfUp)
            ->__toString();
    }

    public static function roundQuantity(BigNumber|int|string $value): string
    {
        return self::decimal($value)
            ->toScale(self::QUANTITY_SCALE, RoundingMode::HalfUp)
            ->__toString();
    }

    public static function lineNet(BigNumber|int|string $quantity, BigNumber|int|string $unitPrice): string
    {
        return self::decimal($quantity)
            ->multipliedBy(self::decimal($unitPrice))
            ->toScale(self::MONEY_SCALE, RoundingMode::HalfUp)
            ->__toString();
    }

    /**
     * @param  iterable<BigNumber|int|string>  $lineNets
     */
    public static function orderTotal(iterable $lineNets): string
    {
        $total = BigDecimal::zero();

        foreach ($lineNets as $lineNet) {
            $total = $total->plus(self::decimal($lineNet));
        }

        return $total
            ->toScale(self::MONEY_SCALE, RoundingMode::HalfUp)
            ->__toString();
    }

    /**
     * @param  iterable<array{quantity: BigNumber|int|string, unit_price: BigNumber|int|string}>  $lines
     */
    public static function orderTotalFromLines(iterable $lines): string
    {
        $lineNets = [];

        foreach ($lines as $line) {
            $lineNets[] = self::lineNet($line['quantity'], $line['unit_price']);
        }

        return self::orderTotal($lineNets);
    }

    private static function decimal(BigNumber|int|string $value): BigDecimal
    {
        return BigDecimal::of($value);
    }
}
