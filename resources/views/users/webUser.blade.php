@extends('layouts.main')
@section('content')
@php
    $stage = $stage ?? 'all';
    $stageTabs = $stageTabs ?? ['all' => 'All'];
    $stageTabDetails = $stageTabDetails ?? [];
    $stageCounts = $stageCounts ?? [];
    $perPage = $perPage ?? 30;
@endphp
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                Web Users
                <small>List</small>
            </h1>
            <ol class="breadcrumb">
                <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
                <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Users</a></li>
                <li class="active">Dashboard</li>
            </ol>
        </section>
        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">List of web users</h3>
                        </div>
                        <div style="padding: 10px">
                            <form method="GET" action="{{ route('web.user') }}" id="web-users-filter-form" class="form-inline" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                                <input type="hidden" name="stage" value="{{ $stage }}">
                                <div class="form-group">
                                    <label for="from" style="margin-right:5px">Joined From</label>
                                    <input type="date" id="from" name="from" class="form-control" value="{{ $from ?? '' }}">
                                </div>
                                <div class="form-group">
                                    <label for="to" style="margin-right:5px">Joined To</label>
                                    <input type="date" id="to" name="to" class="form-control" value="{{ $to ?? '' }}">
                                </div>
                                <div class="form-group">
                                    <label for="web-users-search" style="margin-right:5px">Search</label>
                                    <input
                                        type="search"
                                        id="web-users-search"
                                        name="search"
                                        class="form-control"
                                        placeholder="Name, email, phone, company…"
                                        value="{{ $search ?? '' }}"
                                        autocomplete="off"
                                        style="min-width: 220px;"
                                    >
                                </div>
                                <div class="form-group">
                                    <label for="per_page" style="margin-right:5px">Per page</label>
                                    <select name="per_page" id="per_page" class="form-control" onchange="this.form.submit()">
                                        @foreach([25, 30, 50, 100] as $n)
                                            <option value="{{ $n }}" {{ (int) $perPage === $n ? 'selected' : '' }}>{{ $n }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                                <a href="{{ route('web.user', ['stage' => $stage]) }}" class="btn btn-default btn-sm">Clear</a>
                                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]) }}" class="btn btn-success btn-sm">
                                    <i class="fa fa-download"></i> Export CSV
                                </a>
                            </form>
                        </div>

                        <div style="padding: 0 10px 10px;">
                            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:stretch;">
                                @foreach($stageTabs as $key => $label)
                                    @php
                                        $count = (int) ($stageCounts[$key] ?? 0);
                                        $isActive = $stage === $key;
                                        $pillClass = $isActive ? 'btn-primary' : 'btn-default';
                                        $detail = $stageTabDetails[$key] ?? '';
                                    @endphp
                                    <div style="flex:1 1 180px;max-width:240px;border:1px solid {{ $isActive ? '#337ab7' : '#e5e5e5' }};border-radius:8px;padding:8px;background:{{ $isActive ? '#f4f8fc' : '#fff' }};">
                                        <a href="{{ route('web.user', array_filter([
                                                'stage' => $key,
                                                'from' => $from ?? null,
                                                'to' => $to ?? null,
                                                'search' => $search ?? null,
                                                'per_page' => $perPage,
                                            ])) }}"
                                           class="btn btn-sm {{ $pillClass }}"
                                           title="{{ $detail }}"
                                           style="border-radius:16px;margin:0;">
                                            {{ $label }}
                                            <span class="badge" style="margin-left:4px;background:{{ $isActive ? 'rgba(255,255,255,0.25)' : '#777' }};">{{ $count }}</span>
                                        </a>
                                        @if($detail !== '')
                                            <p class="text-muted" style="margin:8px 0 0;font-size:12px;line-height:1.4;">{{ $detail }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <p class="text-muted" style="margin:8px 0 0;">
                                Showing
                                <strong>{{ $vendorUsers->firstItem() ?? 0 }}–{{ $vendorUsers->lastItem() ?? 0 }}</strong>
                                of <strong>{{ $vendorUsers->total() }}</strong>
                                @if($stage !== 'all')
                                    in <strong>{{ $stageTabs[$stage] ?? $stage }}</strong>
                                @endif
                                .
                            </p>
                        </div>

                        <div style="padding: 0 10px 10px;">
                            <a href="{{ route('mark.as.viewed') }}" class="btn btn-success btn-sm">Mark as viewed</a>
                        </div>

                        <div class="box-body">
                            <div class="table-responsive">
                                {{-- Not #example2: server-side Laravel pagination (avoid DataTables client paging). --}}
                                <table id="web-users-table" class="table table-bordered table-striped" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th style="text-align: center">Name</th>
                                            <th style="text-align: center">email </th>
                                            <th style="text-align: center">Phone </th>
                                            <th style="text-align: center">Joined</th>
                                            <th style="text-align: center">Category </th>
                                            <th style="text-align: center">Onboarding Stage</th>
                                            <th style="text-align: center">Trial Start</th>
                                            <th style="text-align: center">Trial End</th>
                                            <th style="text-align: center">Documents Uploaded</th>
                                            <th style="text-align: center">SNTC Recommended</th>
                                            <th style="text-align: center">Status </th>
                                            <th style="text-align: center">Action </th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @forelse($vendorUsers as $k => $v)
                                            <tr>
                                                <td style="text-align: center">
                                                    @if( $v->is_viewed_by_admin == 0 )
                                                        <img src="{{ asset('new-icon.png') }}" style="width: 45px">
                                                    @endif

                                                    {{ $v->name ?? '--' }}</td>
                                                <td style="text-align: center">{{ $v->email ?? '--' }}</td>
                                                <td style="text-align: center">{{ $v->phone ?: $v->mobile }}</td>
                                                <td style="text-align: center">{{ $v->created_at ? \Illuminate\Support\Carbon::parse($v->created_at)->format('d-m-Y') : '--' }}</td>

                                                <td style="text-align: center">{{ ($v->getWebBusinessDetails != null)?  ( $v->getWebBusinessDetails->getCategoryDetails )? ($v->getWebBusinessDetails->getCategoryDetails->category) : '--' : '--' }}</td>
                                                <td style="text-align: center">
                                                    @php
                                                        $stageLabel = $v->onboarding_stage ?? '';
                                                        $stageClass = str_starts_with($stageLabel, 'Paid plan') ? 'label-success'
                                                            : ($stageLabel === 'Ongoing trial plan' ? 'label-info'
                                                            : ($stageLabel === 'Expired trial plan' ? 'label-warning'
                                                            : ($stageLabel === 'Documents uploaded' ? 'label-primary'
                                                            : ($stageLabel === 'Profile completed' ? 'label-warning' : 'label-danger'))));
                                                    @endphp
                                                    <span class="label {{ $stageClass }}">{{ $stageLabel }}</span>
                                                </td>
                                                <td style="text-align: center">{{ ($v->trial_start_display ?? '') !== '' ? $v->trial_start_display : '—' }}</td>
                                                <td style="text-align: center">{{ ($v->trial_end_display ?? '') !== '' ? $v->trial_end_display : '—' }}</td>
                                                <td style="text-align: center">{{ (int) ($v->documents_uploaded_count ?? 0) }}</td>
                                                <td style="text-align: center">
                                                    @if($v->getWebBusinessDetails)
                                                        <x-sntc-recommended-yes-no
                                                            :user-id="$v->id"
                                                            :value="$v->getWebBusinessDetails->is_sntc_recommended"
                                                        />
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td style="text-align: center">
                                                    @if((int) ($v->is_deactivated ?? 0) === 1 && (int) ($v->is_active_by_admin ?? 0) === 0)
                                                        <span class="label label-danger">Rejected</span>
                                                    @elseif((int) ($v->is_deactivated ?? 0) === 1)
                                                        <span class="label label-danger">Deactivated</span>
                                                    @elseif((int) ($v->is_active_by_admin ?? 0) === 1)
                                                        <span class="label label-success">Active</span>
                                                    @else
                                                        <span class="label label-warning">Pending</span>
                                                    @endif
                                                </td>
                                                <td style="text-align: center">
                                                    <a href="{{ route('view.user', $v->id) }}" class="btn btn-info btn-xs">View</a>
                                                    @php
                                                        $hasPlan = $v->getWebUserSubscription !== null;
                                                    @endphp
                                                    @if((int) ($v->is_active_by_admin ?? 0) === 0)
                                                        <a href="{{ route('list.web.change.status.user', $v->id) }}" class="btn btn-success btn-xs" onclick="return confirm('Activate this user?');" title="{{ $hasPlan ? '' : 'Activation needs a subscription' }}">Activate</a>
                                                        @if(! $hasPlan)
                                                            <span class="text-muted" style="margin-left:4px">(no plan)</span>
                                                        @endif
                                                    @elseif((int) ($v->is_deactivated ?? 0) === 1)
                                                        <a href="{{ route('list.web.change.status.user', $v->id) }}" class="btn btn-success btn-xs" onclick="return confirm('Re-activate this user?');">Re-Activate</a>
                                                    @else
                                                        <a href="{{ route('list.web.change.status.user', $v->id) }}" class="btn btn-danger btn-xs" onclick="return confirm('De-activate this user?');">De-Activate</a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="12" class="text-center text-muted">No users in this onboarding stage.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-center" style="margin-top:15px;">
                                {{ $vendorUsers->onEachSide(1)->links('pagination.page-numbers') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
@section('javascript')
<script>
$(function () {
    var $search = $('#web-users-search');
    var $form = $('#web-users-filter-form');
    if (!$search.length || !$form.length) {
        return;
    }

    var searchTimer = null;
    var lastSubmitted = String($search.val() || '').trim();

    function submitSearchIfChanged() {
        var current = String($search.val() || '').trim();
        if (current === lastSubmitted) {
            return;
        }
        lastSubmitted = current;
        $form.trigger('submit');
    }

    $search.on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(submitSearchIfChanged, 450);
    });

    $search.on('keydown', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            clearTimeout(searchTimer);
            submitSearchIfChanged();
        }
    });
});
</script>
@endsection
