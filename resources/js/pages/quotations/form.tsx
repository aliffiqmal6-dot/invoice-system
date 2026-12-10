import { DocumentForm, type DocumentFormProps } from '@/components/document-form';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';

export default function Form(props: Omit<DocumentFormProps, 'type'>) {
    const t = useT();
    return (
        <AppLayout title={t('Quotations')}>
            <DocumentForm type="quotation" {...props} />
        </AppLayout>
    );
}
