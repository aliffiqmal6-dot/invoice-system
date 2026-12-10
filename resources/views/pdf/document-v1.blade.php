@php
    use App\Support\Money;
    use Carbon\CarbonImmutable;

    $ms = ($doc['locale'] ?? 'ms') === 'ms';
    $L = $ms ? [
        'quotation' => 'SEBUT HARGA', 'invoice' => 'INVOIS', 'no' => 'No.', 'date' => 'Tarikh',
        'valid_until' => 'Sah sehingga', 'due_date' => 'Tarikh akhir bayaran', 'bill_to' => 'Kepada',
        'event' => 'Butiran acara', 'event_date' => 'Tarikh', 'venue' => 'Tempat', 'duration' => 'Tempoh',
        'booking' => 'Rujukan tempahan', 'time' => 'Masa', 'description' => 'Perihal', 'qty' => 'Kuantiti',
        'unit_price' => 'Harga seunit', 'amount' => 'Amaun', 'subtotal' => 'Subjumlah', 'discount' => 'Diskaun',
        'tax' => 'Cukai', 'no_tax' => 'Tiada cukai dikenakan', 'total' => 'Jumlah', 'schedule' => 'Jadual bayaran',
        'bank' => 'Bayaran kepada', 'bank_name' => 'Bank', 'account_name' => 'Nama akaun', 'account_no' => 'No. akaun',
        'notes' => 'Catatan', 'terms' => 'Terma dan syarat', 'ssm' => 'No. SSM', 'tin' => 'TIN', 'sst' => 'No. SST',
        'from_quotation' => 'Rujukan sebut harga', 'draft' => 'DRAF', 'reg' => 'No. pendaftaran', 'attn' => 'U.P.',
        'balance' => 'Baki perlu dibayar',
    ] : [
        'quotation' => 'QUOTATION', 'invoice' => 'INVOICE', 'no' => 'No.', 'date' => 'Date',
        'valid_until' => 'Valid until', 'due_date' => 'Payment due', 'bill_to' => 'Bill to',
        'event' => 'Event details', 'event_date' => 'Date', 'venue' => 'Venue', 'duration' => 'Duration',
        'booking' => 'Booking reference', 'time' => 'Time', 'description' => 'Description', 'qty' => 'Qty',
        'unit_price' => 'Unit price', 'amount' => 'Amount', 'subtotal' => 'Subtotal', 'discount' => 'Discount',
        'tax' => 'Tax', 'no_tax' => 'No tax charged', 'total' => 'Total', 'schedule' => 'Payment schedule',
        'bank' => 'Pay to', 'bank_name' => 'Bank', 'account_name' => 'Account name', 'account_no' => 'Account no.',
        'notes' => 'Notes', 'terms' => 'Terms and conditions', 'ssm' => 'SSM no.', 'tin' => 'TIN', 'sst' => 'SST no.',
        'from_quotation' => 'Quotation reference', 'draft' => 'DRAFT', 'reg' => 'Registration no.', 'attn' => 'Attn.',
        'balance' => 'Balance due',
    ];

    $date = fn (?string $d) => $d ? CarbonImmutable::parse($d)->locale($ms ? 'ms' : 'en')->translatedFormat('j M Y') : '-';
    $money = fn (int $sen) => Money::format($sen, $doc['currency'] ?? 'MYR');
    $qty = fn (string $q) => rtrim(rtrim(number_format((float) $q, 3, '.', ','), '0'), '.');
    $isInvoice = $doc['type'] === 'invoice';
    $c = $doc['company'];
    $cu = $doc['customer'];
@endphp
<!DOCTYPE html>
<html lang="{{ $ms ? 'ms' : 'en' }}">
<head>
<meta charset="utf-8">
<title>{{ $L[$doc['type']] }} {{ $doc['number'] ?? $L['draft'] }}</title>
<style>
    @page { margin: 36px 40px 48px 40px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #2b1416; line-height: 1.35; }
    .maroon { color: #6d1a26; }
    .muted { color: #6e554d; }
    .small { font-size: 7.5pt; }
    h1 { font-size: 18pt; margin: 0; color: #6d1a26; letter-spacing: 1px; }
    .company { font-size: 12pt; font-weight: bold; margin: 0 0 2px 0; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .rule { border-top: 2px solid #6d1a26; margin: 10px 0 12px 0; }
    .box { background: #f5ecdf; padding: 8px 10px; }
    .label { font-size: 7pt; font-weight: bold; letter-spacing: 1px; color: #6e554d; text-transform: uppercase; margin-bottom: 3px; }
    table.items { margin-top: 14px; }
    table.items thead { display: table-header-group; }
    table.items th { background: #6d1a26; color: #fbf3e8; font-size: 7.5pt; text-align: left; padding: 6px 6px; }
    table.items td { padding: 6px 6px; border-bottom: 1px solid #e2d2bd; }
    table.items tr { page-break-inside: avoid; }
    .r, table.items th.r { text-align: right; }
    table.totals { width: 46%; margin-left: 54%; margin-top: 8px; }
    table.totals td { padding: 4px 6px; }
    table.totals .grand td { border-top: 2px solid #6d1a26; font-size: 11pt; font-weight: bold; padding-top: 6px; }
    .section { margin-top: 14px; page-break-inside: avoid; }
    .pre { white-space: pre-line; }
    .watermark { position: fixed; top: 300px; left: 60px; font-size: 110pt; color: #6d1a26; opacity: 0.08; transform: rotate(-30deg); font-weight: bold; }
</style>
</head>
<body>
@if ($draft)
    <div class="watermark">{{ $L['draft'] }}</div>
@endif

<table>
    <tr>
        <td style="width: 58%;">
            <p class="company maroon">{{ $c['trading_name'] ?: $c['legal_name'] }}</p>
            @if ($c['trading_name'])<div>{{ $c['legal_name'] }}</div>@endif
            @if ($c['ssm_registration_no'])<div class="small muted">{{ $L['ssm'] }}: {{ $c['ssm_registration_no'] }}</div>@endif
            @foreach ($c['address'] as $line)<div class="small">{{ $line }}</div>@endforeach
            <div class="small">
                @if ($c['phone']){{ $c['phone'] }}@endif
                @if ($c['phone'] && $c['email']) · @endif
                @if ($c['email']){{ $c['email'] }}@endif
            </div>
            @if ($c['tin'] || $c['sst_registration_no'])
                <div class="small muted">
                    @if ($c['tin']){{ $L['tin'] }}: {{ $c['tin'] }}@endif
                    @if ($c['tin'] && $c['sst_registration_no']) · @endif
                    @if ($c['sst_registration_no']){{ $L['sst'] }}: {{ $c['sst_registration_no'] }}@endif
                </div>
            @endif
        </td>
        <td style="width: 42%;" class="r">
            <h1>{{ $L[$doc['type']] }}</h1>
            <table style="margin-top: 6px;">
                <tr><td class="r muted">{{ $L['no'] }}</td><td class="r" style="width: 55%; font-weight: bold;">{{ $doc['number'] ?? $L['draft'] }}</td></tr>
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
        <td style="width: 50%; padding-right: 8px;">
            <div class="box">
                <div class="label">{{ $L['bill_to'] }}</div>
                <div style="font-weight: bold;">{{ $cu['name'] }}</div>
                @if ($cu['contact_person'])<div>{{ $L['attn'] }} {{ $cu['contact_person'] }}</div>@endif
                @if ($cu['registration_no'])<div class="small muted">{{ $L['reg'] }}: {{ $cu['registration_no'] }}</div>@endif
                @foreach ($cu['address'] as $line)<div class="small">{{ $line }}</div>@endforeach
                <div class="small">
                    @if ($cu['phone']){{ $cu['phone'] }}@endif
                    @if ($cu['phone'] && $cu['email']) · @endif
                    @if ($cu['email']){{ $cu['email'] }}@endif
                </div>
                @if ($cu['tin'])<div class="small muted">{{ $L['tin'] }}: {{ $cu['tin'] }}</div>@endif
            </div>
        </td>
        <td style="width: 50%; padding-left: 8px;">
            @if ($doc['event']['date'] || $doc['event']['venue'])
                <div class="box">
                    <div class="label">{{ $L['event'] }}</div>
                    @if ($doc['event']['date'])<div>{{ $L['event_date'] }}: <strong>{{ $date($doc['event']['date']) }}</strong>@if ($doc['event']['time']) · {{ $doc['event']['time'] }}@endif</div>@endif
                    @if ($doc['event']['venue'])<div>{{ $L['venue'] }}: {{ $doc['event']['venue'] }}</div>@endif
                    @if ($doc['event']['duration'])<div>{{ $L['duration'] }}: {{ $doc['event']['duration'] }}</div>@endif
                    @if ($doc['event']['booking_reference'])<div class="small muted">{{ $L['booking'] }}: {{ $doc['event']['booking_reference'] }}</div>@endif
                </div>
            @endif
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th style="width: 5%;">#</th>
            <th style="width: 49%;">{{ $L['description'] }}</th>
            <th style="width: 12%;" class="r">{{ $L['qty'] }}</th>
            <th style="width: 16%;" class="r">{{ $L['unit_price'] }}</th>
            <th style="width: 18%;" class="r">{{ $L['amount'] }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($doc['items'] as $i => $item)
            <tr>
                <td class="muted">{{ $i + 1 }}</td>
                <td>
                    <div style="font-weight: bold;">{{ $item['description'] }}</div>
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
    <tr><td class="muted">{{ $L['subtotal'] }}</td><td class="r">{{ $money($doc['totals']['subtotal_sen']) }}</td></tr>
    @if ($doc['totals']['discount_sen'] > 0)
        <tr>
            <td class="muted">{{ $L['discount'] }}@if ($doc['totals']['discount_type'] === 'percent') ({{ rtrim(rtrim(number_format($doc['totals']['discount_value'] / 100, 2), '0'), '.') }}%)@endif</td>
            <td class="r">- {{ $money($doc['totals']['discount_sen']) }}</td>
        </tr>
    @endif
    <tr><td class="muted">{{ $L['tax'] }}</td><td class="r small muted">{{ $doc['totals']['tax_sen'] > 0 ? $money($doc['totals']['tax_sen']) : $L['no_tax'] }}</td></tr>
    <tr class="grand"><td>{{ $L['total'] }}</td><td class="r maroon">{{ $money($doc['totals']['total_sen']) }}</td></tr>
</table>

@if ($isInvoice && ! empty($doc['installments']))
    <div class="section">
        <div class="label">{{ $L['schedule'] }}</div>
        <table>
            @foreach ($doc['installments'] as $row)
                <tr>
                    <td style="padding: 3px 0; border-bottom: 1px solid #e2d2bd;">{{ $row['label'] }}</td>
                    <td style="padding: 3px 0; border-bottom: 1px solid #e2d2bd;" class="muted">{{ $date($row['due_date']) }}</td>
                    <td style="padding: 3px 0; border-bottom: 1px solid #e2d2bd;" class="r">{{ $money($row['amount_sen']) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endif

@if ($isInvoice && ! empty($doc['bank']['account_no']))
    <div class="section box">
        <div class="label">{{ $L['bank'] }}</div>
        <div>{{ $L['bank_name'] }}: <strong>{{ $doc['bank']['name'] }}</strong></div>
        <div>{{ $L['account_name'] }}: {{ $doc['bank']['account_name'] }}</div>
        <div>{{ $L['account_no'] }}: <strong>{{ $doc['bank']['account_no'] }}</strong></div>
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
