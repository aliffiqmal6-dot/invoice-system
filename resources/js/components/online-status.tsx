import { useEffect, useState } from 'react';
import { useT } from '@/lib/i18n';
import { Badge } from './ui';

export function useOnline() {
    const [online, setOnline] = useState(typeof navigator === 'undefined' ? true : navigator.onLine);

    useEffect(() => {
        const update = () => setOnline(navigator.onLine);
        window.addEventListener('online', update);
        window.addEventListener('offline', update);
        return () => {
            window.removeEventListener('online', update);
            window.removeEventListener('offline', update);
        };
    }, []);

    return online;
}

export function OnlineBadge() {
    const t = useT();
    const online = useOnline();
    return <Badge tone={online ? 'ok' : 'bad'}>{online ? t('Online') : t('Offline')}</Badge>;
}

/** Financial writes need the network: say so plainly when it is gone. */
export function OfflineBanner() {
    const t = useT();
    const online = useOnline();
    if (online) return null;

    return (
        <div role="alert" className="bg-bad px-4 py-2 text-center text-sm font-semibold text-white">
            {t('You are offline. Changes cannot be saved until the connection returns.')}
        </div>
    );
}
