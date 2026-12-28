import { usePage } from '@inertiajs/vue3';

export type CurrencyConfig = {
    symbol: string;
    display_decimals: number;
};

const fallbackCurrency: CurrencyConfig = {
    symbol: '€',
    display_decimals: 0,
};

/**
 * Shared currency display settings from the server.
 */
export function currencyConfig(): CurrencyConfig {
    const shared = usePage().props.currency;

    return {
        symbol: shared?.symbol ?? fallbackCurrency.symbol,
        display_decimals:
            shared?.display_decimals ?? fallbackCurrency.display_decimals,
    };
}

/**
 * Format a website amount with the configured symbol and display decimals.
 */
export function formatCurrencyDisplay(amount: number): string {
    const { symbol, display_decimals: displayDecimals } = currencyConfig();

    if (displayDecimals <= 0) {
        return `${symbol}${Math.round(amount)}`;
    }

    return `${symbol}${amount.toFixed(displayDecimals)}`;
}
