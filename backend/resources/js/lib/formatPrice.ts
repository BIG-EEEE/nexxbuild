import { type PricingCurrency } from '@/types/models';

/**
 * GHS uses the "GHS" ISO code rather than the ₵ (Cedi) symbol — that glyph
 * is missing from most fonts and silently falls back to a different
 * typeface mid-string, breaking layout. USD/EUR/GBP symbols are safe: they're
 * in every font's basic Latin/Latin-1 range.
 */
const SYMBOLS: Record<PricingCurrency, string> = {
    GHS: 'GHS ',
    USD: '$',
    EUR: '€',
    GBP: '£',
};

export function formatPrice(amount: string, currency: PricingCurrency): string {
    const n = Number(amount);
    const formatted = Number.isInteger(n)
        ? n.toLocaleString()
        : n.toLocaleString(undefined, { minimumFractionDigits: 2 });
    return `${SYMBOLS[currency]}${formatted}`;
}
