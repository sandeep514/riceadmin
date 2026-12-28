<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\RiceForm;
use App\RiceName;
use App\RiceType;
use App\RiceBrandForm;
use App\Port;
use App\PublicPacking;
use App\TradeQueriesINR;
use App\LivePrice;
use Session;
use Carbon\Carbon;
use App\User;
use App\FreeTrialMonths;
use App\Version;
use App\QualityMaster;
use App\USD_prices;
use App\USD_defaultmaster;
use App\Defaultvalue;
use App\SellQueriesINR;
use App\FutureSellQueriesINR;
use App\BuyQueriesINR;
use App\FutureBuyQueriesINR;
use App\Buyerpackinginr;
use App\SellerPackingINR;
use App\RiceFormMilestone3;
use App\Packing;
use Mail;
use App\Support\QueuedMail;
use Maatwebsite\Excel\Facades\Excel;
use App\Export\CalculatorExport;
use App\Support\UsdPricePackingFilter;
use App\Export\MasterRiceFormExport;
use App\Export\MasterRiceNameExport;
use App\Export\MasterCityExport;
use App\Export\MasterStateExport;
use App\Export\MasterRiceBrandFormExport;
use App\Export\MasterRiceFormMilestone3Export;

class MasterController extends Controller
{
	public function index(){
		return view('master.create');	
	}

	public function listRiceType(){
		$riceForm = RiceForm::orderBy('order', 'ASC')->get();
		return view('master.listRiceForm' , compact('riceForm'));
	}

	public function getRiceTypeById($riceTypeId){
		$riceForm = RiceForm::where('id' , $riceTypeId)->first();
		return view('master.editRiceForm' , compact('riceForm'));

	}

	public function updateRiceTypeById(Request $request)
	{
		if( !$request->has('riceType') || $request->riceType == null ){
			Session::flash('message' , 'Form Name is required.');
			return back();
		}
		if( !$request->has('name') || $request->name == null ){
			Session::flash('message' , 'Type field is required.');
			return back();
		}
		RiceForm::where('id' , $request->id)->update([
			'form_name' => $request->name,
			'description' => $request->filled('description') ? trim((string) $request->description) : null,
			'type' => $request->riceType,
			'order' => $request->order ?? null,
		]);
		return back();
	}

	public function updateRiceTypeDescription(Request $request)
	{
		$request->validate([
			'id' => 'required|integer|exists:rice_forms,id',
			'description' => 'nullable|string|max:5000',
		]);

		$riceForm = RiceForm::find($request->id);
		if (! $riceForm) {
			return response()->json(['status' => false, 'message' => 'Rice form not found.'], 404);
		}

		$description = $request->filled('description') ? trim((string) $request->description) : null;
		$riceForm->update(['description' => $description === '' ? null : $description]);

		$saved = $riceForm->fresh()->description;

		return response()->json([
			'status' => true,
			'message' => 'Description updated.',
			'description' => $saved,
			'description_preview' => $saved ? \Illuminate\Support\Str::limit($saved, 80) : '—',
		]);
	}


	public function createRiceType(Request $request){
		if( !$request->has('riceType') || $request->riceType == null ){
			Session::flash('message' , 'Form Name is required.');
			return back();
		}
		if( !$request->has('name') || $request->name == null ){
			Session::flash('message' , 'Type field is required.');
			return back();
		}

		RiceForm::create([
			'form_name' => $request->name,
			'description' => $request->filled('description') ? trim((string) $request->description) : null,
			'type' => $request->riceType,
			'order' => $request->order ?? null,
		]);
		return back();
	}

	public function deleteRiceType($id){
		RiceForm::where('id' , $id)->delete();
		return back();
	}

	public function changeRiceTypeStatus($id, $status)
	{
		if (! in_array((int) $status, [0, 1], true)) {
			Session::flash('error', 'Error|Invalid status selected.');
			return back();
		}

		$riceForm = RiceForm::find($id);
		if (! $riceForm) {
			Session::flash('error', 'Error|No record found!');
			return back();
		}

		$riceForm->update(['status' => (int) $status]);
		Session::flash('success', 'Success|Rice form ' . ((int) $status === 1 ? 'activated' : 'deactivated') . ' successfully!');

		return back();
	}
	public function deleteStatePort($state){
		$portData = Port::where('id' , $state)->first();
		$portState = $portData->state;
		Port::where('state' , $portState)->delete();
		return back();
	}
	public function listRiceQuality(){
		$riceName = RiceName::orderBy('order', 'ASC')->get();
		return view('master.listRiceName', compact('riceName'));
	}

	public function createRiceQuality(Request $request){
		if( !$request->has('riceType') || $request->riceType == null ){
			Session::flash('message' , 'Form Name is required.');
			return back();
		}
		if( !$request->has('name') || $request->name == null ){
			Session::flash('message' , 'Type field is required.');
			return back();
		}

		RiceName::create([
			'name' => $request->name,
			'type' => $request->riceType,
			'type_status' => ($request->riceType == 'basmati')? 1: 2,
			'order' => $request->order ?? null,
			'status' => 1,
		]);
		return back();
	}

	public function getCityById($id)
	{
		$decoded = base64_decode($id);

		$livePrices = LivePrice::where('state' , $decoded)->first();
		return view('master.editPriceState' , compact('livePrices'));
	}

	public function updateCityById(Request $request)
	{
		$livePrice = LivePrice::where(['id' => $request->id])->first();

		LivePrice::where(['state' => $livePrice->state])->update(['state' => $request->state]);
		Session::flash('message' , 'Price State updated successfully');
		return redirect()->route('master.list.city');
	}
	
	public function getRicequalityById($riceQualityId)
	{
		$riceName = RiceName::where('id' , $riceQualityId)->first();
		return view('master.editRiceName', compact('riceName'));
	}
	
	public function updateRiceQualityById(Request $request)
	{
		if( !$request->has('riceType') || $request->riceType == null ){
			Session::flash('message' , 'Form Name is required.');
			return back();
		}
		if( !$request->has('name') || $request->name == null ){
			Session::flash('message' , 'Type field is required.');
			return back();
		}
		RiceName::where('id' , $request->id)->update([
			'name' => $request->name,
			'from_month' => $request->from_month??'',
			'end_month' => $request->end_month??'',
			'type' => $request->riceType,
			'order' => $request->order ?? null,
		]);
		return back();
	}
	
	public function deleteRiceQuality($id){
		RiceName::where( 'id' ,$id )->delete();
		return back();
	}

	public function changeRiceQualityStatus($id, $status)
	{
		if (! in_array((int) $status, [0, 1], true)) {
			Session::flash('error', 'Error|Invalid status selected.');

			return back();
		}

		$riceName = RiceName::find($id);
		if (! $riceName) {
			Session::flash('error', 'Error|No record found!');

			return back();
		}

		$riceName->update(['status' => (int) $status]);
		Session::flash('success', 'Success|Rice quality ' . ((int) $status === 1 ? 'activated' : 'deactivated') . ' successfully!');

		return back();
	}

	public function listCity(){
		$cities = LivePrice::select('id' , 'state_order' , 'state')->groupBy('state')->get()->toArray();
		// $cities = LivePrice::get()->pluck( 'status' ,'state');
		return view('master.listCity' , compact('cities'));
	}

	public function deleteCity($cityId)
	{
		$cityName = base64_decode($cityId);

	}

	public function editCity(Request $request)
	{
		$cityName = base64_decode($cityId);
		// LivePrice::where('state' , $cityName)->
		return view('master.editCity' , compact('cityName'));
	}

	public function createCity(Request $request){
		$lastCityOrder = LivePrice::orderBy('state_order' , 'desc')->first();
		LivePrice::create(['name' => 0,'form' => 0 , 'state' => $request->name , 'up_down' => 'up','state_order' => ((int)$lastCityOrder->state_order+1)]);
		
		Session::flash('message' , 'City added successfully');
		return back();
	}



	public function listRiceBrandQuality(){
		$riceForm = RiceBrandForm::select('id','form_name','type','order','status')->orderBy('order')->get();

		return view('master.listRiceBrandForm' , compact('riceForm'));
	}


	public function createRiceBrandQuality(Request $request){

		if( !$request->has('name') || $request->name == null ){
			Session::flash('message' , 'Form is required.');
			return back();
		}
		if( !$request->has('riceType') || $request->riceType == null ){
			Session::flash('message' , 'Type is required.');
			return back();
		}

		$save = ['form_name' => $request->name,'type' => $request->riceType,'order' => $request->order ?? null];
		RiceBrandForm::create($save);

		Session::flash('message' , 'Rice brand form added successfully');
		return back();		
	}


	public function deleteRiceBrandQuality($id){
		$formStatus = 0;
		$form = RiceBrandForm::where('id' , $id);
		if( $form->first()->status == 0 ){
			$formStatus = 1;
		}

		$form->update(['status' => $formStatus]);
		Session::flash('message' , 'Rice brand form status updated successfully');
		return back();
	}

	public function editRiceBrandQuality($id){
		$riceForm = RiceBrandForm::find($id);
		if (!$riceForm) {
			Session::flash('message', 'Record not found.');
			return redirect()->route('master.list.rice.brand.quality');
		}
		return view('master.editRiceBrandForm', compact('riceForm'));
	}

	public function updateRiceBrandQuality(Request $request, $id){
		$request->validate([
			'name'     => 'required|string|max:255',
			'riceType' => 'required|in:basmati,non-basmati',
			'order'    => 'nullable|integer',
			'status'   => 'required|in:0,1',
		]);
		$riceForm = RiceBrandForm::find($id);
		if (!$riceForm) {
			Session::flash('message', 'Record not found.');
			return redirect()->route('master.list.rice.brand.quality');
		}
		$riceForm->update([
			'form_name' => $request->name,
			'type'      => $request->riceType,
			'order'     => $request->order,
			'status'    => $request->status,
		]);
		Session::flash('message', 'Rice brand form updated successfully.');
		return redirect()->route('master.list.rice.brand.quality');
	}






	public function statusCity($cityId)
	{
		$cityName = base64_decode($cityId);

		$livePrices = LivePrice::where('state' , $cityName)->first();
		if( $livePrices->status == 0 ){
			LivePrice::where('state' , $cityName)->update(['status' => 1]);
		}else{
			LivePrice::where('state' , $cityName)->update(['status' => 0]);
		}

		Session::flash('message' , 'Status changes successfully');
		return back();
	}

	public function createPort(Request $request)
	{
		$request->validate([
			'state' => 'required|unique:ports',
		]);
		
        $availableRoute =   Port::where('route' ,'!=', '0')->get()->groupBy('route');
		$data  = Port::orderBy('state_order','DESC')->first();
		$order = 0;
		if($data != null){
			$order = $data->state_order;
		}
        if($availableRoute->keys()->count() > 0 ){
            foreach( $availableRoute->keys() as $k => $v ){
                Port::create([ 'state' => $request->state,'route' => $v,'price' => 0,'state_order' => $order+1]);    
            }    
        }else{
            Port::create([ 'state' => $request->state,'route' => '0','price' => 0,'state_order' => $order+1]);
        }
        
		Session::flash('message' , 'City added successfully');
		return back();
	}

	public function listState()
	{

	}

	public function listRoute()
	{
		$ports = Port::where('route' , '!=' , '0')->get()->pluck( 'id' , 'route' );
		return view('master.listRoutes' , compact('ports'));
	}

	public function deleteRoute($id)
	{
		$getPortROute = Port::select('route')->where('id' , $id)->first();
		if( $getPortROute != null ){
			$routeName = $getPortROute->route;
			Port::where('route' , $routeName)->delete();
		}
		Session::flash('message' , 'Route deleted successfully.');
		return back();
	}

	public function getPortROute($id)
	{
		$getPortRoute = Port::where('id' , $id)->first();
		if( $getPortRoute != null ){
			return view('editTransportRoute' , compact('getPortRoute'));
		}
		Session::flash('error' , 'Something went wrong');
		return back();
	}

	public function updateTransportRoute(Request $request)
	{
		$port = Port::where( 'id' , $request->id )->first();

		$routeExplode = explode(' ', $request->route);
		$routeImplode = implode('_', $routeExplode);
		$portIds = Port::where(['route' => $port->route])->get()->map(function($query){
			return $query->id;
		});
		$portIdsArray = $portIds->toArray();

		Port::whereIn( 'id' , $portIdsArray )->update([ 'route' => $routeImplode ]);
		Session::flash('message' , 'Route updated successfully');
		return back();
	}

	public function getTransportRoute($routeId)
	{

		$port = Port::where('id' , $routeId)->first();
		$explodedArray = explode('_',$port->route);
		$implodedString = implode(' ' , $explodedArray);
		$port->route = $implodedString;

		return view('master.editTransportRoute' , compact('port'));
	}

	public function editPort($stateid)
	{
		$port = Port::where('id' , $stateid)->first();
		if( $port != null ){
			$portState = $port;
			return view('master.editState' , compact('portState'));
		}

		return back();
	}

	public function updatePort(Request $request)
	{

		$port = Port::where('id' , $request->id)->first();
		
		Port::where('state' , $port->state)->update(['state' => $request->state]);
		
		if( $request->has('uploadBanner') ){
		    if( $request->uploadBanner != null ){
		        $file = $request->file('uploadBanner');
        		$filename = rand(1111,9999).'_'.$file->getClientOriginalName();
        		$fileExtention = $file->getclientoriginalextension();
        		
                if( $fileExtention == 'jpg' || $fileExtention == "JPEG" || $fileExtention == 'png' || $fileExtention == "PNG" ){
                    $destination = 'uploads/banner';
            		$file->move($destination , $filename);
            		Port::where([ 'state' => $port->state ])->update(['banner' => $filename]);
                }else{
                    return back()->withErrors(['fileFormat' => 'File Extention must be jpg or png.']);
                }
		    }
		}
		
		return back();
	}

	public function createRoute(Request $request)
	{
		$request->validate([
			'route' => 'required',
		]);

		$explodedArray = explode(' ',$request->route);
		$implodedString = implode('_' , $explodedArray);
		$request->route = $implodedString;

		$listPorts = Port::get()->pluck('id' , 'state');
		foreach($listPorts as $k => $v){
			Port::create([ 'state' => $k ,'route' => $request->route,'price' => 0]);
		}
		Session::flash('message' , 'Port added successfully');
		return back();
	}

	public function listPort() {
		$ports = Port::get()->pluck( 'id' , 'state' );
		return view('master.listState' , compact('ports'));	
	}
	
	public function changedateofexistinguser()
	{
		return view('trialPeriod.index');
	}

	public function saveTrialPeriod(Request $request)
	{
		$carbonNow = Carbon::now()->format('Y-m-d');
		$updatedDate = Carbon::now()->addMonths($request->trialPeriod)->format('Y-m-d');
		User::where('id' ,'!=' , 1)->where( 'expired_on'  ,'<=', Carbon::now()->addMonths(1)->format('Y-m-d'))->update(['expired_on' => $updatedDate]);
 		return back();
	}
	
	public function changeTrialPeriodDate()
	{
		$trialMonth = FreeTrialMonths::where('id' , 1)->first();
		return view('trialMonth.index' ,compact('trialMonth'));
	}

	public function trialPeriodMonthSave(Request $request){
		FreeTrialMonths::where('id' , 1)->update(['month' => $request->trialPeriod]);
		$trialMonth = FreeTrialMonths::where('id' , 1)->first();
		return back();
	}

	public function createVersion(){
		$latestVersion = Version::orderBy('id' , 'desc')->first();
        return View('version.create' , compact('latestVersion')) ;
	}

	public function saveVersion(Request $request)
	{
		$request->validate([
			'version' => 'required',
		]);
		$version = Version::create([
			'version' => $request->version,
		]);
		return back();
	}
	
	public function createCalculator(Request $request)
	{
		[$from, $to, $packing] = $this->resolveCalculatorFilters($request);

		$qualityIds = QualityMaster::query()->pluck('id');
		// Default to the latest date present in USD_prices (not today),
		// so restored backup data (e.g. 2026-04-01) still lists instead of showing empty.
		// If today is not added yet, this shows the last day that has prices.
		$today = Carbon::now()->format('Y-m-d');
		$latest = USD_prices::whereIn('rice', $qualityIds)->orderBy('created_at', 'DESC')->value('created_at');
		$maxDate = $latest ? Carbon::parse($latest)->format('Y-m-d') : null;
		if ($from === null && $to === null && $maxDate !== null) {
			$from = $maxDate;
			$to = $maxDate;
		}
		// Banner only on the default (unfiltered) view: today missing => we show last available date.
		$showingFallback = $request->input('from') === null && $request->input('to') === null
			&& $maxDate !== null && $maxDate < $today;
		$usdPriceQuery = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])
			->whereIn('rice', $qualityIds)
			->orderBy('created_at', 'DESC');

		$this->applyCalculatorCreatedAtRange($usdPriceQuery, $from, $to);
		$packingIds = $this->calculatorPackingIds($packing);
		if ($packingIds !== null) {
			if ($packingIds === []) {
				$usdPriceQuery->whereRaw('1 = 0');
			} else {
				$usdPriceQuery->whereIn('usd_defaultMaster_id', $packingIds);
			}
		}
		// Paginate: a wide from-to range can span thousands of rows
		// (one row per packing per save) and exhaust memory while rendering.
		$usdPrice = $usdPriceQuery->paginate(50)->appends($request->except('page'));


		// $usdPrice = [];
		// foreach($query as $k => $v){
		// 	$usdPricing = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])->where('rice' , $v)->orderBy('created_at' , 'DESC')->first();
		// 	if( $usdPricing != null){
		// 		$usdPrice[] = $usdPricing;
		// 	}
		// }


		// $data2 = $query->toArray();

		// $processedData = [];
		// $data = USD_prices::get()->map(function ($query) use ($data2){
		// 	return $query->where('rice' , $data2)->orderBy('created_at' , 'DESC')->first();
		// });


		// $uniqueArray = array_unique($data);
		// $arrayValues = array_values($uniqueArray);

		// $lastSecondDate = 0;

		// if( count($arrayValues) > 1 ){
		// 	$lastSecondDate = $arrayValues[(count($arrayValues) - 2)];
		// 	$usdPrice = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])->orderBy('id' , 'DESC')->whereDate('created_at' , '>=' , $lastSecondDate)->where('status' , 1)->get();
		// }elseif( count($arrayValues) == 1 ){
		// 	$lastSecondDate = $arrayValues[(count($arrayValues) - 1)];
		// 	$usdPrice = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])->orderBy('id' , 'DESC')->whereDate('created_at' , '>=' , $lastSecondDate )->where('status' , 1)->get();
		// }else{
		// 	$usdPrice = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])->orderBy('id' , 'DESC')->where('status' , 1)->get();
		// }

		$riceName = QualityMaster::query()->orderBy('id')->get();
		$defaultValue = Defaultvalue::first();
		$dollarRate = optional($defaultValue)->dollarvalue;
		$packings = USD_defaultmaster::orderBy('bag_size')->orderBy('bag_type')->get(['id', 'bag_size', 'bag_type']);

		return view('calculator.create', compact('riceName', 'usdPrice', 'dollarRate', 'defaultValue', 'packings', 'from', 'to', 'packing', 'maxDate', 'today', 'showingFallback'));
	}

	public function exportCalculator(Request $request)
	{
		[$from, $to, $packing] = $this->resolveCalculatorFilters($request);

		$export = new CalculatorExport($from, $to, $this->calculatorPackingIds($packing));
		$total = $export->query()->count();

		// PhpSpreadsheet holds the whole sheet in memory (~1KB/cell),
		// so cap one file to what a typical 128-256M PHP limit can build.
		$maxRows = 5000;
		if ($total > $maxRows) {
			return back()->withErrors(['error' => 'Too much data for one Excel file ('.number_format($total).' rows, max '.number_format($maxRows).'). Please select a shorter date range or a specific packing and export again.']);
		}
		if ($total === 0) {
			return back()->withErrors(['error' => 'No calculator records found for the selected filters.']);
		}

		@ini_set('memory_limit', '512M');
		if (function_exists('set_time_limit')) {
			@set_time_limit(300);
		}

		$filename = 'calculator_'.($from ?? 'start').'_'.($to ?? 'end').($packing ? '_packing-'.$packing : '').'.xlsx';

		try {
			return Excel::download($export, $filename);
		} catch (\Throwable $e) {
			Log::error('Calculator export failed', [
				'message' => $e->getMessage(),
				'file' => $e->getFile(),
				'line' => $e->getLine(),
				'from' => $from,
				'to' => $to,
				'packing' => $packing,
			]);

			return back()->withErrors(['error' => 'Excel export failed: '.$e->getMessage()]);
		}
	}

	private function resolveCalculatorFilters(Request $request): array
	{
		$from = $this->validFilterDate($request->input('from'));
		$to = $this->validFilterDate($request->input('to'));
		if ($from && $to && $from > $to) {
			[$from, $to] = [$to, $from];
		}
		$packing = $request->input('packing');
		$packing = is_numeric($packing) && (int) $packing > 0 ? (int) $packing : null;

		return [$from, $to, $packing];
	}

	/**
	 * Packing = All on the calculator list/export shows every packing master row.
	 *
	 * @return list<int>|null null = no packing constraint (no matching masters)
	 */
	private function calculatorPackingIds(?int $packing): ?array
	{
		if ($packing === null) {
			return null;
		}

		return [$packing];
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

	/**
	 * Inclusive calendar-day filter that can use a created_at index.
	 *
	 * @param  \Illuminate\Database\Eloquent\Builder  $query
	 */
	private function applyCalculatorCreatedAtRange($query, ?string $from, ?string $to): void
	{
		if ($from) {
			$query->where('created_at', '>=', $from.' 00:00:00');
		}
		if ($to) {
			$query->where('created_at', '<', Carbon::createFromFormat('Y-m-d', $to)->addDay()->format('Y-m-d').' 00:00:00');
		}
	}

	public function USDPriceReport()
	{
		$threeDaysBackDate = Carbon::now()->subDays(2)->format('Y-m-d');

		$query = QualityMaster::get()->map(function($query){
			return $query->id;
		});
		$usdPrice = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])->whereIn('rice' , $query)->orderBy('created_at' , 'DESC')->get();

		$riceName = QualityMaster::all();
		$defaultValue = Defaultvalue::first();
		$dollarRate = $defaultValue->dollarvalue;
		
		return view('reports.index' , compact('riceName' , 'usdPrice','dollarRate'));
	}
	

	public function editRiceQualityUSD($id)
	{
		$riceName = QualityMaster::all();
		$usdPrice = USD_prices::with(['getRiceQuality','getUSDDefaultMaster'])->where('id' , $id)->first();

		$defaultValue = Defaultvalue::first();

		$dollarRate = $defaultValue->dollarvalue;

		return view('calculator.edit' , compact('riceName' , 'usdPrice','dollarRate'));
	}
	public function saveCalculator(Request $request)
	{
		$riceName 		= $request->riceName;
		$ricemin 		= $request->ricemin;
		$ricemax 		= $request->ricemax;
		$transportmin 	= $request->portmin;
		$transportmax 	= $request->portmax;
		$category 		= $request->bag;
		$charges 		= $request->charges;
		$dollarrate 	= $request->dollar;
		$percentageValue= $request->percentage;

		if($ricemin === '' || $ricemin === null){
            $ricemin = 0;
        }
        if($ricemax === '' || $ricemax === null){
            $ricemax = 0;
        }
        if($transportmin === '' || $transportmin === null){
            $transportmin = 0;
        }
        if($transportmax === '' || $transportmax === null){
            $transportmax = 0;
        }
        $ricemin = (float) $ricemin;
        $ricemax = (float) $ricemax;
        $transportmin = (float) $transportmin;
        $transportmax = (float) $transportmax;
        if( $ricemax < $ricemin ){
            // alert('Rice max price should be greater than Rice min price.');
            return false;
        }
        if( $transportmax < $transportmin ){
            // alert('Transport max price should be greater than Transport min price.');
            return false;
        }
		$Fobmin = 0;
		$Fobmax = 0;
		$totalMin = 0;
		$exchangeRatemin = 0;
		$totalMax = 0;
        $exchangeRatemax = 0;

        if( $ricemin != 0 && $ricemax != 0 && $transportmin != '' && $transportmax != '' && $category != '' && $transportmin != ''&& $transportmax != '' && $dollarrate != '' && $percentageValue != '' && $charges != ''){
           
            $totalMin = (float)((float)($ricemin)+(float)($category)+(float)($transportmin)+(float)($charges));
            $totalMax = (float)((float)($ricemax)+(float)($category)+(float)($transportmax)+(float)($charges));
            $exchangeRatemin = (float)(((float)($totalMin) / $dollarrate));
            $exchangeRatemax = (float)(((float)($totalMax)/ $dollarrate));
            $Fobmin = (((float)((($exchangeRatemin*$percentageValue)/100 )) + (float)((float)($exchangeRatemin))));
            $Fobmax = (((float)((($exchangeRatemax*$percentageValue)/100 )) + (float)((float)($exchangeRatemax))));

            $total = (($totalMin).' - '.($totalMax));
            $exchangeRate = (($exchangeRatemin).' - '.($exchangeRatemax));
            $fob = (($Fobmin).' - '.($Fobmax));
        }
			

        if( $ricemin != 0 && $ricemax == 0 && $transportmin != '' && $transportmax != '' && $category != '' && $transportmin != ''&& $transportmax != '' && $dollarrate != '' && $percentageValue != ''){
           
            $totalMin = (float)((float)($ricemin)+(float)($category)+(float)($transportmin)+(float)($charges));
            
            $exchangeRatemin = (float)(((float)($ricemin)+(float)($category)+(float)($transportmin) ) / $dollarrate);
            $Fobmin = (((float)((($exchangeRatemin*$percentageValue)/100 )) + (float)((float)($exchangeRatemin))));
            $Fobmax = (((float)((($exchangeRatemax*$percentageValue)/100 )) + (float)((float)($exchangeRatemax))));

            $total = (($totalMin).' - '.($totalMax));
			$exchangeRate = (($exchangeRatemin).' - '.($exchangeRatemax));
			$fob = (($Fobmin).' - '.($Fobmax));
        }
		
        if( $ricemin == 0 && $ricemax != 0 && $transportmin != '' && $transportmax != '' && $category != '' && $transportmin != ''&& $transportmax != '' && $dollarrate != '' && $percentageValue != ''){
           
            
            $totalMax = (float)((float)($ricemax)+(float)($category)+(float)($transportmax)+(float)($charges));
            
            $exchangeRatemax = (float)(((float)($ricemax)+(float)($category)+(float)($transportmax) ) / $dollarrate);
            $Fobmin = (((float)((($exchangeRatemin*$percentageValue)/100 )) + (float)((float)($exchangeRatemin))));
            $Fobmax = (((float)((($exchangeRatemax*$percentageValue)/100 )) + (float)((float)($exchangeRatemax))));

            $total = (($totalMin).' - '.($totalMax));
            $exchangeRate = (($exchangeRatemin).' - '.($exchangeRatemax));
            $fob = (($Fobmin).' - '.($Fobmax));
        }
        
        

        $totalMin 			= $totalMin;
        $totalMax 			= $totalMax;
        $exchangeRatemin 	= ( round($exchangeRatemin , 2) );
        $exchangeRatemax 	= ( round($exchangeRatemax , 2) );
        $Fobmin 			= ( round($Fobmin) );
        $Fobmax 			= ( round($Fobmax) );
        
        $qualityMaster = QualityMaster::where('id' , $riceName)->first();
        if (! $qualityMaster) {
            return back()->withErrors(['error' => 'Rice quality not found.']);
        }
        if( $qualityMaster->quality_type_status == 1 ){
	        $applied_for = 0;
        }else{
	        $applied_for = 1;
        }

		$fiftyKGbagPMT = USD_defaultmaster::where([ 'applied_for' => $applied_for , 'bag_size' => '50kg' ])->first();
        if (! $fiftyKGbagPMT) {
            return back()->withErrors(['error' => '50kg packing master not found.']);
        }

		$fiftyKGbagPMTPrice = $fiftyKGbagPMT->PMT_USD;

        $selectedAppliedFor = USD_defaultmaster::where('applied_for' ,$applied_for)->get(['id', 'PMT_USD']);
        $now = Carbon::now();
        $rows = [];

        foreach ($selectedAppliedFor as $v) {
            $rows[] = [
                'rice' => $riceName,
                'ricemin' => $ricemin,
                'ricemax' => $ricemax,
                'transportmin' => $transportmin,
                'transportmax' => $transportmax,
                'category' => $category,
                'charges' => $charges,
                'dollarrate' => $dollarrate,
                'percentageValue' => $percentageValue,
                'totalMin' => $totalMin,
                'totalMax' => $totalMax,
                'exchangeRatemin' => $exchangeRatemin,
                'exchangeRatemax' => $exchangeRatemax,
                'fobmin' => round(((int)$Fobmin - (int)$fiftyKGbagPMTPrice) + (int)$v->PMT_USD),
                'fobmax' => round(((int)$Fobmax - (int)$fiftyKGbagPMTPrice) + (int)$v->PMT_USD),
                'status' => 1,
                'usd_defaultMaster_id' => $v->id,
                'color_status' => $request->color_status,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::transaction(function () use ($rows) {
                USD_prices::insert($rows);
            });
        }

        return back();
	}
	public function updateCalculator(Request $request)
	{
		$defaultData = USD_prices::where(['id' => $request->usdPriceId])->first();
		$riceName 		= $request->riceName;
		$ricemin 		= $request->ricemin;
		$ricemax 		= $request->ricemax;
		$transportmin 	= $request->portmin;
		$transportmax 	= $request->portmax;
		$category 		= $request->bag;
		$charges 		= $request->charges;
		$dollarrate 	= $request->dollar;
		$percentageValue= $request->percentage;
		$colorStatus= $request->color_status;

		if($ricemin === '' || $ricemin === null){
            $ricemin = 0;
        }
        if($ricemax === '' || $ricemax === null){
            $ricemax = 0;
        }
        if($transportmin === '' || $transportmin === null){
            $transportmin = 0;
        }
        if($transportmax === '' || $transportmax === null){
            $transportmax = 0;
        }
        $ricemin = (float) $ricemin;
        $ricemax = (float) $ricemax;
        $transportmin = (float) $transportmin;
        $transportmax = (float) $transportmax;
        if( $ricemax < $ricemin ){
            // alert('Rice max price should be greater than Rice min price.');
            return false;
        }
        if( $transportmax < $transportmin ){
            // alert('Transport max price should be greater than Transport min price.');
            return false;
        }

		$totalMin = '';
		$totalMax = '';
		$exchangeRatemin = '';
		$exchangeRatemax = '';
		$Fobmin = '';
		$Fobmax = '';
		$total = '';
		$exchangeRate = '';
		$fob = '';

        if( $ricemin != 0 && $ricemax != 0 && $transportmin != '' && $transportmax != '' && $category != '' && $transportmin != ''&& $transportmax != '' && $dollarrate != '' && $percentageValue != '' && $charges != ''){
           
            $totalMin = (float)((float)($ricemin)+(float)($category)+(float)($transportmin)+(float)($charges));
            $totalMax = (float)((float)($ricemax)+(float)($category)+(float)($transportmax)+(float)($charges));
            $exchangeRatemin = (float)(((float)($totalMin) / $dollarrate));
            $exchangeRatemax = (float)(((float)($totalMax)/ $dollarrate));
            $Fobmin = (((float)((($exchangeRatemin*$percentageValue)/100 )) + (float)((float)($exchangeRatemin))));
            $Fobmax = (((float)((($exchangeRatemax*$percentageValue)/100 )) + (float)((float)($exchangeRatemax))));

            $total = (($totalMin).' - '.($totalMax));
            $exchangeRate = (($exchangeRatemin).' - '.($exchangeRatemax));
            $fob = (($Fobmin).' - '.($Fobmax));
        }

        if( $ricemin != 0 && $ricemax == 0 && $transportmin != '' && $transportmax != '' && $category != '' && $transportmin != ''&& $transportmax != '' && $dollarrate != '' && $percentageValue != ''){
           
            $totalMin = (float)((float)($ricemin)+(float)($category)+(float)($transportmin)+(float)($charges));
            $totalMax = 0;
            $exchangeRatemin = (float)(((float)($ricemin)+(float)($category)+(float)($transportmin) ) / $dollarrate);
            $exchangeRatemax = 0;
            $Fobmin = (((float)((($exchangeRatemin*$percentageValue)/100 )) + (float)((float)($exchangeRatemin))));
            $Fobmax = (((float)((($exchangeRatemax*$percentageValue)/100 )) + (float)((float)($exchangeRatemax))));

            $total = (($totalMin).' - '.($totalMax));
			$exchangeRate = (($exchangeRatemin).' - '.($exchangeRatemax));
			$fob = (($Fobmin).' - '.($Fobmax));
        }

        if( $ricemin == 0 && $ricemax != 0 && $transportmin != '' && $transportmax != '' && $category != '' && $transportmin != ''&& $transportmax != '' && $dollarrate != '' && $percentageValue != ''){
           
            $totalMin = 0;
            $totalMax = (float)((float)($ricemax)+(float)($category)+(float)($transportmax)+(float)($charges));
            $exchangeRatemin = 0;
            $exchangeRatemax = (float)(((float)($ricemax)+(float)($category)+(float)($transportmax) ) / $dollarrate);
            $Fobmin = (((float)((($exchangeRatemin*$percentageValue)/100 )) + (float)((float)($exchangeRatemin))));
            $Fobmax = (((float)((($exchangeRatemax*$percentageValue)/100 )) + (float)((float)($exchangeRatemax))));

            $total = (($totalMin).' - '.($totalMax));
            $exchangeRate = (($exchangeRatemin).' - '.($exchangeRatemax));
            $fob = (($Fobmin).' - '.($Fobmax));
        }
        

        $totalMin 			= ( round($totalMin , 2) );
        $totalMax 			= ( round($totalMax , 2) );
        $exchangeRatemin 	= ( round($exchangeRatemin , 2) );
        $exchangeRatemax 	= ( round($exchangeRatemax , 2) );
        $Fobmin 			= ( round($Fobmin) );
        $Fobmax 			= ( round($Fobmax) );
        
        $qualityMaster = QualityMaster::where('id' , $riceName)->first();        
        if( $qualityMaster->quality_type_status == 1 ){
	        $applied_for = 0;
        }else{
	        $applied_for = 1;
        }

		$fiftyKGbagPMT = USD_defaultmaster::where([ 'applied_for' => $applied_for , 'bag_size' => '50kg' ])->first();

		$fiftyKGbagPMTPrice = $fiftyKGbagPMT->PMT_USD;

        $selectedAppliedFor = USD_defaultmaster::where('id' , $defaultData->usd_defaultMaster_id)->first();
        // dd($selectedAppliedFor);
        USD_prices::where(['id' => $request->usdPriceId])->update([
        	'rice' => $riceName,
        	'ricemin' => $ricemin,
        	'ricemax' => $ricemax,
        	'transportmin' => $transportmin,
        	'transportmax' => $transportmax,
        	'category' => $category,
        	'charges' => $charges,
        	'dollarrate' => $dollarrate,
        	'percentageValue' => $percentageValue,
        	'totalMin' => $totalMin,
        	'totalMax' => $totalMax,
        	'exchangeRatemin' => $exchangeRatemin,
        	'exchangeRatemax' => $exchangeRatemax,
        	'fobmin' => round(((int)$Fobmin - (int)$fiftyKGbagPMTPrice) + (int)$selectedAppliedFor->PMT_USD),
        	'fobmax' => round(((int)$Fobmax - (int)$fiftyKGbagPMTPrice) + (int)$selectedAppliedFor->PMT_USD),
        	'status' => 1,
        	'usd_defaultMaster_id' => $defaultData->usd_defaultMaster_id,
        	'color_status' => $colorStatus
        ]);
        // if($selectedAppliedFor->count() > 0){
        // 	foreach($selectedAppliedFor as $k => $v){
        // 		$bag_size = $v->bag_size;
        // 		$bag_id = $v->id;
        // 		$bag_pmt = $v->PMT_USD;
        		
        // 		USD_prices::where(['id' => $request->usdPriceId])->update([
		//         	'rice' => $riceName,
		//         	'ricemin' => $ricemin,
		//         	'ricemax' => $ricemax,
		//         	'transportmin' => $transportmin,
		//         	'transportmax' => $transportmax,
		//         	'category' => $category,
		//         	'charges' => $charges,
		//         	'dollarrate' => $dollarrate,
		//         	'percentageValue' => $percentageValue,
		//         	'totalMin' => $totalMin,
		//         	'totalMax' => $totalMax,
		//         	'exchangeRatemin' => $exchangeRatemin,
		//         	'exchangeRatemax' => $exchangeRatemax,
		//         	'fobmin' => round(((int)$Fobmin - (int)$fiftyKGbagPMTPrice) + (int)$bag_pmt),
		//         	'fobmax' => round(((int)$Fobmax - (int)$fiftyKGbagPMTPrice) + (int)$bag_pmt),
		//         	'status' => 1,
		//         	'usd_defaultMaster_id' => $bag_id,
		//         	'color_status' => $colorStatus
		//         ]);
        // 	}
        // }



        return back();
	}
	public function deleteRiceQualityUSD($id)
	{
		$usdPrideChangeStatus = USD_prices::where(['id' => $id])->update(['status' => 0]);
		return back();

	}
	public function updateToTodaysCalculation($id)
	{
		$usdprice = USD_prices::where('id' , $id)->first();
		if($usdprice){
			$usdpriceRice = $usdprice->rice;
			$formatedCreatedAt = Carbon::parse($usdprice->created_at)->format('Y-m-d');
			$dayStart = $formatedCreatedAt.' 00:00:00';
			$nextDayStart = Carbon::createFromFormat('Y-m-d', $formatedCreatedAt)->addDay()->format('Y-m-d').' 00:00:00';

			$insertedData = USD_prices::select('rice','ricemin','ricemax','transportmin','transportmax','category','charges','dollarrate','percentageValue','totalMin','totalMax','exchangeRatemin','exchangeRatemax','fobmin','fobmax','usd_defaultMaster_id','status','user_id','color_status')
				->where('rice' , $usdpriceRice)
				->where('created_at', '>=', $dayStart)
				->where('created_at', '<', $nextDayStart)
				->get()
				->toArray();

			$now = Carbon::now();
			$rows = [];
			foreach ($insertedData as $v) {
				$v['created_at'] = $now;
				$v['updated_at'] = $now;
				$rows[] = $v;
			}

			if ($rows !== []) {
				DB::transaction(function () use ($rows) {
					USD_prices::insert($rows);
				});
			}

			return back();
		}else{
			dd('Something went wrong');
		}

	}
	
	public function listSellQueries()
	{
		$sellerQueries = SellQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();		

		return View('sellINR.index' , compact('sellerQueries'));
	}

	public function viewSellQuery($sellQueryId)
	{
		$query = SellQueriesINR::with([
			'RiceFormMilestone3',
			'RiceQualityRiceNames',
			'UserDetail',
			'RicePacking',
			'riceGrade.getWandType',
		])->findOrFail($sellQueryId);

		$mediaFiles = $this->sellQueryMediaFiles($query);

		return View('sellINR.view', compact('query', 'mediaFiles'));
	}

	/**
	 * Download a single sell-query media file (packing / cooked / uncooked / extra / report).
	 */
	public function downloadSellQueryFile($sellQueryId, $field)
	{
		$query = SellQueriesINR::findOrFail($sellQueryId);
		$allowed = array_keys($this->sellQueryMediaFieldLabels());
		if (! in_array($field, $allowed, true)) {
			Session::flash('error', 'Error|Invalid file type.');
			return back();
		}

		$value = $query->{$field} ?? null;
		$path = $this->resolveUploadPath($value);
		if (! $path) {
			Session::flash('error', 'Error|File not found on server.');
			return back();
		}

		$downloadName = $this->safeDownloadName($field, basename($path), (int) $query->id);

		return response()->download($path, $downloadName);
	}

	/**
	 * Download all available sell-query media files as a ZIP archive.
	 */
	public function downloadSellQueryAllFiles($sellQueryId)
	{
		$query = SellQueriesINR::findOrFail($sellQueryId);
		$files = $this->sellQueryMediaFiles($query);
		$existing = array_filter($files, fn ($f) => ! empty($f['path']));

		if ($existing === []) {
			Session::flash('error', 'Error|No downloadable images found for this sell query.');
			return back();
		}

		if (! class_exists(\ZipArchive::class)) {
			Session::flash('error', 'Error|ZIP support is not available on this server.');
			return back();
		}

		$zipName = 'sell_query_' . $query->id . '_images_' . date('Ymd_His') . '.zip';
		$zipPath = storage_path('app/' . $zipName);

		$zip = new \ZipArchive();
		if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
			Session::flash('error', 'Error|Could not create ZIP archive.');
			return back();
		}

		foreach ($existing as $item) {
			$zip->addFile($item['path'], $item['download_name']);
		}
		$zip->close();

		return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
	}

	/**
	 * @return array<string, string>
	 */
	protected function sellQueryMediaFieldLabels(): array
	{
		return [
			'packing_file' => 'Packing Image',
			'uncooked_file' => 'Uncooked Image',
			'cooked_file' => 'Cooked Image',
			'extra_file' => 'Extra File',
			'report_file' => 'Report File',
		];
	}

	/**
	 * @return array<int, array{field:string,label:string,filename:?string,url:?string,path:?string,download_name:string,exists:bool}>
	 */
	protected function sellQueryMediaFiles(SellQueriesINR $query): array
	{
		$out = [];
		foreach ($this->sellQueryMediaFieldLabels() as $field => $label) {
			$filename = $query->{$field} ?? null;
			$filename = is_string($filename) ? trim($filename) : null;
			if ($filename === '') {
				$filename = null;
			}
			$path = $this->resolveUploadPath($filename);
			$downloadName = $this->safeDownloadName($field, $filename ? basename((string) $filename) : $field, (int) $query->id);

			$out[] = [
				'field' => $field,
				'label' => $label,
				'filename' => $filename,
				'url' => $filename ? asset('uploads/' . ltrim(str_replace('\\', '/', $filename), '/')) : null,
				'path' => $path,
				'download_name' => $downloadName,
				'exists' => $path !== null,
			];
		}

		return $out;
	}

	protected function resolveUploadPath(?string $filename): ?string
	{
		if ($filename === null || trim($filename) === '') {
			return null;
		}

		$filename = str_replace(['\\', "\0"], ['/', ''], trim($filename));
		// Reject path traversal
		if (str_contains($filename, '..')) {
			return null;
		}

		$candidates = [
			public_path('uploads/' . ltrim($filename, '/')),
			base_path('uploads/' . ltrim($filename, '/')),
			public_path(ltrim($filename, '/')),
			base_path(ltrim($filename, '/')),
		];

		foreach ($candidates as $path) {
			if (is_string($path) && is_file($path) && is_readable($path)) {
				return $path;
			}
		}

		return null;
	}

	protected function safeDownloadName(string $field, string $original, int $queryId): string
	{
		$original = $original !== '' ? $original : $field;
		$original = preg_replace('/[^A-Za-z0-9._-]+/', '_', $original) ?: $field;

		return 'sell_query_' . $queryId . '_' . $field . '_' . $original;
	}

	public function listFutureSellQueries()
	{
		$sellerQueries = FutureSellQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();		

		return View('futuresellINR.index' , compact('sellerQueries'));
	}

	public function updateRemarksSaleQuery(Request $request)
	{
		SellQueriesINR::where('id' , $request->saleId)->update(['remarks' => $request->remarks]);
		Session::flash('message' , 'Remarks updated successfully.');
		return back();
	}
	
	public function updateRemarksBuyQuery(Request $request)
	{
		BuyQueriesINR::where('id' , $request->buyId)->update(['remarks' => $request->remarks]);
		Session::flash('message' , 'Remarks updated successfully.');
		return back();
	}
	
	public function closeSellQueries($sellQueryId)
	{
		SellQueriesINR::where('id' , $sellQueryId)->update(['status' => 0]);
		Session::flash('message' , 'Sell query closed successfully.');

		return back();
	}

	public function moveToTradeSellQueries($sellQueryId)
	{
		SellQueriesINR::where('id' , $sellQueryId)->update(['status' => 2]);

		$userBuyer = SellQueriesINR::where('id' , $sellQueryId)->first();
		$userId = $userBuyer->created_by;
		$userDetail = User::where('id' , $userId)->first();

		$data = [];
		$mailTo = $userDetail->email;
        $mailMessage = '';
        $subject = 'Trade with SNTC';
        $mailFrom = 'info@sntcgroup.com';
        $mailFromName = 'SNTC Team - India';

		QueuedMail::send('mail.TradeSellQueryToUser', $data, $mailTo, $subject, $mailFrom, $mailFromName, $mailMessage);

		Session::flash('message' , 'Sell query moved to trade successfully.');
		return back();
	}

	public function convertToTradeQueries($type  , $id)
	{
		if( $type == 'buy' ){
			$query = BuyQueriesINR::where('id' , $id)->first();
		}elseif($type == 'sell'){
			$query = SellQueriesINR::where('id' , $id)->first();
		}elseif($type == 'futurebuying'){
			$query = FutureBuyQueriesINR::where('id' , $id)->first();
		}elseif($type == 'futureselling'){
			$query = FutureSellQueriesINR::where('id' , $id)->first();
		}else{
			dd("here");
		}

		$defaultTradeType = $this->resolveConvertTradeType($type);
		$convertPrefill = $this->buildConvertTradePrefill($query, $defaultTradeType);
		$qualityMaster = RiceName::pluck('type_status' , 'type');
        $packingLists = TradeQueriesINR::packingListsForJs();
        $packing = TradeQueriesINR::packingOptionsForTradeType($defaultTradeType ?: 1);
        $livePricesStates = \App\LivePrice::select('state', 'state_order')->distinct()->orderBy('state_order')->get();
        $categoryList = \App\Category::where('status', 1)->orderByRaw('COALESCE(`order`, 999999)')->orderBy('category')->get();
        $selectedTradeCategoryIds = [];

		return View('convertTrade.create' , compact('type' , 'id', 'qualityMaster' , 'packing' , 'packingLists' , 'query', 'livePricesStates', 'categoryList', 'selectedTradeCategoryIds', 'convertPrefill', 'defaultTradeType'));
	}

	/**
	 * Opposite trade type when converting a user query into an admin trade listing.
	 * Buy query → Sell trade, Sell query → Buy trade, etc.
	 */
	private function resolveConvertTradeType(string $queryType): ?int
	{
		$map = [
			'buy' => 2,
			'sell' => 1,
			'futurebuying' => 4,
			'futureselling' => 3,
		];

		return $map[$queryType] ?? null;
	}

	/**
	 * Normalized prefill values for convert-to-trade form (buy/sell/future query → trade).
	 *
	 * @param  \Illuminate\Database\Eloquent\Model|null  $query
	 * @return array<string, mixed>|null
	 */
	private function buildConvertTradePrefill($query, $tradeType = null): ?array
	{
		if ($query === null) {
			return null;
		}

		$ricePackingId = $this->resolveConvertTradeRicePackingId($query, $tradeType);

		return [
			'quality_type' => $query->quality_type ?? null,
			'quality' => $query->quality ?? null,
			'quality_form' => $query->quality_form ?? $query->qualityForm ?? null,
			'grade' => $query->grade ?? null,
			'packing_type' => $query->packing_type ?? null,
			'packing' => $query->packing ?? null,
			'ricepacking' => $ricePackingId,
			'packing_stream_type' => $this->resolveConvertTradePackingStreamType($query, $ricePackingId),
		];
	}

	/**
	 * Map query packing fields to trade form ricepacking option id.
	 *
	 * The packing master id spaces of buyer_packing_INR / sellerPackingINR /
	 * public_packing_milestone3 are DIFFERENT (e.g. "50Kg PP" is buyer id 1 but
	 * seller id 2), so a raw id passthrough is only trusted when the id exists
	 * in the packing list of the trade type being created. Miller-style queries
	 * (packing_type 0) and future-sell / duplicate-less records store enum
	 * values (0 = "50 kg PP", 1 = "55 kg PP") instead of master ids — those
	 * resolve by matching the packing label in the target list. Anything that
	 * cannot be matched returns null so the admin picks concously instead of a
	 * wrong packing being saved silently.
	 */
	private function resolveConvertTradeRicePackingId($query, $tradeType = null): ?int
	{
		if ($query === null || $tradeType === null) {
			return null;
		}

		$packing = $query->packing ?? null;
		if ($packing === null || $packing === '') {
			return null;
		}

		$normalize = function ($value) {
			return strtolower(preg_replace('/[^a-z0-9]+/i', '', trim((string) $value)));
		};
		$matchLabel = function (string $wanted) use ($tradeType, $normalize): ?int {
			return $this->findRicePackingByLabel(
				TradeQueriesINR::packingOptionsForTradeType($tradeType),
				[$wanted],
				$normalize
			);
		};

		$packingId = is_numeric($packing) ? (int) $packing : null;

		// Miller-style enum (0 = "50 kg PP", 1 = "55 kg PP") — never an id even
		// if the value collides with an id in the target list.
		if ($this->queryUsesMillerPackingEnum($query)) {
			$label = $packingId === 0 ? '50 kg PP' : ($packingId === 1 ? '55 kg PP' : null);
			return $label !== null ? $matchLabel($label) : null;
		}

		if ($packingId !== null) {
			if (TradeQueriesINR::packingOptionsForTradeType($tradeType)->firstWhere('id', $packingId)) {
				return $packingId;
			}

			// Id exists only in another packing table — carrying it over would
			// point at a different packing; resolve through the source label.
			$sourceRow = Buyerpackinginr::find($packingId)
				?: SellerPackingINR::find($packingId)
				?: PublicPacking::find($packingId);
			if ($sourceRow !== null) {
				return $this->findRicePackingByLabel(
					TradeQueriesINR::packingOptionsForTradeType($tradeType),
					[$sourceRow->label ?? TradeQueriesINR::packingLabel($sourceRow)],
					$normalize
				);
			}

			// Not a known master id → historical enum (e.g. future-sell 0/1).
			$label = $packingId === 0 ? '50 kg PP' : ($packingId === 1 ? '55 kg PP' : null);
			return $label !== null ? $matchLabel($label) : null;
		}

		return $matchLabel((string) $packing);
	}

	private function queryUsesMillerPackingEnum($query): bool
	{
		$attributes = $query->getAttributes();

		return array_key_exists('packing_type', $attributes)
			&& is_numeric($attributes['packing_type'])
			&& (int) $attributes['packing_type'] === 0;
	}

	private function findRicePackingByLabel($rows, array $candidates, callable $normalize): ?int
	{
		$wanted = [];
		foreach ($candidates as $candidate) {
			$normalized = $normalize($candidate);
			if ($normalized !== '' && ! in_array($normalized, $wanted, true)) {
				$wanted[] = $normalized;
			}
		}
		if ($wanted === []) {
			return null;
		}

		foreach ($rows as $row) {
			$parts = [
				TradeQueriesINR::packingLabel($row),
				trim(($row->packing ?? '') . ' ' . ($row->description ?? '')),
			];
			foreach ($parts as $part) {
				$normalized = $normalize($part);
				if ($normalized !== '' && in_array($normalized, $wanted, true)) {
					return (int) $row->id;
				}
			}
		}

		return null;
	}

	/**
	 * Pick the packingStreamType select value for the trade being created from
	 * the resolved ricepacking id. Values present in both bulk lists (ids 1-7)
	 * are treated as bulk.
	 */
	private function resolveConvertTradePackingStreamType($query, ?int $resolvedRicePackingId): ?int
	{
		if ($resolvedRicePackingId === null) {
			return null;
		}

		if (TradeQueriesINR::packingOptionsForTradeType(1)->firstWhere('id', $resolvedRicePackingId)
			|| TradeQueriesINR::packingOptionsForTradeType(2)->firstWhere('id', $resolvedRicePackingId)) {
			return 1;
		}

		if (TradeQueriesINR::publicPackingOptions()->firstWhere('id', $resolvedRicePackingId)) {
			return 2;
		}

		return null;
	}

	public function listBuyQueries()
	{
		$buyQueries = BuyQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();

		return View('buyINR.index' , compact('buyQueries'));

	}

	public function exportBuyQueriesINR()
	{
		$buyQueries = BuyQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();

		$headers = ['ID', 'Quality Type', 'Quality', 'Grade', 'Packing Type', 'Packing', 'Quantity',
			'Additional Info', 'Created By', 'Contact Person', 'Contact Number', 'Created At', 'Remarks', 'Status'];

		return response()->streamDownload($this->queriesCsvWriter($buyQueries, $headers, function ($q) {
			return [
				(string) ($q->id ?? ''),
				(int) ($q->quality_type ?? 0) == 1 ? 'Basmati' : 'Non-Basmati',
				$this->queriesQualityLabel($q),
				$this->queriesGradeLabel($q),
				BuyQueriesINR::$packingTypeStaus[$q->packing_type] ?? '',
				$this->queriesPackingLabel($q),
				(string) ($q->quantity ?? ''),
				(string) ($q->additional_info ?? ''),
				trim((string) optional($q->UserDetail)->name).' - '.(string) optional($q->UserDetail)->mobile,
				(string) ($q->contactPerson ?? ''),
				(string) ($q->contactMobile ?? ''),
				$q->created_at ? Carbon::parse($q->created_at)->format('d-m-Y') : '',
				(string) ($q->remarks ?? ''),
				BuyQueriesINR::$status[$q->status] ?? '',
			];
		}), 'buy_queries_inr.csv');
	}

	public function exportFutureBuyQueriesINR()
	{
		$buyQueries = FutureBuyQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();

		$headers = ['ID', 'Quality Type', 'Quality', 'Grade', 'Packing Type', 'Packing', 'Quantity',
			'Additional Info', 'Created By', 'Contact Person', 'Contact Number', 'Created At', 'Remarks', 'Status'];

		return response()->streamDownload($this->queriesCsvWriter($buyQueries, $headers, function ($q) {
			return [
				(string) ($q->id ?? ''),
				(int) ($q->quality_type ?? 0) == 1 ? 'Basmati' : 'Non-Basmati',
				$this->queriesQualityLabel($q),
				$this->queriesGradeLabel($q),
				FutureBuyQueriesINR::$packingTypeStaus[$q->packing_type] ?? '',
				$this->queriesPackingLabel($q),
				(string) ($q->quantity ?? ''),
				(string) ($q->additional_info ?? ''),
				trim((string) optional($q->UserDetail)->name).' - '.(string) optional($q->UserDetail)->mobile,
				(string) ($q->contactPerson ?? ''),
				(string) ($q->contactMobile ?? ''),
				$q->created_at ? Carbon::parse($q->created_at)->format('d-m-Y') : '',
				(string) ($q->remarks ?? ''),
				FutureBuyQueriesINR::$status[$q->status] ?? '',
			];
		}), 'future_buy_queries_inr.csv');
	}

	public function exportSellQueriesINR()
	{
		$sellerQueries = SellQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();

		$headers = ['ID', 'Quality Type', 'Quality', 'Quality Form', 'Grade', 'Packing', 'Quantity',
			'Ex-factory Price', 'Valid Days', 'Warehouse Location', 'Contact Person', 'Contact Phone',
			'Created By', 'Remarks', 'Status', 'Created At'];

		return response()->streamDownload($this->queriesCsvWriter($sellerQueries, $headers, function ($q) {
			return [
				(string) ($q->id ?? ''),
				(string) ($q->RiceQualityRiceNames->type ?? ''),
				(string) ($q->RiceQualityRiceNames->name ?? ''),
				(string) ($q->RiceFormMilestone3->name ?? ''),
				$this->queriesGradeLabel($q),
				(string) optional($q->RicePacking)->packing,
				(string) ($q->quantity ?? ''),
				(string) ($q->offerPrice ?? ''),
				(string) ($q->validDays ?? ''),
				(string) ($q->warehouselocation ?? ''),
				(string) ($q->contactperson ?? ''),
				(string) ($q->contactMobile ?? ''),
				(string) (optional($q->UserDetail)->name ?? '--'),
				(string) ($q->remarks ?? ''),
				SellQueriesINR::$status[$q->status] ?? '',
				$q->created_at ? Carbon::parse($q->created_at)->format('d-m-Y') : '',
			];
		}), 'sell_queries_inr.csv');
	}

	public function exportFutureSellQueriesINR()
	{
		$sellerQueries = FutureSellQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();

		$headers = ['ID', 'Quality Type', 'Quality', 'Quality Form', 'Grade', 'Packing', 'Quantity',
			'Ex-factory Price', 'Valid Days', 'Warehouse Location', 'Contact Person', 'Contact Phone',
			'Created By', 'Remarks', 'Status', 'Created At'];

		return response()->streamDownload($this->queriesCsvWriter($sellerQueries, $headers, function ($q) {
			return [
				(string) ($q->id ?? ''),
				(string) ($q->RiceQualityRiceNames->type ?? ''),
				(string) ($q->RiceQualityRiceNames->name ?? ''),
				(string) ($q->RiceFormMilestone3->name ?? ''),
				$this->queriesGradeLabel($q),
				(string) optional($q->RicePacking)->packing,
				(string) ($q->quantity ?? ''),
				(string) ($q->offerPrice ?? ''),
				(string) ($q->validDays ?? ''),
				(string) ($q->warehouselocation ?? ''),
				(string) ($q->contactperson ?? ''),
				(string) ($q->contactMobile ?? ''),
				(string) (optional($q->UserDetail)->name ?? '--'),
				(string) ($q->remarks ?? ''),
				FutureSellQueriesINR::$status[$q->status] ?? '',
				$q->created_at ? Carbon::parse($q->created_at)->format('d-m-Y') : '',
			];
		}), 'future_sell_queries_inr.csv');
	}

	private function queriesGradeLabel($q): string
	{
		$grade = $q->riceGrade;

		return trim((string) ($grade?->getWandType?->type ?? '--').' '.(string) ($grade?->value ?? '--'));
	}

	private function queriesQualityLabel($q): string
	{
		return trim((string) ($q->RiceQualityRiceNames->name ?? '')
			.(($q->RiceFormMilestone3->name ?? '') !== '' ? ' '.($q->RiceFormMilestone3->name ?? '') : ''));
	}

	private function queriesPackingLabel($q): string
	{
		if ((int) ($q->packing_type ?? 0) === 1 && $q->RicePacking) {
			return trim(($q->RicePacking->packing ?? '').' '.($q->RicePacking->description ?? ''));
		}

		return Packing::$millerPacking[$q->packing] ?? '';
	}

	private function queriesCsvWriter($rows, array $headers, \Closure $rowMapper): \Closure
	{
		return function () use ($rows, $headers, $rowMapper) {
			$out = fopen('php://output', 'w');
			fputcsv($out, $headers, ',', '"', '\\');

			foreach ($rows as $row) {
				fputcsv($out, $rowMapper($row), ',', '"', '\\');
			}

			fclose($out);
		};
	}

	public function listFutureBuyQueries()
	{
		$buyQueries = FutureBuyQueriesINR::with(['RiceFormMilestone3','RiceQualityRiceNames','UserDetail','RicePacking','riceGrade.getWandType'])->orderBy('id', 'DESC')->get();
		return View('futurebuyINR.index' , compact('buyQueries'));

	}
	public function closeBuyQueries($buyQueryId)
	{
		BuyQueriesINR::where('id' , $buyQueryId)->update(['status' => 0]);
		Session::flash('message' , 'Buy query closed successfully.');

		return back();
	}
	public function moveToTradeBuyQueries($buyQueryId)
	{

		$userBuyer = BuyQueriesINR::where('id' , $buyQueryId)->first();
		$userId = $userBuyer->created_by;
		$userDetail = User::where('id' , $userId)->first();
		BuyQueriesINR::where('id' , $buyQueryId)->update(['status' => 2]);

		$data = [];
		$mailTo = $userDetail->email;
        $mailMessage = '';
        $subject = 'Trade with SNTC';
        $mailFrom = 'info@sntcgroup.com';
        $mailFromName = 'SNTC Team - India';

		QueuedMail::send('mail.TradeQueryToUser', $data, $mailTo, $subject, $mailFrom, $mailFromName, $mailMessage);
		Session::flash('message' , 'Buy query moved to trade successfully.');

		return back();
	}
	public function changeCityOrder(Request $request)
	{
		$newArray = array_combine( $request['state'] , $request['order'] );
		foreach( $newArray as $k => $v ){
			LivePrice::where([ 'state' => $k ])->update(['state_order' => $v]);	
		}
		Session::flash('message' , 'Order updated successfully.');
		
		return back();
	}
	public function riceFormMilestone()
	{
		$forms = RiceFormMilestone3::orderBy('order', 'ASC')->get();
		return view('riceFormMilestone3.listRiceForm' , compact('forms') );
	}
	public function createRiceFormMilestone()
	{
		return view('riceFormMilestone3.create');
	}
	public function SaveRiceFormMilestone(Request $request)
	{
		$request->validate([
			'name' => 'required|string|max:255',
		]);
		$lastOrder = RiceFormMilestone3::orderBy('order','desc')->first();
		RiceFormMilestone3::create([
			'name' => $request->name,
			'order' => $lastOrder ? ($lastOrder->order + 1) : 1,
			'status' => 1,
		]);
		Session::flash('success', 'Success|Rice Form 3 created successfully!');
		return redirect()->route('master.rice.form.milestone3');
	}
	public function editRiceFormMilestone($id)
	{
		$form = RiceFormMilestone3::find($id);
		if (!$form) {
			Session::flash('error', 'Error|No record found!');
			return back();
		}
		return view('riceFormMilestone3.editRiceForm', compact('form'));
	}
	public function updateRiceFormMilestone(Request $request, $id)
	{
		$request->validate([
			'name' => 'required|string|max:255',
			'order' => 'required|integer',
			'status' => 'required|in:0,1',
		]);
		$form = RiceFormMilestone3::find($id);
		if (!$form) {
			Session::flash('error', 'Error|No record found!');
			return back();
		}
		$form->update([
			'name' => $request->name,
			'order' => $request->order,
			'status' => $request->status,
		]);
		Session::flash('success', 'Success|Rice Form 3 updated successfully!');
		return redirect()->route('master.rice.form.milestone3');
	}
	public function deleteRiceFormMilestone($id)
	{
		$form = RiceFormMilestone3::find($id);
		if (!$form) {
			Session::flash('error', 'Error|No record found!');
		} else {
			$form->delete();
			Session::flash('success', 'Success|Rice Form 3 deleted successfully!');
		}
		return back();
	}

	public function changeRiceFormMilestone3Status($id, $status)
	{
		if (! in_array((int) $status, [0, 1], true)) {
			Session::flash('error', 'Error|Invalid status selected.');
			return back();
		}

		$form = RiceFormMilestone3::find($id);
		if (! $form) {
			Session::flash('error', 'Error|No record found!');
			return back();
		}

		$form->update(['status' => (int) $status]);
		Session::flash('success', 'Success|Rice Form 3 ' . ((int) $status === 1 ? 'activated' : 'deactivated') . ' successfully!');

		return back();
	}
	public function exportRiceFormMilestone()
	{
		return Excel::download(new MasterRiceFormMilestone3Export(), 'rice-forms-milestone3-' . date('Y-m-d') . '.xlsx');
	}

	public function exportRiceForm()
	{
		return Excel::download(new MasterRiceFormExport(), 'rice-forms-' . date('Y-m-d') . '.xlsx');
	}

	public function exportRiceQuality()
	{
		return Excel::download(new MasterRiceNameExport(), 'rice-quality-' . date('Y-m-d') . '.xlsx');
	}

	public function exportCity()
	{
		return Excel::download(new MasterCityExport(), 'cities-' . date('Y-m-d') . '.xlsx');
	}

	public function exportState()
	{
		return Excel::download(new MasterStateExport(), 'states-' . date('Y-m-d') . '.xlsx');
	}

	public function exportRiceBrandForm()
	{
		return Excel::download(new MasterRiceBrandFormExport(), 'rice-brand-forms-' . date('Y-m-d') . '.xlsx');
	}
}
