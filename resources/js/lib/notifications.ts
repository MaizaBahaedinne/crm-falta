import {
    Bell,
    CalendarDays,
    CreditCard,
    FileUp,
    Mail,
    UserPlus,
    Users,
    Wallet,
    Workflow,
} from '@lucide/vue';
import type { Component } from 'vue';

export interface NotificationItem {
    id: string;
    category: string;
    title: string;
    body: string | null;
    url: string | null;
    level: 'info' | 'success' | 'warning' | 'danger';
    actor: string | null;
    read: boolean;
    created_at: string | null;
}

const icons: Record<string, Component> = {
    assignments: UserPlus,
    events: CalendarDays,
    finance: Wallet,
    marketing: Mail,
    automation: Workflow,
    team: Users,
    billing: CreditCard,
    imports: FileUp,
};

export function categoryIcon(category: string): Component {
    return icons[category] ?? Bell;
}

export function levelClasses(level: string): string {
    return (
        {
            success: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
            warning: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
            danger: 'bg-destructive/10 text-destructive',
        }[level] ?? 'bg-primary/10 text-primary'
    );
}

const rtf = new Intl.RelativeTimeFormat('fr', { numeric: 'auto' });

/** « il y a 5 minutes », « hier »… */
export function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const steps: [Intl.RelativeTimeFormatUnit, number][] = [
        ['second', 60],
        ['minute', 60],
        ['hour', 24],
        ['day', 7],
        ['week', 4.35],
        ['month', 12],
        ['year', Infinity],
    ];
    let value = seconds;

    for (const [unit, size] of steps) {
        if (Math.abs(value) < size) {
            return unit === 'second' ? "à l'instant" : rtf.format(value, unit);
        }

        value = Math.round(value / size);
    }

    return '';
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]!) : '';
}

/** Appel JSON hors Inertia (cloche). */
export async function notificationsRequest<T = unknown>(
    method: 'GET' | 'POST',
    url: string,
): Promise<T | null> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
    });

    return response.ok ? ((await response.json()) as T) : null;
}
