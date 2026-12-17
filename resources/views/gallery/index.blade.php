@extends('layouts.main')

    @section('content')
        <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <section class="content-header">
                <h1>
                    Gallery
                    <small>List</small>
                </h1>
                <ol class="breadcrumb">
                    <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Home</a></li>
                    <li><a href="javascript:void(0)"><i class="fa fa-dashboard"></i> Gallery</a></li>
                    <li class="active">Gallery</li>
                </ol>
            </section>
            <section class="content">
                <div class="row">
                    <div class="col-xs-12">
                        <div class="box">
                            <div class="box-header">
                                <h3 class="box-title">List of Gallery</h3>
                            </div>
                            <a href="{{ route('gallery.create') }}" class="btn btn-primary">Create</a>
                            <div class="box-body">
                                <div class="table-responsive">
                                     {{-- {!! $dataTable->table(['class'=>'table table-bordered table-striped datatable','width'=>'100%']) !!} --}}
                                </div>
                                
                                <table id="example2" class="display" style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th style="text-align: center">Title</th>
                                            <th style="text-align: center">Description </th>
                                            <th style="text-align: center">Attachment</th>
                                            <th style="text-align: center">Attachment2</th>
                                            <th style="text-align: center">Image 3</th>
                                            <th style="text-align: center">Image 4</th>
                                            <th style="text-align: center">Image 5</th>
                                            <th style="text-align: center">Video</th>
                                            <th style="text-align: center">Action</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach($gallery as $k => $v)
                                            <tr>
                                                <td style="text-align: center">{{ $v->title }}</td>
                                                <td style="text-align: center">{{ $v->description  }}</td>
                                                <td style="text-align: center">
                                                    <img src="{{ asset('uploads/gallery/'.$v->attachment)  }}" style="width: 50px; height: 50px;" />
                                                </td>
                                                <td style="text-align: center">
                                                    <img src="{{ asset('uploads/gallery/'.$v->attachment2)  }}" style="width: 50px; height: 50px;" />
                                                </td>
                                                @foreach(['attachment3', 'attachment4', 'attachment5'] as $imageColumn)
                                                    <td style="text-align: center">
                                                        @if(!empty($v->$imageColumn))
                                                            <img src="{{ asset('uploads/gallery/'.$v->$imageColumn) }}" style="width: 50px; height: 50px;" />
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td style="text-align: center">
                                                    @if($v->video)
                                                        <a href="{{ asset('uploads/gallery/'.$v->video) }}" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-play-circle"></i> View</a>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td style="text-align: center">
                                                    <a href="{{ route('gallery.delete' , [ 'id' => $v->id ] )}}" class="btn btn-danger" onclick="return confirm('Delete this gallery item?')">Delete</a>
                                                    <a href="{{ route('gallery.edit' , [ 'id' => $v->id ] )}}" class="btn btn-info">edit</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    
                                    <tfoot>
                                        <tr>
                                            <th style="text-align: center">Title</th>
                                            <th style="text-align: center">Description</th>
                                            <th style="text-align: center">Attachment</th>
                                            <th style="text-align: center">Attachment2</th>
                                            <th style="text-align: center">Image 3</th>
                                            <th style="text-align: center">Image 4</th>
                                            <th style="text-align: center">Image 5</th>
                                            <th style="text-align: center">Video</th>
                                            <th style="text-align: center">Action</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            
                        </div>
                    </div>
                </div>
            </section>
        </div>
    @endsection

    @section('scripts')
        {{-- {!! $dataTable->scripts() !!} --}}
        <script type="text/javascript" src="{{ asset('js/deals.js') }}"></script>
    @endsection
