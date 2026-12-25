<?php

namespace App\DataTables;

use App\Plan;
use App\SubPlan;
use App\ChartInterval;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Html\Editor\Editor;
use Yajra\DataTables\Html\Editor\Fields;
use Yajra\DataTables\Services\DataTable;

class PlanDataTable extends DataTable
{
    public function dataTable($query)
    {
        return datatables()->eloquent($query)->editColumn('created_at', function ($model) {
            return \App\Support\DataTableValue::humans($model->created_at);
        })->editColumn('sub_plan', function ($model) {

            $html = '<ul class="row" style="padding: 0; text-align: center;list-style: none">';

            $data[$model->plan_name]['plan'] = $model;
            $decodedSubPlan = json_decode($model->sub_plan, true);
            $sub_plan = is_array($decodedSubPlan) ? [$decodedSubPlan] : [];
            $chart_int = json_decode($model->chart_int, true);
            $chart_int = is_array($chart_int) ? $chart_int : [];
            $SubPlan = [];
            foreach ($sub_plan as $key => $value) {
                if (! is_array($value)) {
                    continue;
                }
                foreach ($value as $ke => $val) {
                    $SubPlan[$ke]['data'] = SubPlan::where(['id' => $ke])->first();
                    $SubPlan[$ke]['price'] = $value;
                }
            }
            $data[$model->plan_name]['SubPlan'] = $SubPlan;
            $data[$model->plan_name]['ChartInt'] = ChartInterval::select('id', 'name')
                ->whereIn('id', array_values($chart_int))->get();
            foreach ($data as $k => $v) {
                foreach ($v['SubPlan'] as $kee => $vaa) {
                    if (empty($vaa['data'])) {
                        continue;
                    }
                    $offerPrice = $vaa['price'][$vaa['data']->id]['offerPrice'] ?? '';
                    $html .= '<li class="col-md-12" style="text-align: left">' . e($vaa['data']->name) . ' - &#x20B9;' . e($offerPrice) . '</li>';
                }
            }
            $html .= '</ul>';
            return $html;
        })->editColumn('chart_int', function ($model) {
            $html = '<ul class="row">';
            $chart_int = json_decode($model->chart_int, true);
            $chart_int = is_array($chart_int) ? $chart_int : [];
            $chertInterval = ChartInterval::select('id', 'name')->whereIn('id', array_values($chart_int))->get();
            foreach ($chertInterval as $k => $v) {
                $html .= '<li class="col-md-4">' . e($v->name) . '</li>';
            }
            $html .= '</ul>';
            return $html;
        })->addColumn('action', function ($model) {
            return view('plans._actions', ['model' => $model]);
        })->rawColumns(['action', 'sub_plan', 'chart_int']);
    }
    public function query(Plan $model)
    {
        return $model->newQuery();
    }
    public function html()
    {
        return $this->builder()
            ->setTableId('plans-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->orderBy(0, 'desc')
            ->buttons(Button::make('create'), Button::make('export'), Button::make('print'), Button::make('reset'), Button::make('reload'));
    }
    protected function getColumns()
    {
        return [Column::make('id'), Column::make('plan_name')
            ->title('Plan Name'), Column::make('sub_plan')
            ->title('sub_plan'), Column::make('chart_int')
            ->title('chart_int')
            ->class('chart_int'), Column::make('created_at'), Column::computed('action')
            ->exportable(false)
            ->printable(false)
            ->width(150)
            ->addClass('text-center'),];
    }
    protected function filename(): string
    {
        return 'Packings_' . date('YmdHis');
    }
}
