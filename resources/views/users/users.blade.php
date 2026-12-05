@extends('layouts.main')
@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            @php
                $roleName = optional(\App\Role::find(request()->role))->role_name ?? ('Role '.request()->role);
            @endphp
            <h1>
                {{ $roleName }} Users
                <small>List</small>
            </h1>
            <ol class="breadcrumb">
                <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
                <li>User Management</li>
                <li class="active">{{ $roleName }}</li>
            </ol>
        </section>
        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <div class="box-header">
                            <h3 class="box-title">List of {{ $roleName }} users</h3>
                        </div>

                        <!-- /.box-header -->
                        <div class="box-body">
                            <div class="table-responsive">
                                <table id="example2" class="display" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th style="text-align: center">Name</th>
                                            <th style="text-align: center">Email </th>
                                            <th style="text-align: center">Phone</th>
                                            <th style="text-align: center">User From</th>
                                            <th style="text-align: center">Created At</th>
                                            <th style="text-align: center">Action</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach($users as $k => $v)
                                            <tr>
                                                <td style="text-align: center">{{ $v->name }}</td>
                                                <td style="text-align: center">{{ $v->email  }}</td>
                                                <td style="text-align: center">{{ $v->mobile  }}</td>
                                                <td style="text-align: center">{{ ($v->userType == 1) ? 'App' : 'Web' }}</td>
                                                <td style="text-align: center">{{ $v->created_at  }}</td>
                                                <td style="text-align: center">
                                                    <a href="{{ route('view.user' , $v->id) }}" class="btn btn-info btn-xs">View </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    
                                    <tfoot>
                                        <tr>
                                            <th style="text-align: center">Name</th>
                                            <th style="text-align: center">Email </th>
                                            <th style="text-align: center">Phone</th>
                                            <th style="text-align: center">User From</th>
                                            <th style="text-align: center">Created At</th>
                                            <th style="text-align: center">Action</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection