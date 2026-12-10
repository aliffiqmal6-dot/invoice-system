@php
    use App\Support\Money;
    use Carbon\CarbonImmutable;

    // Template v2: plain white, formal. Company logo top left; no brand colour blocks.
    $ms = ($doc['locale'] ?? 'en') === 'ms';
    $L = $ms ? [
        'quotation' => 'SEBUT HARGA', 'invoice' => 'INVOIS', 'no' => 'No.', 'date' => 'Tarikh',
        'valid_until' => 'Sah sehingga', 'due_date' => 'Tarikh akhir bayaran', 'bill_to' => 'Kepada',
        'event' => 'Butiran acara', 'event_date' => 'Tarikh acara', 'venue' => 'Tempat', 'duration' => 'Tempoh',
        'booking' => 'Rujukan tempahan', 'time' => 'Masa', 'description' => 'Perihal', 'qty' => 'Kuantiti',
        'unit_price' => 'Harga seunit (RM)', 'amount' => 'Amaun (RM)', 'subtotal' => 'Subjumlah', 'discount' => 'Diskaun',
        'tax' => 'Cukai', 'no_tax' => 'Tiada', 'total' => 'Jumlah', 'schedule' => 'Jadual bayaran',
        'bank' => 'Maklumat bayaran', 'bank_name' => 'Bank', 'account_name' => 'Nama akaun', 'account_no' => 'No. akaun',
        'notes' => 'Catatan', 'terms' => 'Terma dan syarat', 'ssm' => 'No. SSM', 'tin' => 'TIN', 'sst' => 'No. SST',
        'from_quotation' => 'Rujukan sebut harga', 'draft' => 'DRAF', 'reg' => 'No. pendaftaran', 'attn' => 'U.P.',
        'tel' => 'Tel', 'email' => 'E-mel', 'revision' => 'Semakan',
    ] : [
        'quotation' => 'QUOTATION', 'invoice' => 'INVOICE', 'no' => 'No.', 'date' => 'Date',
        'valid_until' => 'Valid until', 'due_date' => 'Payment due', 'bill_to' => 'Bill to',
        'event' => 'Event details', 'event_date' => 'Event date', 'venue' => 'Venue', 'duration' => 'Duration',
        'booking' => 'Booking reference', 'time' => 'Time', 'description' => 'Description', 'qty' => 'Qty',
        'unit_price' => 'Unit price (RM)', 'amount' => 'Amount (RM)', 'subtotal' => 'Subtotal', 'discount' => 'Discount',
        'tax' => 'Tax', 'no_tax' => 'None', 'total' => 'Total', 'schedule' => 'Payment schedule',
        'bank' => 'Payment details', 'bank_name' => 'Bank', 'account_name' => 'Account name', 'account_no' => 'Account no.',
        'notes' => 'Notes', 'terms' => 'Terms and conditions', 'ssm' => 'SSM no.', 'tin' => 'TIN', 'sst' => 'SST no.',
        'from_quotation' => 'Quotation reference', 'draft' => 'DRAFT', 'reg' => 'Registration no.', 'attn' => 'Attn.',
        'tel' => 'Tel', 'email' => 'Email', 'revision' => 'Revision',
    ];

    $date = fn (?string $d) => $d ? CarbonImmutable::parse($d)->locale($ms ? 'ms' : 'en')->translatedFormat('j M Y') : '-';
    $money = fn (int $sen) => Money::format($sen, $doc['currency'] ?? 'MYR');
    $qty = fn (string $q) => rtrim(rtrim(number_format((float) $q, 3, '.', ','), '0'), '.');
    $isInvoice = $doc['type'] === 'invoice';
    $c = $doc['company'];
    $cu = $doc['customer'];
    $ev = $doc['event'];
@endphp
<!DOCTYPE html>
<html lang="{{ $ms ? 'ms' : 'en' }}">
<head>
<meta charset="utf-8">
<title>{{ $L[$doc['type']] }} {{ $doc['number'] ?? $L['draft'] }}</title>
<style>
    @page { margin: 40px 44px 52px 44px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.8pt; color: #111; line-height: 1.4; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .muted { color: #555; }
    .small { font-size: 7.8pt; }
    .bold { font-weight: bold; }
    .r { text-align: right; }
    .title { font-size: 20pt; font-weight: bold; letter-spacing: 2px; margin: 0 0 6px 0; }
    .company-name { font-size: 10.5pt; font-weight: bold; margin: 4px 0 2px 0; }
    .rule { border-top: 1px solid #111; margin: 14px 0 12px 0; }
    .label { font-size: 7.2pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #555; margin-bottom: 3px; }
    .meta td { padding: 1.5px 0; }
    table.items { margin-top: 16px; }
    table.items thead { display: table-header-group; }
    table.items th { font-size: 7.6pt; text-align: left; padding: 6px 6px; border-top: 1px solid #111; border-bottom: 1px solid #111; }
    table.items th.r { text-align: right; }
    table.items td { padding: 6px 6px; border-bottom: 1px solid #d0d0d0; }
    table.items tr { page-break-inside: avoid; }
    table.totals { width: 44%; margin-left: 56%; margin-top: 6px; page-break-inside: avoid; }
    table.totals td { padding: 3px 6px; }
    table.totals .grand td { border-top: 1px solid #111; border-bottom: 3px double #111; font-size: 10.5pt; font-weight: bold; padding: 6px; }
    .section { margin-top: 16px; page-break-inside: avoid; }
    .pre { white-space: pre-line; }
    .watermark { position: fixed; top: 320px; left: 90px; font-size: 100pt; color: #000; opacity: 0.06; transform: rotate(-30deg); font-weight: bold; }
    .logo { max-height: 64px; max-width: 220px; }
</style>
</head>
<body>
@if ($draft)
    <div class="watermark">{{ $L['draft'] }}</div>
@endif

<table>
    <tr>
        <td style="width: 58%;">
            @if ($logo)
                <img src="{{ $logo }}" class="logo" alt="">
            @endif
            <div class="company-name">{{ $c['legal_name'] }}</div>
            @if ($c['ssm_registration_no'])<div class="small">({{ $c['ssm_registration_no'] }})</div>@endif
            @foreach ($c['address'] as $line)<div class="small">{{ $line }}</div>@endforeach
            @if ($c['phone'])<div class="small">{{ $L['tel'] }}: {{ $c['phone'] }}</div>@endif
            @if ($c['email'])<div class="small">{{ $L['email'] }}: {{ $c['email'] }}</div>@endif
            @if ($c['tin'])<div class="small">{{ $L['tin'] }}: {{ $c['tin'] }}</div>@endif
            @if ($c['sst_registration_no'])<div class="small">{{ $L['sst'] }}: {{ $c['sst_registration_no'] }}</div>@endif
        </td>
        <td style="width: 42%;" class="r">
            <p class="title">{{ $L[$doc['type']] }}</p>
            <table class="meta">
                <tr><td class="r muted">{{ $L['no'] }}</td><td class="r bold" style="width: 52%;">{{ $doc['number'] ?? $L['draft'] }}</td></tr>
                @if (($doc['revision'] ?? 1) > 1)
                    <tr><td class="r muted">{{ $L['revision'] }}</td><td class="r">{{ $doc['revision'] }} ({{ $date(substr($doc['revised_at'] ?? '', 0, 10) ?: null) }})</td></tr>
                @endif
                <tr><td class="r muted">{{ $L['date'] }}</td><td class="r">{{ $date($doc['issue_date']) }}</td></tr>
                @if (! $isInvoice)
                    <tr><td class="r muted">{{ $L['valid_until'] }}</td><td class="r">{{ $date($doc['valid_until'] ?? null) }}</td></tr>
                @else
                    <tr><td class="r muted">{{ $L['due_date'] }}</td><td class="r">{{ $date($doc['due_date'] ?? null) }}</td></tr>
                    @if (! empty($doc['quotation_number']))
                        <tr><td class="r muted">{{ $L['from_quotation'] }}</td><td class="r">{{ $doc['quotation_number'] }}</td></tr>
                    @endif
                @endif
            </table>
        </td>
    </tr>
</table>

<div class="rule"></div>

<table>
    <tr>
        <td style="width: 52%; padding-right: 12px;">
            <div class="label">{{ $L['bill_to'] }}</div>
            <div class="bold">{{ $cu['name'] }}</div>
            @if ($cu['contact_person'])<div>{{ $L['attn'] }} {{ $cu['contact_person'] }}</div>@endif
            @if ($cu['registration_no'])<div class="small">{{ $L['reg'] }}: {{ $cu['registration_no'] }}</div>@endif
            @foreach ($cu['address'] as $line)<div class="small">{{ $line }}</div>@endforeach
            @if ($cu['phone'])<div class="small">{{ $L['tel'] }}: {{ $cu['phone'] }}</div>@endif
            @if ($cu['email'])<div class="small">{{ $L['email'] }}: {{ $cu['email'] }}</div>@endif
            @if ($cu['tin'])<div class="small">{{ $L['tin'] }}: {{ $cu['tin'] }}</div>@endif
        </td>
        <td style="width: 48%;">
            @if ($ev['date'] || $ev['venue'])
                <div class="label">{{ $L['event'] }}</div>
                <table class="meta">
                    @if ($ev['date'])<tr><td class="muted" style="width: 42%;">{{ $L['event_date'] }}</td><td>{{ $date($ev['date']) }}</td></tr>@endif
                    @if ($ev['time'])<tr><td class="muted">{{ $L['time'] }}</td><td>{{ $ev['time'] }}</td></tr>@endif
                    @if ($ev['venue'])<tr><td class="muted">{{ $L['venue'] }}</td><td>{{ $ev['venue'] }}</td></tr>@endif
                    @if ($ev['duration'])<tr><td class="muted">{{ $L['duration'] }}</td><td>{{ $ev['duration'] }}</td></tr>@endif
                    @if ($ev['booking_reference'])<tr><td class="muted">{{ $L['booking'] }}</td><td>{{ $ev['booking_reference'] }}</td></tr>@endif
                </table>
            @endif
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th style="width: 5%;">#</th>
            <th style="width: 47%;">{{ $L['description'] }}</th>
            <th style="width: 12%;" class="r">{{ $L['qty'] }}</th>
            <th style="width: 18%;" class="r">{{ $L['unit_price'] }}</th>
            <th style="width: 18%;" class="r">{{ $L['amount'] }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($doc['items'] as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    <div class="bold">{{ $item['description'] }}</div>
                    @if ($item['details'])<div class="small muted pre">{{ $item['details'] }}</div>@endif
                </td>
                <td class="r">{{ $qty($item['quantity']) }}@if ($item['unit']) {{ $item['unit'] }}@endif</td>
                <td class="r">{{ Money::plain($item['unit_price_sen']) }}</td>
                <td class="r">{{ Money::plain($item['amount_sen']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td>{{ $L['subtotal'] }}</td><td class="r">{{ $money($doc['totals']['subtotal_sen']) }}</td></tr>
    @if ($doc['totals']['discount_sen'] > 0)
        <tr>
            <td>{{ $L['discount'] }}@if ($doc['totals']['discount_type'] === 'percent') ({{ rtrim(rtrim(number_format($doc['totals']['discount_value'] / 100, 2), '0'), '.') }}%)@endif</td>
            <td class="r">- {{ $money($doc['totals']['discount_sen']) }}</td>
        </tr>
    @endif
    <tr><td>{{ $L['tax'] }}</td><td class="r">{{ $doc['totals']['tax_sen'] > 0 ? $money($doc['totals']['tax_sen']) : $L['no_tax'] }}</td></tr>
    <tr class="grand"><td>{{ $L['total'] }}</td><td class="r">{{ $money($doc['totals']['total_sen']) }}</td></tr>
</table>

@if ($isInvoice && ! empty($doc['installments']))
    <div class="section">
        <div class="label">{{ $L['schedule'] }}</div>
        <table>
            @foreach ($doc['installments'] as $row)
                <tr>
                    <td style="padding: 3px 0; border-bottom: 1px solid #d0d0d0;">{{ $row['label'] }}</td>
                    <td style="padding: 3px 0; border-bottom: 1px solid #d0d0d0;" class="muted">{{ $date($row['due_date']) }}</td>
                    <td style="padding: 3px 0; border-bottom: 1px solid #d0d0d0;" class="r">{{ $money($row['amount_sen']) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@if ($isInvoice && ! empty($doc['bank']['account_no']))
    <div class="section">
        <div class="label">{{ $L['bank'] }}</div>
        <table class="meta" style="width: 60%;">
            <tr><td class="muted" style="width: 35%;">{{ $L['bank_name'] }}</td><td>{{ $doc['bank']['name'] }}</td></tr>
            <tr><td class="muted">{{ $L['account_name'] }}</td><td>{{ $doc['bank']['account_name'] }}</td></tr>
            <tr><td class="muted">{{ $L['account_no'] }}</td><td class="bold">{{ $doc['bank']['account_no'] }}</td></tr>
        </table>
    </div>
@endif

@if ($doc['notes'])
    <div class="section">
        <div class="label">{{ $L['notes'] }}</div>
        <div class="pre">{{ $doc['notes'] }}</div>
    </div>
@endif

@if ($doc['terms'])
    <div class="section">
        <div class="label">{{ $L['terms'] }}</div>
        <div class="pre small">{{ $doc['terms'] }}</div>
    </div>
@endif
</body>
</html>
