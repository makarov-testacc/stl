$(function () {
    var $tbody = $('#trip_split tbody');

    function loadSplit() {
        $.getJSON('api/trip_split.php', {trip_id: $tbody.data('id')}, function (data) {
            $tbody.empty();
            if (!data.clients.length) {
                $tbody.append('<tr><td colspan="6" class="empty">Нет клиентов</td></tr>');
                return;
            }
            var ovlAmt = 0;
            $.each(data.clients, function (i, c) {
                ovlAmt += c.amount;
                $tbody.append( // клиент, число грузов, вес, объём, доля в процентах, сумма.
                    '<tr>' +
                    '<td>' + esc(c.name) + '</a></td>' +
                    '<td class="r">' + c.cargo_count + '</td>' +
                    '<td class="r">' + num(c.weight_kg || 0) + '</td>' +
                    '<td class="r">' + num(c.volume_m3 || 0) + '</td>' +
                    '<td class="r">' + Math.round(c.share * 100,1) + '</td>' +
                    '<td class="r">' + money(c.amount) + '</td>' +
                    '</tr>'
                );
            });
            $tbody.append('<tr class="total">' +
                '<td colspan="5">Итого</td>' +
                '<td class="r">' + money(ovlAmt) + '</td>' +
                '</tr>');
        });
    }
    loadSplit();
});
