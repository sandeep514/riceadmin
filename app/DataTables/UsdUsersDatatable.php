<?php

namespace App\DataTables;

use App\Support\DataTableValue;
use App\User;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class UsdUsersDatatable extends DataTable
{
    public function dataTable($query)
    {
        return datatables()
            ->eloquent($query)
            ->editColumn('usd_role', function ($model) {
                return optional($model->role_rel_usd)->role_name
                    ?? optional($model->role_rel)->role_name
                    ?? '';
            })
            ->filterColumn('usd_role', function ($query, $keyword) {
                $match = fn ($q) => $q->where('role_name', 'like', '%'.$keyword.'%');
                $query->where(function ($q) use ($match) {
                    $q->whereHas('role_rel_usd', $match)
                        ->orWhere(function ($fallback) use ($match) {
                            $fallback->whereDoesntHave('role_rel_usd')->whereHas('role_rel', $match);
                        });
                });
            })
            ->editColumn('user_from', function ($model) {
                $from = strtolower(trim((string) ($model->user_from ?? '')));
                if ($from === 'web' || $from === 'app') {
                    return ucfirst($from);
                }

                return ((int) ($model->userType ?? 1) === 2) ? 'Web' : 'App';
            })
            ->editColumn('expired_on', fn ($model) => DataTableValue::date($model->expired_on))
            ->editColumn('created_at', fn ($model) => DataTableValue::date($model->created_at))
            ->addColumn('action', function ($model) {
                return '<a href="'.e(route('view.user', $model->id)).'" class="btn btn-info btn-xs">View</a>';
            })
            ->rawColumns(['action'])
            ->only([
                'id',
                'name',
                'email',
                'mobile',
                'companyname',
                'country',
                'usd_role',
                'user_from',
                'expired_on',
                'created_at',
                'action',
            ]);
    }

    public function query(User $model)
    {
        $query = $model->newQuery()
            ->select([
                'id', 'name', 'email', 'mobile', 'companyname', 'country',
                'role', 'usd_role', 'user_from', 'userType', 'expired_on', 'created_at',
            ])
            ->with(['role_rel:id,role_name', 'role_rel_usd:id,role_name'])
            ->where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 2);
            })
            ->where('is_usd_active', 1)
            ->where(function ($q) {
                $q->whereNull('is_INR_active')->orWhere('is_INR_active', '!=', 1);
            });

        if (! request()->filled('order')) {
            $query->orderBy('id', 'desc');
        }

        return $query;
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('usd-users-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->pageLength(25)
            ->orderBy(0, 'desc')
            ->buttons(
                Button::make('export'),
                Button::make('print'),
                Button::make('reset'),
                Button::make('reload')
            );
    }

    protected function getColumns()
    {
        return [
            Column::make('id')->title('ID'),
            Column::make('name'),
            Column::make('email'),
            Column::make('mobile'),
            Column::make('companyname')->title('Company'),
            Column::make('country'),
            Column::make('usd_role')->title('Role'),
            Column::make('user_from')->title('User From'),
            Column::make('expired_on')->title('Expires On'),
            Column::make('created_at')->title('Created At'),
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(80)
                ->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'USD_Users_'.date('YmdHis');
    }
}
