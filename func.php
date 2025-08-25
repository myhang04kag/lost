<?php
set_time_limit(0);
ignore_user_abort(1);
require_once dirname(__FILE__) . '/redis_conf.php';
require_once dirname(__FILE__) . '/translations.php';
require_once dirname(__FILE__) . '/resize_images.php'; // Подключаем resize_images.php для изображений моделек

$debug_mode = true;
// Добавить в начало func.php
if (!function_exists('comment')) {
    function comment($message) {
        echo $message . "\n";
    }
}
// Список доступных аккаунтов для работы с API Euroauto
$accounts = ['account1', 'account2'];

// Время жизни кеша: 1 сутки = 86400 секунд
define('CACHE_TTL', 86400);
// Токены Euroauto живут меньше, поэтому кешируем их на час
define('TOKEN_TTL', 3600);

// Лимит запросов: 600 запросов в минуту на аккаунт
define('API_REQUEST_LIMIT', 300);
define('API_REQUEST_WINDOW', 120);
define('API_REQUEST_FILE', dirname(__FILE__) . '/tmp/api_requests');

// Подключение к базе данных OpenCart
function connect_to_db() {
    global $dbcnx;
    include dirname(__FILE__) . '/config.php';
    $dbcnx = @mysqli_connect($dbhost, $dbuser, $dbpass, $dbname);
    if (!$dbcnx) {
        die(mysqli_connect_errno() . ' ' . mysqli_connect_error() . ' Ошибка подключения к базе данных.');
    }
    mysqli_set_charset($dbcnx, "utf8");
    return $dbcnx;
}

// Экранирование строки для SQL-запроса
function escape($str) {
    global $dbcnx;
    if (!$dbcnx) connect_to_db();
    return mysqli_real_escape_string($dbcnx, $str);
}

// Выполнение SQL-запроса
function db_queryi($sql) {
    global $dbcnx;
    if (!$dbcnx) connect_to_db();
    $res = mysqli_query($dbcnx, $sql);
    if (!$res) {
        comment('Ошибка MySQL: ' . mysqli_error($dbcnx) . ' в запросе: ' . $sql);
        die();
    }
    return $res;
}

// Логирование (обновлено для устранения ob_flush и UTF-8)
function comment($comment) {
    global $location, $debug_mode;
    if ($debug_mode) {
        $log_message = date('Y-m-d H:i:s') . ': ' . mb_convert_encoding($comment, 'UTF-8', 'auto') . "<br>";
        echo $log_message;
        flush();
        $log_file = dirname(__FILE__) . '/tmp/log' . $location . '.html';
        file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);
    }
}

// Ограничение запросов с использованием APCu или файла
function limit_requests($count = 1, $account = 'account1') {
    global $redis, $debug_mode;
    $account = (string)$account;
    $key = "api_limit:" . $account;
    $now = time();
    $window = defined('API_REQUEST_WINDOW') ? API_REQUEST_WINDOW : 60;
    $limit = defined('API_REQUEST_LIMIT') ? API_REQUEST_LIMIT : 1000;

    if (!$redis instanceof Redis) {
        comment("Redis не подключен");
        return true;
    }

    $pipe = $redis->multi(Redis::PIPELINE);
    $pipe->get($key);
    $pipe->ttl($key);
    list($current, $ttl) = $pipe->exec();

    $current = (int)$current;
    $ttl = (int)$ttl;

    $available = max(0, $limit - $current);

    if ($debug_mode) {
        comment("Redis [$account]: $current запросов, доступно $available, требуется $count");
    }

    if ($available < $count) {
        $wait_time = $ttl > 0 ? $ttl + 1 : $window;
        comment("Redis [$account]: Достигнут лимит. Ожидание $wait_time сек...");
        sleep($wait_time);
        return limit_requests($count, $account); // повторяем
    }

    // Атомарно увеличиваем счётчик
    $pipe = $redis->multi(Redis::PIPELINE);
    $pipe->incrBy($key, $count);
    if ($ttl < 0) {
        $pipe->expire($key, $window);
    }
    $pipe->exec();

    if ($debug_mode) {
        comment("Redis [$account]: Добавлено $count запросов. Итог: " . ($current + $count) . "/" . $limit);
    }

    return true;
}

// Выполнение HTTP-запроса к API Euroauto
function get_page($url, $data = null, $headers = [], $options = [], $timeout = 30, $account = 'account1', $allow_400 = false) {
    global $debug_mode, $accounts;
    $account = (string)$account;
    
    if ($debug_mode) {
        comment("get_page: Доступные аккаунты: " . json_encode($accounts));
    }
    
    if (!in_array($account, $accounts, true)) {
        if ($debug_mode) {
            comment("get_page: Некорректный аккаунт '$account'. Используется 'account1' по умолчанию.");
        }
        $account = 'account1';
    }

    if (!limit_requests(1, $account)) {
        throw new Exception("Ошибка ограничения запросов: не удалось добавить запрос для аккаунта $account");
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:73.0) Gecko/20100101 Firefox/73.0',
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_TIMEOUT => $timeout
    ]);

    if ($data) {
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? json_encode($data) : $data);
        if (is_array($data)) $headers[] = 'Content-Type: application/json';
    }

    if ($headers) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($options) curl_setopt_array($ch, $options);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_errno($ch) ? curl_error($ch) : null;

    curl_close($ch);

    if ($error || ($http_code < 200 || $http_code >= 300)) {
        if ($http_code === 400 && $allow_400) {
            comment("get_page [$account]: HTTP 400 допустим для $url, возвращаем null");
            return null;
        }
        comment("get_page [$account]: Ошибка для $url: " . ($error ?: "HTTP $http_code"));
        throw new Exception("cURL ошибка: " . ($error ?: "HTTP $http_code"));
    }

    if ($debug_mode) {
        comment("get_page [$account]: Успешный ответ от $url, HTTP $http_code");
    }

    return $response;
}


// Параллельные запросы к API Euroauto
function get_pages_parallel($requests, $rate_limit = 1000, $timeout = 30, $account = 'account1') {
    global $debug_mode, $accounts;
    $account = (string)$account;
    if ($debug_mode) {
        comment("get_pages_parallel: Доступные аккаунты: " . json_encode($accounts));
    }
    if (!in_array($account, $accounts, true)) {
        if ($debug_mode) {
            comment("get_pages_parallel: Некорректный аккаунт '$account'. Используется 'account1' по умолчанию.");
        }
        $account = 'account1';
    }

    if (!limit_requests(count($requests), $account)) {
        throw new Exception("Ошибка ограничения запросов: не удалось добавить " . count($requests) . " запросов для аккаунта $account");
    }

    $mh = curl_multi_init();
    $curl_handles = [];
    $results = [];

    $batch_size = min($rate_limit, count($requests));
    foreach ($requests as $index => $req) {
        $ch = curl_init($req['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:73.0) Gecko/20100101 Firefox/73.0',
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_TIMEOUT => $timeout
        ]);

        if ($req['data']) {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($req['data']) ? json_encode($req['data']) : $req['data']);
            $req['headers'][] = 'Content-Type: application/json';
        }

        if ($req['headers']) curl_setopt($ch, CURLOPT_HTTPHEADER, $req['headers']);
        if ($req['options']) curl_setopt_array($ch, $req['options']);

        curl_multi_add_handle($mh, $ch);
        $curl_handles[$index] = $ch;

        if (($index + 1) % $batch_size === 0) {
            if ($debug_mode) comment("get_pages_parallel [$account]: Выполняется пачка из $batch_size запросов");
            execute_curl_multi($mh, $curl_handles, $results, $account);
      //      usleep(100000);
            $mh = curl_multi_init();
            $curl_handles = [];
        }
    }

    if ($curl_handles) {
        if ($debug_mode) comment("get_pages_parallel [$account]: Выполняется последняя пачка из " . count($curl_handles) . " запросов");
        execute_curl_multi($mh, $curl_handles, $results, $account);
    }

    curl_multi_close($mh);
    return $results;
}

// Выполнение curl_multi
function execute_curl_multi($mh, &$curl_handles, &$results, $account = 'account1') {
    global $debug_mode, $accounts;
    $account = (string)$account;
    if ($debug_mode) {
        comment("execute_curl_multi: Доступные аккаунты: " . json_encode($accounts));
    }
    if (!in_array($account, $accounts, true)) {
        if ($debug_mode) {
            comment("execute_curl_multi: Некорректный аккаунт '$account'. Используется 'account1' по умолчанию.");
        }
        $account = 'account1';
    }

    do {
    $status = curl_multi_exec($mh, $running);

    if ($status !== CURLM_OK) {
        if ($debug_mode) {
            comment("curl_multi_exec вернул ошибку: " . curl_multi_strerror($status));
        }
        break;
    }

    $select_result = curl_multi_select($mh, 1.0); // timeout 1 секунда

    if ($select_result === -1) {
        if ($debug_mode) {
            comment("⚠️ curl_multi_select вернул -1, засыпаем на 10мс");
        }
        usleep(10000); // защита от фриза
    }
} while ($running > 0);

    foreach ($curl_handles as $index => $ch) {
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $response = curl_multi_getcontent($ch);
        $error = curl_errno($ch) ? curl_error($ch) : null;

        $results[$index] = ['response' => $response, 'http_code' => $http_code, 'error' => $error];

        if ($debug_mode && ($error || $http_code < 200 || $http_code >= 300)) {
            comment("get_pages_parallel [$account]: Ошибка для запроса $index: " . ($error ?: "HTTP $http_code"));
        }

        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    $curl_handles = [];
}

// Кешированный запрос к API Euroauto
function get_page_cached($url, $data = null, $headers = [], $options = [], $timeout = 30, $account = 'account1') {
    global $redis, $debug_mode, $accounts;
    $account = (string)$account;
    if ($debug_mode) {
        comment("get_page_cached: Доступные аккаунты: " . json_encode($accounts));
    }
    if (!in_array($account, $accounts, true)) {
        if ($debug_mode) {
            comment("get_page_cached: Некорректный аккаунт '$account'. Используется 'account1' по умолчанию.");
        }
        $account = 'account1';
    }

    $cacheKey = 'api_response:' . md5($url . serialize($data) . serialize($headers));
    if ($redis) {
        $cached = $redis->get($cacheKey);
        if ($cached !== false) {
            if ($debug_mode) comment("get_page_cached [$account]: Ответ для $url взят из кеша");
            return $cached;
        }
    }
    $response = get_page($url, $data, $headers, $options, $timeout, $account);
    if ($redis) {
        $redis->setEx($cacheKey, CACHE_TTL, $response);
        if ($debug_mode) comment("get_page_cached [$account]: Ответ для $url сохранён в кеш");
    }
    return $response;
}

// Транслитерация для генерации slug
function GetInTranslit($string) {
    $replace = [
        "'" => "", "\"" => "",
        "а" => "a", "А" => "a", "б" => "b", "Б" => "b", "в" => "v", "В" => "v",
        "г" => "g", "Г" => "g", "д" => "d", "Д" => "d", "е" => "e", "Е" => "e",
        "ж" => "zh", "Ж" => "zh", "з" => "z", "З" => "z", "и" => "i", "И" => "i",
        "й" => "y", "Й" => "y", "к" => "k", "К" => "k", "л" => "l", "Л" => "l",
        "м" => "m", "М" => "m", "н" => "n", "Н" => "n", "о" => "o", "О" => "o",
        "п" => "p", "П" => "p", "р" => "r", "Р" => "r", "с" => "s", "С" => "s",
        "т" => "t", "Т" => "t", "у" => "u", "У" => "u", "ф" => "f", "Ф" => "f",
        "х" => "h", "Х" => "h", "ц" => "c", "Ц" => "c", "ч" => "ch", "Ч" => "ch",
        "ш" => "sh", "Ш" => "sh", "щ" => "sch", "Щ" => "sch", "ъ" => "", "Ъ" => "",
        "ы" => "y", "Ы" => "y", "ь" => "", "Ь" => "", "э" => "e", "Э" => "e",
        "ю" => "yu", "Ю" => "yu", "я" => "ya", "Я" => "ya", "і" => "i", "І" => "i",
        "ї" => "yi", "Ї" => "yi", "є" => "e", "Є" => "e"
    ];
    return iconv("UTF-8", "UTF-8//IGNORE", strtr($string, $replace));
}

// Генерация slug для OpenCart
function encodestring($st) {
    $st = GetInTranslit($st);
    $st = str_replace(" ", "-", $st);
    $st = preg_replace('/[^a-z\d\-_]/i', '', $st);
    $st = mb_strtolower($st, "UTF-8");
    $st = str_replace("_", "-", $st);
    while (strpos($st, '--') !== false) $st = str_replace('--', '-', $st);
    return trim($st, '-');
}

// Кешированная генерация slug
function encodestring_cached($st) {
    global $redis, $debug_mode;
    $cacheKey = 'encodestring:' . md5($st);
    if ($redis) {
        $result = $redis->get($cacheKey);
        if ($result !== false) {
            if ($debug_mode) comment("encodestring_cached: Slug для '$st' взят из кеша");
            return $result;
        }
    }
    $result = encodestring($st);
    if ($redis) {
        $redis->setEx($cacheKey, CACHE_TTL, $result);
        if ($debug_mode) comment("encodestring_cached: Slug для '$st' сохранён в кеш");
    }
    return $result;
}

// Синхронизация моделей и марок с OpenCart
function markmodel_to_dbi($cat, $par, $parents, $image = null) {
    global $dbcnx, $redis, $debug_mode;

    $par = $par === '' ? 0 : $par;
    $cacheKey = 'markmodel:' . md5($cat . '_' . $par);
    if ($redis && ($cat_id = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("$cat - mark/model найден в кеше. ID = $cat_id");
        return $cat_id;
    }

    $cat_id = 0;
    $q = db_queryi("SELECT model_id FROM oc_model_description WHERE name = '" . escape($cat) . "'");
    while ($qr = mysqli_fetch_assoc($q)) {
        $cat_id1 = $qr['model_id'];
        if ($row = mysqli_fetch_assoc(db_queryi("SELECT model_id FROM oc_model WHERE parent_id = '$par' AND model_id = '$cat_id1'"))) {
            $cat_id = $cat_id1;
        }
    }

    if (!$cat_id) {
        // Формируем meta_title заранее для process_image
        $meta = $par == 0
            ? ['title' => "Разборка $cat | Купить запчасти в %CITY_PC%"]
            : (function($cat, $par) {
                $brand = mysqli_fetch_assoc(db_queryi("SELECT name FROM oc_model_description WHERE model_id = '$par' AND language_id = '1'"))['name'] ?? '';
                return ['title' => "Разборка $brand $cat | Купить запчасти $brand в %CITY_PC%"];
            })($cat, $par);
        $meta_title = $meta['title'];

        // Обрабатываем изображение с помощью process_image
        $image_url = '';
        if ($image) {
            $image_url = process_image($image, $cat_id ?: 'temp', $meta_title);
            if (!$image_url) {
                comment("Ошибка обработки изображения для модели: Name=$cat, URL=$image, используется заглушка");
                $image_url = 'image/placeholder.webp';
            } else {
                comment("Изображение обработано и сохранено: Name=$cat, Path=$image_url");
            }
        }

        db_queryi("INSERT INTO oc_model (parent_id, status, `column`, image) VALUES ('$par', '1', '1', '" . escape($image_url) . "')");
        $cat_id = mysqli_insert_id($dbcnx);

        // Генерация базового slug
        if ($par == 0) {
            $base_slug = encodestring_cached($cat);
        } else {
            $parent_name = mysqli_fetch_assoc(db_queryi("SELECT name FROM oc_model_description WHERE model_id = '$par' AND language_id = '1'"))['name'] ?? '';
            $base_slug = encodestring_cached($parent_name . '-' . $cat);
        }

        // Поиск уникального slug с использованием Redis
        $set_key = "used_slugs:1:0";
        $attempt = 1;
        $slug = $base_slug;
        $inserted = false;

        while (!$inserted) {
            if ($redis) {
                // Проверяем, есть ли slug в Redis, и пытаемся добавить
                $is_unique_in_redis = $redis->sAdd($set_key, $slug);
                $redis->expire($set_key, 604800); // Устанавливаем TTL 1 неделя
                if ($is_unique_in_redis) {
                    // Slug добавлен в Redis как уникальный, проверяем базу данных
                    $result = db_queryi("INSERT INTO oc_seo_url (language_id, query, keyword) VALUES ('1', 'model_id=$cat_id', '" . escape($slug) . "')");
                    if ($result) {
                        $inserted = true; // Успешно вставлено в базу
                    } else if (mysqli_errno($dbcnx) == 1062) {
                        // Slug уже существует в базе, удаляем из Redis и пробуем следующий
                        $redis->sRem($set_key, $slug);
                        $attempt++;
                        $slug = $base_slug . '-' . $attempt;
                    } else {
                        comment("Ошибка при вставке SEO URL: " . mysqli_error($dbcnx));
                        break;
                    }
                } else {
                    // Slug уже есть в Redis, пробуем следующий
                    $attempt++;
                    $slug = $base_slug . '-' . $attempt;
                }
            } else {
                // Redis недоступен, работаем напрямую с базой данных
                $result = db_queryi("INSERT INTO oc_seo_url (language_id, query, keyword) VALUES ('1', 'model_id=$cat_id', '" . escape($slug) . "')");
                if ($result) {
                    $inserted = true;
                } else if (mysqli_errno($dbcnx) == 1062) {
                    $attempt++;
                    $slug = $base_slug . '-' . $attempt;
                } else {
                    comment("Ошибка при вставке SEO URL: " . mysqli_error($dbcnx));
                    break;
                }
            }
        }

        // Полное формирование meta-данных
        $meta = $par == 0
            ? [
                'title' => "Разборка $cat | Купить запчасти в %CITY_PC%",
                'desc' => "Бу запчасти $cat с разборки. Оригинальные детали с проверкой по VIN, гарантия совместимости. Быстрая доставка по %ZONE_PC%, %COUNTRY_PC%. Каталог с фото, онлайн-подбор.",
                'keyword' => "разборка " . mb_strtolower($cat) . ", купить запчасти с разборки " . mb_strtolower($cat),
                'h1' => "бу запчасти $cat",
                'desc_with_img' => $image_url ? '<img src="' . escape($image_url) . '" width="180" height="90" alt="Разбор ' . $cat . '" title="Разбор ' . $cat . '" />' : $cat
            ]
            : (function($cat, $par) {
                $brand = mysqli_fetch_assoc(db_queryi("SELECT name FROM oc_model_description WHERE model_id = '$par' AND language_id = '1'"))['name'] ?? '';
                return [
                    'title' => "Разборка $brand $cat | Купить запчасти $brand в %CITY_PC%",
                    'desc' => "Купить бу запчасти с разборки $brand $cat. Телефон авторазборки в %CITY_PC%. Оригинальные детали с проверкой по VIN, гарантия совместимости. Быстрая доставка по %ZONE_PC%, %COUNTRY_PC%. Каталог с фото, онлайн-подбор.",
                    'keyword' => "разборка $brand " . mb_strtolower($cat) . ", разбор " . mb_strtolower($cat) . " в %CITY_PC%, купить запчасти с разбора для $brand",
                    'h1' => "Запчасти с разборки $brand $cat",
                    'desc_with_img' => "<div style=\"text-align:left;\"><p>$brand $cat</p><div><img src=\"$image_url\" style=\"width: 180px; display: block; margin-top: 10px;\"></div></div>",

                ];
            })($cat, $par);

        db_queryi("INSERT INTO oc_model_description (model_id, language_id, name, description, meta_description, meta_keyword, meta_h1, meta_title) VALUES ('$cat_id', '1', '" . escape($cat) . "', '" . escape($meta['desc_with_img']) . "', '" . escape($meta['desc']) . "', '" . escape($meta['keyword']) . "', '" . escape($meta['h1']) . "', '" . escape($meta['title']) . "')");

        $l = 0;
        if (empty($parents[0])) {
            db_queryi("INSERT INTO oc_model_path (model_id, path_id) VALUES ('$cat_id', '$par')");
        } else {
            foreach ($parents as $p) {
                db_queryi("INSERT INTO oc_model_path (model_id, path_id, level) VALUES ('$cat_id', '$p', '$l')");
                $l++;
            }
        }
        db_queryi("INSERT INTO oc_model_path (model_id, path_id, level) VALUES ('$cat_id', '$cat_id', '$l')");

        $stores = array_column(mysqli_fetch_all(db_queryi("SELECT store_id FROM oc_store"), MYSQLI_ASSOC), 'store_id');
        if (!in_array(0, $stores)) $stores[] = 0;
        foreach ($stores as $store_id) {
            db_queryi("INSERT IGNORE INTO oc_model_to_store (model_id, store_id) VALUES ('$cat_id', '$store_id')");
            db_queryi("INSERT IGNORE INTO oc_model_to_layout (model_id, store_id, layout_id) VALUES ('$cat_id', '$store_id', '0')");
        }

        if ($debug_mode) comment("$cat - mark/model ADDED. ID = $cat_id");
    } else if ($image) {
        
        // Обрабатываем изображение для существующей модели
        $meta = $par == 0
            ? ['title' => "Разборка $cat | Купить запчасти в %CITY_PC%"]
            : (function($cat, $par) {
                $brand = mysqli_fetch_assoc(db_queryi("SELECT name FROM oc_model_description WHERE model_id = '$par' AND language_id = '1'"))['name'] ?? '';
                return ['title' => "Разборка $brand $cat | Купить запчасти $brand в %CITY_PC%"];
            })($cat, $par);
        $meta_title = $meta['title'];

        $image_url = process_image($image, $cat_id, $meta_title);
        if (!$image_url) {
            comment("Ошибка обработки изображения для модели: Name=$cat, ID=$cat_id, URL=$image, используется заглушка");
            $image_url = 'image/placeholder.webp';
        } else {
            comment("Изображение обработано и сохранено: Name=$cat, ID=$cat_id, Path=$image_url");
        }

        $current_image = mysqli_fetch_assoc(db_queryi("SELECT image FROM oc_model WHERE model_id = '$cat_id'"))['image'] ?? '';
        if ($current_image != $image_url) {
            if ($debug_mode) comment("Обновление изображения для модели: Name=$cat, ID=$cat_id, Old Path=$current_image, New Path=$image_url");
            $result = db_queryi("UPDATE oc_model SET image = '" . escape($image_url) . "' WHERE model_id = '$cat_id'");
            if ($result) {
                if ($debug_mode) comment("$cat - mark/model UPDATED with new image path. ID = $cat_id");
            } else {
                comment("Ошибка при обновлении изображения в базе: Name=$cat, ID=$cat_id, Path=$image_url, Error=" . mysqli_error($dbcnx));
            }
        } else {
            if ($debug_mode) comment("Изображение не обновлено, так как совпадает: Name=$cat, ID=$cat_id, Path=$image_url");
        }
    } else {
        if ($debug_mode) comment("Изображение не передана или не обработано для существующей модели: Name=$cat, ID=$cat_id");
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $cat_id);
    return $cat_id;
}

// Синхронизация категорий с OpenCart
function cat_to_dbi($cat, $par, $parents) {
    global $dbcnx, $redis, $debug_mode;

    $par = $par === '' ? 0 : $par;
    $cacheKey = 'cat:' . md5($cat . '_' . $par);
    if ($redis && ($cat_id = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("$cat - категория найдена в кеше. ID = $cat_id");
        return $cat_id;
    }

    $cat_id = 0;
    $q = db_queryi("SELECT category_id FROM oc_category_description WHERE name = '" . escape($cat) . "'");
    while ($qr = mysqli_fetch_assoc($q)) {
        $cat_id1 = $qr['category_id'];
        if ($row = mysqli_fetch_assoc(db_queryi("SELECT category_id FROM oc_category WHERE parent_id = '$par' AND category_id = '$cat_id1'"))) {
            $cat_id = $cat_id1;
        }
    }

    if (!$cat_id) {
        db_queryi("INSERT INTO oc_category (parent_id, status, `column`) VALUES ('$par', '1', '1')");
        $cat_id = mysqli_insert_id($dbcnx);

        $slug = encodestring_cached($cat_id . '-' . $cat);
        $meta_title_ru = $par == 0 ? "Разборка $cat | Купить с разборки" : (mysqli_fetch_assoc(db_queryi("SELECT name FROM oc_category_description WHERE category_id = '$par' AND language_id = '1'"))['name'] ?? $cat);

        db_queryi("INSERT INTO oc_category_description (category_id, language_id, name, meta_title) VALUES ('$cat_id', '1', '" . escape($cat) . "', '" . escape("Разбор $cat | Купить запчасти с разбора $meta_title_ru") . "')");

        $l = 0;
        if (empty($parents[0])) {
            db_queryi("INSERT INTO oc_category_path (category_id, path_id) VALUES ('$cat_id', '$par')");
        } else {
            foreach ($parents as $p) {
                db_queryi("INSERT INTO oc_category_path (category_id, path_id, level) VALUES ('$cat_id', '$p', '$l')");
                $l++;
            }
        }
        db_queryi("INSERT INTO oc_category_path (category_id, path_id, level) VALUES ('$cat_id', '$cat_id', '$l')");

        $stores = array_column(mysqli_fetch_all(db_queryi("SELECT store_id FROM oc_store"), MYSQLI_ASSOC), 'store_id');
        if (!in_array(0, $stores)) $stores[] = 0;
        foreach ($stores as $store_id) {
            db_queryi("INSERT IGNORE INTO oc_category_to_store (category_id, store_id) VALUES ('$cat_id', '$store_id')");
            db_queryi("INSERT IGNORE INTO oc_category_to_layout (category_id, store_id, layout_id) VALUES ('$cat_id', '$store_id', '0')");
        }

        db_queryi("INSERT INTO oc_seo_url (language_id, query, keyword) VALUES ('1', 'category_id=$cat_id', '" . $slug . "')");

        if ($debug_mode) comment("$cat - категория ADDED. ID = $cat_id");
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $cat_id);
    return $cat_id;
}

// Синхронизация брендов с OpenCart
function brand_to_dbi($cat, $pref = 'oc') {
    global $dbcnx, $redis, $debug_mode;
    $cacheKey = 'brand:' . md5($cat);
    if ($redis && ($cat_id = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("$cat - бренд найден в кеше. ID = $cat_id");
        return $cat_id;
    }

    $cat_id = mysqli_fetch_assoc(db_queryi("SELECT manufacturer_id FROM " . $pref . "_manufacturer WHERE name = '" . escape($cat) . "'"))['manufacturer_id'] ?? 0;
    if (!$cat_id) {
        db_queryi("INSERT INTO " . $pref . "_manufacturer (name, sort_order, image) VALUES ('" . escape($cat) . "', '0', '')");
        $cat_id = mysqli_insert_id($dbcnx);
        db_queryi("INSERT INTO " . $pref . "_manufacturer_description (manufacturer_id, language_id, description, meta_description, meta_keyword) VALUES ('$cat_id', '1', '" . escape($cat) . "', '', '')");
        db_queryi("INSERT INTO " . $pref . "_manufacturer_to_store (manufacturer_id, store_id) VALUES ('$cat_id', '0')");
        if ($debug_mode) comment("$cat - brand ADDED. ID = $cat_id");
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $cat_id);
    return $cat_id;
}

// Синхронизация атрибутов с OpenCart
function attr_to_dbi($cat) {
    global $dbcnx, $redis, $debug_mode;
    $cacheKey = 'attribute:' . md5($cat);
    if ($redis && ($cat_id = $redis->get($cacheKey)) !== false) return $cat_id;

    $cat_id = mysqli_fetch_assoc(db_queryi("SELECT attribute_id FROM oc_attribute_description WHERE name = '" . escape($cat) . "'"))['attribute_id'] ?? 0;
    if (!$cat_id) {
        db_queryi("INSERT INTO oc_attribute (attribute_group_id) VALUES ('8')");
        $cat_id = mysqli_insert_id($dbcnx);
        db_queryi("INSERT INTO oc_attribute_description (attribute_id, language_id, name) VALUES ('$cat_id', '1', '" . escape($cat) . "')");
        if ($debug_mode) comment("$cat - attribute ADDED. ID = $cat_id");
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $cat_id);
    return $cat_id;
}

// Синхронизация значений фильтров с OpenCart
function filter_value_to_dbi($name, $filter_id) {
    global $dbcnx, $redis, $debug_mode;
    $cacheKey = 'filter_value:' . md5($name . '_' . $filter_id);
    if ($redis && ($filter_value_id = $redis->get($cacheKey)) !== false) return $filter_value_id;

    $filter_value_id = mysqli_fetch_assoc(db_queryi("SELECT filter_id FROM oc_filter_description WHERE name = '" . escape($name) . "' AND filter_group_id = '$filter_id'"))['filter_id'] ?? 0;
    if (!$filter_value_id) {
        db_queryi("INSERT INTO oc_filter (filter_group_id) VALUES ('$filter_id')");
        $filter_value_id = mysqli_insert_id($dbcnx);
        db_queryi("INSERT INTO oc_filter_description (filter_id, language_id, name, filter_group_id) VALUES ('$filter_value_id', '1', '" . escape($name) . "', '$filter_id')");
        if ($debug_mode) comment("$name - filter ADDED. ID = $filter_value_id");
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $filter_value_id);
    return $filter_value_id;
}

// Преобразование первой буквы в верхний регистр
function my_mb_ucfirst($str) {
    $fc = mb_strtoupper(mb_substr($str, 0, 1, 'UTF-8'), 'UTF-8');
    return $fc . mb_substr($str, 1, null, 'UTF-8');
}

// Синхронизация клиентов с OpenCart
function customer_to_db($res) {
    global $dbcnx, $debug_mode;
    $q = db_queryi("SELECT customer_id FROM oc_customer WHERE firstname = '" . escape($res['firstName']) . "' AND lastname = '" . escape($res['lastName']) . "' AND telephone = '" . escape($res['cellPhone']) . "'");
    $id = mysqli_fetch_assoc($q)['customer_id'] ?? 0;
    if (!$id) {
        $res['date'] = date('Y-m-d H:i:s');
        db_queryi("INSERT INTO oc_customer (firstname, lastname, telephone, customer_group_id, language_id, status, approved, date_added) VALUES ('" . escape($res['firstName']) . "', '" . escape($res['lastName']) . "', '" . escape($res['cellPhone']) . "', '1', '1', '1', '1', '" . $res['date'] . "')");
        $id = mysqli_insert_id($dbcnx);
        if ($debug_mode) comment("Клиент {$res['firstName']} {$res['lastName']} ADDED. ID = $id");
    }
    return $id;
}

// Перевод названий автомобилей
function translateCarName($manufacturer, $model, $years = []) {
    global $brandTranslations, $modelTranslations, $redis, $debug_mode;

    $cacheKey = 'translation:' . md5($manufacturer . '|' . $model . '|' . serialize($years));
    if ($redis && ($cachedResult = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("translateCarName: Возвращён результат из кеша для '$manufacturer $model': '$cachedResult'");
        return $cachedResult;
    }

    $translatedBrand = ($brandTranslations[$manufacturer] ?? $manufacturer);
    $translatedBrand = my_mb_ucfirst($translatedBrand);

    $modelOriginal = trim($model);
    $translatedModel = ($modelTranslations[$modelOriginal] ?? $modelOriginal);
    $translatedModel = my_mb_ucfirst($translatedModel);

    $translatedName = trim("$translatedBrand $translatedModel");
    if ($years && isset($years[0]) && isset($years[1])) $translatedName .= ' ' . $years[0] . '-' . $years[1];
    elseif ($years && isset($years[0])) $translatedName .= ' ' . $years[0];

    if ($redis) {
        try {
            $redis->setEx($cacheKey, CACHE_TTL, $translatedName);
            if ($debug_mode) comment("translateCarName: Результат '$translatedName' сохранён в кеш");
        } catch (Exception $e) {
            comment("translateCarName: Ошибка записи в Redis: " . $e->getMessage());
        }
    }

    return $translatedName;
}

// Возвращает годы выпуска модели с кэшированием
function get_model_years_cached($model_id, $model_name, $headers, $account, $type) {
    global $redis, $debug_mode;

    $cacheKey = 'model_years:' . $model_id;
    if ($redis && ($cached = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("get_model_years_cached: данные для $model_id взяты из кеша");
        return $cached;
    }

    $years = [];
    $offers_url = 'https://whls.euroauto.ru/api/offers/vehicles/models/' . $model_id . '/' . $type;
    $p = safe_get_page($offers_url, null, $headers, [], 8, $account);
    $offers_data = json_decode($p, true);
    if (!empty($offers_data['data']['products']) && !empty($offers_data['data']['products'][0]['id'])) {
        $product_id = $offers_data['data']['products'][0]['id'];
        $p = safe_get_page('https://whls.euroauto.ru/api/products/' . $product_id, null, $headers, [], 8, $account);
        $product_data = json_decode($p, true);
        $compatibility = $product_data['data']['compatibility']['vehicle']['models'] ?? [];
        foreach ($compatibility as $vehicle) {
            $clean_model_name = str_replace([' [', ']'], '', $model_name);
            if (stripos($vehicle['name'], $clean_model_name) !== false) {
                $years = $vehicle['years'] ?? [];
                break;
            }
        }
    }

    if ($redis) {
        try {
            $redis->setEx($cacheKey, CACHE_TTL, $years);
            if ($debug_mode) comment("get_model_years_cached: данные для $model_id сохранены в кеш");
        } catch (Exception $e) {
            if ($debug_mode) comment("get_model_years_cached: ошибка Redis - " . $e->getMessage());
        }
    }

    return $years;
}

// Функция для пакетного получения информации о предложениях через v3/offers API
function fetch_offers_batch($offer_ids, $headers, $account = 'account1') {
    global $debug_mode;
    
    if (empty($offer_ids)) {
        return [];
    }
    
    // API позволяет максимум 10 offer_ids за запрос
    $batch_size = 10;
    $all_offers = [];
    
    $batches = array_chunk($offer_ids, $batch_size);
    
    foreach ($batches as $batch) {
        $query_params = [];
        foreach ($batch as $offer_id) {
            $query_params[] = 'offer_ids[]=' . urlencode($offer_id);
        }
        
        $url = 'https://whls.euroauto.ru/api/v3/offers?' . implode('&', $query_params);
        
        if ($debug_mode) {
            comment("fetch_offers_batch: Запрос к API для " . count($batch) . " предложений");
        }
        
        $response = safe_get_page($url, null, $headers, [], 8, $account);
        $data = json_decode($response, true);
        
        if (isset($data['data']['offers']) && is_array($data['data']['offers'])) {
            foreach ($data['data']['offers'] as $offer) {
                $all_offers[] = $offer;
            }
        }
        
        // Небольшая задержка между пакетными запросами
        if (count($batches) > 1) {
            usleep(100000); // 100ms
        }
    }
    
    if ($debug_mode) {
        comment("fetch_offers_batch: Получено " . count($all_offers) . " предложений из " . count($offer_ids) . " запрошенных");
    }
    
    return $all_offers;
}

// Функция для кэширования информации о предложениях
function get_offers_cached($offer_ids, $headers, $account = 'account1') {
    global $redis, $debug_mode;
    
    if (empty($offer_ids)) {
        return [];
    }
    
    $cached_offers = [];
    $missing_offer_ids = [];
    
    // Проверяем кэш для каждого offer_id
    if ($redis) {
        foreach ($offer_ids as $offer_id) {
            $cache_key = "offer:$offer_id";
            $cached_data = $redis->get($cache_key);
            
            if ($cached_data !== false) {
                $cached_offers[$offer_id] = json_decode($cached_data, true);
                if ($debug_mode) {
                    comment("get_offers_cached: Предложение $offer_id получено из кэша");
                }
            } else {
                $missing_offer_ids[] = $offer_id;
            }
        }
    } else {
        $missing_offer_ids = $offer_ids;
    }
    
    // Получаем недостающие предложения через API
    if (!empty($missing_offer_ids)) {
        $fresh_offers = fetch_offers_batch($missing_offer_ids, $headers, $account);
        
        foreach ($fresh_offers as $offer) {
            $offer_id = $offer['id'] ?? null;
            if ($offer_id) {
                $cached_offers[$offer_id] = $offer;
                
                // Сохраняем в кэш на 1 час
                if ($redis) {
                    $cache_key = "offer:$offer_id";
                    $redis->setEx($cache_key, 3600, json_encode($offer));
                    if ($debug_mode) {
                        comment("get_offers_cached: Предложение $offer_id сохранено в кэш");
                    }
                }
            }
        }
    }
    
    return $cached_offers;
}

// Функция для кэширования данных о продуктах
function get_product_cached($product_id, $headers, $account = 'account1') {
    global $redis, $debug_mode;
    
    $cache_key = "product:$product_id";
    
    // Проверяем кэш
    if ($redis && ($cached_data = $redis->get($cache_key)) !== false) {
        if ($debug_mode) {
            comment("get_product_cached: Продукт $product_id получен из кэша");
        }
        return json_decode($cached_data, true);
    }
    
    // Получаем данные через API
    $url = "https://whls.euroauto.ru/api/products/$product_id";
    $response = safe_get_page($url, null, $headers, [], 8, $account);
    
    if ($response) {
        $data = json_decode($response, true);
        
        // Сохраняем в кэш на 6 часов
        if ($redis && $data) {
            $redis->setEx($cache_key, 21600, $response);
            if ($debug_mode) {
                comment("get_product_cached: Продукт $product_id сохранен в кэш");
            }
        }
        
        return $data;
    }
    
    return null;
}

// Функция для пакетного кэширования продуктов
function cache_products_batch($product_ids, $headers, $account = 'account1') {
    global $redis, $debug_mode;
    
    if (empty($product_ids)) {
        return [];
    }
    
    $cached_products = [];
    $missing_product_ids = [];
    
    // Проверяем кэш для каждого product_id
    if ($redis) {
        foreach ($product_ids as $product_id) {
            $cache_key = "product:$product_id";
            $cached_data = $redis->get($cache_key);
            
            if ($cached_data !== false) {
                $cached_products[$product_id] = json_decode($cached_data, true);
                if ($debug_mode) {
                    comment("cache_products_batch: Продукт $product_id получен из кэша");
                }
            } else {
                $missing_product_ids[] = $product_id;
            }
        }
    } else {
        $missing_product_ids = $product_ids;
    }
    
    // Получаем недостающие продукты через параллельные запросы
    if (!empty($missing_product_ids)) {
        $product_urls = [];
        foreach ($missing_product_ids as $product_id) {
            $product_urls[] = "https://whls.euroauto.ru/api/products/$product_id";
        }
        
        $responses = fetch_products_parallel($product_urls, $headers, 1000, $account);
        
        foreach ($missing_product_ids as $index => $product_id) {
            if (isset($responses[$index]) && $responses[$index]['http_code'] == 200) {
                $data = json_decode($responses[$index]['response'], true);
                $cached_products[$product_id] = $data;
                
                // Сохраняем в кэш на 6 часов
                if ($redis && $data) {
                    $cache_key = "product:$product_id";
                    $redis->setEx($cache_key, 21600, $responses[$index]['response']);
                    if ($debug_mode) {
                        comment("cache_products_batch: Продукт $product_id сохранен в кэш");
                    }
                }
            }
        }
    }
    
    return $cached_products;
}

// Функция для отображения статистики кэширования
function display_cache_stats() {
    global $redis, $debug_mode;
    
    if (!$redis || !$debug_mode) {
        return;
    }
    
    try {
        $product_keys = $redis->keys('product:*');
        $offer_keys = $redis->keys('offer:*');
        $token_keys = $redis->keys('api_token:*');
        
        $stats = [
            'products_cached' => count($product_keys),
            'offers_cached' => count($offer_keys), 
            'tokens_cached' => count($token_keys)
        ];
        
        comment("=== СТАТИСТИКА КЭШИРОВАНИЯ ===");
        comment("Продукты в кэше: " . $stats['products_cached']);
        comment("Предложения в кэше: " . $stats['offers_cached']);
        comment("Токены в кэше: " . $stats['tokens_cached']);
        comment("===============================");
        
    } catch (Exception $e) {
        comment("Ошибка получения статистики кэша: " . $e->getMessage());
    }
}

// Функция для очистки устаревшего кэша
function cleanup_expired_cache() {
    global $redis, $debug_mode;
    
    if (!$redis) {
        return;
    }
    
    try {
        // Получаем все ключи и проверяем их TTL
        $all_keys = $redis->keys('*');
        $expired_count = 0;
        
        foreach ($all_keys as $key) {
            $ttl = $redis->ttl($key);
            if ($ttl === -1) { // Ключ без TTL
                // Устанавливаем TTL для старых ключей
                if (strpos($key, 'product:') === 0) {
                    $redis->expire($key, 21600); // 6 часов для продуктов
                } elseif (strpos($key, 'offer:') === 0) {
                    $redis->expire($key, 3600); // 1 час для предложений
                } elseif (strpos($key, 'api_token:') === 0) {
                    $redis->expire($key, 3600); // 1 час для токенов
                }
            }
        }
        
        if ($debug_mode) {
            comment("cleanup_expired_cache: Обработано " . count($all_keys) . " ключей кэша");
        }
        
    } catch (Exception $e) {
        if ($debug_mode) {
            comment("cleanup_expired_cache: Ошибка - " . $e->getMessage());
        }
    }
}

// Получение токена Euroauto с кэшированием
function get_token_cached($account) {
    global $redis, $credentials, $debug_mode;

    $cacheKey = 'api_token:' . $account;
    if ($redis && ($token = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("get_token_cached: токен для $account из кеша");
        return $token;
    }

    $p = safe_get_page('https://whls.euroauto.ru/api/auth', 'login=' . $credentials[$account]['login'] . '&password=' . $credentials[$account]['password'], ['Accept: application/json'], [], 8, $account);
    $token_ar = json_decode($p, true);
    $token = $token_ar['data']['token'] ?? '';

    if ($redis && $token) {
        try {
            $redis->setEx($cacheKey, TOKEN_TTL, $token);
            if ($debug_mode) comment("get_token_cached: токен для $account сохранён в кеш");
        } catch (Exception $e) {
            if ($debug_mode) comment("get_token_cached: ошибка Redis - " . $e->getMessage());
        }
    }

    return $token;
}

// Получение списка производителей с кэшированием
function get_manufacturers_cached($token, $account = 'account1') {
    global $redis, $debug_mode;

    $cacheKey = 'manufacturers_list';
    if ($redis && ($list = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment('get_manufacturers_cached: данные взяты из кеша');
        return $list;
    }

    $headers = ['Accept: application/json', 'Authorization: Bearer ' . $token];
    $p = safe_get_page('https://whls.euroauto.ru/api/vehicles/manufacturers', null, $headers, [], 8, $account);
    $list = json_decode($p, true);

    if ($redis) {
        try {
            $redis->setEx($cacheKey, CACHE_TTL, $list);
            if ($debug_mode) comment('get_manufacturers_cached: данные сохранены в кеш');
        } catch (Exception $e) {
            if ($debug_mode) comment('get_manufacturers_cached: ошибка Redis - ' . $e->getMessage());
        }
    }


    return $list;
}

// Конвертация изображения во формат WebP
function convert_to_webp($src, $dst) {
    if (class_exists('Imagick')) {
        try {
            $imagick = new Imagick($src);
            $imagick->setImageFormat('webp');
            $imagick->setImageCompressionQuality(75);
            $imagick->writeImage($dst);
            $imagick->clear();
            return file_exists($dst);
        } catch (Exception $e) {
            comment('Imagick error: ' . $e->getMessage());
            return false;
        }
    } else {
        $cmd = 'cwebp -quiet -q 75 ' . escapeshellarg($src) . ' -o ' . escapeshellarg($dst);
        exec($cmd, $out, $ret);
        if ($ret !== 0) {
            comment('cwebp error: ' . implode(" ", $out));
            return false;
        }
        return file_exists($dst);
    }
}

function process_product_images_parallel($images, $manufacturer, $model, $sku, $product_name, $mpn) {
    global $debug_mode;

    $base_dir = '/var/www/fastuser/data/www/lemarkauto.ru/image/catalog/products/';
    $base_path = 'catalog/products/';
    $results = [];

    // Проверка и транслитерация
    $brand_slug = !empty($manufacturer) ? encodestring($manufacturer) : 'unknown';
    $model_slug = !empty($model) ? encodestring($model) : 'unknown';
    $sku_slug = !empty($sku) ? encodestring($sku) : 'unknown';

    // Формирование пути
    $image_dir = $base_dir . $brand_slug . '/' . $model_slug . '/' . $sku_slug . '/';
    $image_base_path = $base_path . $brand_slug . '/' . $model_slug . '/' . $sku_slug . '/';

    // Создание директории
    if (!file_exists($image_dir)) {
        if (!mkdir($image_dir, 0755, true)) {
            comment("Ошибка: Не удалось создать директорию: $image_dir");
            return [];
        }
        if ($debug_mode) comment("Директория создана: $image_dir");
    }

    if (!is_writable($image_dir)) {
        comment("Ошибка: Директория $image_dir недоступна для записи");
        return [];
    }

    // Подготовка запросов для curl_multi
    $requests = [];
    foreach ($images as $index => $image_data) {
        $image_url = $image_data['url'];
        $image_index = $image_data['is_main'] ? 0 : $image_data['sort_order'];
        $extension = pathinfo(parse_url($image_url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
        $image_filename_base = encodestring($product_name . '-' . $manufacturer . '-' . $model);
        if (!empty($mpn)) {
            $image_filename_base .= '-' . encodestring($mpn);
        }
        $image_filename = $image_index > 0 ? $image_filename_base . '-' . $image_index . '.webp' : $image_filename_base . '.webp';
        $local_image_path = $image_base_path . $image_filename;
        $full_image_path = $image_dir . $image_filename;

        // Проверка, существует ли файл
        if (file_exists($full_image_path)) {
            if ($debug_mode) comment("Изображение уже существует: SKU=$sku_slug, Path=$local_image_path");
            $results[$index] = ['path' => $local_image_path, 'sort_order' => $image_data['sort_order'], 'is_main' => $image_data['is_main']];
            continue;
        }

        $requests[$index] = [
            'url' => $image_url,
            'headers' => [],
            'data' => null,
            'options' => [
                CURLOPT_FOLLOWLOCATION => 1,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
            ],
            'image_index' => $image_index,
            'extension' => $extension,
            'full_image_path' => $full_image_path,
            'local_image_path' => $local_image_path,
            'sort_order' => $image_data['sort_order'],
            'is_main' => $image_data['is_main']
        ];
    }

    if (empty($requests)) {
        return $results;
    }

    // Параллельное выполнение запросов батчами
    $mh = curl_multi_init();
    $curl_handles = [];
    $batch_size = 20; // количество одновременных запросов
    foreach ($requests as $index => $req) {
        $ch = curl_init($req['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => 1,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
        ]);
        if ($req['headers']) curl_setopt($ch, CURLOPT_HTTPHEADER, $req['headers']);
        if ($req['options']) curl_setopt_array($ch, $req['options']);
        curl_multi_add_handle($mh, $ch);
        $curl_handles[$index] = $ch;

        if (count($curl_handles) >= $batch_size) {
           do {
    $status = curl_multi_exec($mh, $running);

    if ($status !== CURLM_OK) {
        if ($debug_mode) {
            comment("curl_multi_exec вернул ошибку: " . curl_multi_strerror($status));
        }
        break;
    }

    $select_result = curl_multi_select($mh, 1.0); // timeout 1 секунда

    if ($select_result === -1) {
        if ($debug_mode) {
            comment("⚠️ curl_multi_select вернул -1, засыпаем на 10мс");
        }
        usleep(10000); // защита от фриза
    }
} while ($running > 0);

            foreach ($curl_handles as $i => $handle) {
                $http_code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
                $response = curl_multi_getcontent($handle);
                $error = curl_errno($handle) ? curl_error($handle) : null;
                $req_h = $requests[$i];

                if ($http_code != 200 || $error || !$response) {
                    comment("Ошибка загрузки изображения: SKU=$sku_slug, URL={$req_h['url']}, HTTP=$http_code, Error=" . ($error ?: 'Unknown'));
                    curl_multi_remove_handle($mh, $handle);
                    curl_close($handle);
                    continue;
                }

                $temp_file = $image_dir . 'temp_' . uniqid() . '.' . $req_h['extension'];
                if (file_put_contents($temp_file, $response) === false) {
                    comment("Ошибка сохранения временного файла: SKU=$sku_slug, Temp Path=$temp_file");
                    curl_multi_remove_handle($mh, $handle);
                    curl_close($handle);
                    continue;
                }

                $saved = convert_to_webp($temp_file, $req_h['full_image_path']);
                unlink($temp_file);

                if (!$saved || !file_exists($req_h['full_image_path'])) {
                    comment("Ошибка сохранения изображения: SKU=$sku_slug, Path={$req_h['full_image_path']}");
                    curl_multi_remove_handle($mh, $handle);
                    curl_close($handle);
                    continue;
                }

                if ($debug_mode) comment("Изображение сохранено: SKU=$sku_slug, Path={$req_h['local_image_path']}, Размер=" . filesize($req_h['full_image_path']) . " байт");
                $results[$i] = [
                    'path' => $req_h['local_image_path'],
                    'sort_order' => $req_h['sort_order'],
                    'is_main' => $req_h['is_main']
                ];

                curl_multi_remove_handle($mh, $handle);
                curl_close($handle);
            }

            $mh = curl_multi_init();
            $curl_handles = [];
        }
    }

    if ($curl_handles) {
        do {
    $status = curl_multi_exec($mh, $running);

    if ($status !== CURLM_OK) {
        if ($debug_mode) {
            comment("curl_multi_exec вернул ошибку: " . curl_multi_strerror($status));
        }
        break;
    }

    $select_result = curl_multi_select($mh, 1.0); // timeout 1 секунда

    if ($select_result === -1) {
        if ($debug_mode) {
            comment("⚠️ curl_multi_select вернул -1, засыпаем на 10мс");
        }
        usleep(10000); // защита от фриза
    }
} while ($running > 0);

        foreach ($curl_handles as $i => $handle) {
            $http_code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $response = curl_multi_getcontent($handle);
            $error = curl_errno($handle) ? curl_error($handle) : null;
            $req_h = $requests[$i];

            if ($http_code != 200 || $error || !$response) {
                comment("Ошибка загрузки изображения: SKU=$sku_slug, URL={$req_h['url']}, HTTP=$http_code, Error=" . ($error ?: 'Unknown'));
                curl_multi_remove_handle($mh, $handle);
                curl_close($handle);
                continue;
            }

            $temp_file = $image_dir . 'temp_' . uniqid() . '.' . $req_h['extension'];
            if (file_put_contents($temp_file, $response) === false) {
                comment("Ошибка сохранения временного файла: SKU=$sku_slug, Temp Path=$temp_file");
                curl_multi_remove_handle($mh, $handle);
                curl_close($handle);
                continue;
            }

            $saved = convert_to_webp($temp_file, $req_h['full_image_path']);
            unlink($temp_file);

            if (!$saved || !file_exists($req_h['full_image_path'])) {
                comment("Ошибка сохранения изображения: SKU=$sku_slug, Path={$req_h['full_image_path']}");
                curl_multi_remove_handle($mh, $handle);
                curl_close($handle);
                continue;
            }

            if ($debug_mode) comment("Изображение сохранено: SKU=$sku_slug, Path={$req_h['local_image_path']}, Размер=" . filesize($req_h['full_image_path']) . " байт");
            $results[$i] = [
                'path' => $req_h['local_image_path'],
                'sort_order' => $req_h['sort_order'],
                'is_main' => $req_h['is_main']
            ];

            curl_multi_remove_handle($mh, $handle);
            curl_close($handle);
        }
    }

    curl_multi_close($mh);
    return $results;
}

?>
