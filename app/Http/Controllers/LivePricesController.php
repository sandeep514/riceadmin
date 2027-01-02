<?php

namespace App\Http\Controllers;

use App\LivePrice;
use App\LivePriceQualityStatus;
use App\RiceForm;
use App\RiceName;
use App\LivePriceStatusMessage;
use App\LivePricesOpeningClosing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Session;

class LivePricesController extends Controller
{
    // public function index(Request $request, $riceName = null){
    //     $RiceForm= RiceForm::where('status' , 1)->get();
    //     $RiceName= RiceName::get();

    //     $livePrice = LivePrice::get()->groupBy('state');

    //     $riceModel = null;
    //     $riceForms = null;
    //     $todaysPrices = null;
    //     $lastPrices = null;
    //     $todayYear = Carbon::now()->format('Y');
    //     $lastFiveYear = Carbon::now()->subYear(5)->format('Y');

    //     $lastYears = [];

    //     for($i = $todayYear; $i >= $lastFiveYear; $i--){
    //         $lastYears[] = (int)$i;
    //     }

    //     if($riceName != null){
    //         $riceModel = RiceName::find($riceName);
    //         $riceForms = RiceForm::where('status' , 1)->where(['type'=>$riceModel->type])->get();
    //         if( LivePrice::get()->count() == 0 ){
    //             return view('live_prices.create',['prices'=>[],'riceModel'=>$riceModel,'riceForm'=>$riceForms,'today_price'=>$todaysPrices,'lastPrices' => $lastPrices]);
    //         }
    //         $todaysPrices = LivePrice::where(['name'=>$riceName])->where(DB::raw('date(created_at)'),Carbon::now()->format('Y-m-d'))->get();
    //         $lastAvaibleRecord = LivePrice::orderBy('created_at' , "DESC")->first();
            
    //         $lastAvailableDate = date_format(date_create($lastAvaibleRecord->created_at) , 'Y-m-d');
    //         $lastPrices = LivePrice::where(['name'=>$riceName])->with(['form_rel','name_rel'])->whereDate('created_at' , $lastAvailableDate)->get();
    //     }

    //     if($request->has('from')){
    //         $prices = LivePrice::with(['name_rel','form_rel'])->where('min_price' ,'!=', 0)->where('max_price' ,'!=', 0)->whereBetween(DB::raw('date(created_at)'),[Carbon::parse($request->from)->format('Y-m-d'), Carbon::parse($request->to)->format('Y-m-d')])->get();
    //     }else{
    //         $prices = LivePrice::with(['name_rel','form_rel'])->where('min_price' ,'!=', 0)->where('max_price' ,'!=', 0)->where(DB::raw('date(created_at)'),Carbon::now()->format('Y-m-d'))->get();
    //     }
    //     return view('live_prices.create',['lastYears' => $lastYears,'livePrice'=>$livePrice,'prices'=>$prices,'riceModel'=>$riceModel,'riceForm'=>$riceForms,'today_price'=>$todaysPrices,'lastPrices' => $lastPrices]);
    // }

    // 11 nov 2025

    public function index(Request $request, $riceName = null)
    {
        $RiceForm = RiceForm::where('status', 1)->get();       // all active forms
        $RiceName = RiceName::orderedForSelect(true)->get();

        // State min/max summary — cached; full-table GROUP BY is expensive on large live_prices.
        $pricesVersion = (int) Cache::get('web:prices:version', 1);
        $livePrice = Cache::remember(
            'admin:livePrices:stateMinMax:v'.$pricesVersion,
            120,
            function () {
                return LivePrice::selectRaw('state_order,state, MIN(min_price) as min_price, MAX(max_price) as max_price')
                    ->where('min_price', '>', 0)
                    ->where('max_price', '>', 0)
                    ->orderBy('state_order')
                    ->groupBy('state')
                    ->get()
                    ->keyBy('state');
            }
        );

            // init variables
        $riceModel = null;
        $riceForm  = null;        // note: singular key expected by your view
        $today_price = null;
        $lastPrices  = null;
        $priceDate = $this->resolvedAdminPriceDate($request->query('price_date'));
        $maxPriceDate = Carbon::now(LivePrice::TIMEZONE)->format('Y-m-d');


         // today's prices for this rice
        $today_price = LivePrice::query()
            ->onCreatedDay(Carbon::now())
            ->first();


        // years list (current -> current-5)
        $lastYears = range(Carbon::now()->year, Carbon::now()->subYears(5)->year);

        // If riceName provided
        if ($riceName !== null) {
            $riceModel = RiceName::find($riceName);
            if (!$riceModel) {
                abort(404, 'Rice not found');
            }

            // get forms for this rice type
            $riceForm = RiceForm::where('status', 1)->where('type', $riceModel->type)->get();

            // if no live prices at all, show empty create view
            if (!LivePrice::exists()) {
                return view('live_prices.create', [
                    'prices'     => [],
                    'riceModel'  => $riceModel,
                    'riceForm'   => $riceForm,
                    'today_price'=> $today_price,
                    'lastPrices' => $lastPrices,
                    'livePrice'  => $livePrice,
                    'lastYears'  => $lastYears,
                    'qualityStatusMap' => LivePriceQualityStatus::statusMapForName((int) $riceModel->id),
                    'priceDate'  => $priceDate,
                    'maxPriceDate' => $maxPriceDate,
                ]);
            }


            if ($priceDate !== $maxPriceDate) {
                $lastPrices = LivePrice::where('name', $riceName)
                    ->with(['form_rel','name_rel'])
                    ->onCreatedDay($priceDate)
                    ->orderBy('updated_at', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get();
            } else {
                // last available record's date (safe)
                $lastAvaibleRecord = LivePrice::latest('created_at')->first();

                if ($lastAvaibleRecord) {
                    $lastAvailableDate = Carbon::parse($lastAvaibleRecord->created_at)->format('Y-m-d');

                    $lastPrices = LivePrice::where('name', $riceName)
                        ->with(['form_rel','name_rel'])
                        ->onCreatedDay($lastAvailableDate)
                        ->orderBy('updated_at', 'DESC')
                        ->orderBy('id', 'DESC')
                        ->get();
                }
            }
        }

        // Build base query for price list
        // $query = LivePrice::with(['name_rel','form_rel'])
        //     ->where('min_price', '!=', 0)
        //     ->where('max_price', '!=', 0);

        // if ($request->has('from') && $request->has('to')) {
        //     $from = Carbon::parse($request->from)->startOfDay();
        //     $to   = Carbon::parse($request->to)->endOfDay();
        //     $query->whereBetween('created_at', [$from, $to]);
        // } else {
        //     $query->whereDate('created_at', Carbon::today());
        // }

        // $prices = $query->get();
        $settings = \App\AppSetting::current();
        $resolvedMarket = $settings->resolvedLiveMarket();
        $statusNote = $resolvedMarket['mode'] === 'auto'
            ? ' (auto '.$resolvedMarket['schedule']['from'].'–'.$resolvedMarket['schedule']['to'].' IST)'
            : ' (manual until '.($resolvedMarket['override_until'] ?? '').')';
        $LivePriceStatusMessage = (object) [
            'id' => 1,
            'currentStatus' => $resolvedMarket['currentStatus'],
            'message' => $resolvedMarket['message'].$statusNote,
        ];
        
        $prices = collect();
        $qualityStatusMap = [];
        if ($riceModel) {
            $qualityStatusMap = LivePriceQualityStatus::statusMapForName((int) $riceModel->id);
        }

        return view('live_prices.create', [
            'lastYears'  => $lastYears,
            'livePrice'  => $livePrice,
            'prices'     => $prices,
            'riceModel'  => $riceModel,
            'riceForm'   => $riceForm,   
            'today_price'=> $today_price,
            'lastPrices' => $lastPrices,
            'RiceForm'   => $RiceForm,
            'RiceName'   => $RiceName,
            'LivePriceStatusMessage' => $LivePriceStatusMessage,
            'qualityStatusMap' => $qualityStatusMap,
            'priceDate'  => $priceDate,
            'maxPriceDate' => $maxPriceDate,
        ]);
    }



    // 11 nov 2025
    public function savePrice(Request $request){
        $now = Carbon::now(config('app.timezone', 'Asia/Kolkata'));
        $todayDate = $now->format('Y-m-d');
        $currentTimestamp = $now->format('Y-m-d H:i:s');
        $lastAvailableDate ='';
        $lastAvaibleRecord = LivePrice::where('min_price' ,'!=' ,0  )->orderBy('created_at' , "DESC")->first();
        $sortedStateData = LivePrice::query()
            ->select('state', 'state_order')
            ->whereNotNull('state_order')
            ->groupBy('state_order', 'state')
            ->orderBy('state_order')
            ->pluck('state', 'state_order')
            ->all();
        $sortedNameData = LivePrice::query()
            ->select('name', 'name_order')
            ->whereNotNull('name_order')
            ->groupBy('name_order', 'name')
            ->orderBy('name_order')
            ->pluck('name', 'name_order')
            ->all();
        
        $cropYear  = (int)$request->cropYear;
        $cropGrade = (int)$request->cropGrade;

        
        if( $lastAvaibleRecord != null ){
            $lastAvailableDate = date_format(date_create($lastAvaibleRecord->created_at) , 'Y-m-d');    
        }
        $openingOrClosing = [];
        if( $todayDate == $lastAvailableDate ){
            $todayMap = $this->latestLivePriceMapForDay($request->name, $todayDate);
            foreach($request->min as $state => $values){
                foreach($values as $form => $price){
                    $userDetails = $todayMap[$state.'|'.$form] ?? null;

                    $this->createAdminLivePriceEntry(
                        $request,
                        $state,
                        $form,
                        $price,
                        $currentTimestamp,
                        $userDetails
                    );

                    if (isset($request->opening[$state][$form]) || isset($request->closing[$state][$form])) {
                        $openingOrClosing[] = [
                            'name' => $request->name,
                            'state' => $state,
                            'form' => $form,
                            'cropYear' => $request->cropYear[$state][$form],
                            'opening' => $request->opening[$state][$form] ?? '',
                            'closing' => $request->closing[$state][$form] ?? '',
                        ];
                    }
                    
                }
            }
        }else{
            $lastUpdatedPrice = $lastAvailableDate === ''
                ? collect()
                : LivePrice::query()
                    ->onCreatedDay($lastAvailableDate)
                    ->get();

            if( $lastUpdatedPrice->count() > 0 ){
                $openingOrClosing = array_merge(
                    $openingOrClosing,
                    $this->cloneLivePricesForNewDay($lastUpdatedPrice, $currentTimestamp)
                );
                $todayMap = $this->latestLivePriceMapForDay($request->name, $todayDate);
                foreach($request->min as $state => $values){
                    foreach($values as $form => $price){
                        $previousRow = $todayMap[$state.'|'.$form] ?? null;

                        $this->createAdminLivePriceEntry(
                            $request,
                            $state,
                            $form,
                            $price,
                            $currentTimestamp,
                            $previousRow
                        );

                        if( isset($request->opening[$state][$form]) || isset($request->closing[$state][$form]) ){
                            $openingOrClosing[] = [
                                'name' => $request->name,
                                'state' => $state ,
                                'form' => $form ,
                                'cropYear'  => $request->cropYear[$state][$form],
                                'opening' => $request->opening[$state][$form]??'',
                                'closing' => $request->closing[$state][$form]??'' 
                            ];
                        }
                    }
                }
                
            }else{
                foreach($request->min as $state => $values){
                    foreach($values as $form => $price){
                        $priceModel = new LivePrice();
                        $priceModel->name = $request->name;
                        $priceModel->form = $form;
                        $priceModel->min_price  = $price;
                        $priceModel->cropYear   = $cropYear;
                        $priceModel->cropGrade  = $cropGrade;
                        $priceModel->max_price  = $request->max[$state][$form];
                        $priceModel->state      = $state;
                        $priceModel->up_down    = $request->up_down[$state][$form];
                        $priceModel->demand     = (array_key_exists($form, $request->demand[$state] ?? [])
                            && $request->demand[$state][$form] !== '')
                            ? $request->demand[$state][$form]
                            : null;
                        $priceModel->opening    = $request->opening[$state][$form]??'';
                        $priceModel->closing    = $request->closing[$state][$form]??'';
                        $priceModel->monthStart    = $request->monthStart[$state][$form]??'';
                        $priceModel->monthEnd    = $request->monthEnd[$state][$form]??'';
                        $priceModel->created_at = $currentTimestamp;
                        $priceModel->updated_at = $currentTimestamp;
                        $priceModel->save();

                        if (!empty($request->opening[$state][$form]) && !empty($request->closing[$state][$form])) {
                            $openingOrClosing[] = [
                                'name' => $request->name,
                                'state' => $state ,
                                'form' => $form ,
                                'cropYear'  => $cropYear,
                                'opening' => $request->opening[$state][$form]??'',
                                'closing' => $request->closing[$state][$form]??'' 
                            ];
                        }
                    }
                }   
            }  
        }
        // KEEP fully-nulled rows: a null/zero min+max row is the admin's
        // "hide this price" marker (name/form/state/cropYear). Deleting it
        // made the APIs fall back to the previous day's price. All read
        // paths already treat null/0 min or max as unusable
        // (ApiController::hasUsableLivePrice).
        LivePrice::where('name' , 0)->where('form' , 0)->where('min_price' , 0)->where('max_price' , 0)->delete();
        
        // $lastAvaibleRecord = LivePrice::orderBy('created_at' , "DESC")->first();

        
        // $lastPrices = LivePrice::where(['name'=>$request->name])->with(['form_rel','name_rel'])->whereDate('created_at' , $lastAvailableDate)->get();
        
        // dd($lastAvailableDate);
        // foreach($request->min as $state => $values){
        //     foreach($values as $form => $price){
        //         $priceModel = LivePrice::where(DB::raw('date(+)'),Carbon::now()->format('Y-m-d'))->firstOrNew(['state'=>$state,'name'=>$request->name,'form'=>$form]);
        //         $priceModel->name = $request->name;
        //         $priceModel->form = $form;
        //         $priceModel->min_price = $price;
        //         $priceModel->max_price = $request->max[$state][$form];
        //         $priceModel->state = $state;
        //         $priceModel->up_down = $request->up_down[$state][$form];
        //         $priceModel->save();
        //     }
        // }
        
        foreach($sortedStateData as $k => $v){
            LivePrice::where('state' , $v)->onCreatedDay($todayDate)->update(['state_order' => $k]);
        }
        foreach($sortedNameData as $k => $v){
            LivePrice::where('name' , $v)->onCreatedDay($todayDate)->update(['name_order' => $k]);
        }

        
        // openingOrClosing
        // dd($openingOrClosing);

        // foreach($openingOrClosing as $k => $v){
            LivePricesOpeningClosing::upsert(
                $openingOrClosing,
                ['name', 'state', 'form', 'cropYear'],
                [
                    'opening',
                    'closing' => DB::raw("
                        COALESCE(
                            NULLIF(VALUES(closing), ''),
                            closing
                        )
                    ")
                ]
            );
        // }/


        // Bust the cached web price payloads (ApiController@getPricesWeb).
        Cache::increment('web:prices:version');

        Session::flash('success','Success|Price saved successfully!');
        return back();
    }


    public function savePriceSingle(Request $request)
    {
        $state          =   $request->state;
        $name           =   $request->name;
        $form           =   $request->form;
        $min_price      =   $request->min[$state][$form]; 
        $max_price      =   $request->max[$state][$form];

        $cropYear       =   $request->cropYear[$state][$form];
        $cropGrade      =   $request->cropGrade[$state][$form];
        $opening        =   $request->opening[$state][$form]??'';
        $closing        =   $request->closing[$state][$form]??'';
        $monthStart     =   $request->monthStart[$state][$form]??'';
        $monthEnd       =   $request->monthEnd[$state][$form]??'';
        $up_down        =   (array_key_exists($form, $request->up_down[$state])? $request->up_down[$state][$form] : 'up' );
        // "--" (empty) must clear availability; only inherit when the field was not posted.
        $demandSubmitted = array_key_exists($form, $request->demand[$state] ?? []);
        $demand = $demandSubmitted
            ? (($request->demand[$state][$form] !== '') ? $request->demand[$state][$form] : null)
            : null;


        $entryDate = $this->adminEntryDateFromRequest($request);
        if ($entryDate === null) {
            return response()->json([
                'status' => false,
                'message' => 'Choose today or a previous date.',
            ], 422);
        }
        $updatedTime = $this->adminEntryTimestamp($entryDate);

        $livePrices = LivePrice::where([
                'name'      => $name,
                'form'      => $form,
                'state'     => $state
            ])->onCreatedDay($entryDate);

        $previousRow = $livePrices
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if ($previousRow === null) {
            $previousRow = LivePrice::where([
                    'name'  => $name,
                    'form'  => $form,
                    'state' => $state,
                ])
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();
        }

        if (! $demandSubmitted) {
            $demand = $previousRow?->demand;
        }

        LivePrice::create([
            'min_price' => $min_price,
            'max_price' => $max_price,
            'is_updated_by_admin' => 1,
            'cropGrade' => $cropGrade,
            'opening' => $opening,
            'closing' => $closing,
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'up_down' => $up_down,
            'demand' => $demand,
            'name' => $name,
            'form' => $form,
            'cropYear' => $cropYear,
            'state' => $state,
            'tradeFor' => $previousRow?->tradeFor ?? 1,
            'farmingType' => $previousRow?->farmingType ?? 1,
            'state_order' => $previousRow?->state_order,
            'name_order' => $previousRow?->name_order,
            'form_order' => $previousRow?->form_order,
            'status' => $previousRow?->status ?? 1,
            'created_at' => $updatedTime,
            'updated_at' => $updatedTime,
        ]);

        

        // Keep updated_at tied to the saved row only; touching all today's rows
        // can cause stale duplicates to be preferred on reload.

        // Insert or update live_price_closing based on name, form, cropYear, state
        if( $opening !== '' || $closing !== '' ){
            LivePricesOpeningClosing::upsert(
                [
                    'name'     => $name,
                    'form'     => $form,
                    'cropYear' => $cropYear,
                    'state'    => $state,
                    'opening'  => $opening,
                    'closing'  => $closing,
                ],
                ['name', 'form', 'cropYear', 'state'],
                [
                    'opening',
                    'closing' => DB::raw("
                        COALESCE(
                            NULLIF(VALUES(closing), ''),
                            closing
                        )
                    ")
                ]
            );
        }

        // Bust the cached web price payloads (ApiController@getPricesWeb).
        Cache::increment('web:prices:version');

        $updatedAtFormatted = Carbon::parse($updatedTime, LivePrice::TIMEZONE)
            ->format('d M Y, h:i A');

        return response()->json([
            'status' => true,
            'message' => 'Price saved for '.$entryDate,
            'price_date' => $entryDate,
            'updated_at' => $updatedTime,
            'updated_at_formatted' => $updatedAtFormatted,
        ]);
    }

    /**
     * Admin form date: today, or a previous day. Invalid and future dates are rejected.
     */
    private function adminEntryDateFromRequest(Request $request): ?string
    {
        $raw = trim((string) $request->input('price_date', ''));
        $today = Carbon::now(LivePrice::TIMEZONE)->startOfDay();

        if ($raw === '') {
            return $today->format('Y-m-d');
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $raw, LivePrice::TIMEZONE);
        } catch (\Throwable $e) {
            return null;
        }

        if (! $parsed || $parsed->format('Y-m-d') !== $raw || $parsed->startOfDay()->gt($today)) {
            return null;
        }

        return $parsed->format('Y-m-d');
    }

    /**
     * Page load: keep today when the query date is missing, invalid, or in the future.
     */
    private function resolvedAdminPriceDate($raw): string
    {
        $today = Carbon::now(LivePrice::TIMEZONE)->format('Y-m-d');
        $request = Request::create('/', 'GET', ['price_date' => $raw]);
        $resolved = $this->adminEntryDateFromRequest($request);

        return $resolved ?? $today;
    }

    /**
     * Stamp the new row on the chosen calendar day so it shows in that day's prices.
     */
    private function adminEntryTimestamp(string $entryDate): string
    {
        $now = Carbon::now(LivePrice::TIMEZONE);
        $day = Carbon::createFromFormat('Y-m-d', $entryDate, LivePrice::TIMEZONE)->startOfDay();

        if ($day->isSameDay($now)) {
            return $now->format('Y-m-d H:i:s');
        }

        return $day->endOfDay()->format('Y-m-d H:i:s');
    }




    // public function savePrice(Request $request){
    //     $todayDate = Carbon::now()->format('Y-m-d');   
    //     $lastAvailableDate ='';
    //     $lastAvaibleRecord = LivePrice::where('min_price' ,'!=' ,0  )->orderBy('created_at' , "DESC")->first();
    //     $sortedStateData = [];
    //     $sortedNameData = [];
    //     $data_state_order = LivePrice::get()->sortBy('state_order');
    //     $data_name_order = LivePrice::with(['name_rel' , 'form_rel'])->get()->sortBy('name_order');
        
    //     $cropYear  = (int)$request->cropYear;
    //     $cropGrade = (int)$request->cropGrade;


    //     foreach($data_state_order as $k => $v){
    //         if( $v->state_order != null ){
    //             $sortedStateData[$v->state_order] = $v->state; 
    //         }
    //     }
        
    //     foreach($data_name_order as $k => $v){
    //         if( $v->name_order != null  ){
    //             $sortedNameData[$v->name_order] = $v->name; 
    //         }
    //     }

        
    //     if( $lastAvaibleRecord != null ){
    //         $lastAvailableDate = date_format(date_create($lastAvaibleRecord->created_at) , 'Y-m-d');    
    //     }
    //     $openingOrClosing = [];

    //     if( $todayDate == $lastAvailableDate ){
    //         foreach($request->min as $state => $values){
    //             foreach($values as $form => $price){
    //                 $userDetails = LivePrice::where(['state' => $state , 'form' => $form , 'name' => $request->name])->whereDate( 'created_at' , $todayDate )->first();

    //                 if( $userDetails ){
    //                     LivePrice::where(['state' => $state , 'form' => $form , 'name' => $request->name])->whereDate( 'created_at' , $todayDate )->update(['cropYear'  => $request->cropYear[$state][$form], 'cropGrade' => $request->cropGrade[$state][$form], 'min_price' => $price , 'max_price' => $request->max[$state][$form] , 'up_down' => $request->up_down[$state][$form],'monthStart' => $request->monthStart[$state][$form]??'','monthEnd' => $request->monthEnd[$state][$form]??'','opening' => $request->opening[$state][$form]??'','closing' => $request->closing[$state][$form]??'' ]);    
    //                 }else{
    //                     LivePrice::create([
    //                         'name'      => $request->name,
    //                         'form'      => $form,
    //                         'min_price' => $price, 
    //                         'cropYear'  => $request->cropYear[$state][$form],
    //                         'cropGrade' => $request->cropGrade[$state][$form],
    //                         'max_price' => $request->max[$state][$form],
    //                         'state'     => $state,
    //                         'opening'   => $request->opening[$state][$form]??'',
    //                         'closing'   => $request->closing[$state][$form]??'',
    //                         'monthStart'   => $request->monthStart[$state][$form]??'',
    //                         'monthEnd'   => $request->monthEnd[$state][$form]??'',
    //                         'up_down'   => (array_key_exists($form, $request->up_down[$state])? $request->up_down[$state][$form] : 'up' ),
    //                     ]);
    //                 }
                    
    //             }
    //         }
    //     }else{
    //         $lastUpdatedPrice = LivePrice::whereDate( 'created_at' , $lastAvailableDate )->get();

    //         if( $lastUpdatedPrice->count() > 0 ){
    //             foreach( $lastUpdatedPrice as $k => $v ){

    //                 LivePrice::create([
    //                     'name'      => $v->name, 
    //                     'form'      => $v->form,
    //                     'min_price' => $v->min_price,
    //                     'max_price' => $v->max_price,
    //                     'cropYear'  => $v->cropYear,
    //                     'cropGrade' => $v->cropGrade,
    //                     'state'     => $v->state,
    //                     'opening'   => $v->opening??'',
    //                     'closing'   => $v->closing??'',
    //                     'monthStart'   => $v->monthStart??'',
    //                     'monthEnd'   => $v->monthEnd??'',
    //                     'up_down'   => $v->up_down
    //                 ]);
    //             }     
    //             foreach($request->min as $state => $values){
    //                 foreach($values as $form => $price){
    //                     // $priceModel = LivePrice::where(DB::raw('date(+)'),Carbon::now()->format('Y-m-d'))->firstOrNew(['state'=>$state,'name'=>$request->name,'form'=>$form]);
    //                     // $priceModel->name = $request->name;
    //                     // $priceModel->form = $form;
    //                     // $priceModel->min_price = $price;
    //                     // $priceModel->max_price = $request->max[$state][$form];
    //                     // $priceModel->state = $state;
    //                     // $priceModel->up_down = $request->up_down[$state][$form];
    //                     // $priceModel->save();
                        
    //                     LivePrice::where(['state' => $state , 'form' => $form , 'name' => $request->name])->whereDate( 'created_at' , $todayDate )->update([
    //                         'cropYear'  => $request->cropYear[$state][$form], 
    //                         'cropGrade' => $request->cropGrade[$state][$form],
    //                         'min_price' => $price , 
    //                         'max_price' => $request->max[$state][$form] , 
    //                         'up_down'   => $request->up_down[$state][$form],
    //                         'opening'   => $request->opening[$state][$form]??'',
    //                         'closing'   => $request->closing[$state][$form]??'',
    //                         'monthStart'   => $request->monthStart[$state][$form]??'',
    //                         'monthEnd'   => $request->monthEnd[$state][$form]??'',
    //                     ]);

    //                     // LivePrice::where(['state' => $state , 'form' => $form , 'name' => $request->name])->create([
                        
    //                     // LivePrice::create([
    //                     //     'state' => $state , 
    //                     //     'form' => $form , 
    //                     //     'name' => $request->name,
    //                     //     'cropYear'  => $request->cropYear[$state][$form], 
    //                     //     'cropGrade' => $request->cropGrade[$state][$form],
    //                     //     'min_price' => $price , 
    //                     //     'max_price' => $request->max[$state][$form] , 
    //                     //     'up_down'   => $request->up_down[$state][$form],
    //                     //     'opening'   => $request->opening[$state][$form]??'',
    //                     //     'closing'   => $request->closing[$state][$form]??'',
    //                     //     'monthStart'   => $request->monthStart[$state][$form]??'',
    //                     //     'monthEnd'   => $request->monthEnd[$state][$form]??'',
    //                     // ]);
    //                 }
    //             }
                
    //         }else{
    //             foreach($request->min as $state => $values){
    //                 foreach($values as $form => $price){
    //                     $priceModel = new LivePrice();
    //                     $priceModel->name = $request->name;
    //                     $priceModel->form = $form;
    //                     $priceModel->min_price  = $price;
    //                     $priceModel->cropYear   = $cropYear;
    //                     $priceModel->cropGrade  = $cropGrade;
    //                     $priceModel->max_price  = $request->max[$state][$form];
    //                     $priceModel->state      = $state;
    //                     $priceModel->up_down    = $request->up_down[$state][$form];
    //                     $priceModel->opening    = $request->opening[$state][$form]??'';
    //                     $priceModel->closing    = $request->closing[$state][$form]??'';
    //                     $priceModel->monthStart    = $request->monthStart[$state][$form]??'';
    //                     $priceModel->monthEnd    = $request->monthEnd[$state][$form]??'';
    //                     $priceModel->save();
    //                 }
    //             }   
    //         }  
    //     }
    //     LivePrice::where('min_price' , null)->where('max_price' , null)->delete();
    //     LivePrice::where('name' , 0)->where('form' , 0)->where('min_price' , 0)->where('max_price' , 0)->delete();
        
    //     // $lastAvaibleRecord = LivePrice::orderBy('created_at' , "DESC")->first();

        
    //     // $lastPrices = LivePrice::where(['name'=>$request->name])->with(['form_rel','name_rel'])->whereDate('created_at' , $lastAvailableDate)->get();
        
    //     // dd($lastAvailableDate);
    //     // foreach($request->min as $state => $values){
    //     //     foreach($values as $form => $price){
    //     //         $priceModel = LivePrice::where(DB::raw('date(+)'),Carbon::now()->format('Y-m-d'))->firstOrNew(['state'=>$state,'name'=>$request->name,'form'=>$form]);
    //     //         $priceModel->name = $request->name;
    //     //         $priceModel->form = $form;
    //     //         $priceModel->min_price = $price;
    //     //         $priceModel->max_price = $request->max[$state][$form];
    //     //         $priceModel->state = $state;
    //     //         $priceModel->up_down = $request->up_down[$state][$form];
    //     //         $priceModel->save();
    //     //     }
    //     // }
        
    //     foreach($sortedStateData as $k => $v){
    //         LivePrice::where('state' , $v)->update(['state_order' => $k]);
    //     }
    //     foreach($sortedNameData as $k => $v){
    //         LivePrice::where('name' , $v)->update(['name_order' => $k]);    
    //     }
    //     Session::flash('success','Success|Price saved successfully!');
    //     return back();
    // }

    /**
     * Latest row per state|form for one rice name on a calendar day.
     *
     * @return array<string, LivePrice>
     */
    private function latestLivePriceMapForDay($name, string $date): array
    {
        $rows = LivePrice::query()
            ->where('name', $name)
            ->onCreatedDay($date)
            ->orderBy('id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->state.'|'.$row->form] = $row;
        }

        return $map;
    }

    /**
     * Clone last day's live prices onto today in bulk (same columns as the previous create() loop).
     *
     * @param  \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection  $lastUpdatedPrice
     * @return array<int, array<string, mixed>>
     */
    private function cloneLivePricesForNewDay($lastUpdatedPrice, string $currentTimestamp): array
    {
        $openingOrClosing = [];
        $rows = [];
        foreach ($lastUpdatedPrice as $v) {
            $opening = $v->opening ?? '';
            // New day must not carry over previous day's closing price.
            $rows[] = [
                'name' => $v->name,
                'form' => $v->form,
                'is_updated_by_admin' => 1,
                'min_price' => $v->min_price,
                'max_price' => $v->max_price,
                'cropYear' => $v->cropYear,
                'cropGrade' => $v->cropGrade,
                'state' => $v->state,
                'opening' => $opening,
                'closing' => '',
                'monthStart' => $v->monthStart ?? '',
                'monthEnd' => $v->monthEnd ?? '',
                'up_down' => $v->up_down,
                'demand' => $v->demand,
                'created_at' => $currentTimestamp,
                'updated_at' => $currentTimestamp,
            ];

            // Only sync opening from clone; leave closing empty so upsert does not overwrite.
            if ($opening !== '') {
                $openingOrClosing[] = [
                    'name' => $v->name,
                    'form' => $v->form,
                    'state' => $v->state,
                    'cropYear' => $v->cropYear,
                    'opening' => $opening,
                    'closing' => '',
                ];
            }
        }

        foreach (array_chunk($rows, 250) as $chunk) {
            LivePrice::insert($chunk);
        }

        return $openingOrClosing;
    }

    /**
     * Always insert a new live_prices row on admin save (preserve history).
     */
    private function createAdminLivePriceEntry(
        Request $request,
        string $state,
        $form,
        $price,
        string $currentTimestamp,
        ?LivePrice $previousRow = null
    ): LivePrice {
        return LivePrice::create([
            'name' => $request->name,
            'form' => $form,
            'min_price' => $price,
            'is_updated_by_admin' => 1,
            'cropYear' => $request->cropYear[$state][$form],
            'cropGrade' => $request->cropGrade[$state][$form],
            'max_price' => $request->max[$state][$form],
            'state' => $state,
            'opening' => $request->opening[$state][$form] ?? '',
            'closing' => $request->closing[$state][$form] ?? '',
            'monthStart' => $request->monthStart[$state][$form] ?? '',
            'monthEnd' => $request->monthEnd[$state][$form] ?? '',
            'up_down' => array_key_exists($form, $request->up_down[$state] ?? [])
                ? $request->up_down[$state][$form]
                : ($previousRow?->up_down ?? 'up'),
            'demand' => array_key_exists($form, $request->demand[$state] ?? [])
                ? (($request->demand[$state][$form] !== '') ? $request->demand[$state][$form] : null)
                : ($previousRow?->demand),
            'tradeFor' => $previousRow?->tradeFor ?? 1,
            'farmingType' => $previousRow?->farmingType ?? 1,
            'state_order' => $previousRow?->state_order,
            'name_order' => $previousRow?->name_order,
            'form_order' => $previousRow?->form_order,
            'status' => $previousRow?->status ?? 1,
            'created_at' => $currentTimestamp,
            'updated_at' => $currentTimestamp,
        ]);
    }

    public function delete($id){
        LivePrice::find($id)->delete();
        // Bust the cached web price payloads (ApiController@getPricesWeb).
        Cache::increment('web:prices:version');
        Session::flash('success','Success|Record deleted successfully!');
        return back();
    }

    public function updateMarketStatus($status)
    {
        $stausArray = [
            'open' => 1,
            'closed' => 2,
            'hold' => 3
        ];

        if (! isset($stausArray[$status])) {
            Session::flash('error', 'Error|Invalid market status.');
            return back();
        }

        // Temporary override until the next schedule open/close flip, then auto resumes.
        \App\AppSetting::current()->applyManualMarketOverride($stausArray[$status], $status);

        // The cached web price payloads embed livePriceStatusMessage
        // (currentState/message) — bust them too, or the API keeps serving
        // the previous market status until the 180s TTL expires.
        Cache::increment('web:prices:version');

        Session::flash('success', 'Success|Market status updated to ' . ucfirst($status) . ' (manual override until next schedule change).');
        return back();
    }

    /**
     * Open / Hold a single live-price quality row (rice name + form + state).
     */
    public function updateQualityStatus(Request $request)
    {
        $wantsJson = $request->ajax() || $request->wantsJson();
        $statusKey = strtolower(trim((string) $request->input('status', '')));
        $map = [
            'open' => LivePriceQualityStatus::STATUS_OPEN,
            'hold' => LivePriceQualityStatus::STATUS_HOLD,
        ];

        if (! isset($map[$statusKey])) {
            if ($wantsJson) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid quality status. Use open or hold.',
                ], 422);
            }
            Session::flash('error', 'Error|Invalid quality status. Use open or hold.');
            return back();
        }

        $name = (int) $request->input('name');
        $form = (int) $request->input('form');
        $state = trim((string) $request->input('state', ''));

        if ($name < 1 || $form < 1 || $state === '') {
            if ($wantsJson) {
                return response()->json([
                    'status' => false,
                    'message' => 'Name, form and state are required.',
                ], 422);
            }
            Session::flash('error', 'Error|Name, form and state are required.');
            return back();
        }

        $row = LivePriceQualityStatus::upsertStatus($name, $form, $state, $map[$statusKey]);
        Cache::increment('web:prices:version');

        if ($wantsJson) {
            return response()->json([
                'status' => true,
                'message' => 'Quality status set to '.ucfirst($statusKey).'.',
                'quality_status' => (int) $row->status,
                'quality_status_label' => LivePriceQualityStatus::labelFor((int) $row->status),
                'is_on_hold' => LivePriceQualityStatus::isHold((int) $row->status),
            ]);
        }

        Session::flash(
            'success',
            'Success|Quality status set to '.ucfirst($statusKey).' for this form/state.'
        );

        return back();
    }
}
