<?php
require __DIR__ . '/../lib/bootstrap.php';

$months = get_months();

page_header('Счета за месяц');
?>
<h1>Счета за месяц</h1>

<form id="filter" class="filter">
    <select name="period">
        <option value="">Не выбран</option>
        <?php foreach ($months as $m): ?>
            <option value="<?= h($m) ?>"><?= h($m) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<table class="grid" id="billing">
    <thead>
    <tr>
        <th>Клиент</th>
        <th class="r">Сумма сейчас</th>
        <th class="r">Сумма по новому правилу</th>
        <th class="r">Разница</th>
    </tr>
    </thead>
    <tbody></tbody>
</table>

<script src="js/billing.js"></script>
<?php page_footer();
