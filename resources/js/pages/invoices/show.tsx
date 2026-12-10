import { DocumentShow, type DocumentDetail } from '@/components/document-show';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';

export default function Show({ document, company }: { document: DocumentDetail; company: { name: string } }) {
    const t = useT();
    return (
        <AppLayout title={document.number ?? t('Draft')}>
            <DocumentShow document={document} company={company} />
        </AppLayout>
    );
}
