#!/usr/bin/env bash

# Диагностика нативного Ubuntu-хоста для bydesign.
# Только чтение: ничего не устанавливает, не запускает и не меняет.
#
# Запуск (обычно от root, чтобы были доступны nginx -t, ufw и проверки www-data):
#   sudo APP_DIR=/var/www/bydesign.su bash deploy/check-host.sh
#
# Либо из каталога проекта:
#   sudo bash deploy/check-host.sh

set -u -o pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
APP_DIR="$(readlink -f "$APP_DIR" 2>/dev/null || printf '%s' "$APP_DIR")"

if [[ "${1:-}" == "--help" || "${1:-}" == "-h" ]]; then
    cat <<'HELP'
Проверка Ubuntu-хоста для нативного развёртывания bydesign.

Использование:
  sudo APP_DIR=/var/www/bydesign.su bash deploy/check-host.sh

Скрипт проверяет:
  - ОС, место на диске, память;
  - nginx, PHP CLI/FPM и расширения, Composer;
  - MySQL/MariaDB, FFmpeg/ffprobe;
  - конфиг nginx, HTTPS/сертификаты, firewall;
  - файлы проекта, .env, права www-data;
  - приложение, БД и медиа через deploy/check-app.php.

Скрипт ничего не устанавливает и не меняет.
HELP
    exit 0
fi

if [[ -t 1 ]]; then
    C_RESET=$'\033[0m'
    C_GREEN=$'\033[32m'
    C_YELLOW=$'\033[33m'
    C_RED=$'\033[31m'
    C_CYAN=$'\033[36m'
else
    C_RESET=''
    C_GREEN=''
    C_YELLOW=''
    C_RED=''
    C_CYAN=''
fi

PASS=0
WARN=0
FAIL=0

ok() {
    PASS=$((PASS + 1))
    printf '%s[ OK ]%s %s\n' "$C_GREEN" "$C_RESET" "$*"
}

warn() {
    WARN=$((WARN + 1))
    printf '%s[WARN]%s %s\n' "$C_YELLOW" "$C_RESET" "$*"
}

bad() {
    FAIL=$((FAIL + 1))
    printf '%s[FAIL]%s %s\n' "$C_RED" "$C_RESET" "$*"
}

info() {
    printf '%s[INFO]%s %s\n' "$C_CYAN" "$C_RESET" "$*"
}

section() {
    printf '\n%s== %s ==%s\n' "$C_CYAN" "$*" "$C_RESET"
}

have_cmd() {
    command -v "$1" >/dev/null 2>&1
}

have_pkg() {
    dpkg-query -W -f='${Status}' "$1" 2>/dev/null | grep -q 'install ok installed'
}

service_active() {
    have_cmd systemctl && systemctl is-active --quiet "$1" 2>/dev/null
}

numfmt_bytes() {
    numfmt --from=iec "$1" 2>/dev/null || printf '0'
}

ini_value() {
    printf '%s\n' "$1" | awk -F' => ' -v key="$2" '$1 == key { print $2; exit }'
}

check_php_modules() {
    local label="$1"
    local modules="$2"

    for ext in pdo_mysql gd intl zip mbstring fileinfo; do
        if printf '%s\n' "$modules" | grep -qi "^${ext}$"; then
            ok "${label}: расширение ${ext}"
        else
            bad "${label}: нет расширения ${ext}"
        fi
    done

    if printf '%s\n' "$modules" | grep -qi 'opcache'; then
        ok "${label}: opcache"
    else
        bad "${label}: нет opcache"
    fi
}

check_php_ini() {
    local label="$1"
    local php_info="$2"
    local upload post max_exec memory max_input display expose opcache
    local upload_bytes post_bytes memory_bytes

    upload="$(ini_value "$php_info" upload_max_filesize)"
    post="$(ini_value "$php_info" post_max_size)"
    max_exec="$(ini_value "$php_info" max_execution_time)"
    memory="$(ini_value "$php_info" memory_limit)"
    max_input="$(ini_value "$php_info" max_input_time)"
    display="$(ini_value "$php_info" display_errors)"
    expose="$(ini_value "$php_info" expose_php)"
    opcache="$(ini_value "$php_info" opcache.enable)"

    upload_bytes="$(numfmt_bytes "${upload:-0}")"
    post_bytes="$(numfmt_bytes "${post:-0}")"
    memory_bytes="$(numfmt_bytes "${memory:-0}")"

    if [[ "$upload_bytes" =~ ^[0-9]+$ ]] && (( upload_bytes >= 536870912 )); then
        ok "${label}: upload_max_filesize=${upload}"
    else
        bad "${label}: upload_max_filesize=${upload:-?}, нужно не меньше 512M"
    fi

    if [[ "$post_bytes" =~ ^[0-9]+$ ]] && (( post_bytes >= 536870912 )); then
        ok "${label}: post_max_size=${post}"
    else
        bad "${label}: post_max_size=${post:-?}, нужно не меньше 512M"
    fi

    if [[ "$max_exec" =~ ^[0-9]+$ ]] && (( max_exec >= 600 )); then
        ok "${label}: max_execution_time=${max_exec}"
    else
        bad "${label}: max_execution_time=${max_exec:-?}, нужно 600"
    fi

    if [[ "$max_input" =~ ^[0-9]+$ ]] && (( max_input >= 600 )); then
        ok "${label}: max_input_time=${max_input}"
    else
        warn "${label}: max_input_time=${max_input:-?}, рекомендуется 600"
    fi

    if [[ "$memory" == "-1" ]] || { [[ "$memory_bytes" =~ ^[0-9]+$ ]] && (( memory_bytes >= 268435456 )); }; then
        ok "${label}: memory_limit=${memory}"
    else
        warn "${label}: memory_limit=${memory:-?}, рекомендуется не меньше 256M"
    fi

    if [[ "${display,,}" == "off" ]]; then
        ok "${label}: display_errors=Off"
    else
        bad "${label}: display_errors=${display:-?}, должно быть Off"
    fi

    if [[ "${expose,,}" == "off" ]]; then
        ok "${label}: expose_php=Off"
    else
        warn "${label}: expose_php=${expose:-?}, рекомендуется Off"
    fi

    if [[ "$opcache" == "1" ]]; then
        ok "${label}: opcache.enable=1"
    else
        warn "${label}: opcache.enable=${opcache:-?}, рекомендуется 1"
    fi
}

printf '%s\n' "Диагностика нативного хоста bydesign"
info "Каталог проекта: ${APP_DIR}"

section "Операционная система"

if [[ -r /etc/os-release ]]; then
    # shellcheck disable=SC1091
    . /etc/os-release
fi

if [[ "${ID:-}" == "ubuntu" ]]; then
    ok "ОС: ${PRETTY_NAME:-Ubuntu}"
else
    warn "ОС: ${PRETTY_NAME:-неизвестно}; скрипт рассчитан на Ubuntu"
fi

if [[ ${EUID:-$(id -u)} -eq 0 ]]; then
    ok "Скрипт запущен от root"
else
    warn "Запусти через sudo: nginx -t, ufw и проверки от www-data могут быть недоступны"
fi

section "Диск и память"

if have_cmd df; then
    avail_kb="$(df -Pk / 2>/dev/null | awk 'NR == 2 { print $4 }')"
    if [[ "$avail_kb" =~ ^[0-9]+$ ]]; then
        avail_human="$(numfmt --to=iec "$((avail_kb * 1024))" 2>/dev/null || printf '%sK' "$avail_kb")"
        if (( avail_kb < 1048576 )); then
            bad "Свободно на /: ${avail_human} — меньше 1 ГБ"
        elif (( avail_kb < 5242880 )); then
            warn "Свободно на /: ${avail_human} — меньше 5 ГБ, для видео и логов лучше больше"
        else
            ok "Свободно на /: ${avail_human}"
        fi
    fi

    inodes="$(df -Pki / 2>/dev/null | awk 'NR == 2 { print $4 }')"
    if [[ "$inodes" =~ ^[0-9]+$ ]] && (( inodes < 10000 )); then
        warn "Свободных inode мало: ${inodes}"
    fi
fi

if have_cmd free; then
    mem_mb="$(free -m 2>/dev/null | awk '/^Mem:/ { print $2 }')"
    if [[ "$mem_mb" =~ ^[0-9]+$ ]]; then
        if (( mem_mb < 512 )); then
            bad "RAM: ${mem_mb} МБ — меньше 512 МБ"
        elif (( mem_mb < 1024 )); then
            warn "RAM: ${mem_mb} МБ — рекомендуется не меньше 1 ГБ"
        else
            ok "RAM: ${mem_mb} МБ"
        fi
    fi
fi

section "Пакеты и утилиты"

for pkg in nginx composer certbot; do
    if have_pkg "$pkg"; then
        ok "Пакет ${pkg} установлен"
    else
        warn "Пакет ${pkg} не найден (возможно, установлен не через apt)"
    fi
done

if have_pkg mysql-server || have_pkg mariadb-server; then
    ok "Пакет MySQL/MariaDB server установлен"
else
    warn "Пакет mysql-server/mariadb-server не найден (возможно, установлен иначе)"
fi

for cmd in nginx ffmpeg ffprobe composer mysql mysqldump git unzip curl; do
    if have_cmd "$cmd"; then
        ok "Команда ${cmd} доступна"
    else
        case "$cmd" in
            ffmpeg|ffprobe)
                bad "Команда ${cmd} не найдена (нужна для загрузки видео)"
                ;;
            mysql|mysqldump)
                warn "Команда ${cmd} не найдена (нужна для обслуживания БД)"
                ;;
            *)
                warn "Команда ${cmd} не найдена"
                ;;
        esac
    fi
done

if have_cmd composer; then
    info "$(composer --version 2>/dev/null | head -1)"
fi

if have_cmd systemctl; then
    ok "systemd доступен"
else
    warn "systemd не найден — проверки сервисов будут неполными"
fi

section "PHP CLI"

PHP_VERSION=""
PHP_MODULES=""

if ! have_cmd php; then
    bad "PHP CLI не найден (на Ubuntu: php-cli / php-fpm)"
else
    PHP_VERSION="$(php -r 'echo PHP_VERSION;' 2>/dev/null || true)"

    if [[ -z "$PHP_VERSION" ]]; then
        bad "Не удалось определить версию PHP"
    else
        ok "PHP CLI ${PHP_VERSION}"

        if php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' 2>/dev/null; then
            ok "Версия PHP удовлетворяет composer-требованию ^8.2"
        else
            bad "Нужен PHP >= 8.2 (в composer.json: ^8.2)"
        fi

        if [[ "$PHP_VERSION" == 8.4.* ]]; then
            ok "Версия совпадает с Docker-образом (PHP 8.4)"
        else
            info "Docker использует PHP 8.4; здесь ${PHP_VERSION}. Это допустимо (^8.2), но проверь совместимость"
        fi
    fi

    PHP_MODULES="$(php -m 2>/dev/null || true)"
    check_php_modules "PHP CLI" "$PHP_MODULES"

    if printf '%s\n' "$PHP_MODULES" | grep -qi '^gd$'; then
        if php -r '$i=gd_info(); exit(!empty($i["WebP Support"]) ? 0 : 1);' 2>/dev/null; then
            ok "GD: поддержка WebP включена"
        else
            bad "GD: поддержка WebP не включена"
        fi
    fi
fi

section "PHP-FPM"

FPM_UNITS=""
FPM_BIN=""
FPM_VER=""
FPM_INFO=""
FPM_MODULES=""

if ! have_cmd systemctl; then
    warn "PHP-FPM не проверен: systemd недоступен"
else
    FPM_UNITS="$(systemctl list-units --type=service --state=running --no-legend 2>/dev/null \
        | awk '{ print $1 }' \
        | grep -E '^php[0-9.]+-fpm\.service$' \
        | tr '\n' ' ' || true)"

    if [[ -n "$FPM_UNITS" ]]; then
        ok "PHP-FPM запущен: ${FPM_UNITS}"
    else
        bad "Активный PHP-FPM не найден (проверь systemctl status php*-fpm)"
    fi

    FPM_ALL="$(systemctl list-unit-files --type=service --no-legend 'php*-fpm.service' 2>/dev/null \
        | awk '{ print $1 }' \
        | tr '\n' ' ' || true)"

    if [[ -z "$FPM_UNITS" && -n "$FPM_ALL" ]]; then
        info "Установленные PHP-FPM сервисы: ${FPM_ALL}"
    fi

    FPM_UNIT="$(printf '%s\n' "$FPM_UNITS" | awk '{ print $1; exit }')"

    if [[ -n "$FPM_UNIT" ]]; then
        FPM_VER="$(printf '%s\n' "$FPM_UNIT" | sed -E 's/^php([0-9.]+)-fpm\.service$/\1/')"

        if [[ -n "$PHP_VERSION" && "$PHP_VERSION" != "$FPM_VER"* ]]; then
            warn "PHP CLI ${PHP_VERSION} и PHP-FPM ${FPM_VER} различаются — проверь, какая версия реально работает под Nginx"
        fi

        FPM_BIN="$(command -v "php-fpm${FPM_VER}" 2>/dev/null || true)"

        if [[ -z "$FPM_BIN" && -x "/usr/sbin/php-fpm${FPM_VER}" ]]; then
            FPM_BIN="/usr/sbin/php-fpm${FPM_VER}"
        fi

        if [[ -n "$FPM_BIN" ]]; then
            FPM_MODULES="$("$FPM_BIN" -m 2>/dev/null || true)"
            FPM_INFO="$("$FPM_BIN" -i 2>/dev/null || true)"

            if [[ -n "$FPM_MODULES" ]]; then
                check_php_modules "PHP-FPM ${FPM_VER}" "$FPM_MODULES"
            else
                warn "Не удалось получить список модулей PHP-FPM ${FPM_VER}"
            fi

            if [[ -n "$FPM_INFO" ]]; then
                check_php_ini "PHP-FPM ${FPM_VER}" "$FPM_INFO"
            elif have_cmd php; then
                warn "php-fpm -i недоступен, проверяю лимиты по CLI (FPM может отличаться)"
                check_php_ini "PHP CLI" "$(php -i 2>/dev/null || true)"
            fi
        else
            warn "Не найден бинарник PHP-FPM для версии ${FPM_VER}"
        fi
    fi

    sockets="$(ls /run/php/php*-fpm.sock 2>/dev/null || true)"

    if [[ -n "$sockets" ]]; then
        ok "Сокеты PHP-FPM: $(printf '%s' "$sockets" | tr '\n' ' ')"
    else
        bad "Не найдены сокеты /run/php/php*-fpm.sock"
    fi
fi

section "Nginx"

if ! have_cmd nginx; then
    bad "Nginx не найден"
else
    ok "Nginx: $(nginx -v 2>&1 | head -1)"

    if service_active nginx; then
        ok "Сервис nginx активен"
    else
        bad "Сервис nginx не активен"
    fi

    if [[ ${EUID:-$(id -u)} -eq 0 ]]; then
        if nginx -t >/dev/null 2>&1; then
            ok "nginx -t: конфигурация валидна"
        else
            bad "nginx -t: ошибка конфигурации — $(nginx -t 2>&1 | tail -2 | tr '\n' ' ')"
        fi
    else
        warn "nginx -t не проверен: нужен root"
    fi

    NGINX_DUMP="$(nginx -T 2>/dev/null || true)"

    if [[ -n "$NGINX_DUMP" ]]; then
        if printf '%s\n' "$NGINX_DUMP" | grep -Fq "${APP_DIR}/public"; then
            ok "Nginx root ссылается на ${APP_DIR}/public"
        else
            warn "Включённый конфиг Nginx не ссылается на ${APP_DIR}/public"
        fi

        FPM_SOCKET_FROM_NGINX="$(printf '%s\n' "$NGINX_DUMP" \
            | grep -oE '/run/php/php[0-9.]+-fpm\.sock' \
            | head -1 || true)"

        if [[ -n "$FPM_SOCKET_FROM_NGINX" ]]; then
            if [[ -S "$FPM_SOCKET_FROM_NGINX" ]]; then
                ok "Nginx использует PHP-FPM сокет ${FPM_SOCKET_FROM_NGINX}"
            else
                bad "Nginx ссылается на сокет ${FPM_SOCKET_FROM_NGINX}, но его нет"
            fi
        else
            warn "В конфиге Nginx не найден unix-сокет PHP-FPM"
        fi

        if printf '%s\n' "$NGINX_DUMP" | grep -Eiq 'client_max_body_size[[:space:]]+512m'; then
            ok "Nginx: client_max_body_size <= 512m настроен"
        else
            warn "Nginx: client_max_body_size 512m не найден (нужен для загрузки видео)"
        fi

        if printf '%s\n' "$NGINX_DUMP" | grep -Eiq 'fastcgi_read_timeout[[:space:]]+600s?'; then
            ok "Nginx: fastcgi_read_timeout=600 настроен"
        else
            warn "Nginx: fastcgi_read_timeout=600 не найден"
        fi

        for location_check in 'location /media/' 'X-Content-Type-Options' 'X-Frame-Options' 'Referrer-Policy'; do
            if printf '%s\n' "$NGINX_DUMP" | grep -Fq "$location_check"; then
                ok "Nginx: найдено ${location_check}"
            else
                warn "Nginx: не найдено ${location_check}"
            fi
        done

        if printf '%s\n' "$NGINX_DUMP" | grep -Eiq 'listen[[:space:]]+443[[:space:]]+ssl'; then
            ok "Nginx: HTTPS-сервер (443 ssl) настроен"
        else
            warn "Nginx: HTTPS (443 ssl) не найден — до публикации нужен TLS"
        fi

        if printf '%s\n' "$NGINX_DUMP" | grep -Fq 'Content-Security-Policy'; then
            ok "Nginx: Content-Security-Policy настроен"
        else
            info "Nginx: CSP не настроен (не обязателен, но рекомендуется)"
        fi

        if printf '%s\n' "$NGINX_DUMP" | grep -Eiq 'Strict-Transport-Security'; then
            ok "Nginx: HSTS настроен"
        else
            info "Nginx: HSTS не настроен (добавь после проверки HTTPS)"
        fi
    else
        warn "nginx -T недоступен — проверка конфигурации сайта ограничена"
    fi
fi

section "MySQL/MariaDB"

if ! have_cmd mysql; then
    bad "Клиент mysql не найден"
else
    info "$(mysql --version 2>/dev/null | head -1)"

    if service_active mysql; then
        ok "Сервис mysql активен"
    elif service_active mariadb; then
        warn "Сервис mariadb активен (проект проверялся на MySQL 8.4)"
    else
        bad "Сервис mysql/mariadb не активен"
    fi

    if have_cmd ss; then
        bindings="$(ss -ltn 2>/dev/null | awk '$4 ~ /:3306$/ { print $4 }' | tr '\n' ' ')"

        if [[ -z "$bindings" ]]; then
            bad "Порт 3306 не слушается — приложение не подключится к БД"
        else
            ok "MySQL слушает: ${bindings}"

            if printf '%s\n' "$bindings" | grep -Eq '(^|:)0\.0\.0\.0:3306|\[::\]:3306'; then
                warn "MySQL слушает не только localhost — закрой 3306 firewall-ом или bind-address"
            fi
        fi
    else
        warn "ss не найден — не удалось проверить порт 3306"
    fi
fi

if have_cmd mysqldump; then
    ok "mysqldump доступен для бэкапов"
else
    warn "mysqldump не найден — бэкапы БД нужно настроить отдельно"
fi

section "FFmpeg"

if have_cmd ffmpeg; then
    ok "FFmpeg: $(ffmpeg -version 2>/dev/null | head -1)"
else
    bad "FFmpeg не найден — загрузка видео через админку не будет работать"
fi

if have_cmd ffprobe; then
    ok "ffprobe доступен"
else
    bad "ffprobe не найден — не будет определения длительности видео"
fi

section "Сеть и безопасность"

if have_cmd ufw; then
    ufw_status="$(ufw status 2>/dev/null || true)"

    if printf '%s\n' "$ufw_status" | grep -q 'Status: active'; then
        ok "UFW активен"

        if printf '%s\n' "$ufw_status" | grep -Eq '80/tcp|Nginx Full'; then
            ok "UFW: 80/tcp разрешён"
        else
            warn "UFW: 80/tcp не найден в правилах"
        fi

        if printf '%s\n' "$ufw_status" | grep -Eq '443/tcp|Nginx Full'; then
            ok "UFW: 443/tcp разрешён"
        else
            warn "UFW: 443/tcp не найден в правилах"
        fi
    else
        warn "UFW не активен — проверь, что доступ к 80/443 настроен firewall-ом"
    fi
else
    warn "UFW не установлен — проверь firewall на уровне хостинга"
fi

if service_active apache2; then
    warn "Apache2 активен — может конфликтовать с Nginx по портам 80/443"
else
    ok "Apache2 не активен"
fi

if have_cmd certbot; then
    ok "certbot установлен"
else
    warn "certbot не найден — HTTPS-сертификат нужно настроить отдельно"
fi

if have_cmd systemctl && systemctl list-timers --all 2>/dev/null | grep -q certbot; then
    ok "Таймер продления certbot найден"
fi

section "Проект"

for file in composer.json composer.lock public/index.php bin/migrate.php bin/seed.php deploy/check-app.php; do
    if [[ -f "${APP_DIR}/${file}" ]]; then
        ok "Файл ${file} на месте"
    else
        bad "Нет файла ${file}"
    fi
done

for file in public/assets/css/app.css public/assets/js/app.js public/assets/css/admin.css; do
    if [[ -f "${APP_DIR}/${file}" ]]; then
        ok "Ассет ${file} на месте"
    else
        warn "Нет ассета ${file}"
    fi
done

if [[ -f "${APP_DIR}/vendor/autoload.php" ]]; then
    ok "vendor/autoload.php на месте"
else
    bad "Нет vendor/autoload.php — выполни composer install --no-dev"
fi

if ! id www-data >/dev/null 2>&1; then
    bad "Пользователь www-data не найден"
else
    ok "Пользователь www-data найден"

    if [[ -f "${APP_DIR}/.env" ]]; then
        env_mode="$(stat -c '%a' "${APP_DIR}/.env" 2>/dev/null || true)"
        env_owner="$(stat -c '%U:%G' "${APP_DIR}/.env" 2>/dev/null || true)"
        info ".env: владелец ${env_owner}, режим ${env_mode}"

        if [[ "$env_mode" =~ ^[0-7]+$ ]] && (( 8#$env_mode & 7 )); then
            warn ".env доступен для чтения всем (режим ${env_mode})"
        fi

        if [[ ${EUID:-$(id -u)} -eq 0 ]] && have_cmd runuser; then
            if runuser -u www-data -- test -r "${APP_DIR}/.env"; then
                ok "www-data может читать .env"
            else
                bad "www-data не может читать .env — проверь owner/group и права"
            fi
        elif test -r "${APP_DIR}/.env"; then
            info "Текущий пользователь читает .env; проверка от www-data требует root"
        else
            bad "Нет доступа на чтение .env"
        fi
    else
        bad "Нет файла .env"
    fi

    if [[ ${EUID:-$(id -u)} -eq 0 ]] && have_cmd runuser; then
        if runuser -u www-data -- test -r "${APP_DIR}/public/index.php"; then
            ok "www-data читает public/index.php"
        else
            bad "www-data не может читать public/index.php"
        fi

        if runuser -u www-data -- test -r "${APP_DIR}/vendor/autoload.php"; then
            ok "www-data читает vendor/autoload.php"
        else
            bad "www-data не может читать vendor/autoload.php"
        fi
    elif test -r "${APP_DIR}/public/index.php" && test -r "${APP_DIR}/vendor/autoload.php"; then
        info "Текущий пользователь читает файлы проекта; проверка от www-data требует root"
    else
        bad "Нет доступа на чтение public/index.php или vendor/autoload.php"
    fi

    for dir in storage storage/cache storage/logs storage/uploads storage/media; do
        if [[ ! -d "${APP_DIR}/${dir}" ]]; then
            bad "Нет каталога ${dir}"
            continue
        fi

        if [[ ${EUID:-$(id -u)} -eq 0 ]] && have_cmd runuser; then
            if runuser -u www-data -- test -w "${APP_DIR}/${dir}"; then
                ok "www-data может писать в ${dir}"
            else
                bad "www-data не может писать в ${dir}"
            fi
        elif [[ -w "${APP_DIR}/${dir}" ]]; then
            info "Текущий пользователь может писать в ${dir}; проверка от www-data требует root"
        else
            bad "Каталог ${dir} недоступен для записи"
        fi
    done
fi

if have_cmd php && [[ -f "${APP_DIR}/deploy/check-app.php" && -f "${APP_DIR}/vendor/autoload.php" ]]; then
    printf '\n'
    if php "${APP_DIR}/deploy/check-app.php"; then
        ok "check-app.php: проверка приложения и БД пройдена"
    else
        bad "check-app.php: есть ошибки/замечания (см. выше)"
    fi
else
    warn "check-app.php не запущен: нужны php и vendor/autoload.php"
fi

printf '\n%s== Итог ==%s\n' "$C_CYAN" "$C_RESET"
printf 'PASS: %d, WARN: %d, FAIL: %d\n' "$PASS" "$WARN" "$FAIL"

if (( FAIL > 0 )); then
    printf '\nЕсли не хватает пакетов (Ubuntu), базовый набор:\n'
    printf '  sudo apt install nginx php-cli php-fpm php-mysql php-gd php-intl php-zip php-mbstring php-opcache ffmpeg mysql-server composer\n'
    printf 'Для PHP 8.4 используй версионные пакеты php8.4-* из доступного репозитория.\n'
    printf 'Хост ещё не готов к нативному развёртыванию.\n'
    exit 1
fi

printf 'Критических замечаний нет; предупреждения стоит разобрать до запуска.\n'
exit 0
