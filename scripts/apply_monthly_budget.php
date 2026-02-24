<?php

declare(strict_types=1);

$db = new PDO('sqlite:/var/www/firefly-iii/database/database.sqlite');
$db->beginTransaction();

$start = date('Y-m-01');
$end = date('Y-m-t');
$userId = 1;
$groupId = 1;
$currencyId = 9;

$items = [
    'Housing' => 9000,
    'Food' => 4500,
    'Transport' => 2200,
    'Utilities' => 1800,
    'Insurance' => 1200,
    'Health' => 700,
    'Work' => 600,
    'Leisure' => 2400,
    'Taxes' => 500,
    'Financial costs' => 800,
];

$insertBudget = $db->prepare('INSERT INTO budgets (created_at,updated_at,user_id,name,active,encrypted,"order",user_group_id) VALUES (datetime("now"),datetime("now"),:uid,:name,1,0,:ord,:gid)');
$selectBudget = $db->prepare('SELECT id FROM budgets WHERE user_id=:uid AND name=:name AND deleted_at IS NULL LIMIT 1');

$insertLimit = $db->prepare('INSERT INTO budget_limits (created_at,updated_at,budget_id,start_date,amount,end_date,transaction_currency_id,period,generated,native_amount) VALUES (datetime("now"),datetime("now"),:bid,:start,:amount,:end,:cur,:period,0,:native)');
$selectLimit = $db->prepare('SELECT COUNT(*) FROM budget_limits WHERE budget_id=:bid AND start_date=:start AND end_date=:end');

$order = 0;
foreach ($items as $name => $amount) {
    $selectBudget->execute([':uid' => $userId, ':name' => $name]);
    $budgetId = $selectBudget->fetchColumn();

    if (false === $budgetId) {
        $insertBudget->execute([
            ':uid' => $userId,
            ':name' => $name,
            ':ord' => $order++,
            ':gid' => $groupId,
        ]);
        $budgetId = (int) $db->lastInsertId();
    }

    $selectLimit->execute([':bid' => $budgetId, ':start' => $start, ':end' => $end]);
    if ((int) $selectLimit->fetchColumn() === 0) {
        $value = number_format((float) $amount, 2, '.', '');
        $insertLimit->execute([
            ':bid' => $budgetId,
            ':start' => $start,
            ':amount' => $value,
            ':end' => $end,
            ':cur' => $currencyId,
            ':period' => 'monthly',
            ':native' => $value,
        ]);
    }
}

$db->commit();

echo sprintf("Applied monthly NOK budgets for %s to %s\n", $start, $end);
