import { Link, router, usePage } from '@inertiajs/react';
import { Copy, Eye, FileCheck2, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { formatDate, formatDateTime } from '@/lib/format';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { StatusBadge } from './data';
import { Dialog } from './dialog';
import { SharePanel } from './share-panel';
import { Button, Card, Field, Input, PageHeader, Textarea } from './ui';

export interface DocumentDetail {
    id: number;
    type: 'quotation' | 'invoice';
    number: string | null;
    status: string;
    rawStatus: string;
    overdue: boolean;
    issueDate: string | null;
    validUntil?: string | null;
    dueDate?: string | null;
    customer: { id: number; name: string; email: string | null; phone: string | null };
    event: { date: string | null; time: string | null; venue: string | null; duration: string | null; bookingReference: string | null };
    items: { description: string; details: string | null; quantity: string; unit: string | null; unitPrice: string; amount: string }[];
    totals: { subtotal: string; discount: string | null; discountLabel: string | null; tax: string; total: string };
    notes: string | null;
    issuedAt: string | null;
    issuedBy: string | null;
    snapshot: { version: number; template: string; sha256: string } | null;
    revision: number;
    versions: { version: number; createdAt: string; reason: string | null; total: string }[];
    links: { id: number; expiresAt: string; revoked: boolean; usable: boolean; views: number; lastViewedAt: string | null }[];
    deliveries: { channel: string; status: string; at: string; by: string | null }[];
    acceptance?: { at: string; method: string; name: string | null; note: string | null } | null;
    rejection?: { at: string; reason: string } | null;
    invoice?: { id: number; number: string | null } | null;
    quotation?: { id: number; number: string | null } | null;
    installments?: { label: string; dueDate: string | null; amount: string }[];
    balance?: string;
    void?: { at: string; reason: string } | null;
    can: { update: boolean; issue: boolean; send: boolean; duplicate: boolean; revise: boolean; respond?: boolean; convert?: boolean; void?: boolean };
}

type DialogKind = 'issue' | 'delete' | 'accept' | 'reject' | 'void' | null;

export function DocumentShow({ document: doc, company }: { document: DocumentDetail; company: { name: string } }) {
    const t = useT();
    const { locale } = usePage<SharedProps>().props;
    const isInvoice = doc.type === 'invoice';
    const base = `/${isInvoice ? 'invoices' : 'quotations'}/${doc.id}`;
    const typeLabel = isInvoice ? t('Invoice') : t('Quotation');
    const [dialog, setDialog] = useState<DialogKind>(null);
    const [text, setText] = useState('');
    const [busy, setBusy] = useState(false);

    const post = (url: string, data: Record<string, string> = {}, method: 'post' | 'delete' = 'post') => {
        setBusy(true);
        const options = { preserveScroll: true, onFinish: () => setBusy(false), onSuccess: () => setDialog(null) };
        if (method === 'delete') router.delete(url, options);
        else router.post(url, data, options);
    };

    const open = (kind: DialogKind) => {
        setText('');
        setDialog(kind);
    };

    return (
        <>
            <PageHeader
                eyebrow={typeLabel}
                title={doc.number ?? t('Draft')}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {doc.revision > 1 && <span className="text-sm font-bold text-muted">{t('Revision :rev', { rev: doc.revision })}</span>}
                        <StatusBadge status={doc.status} overdue={doc.overdue} />
                        {doc.can.revise && (
                            <Link
                                href={`${base}/revise`}
                                className="inline-flex min-h-11 items-center gap-2 rounded-md border border-line-strong bg-panel px-4 font-bold hover:bg-panel-2"
                            >
                                <Pencil aria-hidden className="size-5" />
                                {t('Edit (revise)')}
                            </Link>
                        )}
                    </div>
                }
            />

            {doc.rawStatus === 'draft' && (
                <Card>
                    <p className="text-sm">
                        {t('This is a draft. It has no number yet and cannot be sent. Issue it to give it a number and lock its content.')}
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {doc.can.issue && (
                            <Button variant="primary" onClick={() => open('issue')}>
                                <FileCheck2 aria-hidden className="size-5" />
                                {t('Issue')}
                            </Button>
                        )}
                        {doc.can.update && (
                            <Link href={`${base}/edit`} className="inline-flex min-h-12 items-center gap-2 rounded-md border border-line-strong bg-panel px-5 font-bold">
                                <Pencil aria-hidden className="size-5" />
                                {t('Edit')}
                            </Link>
                        )}
                        <a
                            href={`${base}/pdf`}
                            target="_blank"
                            rel="noopener"
                            className="inline-flex min-h-12 items-center gap-2 rounded-md border border-line-strong bg-panel px-5 font-bold"
                        >
                            <Eye aria-hidden className="size-5" />
                            {t('Preview PDF')}
                        </a>
                        {doc.can.update && (
                            <Button variant="danger" onClick={() => open('delete')}>
                                <Trash2 aria-hidden className="size-5" />
                                {t('Delete draft')}
                            </Button>
                        )}
                    </div>
                </Card>
            )}

            {doc.void && (
                <p role="status" className="rounded-md border border-bad bg-panel p-4 text-sm font-semibold text-bad">
                    {t('Voided on :date. Reason: :reason', { date: formatDateTime(doc.void.at, locale), reason: doc.void.reason })}
                </p>
            )}
            {doc.status === 'expired' && (
                <p role="status" className="rounded-md border border-warn bg-panel p-4 text-sm font-semibold text-warn">
                    {t('This quotation passed its validity date. Duplicate it to send a new one.')}
                </p>
            )}

            <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
                <div className="flex min-w-0 grow flex-col gap-4">
                    {doc.can.send && (
                        <SharePanel
                            base={base}
                            number={doc.number ?? ''}
                            typeLabel={typeLabel}
                            customerName={doc.customer.name}
                            customerPhone={doc.customer.phone}
                            companyName={company.name}
                        />
                    )}

                    {doc.type === 'quotation' && (doc.can.respond || doc.can.convert || doc.acceptance || doc.rejection || doc.invoice) && (
                        <Card title={t('Client response')}>
                            {doc.acceptance && (
                                <p className="text-sm">
                                    <strong className="text-ok">{t('Accepted')}</strong> · {formatDateTime(doc.acceptance.at, locale)} ·{' '}
                                    {doc.acceptance.method === 'client_link'
                                        ? t('by :name through the client link', { name: doc.acceptance.name ?? '' })
                                        : t('recorded by staff: :note', { note: doc.acceptance.note ?? '' })}
                                </p>
                            )}
                            {doc.rejection && (
                                <p className="text-sm">
                                    <strong className="text-bad">{t('Rejected')}</strong> · {formatDateTime(doc.rejection.at, locale)} · {doc.rejection.reason}
                                </p>
                            )}
                            <div className="flex flex-wrap gap-2">
                                {doc.can.respond && (
                                    <>
                                        <Button onClick={() => open('accept')}>{t('Mark accepted')}</Button>
                                        <Button variant="danger" onClick={() => open('reject')}>
                                            {t('Mark rejected')}
                                        </Button>
                                    </>
                                )}
                                {doc.invoice ? (
                                    <Link href={`/invoices/${doc.invoice.id}`} className="inline-flex min-h-12 items-center rounded-md bg-brand px-5 font-bold text-on-brand">
                                        {t('Open invoice :number', { number: doc.invoice.number ?? t('Draft') })}
                                    </Link>
                                ) : (
                                    doc.can.convert && (
                                        <Button variant="primary" disabled={busy} onClick={() => post(`${base}/convert`)}>
                                            {t('Convert to invoice')}
                                        </Button>
                                    )
                                )}
                            </div>
                        </Card>
                    )}

                    <Card>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="flex flex-col gap-1">
                                <span className="text-[11px] font-bold tracking-[1.6px] text-muted uppercase">{t('Customer')}</span>
                                <Link href={`/customers/${doc.customer.id}`} className="font-bold text-brand">
                                    {doc.customer.name}
                                </Link>
                                <span className="text-[13px] text-muted">{[doc.customer.phone, doc.customer.email].filter(Boolean).join(' · ')}</span>
                            </div>
                            <div className="flex flex-col gap-1">
                                <span className="text-[11px] font-bold tracking-[1.6px] text-muted uppercase">{t('Event')}</span>
                                <span className="font-bold">
                                    {formatDate(doc.event.date, locale)}
                                    {doc.event.time ? ` · ${doc.event.time}` : ''}
                                </span>
                                <span className="text-[13px] text-muted">{[doc.event.venue, doc.event.duration].filter(Boolean).join(' · ') || '-'}</span>
                            </div>
                            <div className="flex flex-col gap-1">
                                <span className="text-[11px] font-bold tracking-[1.6px] text-muted uppercase">{t('Dates')}</span>
                                <span className="text-sm">
                                    {t('Issued')}: {formatDate(doc.issueDate, locale)}
                                </span>
                                <span className="text-sm">
                                    {isInvoice ? t('Due') : t('Valid until')}: {formatDate(isInvoice ? doc.dueDate : doc.validUntil, locale)}
                                </span>
                                {doc.quotation && (
                                    <Link href={`/quotations/${doc.quotation.id}`} className="text-[13px] font-bold text-brand">
                                        {t('From quotation :number', { number: doc.quotation.number ?? '' })}
                                    </Link>
                                )}
                            </div>
                        </div>
                    </Card>

                    <Card title={t('Items')}>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[520px] border-separate border-spacing-0 text-sm">
                                <thead>
                                    <tr>
                                        <th scope="col" className="w-[52%] border-b border-line bg-panel-2 px-3 py-2 text-left text-[11px] tracking-[1.6px] text-muted uppercase">
                                            {t('Description')}
                                        </th>
                                        <th scope="col" className="w-[12%] border-b border-line bg-panel-2 px-3 py-2 text-right text-[11px] tracking-[1.6px] text-muted uppercase">
                                            {t('Qty')}
                                        </th>
                                        <th scope="col" className="w-[18%] border-b border-line bg-panel-2 px-3 py-2 text-right text-[11px] tracking-[1.6px] text-muted uppercase">
                                            {t('Unit price')}
                                        </th>
                                        <th scope="col" className="w-[18%] border-b border-line bg-panel-2 px-3 py-2 text-right text-[11px] tracking-[1.6px] text-muted uppercase">
                                            {t('Amount')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {doc.items.map((item, i) => (
                                        <tr key={i}>
                                            <td className="border-b border-line px-3 py-2.5 align-top">
                                                <div className="font-bold">{item.description}</div>
                                                {item.details && <div className="text-[13px] whitespace-pre-line text-muted">{item.details}</div>}
                                            </td>
                                            <td className="border-b border-line px-3 py-2.5 text-right align-top whitespace-nowrap">
                                                {item.quantity} {item.unit}
                                            </td>
                                            <td className="border-b border-line px-3 py-2.5 text-right align-top">{item.unitPrice}</td>
                                            <td className="border-b border-line px-3 py-2.5 text-right align-top">{item.amount}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <dl className="ml-auto flex w-full max-w-xs flex-col gap-1 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-muted">{t('Subtotal')}</dt>
                                <dd>{doc.totals.subtotal}</dd>
                            </div>
                            {doc.totals.discount && (
                                <div className="flex justify-between">
                                    <dt className="text-muted">
                                        {t('Discount')} {doc.totals.discountLabel ? `(${doc.totals.discountLabel})` : ''}
                                    </dt>
                                    <dd>- {doc.totals.discount}</dd>
                                </div>
                            )}
                            <div className="flex justify-between">
                                <dt className="text-muted">{t('Tax')}</dt>
                                <dd className="text-muted">{t('Not applied')}</dd>
                            </div>
                            <div className="flex justify-between border-t border-line pt-1 font-head text-lg font-extrabold">
                                <dt>{t('Total')}</dt>
                                <dd>{doc.totals.total}</dd>
                            </div>
                            {isInvoice && doc.rawStatus === 'issued' && (
                                <div className="flex justify-between text-sm">
                                    <dt className="text-muted">{t('Balance')}</dt>
                                    <dd className="font-bold">{doc.balance}</dd>
                                </div>
                            )}
                        </dl>
                        {isInvoice && doc.rawStatus === 'issued' && (
                            <p className="text-[13px] text-muted">{t('Recording payments arrives in the next phase. Until then the balance equals the total.')}</p>
                        )}
                    </Card>

                    {isInvoice && doc.installments && doc.installments.length > 0 && (
                        <Card title={t('Deposit schedule')}>
                            <ul className="flex flex-col gap-2">
                                {doc.installments.map((row, i) => (
                                    <li key={i} className="flex flex-wrap justify-between gap-2 rounded-sm bg-bg px-3 py-2.5 text-sm">
                                        <span className="font-bold">{row.label}</span>
                                        <span className="text-muted">{formatDate(row.dueDate, locale)}</span>
                                        <span>{row.amount}</span>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    {doc.notes && (
                        <Card title={t('Notes for the client')}>
                            <p className="text-sm whitespace-pre-line">{doc.notes}</p>
                        </Card>
                    )}
                </div>

                <aside className="flex flex-col gap-4 lg:w-[340px] lg:shrink-0">
                    {doc.links.length > 0 && (
                        <Card title={t('Client links')}>
                            <ul className="flex flex-col gap-2">
                                {doc.links.map((link) => (
                                    <li key={link.id} className="flex flex-col gap-1 rounded-sm bg-bg p-3 text-[13px]">
                                        <span className={link.usable ? 'font-bold text-ok' : 'font-bold text-muted'}>
                                            {link.revoked ? t('Revoked') : link.usable ? t('Active') : t('Expired')}
                                        </span>
                                        <span className="text-muted">{t('Expires :date', { date: formatDateTime(link.expiresAt, locale) })}</span>
                                        <span className="text-muted">
                                            {t('Opened :count times', { count: link.views })}
                                            {link.lastViewedAt ? ` · ${formatDateTime(link.lastViewedAt, locale)}` : ''}
                                        </span>
                                        {link.usable && doc.can.send && (
                                            <button
                                                type="button"
                                                onClick={() => post(`${base}/links/${link.id}`, {}, 'delete')}
                                                className="min-h-11 self-start font-bold text-bad"
                                            >
                                                {t('Revoke link')}
                                            </button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    {doc.deliveries.length > 0 && (
                        <Card title={t('Sent history')}>
                            <ul className="flex flex-col gap-1.5 text-[13px]">
                                {doc.deliveries.map((d, i) => (
                                    <li key={i} className="flex flex-col">
                                        <span className="font-bold">
                                            {t(`channel.${d.channel}`)} · {t(`delivery.${d.status}`)}
                                        </span>
                                        <span className="text-muted">
                                            {formatDateTime(d.at, locale)}
                                            {d.by ? ` · ${d.by}` : ''}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    {doc.versions.length > 1 && (
                        <Card title={t('Versions')} description={t('Every version the client may have received is kept.')}>
                            <ul className="flex flex-col gap-2">
                                {doc.versions.map((v) => (
                                    <li key={v.version} className="flex flex-col gap-0.5 rounded-sm bg-bg p-3 text-[13px]">
                                        <span className="font-bold">
                                            {t('Revision :rev', { rev: v.version })}
                                            {v.version === doc.revision ? ` · ${t('current')}` : ''}
                                        </span>
                                        <span className="text-muted">
                                            {formatDateTime(v.createdAt, locale)} · {v.total}
                                        </span>
                                        {v.reason && <span>{v.reason}</span>}
                                        <a href={`${base}/pdf?version=${v.version}`} target="_blank" rel="noopener" className="min-h-11 self-start py-2 font-bold text-brand">
                                            {t('Open PDF')}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    {doc.snapshot && (
                        <Card title={t('Issued record')}>
                            <p className="text-[13px] text-muted">
                                {t('Issued :date by :name. The PDF always shows the content frozen at that moment.', {
                                    date: formatDateTime(doc.issuedAt, locale),
                                    name: doc.issuedBy ?? '-',
                                })}
                            </p>
                            <p className="font-mono text-[11px] break-all text-muted">
                                {doc.snapshot.template} · SHA-256 {doc.snapshot.sha256.slice(0, 16)}…
                            </p>
                        </Card>
                    )}

                    <div className="flex flex-wrap gap-2">
                        {doc.can.duplicate && (
                            <Button onClick={() => post(`${base}/duplicate`)} disabled={busy}>
                                <Copy aria-hidden className="size-5" />
                                {t('Duplicate')}
                            </Button>
                        )}
                        {doc.can.void && (
                            <Button variant="danger" onClick={() => open('void')}>
                                {t('Void invoice')}
                            </Button>
                        )}
                    </div>
                </aside>
            </div>

            <Dialog
                open={dialog === 'issue'}
                onClose={() => setDialog(null)}
                title={t('Issue :type?', { type: typeLabel.toLowerCase() })}
                confirmLabel={t('Issue')}
                onConfirm={() => post(`${base}/issue`)}
                busy={busy}
            >
                <p>{t('It gets the next number and its content is locked. You will not be able to edit it afterwards.')}</p>
            </Dialog>

            <Dialog
                open={dialog === 'delete'}
                onClose={() => setDialog(null)}
                title={t('Delete this draft?')}
                confirmLabel={t('Delete draft')}
                confirmVariant="danger"
                onConfirm={() => post(base, {}, 'delete')}
                busy={busy}
            >
                <p>{t('Only drafts can be deleted. Issued documents are kept.')}</p>
            </Dialog>

            <Dialog
                open={dialog === 'accept'}
                onClose={() => setDialog(null)}
                title={t('Mark as accepted')}
                confirmLabel={t('Mark accepted')}
                onConfirm={() => post(`${base}/accept`, { note: text })}
                busy={busy}
                confirmDisabled={text.trim().length === 0}
            >
                <Field label={t('How did the client accept?')} hint={t('For example: Confirmed by WhatsApp on 10 Dec at 3.15 pm.')}>
                    {(id, d) => <Textarea id={id} value={text} onChange={(e) => setText(e.target.value)} aria-describedby={d} autoFocus />}
                </Field>
            </Dialog>

            <Dialog
                open={dialog === 'reject'}
                onClose={() => setDialog(null)}
                title={t('Mark as rejected')}
                confirmLabel={t('Mark rejected')}
                confirmVariant="danger"
                onConfirm={() => post(`${base}/reject`, { reason: text })}
                busy={busy}
                confirmDisabled={text.trim().length === 0}
            >
                <Field label={t('Reason')}>{(id) => <Input id={id} value={text} onChange={(e) => setText(e.target.value)} autoFocus />}</Field>
            </Dialog>

            <Dialog
                open={dialog === 'void'}
                onClose={() => setDialog(null)}
                title={t('Void this invoice?')}
                confirmLabel={t('Void invoice')}
                confirmVariant="danger"
                onConfirm={() => post(`${base}/void`, { reason: text })}
                busy={busy}
                confirmDisabled={text.trim().length < 5}
            >
                <p>{t('The invoice stays on record with its number. Client links stop working. This cannot be undone.')}</p>
                <Field label={t('Reason')}>{(id) => <Textarea id={id} value={text} onChange={(e) => setText(e.target.value)} autoFocus />}</Field>
            </Dialog>
        </>
    );
}
