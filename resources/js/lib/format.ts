/**
 * Formatos de la clínica: soles (S/), fechas dd/mm/aaaa y horas de 24 h,
 * siempre en la zona horaria de Lima.
 */
const TIME_ZONE = 'America/Lima';

const moneyFormatter = new Intl.NumberFormat('es-PE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/** 1234.5 → "S/ 1,234.50" */
export function formatMoney(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') return '—';
    const amount = typeof value === 'string' ? Number(value) : value;
    if (Number.isNaN(amount)) return '—';
    return `S/ ${moneyFormatter.format(amount)}`;
}

/** Convierte "2026-12-05" (fecha sin hora) o un ISO con hora en Date. */
function toDate(value: string | Date): Date {
    if (value instanceof Date) return value;
    // Una fecha sola (Y-m-d) se interpreta como mediodía en Lima para no cambiar de día.
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return new Date(`${value}T12:00:00-05:00`);
    return new Date(value);
}

function parts(value: string | Date, options: Intl.DateTimeFormatOptions) {
    const formatter = new Intl.DateTimeFormat('es-PE', { timeZone: TIME_ZONE, ...options });
    return Object.fromEntries(formatter.formatToParts(toDate(value)).map((p) => [p.type, p.value]));
}

/** "2026-12-05" → "05/12/2026" */
export function formatDate(value: string | Date | null | undefined): string {
    if (!value) return '—';
    const p = parts(value, { day: '2-digit', month: '2-digit', year: 'numeric' });
    return `${p.day}/${p.month}/${p.year}`;
}

/** ISO → "14:05" */
export function formatTime(value: string | Date | null | undefined): string {
    if (!value) return '—';
    const p = parts(value, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
    return `${p.hour}:${p.minute}`;
}

/** ISO → "05/12/2026 14:05" */
export function formatDateTime(value: string | Date | null | undefined): string {
    if (!value) return '—';
    return `${formatDate(value)} ${formatTime(value)}`;
}

/** "Viernes" a partir de "2026-12-05". */
export function formatWeekday(value: string | Date): string {
    const p = parts(value, { weekday: 'long' });
    return p.weekday.charAt(0).toUpperCase() + p.weekday.slice(1);
}

/** Fecha de hoy en Lima como "YYYY-MM-DD" (para inputs type=date). */
export function todayIso(): string {
    const p = parts(new Date(), { year: 'numeric', month: '2-digit', day: '2-digit' });
    return `${p.year}-${p.month}-${p.day}`;
}

/** Montos guardados en céntimos: 12050 → "S/ 120.50" */
export function formatCents(cents: number | null | undefined): string {
    if (cents === null || cents === undefined) return '—';
    return formatMoney(cents / 100);
}
