@extends('layouts.main')

@section('content')
@php
    $tab = $tab ?? 'about';
    $window = $window ?? 15;
    $formRoute = $formRoute ?? ($tab === 'expired' ? 'activity.expired-users' : 'activity.about-to-expire-users');
    $pageTitle = $tab === 'expired' ? 'Expired Users' : 'About to Expire Users';
    $pageSmall = $tab === 'expired'
        ? 'Subscribed users whose plan has ended'
        : 'Subscribed users whose plan expires soon';
    $totalCount = (int) ($totalCount ?? $users->count());
    $withEmailCount = (int) ($withEmailCount ?? 0);
@endphp
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            {{ $pageTitle }}
            <small>{{ $pageSmall }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
            <li>Activity Logs</li>
            <li class="active">{{ $pageTitle }}</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-{{ $tab === 'expired' ? 'red' : 'yellow' }}">
                        <i class="fa fa-{{ $tab === 'expired' ? 'calendar-times-o' : 'hourglass-half' }}"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $tab === 'expired' ? 'Expired users' : 'About to expire' }}</span>
                        <span class="info-box-number">{{ number_format($totalCount) }}</span>
                        <span class="text-muted" style="font-size:12px;">
                            {{ number_format($withEmailCount) }} with email (can be mailed)
                            @if($tab === 'about')
                                · window: next {{ (int) $window }} day(s)
                            @endif
                        </span>
                    </div>
                </div>
            </div>
            @if($tab === 'about')
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-aqua"><i class="fa fa-bell"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Due today (auto 7 / 3 / 1)</span>
                            <span class="info-box-number" style="font-size:18px;">
                                7d {{ (int) ($dueReminderCounts[7] ?? 0) }}
                                · 3d {{ (int) ($dueReminderCounts[3] ?? 0) }}
                                · 1d {{ (int) ($dueReminderCounts[1] ?? 0) }}
                            </span>
                            <span class="text-muted" style="font-size:12px;">Scheduled daily 10:00 IST</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-green"><i class="fa fa-paper-plane"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Reminder</span>
                            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;">
                                @foreach([7, 3, 1] as $sampleDays)
                                    <form
                                        method="POST"
                                        action="{{ route('activity.about-to-expire-users.sample') }}"
                                        onsubmit="return confirm('Send a sample {{ $sampleDays }}-day reminder to info@sntcgroup.com?');"
                                    >
                                        @csrf
                                        <input type="hidden" name="days" value="{{ $sampleDays }}">
                                        <input type="hidden" name="source" value="{{ $source ?? 'all' }}">
                                        <input type="hidden" name="window" value="{{ $window }}">
                                        <button type="submit" class="btn btn-default btn-xs">Sample {{ $sampleDays }}d</button>
                                    </form>
                                @endforeach
                                <form
                                    method="POST"
                                    action="{{ route('activity.about-to-expire-users.resend') }}"
                                    onsubmit="return confirm('Send about-to-expire reminder to {{ $withEmailCount }} user(s) in next {{ (int) $window }} day(s)?');"
                                >
                                    @csrf
                                    <input type="hidden" name="source" value="{{ $source ?? 'all' }}">
                                    <input type="hidden" name="window" value="{{ $window }}">
                                    <button type="submit" class="btn btn-primary btn-xs" {{ $withEmailCount < 1 ? 'disabled' : '' }}>
                                        Send to window
                                    </button>
                                </form>
                                <form
                                    method="POST"
                                    action="{{ route('activity.about-to-expire-users.run') }}"
                                    onsubmit="return confirm('Queue today\'s automatic 7/3/1-day reminders now?');"
                                >
                                    @csrf
                                    <input type="hidden" name="source" value="{{ $source ?? 'all' }}">
                                    <input type="hidden" name="window" value="{{ $window }}">
                                    <button type="submit" class="btn btn-success btn-xs">Run today 7/3/1</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-aqua"><i class="fa fa-envelope"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">With email</span>
                            <span class="info-box-number">{{ number_format($withEmailCount) }}</span>
                            <span class="text-muted" style="font-size:12px;">Eligible for expired-plan reminder</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-green"><i class="fa fa-paper-plane"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Reminder</span>
                            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;">
                                <form
                                    method="POST"
                                    action="{{ route('activity.expired-users.sample') }}"
                                    onsubmit="return confirm('Send a sample expired-plan reminder to info@sntcgroup.com?');"
                                >
                                    @csrf
                                    <button type="submit" class="btn btn-default btn-sm">
                                        <i class="fa fa-eye"></i> Sample to info@sntc
                                    </button>
                                </form>
                                <form
                                    method="POST"
                                    action="{{ route('activity.expired-users.resend') }}"
                                    onsubmit="return confirm('Send expired-plan reminder to {{ $withEmailCount }} user(s) with email?');"
                                >
                                    @csrf
                                    <input type="hidden" name="source" value="{{ $source ?? 'all' }}">
                                    <button type="submit" class="btn btn-primary btn-sm" {{ $withEmailCount < 1 ? 'disabled' : '' }}>
                                        <i class="fa fa-envelope"></i> Send reminder
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">{{ $pageTitle }}</h3>
                    </div>

                    <div style="padding:10px;">
                        <form method="GET" action="{{ route($formRoute) }}" class="form-inline" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                            <div class="form-group">
                                <label for="source" style="margin-right:5px;">Source</label>
                                <select name="source" id="source" class="form-control">
                                    @foreach($sources as $key => $label)
                                        <option value="{{ $key }}" {{ ($source ?? 'all') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if($tab === 'about')
                                <div class="form-group">
                                    <label for="window" style="margin-right:5px;">Window</label>
                                    <select name="window" id="window" class="form-control">
                                        @foreach($windows as $key => $label)
                                            <option value="{{ $key }}" {{ (int) $window === (int) $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                        </form>
                        <p class="text-muted" style="margin-top:8px;margin-bottom:0;">
                            @if($tab === 'about')
                                Expiry between {{ $today->timezone('Asia/Kolkata')->format('d M Y') }}
                                and {{ $until->timezone('Asia/Kolkata')->format('d M Y') }} IST
                                ({{ $users->count() }} listed). Uses web <code>period_end</code> or app <code>expired_on</code>.
                            @else
                                Expiry before {{ $today->timezone('Asia/Kolkata')->format('d M Y') }} IST
                                ({{ $users->count() }} listed). Uses web <code>period_end</code> or app <code>expired_on</code>.
                            @endif
                        </p>
                    </div>

                    <div class="box-body">
                        <div class="table-responsive">
                            <table id="example2" class="display" style="width:100%;">
                                <thead>
                                    <tr>
                                        <th style="text-align:center;">Name</th>
                                        <th style="text-align:center;">Email</th>
                                        <th style="text-align:center;">Phone</th>
                                        <th style="text-align:center;">Source</th>
                                        <th style="text-align:center;">Role</th>
                                        <th style="text-align:center;">Category</th>
                                        <th style="text-align:center;">Expiry Date</th>
                                        <th style="text-align:center;">Days {{ $tab === 'expired' ? 'Overdue' : 'Left' }}</th>
                                        <th style="text-align:center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($users as $user)
                                        @php
                                            $expiryRaw = $user->effective_expiry ?? $user->subscription_period_end ?? $user->expired_on;
                                            $expiry = $expiryRaw ? \Illuminate\Support\Carbon::parse($expiryRaw, 'Asia/Kolkata')->startOfDay() : null;
                                            $days = $expiry
                                                ? (int) $today->copy()->startOfDay()->diffInDays($expiry, false)
                                                : null;
                                        @endphp
                                        <tr>
                                            <td style="text-align:center;">{{ $user->name ?? '--' }}</td>
                                            <td style="text-align:center;">{{ $user->email ?? '--' }}</td>
                                            <td style="text-align:center;">{{ $user->phone ?: ($user->mobile ?? '--') }}</td>
                                            <td style="text-align:center;">@include('activity_logs._source_badge', ['user' => $user])</td>
                                            <td style="text-align:center;">
                                                {{ $user->role_rel->role_name ?? ($user->role_rel_usd->role_name ?? '--') }}
                                            </td>
                                            <td style="text-align:center;">
                                                {{ $user->getWebBusinessDetails->getCategoryDetails->category
                                                    ?? ($user->bagVendor->name ?? '--') }}
                                            </td>
                                            <td style="text-align:center;">
                                                {{ $expiry ? $expiry->format('d-m-Y') : '--' }}
                                            </td>
                                            <td style="text-align:center;">
                                                @if($days === null)
                                                    --
                                                @elseif($tab === 'expired')
                                                    {{ abs($days) }}
                                                @else
                                                    {{ max(0, $days) }}
                                                @endif
                                            </td>
                                            <td style="text-align:center;">
                                                <a href="{{ route('view.user', $user->id) }}" class="btn btn-info btn-xs">View</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">
                                                @if($tab === 'about')
                                                    No users about to expire in this window.
                                                @else
                                                    No expired users found.
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
