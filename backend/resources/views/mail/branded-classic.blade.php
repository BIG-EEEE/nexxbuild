{{-- NexxBuild email, classic look: a boxed card on a soft canvas with a teal rule under the logo. Table-based and
     inline-styled so it renders in Gmail, Outlook and Apple Mail; no JavaScript, no web fonts. --}}
@php
    $font = "-apple-system, 'Segoe UI', Helvetica, Arial, sans-serif";
    $ink = $palette['ink'];
    $muted = $palette['muted'];
    $line = $palette['hair'];
    $accent = $palette['teal'];
    $canvas = $palette['canvas'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $canvas }};">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:{{ $canvas }};">{{ $preheader }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $canvas }};">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid {{ $line }};">
                    <tr>
                        <td style="padding:28px 36px 22px 36px;border-bottom:3px solid {{ $accent }};">
                            <a href="{{ $brand['website'] }}" style="text-decoration:none;">
                                <img src="{{ $brand['logo_url'] }}" width="170" alt="{{ $brand['name'] }}" style="display:block;border:0;outline:none;height:auto;font-family:{{ $font }};font-size:20px;font-weight:700;color:{{ $ink }};">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:32px 36px 8px 36px;font-family:{{ $font }};font-size:16px;line-height:1.6;color:{{ $ink }};">
                            @if ($greeting)
                                <h1 style="margin:0 0 18px 0;font-size:22px;line-height:1.3;font-weight:700;color:{{ $ink }};">{{ $greeting }}</h1>
                            @endif

                            @foreach ($blocks as $block)
                                @if ($block['type'] === 'line')
                                    <p style="margin:0 0 16px 0;">{{ $block['text'] }}</p>

                                @elseif ($block['type'] === 'reference')
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 22px 0;">
                                        <tr>
                                            <td style="border:1px solid {{ $line }};border-left:4px solid {{ $accent }};padding:14px 18px;">
                                                <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:{{ $muted }};">{{ $block['label'] }}</div>
                                                <div style="margin-top:4px;font-size:20px;font-weight:700;letter-spacing:0.02em;color:{{ $ink }};">{{ $block['value'] }}</div>
                                            </td>
                                        </tr>
                                    </table>

                                @elseif ($block['type'] === 'details')
                                    <h2 style="margin:8px 0 8px 0;font-size:13px;letter-spacing:0.08em;text-transform:uppercase;color:{{ $muted }};font-weight:700;">{{ $block['title'] }}</h2>
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;border-top:1px solid {{ $line }};">
                                        @foreach ($block['rows'] as $label => $value)
                                            <tr>
                                                <td valign="top" width="46%" style="padding:10px 12px 10px 0;border-bottom:1px solid {{ $line }};font-size:14px;color:{{ $muted }};">{{ $label }}</td>
                                                <td valign="top" align="right" style="padding:10px 0;border-bottom:1px solid {{ $line }};font-size:15px;color:{{ $ink }};">{!! nl2br(e($value)) !!}</td>
                                            </tr>
                                        @endforeach
                                    </table>

                                @elseif ($block['type'] === 'action')
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px 0;">
                                        <tr>
                                            <td bgcolor="{{ $accent }}" style="background:{{ $accent }};border-radius:4px;">
                                                <a href="{{ $block['url'] }}" style="display:inline-block;padding:13px 26px;font-family:{{ $font }};font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">{{ $block['label'] }}</a>
                                            </td>
                                        </tr>
                                    </table>

                                @elseif ($block['type'] === 'note')
                                    <p style="margin:0 0 16px 0;font-size:14px;color:{{ $muted }};">{{ $block['text'] }}</p>
                                @endif
                            @endforeach

                            <p style="margin:24px 0 28px 0;">Kind regards,<br><strong>{{ $brand['name'] }}</strong></p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:22px 36px 28px 36px;border-top:1px solid {{ $line }};font-family:{{ $font }};font-size:13px;line-height:1.7;color:{{ $muted }};">
                            <strong style="color:{{ $ink }};">{{ $brand['legal_name'] }}</strong><br>
                            @if ($brand['address']){{ $brand['address'] }}<br>@endif
                            @if ($brand['email'])<a href="mailto:{{ $brand['email'] }}" style="color:{{ $muted }};">{{ $brand['email'] }}</a>@endif
                            @if ($brand['email'] && $brand['phone']) &nbsp;·&nbsp; @endif
                            @if ($brand['phone']){{ $brand['phone'] }}@endif
                            @if ($brand['email'] || $brand['phone'])<br>@endif
                            <a href="{{ $brand['website'] }}" style="color:{{ $muted }};">{{ $brand['host'] }}</a>
                            <br><span style="color:#8a948e;">{{ $brand['copyright'] }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
