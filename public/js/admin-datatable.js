(function (window, $) {
    if (!$ || !$.fn || !$.fn.DataTable) {
        return;
    }

    var defaults = {
        pageLength: 25,
        order: [],
        autoWidth: false
    };

    function isReady($table) {
        return $table.length && !$.fn.DataTable.isDataTable($table);
    }

    window.AdminDataTable = {
        client: function (selector, options) {
            var $tables = $(selector);
            $tables.each(function () {
                var $table = $(this);
                if (!isReady($table)) {
                    return;
                }
                $table.DataTable($.extend(true, {}, defaults, options || {}));
            });
        }
    };

    $(function () {
        window.AdminDataTable.client('#example2', {
            pageLength: 25,
            order: [],
            dom: 'Bfrtip',
            buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
        });
    });
})(window, window.jQuery);
