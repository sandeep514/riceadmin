<?php

namespace App\DataTables;

use App\User;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;
use Carbon\Carbon;


class UsersDataTable extends DataTable
{
    /**
     * Build DataTable class.
     *
     * @param mixed $query Results from query() method.
     * @return \Yajra\DataTables\DataTableAbstract
     */
    public function dataTable($query)
    {
        $datatable = datatables()
            ->eloquent($query)
            ->editColumn('created_at', function ($model) {
                return \App\Support\DataTableValue::date($model->created_at);
            })
            ->editColumn('role', function ($model) {
                return optional($model->role_rel)->role_name ?? '';
            })
            ->editColumn('user_from', function ($model) {
                $from = strtolower(trim((string) ($model->user_from ?? '')));
                if ($from === 'web' || $from === 'app') {
                    return ucfirst($from);
                }

                return ((int) ($model->userType ?? 1) === 2) ? 'Web' : 'App';
            })
            ->addColumn('action', function ($model) {
                return '<a href="'.e(route('view.user', $model->id)).'" class="btn btn-info btn-xs">View</a>';
            })
            ->rawColumns(['action']);
        if (request()->role == 3) {
            $datatable->editColumn('designation', function ($model) {
                return optional(optional($model->field_runner_rel)->designation_rel)->designation ?? '';
            });
        }
        return $datatable;
    }

    /**
     * Get query source of dataTable.
     *
     * @param \App\User $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(User $model)
    {
        return $model->whereRole(request()->role)
            ->with(['bagVendor', 'role_rel', 'field_runner_rel.designation_rel'])
            ->orderBy('id', 'desc')
            ->newQuery();
    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return \Yajra\DataTables\Html\Builder
     */
    public function html()
    {
        return $this->builder()
            ->setTableId('users-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->orderBy(0, 'desc')
            ->buttons(
                Button::make('create'),
                Button::make('export'),
                Button::make('print'),
                Button::make('reset'),
                Button::make('reload')
            );
    }

    /**
     * Get columns.
     *
     * @return array
     */
    protected function getColumns()
    {
        $columnsArray = [
            Column::make('id'),
            Column::make('name'),
        ];
        if (request()->role == 8) {
            $columnsArray[] = Column::make('bagCategory');
        }
        if (request()->role != 3) {
            $columnsArray[] = Column::make('email');
        } elseif (request()->role == 3) {
            $columnsArray[] = Column::make('designation');
        }
        $columnsArray[] = Column::make('mobile')->title('Phone');
        $columnsArray[] = Column::make('user_from')->title('User From');
        $columnsArray[] = Column::make('created_at')->title('Created At');
        $columnsArray[] =  Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(150)
            ->addClass('text-center');
        return $columnsArray;
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename(): string
    {
        return 'Users_' . date('YmdHis');
    }
}
