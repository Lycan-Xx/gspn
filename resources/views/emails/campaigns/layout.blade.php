<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f3;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2933;">
@if ($previewText !== '')
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $previewText }}</div>
@endif

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f6f3;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px;background-color:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e2e8df;">
                <tr>
                    <td style="background-color:#14532d;padding:22px 28px;">
                        <div style="font-size:18px;line-height:1.35;font-weight:700;color:#ffffff;">{{ $brandName }}</div>
                        <div style="font-size:13px;line-height:1.4;color:#bbf7d0;margin-top:4px;">{{ $tagline }}</div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:28px 28px 8px 28px;font-size:16px;line-height:1.6;color:#1f2933;">
                        {!! $body !!}
                    </td>
                </tr>

                <tr>
                    <td style="padding:20px 28px 28px 28px;font-size:12px;line-height:1.6;color:#64748b;border-top:1px solid #e2e8df;">
                        <p style="margin:0 0 8px 0;">
                            @if ($isInvitation)
                                You received this invitation because your email was shared with {{ $brandName }} for outreach.
                            @else
                                You received this email because you asked to hear from {{ $brandName }}.
                            @endif
                        </p>
                        <p style="margin:0;">
                            <a href="{!! $unsubscribeUrl !!}" style="color:#14532d;text-decoration:underline;">Unsubscribe</a>
                            from these emails.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
