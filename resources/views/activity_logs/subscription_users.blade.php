@extends('layouts.main')

@section('content')
@php
    $listType = $listType ?? 'trial';
    $formRoute = $formRoute ?? ($listType === 'subscribed' ? 'activity.subscribed-users' : 'activity.trial-users');
    $pageTitle = $pageTitle ?? ($listType === 'subscribed' ? 'Subscribed Users' : 'Trial Users');
    $pageSmall = $pageSmall ?? '';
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
                    <span class="info-box-icon bg-{{ $listType === 'trial' ? 'yellow' : 'green' }}">
                        <i class="fa fa-{{ $listType === 'trial' ? 'gift' : 'check-circle' }}"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $pageTitle }}</span>
                        <span class="info-box-number">{{ number_format($users->count()) }}</span>
                        <span class="text-muted" style="font-size:12px;">
                            Since {{ $from->timezone('Asia/Kolkata')->format('d M Y') }} IST
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-envelope"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">With email</span>
                        <span class="info-box-number">{{ number_format($users->filter(fn ($u) => filled($u->email))->count()) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-purple"><i class="fa fa-globe"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Web / App</span>
                        <span class="info-box-number" style="font-size:18px;">
                            {{ $users->where('userType', 2)->count() }} / {{ $users->where('userType', 1)->count() }}
                        </span>
                    </div>
                </div>
            </div>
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
                                <label for="period" style="margin-right:5px;">Period</label>
                                <select name="period" id="period" class="form-control">
                                    @foreach($periods as $key => $label)
                                        <option value="{{ $key }}" {{ ($period ?? '1y') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="source" style="margin-right:5px;">Source</label>
                                <select name="source" id="source" class="form-control">
                                    @foreach($sources as $key => $label)
                                        <option value="{{ $key }}" {{ ($source ?? 'all') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                            <a href="{{ route($formRoute) }}" class="btn btn-default btn-sm">Clear</a>
                        </form>
                        <p class="text-muted" style="margin-top:8px;margin-bottom:0;">
                            {{ $users->count() }} users matched
                            (since {{ $from->timezone('Asia/Kolkata')->format('d M Y') }} IST).
                            @if($listType === 'trial')
                                Web: trial subscription only (no paid). App: <code>transaction_id = trial</code>.
                            @else
                                Web: paid / non-trial subscription. App: plan set and not trial.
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
                                        <th style="text-align:center;">Plan type</th>
                                        <th style="text-align:center;">Period start</th>
                                        <th style="text-align:center;">Period end</th>
                                        <th style="text-align:center;">Joined (IST)</th>
                                        <th style="text-align:center;">Role</th>
                                        <th style="text-align:center;">Category</th>
                                        <th style="text-align:center;">Status</th>
                                        <th style="text-align:center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($users as $user)
                                        @php
                                            $sub = $user->getWebUserSubscription;
                                            $planType = $sub
                                                ? (trim((string) ($sub->subscription_type ?? '')) !== ''
                                                    ? ucfirst(str_replace('_', ' ', (string) $sub->subscription_type))
                                                    : 'Paid')
                                                : ((string) ($user->transaction_id ?? '') === 'trial'
                                                    ? 'Trial (app)'
                                                    : (($user->planId ?? null) ? 'Paid (app)' : '--'));
                                            $periodStart = $sub && $sub->period_start
                                                ? \Illuminate\Support\Carbon::parse($sub->period_start)->format('d-m-Y')
                                                : '--';
                                            $periodEnd = null;
                                            if ($sub && $sub->period_end) {
                                                $periodEnd = \Illuminate\Support\Carbon::parse($sub->period_end)->format('d-m-Y');
                                            } elseif (! empty($user->expired_on)) {
                                                $periodEnd = \Illuminate\Support\Carbon::parse($user->expired_on)->format('d-m-Y');
                                            }
                                        @endphp
                                        <tr>
                                            <td style="text-align:center;">{{ $user->name ?? '--' }}</td>
                                            <td style="text-align:center;">{{ $user->email ?? '--' }}</td>
                                            <td style="text-align:center;">{{ $user->phone ?: ($user->mobile ?? '--') }}</td>
                                            <td style="text-align:center;">@include('activity_logs._source_badge', ['user' => $user])</td>
                                            <td style="text-align:center;">{{ $planType }}</td>
                                            <td style="text-align:center;">{{ $periodStart }}</td>
                                            <td style="text-align:center;">{{ $periodEnd ?? '--' }}</td>
                                            <td style="text-align:center;">
                                                {{ $user->created_at ? \Illuminate\Support\Carbon::parse($user->created_at)->timezone('Asia/Kolkata')->format('d-m-Y H:i') : '--' }}
                                            </td>
                                            <td style="text-align:center;">
                                                {{ $user->role_rel->role_name ?? ($user->role_rel_usd->role_name ?? '--') }}
                                            </td>
                                            <td style="text-align:center;">
                                                {{ $user->getWebBusinessDetails->getCategoryDetails->category
                                                    ?? ($user->bagVendor->name ?? '--') }}
                                            </td>
                                            <td style="text-align:center;">
                                                @if((int) ($user->is_deactivated ?? 0) === 1 && (int) ($user->is_active_by_admin ?? 0) === 0)
                                                    <span class="label label-danger">Rejected</span>
                                                @elseif((int) ($user->is_deactivated ?? 0) === 1)
                                                    <span class="label label-danger">Deactivated</span>
                                                @elseif((int) ($user->is_active_by_admin ?? 0) === 1 || (int) ($user->status ?? 0) === 1)
                                                    <span class="label label-success">Active</span>
                                                @else
                                                    <span class="label label-warning">Pending</span>
                                                @endif
                                            </td>
                                            <td style="text-align:center;">
                                                <a href="{{ route('view.user', $user->id) }}" class="btn btn-info btn-xs">View</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="12" class="text-center text-muted">No users for the selected filters.</td>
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
