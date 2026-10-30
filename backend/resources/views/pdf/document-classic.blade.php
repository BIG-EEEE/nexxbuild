<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $doc->type->title() }} {{ $doc->number }}</title>
    <style>
        @font-face { font-family: 'Bricolage'; font-weight: normal; src: url('{{ $fontDir }}/BricolageGrotesque-Variable.ttf') format('truetype'); }
        @page { margin: 36px 48px 76px 48px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.6; color: {{ $palette['ink'] }}; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; text-align: left; }
        .display { font-family: 'Bricolage', 'DejaVu Sans', sans-serif; }
        .band { background: {{ $palette['teal'] }}; color: #ffffff; padding: 18px 22px; }
        .band h1 { font-size: 24px; line-height: 1.1; margin: 0; font-weight: normal; color: #ffffff; }
        h2 { page-break-after: avoid; font-size: 9px; margin: 16px 0 5px 0; font-weight: bold; letter-spacing: 0.08em; text-transform: uppercase; color: {{ $palette['teal'] }}; }
        .muted { color: {{ $palette['muted'] }}; }
        .num { text-align: right; white-space: nowrap; }
        .facts td { padding: 7px 12px 7px 0; border-bottom: 1px solid {{ $palette['hair'] }}; word-wrap: break-word; }
        .facts td.k { width: 26%; color: {{ $palette['muted'] }}; }
        .lines th { padding: 8px 10px; background: {{ $palette['canvas'] }}; border-top: 1px solid {{ $palette['hair'] }}; border-bottom: 1px solid {{ $palette['hair'] }}; font-size: 8.5px; font-weight: bold; color: {{ $palette['muted'] }}; text-transform: uppercase; letter-spacing: 0.05em; }
        .lines td { padding: 9px 10px; border-bottom: 1px solid {{ $palette['hair'] }}; word-wrap: break-word; }
        .totalbox { border: 1px solid {{ $palette['hair'] }}; border-left: 4px solid {{ $palette['teal'] }}; background: {{ $palette['canvas'] }}; padding: 10px 14px; margin-top: 14px; }
        .totalbox td { padding: 4px 0; }
        .grand td { padding-top: 8px; font-size: 13px; font-weight: bold; color: {{ $palette['teal'] }}; }
        .box { border: 1px solid {{ $palette['hair'] }}; padding: 10px 12px; word-wrap: break-word; }
        .stamp { display: inline-block; border: 1px solid #ffffff; color: #ffffff; padding: 2px 9px; font-size: 9px; font-weight: bold; letter-spacing: 0.08em; text-transform: uppercase; }
        .footer { position: fixed; left: 0; right: 0; bottom: -56px; font-size: 8px; color: {{ $palette['muted'] }}; border-top: 3px solid {{ $palette['teal'] }}; padding-top: 9px; }
    </style>
</head>
<body>
    <table style="margin-bottom:14px;">
        <tr>
            <td style="width:50%;">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $brand['name'] }}" style="width:160px; height:auto;">
                @else
                    <div class="display" style="font-size:18px;">{{ $brand['name'] }}</div>
                @endif
            </td>
            <td style="width:50%; text-align:right;" class="muted">
                {{ $brand['legal_name'] }}<br>
                @if ($brand['address']){{ str_replace("\n", ', ', $brand['address']) }}<br>@endif
                {{ $brand['host'] }}
            </td>
        </tr>
    </table>

    <div class="band">
        <table>
            <tr>
                <td style="width:55%;">
                    <h1 class="display">{{ $doc->type->title() }}</h1>
                    <div style="margin-top:8px;">@if ($doc->sample)<span class="stamp">Sample, not a real document</span>@endif @if ($doc->type === \App\Support\Documents\DocumentType::Receipt)<span class="stamp">Paid</span>@endif</div>
                </td>
                <td style="width:45%; text-align:right;">
                    <div style="font-size:9px; opacity:0.85;">{{ $doc->type->numberLabel() }}</div>
                    <div class="display" style="font-size:16px;">{{ $doc->number }}</div>
                    <div style="margin-top:4px;">{{ $doc->issuedOn->format('j F Y') }}@if ($doc->dueOn) &nbsp;·&nbsp; Due {{ $doc->dueOn->format('j F Y') }}@endif</div>
                </td>
            </tr>
        </table>
    </div>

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

    <table>
        <tr>
            <td style="width:48%;"></td>
            <td>
                <div class="totalbox">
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
                </div>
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
                    @if ($brand['email']) &nbsp;·&nbsp; {{ $brand['email'] }}@endif
                    @if ($brand['phone']) &nbsp;·&nbsp; {{ $brand['phone'] }}@endif
                    &nbsp;·&nbsp; {{ $brand['host'] }}
                </td>
                <td style="text-align:right; width:150px; white-space:nowrap;">{{ $doc->number }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
