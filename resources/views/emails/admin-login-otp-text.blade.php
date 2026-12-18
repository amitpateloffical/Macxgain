{{ $siteName }} - Admin Login Verification

Hello {{ $name }},

Someone is trying to sign in to the {{ $siteName }} admin panel with your account.
Use the one-time password below to continue.

Admin Login OTP: {{ $otp }}
Valid for 10 minutes.

Never share this code. Wrong OTP attempts will be rejected.

If you did not try to log in, ignore this email. No session will be created without the correct OTP.

--
This is an automated message, please do not reply.
© {{ date('Y') }} {{ $siteName }}. All rights reserved.
