const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Jakarta',
});

const dayNames = [
    'Minggu',
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
];

/**
 * Format an amount of rupiah without decimals.
 */
export function formatRupiah(value: number | null | undefined): string {
    if (value === null || value === undefined || Number.isNaN(value)) {
        return rupiahFormatter.format(0);
    }

    return rupiahFormatter.format(value);
}

/**
 * Format a `Y-m-d` date. The string is parsed manually so the value is not
 * shifted by timezone conversion.
 */
export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    if (!year || !month || !day) {
        return value;
    }

    return dateFormatter.format(new Date(Date.UTC(year, month - 1, day)));
}

/**
 * Format an ISO date-time string in Jakarta time.
 */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return dateTimeFormatter.format(date);
}

/**
 * Format a `H:i` (or `H:i:s`) time using the Indonesian dot separator.
 */
export function formatTime(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    const [hours, minutes] = value.split(':');

    if (!hours || !minutes) {
        return value;
    }

    return `${hours}.${minutes}`;
}

/**
 * Get the Indonesian name of an ISO weekday number (Monday = 1).
 */
export function dayName(hari: number): string {
    return dayNames[hari % 7] ?? '-';
}

/**
 * Get today's date as a `Y-m-d` string in local time.
 */
export function todayIsoDate(): string {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}
