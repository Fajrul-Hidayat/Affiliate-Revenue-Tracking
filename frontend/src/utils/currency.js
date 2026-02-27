export const formatCurrency = (amountString) => {
    if (!amountString) return '€0.00';
    const numericValue = parseFloat(amountString);
    if (isNaN(numericValue)) return '€0.00';

    return new Intl.NumberFormat('en-IE', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(numericValue);
};

export const parseCurrency = (amountString) => {
    if (!amountString) return 0;
    const numericValue = parseFloat(amountString);
    return isNaN(numericValue) ? 0 : numericValue;
};
