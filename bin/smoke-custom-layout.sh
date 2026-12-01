#!/usr/bin/env bash
#
# Smoke the built plugin in WordPress with WP_CONTENT_DIR, WP_PLUGIN_DIR
# and uploads moved outside ABSPATH.
#
# Usage:
#   bin/smoke-custom-layout.sh <wordpress-docker-image> <built-plugin-dir> [wp-core-dir]
#
set -euo pipefail

IMAGE="${1:?image}"
BUILD="$(cd "${2:?built plugin dir}" && pwd)"
CORE="${3:-}"
WPCLI_PHAR="${WPCLI_PHAR:-$(dirname "$0")/wp-cli.phar}"

NAME="cokama-hc-layout-$$"
NET="${NAME}-net"
DB="${NAME}-db"
WP="${NAME}-wp"
WORK="$(mktemp -d)"
FAILS=0
SLUG="cokama-health-check"

pass() { echo "  PASS  $*"; }
fail() { echo "  FAIL  $*"; FAILS=$((FAILS + 1)); }

cleanup() {
	docker rm -f "$WP" "$DB" >/dev/null 2>&1 || true
	docker network rm "$NET" >/dev/null 2>&1 || true
	rm -rf "$WORK"
}
trap cleanup EXIT

wp() { docker exec -u www-data -w /var/www/html "$WP" php -d memory_limit=512M /usr/local/bin/wp "$@"; }

echo "== custom-layout $IMAGE"

docker network create "$NET" >/dev/null
docker run -d --name "$DB" --network "$NET" \
	-e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=wp mariadb:10.11 >/dev/null

docker create --name "$WP" --network "$NET" \
	-e WORDPRESS_DB_HOST="$DB" -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=root -e WORDPRESS_DB_NAME=wp \
	-e WORDPRESS_DEBUG=1 \
	-e WORDPRESS_CONFIG_EXTRA="define( 'WP_DEBUG_LOG', '/tmp/wp-debug.log' ); define( 'WP_DEBUG_DISPLAY', false ); define( 'WP_ENVIRONMENT_TYPE', 'production' ); define( 'AUTOMATIC_UPDATER_DISABLED', true ); define( 'WP_AUTO_UPDATE_CORE', false );" \
	"$IMAGE" >/dev/null
if [ -n "$CORE" ]; then
	docker cp "$CORE/." "$WP:/var/www/html/"
fi
docker start "$WP" >/dev/null
docker cp "$WPCLI_PHAR" "$WP:/usr/local/bin/wp"

for _ in $(seq 1 60); do
	if docker exec "$WP" test -f /var/www/html/wp-config.php && wp db check >/dev/null 2>&1; then
		break
	fi
	sleep 2
done
docker exec "$WP" chown -R www-data:www-data /var/www/html

PHPV="$(docker exec "$WP" php -r 'echo PHP_VERSION;')"
wp core install --url=http://localhost --title=Smoke --admin_user=smokeadmin --admin_password=smoke-pass-123 \
	--admin_email=smoke@example.com --skip-email >/dev/null
WPV="$(wp core version)"
echo "   WordPress $WPV, PHP $PHPV"

docker exec -i "$WP" bash -s <<'EOS'
set -euo pipefail
mkdir -p /var/www/content /var/www/plugins /var/www/uploads
cp -a /var/www/html/wp-content/. /var/www/content/
if [ -d /var/www/content/plugins ]; then
	find /var/www/content/plugins -mindepth 1 -maxdepth 1 -exec mv {} /var/www/plugins/ \;
	rm -rf /var/www/content/plugins
fi
mkdir -p /var/www/content/plugins
if [ -d /var/www/content/uploads ]; then
	find /var/www/content/uploads -mindepth 1 -maxdepth 1 -exec mv {} /var/www/uploads/ \; || true
	rm -rf /var/www/content/uploads
fi
mkdir -p /var/www/uploads /var/www/content/themes
dd if=/dev/zero of=/var/www/uploads/seed.bin bs=1048576 count=2 status=none
dd if=/dev/zero of=/var/www/plugins/seed.bin bs=1048576 count=2 status=none
dd if=/dev/zero of=/var/www/content/themes/seed.bin bs=1048576 count=2 status=none
printf 'SELECT 1;\n' > /var/www/html/backup.sql
printf 'SELECT 2;\n' > /var/www/content/dump.sql
chown -R www-data:www-data /var/www/content /var/www/plugins /var/www/uploads
EOS

wp config set WP_CONTENT_DIR /var/www/content --type=constant >/dev/null
wp config set WP_CONTENT_URL http://localhost/content --type=constant >/dev/null
wp config set WP_PLUGIN_DIR /var/www/plugins --type=constant >/dev/null
wp config set WP_PLUGIN_URL http://localhost/plugins --type=constant >/dev/null
wp option update upload_path /var/www/uploads >/dev/null
wp option update upload_url_path http://localhost/uploads >/dev/null

docker exec -i "$WP" bash -s <<'EOS'
set -euo pipefail
rm -rf /var/www/html/wp-content
cat > /etc/apache2/conf-available/custom-layout.conf <<'CONF'
Alias /content /var/www/content
Alias /plugins /var/www/plugins
Alias /uploads /var/www/uploads
<Directory /var/www/content>
	Options FollowSymLinks
	AllowOverride All
	Require all granted
</Directory>
<Directory /var/www/plugins>
	Options FollowSymLinks
	AllowOverride All
	Require all granted
</Directory>
<Directory /var/www/uploads>
	Options FollowSymLinks
	AllowOverride All
	Require all granted
</Directory>
CONF
a2enmod alias >/dev/null
a2enconf custom-layout >/dev/null
apache2ctl graceful >/dev/null 2>&1 || apachectl graceful >/dev/null 2>&1 || true
mkdir -p /var/www/content/themes /var/www/content/upgrade /var/www/plugins /var/www/uploads
dd if=/dev/zero of=/var/www/uploads/seed.bin bs=1048576 count=2 status=none
dd if=/dev/zero of=/var/www/plugins/seed.bin bs=1048576 count=2 status=none
dd if=/dev/zero of=/var/www/content/themes/seed.bin bs=1048576 count=2 status=none
chown -R www-data:www-data /var/www/content /var/www/plugins /var/www/uploads
EOS

( cd "$(dirname "$BUILD")" && python3 -m zipfile -c "$WORK/${SLUG}.zip" "$(basename "$BUILD")" )
docker cp "$WORK/${SLUG}.zip" "$WP:/tmp/${SLUG}.zip"
docker exec "$WP" php -r '
$zip = new ZipArchive();
if (true !== $zip->open("/tmp/'"$SLUG"'.zip")) { fwrite(STDERR, "zip open failed\n"); exit(1); }
$zip->extractTo("/var/www/plugins");
$zip->close();
'
docker exec "$WP" bash -c "mkdir -p /var/www/content/upgrade /var/www/content/upgrade-temp-backup /var/www/uploads /var/www/plugins && chown -R www-data:www-data /var/www/plugins /var/www/content /var/www/uploads"
if wp plugin activate "$SLUG" >/dev/null; then
	pass "installs and activates from zip"
else
	fail "install/activate"
fi

CONTENT_DIR="$(wp eval 'echo WP_CONTENT_DIR;')"
PLUGIN_DIR="$(wp eval 'echo WP_PLUGIN_DIR;')"
UPLOAD_DIR="$(wp eval 'echo wp_upload_dir()["basedir"];')"
THEME_DIR="$(wp eval 'echo get_theme_root();')"
if [ "$CONTENT_DIR" = "/var/www/content" ]; then pass "WP_CONTENT_DIR is /var/www/content"; else fail "WP_CONTENT_DIR=$CONTENT_DIR"; fi
if [ "$PLUGIN_DIR" = "/var/www/plugins" ]; then pass "WP_PLUGIN_DIR is /var/www/plugins"; else fail "WP_PLUGIN_DIR=$PLUGIN_DIR"; fi
if [ "$UPLOAD_DIR" = "/var/www/uploads" ]; then pass "uploads basedir is /var/www/uploads"; else fail "uploads=$UPLOAD_DIR"; fi
if [ "$THEME_DIR" = "/var/www/content/themes" ]; then pass "theme root is /var/www/content/themes"; else fail "themes=$THEME_DIR"; fi

docker exec -i "$WP" bash -s <<'EOS'
set -euo pipefail
rm -rf /var/www/html/wp-content
mkdir -p /var/www/uploads/2026 /var/www/plugins/cokama-seed /var/www/content/themes/cokama-seed /var/www/content/upgrade
printf '<?php\n/* Plugin Name: Cokama Seed */\n' > /var/www/plugins/cokama-seed/cokama-seed.php
printf '/* Theme Name: Cokama Seed */\n' > /var/www/content/themes/cokama-seed/style.css
php -r 'file_put_contents("/var/www/uploads/2026/cokama-seed.bin", str_repeat("U", 2097152));'
php -r 'file_put_contents("/var/www/plugins/cokama-seed/seed.bin", str_repeat("P", 2097152));'
php -r 'file_put_contents("/var/www/content/themes/cokama-seed/seed.bin", str_repeat("T", 2097152));'
chmod -R a+rX /var/www/content /var/www/plugins /var/www/uploads
chown -R www-data:www-data /var/www/content /var/www/plugins /var/www/uploads
ls -ld /var/www/content /var/www/plugins /var/www/uploads /var/www/content/themes
ls -l /var/www/uploads/2026/cokama-seed.bin /var/www/plugins/cokama-seed/seed.bin /var/www/content/themes/cokama-seed/seed.bin
apache2ctl graceful >/dev/null 2>&1 || apachectl graceful >/dev/null 2>&1 || true
EOS
echo "   core VERSION: $(wp eval 'echo Cokama\HealthCheck\Vendor\Cokama\Core\Core::VERSION;')"
echo "   seed sizes: $(wp eval 'foreach (array("/var/www/uploads/2026/cokama-seed.bin","/var/www/plugins/cokama-seed/seed.bin","/var/www/content/themes/cokama-seed/seed.bin") as $f) { echo $f, "=", @filesize($f), " "; }')"
echo "   outermost roots: $(wp eval 'echo implode(" ", Cokama\HealthCheck\Vendor\Cokama\Core\Filesystem\SizeScanner::outermost_allowed_roots());')"

IP="$(docker inspect -f "{{(index .NetworkSettings.Networks \"$NET\").IPAddress}}" "$WP")"
C=(curl -sS --resolve "localhost:80:$IP" -b "$WORK/jar" -c "$WORK/jar")
docker exec "$WP" rm -f /var/www/html/.maintenance
wp option delete auto_updater.lock >/dev/null 2>&1 || true
for _ in $(seq 1 30); do
	if [ "$("${C[@]}" -o /dev/null -w '%{http_code}' http://localhost/wp-login.php || true)" = "200" ]; then
		break
	fi
	sleep 1
done
"${C[@]}" -o /dev/null http://localhost/wp-login.php
"${C[@]}" -o /dev/null -d "log=smokeadmin&pwd=smoke-pass-123&testcookie=1&rememberme=forever&wp-submit=Log+In&redirect_to=http%3A%2F%2Flocalhost%2Fwp-admin%2F" http://localhost/wp-login.php
dash="$("${C[@]}" -o /dev/null -w '%{http_code}' -L http://localhost/wp-admin/)"
if [ "$dash" = "200" ]; then pass "wp-admin dashboard HTTP 200"; else fail "wp-admin dashboard HTTP $dash"; fi

docker exec -i "$WP" bash -s <<'EOS'
set -euo pipefail
rm -rf /var/www/html/wp-content
mkdir -p /var/www/content/mu-plugins
cat > /var/www/content/mu-plugins/cokama-layout-check.php <<'PHP'
<?php
/**
 * Plugin Name: Cokama layout check
 */
add_action(
	'admin_init',
	static function () {
		$lines   = array();
		$lines[] = 'open_basedir=' . (string) ini_get( 'open_basedir' );
		foreach ( array( '/var/www/content', '/var/www/plugins', '/var/www/uploads', '/var/www/html' ) as $p ) {
			$lines[] = $p . ' dir=' . ( is_dir( $p ) ? '1' : '0' ) . ' read=' . ( is_readable( $p ) ? '1' : '0' );
		}
		foreach ( array(
			'/var/www/uploads/2026/cokama-seed.bin',
			'/var/www/plugins/cokama-seed/seed.bin',
			'/var/www/content/themes/cokama-seed/seed.bin',
		) as $f ) {
			$sz      = is_file( $f ) ? (int) filesize( $f ) : -1;
			$lines[] = $f . ' size=' . $sz;
		}
		file_put_contents( '/tmp/cokama-layout-check.txt', implode( "\n", $lines ) );
	}
);
PHP
chown -R www-data:www-data /var/www/content/mu-plugins
EOS

code="$("${C[@]}" -o "$WORK/page.html" -w '%{http_code}' 'http://localhost/wp-admin/admin.php?page=cokama-health-check')"
if [ "$code" = "200" ] && grep -q "Health Check" "$WORK/page.html"; then
	pass "renders health check screen"
else
	fail "admin screen (HTTP $code)"
fi
echo "   apache layout: $(docker exec "$WP" sh -c 'cat /tmp/cokama-layout-check.txt 2>/dev/null || echo missing' | tr '\n' ' | ')"
docker exec "$WP" rm -rf /var/www/html/wp-content
docker exec "$WP" mkdir -p /var/www/uploads/2026 /var/www/plugins/cokama-seed /var/www/content/themes/cokama-seed
docker exec "$WP" chmod 0777 /var/www/content /var/www/plugins /var/www/uploads /var/www/uploads/2026 /var/www/plugins/cokama-seed /var/www/content/themes /var/www/content/themes/cokama-seed
docker exec "$WP" chown -R www-data:www-data /var/www/content /var/www/plugins /var/www/uploads
docker exec "$WP" php -r 'file_put_contents("/var/www/uploads/2026/cokama-seed.bin", str_repeat("U", 2097152)); file_put_contents("/var/www/plugins/cokama-seed/seed.bin", str_repeat("P", 2097152)); file_put_contents("/var/www/content/themes/cokama-seed/seed.bin", str_repeat("T", 2097152));'
docker exec "$WP" chown www-data:www-data /var/www/uploads/2026/cokama-seed.bin /var/www/plugins/cokama-seed/seed.bin /var/www/content/themes/cokama-seed/seed.bin
docker exec "$WP" chmod 0666 /var/www/uploads/2026/cokama-seed.bin /var/www/plugins/cokama-seed/seed.bin /var/www/content/themes/cokama-seed/seed.bin
echo "   seed ls (root):"
docker exec "$WP" ls -ld /var/www/content /var/www/plugins /var/www/uploads
docker exec "$WP" ls -l /var/www/uploads/2026/cokama-seed.bin /var/www/plugins/cokama-seed/seed.bin /var/www/content/themes/cokama-seed/seed.bin
echo "   www-data ls:"
docker exec -u www-data "$WP" ls -l /var/www/uploads/2026/cokama-seed.bin /var/www/plugins/cokama-seed/seed.bin /var/www/content/themes/cokama-seed/seed.bin
echo "   www-data stat: $(wp eval 'foreach (array("/var/www/uploads","/var/www/content","/var/www/plugins","/var/www/uploads/2026/cokama-seed.bin","/var/www/plugins/cokama-seed/seed.bin","/var/www/content/themes/cokama-seed/seed.bin") as $p) { echo $p, " dir=", is_dir($p)?"1":"0", " file=", is_file($p)?"1":"0", " read=", is_readable($p)?"1":"0", " size=", (is_file($p)?(int)filesize($p):-1), " perms=", (file_exists($p)?substr(sprintf("%o",fileperms($p)),-4):"-"), "; "; }')"
for seed in /var/www/uploads/2026/cokama-seed.bin /var/www/plugins/cokama-seed/seed.bin /var/www/content/themes/cokama-seed/seed.bin; do
	if docker exec "$WP" test -f "$seed"; then
		pass "seed exists $seed"
	else
		fail "seed missing $seed"
	fi
done

python3 - "$WORK/page.html" "$WORK/nonces.txt" <<'PY'
import re, sys
html = open(sys.argv[1], encoding='utf-8', errors='replace').read()
jobs = re.search(r'"jobsNonce":"([^"]+)"', html)
checks = re.search(r'"checksNonce":"([^"]+)"', html)
open(sys.argv[2], 'w').write(
	(jobs.group(1) if jobs else '') + '\n' + (checks.group(1) if checks else '') + '\n'
)
PY
JOBS_NONCE="$(sed -n '1p' "$WORK/nonces.txt")"
CHECKS_NONCE="$(sed -n '2p' "$WORK/nonces.txt")"
if [ -n "$JOBS_NONCE" ] && [ -n "$CHECKS_NONCE" ]; then
	pass "extracted AJAX nonces"
else
	fail "missing nonces"
fi

ajax() {
	local out="$1"
	shift
	"${C[@]}" -o "$out" -w '%{http_code}' -X POST "$@" "http://localhost/wp-admin/admin-ajax.php"
}

if [ -n "$JOBS_NONCE" ]; then
	start_code="$(ajax "$WORK/start.json" --data-urlencode "action=cokama_hc_job_start" --data-urlencode "nonce=$JOBS_NONCE" --data-urlencode "job_id=size_scanner")"
	if [ "$start_code" = "200" ]; then pass "size_scanner start HTTP 200"; else fail "size_scanner start HTTP $start_code"; fi
	echo "   start.json: $(head -c 500 "$WORK/start.json")"
	echo "   job extra_roots: $(wp eval 'echo implode(" ", (array) ( get_option("cokama_hc_job_size_scanner")["extra_roots"] ?? array() ) );')"
	done_scan=0
	for _ in $(seq 1 400); do
		step_code="$(ajax "$WORK/step.json" --data-urlencode "action=cokama_hc_job_step" --data-urlencode "nonce=$JOBS_NONCE" --data-urlencode "job_id=size_scanner")"
		if python3 - "$WORK/step.json" <<'PY'
import json, sys
try:
	data = json.load(open(sys.argv[1], encoding='utf-8'))
except Exception:
	sys.exit(2)
sys.exit(0 if data.get('success') and (data.get('data') or {}).get('done') else 1)
PY
		then
			done_scan=1
			break
		fi
		if [ "$step_code" != "200" ]; then
			fail "size_scanner step HTTP $step_code"
			break
		fi
	done
	if [ "$done_scan" = "1" ]; then pass "size_scanner finished"; else fail "size_scanner did not finish"; fi

	save_code="$(ajax "$WORK/summary.json" --data-urlencode "action=cokama_hc_save_disk_summary" --data-urlencode "nonce=$JOBS_NONCE")"
	echo "   disk summary HTTP $save_code"
	python3 - "$WORK/summary.json" <<'PY' || fail "disk summary assertions"
import json, sys
raw = open(sys.argv[1], encoding='utf-8').read()
print('   disk summary JSON:', raw[:2000])
data = json.loads(raw)
if not data.get('success'):
	print('   FAIL not success')
	sys.exit(1)
summary = data.get('data') or {}
b = summary.get('breakdown') or {}
total = int(summary.get('total_bytes') or 0)
uploads = int(b.get('uploads') or 0)
plugins = int(b.get('plugins') or 0)
themes = int(b.get('themes') or 0)
content = int(b.get('content') or 0)
outside = int(b.get('outside') or 0)
print('   breakdown uploads=%s plugins=%s themes=%s content=%s outside=%s total=%s' % (
	uploads, plugins, themes, content, outside, total
))
print('   unreadable:', summary.get('unreadable') or [])
print('   tree children:', [
	(n.get('path'), n.get('bytes')) for n in (summary.get('top_folders') or [])[:8]
])
ok = True
if uploads < 2 * 1048576:
	print('   FAIL uploads not found at custom path')
	ok = False
if plugins < 2 * 1048576:
	print('   FAIL plugins not found at custom path')
	ok = False
if themes < 2 * 1048576:
	print('   FAIL themes not found at custom path')
	ok = False
accounted = content + uploads + plugins + outside
if accounted != total:
	print('   FAIL double-count check: content+uploads+plugins+outside=%s total=%s' % (accounted, total))
	ok = False
if not ok:
	sys.exit(1)
print('   PASS disk summary locations and no double count')
PY
	if [ "$save_code" = "200" ]; then pass "save_disk_summary HTTP 200"; else fail "save_disk_summary HTTP $save_code"; fi
fi

if [ -n "$CHECKS_NONCE" ]; then
	dw_code="$(ajax "$WORK/dead.json" --data-urlencode "action=cokama_hc_run_check" --data-urlencode "nonce=$CHECKS_NONCE" --data-urlencode "check_id=dead_weight_web_root")"
	python3 - "$WORK/dead.json" <<'PY' || fail "dead-weight check"
import json, sys
raw = open(sys.argv[1], encoding='utf-8').read()
print('   dead-weight JSON:', raw[:1500])
data = json.loads(raw)
if not data.get('success'):
	sys.exit(1)
print('   PASS dead_weight_web_root AJAX success')
PY
	if [ "$dw_code" = "200" ]; then pass "dead_weight_web_root HTTP 200"; else fail "dead_weight_web_root HTTP $dw_code"; fi
fi

docker exec "$WP" sh -c 'cat /tmp/wp-debug.log 2>/dev/null || true' > "$WORK/debug.log"
if grep -E 'cokama-health-check|cokama_hc' "$WORK/debug.log" > "$WORK/ours.log"; then
	fail "PHP notices from this plugin:"
	head -20 "$WORK/ours.log"
else
	pass "no PHP notices from this plugin"
fi

echo "   Result: $FAILS failure(s)"
exit "$FAILS"
