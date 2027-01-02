@php
    $qualityStatusMap = $qualityStatusMap ?? [];
@endphp
<style>
    .nonbasmatitabs .nav>li>a {
        padding: 10px 11px;
    }    
    .basmatitabs .nav>li>a {
        padding: 10px 11px;
    }
    .price-minmax-inputs {
        display: flex;
        gap: 16px;
    }
    .price-minmax-inputs > div {
        flex: 1;
        min-width: 0;
    }
    .price-updated-at {
        display: block;
        margin-top: 4px;
        font-size: 11px;
        line-height: 1.25;
    }
    .price-updated-at:empty {
        display: none;
    }
</style>
<div class="box-body">
    <div class="row">
        <div class="form-group col-md-8 @error('name') has-error @enderror">
            {!! Form::label('name','Name*') !!}
            {!! Form::select('name',\App\RiceName::qualityNamesForLivePrice(),request()->rice_name,['class'=>'form-control','id'=>'category','placeholder'=>'Select Name']) !!}
            
            @error('name')
                <span class="help-block text-danger" role="alert">
                    {{ $message }}
                </span>
            @enderror
            
        </div>
        <div class="form-group col-md-4">
            <label for="live_price_date">Price date*</label>
            <input type="date"
                id="live_price_date"
                name="price_date"
                class="form-control"
                value="{{ $priceDate ?? date('Y-m-d') }}"
                max="{{ $maxPriceDate ?? date('Y-m-d') }}"
                required>
            <span class="help-block">Today, or a previous date. Changing it loads that day's prices.</span>
        </div>
    </div>
    @if($riceModel != null)
        @if($riceModel->type == 'basmati')
            <div class="responsiveTabs basmatitabs">
                <ul id="myTab" class="nav nav-tabs" style="margin-bottom: 15px;">
                    @foreach( $livePrice as $k => $v )
                        <li class="">
                            <a href="#model{{ str_replace(' ' , '_' , $k) }}" data-toggle="tab">{{ str_replace(' ','_', $k) }}</a>
                        </li>
                    @endforeach
                </ul>
                <div id="myTabContent" class="tab-content" >
                    @foreach( $livePrice as $keyy => $val )
                        <div class="tab-pane fade in " id="model{{ str_replace(' ' , '_' , $keyy) }}">
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <h3>Price Details</h3>
                                    <b>Rice Name: </b> {{ $riceModel->name }}
                                        <div class="row text-left" style="margin-top: 20px;">
                                            <div class="col-md-12 inputs">
                                                {!! Form::label('na','Click For All NA: ') !!}
                                                {!! Form::checkbox('all_na',null,null,['class'=>'check_for_na']) !!}
                                                <table class="table table-striped">
                                                    <thead>
                                                    <tr>
                                                        <th>Rice Type</th>
                                                        <th>Opening</th>
                                                        <th>Closing</th>
                                                        <th>Month Start</th>
                                                        <th>Month End</th>
                                                        <th>Crop Year</th>
                                                        <th>Crop Grade</th>
                                                        <th>Min Price</th>
                                                        <th>Max Price</th>
                                                        <th>Up/Down</th>
                                                        <th>Demand</th>
                                                        <th>Status</th>
                                                        <th>Action</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @foreach($riceForm as $key => $form)
                                                        @php
                                                            $min = null;
                                                            $max = null;
                                                            $opening = null;
                                                            $closing = null;
                                                            $upDown = null;
                                                            $demand = null;
                                                            $cropYear = null;
                                                            $cropGrade = null;
                                                            $monthStart = null;
                                                            $monthEnd = null;
                                                            $updatedAtText = null;
                                                            $stateKey = str_replace(' ' , '_' , $keyy);
                                                            $qualityKey = ($riceModel->id ?? 0).'|'.$form->id.'|'.$stateKey;
                                                            $rowQualityStatus = (int) (($qualityStatusMap[$qualityKey] ?? \App\LivePriceQualityStatus::STATUS_OPEN));
                                                            
                                                            if($lastPrices != null){
                                                                $details = $lastPrices->where('form',$form->id)->where('state', $stateKey )->first();
                                                                if($details != null){
                                                                    $min = $details->min_price;
                                                                    $max = $details->max_price;
                                                                    $opening = $details->opening;
                                                                    $closing = $details->closing;
                                                                    $monthStart = $details->monthStart;
                                                                    $monthEnd = $details->monthEnd;
                                                                    $max = $details->max_price;
                                                                    $upDown = $details->up_down;
                                                                    $demand = $details->demand;
                                                                    $cropYear = $details->cropYear;
                                                                    $cropGrade = $details->cropGrade;
                                                                    if($details->updated_at != null){
                                                                        $updatedAtText = \Carbon\Carbon::parse($details->updated_at)->timezone(\App\LivePrice::TIMEZONE)->format('d M Y, h:i A');
                                                                    }
                                                                }
                                                            }
                                                        @endphp
                                                            <tr class="{{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_HOLD ? 'warning' : '' }}">
                                                                <!-- {!! Form::open(['route'=>'save.price' , 'id' => 'formCreate']) !!} -->
                                                                    <td class="col-md-2">
                                                                        <input type="checkbox" name="check" class="check_user_templete">{{ $form->form_name }}
                                                                    </td>
                                                                    
                                                                    <input type="hidden" name="state" value="{{ $stateKey }}">
                                                                    <input type="hidden" name="form" value="{{$form->id}}">
                                                                    <input type="hidden" name="name" value="{{$riceModel->id}}">

                                                                    <td class="col-md-1">
                                                                        <input type="text" value="{{ $opening }}" name="opening[{{ $stateKey }}][{{$form->id}}]" placeholder="Opening" class="form-control" > 
                                                                    </td>
                                                                    <td class="col-md-1"> 
                                                                        <input type="text" value="{{ $closing }}" name="closing[{{ $stateKey }}][{{$form->id}}]" placeholder="Closing" class="form-control" > 
                                                                    </td>

                                                                    <td class="col-md-1">
                                                                        <input type="number" min="1" max="12" value="{{ $monthStart }}" name="monthStart[{{ $stateKey }}][{{$form->id}}]" placeholder="Month Start" class="form-control" > 
                                                                    </td>
                                                                    <td class="col-md-1"> 
                                                                        <input type="number" min="1" max="12" value="{{ $monthEnd }}" name="monthEnd[{{ $stateKey }}][{{$form->id}}]" placeholder="Month End" class="form-control" > 
                                                                    </td>


                                                                    <td class="col-md-1">
                                                                        <select name="cropYear[{{ $stateKey }}][{{$form->id}}]" class='form-control'>
                                                                            @foreach($lastYears as $k => $v)
                                                                                <option value="{{ $v }}" {{ ($cropYear == $v)?'selected':'' }}>{{$v}}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </td>
                                                                    <td class="col-md-1">
                                                                        <select name="cropGrade[{{ $stateKey }}][{{$form->id}}]" class='form-control'>
                                                                            @foreach(App\RiceForm::$grade as $k => $v)
                                                                                <option value="{{ $k }}" {{ ($cropGrade == $v)?'selected':'' }}>{{$v}}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </td>
                                                                    <td colspan="2" class="col-md-2 price-minmax-cell">
                                                                        <div class="price-minmax-inputs">
                                                                            <div>
                                                                                {!! Form::text('min['.$stateKey.']['.$form->id.']',$min,['class'=>'form-control']) !!}
                                                                            </div>
                                                                            <div>
                                                                                {!! Form::text('max['.$stateKey.']['.$form->id.']',$max,['class'=>'form-control']) !!}
                                                                            </div>
                                                                        </div>
                                                                        <small class="text-muted price-updated-at">{{ $updatedAtText ? 'Updated: '.$updatedAtText : '' }}</small>
                                                                    </td>
                                                                    <td class="col-md-1">
                                                                        {!! Form::select('up_down['.$stateKey.']['.$form->id.']',['up'=>'Up','down'=>'Down','stable'=>'Stable'],$upDown,['class'=>'form-control']) !!}
                                                                    </td>
                                                                    <td class="col-md-1">
                                                                        {!! Form::select('demand['.$stateKey.']['.$form->id.']', ['' => '--'] + \App\LivePrice::DEMAND_OPTIONS, $demand, ['class'=>'form-control']) !!}
                                                                    </td>
                                                                    <td class="col-md-1 quality-status-cell" style="min-width:120px;"
                                                                        data-name="{{ $riceModel->id }}"
                                                                        data-form="{{ $form->id }}"
                                                                        data-state="{{ $stateKey }}"
                                                                        data-status="{{ $rowQualityStatus }}">
                                                                        <span class="label quality-status-label label-{{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_HOLD ? 'warning' : 'success' }}">
                                                                            {{ strtoupper(\App\LivePriceQualityStatus::labelFor($rowQualityStatus)) }}
                                                                        </span>
                                                                        <div class="quality-status-actions" style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">
                                                                            <button type="button" class="btn btn-xs btn-primary quality-status-btn" data-status="open" {{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_OPEN ? 'disabled' : '' }}>Open</button>
                                                                            <button type="button" class="btn btn-xs btn-danger quality-status-btn" data-status="hold" {{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_HOLD ? 'disabled' : '' }}>Hold</button>
                                                                        </div>
                                                                    </td>
                                                                    <td class="col-md-1">
                                                                        <input type="submit" name="submitPrice" id="submitPrice" value="Submit">
                                                                    </td>
                                                                <!-- {!! Form::close() !!} -->
                                                            </tr>


                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="responsiveTabs nonbasmatitabs">
                <ul id="myTab" class="nav nav-tabs" style="margin-bottom: 15px;">
                    @foreach( $livePrice as $k => $v )
                        
                        <li class="">
                            <a href="#model{{ str_replace(' ' , '_' , $k) }}" data-toggle="tab">{{ str_replace(' ' , '_' , $k) }}</a>
                        </li>
                    @endforeach
                </ul>
                <div id="myTabContent" class="tab-content " >
                    @foreach( $livePrice as $keyy => $val )

                        <div class="tab-pane fade in" id="model{{ str_replace(' ' , '_' , $keyy) }}">
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <h3>Price Details</h3>
                                    <b>Rice Name: </b> {{ $riceModel->name }}
                                    <div class="row text-left" style="margin-top: 20px;">
                                        <div class="col-md-12 inputs">
                                    {{-- {!! Form::label('na','Click For All NA: ') !!}
                                            {!! Form::checkbox('all_na',null,null,['class'=>'check_for_na']) !!} --}}
                                            <table class="table table-striped">
                                                <thead>
                                                <tr>
                                                    <th>Rice Type</th>
                                                    <th>Opening</th>
                                                    <th>Closing</th>
                                                    <th>Month Start</th>
                                                    <th>Month End</th>
                                                    <th>Crop Year</th>
                                                    <th>Crop Grade</th>
                                                    <th>Min Price</th>
                                                    <th>Max Price</th>
                                                    <th>Up/Down</th>
                                                    <th>Demand</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                                </thead>
                                                <tbody>


                                                @foreach($riceForm as $key => $form)
                                                    @php
                                                        $min = null;
                                                        $max = null;
                                                        $opening = null;
                                                        $closing = null;
                                                        $monthStart = null;
                                                        $monthEnd = null;
                                                        $upDown = null;
                                                        $demand = null;
                                                        $cropYear = null;
                                                        $cropGrade = null;
                                                        $updatedAtText = null;
                                                        $stateKey = str_replace(' ' , '_' , $keyy);
                                                        $qualityKey = ($riceModel->id ?? 0).'|'.$form->id.'|'.$stateKey;
                                                        $rowQualityStatus = (int) (($qualityStatusMap[$qualityKey] ?? \App\LivePriceQualityStatus::STATUS_OPEN));

                                                        if($lastPrices != null){
                                                            $details = $lastPrices->where('form',$form->id)->where('state', $stateKey)->first();
                                                            if($details != null){
                                                                $min = $details->min_price;
                                                                $max = $details->max_price;
                                                                $opening = $details->opening;
                                                                $closing = $details->closing;
                                                                $monthStart = $details->monthStart;
                                                                $monthEnd = $details->monthEnd;
                                                                $upDown = $details->up_down;
                                                                $demand = $details->demand;
                                                                $cropYear = $details->cropYear;
                                                                $cropGrade = $details->cropGrade;
                                                                if($details->updated_at != null){
                                                                    $updatedAtText = \Carbon\Carbon::parse($details->updated_at)->timezone(\App\LivePrice::TIMEZONE)->format('d M Y, h:i A');
                                                                }
                                                            }
                                                        }
                                                    @endphp
                                                    
                                                        <tr class="{{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_HOLD ? 'warning' : '' }}">
                                                            <td> <input type="checkbox" name="check" class="check_user_templete"> {{ $form->form_name }}</td>
                                                            <input type="hidden" name="state" value="{{ $stateKey }}">
                                                            <input type="hidden" name="form" value="{{$form->id}}">
                                                            <input type="hidden" name="name" value="{{$riceModel->id}}">
                                                            <td class="col-md-1">
                                                                <input type="text" value="{{ $opening }}" name="opening[{{ $stateKey }}][{{$form->id}}]" placeholder="Opening" class="form-control" > 
                                                            </td>
                                                            <td class="col-md-1"> 
                                                                <input type="text" value="{{ $closing }}" name="closing[{{ $stateKey }}][{{$form->id}}]" placeholder="Closing" class="form-control" > 
                                                            </td>
                                                            <td class="col-md-1">
                                                                <input type="number" min="1" max="12" value="{{ $monthStart }}" name="monthStart[{{ $stateKey }}][{{$form->id}}]" placeholder="Month Start" class="form-control" > 
                                                            </td>
                                                            <td class="col-md-1"> 
                                                                <input type="number" min="1" max="12" value="{{ $monthEnd }}" name="monthEnd[{{ $stateKey }}][{{$form->id}}]" placeholder="Month End" class="form-control" > 
                                                            </td>
                                                            <td>
                                                                <select name="cropYear[{{ $stateKey }}][{{$form->id}}]" class='form-control'>
                                                                    @foreach($lastYears as $k => $v)
                                                                        <option value="{{ $v }}" {{ ($cropYear == $v)?'selected':'' }}>{{$v}}</option>
                                                                    @endforeach
                                                                </select>

                                                            </td>
                                                            <td>
                                                                
                                                                <select name="cropGrade[{{ $stateKey }}][{{$form->id}}]" class='form-control'>
                                                                    @foreach(App\RiceForm::$grade as $k => $v)
                                                                        <option value="{{ $k }}" {{ ($cropGrade == $v)?'selected':'' }}>{{$v}}</option>
                                                                    @endforeach
                                                                </select>

                                                            </td>
                                                            <td colspan="2" class="price-minmax-cell">
                                                                <div class="price-minmax-inputs">
                                                                    <div>
                                                                        {!! Form::text('min['.$stateKey.']['.$form->id.']',$min,['class'=>'form-control']) !!}
                                                                    </div>
                                                                    <div>
                                                                        {!! Form::text('max['.$stateKey.']['.$form->id.']',$max,['class'=>'form-control']) !!}
                                                                    </div>
                                                                </div>
                                                                <small class="text-muted price-updated-at">{{ $updatedAtText ? 'Updated: '.$updatedAtText : '' }}</small>
                                                            </td>
                                                            <td>
                                                                {!! Form::select('up_down['.$stateKey.']['.$form->id.']',['up'=>'Up','down'=>'Down','stable'=>'Stable'],$upDown,['class'=>'form-control']) !!}
                                                            </td>
                                                            <td>
                                                                {!! Form::select('demand['.$stateKey.']['.$form->id.']', ['' => '--'] + \App\LivePrice::DEMAND_OPTIONS, $demand, ['class'=>'form-control']) !!}
                                                            </td>
                                                            <td class="quality-status-cell" style="min-width:120px;"
                                                                data-name="{{ $riceModel->id }}"
                                                                data-form="{{ $form->id }}"
                                                                data-state="{{ $stateKey }}"
                                                                data-status="{{ $rowQualityStatus }}">
                                                                <span class="label quality-status-label label-{{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_HOLD ? 'warning' : 'success' }}">
                                                                    {{ strtoupper(\App\LivePriceQualityStatus::labelFor($rowQualityStatus)) }}
                                                                </span>
                                                                <div class="quality-status-actions" style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap;">
                                                                    <button type="button" class="btn btn-xs btn-primary quality-status-btn" data-status="open" {{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_OPEN ? 'disabled' : '' }}>Open</button>
                                                                    <button type="button" class="btn btn-xs btn-danger quality-status-btn" data-status="hold" {{ $rowQualityStatus === \App\LivePriceQualityStatus::STATUS_HOLD ? 'disabled' : '' }}>Hold</button>
                                                                </div>
                                                            </td>
                                                            <td class="col-md-1">
                                                                <input type="submit" name="submitPrice" id="submitPrice" value="Submit">
                                                            </td>
                                                        </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>


@section('scripts')
    <script src="{{ asset('js/live-price.js?ref='.rand(1111,9999)) }}"></script>
    <script>
        $(document).ready(function(){
            $('#myTab li:first-child a').click();

            $('#live_price_date').on('change', function () {
                var url = new URL(window.location.href);
                if ($(this).val()) {
                    url.searchParams.set('price_date', $(this).val());
                } else {
                    url.searchParams.delete('price_date');
                }
                window.location = url.toString();
            });

            $(document).on('click', '#submitPrice', function (e) {
                e.preventDefault();

                let $row = $(this).closest('tr'); // current row
                let formData = new FormData();

                // checkbox
                let checked = $row.find('.check_user_templete').is(':checked');
                formData.append('checked', checked ? 1 : 0);
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                formData.append('price_date', $('#live_price_date').val());

                // all inputs & selects in this row (skip quality status controls)
                $row.find('input, select').not('.quality-status-cell input, .quality-status-cell select').each(function () {
                    if ($(this).closest('.quality-status-cell').length) return;
                    let name = $(this).attr('name');
                    if (!name) return;

                    if ($(this).attr('type') === 'checkbox') {
                        formData.append(name, $(this).is(':checked') ? 1 : 0);
                    } else {
                        formData.append(name, $(this).val());
                    }
                });

                $.ajax({
                    url: window.route+'/live/prices/save/for/single',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (res) {
                        if (res && res.updated_at_formatted) {
                            $row.find('.price-updated-at').text('Updated: ' + res.updated_at_formatted);
                        }
                        alert((res && res.message) ? res.message : "price updated");
                    },error: function(err){
                        var msg = (err.responseJSON && err.responseJSON.message)
                            ? err.responseJSON.message
                            : 'something went wrong';
                        alert(msg);
                    }
                });
            });

            var QUALITY_STATUS_OPEN = {{ \App\LivePriceQualityStatus::STATUS_OPEN }};
            var QUALITY_STATUS_HOLD = {{ \App\LivePriceQualityStatus::STATUS_HOLD }};

            function applyQualityStatusUi($cell, statusCode, label) {
                var isHold = parseInt(statusCode, 10) === QUALITY_STATUS_HOLD;
                $cell.attr('data-status', statusCode);
                $cell.closest('tr').toggleClass('warning', isHold);
                $cell.find('.quality-status-label')
                    .removeClass('label-success label-warning')
                    .addClass(isHold ? 'label-warning' : 'label-success')
                    .text(String(label || (isHold ? 'hold' : 'open')).toUpperCase());
                $cell.find('.quality-status-btn[data-status="open"]').prop('disabled', !isHold);
                $cell.find('.quality-status-btn[data-status="hold"]').prop('disabled', isHold);
            }

            $(document).on('click', '.quality-status-btn', function (e) {
                e.preventDefault();
                var $btn = $(this);
                if ($btn.prop('disabled')) return;

                var $cell = $btn.closest('.quality-status-cell');
                var payload = {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    name: $cell.data('name'),
                    form: $cell.data('form'),
                    state: $cell.data('state'),
                    status: $btn.data('status')
                };

                $cell.find('.quality-status-btn').prop('disabled', true);

                $.ajax({
                    url: @json(route('update.live.price.quality.status')),
                    type: 'POST',
                    data: payload,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    success: function (res) {
                        if (!res || !res.status) {
                            alert((res && res.message) ? res.message : 'Unable to update status');
                            applyQualityStatusUi($cell, $cell.attr('data-status'), $cell.find('.quality-status-label').text());
                            return;
                        }
                        applyQualityStatusUi($cell, res.quality_status, res.quality_status_label);
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Something went wrong';
                        alert(msg);
                        applyQualityStatusUi($cell, $cell.attr('data-status'), $cell.find('.quality-status-label').text());
                    }
                });
            });

        });
    </script>
@endsection