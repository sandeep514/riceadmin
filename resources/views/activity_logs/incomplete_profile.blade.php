@extends('layouts.main')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            Incomplete Profile Users
            <small>Complete-profile reminder</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
            <li>Activity Logs</li>
            <li class="active">Incomplete Profile Users</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-yellow"><i class="fa fa-user-times"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Incomplete profiles</span>
                        <span class="info-box-number">{{ number_format((int) $incompleteCount) }}</span>
                        <span class="text-muted" style="font-size:12px;">
                            {{ number_format((int) $withEmailCount) }} with email (can be mailed)
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-envelope"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Last mail sent</span>
                        <span class="info-box-number" style="font-size:18px;">
                            @if($lastSentAt)
                                {{ $lastSentAt->format('d M Y, h:i A') }} IST
                            @else
                                Never
                            @endif
                        </span>
                        @if($lastCampaign)
                            <span class="text-muted" style="font-size:12px;">
                                Queued {{ number_format((int) $lastCampaign->emailed_count) }} /
                                {{ number_format((int) $lastCampaign->incomplete_count) }} incomplete
                            </span>
                        @endif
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
                                action="{{ route('activity.incomplete-profile-users.sample') }}"
                                onsubmit="return confirm('Send a sample complete-profile reminder to info@sntcgroup.com?');"
                            >
                                @csrf
                                <button type="submit" class="btn btn-default btn-sm">
                                    <i class="fa fa-eye"></i> Sample mail to info@sntc
                                </button>
                            </form>
                            <form
                                method="POST"
                                action="{{ route('activity.incomplete-profile-users.resend') }}"
                                onsubmit="return confirm('Send complete-profile reminder to {{ (int) $withEmailCount }} user(s) with email?');"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    class="btn btn-primary btn-sm"
                                    {{ (int) $withEmailCount < 1 ? 'disabled' : '' }}
                                >
                                    <i class="fa fa-refresh"></i> Re-send reminder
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
                    <div class="box-header with-border">
                        <h3 class="box-title">Incomplete profile users (sample, latest 100)</h3>
                    </div>
                    <div class="box-body">
                        <p class="text-muted">
                            Same definition as Web Users stage <strong>OTP login only</strong>:
                            no personal/business details, no documents, no subscription.
                            Reminder emails go only to users with a valid email.
                        </p>
                        <div class="table-responsive">
                            <table id="example2" class="display" style="width:100%;">
                                <thead>
                                    <tr>
                                        <th style="text-align:center;">Name</th>
                                        <th style="text-align:center;">Email</th>
                                        <th style="text-align:center;">Phone</th>
                                        <th style="text-align:center;">Registered</th>
                                        <th style="text-align:center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($sampleUsers as $user)
                                        <tr>
                                            <td style="text-align:center;">{{ $user->name ?? '--' }}</td>
                                            <td style="text-align:center;">
                                                @if(!empty($user->email))
                                                    {{ $user->email }}
                                                @else
                                                    <span class="text-muted">No email</span>
                                                @endif
                                            </td>
                                            <td style="text-align:center;">{{ $user->phone ?: ($user->mobile ?? '--') }}</td>
                                            <td style="text-align:center;">
                                                {{ optional($user->created_at)->timezone('Asia/Kolkata')->format('d-m-Y H:i') ?? '--' }}
                                            </td>
                                            <td style="text-align:center;">
                                                <a href="{{ route('view.user', $user->id) }}" class="btn btn-info btn-xs">View</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No incomplete profile users found.</td>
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
