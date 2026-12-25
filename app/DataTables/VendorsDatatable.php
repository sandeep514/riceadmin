<?php

namespace App\DataTables;

use App\Support\DataTableValue;
use App\User;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class VendorsDatatable extends DataTable
{
    public function dataTable($query)
    {
        return datatables()
            ->eloquent($query)
            ->editColumn('email', function ($model) {
                return $model->email ?: '--';
            })
            ->editColumn('country', function ($model) {
                return $model->country ?: '--';
            })
            ->addColumn('bag_vendor', function ($model) {
                return DataTableValue::related($model, 'bagVendor.name', '--');
            });
    }

    public function query(User $model)
    {
        return $model->where('bagCategory', '!=', 0)
            ->with('bagVendor')
            ->orderBy('id', 'desc')
            ->newQuery();
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('vendors-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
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
            Column::make('name'),
            Column::make('email'),
            Column::make('country'),
            Column::computed('bag_vendor')->title('Bag Vendor'),
        ];
    }

    protected function filename(): string
    {
        return 'Vendors_'.date('YmdHis');
    }
}
