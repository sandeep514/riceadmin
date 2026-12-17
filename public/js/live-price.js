$(function(){
    $('select[name=name]').change(function(){
        var url = window.route+'/live/price/'+$(this).val();
        var priceDate = $('#live_price_date').val();
        if (priceDate) {
            url += '?price_date='+encodeURIComponent(priceDate);
        }
        window.location.href = url;
    });

    $('.check_for_na').on('ifChanged',function(event){
        if(event.target.checked){
            $(this).parents('.inputs').find('input').val('NA');
            $(this).parents('.inputs').find('select').val('stable');
        }else{
            $(this).parents('.inputs').find('input').val('');
            $(this).parents('.inputs').find('select').val('up');
        }
    });
});
