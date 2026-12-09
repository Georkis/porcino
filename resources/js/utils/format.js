export const MONEDA = 'CUP';

export function toNumber(value) {
    const n = Number(value);
    return Number.isFinite(n) ? n : 0;
}

export function formatMoney(value, withSymbol = true) {
    const n = toNumber(value);
    const formatted = n.toLocaleString('es-ES', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    return withSymbol ? `${formatted} ${MONEDA}` : formatted;
}

export function dateOnly(value) {
    if (!value) return '';
    return String(value).slice(0, 10);
}

export function formatDate(value) {
    const raw = dateOnly(value);
    if (!raw) return '—';
    const [year, month, day] = raw.split('-');
    if (!year || !month || !day) return raw;
    return `${day}/${month}/${year}`;
}

export function capitalize(text) {
    if (!text) return '';
    return text.charAt(0).toUpperCase() + text.slice(1);
}
