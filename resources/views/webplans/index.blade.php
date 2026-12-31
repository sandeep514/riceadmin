@extends('layouts.main')

@section('content')
<style>
    .nonbasmatitabs .nav>li>a {
        padding: 10px 11px;
    }    
    .basmatitabs .nav>li>a {
        padding: 10px 11px;
    }
</style>
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                Web Plans
                <small>Plans</small>
            </h1>
            <ol class="breadcrumb">
                <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li><a href="{{ route('documents') }}">Plans</a></li>
            </ol>
        </section>

        <section class="content">
            <div class="box-body">

                <div class="responsiveTabs basmatitabs">
                    <div id="myTabContent" class="tab-content" >
                        <div class="">
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <div class="row text-left" style="margin-top: 20px;">
                                        <a href="{{ route('list.web.plans.create') }}" class="btn btn-sm btn-info">Create</a>
                                        <div class="col-md-12 inputs">
                                            <table class="table table-striped table-bordered datatable" id="web-plans-table" width="100%">
                                                <thead>
                                                <tr>
                                                    <th>Key</th>
                                                    <th>Role</th>
                                                    <th>Category</th>
                                                    <th>Action</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($webPlanKeys as $key => $value)
                                                        @php
                                                            $roleName = $value->role_id ? trim((string) ($roleNames[$value->role_id] ?? '')) : '';
                                                            $categoryName = $value->category_id ? trim((string) ($categoryNames[$value->category_id] ?? '')) : '';
                                                            if ($roleName === '' && $value->title) {
                                                                $roleName = \App\WebPlanModel::roleNameFromPlanTitle($value->title, $categoryName) ?: '';
                                                            }
                                                            $roleLabel = $value->role_id
                                                                ? (($roleName ?: '--').' ('.$value->role_id.')')
                                                                : '--';
                                                            $categoryLabel = $value->category_id
                                                                ? (($categoryName ?: '--').' ('.$value->category_id.')')
                                                                : '--';
                                                        @endphp
                                                        <tr>
                                                            <td style="text-transform: capitalize;">{{ $value->title??'--' }}</td>
                                                            <td>{{ $roleLabel }}</td>
                                                            <td>{{ $categoryLabel }}</td>
                                                            <td>
                                                                <a class="btn btn-sm btn-info" href="{{ route('web.plans.edit' , $value->id ) }}"> Edit </a>
                                                                @if($value->status == 0)
                                                                    <a class="btn btn-sm btn-info" href="{{ route('web.status' , $value->id ) }}"> Active </a>
                                                                @else
                                                                    <a class="btn btn-sm btn-danger" href="{{ route('web.status' , $value->id ) }}"> De-active </a>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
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
        $('#web-plans-table').DataTable({
            pageLength: 25,
            order: [],
            searching: true,
            columnDefs: [{ orderable: false, searchable: false, targets: [3] }]
        });
    });
</script>
@endsection