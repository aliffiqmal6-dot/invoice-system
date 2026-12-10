import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input, PageHeader, Select, Textarea } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { useT } from '@/lib/i18n';

type ProductData = { sku: string; name: string; description: string; category: string; unit: string; unit_price: string; is_active: boolean };

export default function ProductForm({ product, categories }: { product: (ProductData & { id: number }) | null; categories: string[] }) {
    const t = useT();
    const form = useForm<ProductData>({
        sku: product?.sku ?? '',
        name: product?.name ?? '',
        description: product?.description ?? '',
        category: product?.category ?? 'photobooth',
        unit: product?.unit ?? t('package'),
        unit_price: product?.unit_price ?? '',
        is_active: product?.is_active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (product) form.put(`/products/${product.id}`);
        else form.post('/products');
    };

    return (
        <AppLayout title={product ? t('Edit product') : t('New product')}>
            <PageHeader eyebrow={t('Products & packages')} title={product ? t('Edit product') : t('New product')} />
            <form onSubmit={submit} className="flex max-w-[720px] flex-col gap-4" noValidate>
                <Card>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label={t('SKU')} error={form.errors.sku} hint={t('Short code, for example PB-4H.')}>
                            {(id, d) => <Input id={id} value={form.data.sku} onChange={(e) => form.setData('sku', e.target.value.toUpperCase())} aria-describedby={d} />}
                        </Field>
                        <Field label={t('Category')} error={form.errors.category}>
                            {(id) => (
                                <Select id={id} value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                                    {categories.map((c) => (
                                        <option key={c} value={c}>
                                            {t(`category.${c}`)}
                                        </option>
                                    ))}
                                </Select>
                            )}
                        </Field>
                    </div>
                    <Field label={t('Name')} error={form.errors.name}>
                        {(id, d) => <Input id={id} value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} aria-describedby={d} />}
                    </Field>
                    <Field label={t('Description')} error={form.errors.description} hint={t('Printed under the item name on documents.')}>
                        {(id, d) => <Textarea id={id} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} aria-describedby={d} />}
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label={t('Unit')} error={form.errors.unit} hint={t('For example package, hour, unit.')}>
                            {(id, d) => <Input id={id} value={form.data.unit} onChange={(e) => form.setData('unit', e.target.value)} aria-describedby={d} />}
                        </Field>
                        <Field label={t('Price (RM)')} error={form.errors.unit_price} hint={t('Changing the price does not change documents already issued.')}>
                            {(id, d) => <Input id={id} inputMode="decimal" value={form.data.unit_price} onChange={(e) => form.setData('unit_price', e.target.value)} aria-describedby={d} />}
                        </Field>
                    </div>
                    {product && (
                        <label className="flex min-h-11 items-center gap-3 text-sm">
                            <input type="checkbox" className="size-5 accent-brand" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
                            {t('Active (shown when creating documents)')}
                        </label>
                    )}
                </Card>
                <div className="flex justify-end gap-3">
                    <Link href="/products" className="inline-flex min-h-12 items-center px-4 font-bold text-brand">
                        {t('Cancel')}
                    </Link>
                    <Button type="submit" variant="primary" disabled={form.processing}>
                        {t('Save')}
                    </Button>
                </div>
            </form>
        </AppLayout>
    );
}
