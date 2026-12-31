@extends('layouts.main')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                USD Users
                <small>List</small>
            </h1>
            <ol class="breadcrumb">
                <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
                <li>User Management</li>
                <li class="active">USD Users</li>
            </ol>
        </section>
        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">List of USD users</h3>
                        </div>
                        <div class="box-body">
                            <form method="GET" action="{{ route('get.usd.users') }}" id="usd-users-filter-form" class="form-inline" style="margin-bottom: 12px;">
                                <div class="form-group">
                                    <label for="usd-users-search" style="margin-right:5px">Search</label>
                                    <input
                                        type="search"
                                        id="usd-users-search"
                                        name="q"
                                        class="form-control"
                                        placeholder="Name, email, company, category, role…"
                                        value="{{ request('q') }}"
                                        autocomplete="off"
                                        style="min-width: 260px;"
                                    >
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                                <a href="{{ route('get.usd.users') }}" class="btn btn-default btn-sm">Clear</a>
                            </form>
                            <div class="table-responsive">
                                {!! $dataTable->table(['class'=>'table table-bordered table-striped datatable','width'=>'100%']) !!}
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
    var $search = $('#usd-users-search');
    var $form = $('#usd-users-filter-form');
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
