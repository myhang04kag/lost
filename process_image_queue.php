<?php
set_time_limit(0);
ignore_user_abort(true);
declare(ticks=1);

// --- Настройки и константы ---
$spoolDir       = '/tmp/image_queue/';
$processingDir  = $spoolDir . 'processing/';
$maxProcesses   = getenv('IMG_MAX_PROCS') ? (int)getenv('IMG_MAX_PROCS') : 8;
$checkInterval  = 1;
$children       = [];
$logFile        = '/var/www/fastuser/data/www/lemarkauto.ru/parser/logs/image_worker.log';
$logMaxSize     = 1024 * 1024; // 1 MB
$cleanupTimeout = 3600; // 1 час (в секундах)

// Полный путь к скрипту обработки
$processScript  = __DIR__ . '/process_product_images.php';

// --- Обработка сигналов завершения ---
function shutdown_handler() {
    exit(0);
}
foreach ([SIGTERM, SIGINT, SIGHUP, SIGQUIT] as $signal) {
    pcntl_signal($signal, 'shutdown_handler');
}

/**
 * Логирование с ротацией
 */
function log_console($message) {
    global $logFile, $logMaxSize;
    $ts  = date('Y-m-d H:i:s');
    $pid = getmypid();

    if (file_exists($logFile) && filesize($logFile) > $logMaxSize) {
        @unlink($logFile);
    }

    file_put_contents($logFile, "[$ts] [PID:$pid] $message\n", FILE_APPEND);
}

/**
 * Проверка и очистка старых файлов в processingDir
 */
function cleanup_processing_dir($dir, $maxAgeSeconds) {
    $files = glob($dir . '*.json');
    $now = time();
    foreach ($files as $file) {
        if (filemtime($file) < $now - $maxAgeSeconds) {
            log_console("Stale file removed: $file");
            @unlink($file);
        }
    }
}

/**
 * Проверяем дочерние, удаляем из $children тех, что завершились
 */
function reapChildren(array &$children) {
    foreach ($children as $key => $pid) {
        $res = pcntl_waitpid($pid, $status, WNOHANG);
        if ($res > 0) {
            unset($children[$key]);
            log_console("Child PID=$pid finished with status $status");
        }
    }
}

// --- Подготовка директории processing ---
if (!is_dir($processingDir)) {
    mkdir($processingDir, 0777, true);
}

log_console("Worker started, watching spool: $spoolDir");

while (true) {
    reapChildren($children);
    cleanup_processing_dir($processingDir, $cleanupTimeout);

    while (count($children) < $maxProcesses) {
        $files = glob($spoolDir . '*.json');
        if (empty($files)) {
            break;
        }

        $file   = array_shift($files);
        $target = $processingDir . basename($file);

        if (!@rename($file, $target)) {
            continue;
        }

        $pid = pcntl_fork();
        if ($pid === -1) {
            log_console("ERROR: pcntl_fork failed");
            rename($target, $file); // откат
            break;
        }

        if ($pid) {
            $children[] = $pid;
            log_console("Spawned child PID=$pid for $target");
        } else {
            if (!file_exists($processScript)) {
                log_console("ERROR: Script not found: $processScript");
                exit(1);
            }

            $phpBin = PHP_BINARY;
            pcntl_exec($phpBin, [$processScript, $target]);

            log_console("ERROR: pcntl_exec failed for $target");
            exit(1);
        }
    }

    sleep($checkInterval);
}
