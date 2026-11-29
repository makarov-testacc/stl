<?php
require __DIR__ . '/../../lib/bootstrap.php';

$trip = (int)$_GET['trip_id'];
$result = calc_share($trip,'by_volume');
if ($result === false) {
    http_response_code(404);
    die('Рейс не найден');
}

#малость переформируем массив перед выдачей, раз так от нас хотят
$result['clients_array'] = [];
foreach ($result['clients'] as $client => $data) {
    $result['clients_array'][] = $data;
}
$result['clients'] = $result['clients_array'];
unset($result['clients_array']);

json_out($result);
