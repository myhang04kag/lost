<?php
set_time_limit(0);
ignore_user_abort(1);

// Подключаем func.php для использования comment, escape, db_queryi, GetInTranslit, encodestring
require_once dirname(__FILE__) . '/func.php';

// Настройки подключения к базе берутся из переменных окружения или
// config.local.php. Пример конфигурации смотрите в config.sample.php
// (cp config.sample.php config.local.php && edit credentials)
require_once __DIR__ . '/config.php';

// Ограничение на количество обрабатываемых моделей (0 = обработать все)
$limit = 1;

// Подключение к базе данных (если не подключено в func.php)
if (!isset($dbcnx) || !$dbcnx) {
    comment("Попытка подключения к базе данных: host=$dbhost, db=$dbname, user=$dbuser");
    $dbcnx = @mysqli_connect($dbhost, $dbuser, $dbpass, $dbname);
    if (!$dbcnx) {
        comment("Ошибка подключения к базе данных: " . mysqli_connect_errno() . ' ' . mysqli_connect_error());
        die();
    }
    mysqli_set_charset($dbcnx, "utf8");
    comment("Успешное подключение к базе данных");
}

// Проверка поддержки WebP
comment("Проверка поддержки WebP...");
if (!function_exists('imagewebp')) {
    comment("Ошибка: PHP не поддерживает WebP. Установите libwebp и пересоберите PHP с поддержкой GD.");
    die();
}
comment("WebP поддерживается");

// Извлечение марки из meta_title
function extract_brand($meta_title) {
    $parts = explode(' ', $meta_title);
    if (count($parts) >= 2) {
        return mb_strtolower($parts[1], "UTF-8");
    }
    return 'unknown';
}

// Загрузка, ресайз и конвертация изображения
function process_image($image_url, $model_id, $meta_title) {
    comment("Начало обработки изображения: Model ID=$model_id, URL=$image_url, Meta Title=$meta_title");
    $base_dir = '/var/www/fastuser/data/www/lemarkauto.ru/image/catalog/models/';
    $base_path = '/catalog/models/';

    // Извлечение части meta_title
    $title_parts = explode(' | ', $meta_title);
    $name_part = $title_parts[0];
    comment("Извлечена часть meta_title: $name_part");

    // Извлечение марки
    $brand = extract_brand($name_part);
    comment("Извлечена марка: $brand");

    // Создание директории
    $image_dir = $base_dir . $brand . '/';
    $image_base_path = $base_path . $brand . '/';
    if (!file_exists($image_dir)) {
        comment("Директория не существует, попытка создания: $image_dir");
        if (!mkdir($image_dir, 0755, true)) {
            comment("Ошибка: Не удалось создать директорию: $image_dir");
            return null;
        }
        comment("Директория создана: $image_dir");
    }

    if (!is_writable($image_dir)) {
        comment("Ошибка: Директория $image_dir недоступна для записи");
        return null;
    }
    comment("Директория $image_dir доступна для записи");

    // Определение расширения
    $extension = pathinfo(parse_url($image_url, PHP_URL_PATH), PATHINFO_EXTENSION);
    if (empty($extension)) {
        $extension = 'png';
    }
    comment("Определено расширение: $extension");

    // Генерация имени файла
    $image_filename = encodestring($name_part) . '.webp';
    $local_image_path = $image_base_path . $image_filename;
    $full_image_path = $image_dir . $image_filename;
    comment("Сгенерировано имя файла: $image_filename");

    if (file_exists($full_image_path)) {
        comment("Изображение уже существует: $local_image_path");
        return $local_image_path;
    }

    // Загрузка изображения
    comment("Загрузка изображения: $image_url");
    $ch = curl_init($image_url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
    ]);
    $image_data = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_errno($ch) ? curl_error($ch) : null;
    curl_close($ch);

    if ($http_code != 200 || $error || !$image_data) {
        comment("Ошибка загрузки: HTTP=$http_code, Error=" . ($error ?: 'Unknown'));
        return null;
    }
    comment("Изображение загружено, размер: " . strlen($image_data) . " байт");

    // Сохранение временного файла
    $temp_file = $image_dir . 'temp_' . uniqid() . '.' . $extension;
    if (file_put_contents($temp_file, $image_data) === false) {
        comment("Ошибка сохранения временного файла: $temp_file");
        return null;
    }
    comment("Временный файл сохранен: $temp_file");

    // Загрузка изображения
    $image = null;
    switch (strtolower($extension)) {
        case 'png':
            $image = imagecreatefrompng($temp_file);
            break;
        case 'jpeg':
        case 'jpg':
            $image = imagecreatefromjpeg($temp_file);
            break;
        case 'gif':
            $image = imagecreatefromgif($temp_file);
            break;
        default:
            comment("Неподдерживаемый тип: $extension");
            unlink($temp_file);
            return null;
    }

    if ($image === false) {
        comment("Ошибка создания изображения из файла: $temp_file");
        unlink($temp_file);
        return null;
    }
    comment("Изображение загружено в память");

    // Поддержка прозрачности
    imagealphablending($image, false);
    imagesavealpha($image, true);

    $width = imagesx($image);
    $height = imagesy($image);
    comment("Размеры изображения: {$width}x{$height}");

    // Проверка прозрачности
    $has_transparency = false;
    if ($extension === 'png') {
        $has_transparency = imagecolortransparent($image) >= 0 || imagecolorstotal($image) > 0;
        if (!$has_transparency) {
            for ($x = 0; $x < $width; $x++) {
                for ($y = 0; $y < $height; $y++) {
                    $rgba = imagecolorat($image, $x, $y);
                    $alpha = ($rgba & 0x7F000000) >> 24;
                    if ($alpha > 0) {
                        $has_transparency = true;
                        break 2;
                    }
                }
            }
        }
        comment("Прозрачность в исходном изображении: " . ($has_transparency ? "присутствует" : "отсутствует"));
    }

    $target_width = 180;
    $target_height = 90;

    if ($width > $target_width || $height > $target_height) {
        $ratio = min($target_width / $width, $target_height / $height);
        $new_width = (int)($width * $ratio);
        $new_height = (int)($height * $ratio);

        $new_image = imagecreatetruecolor($target_width, $target_height);
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
        $transparent = imagecolorallocatealpha($new_image, 0, 0, 0, 127);
        imagefill($new_image, 0, 0, $transparent);

        $dst_x = ($target_width - $new_width) / 2;
        $dst_y = ($target_height - $new_height) / 2;
        imagecopyresampled($new_image, $image, $dst_x, $dst_y, 0, 0, $new_width, $new_height, $width, $height);

        $saved = imagewebp($new_image, $full_image_path, 80);
        imagedestroy($new_image);
        comment("Изображение ресайзнуто и сохранено: {$target_width}x{$target_height}, путь: $local_image_path");
    } else {
        $new_image = imagecreatetruecolor($target_width, $target_height);
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
        $transparent = imagecolorallocatealpha($new_image, 0, 0, 0, 127);
        imagefill($new_image, 0, 0, $transparent);

        $dst_x = ($target_width - $width) / 2;
        $dst_y = ($target_height - $height) / 2;
        imagecopyresampled($new_image, $image, $dst_x, $dst_y, 0, 0, $width, $height, $width, $height);

        $saved = imagewebp($new_image, $full_image_path, 80);
        imagedestroy($new_image);
        comment("Изображение сохранено без ресайза: {$width}x{$height}, путь: $local_image_path");
    }

    imagedestroy($image);

    if (!$saved) {
        comment("Ошибка сохранения WebP: $full_image_path");
        unlink($temp_file);
        return null;
    }

    if (!file_exists($full_image_path)) {
        comment("Ошибка: Файл не найден после сохранения: $full_image_path");
        unlink($temp_file);
        return null;
    }
    comment("Файл сохранен: $full_image_path, размер: " . filesize($full_image_path) . " байт");

    if (file_exists($temp_file)) {
        unlink($temp_file);
        comment("Временный файл удален: $temp_file");
    }

    return $local_image_path;
}

// Основной процесс
comment("Начало обработки изображений...");

$limit_clause = $limit > 0 ? "LIMIT $limit" : "";
$query = "SELECT m.model_id, m.image, md.meta_title 
         FROM oc_model m 
         JOIN oc_model_description md ON m.model_id = md.model_id 
         WHERE m.image LIKE 'https://%' AND md.language_id = 1 
         $limit_clause";
$result = db_queryi($query);
comment("Запрос выполнен, получено строк: " . mysqli_num_rows($result));

$processed = 0;
$failed = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $model_id = $row['model_id'];
    $image_url = $row['image'];
    $meta_title = $row['meta_title'];

    comment("Обработка записи: Model ID=$model_id, URL=$image_url, Meta Title=$meta_title");

    $local_image_path = process_image($image_url, $model_id, $meta_title);

    if ($local_image_path) {
        $update_query = "UPDATE oc_model SET image = '" . escape($local_image_path) . "' WHERE model_id = '$model_id'";
        db_queryi($update_query);
        comment("Запись обновлена: Model ID=$model_id, путь: $local_image_path");
        $processed++;
    } else {
        comment("Ошибка обработки: Model ID=$model_id");
        $failed++;
    }
}

comment("Обработка завершена. Успешно: $processed, Ошибок: $failed");

// Закрытие соединения
mysqli_close($dbcnx);
comment("Соединение с базой данных закрыто");
?>