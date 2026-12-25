<?php

namespace App\DataTables;

use App\Services\WebUserListService;
use App\Support\DataTableValue;
use App\User;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class WebUsersDatatable extends DataTable
{
    public function dataTable($query)
    {
        $list = app(WebUserListService::class);

        return datatables()
            ->eloquent($query)
            ->editColumn('name', function ($model) {
                $icon = '';
                if ((int) ($model->is_viewed_by_admin ?? 0) === 0) {
                    $icon = '<img src="'.e(asset('new-icon.png')).'" style="width: 45px"> ';
                }

                return $icon.e($model->name ?? '--');
            })
            ->editColumn('email', function ($model) {
                return $model->email ?: '--';
            })
            ->addColumn('phone', function ($model) {
                return $model->phone ?: ($model->mobile ?: '--');
            })
            ->editColumn('created_at', function ($model) {
                $formatted = DataTableValue::date($model->created_at);

                return $formatted !== '' ? $formatted : '--';
            })
            ->addColumn('category', function ($model) {
                return optional(optional($model->getWebBusinessDetails)->getCategoryDetails)->category ?? '--';
            })
            ->addColumn('onboarding_stage', function ($model) use ($list) {
                $label = $list->onboardingStage($model);
                $stageClass = str_starts_with($label, 'Paid plan') ? 'label-success'
                    : ($label === 'Ongoing trial plan' ? 'label-info'
                    : ($label === 'Expired trial plan' ? 'label-warning'
                    : ($label === 'Documents uploaded' ? 'label-primary'
                    : ($label === 'Profile completed' ? 'label-warning' : 'label-danger'))));

                return '<span class="label '.$stageClass.'">'.e($label).'</span>';
            })
            ->addColumn('trial_start', function ($model) use ($list) {
                $window = $list->trialWindow($model);

                return $window['start'] !== '' ? $window['start'] : '—';
            })
            ->addColumn('trial_end', function ($model) use ($list) {
                $window = $list->trialWindow($model);

                return $window['end'] !== '' ? $window['end'] : '—';
            })
            ->addColumn('documents_uploaded', function ($model) use ($list) {
                return (int) $list->documentsUploadedCount($model);
            })
            ->addColumn('sntc_recommended', function ($model) {
                if (! $model->getWebBusinessDetails) {
                    return '—';
                }

                return \Illuminate\Support\Facades\Blade::render(
                    '<x-sntc-recommended-yes-no :user-id="$userId" :value="$value" />',
                    [
                        'userId' => $model->id,
                        'value' => $model->getWebBusinessDetails->is_sntc_recommended,
                    ]
                );
            })
            ->addColumn('status', function ($model) use ($list) {
                $label = $list->statusLabel($model);
                $class = $label === 'Active' ? 'label-success' : ($label === 'Pending' ? 'label-warning' : 'label-danger');

                return '<span class="label '.$class.'">'.e($label).'</span>';
            })
            ->addColumn('action', function ($model) {
                return view('users._web_user_actions', ['model' => $model])->render();
            })
            ->rawColumns(['name', 'onboarding_stage', 'sntc_recommended', 'status', 'action'])
            ->only([
                'name',
                'email',
                'phone',
                'created_at',
                'category',
                'onboarding_stage',
                'trial_start',
                'trial_end',
                'documents_uploaded',
                'sntc_recommended',
                'status',
                'action',
            ])
            ->orderColumn('created_at', 'users.created_at $1');
    }

    public function query(User $model)
    {
        $list = app(WebUserListService::class);
        $request = request();
        $from = trim((string) $request->get('from'));
        $to = trim((string) $request->get('to'));
        $search = $list->resolvedSearch($request);
        $stage = $list->normalizeStage($request->get('stage'));

        return $list->listQuery($from, $to, $search, $stage);
    }

    public function html()
    {
        return $this->builder()
            ->setTableId('web-users-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->pageLength(30)
            ->orderBy(3, 'desc')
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
            Column::computed('phone')->title('Phone'),
            Column::make('created_at')->title('Joined'),
            Column::computed('category')->title('Category'),
            Column::computed('onboarding_stage')->title('Onboarding Stage'),
            Column::computed('trial_start')->title('Trial Start'),
            Column::computed('trial_end')->title('Trial End'),
            Column::computed('documents_uploaded')->title('Documents Uploaded'),
            Column::computed('sntc_recommended')->title('SNTC Recommended'),
            Column::computed('status')->title('Status'),
            Column::computed('action')
                ->exportable(false)
                ->printable(false)
                ->width(180)
                ->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'WebUsers_'.date('YmdHis');
    }
}
