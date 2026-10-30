{{-- NexxBuild email, modern look. White page, one column, generous spacing, hairline table. Table-based and
     inline-styled so it renders in Gmail, Outlook and Apple Mail; no JavaScript, no web fonts. --}}
@php
    $font = "-apple-system, 'Segoe UI', Helvetica, Arial, sans-serif";
    $ink = $palette['ink'];
    $muted = $palette['muted'];
    $hair = $palette['hair'];
    $teal = $palette['teal'];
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
<body style="margin:0;padding:0;background:#ffffff;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#ffffff;">{{ $preheader }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#ffffff;">
        <tr>
            <td align="center" style="padding:48px 20px 40px 20px;">
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;">
                    <tr>
                        <td style="padding:0 0 40px 0;">
                            <a href="{{ $brand['website'] }}" style="text-decoration:none;">
                                <img src="{{ $brand['logo_url'] }}" width="168" alt="{{ $brand['name'] }}" style="display:block;border:0;outline:none;height:auto;font-family:{{ $font }};font-size:22px;font-weight:700;color:{{ $ink }};">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="font-family:{{ $font }};font-size:16px;line-height:1.7;color:{{ $ink }};">
                            @if ($greeting)
                                <h1 style="margin:0 0 20px 0;font-size:22px;line-height:1.35;font-weight:600;color:{{ $ink }};">{{ $greeting }}</h1>
                            @endif

                            @foreach ($blocks as $block)
                                @if ($block['type'] === 'line')
                                    <p style="margin:0 0 20px 0;">{{ $block['text'] }}</p>

                                @elseif ($block['type'] === 'reference')
                                    <p style="margin:8px 0 0 0;font-size:14px;line-height:1.4;color:{{ $muted }};">{{ $block['label'] }}</p>
                                    <p style="margin:2px 0 28px 0;font-size:24px;line-height:1.3;font-weight:700;letter-spacing:0.01em;color:{{ $teal }};">{{ $block['value'] }}</p>

                                @elseif ($block['type'] === 'details')
                                    <p style="margin:12px 0 4px 0;font-size:15px;font-weight:600;color:{{ $ink }};">{{ $block['title'] }}</p>
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px 0;">
                                        @foreach ($block['rows'] as $label => $value)
                                            <tr>
                                                <td valign="top" width="46%" style="padding:13px 16px 13px 0;border-bottom:1px solid {{ $hair }};font-size:14px;line-height:1.5;color:{{ $muted }};">{{ $label }}</td>
                                                <td valign="top" align="right" style="padding:13px 0;border-bottom:1px solid {{ $hair }};font-size:15px;line-height:1.5;color:{{ $ink }};">{!! nl2br(e($value)) !!}</td>
                                            </tr>
                                        @endforeach
                                    </table>

                                @elseif ($block['type'] === 'action')
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 28px 0;">
                                        <tr>
                                            <td bgcolor="{{ $teal }}" style="background:{{ $teal }};border-radius:8px;">
                                                <a href="{{ $block['url'] }}" style="display:inline-block;padding:14px 28px;font-family:{{ $font }};font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">{{ $block['label'] }}</a>
                                            </td>
                                        </tr>
                                    </table>

                                @elseif ($block['type'] === 'note')
                                    <p style="margin:0 0 20px 0;font-size:14px;line-height:1.6;color:{{ $muted }};">{{ $block['text'] }}</p>
                                @endif
                            @endforeach

                            <p style="margin:12px 0 0 0;">Kind regards,<br><strong style="font-weight:600;">{{ $brand['name'] }}</strong></p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:36px 0 0 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="border-top:1px solid {{ $hair }};padding-top:20px;font-family:{{ $font }};font-size:13px;line-height:1.75;color:{{ $muted }};">
                                        <span style="color:{{ $ink }};font-weight:600;">{{ $brand['legal_name'] }}</span><br>
                                        @if ($brand['address']){{ $brand['address'] }}<br>@endif
                                        @if ($brand['email'])<a href="mailto:{{ $brand['email'] }}" style="color:{{ $muted }};text-decoration:none;">{{ $brand['email'] }}</a>@endif
                                        @if ($brand['email'] && $brand['phone']) &nbsp;·&nbsp; @endif
                                        @if ($brand['phone']){{ $brand['phone'] }}@endif
                                        @if ($brand['email'] || $brand['phone'])<br>@endif
                                        <a href="{{ $brand['website'] }}" style="color:{{ $muted }};text-decoration:none;">{{ $brand['host'] }}</a>
                                        <br><span style="color:#8a948e;">{{ $brand['copyright'] }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
