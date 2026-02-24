<?php

declare(strict_types=1);

$db = new PDO('sqlite:/var/www/firefly-iii/database/database.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->beginTransaction();

$userId = 1;
$userGroupId = 1;
$groupTitle = 'Starter Automation (Norway)';

$findGroup = $db->prepare('SELECT id FROM rule_groups WHERE user_id=:uid AND title=:title AND deleted_at IS NULL LIMIT 1');
$insertGroup = $db->prepare('INSERT INTO rule_groups (created_at,updated_at,user_id,title,description,"order",active,stop_processing,user_group_id) VALUES (datetime("now"),datetime("now"),:uid,:title,:description,0,1,0,:gid)');

$findGroup->execute([':uid' => $userId, ':title' => $groupTitle]);
$groupId = $findGroup->fetchColumn();
if (false === $groupId) {
    $insertGroup->execute([
        ':uid' => $userId,
        ':title' => $groupTitle,
        ':description' => 'Auto-categorization starter rules for Norwegian transactions',
        ':gid' => $userGroupId,
    ]);
    $groupId = (int) $db->lastInsertId();
} else {
    $groupId = (int) $groupId;
}

$rules = [
    [
        'title' => 'Groceries - NorgesGruppen',
        'description' => 'Classify MENY/KIWI/SPAR/JOKER as Food essential',
        'triggers' => [
            ['description_contains', 'MENY'],
            ['description_contains', 'KIWI'],
            ['description_contains', 'SPAR'],
            ['description_contains', 'JOKER'],
        ],
        'actions' => [
            ['set_category', 'Food'],
            ['add_tag', 'essential'],
        ],
    ],
    [
        'title' => 'Groceries - Coop and Rema',
        'description' => 'Classify COOP/EXTRA/OBS/REMA 1000 as Food essential',
        'triggers' => [
            ['description_contains', 'COOP'],
            ['description_contains', 'EXTRA'],
            ['description_contains', 'OBS'],
            ['description_contains', 'REMA 1000'],
        ],
        'actions' => [
            ['set_category', 'Food'],
            ['add_tag', 'essential'],
        ],
    ],
    [
        'title' => 'Housing recurring',
        'description' => 'Classify housing/rent related transactions',
        'triggers' => [
            ['description_contains', 'HUSLEIE'],
            ['description_contains', 'RENT'],
            ['description_contains', 'BORETTSLAG'],
            ['description_contains', 'FELLESKOST'],
            ['description_contains', 'MORTGAGE'],
        ],
        'actions' => [
            ['set_category', 'Housing'],
            ['add_tag', 'recurring'],
        ],
    ],
    [
        'title' => 'Utilities and telecom',
        'description' => 'Classify utilities and telecom as Housing recurring essential',
        'triggers' => [
            ['description_contains', 'FJORDKRAFT'],
            ['description_contains', 'FORTUM'],
            ['description_contains', 'HAFSLUND'],
            ['description_contains', 'TELIA'],
            ['description_contains', 'TELENOR'],
            ['description_contains', 'ICE'],
        ],
        'actions' => [
            ['set_category', 'Housing'],
            ['add_tag', 'recurring'],
            ['add_tag', 'essential'],
        ],
    ],
    [
        'title' => 'Transport - public transit and tolls',
        'description' => 'Classify RUTER/VY/AUTOPASS etc as Transport essential',
        'triggers' => [
            ['description_contains', 'RUTER'],
            ['description_contains', 'VY'],
            ['description_contains', 'NOR-WAY'],
            ['description_contains', 'FLYTOGET'],
            ['description_contains', 'AUTOPASS'],
        ],
        'actions' => [
            ['set_category', 'Transport'],
            ['add_tag', 'essential'],
        ],
    ],
    [
        'title' => 'Transport - fuel and EV charging',
        'description' => 'Classify fuel and charging vendors as Transport',
        'triggers' => [
            ['description_contains', 'CIRCLE K'],
            ['description_contains', 'ESSO'],
            ['description_contains', 'SHELL'],
            ['description_contains', 'YX'],
            ['description_contains', 'TESLA SUPERCHARGER'],
            ['description_contains', 'MONTA'],
        ],
        'actions' => [
            ['set_category', 'Transport'],
        ],
    ],
    [
        'title' => 'Health and pharmacy',
        'description' => 'Classify pharmacies and healthcare providers',
        'triggers' => [
            ['description_contains', 'APOTEK 1'],
            ['description_contains', 'VITUSAPOTEK'],
            ['description_contains', 'BOOTS APOTEK'],
            ['description_contains', 'LEGE'],
            ['description_contains', 'HELFO'],
        ],
        'actions' => [
            ['set_category', 'Health'],
            ['add_tag', 'essential'],
        ],
    ],
    [
        'title' => 'Salary and employer income',
        'description' => 'Classify salary deposits and normalize source account',
        'triggers' => [
            ['transaction_type', 'deposit'],
            ['description_contains', 'LØNN'],
            ['description_contains', 'LONN'],
            ['description_contains', '[EMPLOYER_NAME]'],
        ],
        'actions' => [
            ['set_category', 'Financial income'],
            ['set_source_account', 'Salary'],
            ['add_tag', 'recurring'],
        ],
    ],
    [
        'title' => 'Government transfers and refunds',
        'description' => 'Classify NAV/Skatteetaten refunds as Financial income',
        'triggers' => [
            ['description_contains', 'NAV'],
            ['description_contains', 'SKATTEETATEN'],
            ['description_contains', 'TILBAKEBETALING'],
            ['description_contains', 'REFUSJON'],
        ],
        'actions' => [
            ['set_category', 'Financial income'],
            ['add_tag', 'tax-relevant'],
        ],
    ],
    [
        'title' => 'Bank fees and interest costs',
        'description' => 'Classify fees/interest as Financial costs recurring tax-relevant',
        'triggers' => [
            ['description_contains', 'GEBYR'],
            ['description_contains', 'TERMINGEBYR'],
            ['description_contains', 'RENTE'],
            ['description_contains', 'KORTGEBYR'],
            ['description_contains', 'OVERTR'],
        ],
        'actions' => [
            ['set_category', 'Financial costs'],
            ['add_tag', 'recurring'],
            ['add_tag', 'tax-relevant'],
        ],
    ],
];

$findRule = $db->prepare('SELECT id FROM rules WHERE user_id=:uid AND rule_group_id=:gid AND title=:title AND deleted_at IS NULL LIMIT 1');
$insertRule = $db->prepare('INSERT INTO rules (created_at,updated_at,user_id,rule_group_id,title,description,"order",active,stop_processing,strict,user_group_id) VALUES (datetime("now"),datetime("now"),:uid,:rgid,:title,:description,:ord,1,1,0,:ugid)');
$updateRule = $db->prepare('UPDATE rules SET updated_at=datetime("now"), description=:description, "order"=:ord, active=1, stop_processing=1, strict=0 WHERE id=:id');
$deleteTriggers = $db->prepare('DELETE FROM rule_triggers WHERE rule_id=:rid');
$deleteActions = $db->prepare('DELETE FROM rule_actions WHERE rule_id=:rid');
$insertTrigger = $db->prepare('INSERT INTO rule_triggers (created_at,updated_at,rule_id,trigger_type,trigger_value,"order",active,stop_processing) VALUES (datetime("now"),datetime("now"),:rid,:type,:value,:ord,1,0)');
$insertAction = $db->prepare('INSERT INTO rule_actions (created_at,updated_at,rule_id,action_type,action_value,"order",active,stop_processing) VALUES (datetime("now"),datetime("now"),:rid,:type,:value,:ord,1,0)');

$order = 1;
$created = 0;
$updated = 0;

foreach ($rules as $rule) {
    $findRule->execute([':uid' => $userId, ':gid' => $groupId, ':title' => $rule['title']]);
    $ruleId = $findRule->fetchColumn();

    if (false === $ruleId) {
        $insertRule->execute([
            ':uid' => $userId,
            ':rgid' => $groupId,
            ':title' => $rule['title'],
            ':description' => $rule['description'],
            ':ord' => $order,
            ':ugid' => $userGroupId,
        ]);
        $ruleId = (int) $db->lastInsertId();
        $created++;
    } else {
        $ruleId = (int) $ruleId;
        $updateRule->execute([
            ':id' => $ruleId,
            ':description' => $rule['description'],
            ':ord' => $order,
        ]);
        $deleteTriggers->execute([':rid' => $ruleId]);
        $deleteActions->execute([':rid' => $ruleId]);
        $updated++;
    }

    $triggerOrder = 1;
    foreach ($rule['triggers'] as [$type, $value]) {
        $insertTrigger->execute([
            ':rid' => $ruleId,
            ':type' => $type,
            ':value' => $value,
            ':ord' => $triggerOrder++,
        ]);
    }

    $actionOrder = 1;
    foreach ($rule['actions'] as [$type, $value]) {
        $insertAction->execute([
            ':rid' => $ruleId,
            ':type' => $type,
            ':value' => $value,
            ':ord' => $actionOrder++,
        ]);
    }

    $order++;
}

$db->commit();

echo sprintf("Starter rules applied. Created: %d, Updated: %d, Total target: %d\n", $created, $updated, count($rules));
