<?php
set_time_limit(0);
ignore_user_abort(1);

function log_console($level, $message) {
    $log_file = '/var/www/fastuser/data/www/lemarkauto.ru/parser/logs/image_processing_custom.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] [$level] $message\n";
    file_put_contents($log_file, $log_message, FILE_APPEND);
}

// Проверяем, передан ли файл
if ($argc < 2) {
    die("Ошибка: Не указан файл с данными изображений.");
}

$batch_file = $argv[1];

if (!file_exists($batch_file)) {
    die("Ошибка: Файл не найден: $batch_file");
}

// Читаем и декодируем JSON-данные
$image_data_batch = json_decode(file_get_contents($batch_file), true);

if (!$image_data_batch) {
    die("Ошибка: Не удалось декодировать JSON из файла: $batch_file");
}

require_once '/var/www/fastuser/data/www/lemarkauto.ru/parser/func.php';
require_once '/var/www/fastuser/data/www/lemarkauto.ru/parser/redis_conf.php';

global $redis;
$dbcnx = connect_to_db();

foreach ($image_data_batch as $data) {
    $product_id = str_replace(['{{PROD_ID_', '}}'], '', $data['product_id']);
    $images = $data['images'] ?? [];

    $image_hash = md5(json_encode($images));
    $redis_key = "product_images_processed:$product_id";

    if ($redis && $redis->get($redis_key) === $image_hash) {
        log_console("INFO", "Пропущен продукт ID $product_id — изображения уже обработаны");
        continue;
    }

    $manufacturer = $data['manufacturer'] ?? 'Unknown';
    $model = $data['model'] ?? 'Unknown';
    $sku = $data['sku'] ?? 'Unknown';
    $product_name = $data['product_name'] ?? 'Unknown';
    $mpn = $data['mpn'] ?? '';

    log_console("INFO", "Начало обработки изображений для продукта ID: $product_id");

    // Удаляем старые изображения
    $query = "DELETE FROM oc_product_image WHERE product_id = '" . escape($product_id) . "'";
    db_queryi($query);

    $processed_images = process_product_images_parallel($images, $manufacturer, $model, $sku, $product_name, $mpn);

    if (empty($processed_images)) {
        log_console("ERROR", "Не удалось скачать ни одно изображение для продукта ID: $product_id");
        continue;
    }

    $main_image_path = null;
    $additional_images = [];

    foreach ($processed_images as $img) {
        if ($img['is_main']) {
            $main_image_path = $img['path'];
        } else {
            $additional_images[] = [
                'image' => $img['path'],
                'sort_order' => $img['sort_order']
            ];
        }
    }

    $image_path = $main_image_path ?: 'image/placeholder.jpg';
    $query = "UPDATE oc_product SET image = '" . escape($image_path) . "' 
              WHERE product_id = '" . escape($product_id) . "'";
    db_queryi($query);

    // ⬇️ ВСТАВКА ПАЧКОЙ
    if (!empty($additional_images)) {
        $values = [];
        foreach ($additional_images as $img) {
            $values[] = "('" . escape($product_id) . "', '" . escape($img['image']) . "', '" . (int)$img['sort_order'] . "')";
        }
        $query = "INSERT INTO oc_product_image (product_id, image, sort_order) VALUES " . implode(", ", $values);
        db_queryi($query);
    }

    if ($redis) {
        $redis->set($redis_key, $image_hash);
        $redis->expire($redis_key, 86400 * 7);
    }

    log_console("INFO", "Завершена обработка изображений для продукта ID: $product_id");
}

unlink($batch_file);
log_console("INFO", "Временный файл удалён: $batch_file");

mysqli_close($dbcnx);
?>
