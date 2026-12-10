import { DocumentIndex } from '@/components/document-index';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';
import type { ComponentProps } from 'react';

export default function Index(props: Omit<ComponentProps<typeof DocumentIndex>, 'type'>) {
    const t = useT();
    return (
        <AppLayout title={t('Quotations')}>
            <DocumentIndex type="quotation" {...props} />
        </AppLayout>
    );
}
