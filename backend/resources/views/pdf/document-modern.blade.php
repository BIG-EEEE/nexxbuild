<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $doc->type->title() }} {{ $doc->number }}</title>
    <style>
        @font-face { font-family: 'Bricolage'; font-weight: normal; src: url('{{ $fontDir }}/BricolageGrotesque-Variable.ttf') format('truetype'); }
        @page { margin: 48px 56px 76px 56px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.65; color: {{ $palette['ink'] }}; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; text-align: left; }
        .display { font-family: 'Bricolage', 'DejaVu Sans', sans-serif; }
        h1 { font-size: 26px; line-height: 1.1; margin: 0; font-weight: normal; color: {{ $palette['teal'] }}; }
        h2 { page-break-after: avoid; font-size: 10px; margin: 22px 0 5px 0; font-weight: bold; letter-spacing: 0.06em; text-transform: uppercase; color: {{ $palette['muted'] }}; }
        .muted { color: {{ $palette['muted'] }}; }
        .num { text-align: right; white-space: nowrap; }
        .facts td { padding: 6px 14px 6px 0; border-bottom: 1px solid {{ $palette['hair'] }}; word-wrap: break-word; }
        .facts td.k { width: 26%; color: {{ $palette['muted'] }}; }
        .lines th { padding: 0 8px 8px 0; border-bottom: 1px solid {{ $palette['ink'] }}; font-size: 8.5px; font-weight: normal; color: {{ $palette['muted'] }}; }
        .lines td { padding: 8px 8px 8px 0; border-bottom: 1px solid {{ $palette['hair'] }}; word-wrap: break-word; }
        .totals { margin-top: 14px; }
        .totals td { padding: 5px 0; }
        .grand td { padding-top: 10px; border-top: 2px solid {{ $palette['teal'] }}; font-size: 13px; font-weight: bold; }
        .box { border: 1px solid {{ $palette['hair'] }}; padding: 10px 12px; word-wrap: break-word; }
        .stamp { display: inline-block; border: 1px solid {{ $palette['teal'] }}; color: {{ $palette['teal'] }}; padding: 2px 9px; font-size: 9px; font-weight: bold; letter-spacing: 0.08em; text-transform: uppercase; }
        .footer { position: fixed; left: 0; right: 0; bottom: -56px; font-size: 8px; color: {{ $palette['muted'] }}; border-top: 1px solid {{ $palette['hair'] }}; padding-top: 9px; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width:50%;">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $brand['name'] }}" style="width:150px; height:auto;">
                @else
                    <div class="display" style="font-size:18px;">{{ $brand['name'] }}</div>
                @endif
            </td>
            <td style="width:50%; text-align:right;">
                <h1 class="display">{{ $doc->type->title() }}</h1>
                <div style="margin-top:8px;">@if ($doc->sample)<span class="stamp">Sample, not a real document</span>@endif @if ($doc->type === \App\Support\Documents\DocumentType::Receipt)<span class="stamp">Paid</span>@endif</div>
            </td>
        </tr>
    </table>

    <table style="margin-top:22px;">
        <tr>
            <td style="width:50%;">
                <div class="muted" style="font-size:9px;">{{ $doc->type->numberLabel() }}</div>
                <div class="display" style="font-size:17px;">{{ $doc->number }}</div>
                @if ($doc->reference)<div class="muted" style="margin-top:4px;">Reference {{ $doc->reference }}</div>@endif
            </td>
            <td style="width:50%; text-align:right;">
                <div><span class="muted">Date</span> &nbsp; {{ $doc->issuedOn->format('j F Y') }}</div>
                @if ($doc->dueOn)<div><span class="muted">Due</span> &nbsp; <strong>{{ $doc->dueOn->format('j F Y') }}</strong></div>@endif
            </td>
        </tr>
    </table>

    <h2>{{ $doc->type === \App\Support\Documents\DocumentType::Invoice ? 'Bill to' : 'Client' }}</h2>
    <table class="facts" style="border-top:1px solid {{ $palette['hair'] }};">
        @foreach ($doc->clientFacts() as $label => $value)
            <tr><td class="k">{{ $label }}</td><td>{!! nl2br(e($value)) !!}</td></tr>
        @endforeach
    </table>

    <h2>{{ $doc->type === \App\Support\Documents\DocumentType::Receipt ? 'Paid for' : 'Items' }}</h2>
    <table class="lines">
        <thead>
            <tr>
                <th>Description</th>
                <th class="num" style="width:9%;">Qty</th>
                <th class="num" style="width:18%;">Unit price</th>
                <th class="num" style="width:18%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($doc->lines as $line)
                <tr>
                    <td>
                        {{ $line['description'] }}
                        @if (! empty($line['detail']))<div class="muted" style="font-size:9px;">{{ $line['detail'] }}</div>@endif
                    </td>
                    <td class="num">{{ $line['quantity'] }}</td>
                    <td class="num">{{ $doc->money($line['unit']) }}</td>
                    <td class="num">{{ $doc->money($line['quantity'] * $line['unit']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td style="width:52%;"></td>
            <td>
                <table>
                    <tr><td class="muted">Subtotal</td><td class="num">{{ $doc->money($doc->subtotal()) }}</td></tr>
                    @if ($doc->discount > 0)<tr><td class="muted">Discount</td><td class="num">-{{ $doc->money($doc->discount) }}</td></tr>@endif
                    @if ($doc->taxRate > 0)<tr><td class="muted">{{ $doc->taxLabel }} ({{ rtrim(rtrim(number_format($doc->taxRate, 2), '0'), '.') }}%)</td><td class="num">{{ $doc->money($doc->tax()) }}</td></tr>@endif
                    <tr class="grand"><td>Total</td><td class="num">{{ $doc->money($doc->total()) }}</td></tr>
                    @if ($doc->type === \App\Support\Documents\DocumentType::Receipt)
                        <tr><td class="muted">Amount paid</td><td class="num">{{ $doc->money($doc->total()) }}</td></tr>
                    @elseif ($doc->type === \App\Support\Documents\DocumentType::Invoice)
                        <tr><td><strong>Amount due</strong></td><td class="num"><strong>{{ $doc->money($doc->balanceDue()) }}</strong></td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    @if (count($doc->paymentFacts()))
        <h2>{{ $doc->type === \App\Support\Documents\DocumentType::Receipt ? 'Payment' : 'How to pay' }}</h2>
        <table class="facts" style="border-top:1px solid {{ $palette['hair'] }};">
            @foreach ($doc->paymentFacts() as $label => $value)
                <tr><td class="k">{{ $label }}</td><td>{{ $value }}</td></tr>
            @endforeach
        </table>
    @endif

    @if ($doc->notes)
        <div style="page-break-inside: avoid;">
            <h2>Notes</h2>
            <div class="box">{!! nl2br(e($doc->notes)) !!}</div>
        </div>
    @endif

    <div class="footer">
        <table>
            <tr>
                <td>
                    <strong style="color:{{ $palette['ink'] }};">{{ $brand['legal_name'] }}</strong>
                    @if ($brand['address']) &nbsp;·&nbsp; {{ str_replace("\n", ', ', $brand['address']) }}@endif
                    <br>
                    @if ($brand['email']){{ $brand['email'] }}@endif
                    @if ($brand['email'] && $brand['phone']) &nbsp;·&nbsp; @endif
                    @if ($brand['phone']){{ $brand['phone'] }}@endif
                    @if ($brand['email'] || $brand['phone']) &nbsp;·&nbsp; @endif
                    {{ $brand['host'] }}
                </td>
                <td style="text-align:right; width:150px; white-space:nowrap;">{{ $doc->number }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
