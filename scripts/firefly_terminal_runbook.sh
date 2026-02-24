#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "== Firefly Terminal Runbook =="
echo "Repo: $PWD"
echo

echo "[1/8] HTTP health check"
curl -I -s http://127.0.0.1:8080/register | head -n 8 || true
echo

echo "[2/8] Migration status (first 30 lines)"
php artisan migrate:status | sed -n '1,30p'
echo

echo "[3/8] Core DB counters"
php -r '$db=new PDO("sqlite:/var/www/firefly-iii/database/database.sqlite");echo "users=".$db->query("SELECT COUNT(*) FROM users")->fetchColumn().PHP_EOL;echo "accounts=".$db->query("SELECT COUNT(*) FROM accounts")->fetchColumn().PHP_EOL;echo "transactions=".$db->query("SELECT COUNT(*) FROM transactions")->fetchColumn().PHP_EOL;echo "categories=".$db->query("SELECT COUNT(*) FROM categories")->fetchColumn().PHP_EOL;echo "tags=".$db->query("SELECT COUNT(*) FROM tags")->fetchColumn().PHP_EOL;echo "rules=".$db->query("SELECT COUNT(*) FROM rules")->fetchColumn().PHP_EOL;'
echo

echo "[4/8] Currency defaults"
php -r '$db=new PDO("sqlite:/var/www/firefly-iii/database/database.sqlite");$q=$db->query("SELECT id,code,enabled FROM transaction_currencies WHERE id IN (1,9) ORDER BY id");foreach($q as $r){echo json_encode($r).PHP_EOL;}echo "group_default=".$db->query("SELECT transaction_currency_id FROM transaction_currency_user_group WHERE user_group_id=1 AND group_default=1")->fetchColumn().PHP_EOL;'
echo

echo "[5/8] Locale capability"
php -r 'echo "nb_NO=";var_dump(setlocale(LC_MONETARY,["nb_NO.utf8","nb_NO.UTF-8"]));echo "en_US=";var_dump(setlocale(LC_MONETARY,["en_US.utf8","en_US.UTF-8"]));'
echo

echo "[6/8] Cache clear"
php artisan cache:clear >/dev/null
php artisan config:clear >/dev/null
echo "cache/config cleared"
echo

echo "[7/8] Integrity report"
php artisan firefly-iii:report-integrity | sed -n '1,120p'
echo

echo "[8/8] Security alerts check"
php artisan firefly-iii:verify-security-alerts || true
echo

echo "Runbook complete."
