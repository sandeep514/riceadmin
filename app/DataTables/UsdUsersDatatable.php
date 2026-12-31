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
            ->addColumn('category', function ($model) {
                return $this->categoryLabel($model);
            })
            ->filterColumn('category', function ($query, $keyword) {
                $this->applyCategorySearch($query, $keyword);
            })
            ->editColumn('usd_role', function ($model) {
                return $this->roleLabel($model);
            })
            ->filterColumn('usd_role', function ($query, $keyword) {
                $this->applyRoleSearch($query, $keyword);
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
                'category',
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
                'role', 'usd_role', 'bagCategory', 'user_from', 'userType', 'expired_on', 'created_at',
            ])
            ->with([
                'role_rel:id,role_name',
                'role_rel_usd:id,role_name',
                'category_rel:id,category',
                'getWebBusinessDetails:id,user_id,selected_category',
                'getWebBusinessDetails.getCategoryDetails:id,category',
            ])
            ->where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 2);
            })
            ->where('is_usd_active', 1)
            ->where(function ($q) {
                $q->whereNull('is_INR_active')->orWhere('is_INR_active', '!=', 1);
            });

        $search = trim((string) request()->get('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('users.id', $search)
                    ->orWhere('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.mobile', 'like', $like)
                    ->orWhere('users.companyname', 'like', $like)
                    ->orWhere('users.country', 'like', $like)
                    ->orWhere('users.user_from', 'like', $like);
                $this->applyRoleSearch($q, $search, true);
                $this->applyCategorySearch($q, $search, true);
            });
        }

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
            ->dom('Brtip')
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
            Column::computed('category')->title('Category'),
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

    private function roleLabel($model): string
    {
        $roleId = (int) (($model->usd_role ?? 0) ?: ($model->role ?? 0));
        $roleName = trim((string) (
            optional($model->role_rel_usd)->role_name
            ?? optional($model->role_rel)->role_name
            ?? ''
        ));

        return $this->nameWithId($roleName, $roleId);
    }

    private function categoryLabel($model): string
    {
        $webCategory = optional(optional($model->getWebBusinessDetails)->getCategoryDetails);
        $categoryId = (int) ($webCategory->id ?? 0);
        $categoryName = trim((string) ($webCategory->category ?? ''));

        if ($categoryId <= 0) {
            $categoryId = (int) ($model->bagCategory ?? 0);
            $categoryName = trim((string) (optional($model->category_rel)->category ?? ''));
        }

        return $this->nameWithId($categoryName, $categoryId);
    }

    private function nameWithId(string $name, int $id): string
    {
        if ($id <= 0) {
            return $name;
        }

        return $name !== '' ? $name.' ('.$id.')' : '('.$id.')';
    }

    private function applyRoleSearch($query, string $keyword, bool $or = false): void
    {
        $terms = $this->searchTerms($keyword);
        $method = $or ? 'orWhere' : 'where';

        $query->{$method}(function ($q) use ($terms) {
            foreach ($terms as $term) {
                $like = '%'.$term.'%';
                $match = function ($roleQuery) use ($like, $term) {
                    $roleQuery->where('role_name', 'like', $like);
                    if (ctype_digit($term)) {
                        $roleQuery->orWhere('id', (int) $term);
                    }
                };

                $q->orWhereHas('role_rel_usd', $match)
                    ->orWhere(function ($fallback) use ($match) {
                        $fallback->where(function ($emptyUsd) {
                            $emptyUsd->whereNull('usd_role')->orWhere('usd_role', 0);
                        })->whereHas('role_rel', $match);
                    });

                if (ctype_digit($term)) {
                    $q->orWhere('usd_role', (int) $term)
                        ->orWhere(function ($fallback) use ($term) {
                            $fallback->where(function ($emptyUsd) {
                                $emptyUsd->whereNull('usd_role')->orWhere('usd_role', 0);
                            })->where('role', (int) $term);
                        });
                }
            }
        });
    }

    private function applyCategorySearch($query, string $keyword, bool $or = false): void
    {
        $terms = $this->searchTerms($keyword);
        $method = $or ? 'orWhere' : 'where';

        $query->{$method}(function ($q) use ($terms) {
            foreach ($terms as $term) {
                $like = '%'.$term.'%';
                $q->orWhereHas('getWebBusinessDetails.getCategoryDetails', function ($cq) use ($like, $term) {
                    $cq->where('category', 'like', $like);
                    if (ctype_digit($term)) {
                        $cq->orWhere('id', (int) $term);
                    }
                })->orWhereHas('category_rel', function ($cq) use ($like, $term) {
                    $cq->where('category', 'like', $like);
                    if (ctype_digit($term)) {
                        $cq->orWhere('id', (int) $term);
                    }
                });

                if (ctype_digit($term)) {
                    $q->orWhere('bagCategory', (int) $term)
                        ->orWhereHas('getWebBusinessDetails', function ($bq) use ($term) {
                            $bq->where('selected_category', (int) $term);
                        });
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    private function searchTerms(string $keyword): array
    {
        $keyword = trim($keyword);
        $plain = trim(preg_replace('/\s+/', ' ', str_replace(['(', ')'], ' ', $keyword)) ?? '');
        $terms = [$keyword, $plain];
        if (preg_match('/^(.*)\((\d+)\)\s*$/', $keyword, $matches)) {
            $terms[] = trim($matches[1]);
            $terms[] = $matches[2];
        }
        $terms = array_values(array_unique(array_filter($terms, function ($term) {
            return $term !== '';
        })));

        return $terms !== [] ? $terms : [$keyword];
    }
}
