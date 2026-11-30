<?php

namespace App\Http\Controllers;

use App\PaddyStateModel;
use App\PaddyMandiModel;
use App\PaddyPrice;
use App\PaddyPriceDefault;
use App\PaddyPricesOpeningClosing;
use App\PaddyQuality;
use App\PaddyTradeCurrentStatus;
use App\Export\PaddyPriceExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class PaddyPriceController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->resolvedFilterDates($request);
        $search = $this->resolvedSearch($request);
        [$sort, $dir] = $this->resolvedSort($request);

        $export = strtolower((string) $request->input('export', ''));
        if ($export === 'excel') {
            $paddyPrices = $this->filteredPaddyPrices($from, $to, paginate: false, lastOfDayOnly: true, search: $search, sort: $sort, dir: $dir);
            $filename = 'paddy-prices_'.($from ?? 'start').'_'.($to ?? 'end').'.xlsx';

            return Excel::download(new PaddyPriceExport($paddyPrices), $filename);
        }
        if ($export === 'pdf') {
            $paddyPrices = $this->filteredPaddyPrices($from, $to, paginate: false, lastOfDayOnly: true, search: $search, sort: $sort, dir: $dir);
            $filename = 'paddy-prices_'.($from ?? 'start').'_'.($to ?? 'end').'.pdf';
            $pdf = Pdf::loadView('paddyPrices.pdf', compact('paddyPrices', 'from', 'to'))
                ->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        $paddyPrices = $this->filteredPaddyPrices($from, $to, paginate: true, search: $search, sort: $sort, dir: $dir);

        $paddyStateModel = PaddyStateModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $paddyMandiModel = PaddyMandiModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $quality = $this->activePaddyQualities();

        $marketStatus = PaddyTradeCurrentStatus::currentResolved();
        $marketStatusLabels = PaddyTradeCurrentStatus::$marketStatus;
        $currentMarketStatus = (int) $marketStatus->currentStatus;
        $currentMarketLabel = $marketStatusLabels[$currentMarketStatus] ?? $marketStatus->message;

        $priceDefaults = PaddyPriceDefault::current();
        $sortableColumns = array_keys($this->paddyPriceSortMap());

        return view('paddyPrices.index', compact(
            'paddyPrices',
            'paddyStateModel',
            'paddyMandiModel',
            'quality',
            'from',
            'to',
            'search',
            'sort',
            'dir',
            'sortableColumns',
            'marketStatus',
            'marketStatusLabels',
            'currentMarketStatus',
            'currentMarketLabel',
            'priceDefaults'
        ));
    }

    /**
     * AJAX: filter paddy price rows by state / mandi / date / crop year / quality.
     * Defaults date to today when omitted.
     */
    public function searchRecords(Request $request)
    {
        $date = $this->validFilterDate($request->input('date')) ?: Carbon::now(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d');
        $stateId = $request->filled('state') ? (int) $request->input('state') : null;
        $mandiId = $request->filled('mandi') ? (int) $request->input('mandi') : null;
        $qualityId = $request->filled('quality_id') ? (int) $request->input('quality_id') : null;
        $cropYear = $request->filled('crop_year') ? (int) $request->input('crop_year') : null;

        $dayStart = Carbon::parse($date, config('app.timezone', 'Asia/Kolkata'))->startOfDay();
        $dayEnd = $dayStart->copy()->endOfDay();

        $rows = PaddyPrice::with(['getMandi_rel', 'getState_rel', 'quality_rel'])
            ->where('created_at', '>=', $dayStart)
            ->where('created_at', '<=', $dayEnd)
            ->when($stateId, fn ($q) => $q->where('state', $stateId))
            ->when($mandiId, fn ($q) => $q->where('mandi', $mandiId))
            ->when($qualityId, fn ($q) => $q->where('quality_id', $qualityId))
            ->when($cropYear, fn ($q) => $q->where('crop_year', $cropYear))
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(function (PaddyPrice $row) {
                $quality = $row->quality_rel;

                return [
                    'id' => $row->id,
                    'mandi' => optional($row->getMandi_rel)->mandi,
                    'state' => optional($row->getState_rel)->state,
                    'quality' => $quality
                        ? trim(($quality->type_label ?? '').' - '.($quality->quality ?? ''), ' -')
                        : null,
                    'crop_year' => $row->crop_year,
                    'opening' => $row->opening,
                    'closing' => $row->closing,
                    'min_hand' => $row->min_hand_cutting_price,
                    'max_hand' => $row->hand_cutting_price,
                    'min_machine' => $row->min_machine_cutting_price,
                    'max_machine' => $row->machine_cutting_price,
                    'moisture' => $row->moisture,
                    'arrivals' => $row->total_arrivals,
                    'change' => $row->change,
                    'date' => $row->created_at
                        ? $row->created_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d')
                        : null,
                    'edit_url' => route('edit.paddy.price', $row->id),
                ];
            })
            ->values();

        return response()->json([
            'status' => true,
            'date' => $date,
            'count' => $rows->count(),
            'data' => $rows,
        ]);
    }

    /**
     * Save admin-chosen default "View by" (Mandis / Crops) for paddy prices.
     * Frontend reads it from the prices API to keep the same button active.
     */
    public function saveDefaults(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'default_view_by' => 'required|in:mandi,crop',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $row = PaddyPriceDefault::current();
        $row->update([
            'default_view_by' => $request->input('default_view_by'),
        ]);

        Session::flash('success', 'Success|Default view saved successfully.');

        return redirect()->route('list.paddy.price');
    }

    private function activePaddyQualities()
    {
        return PaddyQuality::query()
            ->where('status', 1)
            ->orderByRaw('`order` IS NULL, `order` ASC')
            ->orderBy('id')
            ->get();
    }

    private function resolvedFilterDates(Request $request): array
    {
        $from = $this->validFilterDate($request->input('from'));
        $to = $this->validFilterDate($request->input('to'));
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function filteredPaddyPrices(
        ?string $from,
        ?string $to,
        bool $paginate = false,
        bool $lastOfDayOnly = false,
        ?string $search = null,
        string $sort = 'id',
        string $dir = 'desc'
    ) {
        $applyDateFilters = function ($q) use ($from, $to) {
            if ($from) {
                $q->where('paddy_prices.created_at', '>=', Carbon::parse($from, config('app.timezone', 'Asia/Kolkata'))->startOfDay());
            }
            if ($to) {
                $q->where('paddy_prices.created_at', '<=', Carbon::parse($to, config('app.timezone', 'Asia/Kolkata'))->endOfDay());
            }
        };

        $applySearch = function ($q) use ($search) {
            if ($search === null || $search === '') {
                return;
            }

            $like = '%'.$search.'%';
            $q->where(function ($inner) use ($like, $search) {
                $inner->where('paddy_prices.id', 'like', $like)
                    ->orWhere('paddy_prices.crop_year', 'like', $like)
                    ->orWhere('paddy_prices.opening', 'like', $like)
                    ->orWhere('paddy_prices.closing', 'like', $like)
                    ->orWhere('paddy_prices.min_hand_cutting_price', 'like', $like)
                    ->orWhere('paddy_prices.hand_cutting_price', 'like', $like)
                    ->orWhere('paddy_prices.min_machine_cutting_price', 'like', $like)
                    ->orWhere('paddy_prices.machine_cutting_price', 'like', $like)
                    ->orWhere('paddy_prices.moisture', 'like', $like)
                    ->orWhere('paddy_prices.total_arrivals', 'like', $like)
                    ->orWhere('paddy_prices.change', 'like', $like)
                    ->orWhereHas('getMandi_rel', function ($m) use ($like) {
                        $m->where('mandi', 'like', $like);
                    })
                    ->orWhereHas('getState_rel', function ($s) use ($like) {
                        $s->where('state', 'like', $like);
                    })
                    ->orWhereHas('quality_rel', function ($qq) use ($like) {
                        $qq->where('quality', 'like', $like)
                            ->orWhere('type', 'like', $like);
                    });

                if (strcasecmp($search, 'active') === 0) {
                    $inner->orWhere('paddy_prices.status', 1);
                } elseif (strcasecmp($search, 'inactive') === 0) {
                    $inner->orWhere('paddy_prices.status', 0);
                }
            });
        };

        $query = PaddyPrice::query()
            ->with(['getMandi_rel', 'getState_rel', 'quality_rel'])
            ->select('paddy_prices.*');
        $applyDateFilters($query);
        $applySearch($query);
        $this->applyPaddyPriceSort($query, $sort, $dir);

        // Export: one row per day × state × mandi × quality × crop year
        // (earlier same-day saves for that combo are superseded duplicates).
        if ($lastOfDayOnly) {
            $lastIds = PaddyPrice::query()
                ->selectRaw('MAX(paddy_prices.id) as id');
            $applyDateFilters($lastIds);
            $applySearch($lastIds);
            $lastIds->groupBy(
                DB::raw('DATE(paddy_prices.created_at)'),
                'paddy_prices.state',
                'paddy_prices.mandi',
                'paddy_prices.quality_id',
                'paddy_prices.crop_year'
            );

            $query->whereIn('paddy_prices.id', $lastIds);
        }

        if ($paginate) {
            return $query->paginate(30)->appends(request()->except(['page', 'export']));
        }

        return $query->get();
    }

    /**
     * @return array<string, string|array{0: string, 1?: string}>
     */
    private function paddyPriceSortMap(): array
    {
        return [
            'id' => 'paddy_prices.id',
            'mandi' => ['join' => 'mandi', 'column' => 'paddyMandi.mandi'],
            'state' => ['join' => 'state', 'column' => 'paddyStates.state'],
            'quality' => ['join' => 'quality', 'column' => 'paddy_qualities.quality'],
            'crop_year' => 'paddy_prices.crop_year',
            'opening' => 'paddy_prices.opening',
            'closing' => 'paddy_prices.closing',
            'min_hand' => 'paddy_prices.min_hand_cutting_price',
            'max_hand' => 'paddy_prices.hand_cutting_price',
            'min_machine' => 'paddy_prices.min_machine_cutting_price',
            'max_machine' => 'paddy_prices.machine_cutting_price',
            'moisture' => 'paddy_prices.moisture',
            'arrivals' => 'paddy_prices.total_arrivals',
            'change' => 'paddy_prices.change',
            'created_at' => 'paddy_prices.created_at',
            'updated_at' => 'paddy_prices.updated_at',
            'status' => 'paddy_prices.status',
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolvedSort(Request $request): array
    {
        $sort = strtolower(trim((string) $request->input('sort', 'id')));
        $dir = strtolower(trim((string) $request->input('dir', 'desc')));
        if (! array_key_exists($sort, $this->paddyPriceSortMap())) {
            $sort = 'id';
        }
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = 'desc';
        }

        return [$sort, $dir];
    }

    private function applyPaddyPriceSort($query, string $sort, string $dir): void
    {
        $map = $this->paddyPriceSortMap();
        $target = $map[$sort] ?? $map['id'];

        if (is_array($target)) {
            if (($target['join'] ?? '') === 'mandi') {
                $query->leftJoin('paddyMandi', 'paddyMandi.id', '=', 'paddy_prices.mandi');
            } elseif (($target['join'] ?? '') === 'state') {
                $query->leftJoin('paddyStates', 'paddyStates.id', '=', 'paddy_prices.state');
            } elseif (($target['join'] ?? '') === 'quality') {
                $query->leftJoin('paddy_qualities', 'paddy_qualities.id', '=', 'paddy_prices.quality_id');
            }
            $query->orderBy($target['column'], $dir)->orderBy('paddy_prices.id', 'desc');

            return;
        }

        $query->orderBy($target, $dir);
        if ($target !== 'paddy_prices.id') {
            $query->orderBy('paddy_prices.id', 'desc');
        }
    }

    private function resolvedSearch(Request $request): ?string
    {
        $search = trim((string) $request->input('search', $request->input('q', '')));
        if ($search === '') {
            return null;
        }

        // Keep query strings short / safe for LIKE.
        return mb_substr($search, 0, 100);
    }

    private function validFilterDate($value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function create()
    {
        $paddyStateModel = PaddyStateModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $paddyMandiModel = PaddyMandiModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();

        return view('paddyPrices.create' , compact('paddyStateModel' , 'paddyMandiModel'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'quality_id' => 'required|integer|exists:paddy_qualities,id',
            'state' => 'required|integer|exists:paddyStates,id',
            'mandi' => [
                'required',
                'integer',
                Rule::exists('paddyMandi', 'id')->where(function ($query) use ($request) {
                    $query->where('state_id', $request->state)->where('status', 1);
                }),
            ],
            'crop_year' => 'required|integer|digits:4|min:1900|max:'.now()->year,
            'opening' => 'nullable|string|max:256',
            'closing' => 'nullable|string|max:256',
            'minHandCutting' => 'nullable|string|max:256',
            'handCutting' => 'nullable|string|max:256',
            'minMachineCutting' => 'nullable|string|max:256',
            'machineCutting' => 'nullable|string|max:256',
            'moisture' => 'nullable|string|max:256',
            'bags' => 'nullable|string|max:256',
            'change' => 'nullable|string|max:256',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        $mandiData = PaddyMandiModel::findOrFail($request->mandi);
        $stateId = (int) $mandiData->state_id;
        $mandiId = (int) $request->mandi;
        $qualityId = (int) $request->quality_id;
        $cropYear = (int) $request->crop_year;

        if (PaddyPricesOpeningClosing::isClosed($stateId, $mandiId, $cropYear, $qualityId)) {
            return redirect()->back()
                ->withErrors([
                    'closing' => 'Closing already set for this state / mandi / crop year / quality. New entries are blocked.',
                ])
                ->withInput();
        }

        $entryDate = Carbon::createFromFormat(
            'Y-m-d',
            $request->date,
            config('app.timezone', 'Asia/Kolkata')
        )->startOfDay();

        // Every submission is historical data: always INSERT a brand-new row.
        // Never UPDATE a previous row here: a new date must create a new id
        // and leave existing rows (and their updated_at) completely untouched.
        // NOTE: created_at is the admin-entered price date (start of day), while
        // updated_at is the actual save time — so a back-dated insert naturally
        // looks like created_at=2026-10-12 / updated_at=2026-10-14. That is a NEW
        // row, not an update of the 2026-10-12 row. Check the row id to confirm.
        // hand_cutting_price / machine_cutting_price store MAX values.
        $paddyPrice = new PaddyPrice([
            'mandi' => $mandiId,
            'state' => $stateId,
            'quality_id' => $qualityId,
            'crop_year' => $cropYear,
            'opening' => $request->opening ?? '',
            'closing' => $request->closing ?? '',
            'min_hand_cutting_price' => $request->minHandCutting ?? '----',
            'hand_cutting_price' => $request->handCutting ?? '----',
            'min_machine_cutting_price' => $request->minMachineCutting ?? '----',
            'machine_cutting_price' => $request->machineCutting ?? '----',
            'moisture' => $request->moisture ?? '----',
            'total_arrivals' => $request->bags ?? '----',
            'change' => $request->change ?? '----',
            'status' => 1,
        ]);
        $paddyPrice->created_at = $entryDate;
        $paddyPrice->updated_at = now();
        $paddyPrice->save();
        $paddyPrice->refresh();

        PaddyPricesOpeningClosing::upsertForKey(
            $stateId,
            $mandiId,
            $cropYear,
            $qualityId,
            $request->opening,
            $request->closing,
            $entryDate
        );

        // Sibling rows for the same price date + scope are intentionally left
        // untouched — the new submission is always its own row (new id).
        $siblingIds = PaddyPrice::query()
            ->where('id', '!=', $paddyPrice->id)
            ->whereDate('created_at', $entryDate->format('Y-m-d'))
            ->where('mandi', $paddyPrice->mandi)
            ->where('state', $paddyPrice->state)
            ->where('quality_id', $paddyPrice->quality_id)
            ->where('crop_year', $paddyPrice->crop_year)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $message = 'Paddy Price created successfully as new row #' . $paddyPrice->id . '.';
        if ($siblingIds !== []) {
            $message .= ' Existing row(s) #' . implode(', #', $siblingIds) . ' for the same date left untouched.';
        }

        return redirect()->route('list.paddy.price')->with('success', $message);
    }

    /**
     * Lookup opening/closing for state + mandi + crop year + quality.
     */
    public function openingClosingLookup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'state' => 'required|integer|exists:paddyStates,id',
            'mandi' => [
                'required',
                'integer',
                Rule::exists('paddyMandi', 'id')->where(function ($query) use ($request) {
                    $query->where('state_id', $request->state)->where('status', 1);
                }),
            ],
            'crop_year' => 'required|integer|digits:4|min:1900|max:'.now()->year,
            'quality_id' => 'required|integer|exists:paddy_qualities,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'opening' => null,
                'opening_date' => null,
                'closing' => null,
                'closing_date' => null,
                'closed' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $row = PaddyPricesOpeningClosing::findForKey(
            (int) $request->state,
            (int) $request->mandi,
            (int) $request->crop_year,
            (int) $request->quality_id
        );

        $opening = $row && PaddyPricesOpeningClosing::isFilled($row->opening) ? $row->opening : null;
        $closing = $row && PaddyPricesOpeningClosing::isFilled($row->closing) ? $row->closing : null;
        $openingDate = $opening && $row->opening_date
            ? $row->opening_date->format('Y-m-d')
            : null;
        $closingDate = $closing && $row->closing_date
            ? $row->closing_date->format('Y-m-d')
            : null;

        return response()->json([
            'status' => true,
            'opening' => $opening,
            'opening_date' => $openingDate,
            'closing' => $closing,
            'closing_date' => $closingDate,
            'closed' => $closing !== null,
        ]);
    }

    public function show($id)
    {
        $paddyPrice = PaddyPrice::findOrFail($id);

        return view('paddyPrices.show', compact('paddyPrice'));
    }

    public function edit(Request $request, $id)
    {
        $paddyPrice = PaddyPrice::findOrFail($id);
        [$from, $to] = $this->resolvedFilterDates($request);

        $paddyStateModel = PaddyStateModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $paddyMandiModel = PaddyMandiModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $quality = $this->activePaddyQualities();

        return view('paddyPrices.edit', compact(
            'paddyPrice',
            'paddyStateModel',
            'paddyMandiModel',
            'quality',
            'from',
            'to'
        ));
    }

    public function update(Request $request, $id)
    {
        $paddyPrice = PaddyPrice::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'quality_id' => 'required|integer|exists:paddy_qualities,id',
            'state' => 'required|integer|exists:paddyStates,id',
            'mandi' => [
                'required',
                'integer',
                Rule::exists('paddyMandi', 'id')->where(function ($query) use ($request) {
                    $query->where('state_id', $request->state)->where('status', 1);
                }),
            ],
            'crop_year' => 'required|integer|digits:4|min:1900|max:'.now()->year,
            'opening' => 'nullable|string|max:256',
            'closing' => 'nullable|string|max:256',
            'min_hand_cutting_price' => 'nullable|string|max:256',
            'hand_cutting_price' => 'nullable|string|max:256',
            'min_machine_cutting_price' => 'nullable|string|max:256',
            'machine_cutting_price' => 'nullable|string|max:256',
            'moisture' => 'nullable|string|max:256',
            'total_arrivals' => 'nullable|string|max:256',
            'change' => 'nullable|string|max:256',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $mandiData = PaddyMandiModel::findOrFail($request->mandi);
        $stateId = (int) $mandiData->state_id;
        $mandiId = (int) $request->mandi;
        $qualityId = (int) $request->quality_id;
        $cropYear = (int) $request->crop_year;

        if (PaddyPricesOpeningClosing::isClosed($stateId, $mandiId, $cropYear, $qualityId)) {
            return redirect()->back()
                ->withErrors([
                    'closing' => 'Closing already set for this state / mandi / crop year / quality. Updates are blocked.',
                ])
                ->withInput();
        }

        $entryDate = Carbon::createFromFormat(
            'Y-m-d',
            $request->date,
            config('app.timezone', 'Asia/Kolkata')
        )->startOfDay();

        $paddyPrice->mandi = $mandiId;
        $paddyPrice->state = $stateId;
        $paddyPrice->quality_id = $qualityId;
        $paddyPrice->crop_year = $cropYear;
        $paddyPrice->opening = $request->opening ?? '';
        $paddyPrice->closing = $request->closing ?? '';
        $paddyPrice->min_hand_cutting_price = $request->min_hand_cutting_price ?? '----';
        $paddyPrice->hand_cutting_price = $request->hand_cutting_price ?? '----';
        $paddyPrice->min_machine_cutting_price = $request->min_machine_cutting_price ?? '----';
        $paddyPrice->machine_cutting_price = $request->machine_cutting_price ?? '----';
        $paddyPrice->moisture = $request->moisture ?? '----';
        $paddyPrice->total_arrivals = $request->total_arrivals ?? '----';
        $paddyPrice->change = $request->change ?? '----';
        $paddyPrice->status = (int) $request->status;
        $paddyPrice->created_at = $entryDate;
        $paddyPrice->updated_at = now();
        $paddyPrice->save();

        PaddyPricesOpeningClosing::upsertForKey(
            $stateId,
            $mandiId,
            $cropYear,
            $qualityId,
            $request->opening,
            $request->closing,
            $entryDate
        );

        Session::flash('success', 'Success|Paddy price updated successfully.');

        return redirect()->route('list.paddy.price', array_filter([
            'from' => $this->validFilterDate($request->input('from')),
            'to' => $this->validFilterDate($request->input('to')),
        ]));
    }

    public function destroy(Request $request, $id)
    {
        try {
            $request->validate([
                'pin' => ['required', 'string', 'in:22334455'],
            ], [
                'pin.in' => 'Invalid security PIN.',
            ]);
        } catch (ValidationException $e) {
            Session::flash('error', 'Error|' . ($e->validator->errors()->first('pin') ?: 'Invalid security PIN.'));
            return back();
        }

        $paddyPrice = PaddyPrice::find($id);
        if (! $paddyPrice) {
            Session::flash('error', 'Error|Paddy price not found.');
            return back();
        }

        $paddyPrice->delete();
        Session::flash('success', 'Success|Paddy price deleted successfully.');

        return redirect()->route('list.paddy.price', array_filter([
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ]));
    }
}