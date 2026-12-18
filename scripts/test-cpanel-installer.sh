#!/usr/bin/env bash
set -euo pipefail

[[ ${CI:-} == true && ${DB_DATABASE:-} == hivadplay_v2_test && ${DB_HOST:-} == 127.0.0.1 ]]
[[ ! -e .env && ! -e .hivad-install-key && ! -e .hivad-install-state ]]
temp=$(mktemp -d)
server=
cleanup() {
  if [[ -n $server ]]; then kill "$server" 2>/dev/null || true; fi
  rm -f -- .env .hivad-install-key .hivad-install-state
  rm -r -- "$temp"
}
trap cleanup EXIT
cat > "$temp/router.php" <<'PHP'
<?php
$_SERVER['HTTPS'] = isset($_GET['plain']) ? 'off' : 'on';
return false;
PHP
php -S 127.0.0.1:8022 -t public "$temp/router.php" > "$temp/server.log" 2>&1 &
server=$!
url=http://127.0.0.1:8022/install.php
for i in {1..20}; do curl -sS -o /dev/null "$url" 2>/dev/null && break; sleep 1; done
[[ $(curl -sS -o /dev/null -w '%{http_code}' "$url") == 404 ]]

secret=$(php -r 'echo bin2hex(random_bytes(32));')
(umask 077; printf '%s\n' "$secret" > .hivad-install-key)
[[ $(curl -sS -o /dev/null -w '%{http_code}' "$url?plain=1") == 404 ]]
[[ $(curl -sS -o /dev/null -w '%{http_code}' --data 'install_key=wrong' "$url") == 403 ]]
[[ ! -e .env ]]
code=$(curl -sS -o "$temp/response" -w '%{http_code}' "$url" \
  --data-urlencode "install_key=$secret" --data-urlencode 'site=https://play.hivad-studio.ir' \
  --data-urlencode "db_host=$DB_HOST" --data-urlencode "db=$DB_DATABASE" \
  --data-urlencode "db_user=$DB_USERNAME" --data-urlencode "db_password=$DB_PASSWORD" \
  --data-urlencode 'sms_endpoint=https://example.com/sms' --data-urlencode 'sms_token=ci-example-token' \
  --data-urlencode 'admin=09120000900' \
  --data-urlencode 'name_1=کاربر اول' --data-urlencode 'mobile_1=09120000901' \
  --data-urlencode 'name_2=کاربر دوم' --data-urlencode 'mobile_2=09120000902' \
  --data-urlencode 'name_3=کاربر سوم' --data-urlencode 'mobile_3=09120000903' \
  --data-urlencode 'name_4=کاربر چهارم' --data-urlencode 'mobile_4=09120000904' \
  --data-urlencode 'name_5=کاربر پنجم' --data-urlencode 'mobile_5=09120000905')
[[ $code == 200 ]] || { cat "$temp/response"; exit 1; }
grep -Fq 'نصب کامل شد' "$temp/response"
[[ $(curl -sS -o /dev/null -w '%{http_code}' "$url") == 404 ]]
[[ ! -e .hivad-install-key && ! -e .hivad-install-state ]]
php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (App\Models\User::count() !== 6
    || App\Models\User::where('role', 'member')->where('membership_level', 1)->count() !== 5
    || App\Models\GameProject::where('title', 'ته جاده')->count() !== 1
    || App\Models\MembershipOrder::exists()
    || app(App\Services\OtpSender::class)->demo()) {
    exit(1);
}
PHP
echo 'Browser installer provisioned ordinary members and then disabled itself.'
