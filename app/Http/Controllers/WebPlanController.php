<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\WebPlanModel;
use App\WebPlanKeysModel;
use App\WebPlanKeysMapModel;
use App\Events\AdminEvent;
use App\Role;
use App\Category;
use App\CategoryRoleMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use Session;

class WebPlanController extends Controller
{
    public function indexKeys(){
        $webPlanKeys = WebPlanKeysModel::orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        return View('webplanskeys.index' , compact('webPlanKeys'));
    }

    public function createKeys(){
        return View('webplanskeys.create');
    }

    public function saveKeys(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'planKey' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $nextOrder = (int) WebPlanKeysModel::max('order_no') + 1;

        WebPlanKeysModel::create([
            'key' => $request->planKey,
            'order_no' => $nextOrder,
        ]);

        Session::flash('success' , 'Plan key generated successfully|');
        return back();
    }

    public function editKeys($webPlanKeyId)
    {
        $data = WebPlanKeysModel::where('id' , $webPlanKeyId)->first();
        return view('webplanskeys.edit' , compact('data'));
    }

    public function updateKeys(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'planKey' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        WebPlanKeysModel::where('id' , $request->id)->update([
            'key' => $request->planKey
        ]);

        Session::flash('success' , 'Plan key updated successfully|');
        return back();
    }

    public function updateKeyStatus($id)
    {
        $webPlanKey = WebPlanKeysModel::findOrFail($id);
        $webPlanKey->update(['status' => !$webPlanKey->status]);

        broadcast(new AdminEvent('plan_key_updated', [
            'id' => $webPlanKey->id,
            'key' => $webPlanKey->key,
            'status' => (int) $webPlanKey->status,
        ]))->toOthers();

        return redirect()->route('list.web.plans.keys')->with('success', 'Key status updated successfully');
    }

    public function changeKeyOrder(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:web_plan_keys,id',
            'order_no' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($request) {
            $key = WebPlanKeysModel::lockForUpdate()->findOrFail($request->id);
            $newOrder = (int) $request->order_no;
            $oldOrder = $key->order_no;

            if ((int) $oldOrder === $newOrder) {
                return;
            }

            $other = WebPlanKeysModel::lockForUpdate()
                ->where('order_no', $newOrder)
                ->where('id', '!=', $key->id)
                ->first();

            $key->update(['order_no' => null]);
            if ($other) {
                $other->update(['order_no' => $oldOrder]);
            }
            $key->update(['order_no' => $newOrder]);
        });

        Session::flash('success', 'Plan key order updated successfully.');
        return redirect()->route('list.web.plans.keys');
    }

    public function indexPlan(){
        $webPlanKeys = WebPlanModel::query()->get();
        $roleNames = Role::query()->pluck('role_name', 'id');
        $categoryNames = Category::query()->pluck('category', 'id');

        foreach ($webPlanKeys->groupBy('role_id') as $roleId => $plans) {
            if ($roleId === null || $roleId === '') {
                continue;
            }
            if (trim((string) ($roleNames[$roleId] ?? '')) !== '') {
                continue;
            }

            $guesses = $plans->map(function ($plan) use ($categoryNames) {
                $categoryName = $plan->category_id ? ($categoryNames[$plan->category_id] ?? null) : null;
                return WebPlanModel::roleNameFromPlanTitle($plan->title, $categoryName);
            })->filter()->countBy()->sortDesc();

            if ($guesses->isNotEmpty()) {
                $roleNames[$roleId] = $guesses->keys()->first();
            }
        }

        return View('webplans.index' , compact('webPlanKeys', 'roleNames', 'categoryNames'));
    }

    public function updateStatus($id)
    {
        $webPlan = WebPlanModel::findOrFail($id);
        $webPlan->update(['status' => (int) $webPlan->status === 1 ? 0 : 1]);

        Session::flash('success', 'Success|Plan status updated successfully.');

        return redirect()->route('list.web.plans');
    }

    public function createPlan(){
        $WebPlanKeysModel = WebPlanKeysModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $roles = $this->webPlanRoleOptions();
        return View('webplans.create', compact('WebPlanKeysModel', 'roles'));
    }

    public function savePlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'role_id'    => 'required',
            'category_id' => 'required',
            'monthly_price' => 'required|numeric|min:0',
            'quarterly_price' => 'required|numeric|min:0',
            'yearly_price' => 'required|numeric|min:0',
            'monthly_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'quarterly_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'yearly_discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Build title from role + category
        $role = Role::find($request->role_id);
        $categoryMap = CategoryRoleMap::with('category_rel')
            ->where('role', $request->role_id)
            ->where('category', $request->category_id)
            ->first();
        $roleName = $role ? strtolower(str_replace(' ', '_', $role->role_name)) : 'unknown';
        $categoryName = ($categoryMap && $categoryMap->category_rel) ? strtolower(str_replace(' ', '_', $categoryMap->category_rel->category)) : 'unknown';
        $planTitle = $roleName . '_' . $categoryName;

        $mDisc = (float) ($request->monthly_discount_percentage ?? 0);
        $qDisc = (float) ($request->quarterly_discount_percentage ?? 0);
        $yDisc = (float) ($request->yearly_discount_percentage ?? 0);
        $mGst  = (float) ($request->monthly_gst ?? 0);
        $qGst  = (float) ($request->quarterly_gst ?? 0);
        $yGst  = (float) ($request->yearly_gst ?? 0);

        $monthlyAfterDisc   = $request->monthly_price   !== null ? $request->monthly_price   - ($request->monthly_price   * $mDisc / 100) : null;
        $quarterlyAfterDisc = $request->quarterly_price !== null ? $request->quarterly_price - ($request->quarterly_price * $qDisc / 100) : null;
        $yearlyAfterDisc    = $request->yearly_price    !== null ? $request->yearly_price    - ($request->yearly_price    * $yDisc / 100) : null;

        $monthlyFinal   = $monthlyAfterDisc   !== null ? round($monthlyAfterDisc   + ($monthlyAfterDisc   * $mGst / 100), 2) : null;
        $quarterlyFinal = $quarterlyAfterDisc !== null ? round($quarterlyAfterDisc + ($quarterlyAfterDisc * $qGst / 100), 2) : null;
        $yearlyFinal    = $yearlyAfterDisc    !== null ? round($yearlyAfterDisc    + ($yearlyAfterDisc    * $yGst / 100), 2) : null;

        $WebPlanModel = WebPlanModel::create([
            'title' => $planTitle,
            'role_id' => $request->role_id,
            'category_id' => $request->category_id,
            'amount' => $request->monthly_price,
            'discount_percentage' => null,
            'monthly_price' => $request->monthly_price,
            'quarterly_price' => $request->quarterly_price,
            'yearly_price' => $request->yearly_price,
            'monthly_final_amount' => $monthlyFinal,
            'quarterly_final_amount' => $quarterlyFinal,
            'yearly_final_amount' => $yearlyFinal,
            'monthly_discount_percentage' => $request->monthly_discount_percentage,
            'quarterly_discount_percentage' => $request->quarterly_discount_percentage,
            'yearly_discount_percentage' => $request->yearly_discount_percentage,
            'monthly_gst' => $request->monthly_gst,
            'quarterly_gst' => $request->quarterly_gst,
            'yearly_gst' => $request->yearly_gst,
        ]);
        $planKeyMap = [];
        if( $request->available  ){
            foreach ($request->available as $key => $value) {
                $planKeyMap[] = ['plan_id' => $WebPlanModel->id, 'key_id' => $value ,'value' => 1 ];
            }
        }
        
        WebPlanKeysMapModel::insert($planKeyMap);

        Session::flash('success' , 'Plan key generated successfully|');
        return back();
    }

    public function editPlan($webPlanId)
    {
        \DB::enableQueryLog();
        $data = WebPlanModel::where('id' , $webPlanId)->with(['getPlanKeyMap' => function($q){
            // return $q->with(['getPlanKey']);
        }])->first();
        $selectedMapKeys = $data->getPlanKeyMap->pluck( 'value' , 'key_id' );
        $WebPlanKeysModel = WebPlanKeysModel::where('status', 1)
            ->orderByRaw('order_no IS NULL, order_no ASC')
            ->orderBy('id')
            ->get();
        $roles = $this->webPlanRoleOptions();
        $debugSql = collect(\DB::getQueryLog())
            ->map(fn ($entry) => self::interpolateQuery($entry['query'], $entry['bindings'] ?? []))
            ->implode(";\n\n").';';
        \DB::disableQueryLog();
        return view('webplans.edit' , compact('data','selectedMapKeys','WebPlanKeysModel','roles','debugSql'));
    }

    /**
     * Roles available when creating/editing web plans.
     *
     * @return \Illuminate\Support\Collection<int|string, string>
     */
    private function webPlanRoleOptions()
    {
        return Role::query()
            ->where('type', 'web')
            ->orderBy('role_name')
            ->pluck('role_name', 'id');
    }

    /**
     * Fill ? bindings into raw SQL for display (debug only, not for execution).
     */
    private static function interpolateQuery(string $sql, array $bindings): string
    {
        foreach ($bindings as $binding) {
            $value = match (true) {
                is_null($binding) => 'NULL',
                is_bool($binding) => $binding ? '1' : '0',
                is_int($binding), is_float($binding) => (string) $binding,
                $binding instanceof \DateTimeInterface => "'".$binding->format('Y-m-d H:i:s')."'",
                default => "'".str_replace("'", "''", (string) $binding)."'",
            };
            $sql = preg_replace('/\?/', $value, $sql, 1);
        }

        return $sql;
    }

    public function updatePlan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'planKey' => 'required',
            'monthly_price' => 'required|numeric|min:0',
            'quarterly_price' => 'required|numeric|min:0',
            'yearly_price' => 'required|numeric|min:0',
            'monthly_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'quarterly_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'yearly_discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $mDisc = (float) ($request->monthly_discount_percentage ?? 0);
        $qDisc = (float) ($request->quarterly_discount_percentage ?? 0);
        $yDisc = (float) ($request->yearly_discount_percentage ?? 0);
        $mGst  = (float) ($request->monthly_gst ?? 0);
        $qGst  = (float) ($request->quarterly_gst ?? 0);
        $yGst  = (float) ($request->yearly_gst ?? 0);

        $monthlyAfterDisc   = $request->monthly_price   !== null ? $request->monthly_price   - ($request->monthly_price   * $mDisc / 100) : null;
        $quarterlyAfterDisc = $request->quarterly_price !== null ? $request->quarterly_price - ($request->quarterly_price * $qDisc / 100) : null;
        $yearlyAfterDisc    = $request->yearly_price    !== null ? $request->yearly_price    - ($request->yearly_price    * $yDisc / 100) : null;

        $monthlyFinal   = $monthlyAfterDisc   !== null ? round($monthlyAfterDisc   + ($monthlyAfterDisc   * $mGst / 100), 2) : null;
        $quarterlyFinal = $quarterlyAfterDisc !== null ? round($quarterlyAfterDisc + ($quarterlyAfterDisc * $qGst / 100), 2) : null;
        $yearlyFinal    = $yearlyAfterDisc    !== null ? round($yearlyAfterDisc    + ($yearlyAfterDisc    * $yGst / 100), 2) : null;

        $WebPlanModel = WebPlanModel::where('id' , $request->id)->update([
            'title' => $request->planKey,
            'amount' => $request->monthly_price,
            'discount_percentage' => null,
            'monthly_price' => $request->monthly_price,
            'quarterly_price' => $request->quarterly_price,
            'yearly_price' => $request->yearly_price,
            'monthly_final_amount' => $monthlyFinal,
            'quarterly_final_amount' => $quarterlyFinal,
            'yearly_final_amount' => $yearlyFinal,
            'monthly_discount_percentage' => $request->monthly_discount_percentage,
            'quarterly_discount_percentage' => $request->quarterly_discount_percentage,
            'yearly_discount_percentage' => $request->yearly_discount_percentage,
            'monthly_gst' => $request->monthly_gst,
            'quarterly_gst' => $request->quarterly_gst,
            'yearly_gst' => $request->yearly_gst,
        ]);
        $planKeyMap = [];
        if( $request->available  ){
            foreach ($request->available as $key => $value) {
                $planKeyMap[] = ['plan_id' => $request->id, 'key_id' => $value ,'value' => 1 ];
            }
            WebPlanKeysMapModel::where('plan_id' , $request->id)->delete();
            WebPlanKeysMapModel::insert($planKeyMap);
        }
        

        Session::flash('success' , 'Plan key updated successfully|');
        return back();
    }

}
