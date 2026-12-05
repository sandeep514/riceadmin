<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Your SNTC subscription plan has expired</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #222; line-height: 1.5;">
    <p>Dear User,</p>

    <p>Your SNTC subscription plan has expired!</p>

    <p>
        We don't want you to miss out on important market updates, live pricing and valuable business opportunities in the Indian rice market.
    </p>

    <p>
        Renew your subscription today to continue enjoying the benefits of the SNTC platform.
    </p>

    <p>Here's what you can continue accessing with an active plan:</p>

    <ul>
        <li>Real-Time Indian Rice Live Pricing (B2B)</li>
        <li>B2B Buy &amp; Sell Platform – Live Sourcing Opportunities</li>
        <li>Latest SNTC News &amp; Market Updates</li>
        <li>Domestic Transport &amp; Freight Services</li>
        <li>Historical Rice Price Data with Graphical Analysis (Up to 2 Years)</li>
        <li>Brand Promotion &amp; Distributorship Opportunities</li>
        <li>Service Provider Directory</li>
        <li>Post Your Buy &amp; Sell Queries and Connect with Business Partners</li>
    </ul>

    <p>
        The rice market moves every day. Stay informed, stay connected and never miss an opportunity.
    </p>

    <p>
        <strong>Renew Your Plan Today and Continue Your SNTC Journey!</strong>
    </p>

    @if(!empty($portalUrl))
        <p>
            <a href="{{ $portalUrl }}" style="display:inline-block;padding:10px 16px;background:#00466a;color:#fff;text-decoration:none;border-radius:4px;">
                Renew Your Plan Today
            </a>
        </p>
        <p style="font-size:0.9em;color:#555;">Or open: {{ $portalUrl }}</p>
    @endif

    <p>
        Regards,<br>
        Team SNTC
    </p>
</body>
</html>
