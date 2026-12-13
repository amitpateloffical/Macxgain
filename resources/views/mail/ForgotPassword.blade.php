<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $siteName }} - Set Password</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2438;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6fb;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border-radius:16px;border:1px solid #e5e9f2;overflow:hidden;">
          <tr>
            <td bgcolor="#2563eb" style="background-color:#2563eb;background-image:linear-gradient(135deg,#1d4ed8 0%,#2563eb 55%,#3b82f6 100%);padding:28px 32px;text-align:center;">
              @if(isset($message) && !empty($siteLogoPath))
              <div style="margin-bottom:12px;">
                <img src="{{ $message->embed($siteLogoPath) }}" alt="{{ $siteName }}" width="56" height="56" style="display:inline-block;border-radius:14px;background:#ffffff;padding:6px;box-shadow:0 6px 18px rgba(15,23,42,0.2);" />
              </div>
              @endif
              <div style="font-size:24px;font-weight:800;color:#ffffff;letter-spacing:-0.02em;">
                {{ $siteName }}
              </div>
              <div style="font-size:12px;color:#dbeafe;margin-top:4px;font-weight:600;letter-spacing:0.4px;text-transform:uppercase;">
                Set Password
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#1d2438;">
                Hello {{ $name }},
              </p>
              <p style="margin:0 0 24px;font-size:14px;line-height:1.65;color:#5c6478;">
                Click the button below to set a new password for your {{ $siteName }} account. This link is valid for <strong>2 days</strong>.
              </p>
              <div style="text-align:center;margin:0 0 24px;">
                <a href="{{ $resetLink }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;padding:12px 28px;border-radius:999px;text-decoration:none;font-weight:700;font-size:14px;">
                  Set Password
                </a>
              </div>
              <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                If you did not request this, you can safely ignore this email.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#f8fafd;border-top:1px solid #e5e9f2;padding:18px 32px;text-align:center;font-size:12px;line-height:1.6;color:#8a94a6;">
              This is an automated message, please do not reply.<br />
              © {{ date('Y') }} {{ $siteName }}. All rights reserved.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
