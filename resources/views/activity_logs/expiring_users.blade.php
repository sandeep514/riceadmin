@extends('layouts.main')

@section('content')
@php
    $tab = $tab ?? 'about';
    $window = $window ?? 15;
@endphp
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Expiring / Expired Users
            <small>Subscription / plan expiry</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
            <li>Activity Logs</li>
            <li class="active">Expiring / Expired Users</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Users by expiry status</h3>
                    </div>

                    <div style="padding:10px 10px 0;">
                        <ul class="nav nav-tabs">
                            <li class="{{ $tab === 'about' ? 'active' : '' }}">
                                <a href="{{ route('activity.expiring-users', ['tab' => 'about', 'source' => $source ?? 'all', 'window' => $window]) }}">
                                    About to Expire
                                </a>
                            </li>
                            <li class="{{ $tab === 'expired' ? 'active' : '' }}">
                                <a href="{{ route('activity.expiring-users', ['tab' => 'expired', 'source' => $source ?? 'all', 'window' => $window]) }}">
                                    Expired Users
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div style="padding:10px;">
                        <form method="GET" action="{{ route('activity.expiring-users') }}" class="form-inline" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                            <input type="hidden" name="tab" value="{{ $tab }}">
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
                            @else
                                <input type="hidden" name="window" value="{{ $window }}">
                            @endif
                            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                        </form>
                        <p class="text-muted" style="margin-top:8px;margin-bottom:0;">
                            @if($tab === 'about')
                                Expiry between {{ $today->timezone('Asia/Kolkata')->format('d M Y') }}
                                and {{ $until->timezone('Asia/Kolkata')->format('d M Y') }} IST
                                ({{ $users->count() }} users). Uses web <code>period_end</code> or app <code>expired_on</code>.
                            @else
                                Expiry before {{ $today->timezone('Asia/Kolkata')->format('d M Y') }} IST
                                ({{ $users->count() }} users). Uses web <code>period_end</code> or app <code>expired_on</code>.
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
