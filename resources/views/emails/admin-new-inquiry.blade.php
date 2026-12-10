<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Inquiry — SKARDU ORCHARDS</title>
</head>
<body style="margin:0;padding:20px 12px;background:#F7F5F0;color:#23201E;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#FCFBF8;border:1px solid #DFD7C8;">
        <tr>
            <td style="padding:22px 28px;background:#3B1D1D;color:#F7F5F0;">
                <div style="font-size:11px;letter-spacing:0.16em;text-transform:uppercase;opacity:0.8;">SKARDU ORCHARDS · NEW INQUIRY</div>
                <h1 style="margin:8px 0 0;font-family:Georgia,serif;font-weight:400;font-size:22px;color:#F7F5F0;">
                    {{ ucwords(str_replace('_', ' ', $inquiry->type)) }} from {{ $inquiry->name }}
                </h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.65;">
                <p style="margin:0 0 14px;">
                    <strong>Name:</strong> {{ $inquiry->name }}<br>
                    @if ($inquiry->organization)<strong>Organization:</strong> {{ $inquiry->organization }}<br>@endif
                    <strong>Email:</strong> {{ $inquiry->email }}<br>
                    @if ($inquiry->phone)<strong>Phone / WhatsApp:</strong> {{ $inquiry->phone }}<br>@endif
                    @if ($inquiry->location)<strong>Location:</strong> {{ $inquiry->location }}<br>@endif
                    @if ($inquiry->topic)<strong>Topic:</strong> {{ $inquiry->topic }}<br>@endif
                    @if ($inquiry->estimated_quantity)<strong>Estimated Quantity:</strong> {{ $inquiry->estimated_quantity }}<br>@endif
                </p>

                <div style="padding:14px 16px;background:#F2EDE4;border-left:3px solid #542C2C;margin:16px 0 22px;white-space:pre-line;">{{ $inquiry->message }}</div>

                <a href="{{ $adminInquiryUrl }}" style="display:inline-block;background:#542C2C;color:#F7F5F0;text-decoration:none;padding:11px 22px;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;font-weight:600;">
                    View Inquiry in Admin Portal →
                </a>
            </td>
        </tr>
    </table>
</body>
</html>
