const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

/**
 * Format an ISO date string as a short relative time (e.g. "5 mnt lalu").
 */
export function timeAgo(value) {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const seconds = Math.floor((Date.now() - date.getTime()) / 1000);

    if (seconds < 60) {
        return 'baru saja';
    }

    const minutes = Math.floor(seconds / 60);

    if (minutes < 60) {
        return `${minutes} mnt lalu`;
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        return `${hours} jam lalu`;
    }

    const days = Math.floor(hours / 24);

    if (days < 7) {
        return `${days} hari lalu`;
    }

    if (days < 30) {
        return `${Math.floor(days / 7)} mgg lalu`;
    }

    return dateFormatter.format(date);
}

/**
 * Format an ISO date string as a long Indonesian date.
 */
export function formatDate(value, withTime = false) {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return (withTime ? dateTimeFormatter : dateFormatter).format(date);
}

/**
 * Compact a number for counters (e.g. 1200 -> "1,2 rb").
 */
export function compactNumber(value) {
    const number = Number(value ?? 0);

    if (number < 1000) {
        return String(number);
    }

    if (number < 1000000) {
        return `${(number / 1000).toFixed(1).replace('.', ',').replace(',0', '')} rb`;
    }

    return `${(number / 1000000).toFixed(1).replace('.', ',').replace(',0', '')} jt`;
}
