import { router, usePage } from '@inertiajs/react';
import { Copy, Download, MessageCircle, Printer, Share2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { formatDateTime, whatsappNumber } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { Button, Card } from './ui';

interface Props {
    base: string; // e.g. /invoices/12
    number: string;
    typeLabel: string;
    customerName: string;
    customerPhone: string | null;
    companyName: string;
}

/**
 * Give an issued document to the client. Honest about what each option does:
 * WhatsApp opens a message with a secure link (it cannot attach the PDF by itself),
 * the share sheet hands the PDF file to another app where the device supports it.
 */
export function SharePanel({ base, number, typeLabel, customerName, customerPhone, companyName }: Props) {
    const t = useT();
    const { flash, locale } = usePage<SharedProps>().props;
    const shareLink = flash.shareLink ?? null;
    const [pdfFile, setPdfFile] = useState<File | null>(null);
    const [copied, setCopied] = useState(false);
    const [busy, setBusy] = useState(false);
    const pdfUrl = `${base}/pdf`;

    // Fetch the PDF ahead of time so the share sheet opens straight from the tap.
    useEffect(() => {
        let cancelled = false;
        fetch(pdfUrl, { credentials: 'same-origin' })
            .then((r) => (r.ok ? r.blob() : Promise.reject(r.status)))
            .then((blob) => !cancelled && setPdfFile(new File([blob], `${number}.pdf`, { type: 'application/pdf' })))
            .catch(() => setPdfFile(null));
        return () => {
            cancelled = true;
        };
    }, [pdfUrl, number]);

    const canShareFile = typeof navigator !== 'undefined' && pdfFile !== null && !!navigator.canShare?.({ files: [pdfFile] });

    const shareFile = async () => {
        if (!pdfFile) return;
        try {
            await navigator.share({ files: [pdfFile], title: `${typeLabel} ${number}`, text: `${typeLabel} ${number} · ${companyName}` });
            router.post(`${base}/delivered`, { channel: 'share' }, { preserveScroll: true, preserveState: true });
        } catch {
            // The user closed the share sheet: nothing was sent, nothing to log.
        }
    };

    const print = () => {
        window.open(pdfUrl, '_blank', 'noopener');
        router.post(`${base}/delivered`, { channel: 'print' }, { preserveScroll: true, preserveState: true });
    };

    const createLink = (channel: 'whatsapp_link' | 'copy_link') => {
        setBusy(true);
        setCopied(false);
        router.post(`${base}/share`, { channel }, { preserveScroll: true, onFinish: () => setBusy(false) });
    };

    const message = shareLink
        ? t(':greeting :customer, here is :type :number from :company. Open it here: :url', {
              greeting: t('Hello'),
              customer: customerName,
              type: typeLabel.toLowerCase(),
              number,
              company: companyName,
              url: shareLink.url,
          })
        : '';
    const wa = whatsappNumber(customerPhone);
    const waUrl = shareLink ? `https://wa.me/${wa ?? ''}?text=${encodeURIComponent(message)}` : '';

    const copy = async () => {
        if (!shareLink) return;
        try {
            await navigator.clipboard.writeText(shareLink.url);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };

    return (
        <Card title={t('Send to client')}>
            <div className="grid gap-2 sm:grid-cols-2">
                <a
                    href={`${pdfUrl}?download=1`}
                    className="inline-flex min-h-12 items-center justify-center gap-2 rounded-md bg-brand px-5 font-bold text-on-brand hover:bg-brand-strong"
                >
                    <Download aria-hidden className="size-5" />
                    {t('Download PDF')}
                </a>
                <Button onClick={print}>
                    <Printer aria-hidden className="size-5" />
                    {t('Print')}
                </Button>
                {canShareFile && (
                    <Button onClick={shareFile}>
                        <Share2 aria-hidden className="size-5" />
                        {t('Share PDF')}
                    </Button>
                )}
                <Button onClick={() => createLink('whatsapp_link')} disabled={busy}>
                    <MessageCircle aria-hidden className="size-5" />
                    {t('WhatsApp link')}
                </Button>
                <Button onClick={() => createLink('copy_link')} disabled={busy}>
                    <Copy aria-hidden className="size-5" />
                    {t('Create link')}
                </Button>
            </div>

            {shareLink && (
                <div className="flex flex-col gap-3 rounded-md border border-line bg-bg p-4" aria-live="polite">
                    <p className="text-sm font-bold">{t('Secure link created')}</p>
                    <p className="text-[13px] break-all text-muted">{shareLink.url}</p>
                    <p className="text-[13px] text-muted">{t('Expires :date. You can revoke it below at any time.', { date: formatDateTime(shareLink.expiresAt, locale) })}</p>
                    <div className="flex flex-wrap gap-2">
                        {shareLink.channel === 'whatsapp_link' && (
                            <a
                                href={waUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex min-h-12 items-center gap-2 rounded-md bg-ok px-5 font-bold text-white"
                            >
                                <MessageCircle aria-hidden className="size-5" />
                                {wa ? t('Open WhatsApp to :name', { name: customerName }) : t('Open WhatsApp')}
                            </a>
                        )}
                        <Button onClick={copy}>
                            <Copy aria-hidden className="size-5" />
                            {copied ? t('Copied') : t('Copy link')}
                        </Button>
                    </div>
                    {shareLink.channel === 'whatsapp_link' && (
                        <p className="text-[13px] text-muted">{t('WhatsApp sends the message with the link. The PDF is not attached automatically.')}</p>
                    )}
                </div>
            )}
        </Card>
    );
}
