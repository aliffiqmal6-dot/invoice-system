import { usePage } from '@inertiajs/react';
import type { SharedProps } from '@/types';

/**
 * Labels are written in English in code and translated from lang/{locale}.json.
 * A missing translation falls back to the English text. ":name" placeholders are replaced.
 */
export function useT() {
    const { translations } = usePage<SharedProps>().props;

    return (key: string, replace: Record<string, string | number> = {}) => {
        let text = translations?.[key] ?? key;
        for (const [name, value] of Object.entries(replace)) {
            text = text.replaceAll(`:${name}`, String(value));
        }
        return text;
    };
}
