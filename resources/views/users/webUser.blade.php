@extends('layouts.main')
@section('content')
@php
    $stage = $stage ?? 'all';
    $stageTabs = $stageTabs ?? ['all' => 'All'];
    $stageTabDetails = $stageTabDetails ?? [];
    $stageCounts = $stageCounts ?? [];
    $accountUpdateNotifications = $accountUpdateNotifications ?? collect();
    $accountUpdateUnreadCount = (int) ($accountUpdateUnreadCount ?? 0);
    $accountUpdateSeenCount = (int) ($accountUpdateSeenCount ?? 0);
    $accountUpdateTab = $accountUpdateTab ?? 'pending';
    $seenFrom = $seenFrom ?? '';
    $seenTo = $seenTo ?? '';
    $accountTabQuery = array_filter([
        'stage' => $stage !== 'all' ? $stage : null,
        'from' => $from ?? null,
        'to' => $to ?? null,
        'q' => $search ?? null,
    ]);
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
                    <div class="box" id="web-user-account-updates">
                        <div class="box-header">
                            <h3 class="box-title">
                                Account updates
                                @if($accountUpdateUnreadCount > 0)
                                    <span class="badge" style="background:#f39c12;">{{ $accountUpdateUnreadCount }}</span>
                                @endif
                            </h3>
                            @if($accountUpdateUnreadCount > 0)
                                <form method="POST" action="{{ route('web.user.account-updates.read-all') }}" style="display:inline-block;margin-left:10px;">
                                    @csrf
                                    <button type="submit" class="btn btn-default btn-xs">Mark all as read</button>
                                </form>
                            @endif
                        </div>
                        <div class="box-body">
                            <p class="text-muted" style="margin-top:0;">Shown when a web user updates personal details, business details, or documents. Each row includes that user's current stage, and the previous and new value for every changed field.</p>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
                                <a href="{{ route('web.user', array_merge($accountTabQuery, ['account_tab' => 'pending'])) }}"
                                   class="btn btn-sm {{ $accountUpdateTab === 'pending' ? 'btn-primary' : 'btn-default' }}">
                                    Pending
                                    <span class="badge" style="margin-left:4px;background:{{ $accountUpdateTab === 'pending' ? 'rgba(255,255,255,0.25)' : '#777' }};">{{ $accountUpdateUnreadCount }}</span>
                                </a>
                                <a href="{{ route('web.user', array_merge($accountTabQuery, ['account_tab' => 'seen', 'seen_from' => $seenFrom, 'seen_to' => $seenTo])) }}"
                                   class="btn btn-sm {{ $accountUpdateTab === 'seen' ? 'btn-primary' : 'btn-default' }}">
                                    Seen
                                    <span class="badge" style="margin-left:4px;background:{{ $accountUpdateTab === 'seen' ? 'rgba(255,255,255,0.25)' : '#777' }};">{{ $accountUpdateSeenCount }}</span>
                                </a>
                            </div>
                            @if($accountUpdateTab === 'seen')
                                <form method="GET" action="{{ route('web.user') }}" class="form-inline" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px;">
                                    <input type="hidden" name="account_tab" value="seen">
                                    @if($stage !== 'all')
                                        <input type="hidden" name="stage" value="{{ $stage }}">
                                    @endif
                                    @if(!empty($from))
                                        <input type="hidden" name="from" value="{{ $from }}">
                                    @endif
                                    @if(!empty($to))
                                        <input type="hidden" name="to" value="{{ $to }}">
                                    @endif
                                    @if(!empty($search))
                                        <input type="hidden" name="q" value="{{ $search }}">
                                    @endif
                                    <div class="form-group">
                                        <label for="seen_from" style="margin-right:5px">From</label>
                                        <input type="date" id="seen_from" name="seen_from" class="form-control" value="{{ $seenFrom }}">
                                    </div>
                                    <div class="form-group">
                                        <label for="seen_to" style="margin-right:5px">To</label>
                                        <input type="date" id="seen_to" name="seen_to" class="form-control" value="{{ $seenTo }}">
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                                </form>
                            @endif
                            @if($accountUpdateNotifications->isEmpty())
                                <p class="text-muted" style="margin-bottom:0;">
                                    @if($accountUpdateTab === 'seen')
                                        No seen account updates in this date range.
                                    @else
                                        No pending account updates.
                                    @endif
                                </p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped" id="web-user-account-updates-table">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Update</th>
                                                <th>Stage</th>
                                                <th>When</th>
                                                <th>Status</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($accountUpdateNotifications as $notification)
                                                <tr class="{{ $notification['is_read'] ? '' : 'warning' }}">
                                                    <td>
                                                        <a href="{{ route('view.user', $notification['user_id']) }}">{{ $notification['name'] }}</a>
                                                        <div class="text-muted" style="font-size:12px;">
                                                            #{{ $notification['user_id'] }}
                                                            @if($notification['email'] !== '')
                                                                · {{ $notification['email'] }}
                                                            @elseif($notification['mobile'] !== '')
                                                                · {{ $notification['mobile'] }}
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>
                                                        {{ $notification['message'] }}
                                                        @if(! empty($notification['changes']))
                                                            <table class="table table-condensed" style="margin:8px 0 0;background:#fff;">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Field</th>
                                                                        <th>Previous</th>
                                                                        <th>Now</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($notification['changes'] as $change)
                                                                        <tr>
                                                                            <td>{{ $change['label'] }}</td>
                                                                            <td>{{ $change['old'] !== '' ? $change['old'] : '—' }}</td>
                                                                            <td>{{ $change['new'] !== '' ? $change['new'] : '—' }}</td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        @endif
                                                    </td>
                                                    <td>{{ $notification['stage'] }}</td>
                                                    <td>{{ $notification['updated_at'] }}</td>
                                                    <td>{{ $notification['is_read'] ? 'Read' : 'Unread' }}</td>
                                                    <td>
                                                        @if(! $notification['is_read'])
                                                            <form method="POST" action="{{ route('web.user.account-updates.read', $notification['id']) }}">
                                                                @csrf
                                                                <button type="submit" class="btn btn-default btn-xs">Mark as read</button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">List of web users</h3>
                        </div>
                        <div style="padding: 10px">
                            <form method="GET" action="{{ route('web.user') }}" id="web-users-filter-form" class="form-inline" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                                <input type="hidden" name="stage" value="{{ $stage }}">
                                <input type="hidden" name="account_tab" value="{{ $accountUpdateTab }}">
                                @if($accountUpdateTab === 'seen')
                                    <input type="hidden" name="seen_from" value="{{ $seenFrom }}">
                                    <input type="hidden" name="seen_to" value="{{ $seenTo }}">
                                @endif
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
                                        name="q"
                                        class="form-control"
                                        placeholder="Name, email, phone, company…"
                                        value="{{ $search ?? '' }}"
                                        autocomplete="off"
                                        style="min-width: 220px;"
                                    >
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
                                                'q' => $search ?? null,
                                                'account_tab' => $accountUpdateTab,
                                                'seen_from' => $accountUpdateTab === 'seen' ? $seenFrom : null,
                                                'seen_to' => $accountUpdateTab === 'seen' ? $seenTo : null,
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
                                @if($stage !== 'all')
                                    Showing users in <strong>{{ $stageTabs[$stage] ?? $stage }}</strong>.
                                @else
                                    Showing all web users for the current filters.
                                @endif
                            </p>
                        </div>

                        <div style="padding: 0 10px 10px;">
                            <a href="{{ route('mark.as.viewed') }}" class="btn btn-success btn-sm">Mark as viewed</a>
                        </div>

                        <div class="box-body">
                            <div class="table-responsive">
                                {!! $dataTable->table(['class'=>'table table-bordered table-striped','width'=>'100%']) !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    {!! $dataTable->scripts() !!}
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
