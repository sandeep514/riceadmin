<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Complete your SNTC profile</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #222; line-height: 1.5;">
    <p>Dear {{ $userName }},</p>

    <p>Thank you for registering with SNTC.</p>

    <p>
        Your account is still incomplete. Please log in and complete your profile
        (personal and business details) so you can continue using SNTC services.
    </p>

    @if(!empty($portalUrl))
        <p>
            <a href="{{ $portalUrl }}" style="display:inline-block;padding:10px 16px;background:#00466a;color:#fff;text-decoration:none;border-radius:4px;">
                Complete your profile
            </a>
        </p>
        <p style="font-size:0.9em;color:#555;">Or open: {{ $portalUrl }}</p>
    @endif

    <p>
        Regards,<br>
        <strong>SNTC Team - India</strong>
    </p>
</body>
</html>
