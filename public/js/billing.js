$(function () {
    var $tbody = $('#billing tbody');

    function load() {
        $.getJSON('api/billing_preview.php', $('#filter').serialize(), function(data) {
            fillTable(data);
            $tbody.append('<tr>' +
                '<td colspan="4"><button style="width:100%" id="submit" value="submit">Применить</button></td>' +
                '</tr>');
        });
    }

    function submit() {
        $.post('api/billing_apply.php', {period: $('#filter select[name="period"]').val()}, function(data) { fillTable(data); });
    }
    
    function fillTable(data) {
        $tbody.empty();
        if (!data.clients.length) {
            $tbody.append('<tr><td colspan="4" class="empty">Нет клиентов</td></tr>');
            return;
        }
        var ovlBefore = 0;
        var ovlAfter = 0;
        var ovlDiff = 0;
        $.each(data.clients, function (i, c) {
            ovlBefore += c.before;
            ovlAfter += c.after;
            ovlDiff += c.diff;
            $tbody.append(
                '<tr>' +
                '<td>' + esc(c.name) + '</a></td>' +
                '<td class="r">' + money(c.before) + '</td>' +
                '<td class="r">' + money(c.after) + '</td>' +
                '<td class="r">' + money(c.diff) + '</td>' +
                '</tr>'
            );
        });
        $tbody.append('<tr class="total">' +
            '<td>Итого</td>' +
            '<td class="r">' + money(ovlBefore) + '</td>' +
            '<td class="r">' + money(ovlAfter) + '</td>' +
            '<td class="r">' + money(ovlDiff) + '</td>' +
            '</tr>');
    }
    
    $('#filter select').on('change', load);
    $(document).on('click','#submit',function() {
        if (confirm('Применить изменения?')) {
            submit();
        }
    });
});
