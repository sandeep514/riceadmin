{{-- Expects #paddy-state, #paddy-mandi, #paddy-crop-year, #paddy-quality, #paddy-opening, #paddy-closing, #paddy-price-submit, #paddy-closed-notice --}}
<script>
    (function ($) {
        var lookupUrl = @json(route('paddy.price.opening.closing'));
        var preserveOpening = @json($preserveOpening ?? false);
        var preserveClosing = @json($preserveClosing ?? false);
        var lookupTimer = null;

        function setClosedState(closed, closingValue) {
            var $submit = $('#paddy-price-submit');
            var $notice = $('#paddy-closed-notice');
            var $opening = $('#paddy-opening');
            var $closing = $('#paddy-closing');

            if (closed) {
                $submit.prop('disabled', true).attr('title', 'Closing already set for this combination');
                $notice
                    .removeClass('hide')
                    .text('Closing already set' + (closingValue ? ' (' + closingValue + ')' : '') + ' for this state / mandi / crop year / quality. Save is disabled.');
                $opening.prop('readonly', true);
                $closing.prop('readonly', true);
            } else {
                $submit.prop('disabled', false).removeAttr('title');
                $notice.addClass('hide').text('');
                $opening.prop('readonly', false);
                $closing.prop('readonly', false);
            }
        }

        function fetchOpeningClosing() {
            var state = $('#paddy-state').val();
            var mandi = $('#paddy-mandi').val();
            var cropYear = $('#paddy-crop-year').val();
            var qualityId = $('#paddy-quality').val();

            if (!state || !mandi || !cropYear || !qualityId) {
                setClosedState(false, null);
                return;
            }

            $.getJSON(lookupUrl, {
                state: state,
                mandi: mandi,
                crop_year: cropYear,
                quality_id: qualityId
            }).done(function (resp) {
                if (!resp || !resp.status) {
                    setClosedState(false, null);
                    return;
                }

                var $opening = $('#paddy-opening');
                var $closing = $('#paddy-closing');

                if (resp.opening) {
                    if (!preserveOpening || !$opening.val()) {
                        $opening.val(resp.opening);
                    }
                } else if (!preserveOpening) {
                    // Keep typed value only when returning from validation with old input.
                    if (!$opening.data('user-touched')) {
                        $opening.val('');
                    }
                }

                if (resp.closed && resp.closing) {
                    $closing.val(resp.closing);
                } else if (!preserveClosing && !$closing.data('user-touched')) {
                    // Do not wipe a value the admin just typed unless keys changed after touch.
                }

                setClosedState(!!resp.closed, resp.closing || null);
            }).fail(function () {
                setClosedState(false, null);
            });
        }

        function scheduleLookup() {
            preserveOpening = false;
            preserveClosing = false;
            clearTimeout(lookupTimer);
            lookupTimer = setTimeout(fetchOpeningClosing, 150);
        }

        $('#paddy-opening').on('input', function () {
            $(this).data('user-touched', true);
        });
        $('#paddy-closing').on('input', function () {
            $(this).data('user-touched', true);
        });

        $('#paddy-state, #paddy-mandi, #paddy-crop-year, #paddy-quality').on('change', function () {
            $('#paddy-opening').data('user-touched', false);
            $('#paddy-closing').data('user-touched', false);
            scheduleLookup();
        });

        // Initial load (after mandi filter scripts may set mandi).
        setTimeout(fetchOpeningClosing, 0);
    })(jQuery);
</script>
