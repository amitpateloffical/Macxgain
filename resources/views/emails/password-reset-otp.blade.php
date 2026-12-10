<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Good Trade Password Reset</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1d2438;">
  <!-- Preheader (shows as preview text in the inbox) -->
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
    Your Good Trade password reset code is {{ $otp }}. It expires in 10 minutes.
  </div>
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6fb;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border-radius:16px;border:1px solid #e5e9f2;overflow:hidden;">
          <!-- Header -->
          <tr>
            <td bgcolor="#2563eb" style="background-color:#2563eb;background-image:linear-gradient(135deg,#1d4ed8 0%,#2563eb 55%,#3b82f6 100%);padding:28px 32px;text-align:center;">
              @if(isset($message) && file_exists(public_path('logo.png')))
              <div style="margin-bottom:12px;">
                <img src="{{ $message->embed(public_path('logo.png')) }}" alt="Good Trade" width="56" height="56" style="display:inline-block;border-radius:14px;background:#ffffff;padding:6px;box-shadow:0 6px 18px rgba(15,23,42,0.2);" />
              </div>
              @endif
              <div style="font-size:24px;font-weight:800;color:#ffffff;letter-spacing:-0.02em;">
                Good <span style="color:#bfdbfe;">Trade</span>
              </div>
              <div style="font-size:12px;color:#dbeafe;margin-top:4px;font-weight:600;letter-spacing:0.4px;text-transform:uppercase;">
                Password Reset Verification
              </div>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:32px;">
              <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#1d2438;">
                Hello {{ $name }},
              </p>
              <p style="margin:0 0 24px;font-size:14px;line-height:1.65;color:#5c6478;">
                We received a request to reset the password for your Good Trade account. Enter the code below on the password reset page to continue.
              </p>

              <!-- OTP Box -->
              <div style="background-color:#f4f6fb;border:1.5px dashed #3f5bd9;border-radius:12px;padding:20px;text-align:center;margin:0 0 24px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#5c6478;margin-bottom:8px;">
                  Your Reset Code
                </div>
                <div style="font-size:34px;font-weight:800;letter-spacing:10px;color:#3f5bd9;font-family:'Courier New',Courier,monospace;">
                  {{ $otp }}
                </div>
                <div style="font-size:12px;color:#64748b;margin-top:10px;">
                  Valid for <strong>10 minutes</strong>
                </div>
              </div>

              <!-- Security Notice -->
              <div style="background-color:#fef9e7;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:12.5px;line-height:1.6;color:#92400e;margin:0 0 20px;">
                <strong>Never share this code.</strong> Good Trade staff will never ask you for your OTP or password.
              </div>

              <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                <strong>Didn't request this?</strong> You can safely ignore this email. Your password will remain unchanged. If you are worried about your account, please contact our support desk.
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background-color:#f8fafd;border-top:1px solid #e5e9f2;padding:18px 32px;text-align:center;font-size:12px;line-height:1.6;color:#8a94a6;">
              This is an automated message, please do not reply.<br />
              © {{ date('Y') }} Good Trade. All rights reserved. • Built for Indian Markets
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
