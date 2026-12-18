<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $siteName }} Admin Login OTP</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2438;">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
    Your {{ $siteName }} admin login code is {{ $otp }}. It expires in 10 minutes.
  </div>
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6fb;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border-radius:16px;border:1px solid #e5e9f2;overflow:hidden;">
          <tr>
            <td bgcolor="#1e3a8a" style="background-color:#1e3a8a;background-image:linear-gradient(135deg,#1e3a8a 0%,#2563eb 65%,#3b82f6 100%);padding:28px 32px;text-align:center;">
              @if(!empty($siteLogoUrl))
              <div style="margin-bottom:12px;">
                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }}" width="56" height="56" style="display:inline-block;border-radius:14px;background:#ffffff;padding:6px;box-shadow:0 6px 18px rgba(15,23,42,0.2);" />
              </div>
              @endif
              <div style="font-size:24px;font-weight:800;color:#ffffff;letter-spacing:-0.02em;">
                {{ $siteName }}
              </div>
              <div style="font-size:12px;color:#bfdbfe;margin-top:4px;font-weight:700;letter-spacing:0.4px;text-transform:uppercase;">
                Admin Login Verification
              </div>
            </td>
          </tr>

          <tr>
            <td style="padding:32px;">
              <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#1d2438;">
                Hello {{ $name }},
              </p>
              <p style="margin:0 0 24px;font-size:14px;line-height:1.65;color:#5c6478;">
                Someone is trying to sign in to the <strong>{{ $siteName }}</strong> admin panel with your account.
                Enter this one-time password to continue. If this wasn’t you, reject the login and change your password.
              </p>

              <div style="background-color:#f4f6fb;border:1.5px dashed #2563eb;border-radius:12px;padding:20px;text-align:center;margin:0 0 24px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#5c6478;margin-bottom:8px;">
                  Admin Login OTP
                </div>
                <div style="font-size:34px;font-weight:800;letter-spacing:10px;color:#1d4ed8;font-family:'Courier New',Courier,monospace;">
                  {{ $otp }}
                </div>
                <div style="font-size:12px;color:#64748b;margin-top:10px;">
                  Valid for <strong>10 minutes</strong>
                </div>
              </div>

              <div style="background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:12px 14px;font-size:12.5px;line-height:1.6;color:#1e40af;margin:0 0 14px;">
                <strong>Security tip:</strong> Never share this code. Admin access is restricted — only use OTP on the official login page.
              </div>

              <div style="background-color:#fef9e7;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:12.5px;line-height:1.6;color:#92400e;margin:0 0 20px;">
                Wrong OTP attempts will be rejected. After too many failures you’ll need a new code.
              </div>

              <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                If you did not try to log in, you can ignore this email. No session will be created without the correct OTP.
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
