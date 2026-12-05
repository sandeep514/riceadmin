<?php

namespace App\Http\Controllers;

use App\LivePrice;
use App\LivePriceQualityStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Public (no-auth) live rice price APIs for 3rd-party consumers.
 */
class PublicLivePriceController extends Controller
{
    /**
     * Latest calendar day's live prices, nested as:
     * state → riceType (basmati / non-basmati) → riceName → form → price fields
     *
     * Optional query params:
     * - state (exact match, e.g. PUNJAB-HARYANA)
     * - riceType (basmati | non-basmati)
     * - year (cropYear filter)
     */
    public function latest(Request $request)
    {
        $stateFilter = $request->filled('state') ? trim((string) $request->input('state')) : null;
        $riceTypeFilter = $request->filled('riceType')
            ? strtolower(trim((string) $request->input('riceType')))
            : null;
        $cropYear = $request->filled('year') ? trim((string) $request->input('year')) : null;

        if ($riceTypeFilter !== null) {
            $riceTypeFilter = str_replace([' ', '_'], '-', $riceTypeFilter);
            if (! in_array($riceTypeFilter, ['basmati', 'non-basmati'], true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'riceType must be basmati or non-basmati.',
                    'data' => (object) [],
                ], 422);
            }
        }

        $version = (int) Cache::get('web:prices:version', 1);
        $payload = Cache::remember(
            'public:live_prices:latest:v'.$version.':'.md5(json_encode([$stateFilter, $riceTypeFilter, $cropYear])),
            120,
            function () use ($stateFilter, $riceTypeFilter, $cropYear) {
                return $this->latestPayload($stateFilter, $riceTypeFilter, $cropYear);
            }
        );

        $status = (int) ($payload['http_status'] ?? 200);
        unset($payload['http_status']);

        return response()->json($payload, $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function latestPayload(?string $stateFilter, ?string $riceTypeFilter, ?string $cropYear): array
    {
        $baseQuery = LivePrice::query()
            ->where('name', '!=', '0')
            ->where('form', '!=', '0')
            ->whereNotNull('min_price')
            ->whereNotNull('max_price')
            ->when($stateFilter, fn ($q) => $q->where('state', $stateFilter))
            ->when($cropYear !== null && $cropYear !== '', function ($q) use ($cropYear) {
                $q->where(function ($inner) use ($cropYear) {
                    $inner->where('cropYear', $cropYear);
                    if (preg_match('/^\d{4}$/', $cropYear)) {
                        $inner->orWhere('cropYear', 'like', $cropYear . '-%')
                            ->orWhere('cropYear', 'like', $cropYear . '/%');
                    }
                });
            });

        $lastRecord = (clone $baseQuery)->orderByDesc('id')->first();

        if (! $lastRecord || ! $lastRecord->created_at) {
            return [
                'http_status' => 200,
                'status' => true,
                'message' => 'No live prices found.',
                'date' => null,
                'data' => (object) [],
            ];
        }

        $latestAt = Carbon::parse($lastRecord->created_at, LivePrice::TIMEZONE)
            ->timezone(LivePrice::TIMEZONE);
        $latestDateTime = $latestAt->format('Y-m-d H:i:s');
        [$dayStart, $dayNext] = LivePrice::createdAtDayRange($latestAt);

        $rows = LivePrice::query()
            ->with([
                'name_rel:id,name,type,order,status',
                'form_rel:id,form_name,description,type,order,status',
            ])
            ->join('rice_names as rn', 'rn.id', '=', 'live_prices.name')
            ->join('rice_forms as rf', 'rf.id', '=', 'live_prices.form')
            ->select('live_prices.*')
            ->where('live_prices.name', '!=', '0')
            ->where('live_prices.form', '!=', '0')
            ->whereNotNull('live_prices.min_price')
            ->whereNotNull('live_prices.max_price')
            ->where('live_prices.created_at', '>=', $dayStart)
            ->where('live_prices.created_at', '<', $dayNext)
            ->when($stateFilter, fn ($q) => $q->where('live_prices.state', $stateFilter))
            ->when($cropYear !== null && $cropYear !== '', function ($q) use ($cropYear) {
                $q->where(function ($inner) use ($cropYear) {
                    $inner->where('live_prices.cropYear', $cropYear);
                    if (preg_match('/^\d{4}$/', $cropYear)) {
                        $inner->orWhere('live_prices.cropYear', 'like', $cropYear . '-%')
                            ->orWhere('live_prices.cropYear', 'like', $cropYear . '/%');
                    }
                });
            })
            ->when($riceTypeFilter, function ($q) use ($riceTypeFilter) {
                $q->where('rn.type', $riceTypeFilter)
                    ->where('rf.type', $riceTypeFilter);
            })
            ->where('rf.status', 1)
            ->orderByRaw('COALESCE(live_prices.state_order, 999999) ASC')
            ->orderBy('live_prices.state')
            ->orderByRaw('COALESCE(rn.`order`, 999999) ASC')
            ->orderBy('rn.name')
            ->orderByRaw('COALESCE(rf.`order`, 999999) ASC')
            ->orderBy('rf.form_name')
            ->orderByDesc('live_prices.id')
            ->get();

        // One row per state + rice + form for the latest date (keep last added / highest id).
        $rows = $rows
            ->filter(fn ($row) => $row->name_rel && $row->form_rel && $row->state)
            ->groupBy(fn ($row) => implode('|', [
                (string) $row->state,
                (string) $row->name,
                (string) $row->form,
            ]))
            ->map(fn ($group) => $group->sortByDesc('id')->first())
            ->values();

        $qualityByState = [];
        foreach ($rows->pluck('state')->unique()->filter() as $stateName) {
            $map = [];
            foreach (LivePriceQualityStatus::query()->where('state', $stateName)->get(['name', 'form', 'status']) as $qs) {
                $map[(int) $qs->name.'|'.(int) $qs->form] = (int) $qs->status;
            }
            $qualityByState[(string) $stateName] = $map;
        }

        $nested = [];

        foreach ($rows as $row) {
            $riceType = strtolower((string) ($row->name_rel->type ?? ''));
            $riceType = str_replace([' ', '_'], '-', $riceType);
            if ($riceType === '') {
                continue;
            }

            $state = (string) $row->state;
            $riceName = (string) $row->name_rel->name;
            $formName = (string) $row->form_rel->form_name;
            $qualityStatus = $qualityByState[$state][(int) $row->name.'|'.(int) $row->form]
                ?? LivePriceQualityStatus::STATUS_OPEN;

            if (! isset($nested[$state])) {
                $nested[$state] = [];
            }
            if (! isset($nested[$state][$riceType])) {
                $nested[$state][$riceType] = [];
            }
            if (! isset($nested[$state][$riceType][$riceName])) {
                $nested[$state][$riceType][$riceName] = [];
            }

            $nested[$state][$riceType][$riceName][$formName] = [
                'rice_name' => $riceName,
                'form' => $formName,
                'description' => $row->form_rel->description,
                'crop_year' => $row->cropYear,
                'min_price' => $row->min_price,
                'max_price' => $row->max_price,
                'up_down' => $row->up_down,
                'demand' => $row->demand,
                'availability' => $row->demand,
                'opening' => $row->opening,
                'quality_status' => $qualityStatus,
                'quality_status_label' => LivePriceQualityStatus::labelFor($qualityStatus),
                'is_on_hold' => LivePriceQualityStatus::isHold($qualityStatus),
            ];
        }

        // Prefer basmati before non-basmati under each state.
        foreach ($nested as $state => $byType) {
            uksort($byType, function ($a, $b) {
                $order = ['basmati' => 0, 'non-basmati' => 1];

                return ($order[$a] ?? 99) <=> ($order[$b] ?? 99) ?: strcmp((string) $a, (string) $b);
            });
            $nested[$state] = $byType;
        }

        return [
            'http_status' => 200,
            'status' => true,
            'message' => 'Latest live rice prices.',
            'date' => $latestDateTime,
            'filters' => [
                'state' => $stateFilter,
                'riceType' => $riceTypeFilter,
                'year' => $cropYear,
            ],
            'data' => empty($nested) ? (object) [] : $nested,
        ];
    }
}
