<p>Hello,</p>

<p>
    Please find the attached SNTC daily web users report for
    <strong>{{ $reportDate ?? '' }}</strong> (IST).
</p>

<p>
    Today registered: {{ $counts['today'] ?? 0 }}<br>
    Pending approval: {{ $counts['pending_approval'] ?? 0 }}<br>
    Pending profile: {{ $counts['pending_profile'] ?? 0 }}<br>
    Last 30 days total registrations: {{ $counts['last_30_total'] ?? 0 }}
</p>

<p>The Excel file has four sheets:</p>
<ul>
    <li>Today Registered</li>
    <li>Last 30 Days Counts</li>
    <li>Pending Approval</li>
    <li>Pending Profile</li>
</ul>

<p>Regards,<br>SNTC Team - India</p>
