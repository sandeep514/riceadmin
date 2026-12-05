<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Your SNTC subscription is set to expire soon</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #222; line-height: 1.5;">
    <p>Dear User,</p>

    <p>
        Your SNTC subscription is set to expire in {{ (int) ($daysLeft ?? 7) }} {{ (int) ($daysLeft ?? 7) === 1 ? 'day' : 'days' }}.
    </p>

    <p>
        We hope SNTC has been helping you stay updated with the Indian rice market and explore new business opportunities.
    </p>

    <p>
        To continue enjoying uninterrupted access to our platform, we encourage you to renew your subscription before the expiry date.
    </p>

    <p>Here's what you can continue to access with SNTC:</p>

    <ul>
        <li>Real-Time Indian Rice Prices – Stay updated with the latest market rates.</li>
        <li>B2B Buy &amp; Sell Platform – Explore buying, selling and sourcing opportunities.</li>
        <li>Market News &amp; Updates – Get the latest rice market developments.</li>
        <li>Historical Price Data – Track market price movements and trends.</li>
        <li>Domestic Transport Freight – Access transport-related information.</li>
        <li>Business Opportunities – Connect with buyers, sellers and service providers.</li>
    </ul>

    <p>
        Don't miss out on valuable market updates and business opportunities!
    </p>

    <p>
        Renew your subscription today and continue your journey with SNTC without interruption.
    </p>

    @if(!empty($portalUrl))
        <p>
            <a href="{{ $portalUrl }}" style="display:inline-block;padding:10px 16px;background:#00466a;color:#fff;text-decoration:none;border-radius:4px;">
                Renew Your Subscription
            </a>
        </p>
        <p style="font-size:0.9em;color:#555;">Or open: {{ $portalUrl }}</p>
    @endif

    <p>
        For any assistance regarding subscription plans or renewal, feel free to contact our team.
    </p>

    <p>
        Best Regards,<br>
        Team SNTC
    </p>

    <p style="font-size:0.9em;color:#555;">
        Real-Time Indian Rice Prices. Buy, Sell, Source &amp; Procure — All on One Platform.
    </p>
</body>
</html>
