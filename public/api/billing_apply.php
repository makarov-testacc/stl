<?php
require __DIR__ . '/../../lib/bootstrap.php';

$period = isset($_POST['period']) ? $_POST['period'] : '';
if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
    die('Неверный месяц');
}

$result = billing_period_by_volume($period,'execute');
json_out($result);
