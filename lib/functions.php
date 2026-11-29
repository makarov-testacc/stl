<?php

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function money($x)
{
    return number_format((float)$x, 2, ',', ' ');
}

function num($x, $decimals = 0)
{
    return number_format((float)$x, $decimals, ',', ' ');
}

function get_clients()
{
    return db()->query("SELECT * FROM clients ORDER BY name")->fetchAll();
}

function trip_status_name($status)
{
    $names = array(
        'planned' => 'Запланирован',
        'shipped' => 'В пути',
        'delivered' => 'Доставлен',
        'cancelled' => 'Отменён',
    );
    return isset($names[$status]) ? $names[$status] : $status;
}

function invoice_status_name($status)
{
    $names = array(
        'draft' => 'Черновик',
        'sent' => 'Отправлен',
    );
    return isset($names[$status]) ? $names[$status] : $status;
}

function format_dt($dt)
{
    if (!$dt) {
        return '';
    }
    return date('d.m.Y H:i', strtotime($dt));
}

function json_out($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function page_header($title)
{
    $menu = array(
        'index.php' => 'Рейсы',
        'invoices.php' => 'Счета',
        'load_report.php' => 'Загрузка машин',
        'billing.php' => 'Счета за месяц',
    );
    $current = basename($_SERVER['SCRIPT_NAME']);

    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8">';
    echo '<title>' . h($title) . '</title>';
    echo '<link rel="stylesheet" href="css/app.css">';
    echo '<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>';
    echo '<script src="js/app.js"></script>';
    echo '</head><body>';
    echo '<div class="top"><span class="logo">Рейсы и счета</span>';
    foreach ($menu as $url => $name) {
        echo '<a href="' . $url . '"' . ($url == $current ? ' class="active"' : '') . '>' . h($name) . '</a>';
    }
    echo '</div><div class="page">';
}

function page_footer()
{
    echo '</div></body></html>';
}

/**
 * Доли клиентов в стоимости рейса.
 *
 * Стоимость рейса делится между клиентами пропорционально весу их груза.
 * Если задан $by_volume, то по объёму
 * Возвращает [client_id => [name, weight_kg, volume_m3, share, amount]] (если $by_volume = false)
 * или массив [client_id,name,weight_kg,volume_m3,share,amount] в ином случае
 * false если рейс не найден
 * share: доля от 0 до 1.
 */
function calc_share($trip_id,$by_volume = false)
{
    $trip_id = (int)$trip_id;
    $trip = db()->query("SELECT cost, id AS trip_id, number FROM trips WHERE id = $trip_id")->fetch();
    if (!$trip) {
        return false;
    }
    $rows = db()->query("SELECT c.client_id, cl.name, SUM(c.weight_kg) AS weight_kg, COUNT(c.id) AS cargo_count, SUM(IFNULL(c.volume_m3,0)) AS volume_m3
        FROM cargo c
        JOIN clients cl ON cl.id = c.client_id
        WHERE c.trip_id = $trip_id
        GROUP BY c.client_id, cl.name")->fetchAll();

    $total = 0;
    $calcField = $by_volume ? 'volume_m3' : 'weight_kg';
    foreach ($rows as $row) {
        $total += $row[$calcField];
    }

    $numRows = count($rows);
    $i = 0;
    if ($by_volume) {
        $result = $trip;
        $result['clients'] = [];
    } else {
        $result = array();
    }
    $totalDone = 0;
    $totalCostDone = 0;
    foreach ($rows as $row) {
        $i++;
        if ($i == $numRows) { #последний будем считать, отнимая от общей суммы то, что уже распределено по остальным, чтобы не было проблем с округлением и лишними копейками
            $share = $total > 0 ? ($total - $totalDone) / $total : 0;
            $amt = ($trip['cost'] - $totalCostDone);
        } else {
            $share = $total > 0 ? $row[$calcField] / $total : 0;
            $amt = round($trip['cost'] * $share, 2);
        }
        $totalDone += $row[$calcField];
        $totalCostDone += $amt;
        if ($by_volume) {
            $result['clients'][$row['client_id']] = array(
                'client_id' => $row['client_id'],
                'name' => $row['name'],
                'weight_kg' => $row['weight_kg'],
                'volume_m3' => $row['volume_m3'],
                'cargo_count' => $row['cargo_count'],
                'share' => $share,
                'amount' => $amt,
            );            
        } else {
            $result[$row['client_id']] = array(
                'name' => $row['name'],
                'weight_kg' => $row['weight_kg'],
                'volume_m3' => $row['volume_m3'],
                'share' => $share,
                'amount' => $amt,
            );            
        }
    }

    return $result;
}

/*
 * Функция получения доступных к выбору периодов (месяцев) для разного рода отчётов
 */
function get_months() {
    return db()->query("SELECT DISTINCT substr(departure_date, 1, 7) FROM trips ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);
}