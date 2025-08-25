<?php
// redis_conf.php
global $redis;
$redis = new Redis();
try {
    $redis->connect('127.0.0.1', 6379);
    $redis->setOption(Redis::OPT_SERIALIZER, Redis::SERIALIZER_PHP);
} catch (Exception $e) {
    error_log("Ошибка подключения к Redis: " . $e->getMessage());
    $redis = null;
}
?>