<?php

/**
 * Сформировать счета клиентов за месяц.
 *
 * Для каждого клиента берутся рейсы месяца (по дате отправления, кроме отменённых) и его доля в каждом из них.
 * Если счёт за месяц уже есть, его строки пересчитываются заново.
 */
function billing_run_period($period)
{
    $db = db();
    $created = 0;
    $updated = 0;

    $db->beginTransaction();
    foreach (get_clients() as $client) {
        $trips = $db->query("SELECT DISTINCT t.id FROM trips t
            JOIN cargo c ON c.trip_id = t.id
            WHERE c.client_id = {$client['id']}
              AND t.departure_date LIKE '{$period}%'
              AND t.status <> 'cancelled'
            ORDER BY t.departure_date")->fetchAll(PDO::FETCH_COLUMN);
        if (!$trips) {
            continue;
        }

        $invoice = $db->query("SELECT * FROM invoices WHERE client_id = {$client['id']} AND period = '{$period}'")->fetch();
        if ($invoice) {
            $invoice_id = $invoice['id'];
            $db->exec("DELETE FROM invoice_lines WHERE invoice_id = $invoice_id");
            $updated++;
        } else {
            $db->exec("INSERT INTO invoices (client_id, period, status, total, created_at)
                VALUES ({$client['id']}, '{$period}', 'draft', 0, datetime('now', 'localtime'))");
            $invoice_id = $db->lastInsertId();
            $created++;
        }

        $total = 0;
        foreach ($trips as $trip_id) {
            $shares = calc_share($trip_id);
            $amount = $shares[$client['id']]['amount'];
            $db->exec("INSERT INTO invoice_lines (invoice_id, trip_id, amount) VALUES ($invoice_id, $trip_id, $amount)");
            $total += $amount;
        }
        $db->exec("UPDATE invoices SET total = $total WHERE id = $invoice_id");
    }
    $db->commit();

    return array('created' => $created, 'updated' => $updated);
}

/**
 * Сформировать счета клиентов за месяц (распределение по объему, а не по весу)
 *
 * Для каждого клиента берутся рейсы месяца (по дате отправления, кроме отменённых) и его доля в каждом из них.
 * Если счёт за месяц уже есть, его строки пересчитываются заново.
 * Без параметра $execute выдаёт только, что должно получиться. В ином случае выполняет изменения в базе.
 */
function billing_period_by_volume($period,$execute = false)
{
    $db = db();
    $result = ['period' => $period,'clients' => []];
    $oldTotal = 0;
    $newTotal = 0;
    $newInvoiceID = -1; #будем вот так обозначать новые счета, которых ещё нет в БД
    $clients = get_clients();
    $numClients = count($clients);
    $tripsByClient = [];
    $sharesByTrip = [];
    $invoiceIDsByClient = [];
    $i = 0;
    foreach ($clients as $client) {
        $i++;
        $oldAmount = 0;
        $newAmount = 0;
        $tripsByClient[$client['id']] = $db->query("SELECT DISTINCT t.id FROM trips t
            JOIN cargo c ON c.trip_id = t.id
            WHERE c.client_id = {$client['id']}
              AND t.departure_date LIKE '{$period}%'
              AND t.status <> 'cancelled'
            ORDER BY t.departure_date")->fetchAll(PDO::FETCH_COLUMN);
        if (!$tripsByClient[$client['id']]) {
            continue;
        }

        $invoice = $db->query("SELECT * FROM invoices WHERE client_id = {$client['id']} AND period = '{$period}'")->fetch();
        if ($invoice) {
            $invoiceIDsByClient[$client['id']] = $invoice['id'];
        } else {
            $invoiceIDsByClient[$client['id']] = $newInvoiceID;
            $newInvoiceID--;
        }

        foreach ($tripsByClient[$client['id']] as $trip_id) {
            $sharesByTrip[$trip_id] = calc_share($trip_id,'by_volume');
            $amount = $sharesByTrip[$trip_id]['clients'][$client['id']]['amount'];
            #конечно, лучше бы сразу выдернуть все данные, но пока уж сделаем так, наглядности для
            if ($invoiceIDsByClient[$client['id']] > 0) { #если данные уже были в БД
                $invoiceLine = $db->query("SELECT amount FROM invoice_lines WHERE invoice_id = {$invoiceIDsByClient[$client['id']]} AND trip_id = {$trip_id}")->fetch();
                $oldAmount += $invoiceLine['amount'];
            }
            $newAmount += $amount;
        }
        $oldTotal += $oldAmount;
        $newTotal += $newAmount;
        
        #переформируем массив для отдачи
        $client['client_id']    = $client['id'];
        unset($client['id']);
        $client['invoice_id']   = $invoiceIDsByClient[$client['client_id']];
        $client['before']       = round($oldAmount,2);
        $client['after']        = round($newAmount,2);
        $client['diff']         = round($client['after'] - $client['before'],2);
        $result['clients'][]    = $client;
    }
    $result['total_before']     = round($oldTotal,2);
    $result['total_after']      = round($newTotal,2);
/*
**WARN** здесь МОГУТ быть отличия между total_before и total_after,
так как копейку, которая возникает или исчезает при округлении,
мы скидываем последнему клиенту при расчёте рейса.
Однако, стоимость самого рейса строго равна сумме его долей.
*/

    if ($execute) {
        $db->beginTransaction();
        foreach ($clients as $client) {
            $trips = $tripsByClient[$client['id']];
            if (!$trips)
                continue;
            if ($invoiceIDsByClient[$client['id']] > 0) {
                $invoice_id = $invoiceIDsByClient[$client['id']];
                $db->exec("DELETE FROM invoice_lines WHERE invoice_id = $invoice_id");
            } else {
                $db->exec("INSERT INTO invoices (client_id, period, status, total, created_at)
                    VALUES ({$client['id']}, '{$period}', 'draft', 0, datetime('now', 'localtime'))");
                $invoice_id = $db->lastInsertId();
            }
            $total = 0;
            foreach ($trips as $trip_id) {
                $shares = $sharesByTrip[$trip_id];
                $amount = round($shares['clients'][$client['id']]['amount'],2);
                $db->exec("INSERT INTO invoice_lines (invoice_id, trip_id, amount) VALUES ($invoice_id, $trip_id, $amount)");
                $total += $amount;
            }
            $total = round($total,2);
            $db->exec("UPDATE invoices SET total = $total WHERE id = $invoice_id");
        }
        $db->commit();
    }
    return $result;
}