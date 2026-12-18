import { describe, expect, it } from 'vitest';
import { formatMoney, formatMoneyShort, parseAmount } from './money';

describe('money formatting', () => {
  it('formats dollars with cents', () => {
    expect(formatMoney(1234.5)).toBe('$1,234.50');
    expect(formatMoney(0)).toBe('$0.00');
  });

  it('drops cents for whole amounts in short form', () => {
    expect(formatMoneyShort(25)).toBe('$25');
    expect(formatMoneyShort(25.5)).toBe('$25.50');
  });

  it('parses amounts typed by donors', () => {
    expect(parseAmount('$1,000')).toBe(1000);
    expect(parseAmount(' 12.5 ')).toBe(12.5);
    expect(parseAmount('12.345')).toBeNull();
    expect(parseAmount('abc')).toBeNull();
    expect(parseAmount('0')).toBeNull();
  });
});
