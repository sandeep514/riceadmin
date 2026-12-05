@extends('layouts.main')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Plan Page
            <small>Visited without buy / trial (Web + App)</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
            <li>Activity Logs</li>
            <li class="active">Plan Page</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-yellow"><i class="fa fa-credit-card"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Plan page (no buy/trial)</span>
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
                        <span class="info-box-number">{{ number_format((int) ($withEmailCount ?? $users->filter(fn ($u) => filled($u->email))->count())) }}</span>
                        <span class="text-muted" style="font-size:12px;">Can receive activate-trial mail</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-paper-plane"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Activate free trial</span>
                        <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;">
                            <form
                                method="POST"
                                action="{{ route('activity.plan-page.sample') }}"
                                onsubmit="return confirm('Send a sample activate free-trial mail to info@sntcgroup.com?');"
                            >
                                @csrf
                                <input type="hidden" name="period" value="{{ $period ?? '15d' }}">
                                <input type="hidden" name="source" value="{{ $source ?? 'all' }}">
                                <button type="submit" class="btn btn-default btn-sm">
                                    <i class="fa fa-eye"></i> Sample to info@sntc
                                </button>
                            </form>
                            <form
                                method="POST"
                                action="{{ route('activity.plan-page.resend') }}"
                                onsubmit="return confirm('Send activate free-trial reminder to {{ (int) ($withEmailCount ?? 0) }} user(s) with email?');"
                            >
                                @csrf
                                <input type="hidden" name="period" value="{{ $period ?? '15d' }}">
                                <input type="hidden" name="source" value="{{ $source ?? 'all' }}">
                                <button
                                    type="submit"
                                    class="btn btn-primary btn-sm"
                                    {{ (int) ($withEmailCount ?? 0) < 1 ? 'disabled' : '' }}
                                >
                                    <i class="fa fa-envelope"></i> Send reminder
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-header">
                        <h3 class="box-title">Users who left on the plan page</h3>
                    </div>
                    <div style="padding:10px;">
                        <form method="GET" action="{{ route('activity.plan-page') }}" class="form-inline" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                            <div class="form-group">
                                <label for="period" style="margin-right:5px;">Period</label>
                                <select name="period" id="period" class="form-control">
                                    @foreach($periods as $key => $label)
                                        <option value="{{ $key }}" {{ ($period ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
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
                        </form>
                        <p class="text-muted" style="margin-top:8px;margin-bottom:0;">
                            Opened plans since {{ $from->timezone('Asia/Kolkata')->format('d M Y H:i') }} IST
                            and never bought or activated trial ({{ $users->count() }} users).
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
                                        <th style="text-align:center;">Visits</th>
                                        <th style="text-align:center;">Last Plan Visit (IST)</th>
                                        <th style="text-align:center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($users as $user)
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
                                            <td style="text-align:center;">{{ $user->visit_count ?? 0 }}</td>
                                            <td style="text-align:center;">
                                                @if(!empty($user->last_visited_at))
                                                    {{ \Illuminate\Support\Carbon::parse($user->last_visited_at)->timezone('Asia/Kolkata')->format('d-m-Y H:i') }}
                                                @else
                                                    --
                                                @endif
                                            </td>
                                            <td style="text-align:center;">
                                                <a href="{{ route('view.user', $user->id) }}" class="btn btn-info btn-xs">View</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">
                                                No plan-page abandonments in this period.
                                                Web visits log on portal plans APIs; app visits log when get/plans is called with token or user_id.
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
