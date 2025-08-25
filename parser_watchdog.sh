#!/usr/bin/env bash
#
# parser_watchdog.sh — следит за двумя демонами (parser и process_image_queue.php) и рестартует их.
#
set -euo pipefail

readonly DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
readonly WATCHDOG_LOG="$DIR/watchdog.log"
readonly PARSER_LOG="$DIR/parser.log"
readonly IMAGE_LOG="$DIR/image_queue.log"

readonly PARSER_CMD="EA_DEBUG=0 EA_MAX_CONCURRENCY=${EA_MAX_CONCURRENCY:-60} EA_API_LIMIT=${EA_API_LIMIT:-600} EA_API_WINDOW=${EA_API_WINDOW:-60} php /var/www/fastuser/data/www/lemarkauto.ru/parser/opencart_euroavto_api.php"
readonly IMAGE_CMD="IMG_MAX_PROCS=${IMG_MAX_PROCS:-8} EA_IMG_DL_CONCURRENCY=${EA_IMG_DL_CONCURRENCY:-48} php /var/www/fastuser/data/www/lemarkauto.ru/parser/process_image_queue.php"

# Optional: PID files for more точной проверки
readonly PARSER_PIDFILE="/var/www/fastuser/data/www/lemarkauto.ru/parser/tmp/parser.pid"
readonly IMAGE_PIDFILE="/var/www/fastuser/data/www/lemarkauto.ru/parser/tmp/image_worker.pid"

log() {
    local msg="$1"
    echo "$(date '+%F %T') [watchdog] $msg" | tee -a "$WATCHDOG_LOG"
}

start_process() {
    local name="$1"   # parser | image
    local cmd="$2"
    local logfile="$3"
    local pidfile="$4"

    log "Starting $name..."
    # стартуем в фоне, сохраняем PID
    nohup $cmd >> "$logfile" 2>&1 &
    local pid=$!
    echo "$pid" > "$pidfile"
    log "$name started with PID $pid"
}

check_and_restart() {
    local name="$1"
    local pidfile="$2"
    local cmd="$3"
    local logfile="$4"

    if [[ -f "$pidfile" ]]; then
        local pid
        pid=$(<"$pidfile")
        if kill -0 "$pid" 2>/dev/null; then
            # Всё в порядке — процесс с таким PID жив
            return
        else
            log "$name (PID $pid) not running any more"
            rm -f "$pidfile"
        fi
    fi

    # Дополнительная защита: если процесс уже запущен (даже без PID-файла), не запускать заново
    if pgrep -f "$cmd" > /dev/null; then
        log "⚠ $name уже запущен (найден по pgrep), но без pid-файла — не будем запускать заново"
        return
    fi

    # если мы сюда дошли — надо рестартить
    start_process "$name" "$cmd" "$logfile" "$pidfile"
}


# ловим сигналы для graceful shutdown (если нужно)
trap 'log "Received SIGTERM, exiting"; exit 0' SIGTERM SIGINT

log "Watchdog starting up"

# main loop
while true; do
    check_and_restart "parser"      "$PARSER_PIDFILE" "$PARSER_CMD" "$PARSER_LOG"
    check_and_restart "image_worker" "$IMAGE_PIDFILE"  "$IMAGE_CMD"  "$IMAGE_LOG"
    sleep 60
done
