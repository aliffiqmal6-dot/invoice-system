<?php

namespace App\Domain\Sales;

use App\Models\Customer;
use App\Models\Product;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns a pasted booking form ("Name : …", "Date : …", "TRANSPORT RM200", "RM40 OFF")
 * into draft values for a quotation or invoice. Rule-based and predictable: no guessing
 * beyond the patterns below, and anything doubtful comes back as a warning for a person
 * to check. It never saves anything.
 */
final class BookingFormParser
{
    /** Accepted labels (English and Malay) for each field. */
    private const LABELS = [
        'name' => ['name', 'nama', 'customer', 'client', 'pelanggan', 'nama pelanggan'],
        'date' => ['date', 'tarikh', 'event date', 'tarikh majlis', 'tarikh acara'],
        'time' => ['time', 'masa', 'event time', 'masa majlis'],
        'venue' => ['venue', 'tempat', 'lokasi', 'location', 'alamat', 'address'],
        'area' => ['area', 'kawasan', 'negeri', 'state', 'daerah'],
        'event_type' => ['event for', 'event', 'majlis', 'occasion', 'jenis majlis', 'event type'],
        'setting' => ['indoor/outdoor', 'indoor / outdoor', 'indoor or outdoor', 'dalam/luar'],
        'service' => ['service', 'services', 'servis', 'package', 'pakej', 'booth'],
        'phone' => ['contact no', 'contact', 'phone', 'phone no', 'tel', 'no tel', 'no. tel', 'telefon', 'hp', 'no hp', 'whatsapp'],
        'email' => ['email', 'e-mail', 'emel'],
        'duration' => ['duration', 'tempoh', 'hours', 'jam'],
    ];

    /** Words in a service line that point to a product category. */
    private const CATEGORY_HINTS = [
        'booth_360' => ['360'],
        'ai_booth' => ['ai booth', 'ai'],
        'photobooth' => ['photobooth', 'photo booth', 'fotobooth'],
    ];

    /**
     * @return array{
     *     customer: array{id: int|null, name: string|null, phone: string|null, email: string|null, isNew: bool},
     *     event_date: string|null, event_time: string|null, duration: string|null, venue: string|null, notes: string|null,
     *     items: list<array{product_id: int|null, description: string, details: string, quantity: string, unit: string, unit_price: string}>,
     *     discount_type: string, discount_value: string, warnings: list<string>
     * }
     */
    public function parse(string $text, int $companyId): array
    {
        $fields = [];
        $charges = [];
        $discountType = 'none';
        $discountValue = '';
        $warnings = [];

        foreach (preg_split('/\R/u', $text) as $rawLine) {
            $line = trim(preg_replace('/\s+/u', ' ', $rawLine));
            if ($line === '') {
                continue;
            }

            // "RM40 OFF", "Discount RM40", "Diskaun 10%"
            if (preg_match('/^(?:(?:discount|diskaun|less|potongan)\s*)?RM\s*([\d,]+(?:\.\d{1,2})?)\s*(?:off|discount|diskaun|potongan)?$/i', $line, $m)
                && preg_match('/off|discount|diskaun|less|potongan/i', $line)) {
                [$discountType, $discountValue] = ['amount', $this->plainAmount($m[1])];

                continue;
            }
            if (preg_match('/(\d{1,3}(?:\.\d{1,2})?)\s*%\s*(?:off|discount|diskaun|potongan)|(?:discount|diskaun|potongan)\s*(\d{1,3}(?:\.\d{1,2})?)\s*%/i', $line, $m)) {
                [$discountType, $discountValue] = ['percent', $m[1] !== '' ? $m[1] : $m[2]];

                continue;
            }

            // "Name : Value"
            if (preg_match('/^([^:：]{1,40}?)\s*[:：]\s*(.*)$/u', $line, $m) && ($key = $this->fieldFor($m[1])) !== null) {
                $fields[$key] = trim($m[2]);

                continue;
            }

            // "TRANSPORT RM200", "Extra hour - RM 300"
            if (preg_match('/^(.+?)\s*[-–:]?\s*RM\s*([\d,]+(?:\.\d{1,2})?)$/iu', $line, $m)) {
                $charges[] = ['label' => $this->tidyLabel($m[1]), 'amount' => $this->plainAmount($m[2])];

                continue;
            }

            $warnings[] = __('Not understood, left out: ":line"', ['line' => Str::limit($line, 60)]);
        }

        $items = [];
        $products = Product::forCompany($companyId)->where('is_active', true)->get();

        foreach ($this->serviceTokens($fields['service'] ?? '') as $token) {
            $items[] = $this->itemForService($token, $products, $warnings);
        }
        foreach ($charges as $charge) {
            $product = $products->first(fn (Product $p) => Str::lower($p->name) === Str::lower($charge['label']));
            $items[] = [
                'product_id' => $product?->id,
                'description' => $product?->name ?? $charge['label'],
                'details' => $product?->description ?? '',
                'quantity' => '1',
                'unit' => $product?->unit ?? '',
                'unit_price' => $charge['amount'],
            ];
        }
        if ($items === []) {
            $warnings[] = __('No service or charges found. Add the items yourself.');
        }

        [$eventTime, $duration] = $this->time($fields['time'] ?? null, $warnings);

        return [
            'customer' => $this->customer($fields, $companyId, $warnings),
            'event_date' => $this->date($fields['date'] ?? null, $warnings),
            'event_time' => $eventTime,
            'duration' => $fields['duration'] ?? $duration,
            'venue' => $this->joinNonEmpty([$fields['venue'] ?? null, $fields['area'] ?? null], ', '),
            'notes' => $this->joinNonEmpty([$fields['event_type'] ?? null, $fields['setting'] ?? null], ' · '),
            'items' => $items,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'warnings' => $warnings,
        ];
    }

    private function fieldFor(string $label): ?string
    {
        $label = Str::of($label)->lower()->replaceMatches('/\s+/', ' ')->trim()->value();

        foreach (self::LABELS as $field => $labels) {
            if (in_array($label, $labels, true)) {
                return $field;
            }
        }

        return null;
    }

    /** @return list<string> */
    private function serviceTokens(string $service): array
    {
        if (trim($service) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\s*(?:,|\+|&|\/|\band\b|\bdan\b)\s*/iu', $service))));
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  list<string>  $warnings
     * @return array{product_id: int|null, description: string, details: string, quantity: string, unit: string, unit_price: string}
     */
    private function itemForService(string $token, Collection $products, array &$warnings): array
    {
        $price = null;
        if (preg_match('/^(.*?)\s*[-–]?\s*RM\s*([\d,]+(?:\.\d{1,2})?)$/iu', $token, $m)) {
            [$token, $price] = [trim($m[1]), $this->plainAmount($m[2])];
        }

        $needle = Str::lower($token);
        $matches = $products->filter(fn (Product $p) => Str::lower($p->name) === $needle);

        if ($matches->isEmpty()) {
            $matches = $products->filter(fn (Product $p) => str_contains(Str::lower($p->name), $needle));
        }
        if ($matches->isEmpty()) {
            foreach (self::CATEGORY_HINTS as $category => $hints) {
                foreach ($hints as $hint) {
                    if (preg_match('/\b'.preg_quote($hint, '/').'\b/i', $needle)) {
                        $matches = $products->where('category', $category);
                        break 2;
                    }
                }
            }
        }

        if ($matches->count() > 1) {
            $warnings[] = __('":service" matches several products (:names). The first was chosen; change it if needed.', [
                'service' => $token,
                'names' => $matches->pluck('name')->implode(', '),
            ]);
        }

        /** @var Product|null $product */
        $product = $matches->first();

        if (! $product) {
            $warnings[] = __('No product found for ":service". A custom line was added; enter its price.', ['service' => $token]);
        }

        return [
            'product_id' => $product?->id,
            'description' => $product?->name ?? $this->tidyLabel($token),
            'details' => $product?->description ?? '',
            'quantity' => '1',
            'unit' => $product?->unit ?? '',
            'unit_price' => $price ?? ($product ? str_replace(',', '', Money::plain($product->unit_price_sen)) : ''),
        ];
    }

    /**
     * @param  array<string, string>  $fields
     * @param  list<string>  $warnings
     * @return array{id: int|null, name: string|null, phone: string|null, email: string|null, isNew: bool}
     */
    private function customer(array $fields, int $companyId, array &$warnings): array
    {
        $name = filled($fields['name'] ?? null) ? $fields['name'] : null;
        $phone = filled($fields['phone'] ?? null) ? preg_replace('/[^0-9+\-() ]/', '', $fields['phone']) : null;
        $digits = $phone ? preg_replace('/\D/', '', $phone) : '';

        $existing = null;
        if (strlen($digits) >= 9) {
            $existing = Customer::forCompany($companyId)
                ->whereRaw("regexp_replace(coalesce(phone, ''), '[^0-9]', '', 'g') = ?", [$digits])
                ->first();
        }

        if ($existing) {
            if ($name && Str::lower($existing->name) !== Str::lower($name)) {
                $warnings[] = __('Phone number belongs to existing customer ":existing". That customer was used.', ['existing' => $existing->name]);
            }

            return ['id' => $existing->id, 'name' => $existing->name, 'phone' => $existing->phone, 'email' => $existing->email, 'isNew' => false];
        }

        if (! $name) {
            $warnings[] = __('No customer name found. Choose or add the customer.');
        }

        return ['id' => null, 'name' => $name, 'phone' => $phone, 'email' => $fields['email'] ?? null, 'isNew' => $name !== null];
    }

    /** @param list<string> $warnings */
    private function date(?string $value, array &$warnings): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim($value);
        foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y', 'd.m.Y', 'j.n.Y', 'Y-m-d', 'j M Y', 'j F Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (\Throwable) {
                continue;
            }
            // Round-trip check rejects overflow such as 31/02/2026.
            if ($date !== null && $date->format($format) === $value) {
                return $date->toDateString();
            }
        }

        $warnings[] = __('Date ":date" was not understood. Enter it yourself.', ['date' => $value]);

        return null;
    }

    /**
     * "11PM - 3PM" → ["11.00 pm – 3.00 pm", null] with a warning, because it crosses midnight
     * and lasts 16 hours. "8PM - 12AM" → ["8.00 pm – 12.00 am", "4 hours"].
     *
     * @param  list<string>  $warnings
     * @return array{0: string|null, 1: string|null}
     */
    private function time(?string $value, array &$warnings): array
    {
        if (! filled($value)) {
            return [null, null];
        }

        $pattern = '/^(\d{1,2})(?:[.:](\d{2}))?\s*(am|pm)\s*(?:-|–|to|hingga|sampai)\s*(\d{1,2})(?:[.:](\d{2}))?\s*(am|pm)$/i';
        if (! preg_match($pattern, trim($value), $m)) {
            return [trim($value), null];
        }

        $toMinutes = function (string $h, string $min, string $ampm): int {
            $hour = ((int) $h) % 12 + (strtolower($ampm) === 'pm' ? 12 : 0);

            return $hour * 60 + (int) ($min ?: 0);
        };
        $format = fn (string $h, string $min, string $ampm) => sprintf('%d.%02d %s', (int) $h, (int) ($min ?: 0), strtolower($ampm));

        $start = $toMinutes($m[1], $m[2], $m[3]);
        $end = $toMinutes($m[4], $m[5], $m[6]);
        $minutes = ($end - $start + 1440) % 1440;
        $text = $format($m[1], $m[2], $m[3]).' – '.$format($m[4], $m[5], $m[6]);

        if ($minutes === 0 || $minutes > 12 * 60) {
            $warnings[] = __('Time ":time" lasts :hours hours. Check AM/PM before issuing.', ['time' => trim($value), 'hours' => round($minutes / 60, 1)]);

            return [$text, null];
        }

        $hours = rtrim(rtrim(number_format($minutes / 60, 1), '0'), '.');

        return [$text, $hours.' '.($hours === '1' ? __('hour') : __('hours'))];
    }

    private function plainAmount(string $value): string
    {
        return str_replace(',', '', Money::plain(Money::parse($value)));
    }

    private function tidyLabel(string $label): string
    {
        $label = trim($label, " -–:\t");

        return $label === Str::upper($label) ? Str::ucfirst(Str::lower($label)) : $label;
    }

    /** @param list<string|null> $parts */
    private function joinNonEmpty(array $parts, string $glue): ?string
    {
        $parts = array_values(array_filter(array_map(fn ($p) => $p === null ? null : trim($p), $parts), fn ($p) => filled($p)));

        return $parts === [] ? null : implode($glue, $parts);
    }
}
