<?php

namespace App\Modules\Core\Support;

use InvalidArgumentException;

/**
 * Amount stored as integer minor units for the configured currency.
 */
final readonly class Money
{
    /**
     * Create a money value from minor units.
     */
    public function __construct(
        private int $minor,
    ) {}

    /**
     * Zero amount.
     */
    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Parse a decimal amount such as "12.50" into minor units.
     */
    public static function fromDecimal(string|int|float|null $amount): self
    {
        if ($amount === null || $amount === '') {
            return self::zero();
        }

        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Money amount must be a decimal number.');
        }

        return new self((int) round((float) $amount * self::factor()));
    }

    /**
     * ISO currency code from configuration.
     */
    public static function code(): string
    {
        return (string) config('currency.code');
    }

    /**
     * Display symbol from configuration.
     */
    public static function symbol(): string
    {
        return (string) config('currency.symbol');
    }

    /**
     * Amount in integer minor units.
     */
    public function minor(): int
    {
        return $this->minor;
    }

    /**
     * Add another amount.
     */
    public function add(self $other): self
    {
        return new self($this->minor + $other->minor);
    }

    /**
     * Subtract another amount.
     */
    public function subtract(self $other): self
    {
        return new self($this->minor - $other->minor);
    }

    /**
     * Multiply by a whole quantity.
     */
    public function multiply(int $quantity): self
    {
        return new self($this->minor * $quantity);
    }

    /**
     * Take a percentage of this amount, rounded half up.
     */
    public function percent(string|int|float $percentage): self
    {
        return new self((int) round($this->minor * (float) $percentage / 100));
    }

    /**
     * The smaller of two amounts.
     */
    public function min(self $other): self
    {
        return $this->minor <= $other->minor ? $this : $other;
    }

    /**
     * Zero when this amount is negative.
     */
    public function nonNegative(): self
    {
        return $this->minor < 0 ? self::zero() : $this;
    }

    /**
     * Whether the amount is greater than zero.
     */
    public function isPositive(): bool
    {
        return $this->minor > 0;
    }

    /**
     * Proportional share of this amount, rounded half up.
     */
    public function portion(int $part, int $whole): self
    {
        if ($whole <= 0 || $part <= 0) {
            return self::zero();
        }

        return new self((int) round($this->minor * $part / $whole));
    }

    /**
     * Decimal string using the configured currency scale.
     */
    public function toDecimal(): string
    {
        return number_format($this->minor / self::factor(), self::decimals(), '.', '');
    }

    /**
     * Float amount for existing API and persistence boundaries.
     */
    public function toFloat(): float
    {
        return $this->minor / self::factor();
    }

    /**
     * Decimal string without trailing zeros, such as "12.5".
     */
    public function toTrimmedDecimal(): string
    {
        return rtrim(rtrim($this->toDecimal(), '0'), '.');
    }

    /**
     * Display string with the configured currency symbol.
     */
    public function format(): string
    {
        $decimals = max(0, (int) config('currency.display_decimals'));
        $major = $this->minor / self::factor();

        if ($decimals === 0) {
            return self::symbol().number_format((int) round($major), 0, '.', '');
        }

        return self::symbol().rtrim(rtrim(number_format($major, $decimals, '.', ''), '0'), '.');
    }

    /**
     * Stored decimal places from configuration.
     */
    private static function decimals(): int
    {
        return max(0, (int) config('currency.decimals'));
    }

    /**
     * Minor-unit factor for the configured decimal places.
     */
    private static function factor(): int
    {
        return 10 ** self::decimals();
    }
}
