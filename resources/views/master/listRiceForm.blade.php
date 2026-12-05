@extends('layouts.main')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>List Rice Forms <small>List</small></h1>
            <ol class="breadcrumb">
                <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
                <li class="active">Rice Forms</li>
            </ol>
        </section>
        <section class="content">
            <div class="box">
                <div class="box-header">
                    <h3 class="box-title">Rice Forms</h3>
                    <div class="pull-right">
                        <a href="{{ route('master.export.rice.form') }}" class="btn btn-success btn-sm">
                            <i class="fa fa-file-excel-o"></i> Export Excel
                        </a>
                    </div>
                </div>
                <div class="box-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped master-datatable" width="100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Rice Form Name</th>
                                    <th>Description</th>
                                    <th>Type</th>
                                    <th>Order</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($riceForm as $key => $form)
                                    <tr>
                                        <td>{{ $key + 1 }}</td>
                                        <td>{{ $form->form_name }}</td>
                                        <td class="rice-form-description-cell" data-id="{{ $form->id }}">
                                            <div class="description-display">
                                                <span class="description-text" data-full="{{ e($form->description ?? '') }}">
                                                    {{ $form->description ? \Illuminate\Support\Str::limit($form->description, 80) : '—' }}
                                                </span>
                                                <button type="button" class="btn btn-default btn-xs edit-description-btn" title="Edit description">
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                            </div>
                                            <div class="description-edit" style="display:none;">
                                                <textarea class="form-control description-textarea" rows="3" placeholder="Optional description">{{ $form->description }}</textarea>
                                                <div style="margin-top:6px;">
                                                    <button type="button" class="btn btn-primary btn-xs save-description-btn">Save</button>
                                                    <button type="button" class="btn btn-default btn-xs cancel-description-btn">Cancel</button>
                                                    <span class="description-saving text-muted" style="display:none; margin-left:6px;">Saving…</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $form->type }}</td>
                                        <td>{{ $form->order ?? '-' }}</td>
                                        <td>
                                            @if((int) $form->status === 1)
                                                <span class="label label-success">Active</span>
                                            @else
                                                <span class="label label-danger">Deactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('master.get.rice.type', $form->id) }}" class="btn btn-info btn-xs">Edit</a>
                                            @if((int) $form->status === 1)
                                                <a href="{{ route('master.change.rice.type.status', [$form->id, 0]) }}" class="btn btn-warning btn-xs" onclick="return confirm('Deactivate this record?')">Deactivate</a>
                                            @else
                                                <a href="{{ route('master.change.rice.type.status', [$form->id, 1]) }}" class="btn btn-success btn-xs" onclick="return confirm('Activate this record?')">Activate</a>
                                            @endif
                                            <a href="{{ route('master.delete.rice.type', $form->id) }}" class="btn btn-danger btn-xs" onclick="return confirm('Delete this record?')">Delete</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('javascript')
<script>
    $(function () {
        $('.master-datatable').DataTable({ pageLength: 25, order: [[4, 'asc']] });

        var updateUrl = @json(route('master.update.rice.type.description'));
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        $(document).on('click', '.edit-description-btn', function (e) {
            e.preventDefault();
            var $cell = $(this).closest('.rice-form-description-cell');
            var full = $cell.find('.description-text').attr('data-full') || '';
            $cell.find('.description-textarea').val(full);
            $cell.find('.description-display').hide();
            $cell.find('.description-edit').show();
            $cell.find('.description-textarea').focus();
        });

        $(document).on('click', '.cancel-description-btn', function (e) {
            e.preventDefault();
            var $cell = $(this).closest('.rice-form-description-cell');
            var full = $cell.find('.description-text').attr('data-full') || '';
            $cell.find('.description-textarea').val(full);
            $cell.find('.description-edit').hide();
            $cell.find('.description-display').show();
        });

        $(document).on('click', '.save-description-btn', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var $cell = $btn.closest('.rice-form-description-cell');
            var id = $cell.data('id');
            var description = $cell.find('.description-textarea').val();

            $btn.prop('disabled', true);
            $cell.find('.cancel-description-btn').prop('disabled', true);
            $cell.find('.description-saving').show();

            $.ajax({
                url: updateUrl,
                type: 'POST',
                data: {
                    _token: csrfToken,
                    id: id,
                    description: description
                },
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function (res) {
                    if (!res || !res.status) {
                        alert((res && res.message) ? res.message : 'Unable to update description');
                        return;
                    }
                    var full = res.description || '';
                    var preview = res.description_preview || '—';
                    $cell.find('.description-text').attr('data-full', full).text(preview);
                    $cell.find('.description-textarea').val(full);
                    $cell.find('.description-edit').hide();
                    $cell.find('.description-display').show();
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && Object.values(xhr.responseJSON.errors)[0][0])))
                        ? (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors)[0][0])
                        : 'Something went wrong';
                    alert(msg);
                },
                complete: function () {
                    $btn.prop('disabled', false);
                    $cell.find('.cancel-description-btn').prop('disabled', false);
                    $cell.find('.description-saving').hide();
                }
            });
        });
    });
</script>
@endsection
