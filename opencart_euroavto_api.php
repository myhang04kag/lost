<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/redis_conf.php';
$start_time = microtime(true);
register_shutdown_function(function () use ($start_time) {
    $end_time = microtime(true);
    error_log("Конец выполнения: " . date("Y-m-d H:i:s"));
    error_log("Время выполнения скрипта: " . round($end_time - $start_time, 4) . " секунд");
});

require_once __DIR__ . '/func.php';
require_once __DIR__ . '/translations.php';

$accounts = ["account1", "account2"];
$credentials = [
    'account1' => ['login' => 'autoslon', 'password' => 'jojojo234ii'],
    'account2' => ['login' => 'autoslonBN', 'password' => 'johny234i']
];
$request_count = array_fill_keys($accounts, 0);

function get_next_account() {
    global $accounts, $request_count;
    $min_requests = min($request_count);
    $selected_account = array_search($min_requests, $request_count);
    $request_count[$selected_account]++;
    error_log("Выбран аккаунт: $selected_account, запросов: {$request_count[$selected_account]}");
    return $selected_account;
}

$location = 'euroauto';
$updateall = 0;
$debug_mode = true;
$time = trim(@file_get_contents(dirname(__FILE__) . '/tmp/time' . $location . '.txt')) ?: 0;
$diff = time() - $time;

if ($diff < 5) {
    log_comment('Ошибка: скрипт был запущен ' . $diff . ' секунд назад.');
    die();
}

header("Content-Type: text/html; charset=utf-8");
@unlink(dirname(__FILE__) . '/tmp/log' . $location . '.html');
mb_internal_encoding("UTF-8");

error_reporting(E_ALL ^ E_NOTICE ^ E_DEPRECATED);
ini_set("pcre.backtrack_limit", "1000000");
ini_set("memory_limit", "1024M");

$testcount = 100;
$test_forcat = 555000;
$cats_update = 1;
$procent = 82;
$types = ['used'];
$wearout_threshold = 10;
$min_price_opt_threshold = 200;
$rate_limit = 1000;
$batchSize = 500;

function log_comment($comment) {
    global $location, $debug_mode;
    $log_message = date('Y-m-d H:i:s') . ': ' . mb_convert_encoding($comment, 'UTF-8', 'auto') . "<br>";
    if ($debug_mode) {
        echo $log_message;
        flush();
    }
    file_put_contents(dirname(__FILE__) . '/tmp/log' . $location . '.html', $log_message, FILE_APPEND | LOCK_EX);
}

function calculate_markup($price_opt) {
    if ($price_opt <= 199) $markup_percent = 60;
    elseif ($price_opt >= 4400) $markup_percent = 18;
    else {
        $diff = $price_opt - 200;
        $steps = floor($diff / 100);
        $markup_percent = 59 - $steps;
        if ($markup_percent < 18) $markup_percent = 18;
    }
    return ['koef' => 1 + ($markup_percent / 100), 'percent' => $markup_percent];
}

log_comment('START ' . date('Y-m-d H:i:s'));
file_put_contents(dirname(__FILE__) . '/tmp/time' . $location . '.txt', time());

// Очистка устаревшего кэша и отображение статистики
cleanup_expired_cache();
display_cache_stats();

connect_to_db();

if (getenv('RUN_MIGRATION')) {
    $q = db_queryi("SHOW COLUMNS FROM oc_product LIKE 'external_id'");
    if (mysqli_num_rows($q) == 0) {
        db_queryi("ALTER TABLE oc_product ADD COLUMN external_id VARCHAR(255) NOT NULL DEFAULT '' AFTER product_id");
        db_queryi("ALTER TABLE oc_product ADD UNIQUE INDEX idx_external_id (external_id)");
    }

    $q = db_queryi("SHOW INDEX FROM oc_product WHERE Key_name = 'idx_location_external_id'");
    if (mysqli_num_rows($q) == 0) {
        db_queryi("ALTER TABLE oc_product ADD INDEX idx_location_external_id (location, external_id)");
    }
}

$stores = array_column(mysqli_fetch_all(db_queryi("SELECT store_id FROM oc_store"), MYSQLI_ASSOC), 'store_id');
if (!in_array(0, $stores)) $stores[] = 0;

$allprods = [];
$q = db_queryi("SELECT product_id, external_id FROM oc_product WHERE location = '" . escape($location) . "' AND external_id != ''");
while ($qr = mysqli_fetch_assoc($q)) {
    $allprods[$qr['external_id']] = $qr['product_id'];
}

$productCategoryMap = [];
$productModelMap = [];
$allProdIdsList = array_unique(array_values($allprods));
if (!empty($allProdIdsList)) {
    $ids = implode(',', array_map('intval', $allProdIdsList));
    $q = db_queryi("SELECT product_id, category_id FROM oc_product_to_category WHERE product_id IN ($ids)");
    while ($qr = mysqli_fetch_assoc($q)) {
        $productCategoryMap[$qr['product_id']][] = $qr['category_id'];
    }
    $q = db_queryi("SELECT product_id, model_id FROM oc_product_to_model WHERE product_id IN ($ids)");
    while ($qr = mysqli_fetch_assoc($q)) {
        $productModelMap[$qr['product_id']][] = $qr['model_id'];
    }
}

$batches = [
    'products' => [], 'descriptions' => [], 'stores' => [], 'layouts' => [], 'seo' => [],
    'images' => [], 'attributes' => [], 'categories' => [], 'models' => [], 'updates' => [],
    'image_updates' => []
];

$filters = [];
$filter_names = ['Состояние', 'Бренды', 'Поставщик'];
$conditions = ['used' => 'б/у'];

foreach ($filter_names as $name) {
    $q = db_queryi("SELECT filter_group_id FROM oc_filter_group_description WHERE name = '" . escape($name) . "'");
    while ($qr = mysqli_fetch_assoc($q)) {
        $filters[$name] = $qr['filter_group_id'];
    }
}

$brand_parent_cat = 0;

function safe_get_page($url, $data = null, $headers = [], $options = [], $max_attempts = 8, $account = null) {
    global $conf, $credentials;
    $account = $account ?: get_next_account();
    $attempt = 0;
    while ($attempt < $max_attempts) {
        try {
            $response = get_page($url, $data, $headers, $options, 30, $account);
            log_comment("Успешный запрос к $url с аккаунта $account");
            return $response;
        } catch (Exception $e) {
            $attempt++;
            $error_msg = "Ошибка API для $url (аккаунт $account): " . $e->getMessage() . ". Попытка $attempt/$max_attempts";
            log_comment($error_msg);
            if ($attempt == $max_attempts) die("Не удалось выполнить запрос после $max_attempts попыток: " . $e->getMessage());
            $sleep_time = 5 * $attempt;
            sleep($sleep_time);
            if (strpos($e->getMessage(), '401') !== false || strpos($e->getMessage(), '403') !== false) {
                log_comment("Обновление токена для $account");
                $p = get_page('https://whls.euroauto.ru/api/auth', 'login=' . $credentials[$account]['login'] . '&password=' . $credentials[$account]['password'], ['Accept: application/json'], [], 30, $account);
                $conf['token_ar_' . $account] = json_decode($p, true);
                $conf['token_' . $account] = $conf['token_ar_' . $account]['data']['token'];
                $headers = array_merge($headers, ['Authorization: Bearer ' . $conf['token_' . $account]]);
            } elseif (strpos($e->getMessage(), '429') !== false) {
                log_comment("Ошибка 429 для $account. Ожидание 10 секунд...");
                sleep(10);
            }
        }
    }
}

function fetch_products_parallel($urls, $headers, $rate_limit = 1000, $account = null) {
    $account = $account ?: get_next_account();
    $requests = array_map(function ($url) use ($headers, $account) {
        return ['url' => $url, 'headers' => $headers, 'data' => null, 'options' => [], 'account' => $account];
    }, $urls);
    $responses = get_pages_parallel($requests, $rate_limit, 1000, $account);
    log_comment("Параллельная загрузка " . count($urls) . " товаров с аккаунта $account");
    return $responses;
}

function checkProductExists($external_id, $redis, $dbcnx) {
    global $allprods;
    if ($redis && ($exists = $redis->get("product:external_id:$external_id")) !== false) return $exists;
    if (isset($allprods[$external_id])) {
        $product_id = $allprods[$external_id];
        if ($redis) $redis->set("product:external_id:$external_id", $product_id, 86400);
        return $product_id;
    }
    return false;
}

foreach ($accounts as $account) {
    $conf['token_' . $account] = get_token_cached($account);
}

$conf['manufacturers'] = get_manufacturers_cached($conf['token_account1'], 'account1');

$tt = trim(@file_get_contents(dirname(__FILE__) . '/tmp/start.txt'));
$start_man = 0;
$start_mod = 0;
$start_cat = 0;
if ($tt && !$updateall) {
    list($start_man, $start_mod, $start_cat) = array_map('intval', explode('|', $tt));
} else if (!$updateall) {
    file_put_contents(dirname(__FILE__) . '/tmp/start.txt', "0|0|0");
}

$iii = 0;
$image_data_batch = [];
$batch_count = 0;
$batch_size = 500;

log_comment("START position = $start_man|$start_mod|$start_cat, updateall = $updateall");

foreach ($conf['manufacturers']['data']['manufacturers'] as $man_i => $manufacturer) {
    if ($iii >= $testcount) break;
    file_put_contents(dirname(__FILE__) . '/tmp/time' . $location . '.txt', time());
    if ($updateall || $man_i >= $start_man) {
        $imageUrl = null;
        if (!empty($manufacturer['media']['images'][0]['url'])) {
            $imageUrl = $manufacturer['media']['images'][0]['url'];
        }
        $manufacturer['our_id'] = markmodel_to_dbi(
            $manufacturer['name'],
            0,
            [$brand_parent_cat],
            $imageUrl
        );
        $account = get_next_account();
        $headers = ['Accept: application/json', 'Authorization: Bearer ' . $conf['token_' . $account]];
        $p = safe_get_page('https://whls.euroauto.ru/api/vehicles/manufacturers/' . $manufacturer['id'] . '/models', null, $headers, [], 8, $account);
        $manufacturer['models_ar'] = json_decode($p, true);
        if (empty($manufacturer['models_ar']['data']['models'])) {
            log_comment('Нет моделей для ' . $manufacturer['name']);
            continue;
        }
        foreach ($manufacturer['models_ar']['data']['models'] as $mod_i => $model) {
            $skip_model_ids = [1884];
            if (in_array($model['id'], $skip_model_ids)) {
                $skip_log_path = __DIR__ . '/tmp/skip_models.log';
                $skip_message = date('Y-m-d H:i:s') . " - Пропущена модель ID: {$model['id']} ({$model['name']}) от производителя {$manufacturer['name']}\n";
                file_put_contents($skip_log_path, $skip_message, FILE_APPEND | LOCK_EX);
                continue;
            }
            if ($iii >= $testcount) break;
            if ($updateall || $man_i > $start_man || ($man_i == $start_man && $mod_i >= $start_mod)) {
                $full_model_name = $model['name'];
                if (isset($model['years']) && !empty($model['years']) && is_array($model['years'])) {
                    $years_str = isset($model['years'][0]) && isset($model['years'][1]) ? $model['years'][0] . '-' . $model['years'][1] : (string)($model['years'][0] ?? '');
                    if ($years_str) $full_model_name .= ' ' . $years_str;
                } else {
                    $years = get_model_years_cached($model['id'], $model['name'], $headers, $account, $types[0]);
                    if ($years) {
                        $years_str = isset($years[0]) && isset($years[1]) ? $years[0] . '-' . $years[1] : (string)($years[0] ?? '');
                        if ($years_str) $full_model_name .= ' ' . $years_str;
                    }
                }
                $model['our_id'] = markmodel_to_dbi($full_model_name, $manufacturer['our_id'], [$manufacturer['our_id']], $model['media']['images'][0]['url']);
                $p = safe_get_page('https://whls.euroauto.ru/api/products/categories/vehicles/models/' . $model['id'], null, $headers, [], 8, $account);
                $model['cats'] = json_decode($p, true);
                $model['cats_our'] = [];
                foreach ($model['cats']['data']['categories'] as $cat) {
                    $parentId = isset($cat['parent']['id']) ? $cat['parent']['id'] : null;
                    $cat['par'] = $parentId && isset($model['cats_our'][$parentId])
                        ? $model['cats_our'][$parentId]
                        : ['id' => 0, 'ids' => [0]];
                    $cat['our_id'] = cat_to_dbi(
                        $cat['name'] ?? '',
                        $cat['par']['id'] ?? null,
                        $cat['par']['ids'] ?? null,
                        ($cat['media']['images'][0]['url'] ?? null)
                    );
                    $model['cats_our'][$cat['id']] = ['id' => $cat['our_id'], 'ids' => array_merge($cat['par']['ids'], [$cat['our_id']])];
                }
                foreach ($model['cats']['data']['categories'] as $cat_i => $cat) {
                    if ($iii >= $testcount) break;
                    if ($updateall || $man_i > $start_man || $mod_i > $start_mod || ($man_i == $start_man && $mod_i == $start_mod && $cat_i >= $start_cat)) {
                        file_put_contents(dirname(__FILE__) . '/tmp/time' . $location . '.txt', time());
                        foreach ($types as $type) {
                            if ($iii >= $testcount) break;
                            $cat['our'] = $model['cats_our'][$cat['id']];
                            unset($cat['our']['ids'][0]);
                            $p = safe_get_page('https://whls.euroauto.ru/api/offers/vehicles/models/' . $model['id'] . '/' . $type . '?category_id=' . $cat['id'] . '&limit=101', null, $headers, [], 8, $account);
                            $cat['products'] = json_decode($p, true);
                            // Собираем offer_ids для пакетных запросов
                            $offer_ids_for_batch = [];
                            if (isset($cat['products']['data']['offers'])) {
                                foreach ($cat['products']['data']['offers'] as $c) {
                                    if (!isset($cat['prices'][$c['product_id']]['price']) || $cat['prices'][$c['product_id']]['price'] > $c['price']) {
                                        $cat['prices'][$c['product_id']] = $c;
                                    }
                                    // Добавляем offer_id для пакетного запроса (если есть поле id)
                                    if (isset($c['id'])) {
                                        $offer_ids_for_batch[] = $c['id'];
                                    }
                                }
                            }
                            
                            // Получаем дополнительную информацию о предложениях пакетно
                            $detailed_offers = [];
                            if (!empty($offer_ids_for_batch)) {
                                log_comment("Получение детальной информации для " . count($offer_ids_for_batch) . " предложений пакетным запросом");
                                $detailed_offers_data = get_offers_cached($offer_ids_for_batch, $headers, $account);
                                
                                // Индексируем по product_id для быстрого поиска
                                foreach ($detailed_offers_data as $offer) {
                                    if (isset($offer['product_id'])) {
                                        $detailed_offers[$offer['product_id']] = $offer;
                                    }
                                }
                            }
                            if (isset($cat['products']['data']['products']) && count($cat['products']['data']['products']) > 0) {
                                $ipc = 0;
                                $product_urls = [];
                                $product_data = [];
                                $processed_external_ids = [];
                                $product_ids_to_fetch = [];
                                foreach ($cat['products']['data']['products'] as $sid => $res) {
                                    if ($ipc < $test_forcat && $iii < $testcount) {
                                        $product_ids_to_fetch[] = $sid;
                                        $product_data[$sid] = $res;
                                        $ipc++;
                                    }
                                }
                                
                                // Используем кэшированное получение продуктов
                                log_comment("Получение данных о " . count($product_ids_to_fetch) . " продуктах с кэшированием");
                                $cached_products = cache_products_batch($product_ids_to_fetch, $headers, $account);
                                
                                foreach ($cat['products']['data']['products'] as $sid => $res) {
                                    if ($iii >= $testcount) break;
                                    $external_id = $sid;
                                    
                                    // Проверяем, есть ли кэшированные данные для этого продукта
                                    if (!isset($cached_products[$sid])) {
                                        log_comment("Товар $external_id пропущен: не найдены кэшированные данные");
                                        continue;
                                    }
                                    
                                    $existing_product_id = checkProductExists($external_id, $redis, $dbcnx);
                                    if ($existing_product_id) {
                                        if ($updateall) {
                                            log_comment("Обновление товара $external_id (product_id: $existing_product_id)");
                                            $batches['updates'][] = [
                                                'product_id' => $existing_product_id,
                                                'quantity' => $res['prices']['quantity'] ?? 0,
                                                'price' => round((($res['prices']['price'] ?? 0) * calculate_markup($res['prices']['price'] ?? 0)['koef']) / 10) * 10,
                                                'status' => (empty($res['prices']['quantity']) || empty($res['prices']['price'])) ? 0 : 1,
                                                'stock_status_id' => (empty($res['prices']['quantity']) || empty($res['prices']['price'])) ? 5 : 7
                                            ];
                                        }
                                        $processed_external_ids[] = $external_id;
                                        continue;
                                    }
                                    $res['art'] = $res['supplier_code'] ?? $res['manufacturer_code'] ?? '';
                                    if (empty($res['art'])) {
                                        log_comment("Товар $external_id пропущен: отсутствует артикул");
                                        continue;
                                    }
                                    
                                    // Используем кэшированные данные продукта
                                    $res['data'] = $cached_products[$sid];
                                    
                                    // Используем кэшированные данные о предложениях, если доступны
                                    if (isset($detailed_offers[$sid])) {
                                        $res['prices'] = $detailed_offers[$sid];
                                        log_comment("Товар $external_id: используются кэшированные данные о предложении");
                                    } else {
                                        $res['prices'] = $cat['prices'][$sid] ?? [];
                                    }
                                    
                                    $res['price_opt'] = $res['prices']['price'] ?? 0;
                                    if ($res['price_opt'] < $min_price_opt_threshold) {
                                        log_comment("Товар $external_id пропущен: цена {$res['price_opt']} < $min_price_opt_threshold");
                                        continue;
                                    }
                                    $markup = calculate_markup($res['price_opt']);
                                    $res['price'] = round(($res['price_opt'] * $markup['koef']) / 10) * 10;
                                    $res['q'] = $res['prices']['quantity'] ?? 0;
                                    $res['name'] = $res['name']['name'] ?? '';
                                    if (isset($res['condition']) && !empty($conditions[$res['condition']])) $res['condition'] = $conditions[$res['condition']];
                                    $res['cats'] = $cat['our']['ids'] ?? [];
                                    $res['models'] = [$model['our_id']];
                                    $res['stock_status_id'] = (empty($res['q']) || empty($res['price'])) ? 5 : 7;
                                    $res['status'] = (empty($res['q']) || empty($res['price'])) ? 0 : 1;
                                    $prod_id = $allprods[$external_id] ?? 0;
                                    $res['cats_db'] = $prod_id > 0 ? ($productCategoryMap[$prod_id] ?? []) : [];
                                    $res['models_db'] = $prod_id > 0 ? ($productModelMap[$prod_id] ?? []) : [];
                                    $res['manufacturer_code_orig'] = $res['data']['data']['manufacturer_code']['code'] ?? '';
                                    $base_comment = trim(str_replace("ПО ЗАПРОСУ ПОКАЖЕМ СОСТОЯНИЕ ЗАПЧАСТИ ПО ВИДЕО", '', $res['data']['data']['product']['comment'] ?? ''));
                                    $call_to_actions = [
                                        'Проверьте состояние запчасти по видео — <span class="ask-us" onclick="if (typeof jivo_api !== \'undefined\') { jivo_api.open(); } else { alert(\'Чат временно недоступен, попробуйте позже!\'); }">просто спросите нас!</span>',
                                        'Покупайте с уверенностью! Узнайте состояние запчасти по видео — <span class="ask-us" onclick="if (typeof jivo_api !== \'undefined\') { jivo_api.open(); } else { alert(\'Чат временно недоступен, попробуйте позже!\'); }">просто напишите нам!</span>',
                                        'Убедитесь в качестве запчасти сами — <span class="ask-us" onclick="if (typeof jivo_api !== \'undefined\') { jivo_api.open(); } else { alert(\'Чат временно недоступен, попробуйте позже!\'); }">запросите видео у нас!</span>',
                                        'Хотите убедиться в состоянии запчасти? Покажем её на видео — <span class="ask-us" onclick="if (typeof jivo_api !== \'undefined\') { jivo_api.open(); } else { alert(\'Чат временно недоступен, попробуйте позже!\'); }">спросите нас!</span>'
                                    ];
                                    $index = ($prod_id ?: $iii) % count($call_to_actions);
                                    $video_comment = $call_to_actions[$index];
                                    $res['comment'] = $base_comment ? "$base_comment<br>$video_comment" : $video_comment;
                                    $res['bundle'] = isset($res['data']['data']['product']['bundle']) ? [
                                        'contains' => json_encode($res['data']['data']['product']['bundle']['contains'] ?? []),
                                        'contained_in' => json_encode($res['data']['data']['product']['bundle']['contained_in'] ?? []),
                                        'split' => (int)($res['data']['data']['product']['bundle']['split'] ?? 0)
                                    ] : ['contains' => '[]', 'contained_in' => '[]', 'split' => 0];
                                    $compatibility = [];
                                    if (isset($res['data']['data']['compatibility']['vehicle']['models'])) {
                                        foreach ($res['data']['data']['compatibility']['vehicle']['models'] as $compat_model) {
                                            $compat_manufacturer = $compat_model['manufacturer']['name'] ?? 'Unknown';
                                            $compat_model_name = $compat_model['name'] ?? 'Unknown';
                                            $compat_years = isset($compat_model['years']) && count($compat_model['years']) == 2 ? "({$compat_model['years'][0]}-{$compat_model['years'][1]})" : '';
                                            $compatibility[] = "$compat_manufacturer $compat_model_name $compat_years";
                                        }
                                    }
                                    $compatibility_text = implode(', <br>', $compatibility);
                                    $res['weight'] = $res['data']['data']['product']['attributes']['weight'] ?? 0;
                                    $res['images'] = array_map(function ($t) { return $t['url']; }, $res['data']['data']['product']['media']['images'] ?? []);
                                    $correct_images = [];
                                    if (empty($res['images']) && !empty($res['bundle']['contained_in']) && $res['bundle']['contained_in'] !== '[]') {
                                        $contained_in = json_decode($res['bundle']['contained_in'], true);
                                        $bundle_id = key($contained_in);
                                        if ($bundle_id) {
                                            // Используем кэшированное получение данных о комплекте
                                            $bundle_data = get_product_cached($bundle_id, $headers, $account);
                                            if ($bundle_data && isset($bundle_data['data']['product']['media']['images'])) {
                                                $res['images'] = array_map(function ($t) { return $t['url']; }, $bundle_data['data']['product']['media']['images']);
                                                log_comment("Товар $external_id: изображения получены из кэшированных данных комплекта $bundle_id");
                                            }
                                        }
                                    }
                                    if (!empty($res['images']) && !empty($res['art'])) {
                                        $sku = $res['art'];
                                        foreach ($res['images'] as $imgUrl) {
                                            if (strpos($imgUrl, $sku) !== false) {
                                                $correct_images[] = $imgUrl;
                                            }
                                        }
                                        if (!empty($correct_images)) {
                                            $has_first_image = false;
                                            foreach ($correct_images as $imgUrl) {
                                                if (preg_match('/\/1\.jpg/', $imgUrl)) {
                                                    $has_first_image = true;
                                                    break;
                                                }
                                            }
                                            if (!$has_first_image) {
                                                $base_image = $correct_images[0];
                                                $first_image = preg_replace('/\/\d+\.jpg/', '/1.jpg', $base_image);
                                                array_unshift($correct_images, $first_image);
                                            }
                                            $res['images'] = $correct_images;
                                        } else {
                                            $res['images'] = [];
                                        }
                                    }
                                    if (empty($res['images'])) {
                                        log_comment("Товар $external_id пропущен: отсутствуют изображения");
                                        continue;
                                    }
                                    $res['brand'] = $res['data']['data']['manufacturer_code']['manufacturer']['name'] ?? '';
                                    $res['brand_id'] = brand_to_dbi($res['brand'], 'oc');
                                    $res['hars'] = [
                                        'Состояние' => $res['condition'] ?? '',
                                        'Вес' => $res['weight'] ?? ''
                                    ];
                                    $res['slug'] = encodestring($res['name'] . ' ' . $manufacturer['name'] . ' ' . $model['name']);
                                    $is_element = (!empty($res['bundle']['contained_in']) && $res['bundle']['contained_in'] !== '[]');
                                    $res['wearout'] = $res['data']['data']['product']['attributes']['wearout'] ?? null;
                                    if ($res['wearout'] !== null && $res['wearout'] > $wearout_threshold && $res['wearout'] != 101) {
                                        log_comment("Товар $external_id пропущен: износ {$res['wearout']} > $wearout_threshold");
                                        continue;
                                    }
                                    $should_add_product = !empty($res['bundle']['contained_in']) || $res['bundle']['split'] || (!empty($res['bundle']['contains']) && $res['bundle']['contains'] !== '[]');
                                    if ($should_add_product) {
                                        $model_string = $res['name'] . ' ' . $manufacturer['name'] . ' ' . $model['name'] . ' ' . $res['manufacturer_code_orig'] . ' ' . $res['art'];
                                        $batches['products'][] = [
                                            'external_id' => mysqli_real_escape_string($dbcnx, $external_id),
                                            'quantity' => $res['q'],
                                            'location' => $location,
                                            'sku' => mysqli_real_escape_string($dbcnx, $res['art']),
                                            'mpn' => mysqli_real_escape_string($dbcnx, $res['manufacturer_code_orig']),
                                            'upc' => mysqli_real_escape_string($dbcnx, $res['condition'] ?? ''),
                                            'ean' => mysqli_real_escape_string($dbcnx, $res['brand']),
                                            'jan' => mysqli_real_escape_string($dbcnx, $location),
                                            'model' => mysqli_real_escape_string($dbcnx, $model_string),
                                            'stock_status_id' => $res['stock_status_id'],
                                            'shipping' => 1,
                                            'price' => $res['price'],
                                            'date_available' => date('Y-m-d'),
                                            'status' => $res['status'],
                                            'date_added' => date('Y-m-d H:i:s'),
                                            'subtract' => 0,
                                            'weight' => $res['weight'],
                                            'manufacturer_id' => $res['brand_id'],
                                            'price_opt' => $res['price_opt'],
                                            'product_comment' => mysqli_real_escape_string($dbcnx, $res['comment']),
                                            'bundle_contains' => $res['bundle']['contains'],
                                            'bundle_contained_in' => $res['bundle']['contained_in'],
                                            'bundle_split' => $res['bundle']['split'],
                                            'wearout' => $res['wearout'],
                                            'compatibility' => mysqli_real_escape_string($dbcnx, $compatibility_text),
                                            'is_element' => $is_element
                                        ];
                                        $currentIndex = count($batches['products']) - 1;
                                        $prod_id_placeholder = '{{PROD_ID_' . $currentIndex . '}}';
                                        $condition = ($iii % 2 == 0) ? "бу" : "б у";
                                        $name_cleaned = preg_replace('/\s*\([^)]+\)/', '', $res['name']);
                                        $years = !empty($res['years']) ? $res['years'] : [];
                                        $translatedCarName = translateCarName($manufacturer['name'], $model['name'] ?? '', $years);
                                        $originalCarName = strtolower(str_replace(['[', ']', '(', ')'], '', $manufacturer['name'] . ' ' . ($model['name'] ?? '')));
                                        $meta_title = implode(" ", array_filter([
                                            "Купить " . mb_strtolower($name_cleaned),
                                            $translatedCarName,
                                            $condition,
                                            $res['manufacturer_code_orig'] ?? '',
                                            "в %CITY_PC%"
                                        ]));
                                        $meta_description = implode(" ", [
                                            "Купить " . mb_strtolower($name_cleaned) . " " . $translatedCarName,
                                            $condition,
                                            $res['manufacturer_code_orig'] ? "оригинал " . $res['manufacturer_code_orig'] : "с разбора",
                                            "в %CITY_PC% в наличии. Телефон разборки в %CITY_PC%. Авторазборка в %CITY_PC%, гарантия, доставка по России."
                                        ]);
                                        $meta_keywords = implode(', ', array_filter([
                                            mb_strtolower($name_cleaned),
                                            mb_strtolower($translatedCarName),
                                            "купить " . mb_strtolower($name_cleaned) . " $originalCarName",
                                            "запчасти " . mb_strtolower($translatedCarName),
                                            $res['manufacturer_code_orig'] ?? '',
                                            "оригинальные запчасти " . mb_strtolower($translatedCarName),
                                            "бу запчасти " . mb_strtolower($translatedCarName),
                                            "авторазборка " . mb_strtolower($translatedCarName),
                                            "запчасти в %CITY_PC%",
                                            "%CITY%",
                                            "%ZONE%",
                                            "автозапчасти $originalCarName"
                                        ]));
                                        $batches['descriptions'][] = [
                                            'product_id' => $prod_id_placeholder,
                                            'language_id' => 1,
                                            'name' => mysqli_real_escape_string($dbcnx, $res['name']),
                                            'description' => mysqli_real_escape_string($dbcnx, $res['comment']),
                                            'meta_description' => mysqli_real_escape_string($dbcnx, $meta_description),
                                            'meta_title' => mysqli_real_escape_string($dbcnx, $meta_title),
                                            'meta_keyword' => mysqli_real_escape_string($dbcnx, $meta_keywords)
                                        ];
                                        foreach ($stores as $store_id) {
                                            $batches['stores'][] = ['product_id' => $prod_id_placeholder, 'store_id' => $store_id];
                                        }
                                        $batches['layouts'][] = ['product_id' => $prod_id_placeholder, 'store_id' => 0, 'layout_id' => 0];
                                        $batches['seo'][] = ['language_id' => 1, 'query' => 'product_id=' . $prod_id_placeholder, 'keyword' => $res['slug']];
                                        if (!empty($res['images'])) {
                                            $image_data = [];
                                            foreach ($res['images'] as $imi => $ima) {
                                                $remote_url = $ima . '?' . htmlspecialchars('watermark=lemarkparts.ru');
                                                $image_data[] = [
                                                    'url' => $remote_url,
                                                    'sort_order' => $imi + 1,
                                                    'is_main' => ($imi == 0)
                                                ];
                                            }
                                            $image_data_batch[] = [
                                                'product_id' => $prod_id_placeholder,
                                                'manufacturer' => $manufacturer['name'],
                                                'model' => $full_model_name,
                                                'mpn' => $res['manufacturer_code_orig'],
                                                'sku' => $res['art'],
                                                'product_name' => $res['name'],
                                                'images' => $image_data
                                            ];
                                            log_comment("Добавлены изображения для товара $external_id: count=" . count($res['images']));
                                        }
                                        foreach ($res['hars'] as $k => $v) {
                                            if (trim($v)) {
                                                $atr_id = attr_to_dbi(trim($k));
                                                $batches['attributes'][] = [
                                                    'product_id' => $prod_id_placeholder,
                                                    'attribute_id' => $atr_id,
                                                    'language_id' => 1,
                                                    'text' => mysqli_real_escape_string($dbcnx, trim($v))
                                                ];
                                            }
                                        }
                                        $mc = 1;
                                        foreach ($res['cats'] as $cid) {
                                            if (!in_array($cid, $res['cats_db'])) {
                                                $batches['categories'][] = ['product_id' => $prod_id_placeholder, 'category_id' => $cid, 'main_category' => $mc];
                                                $mc = 0;
                                            }
                                        }
                                        foreach ($res['models'] as $cid) {
                                            if (!in_array($cid, $res['models_db'])) {
                                                $batches['models'][] = ['product_id' => $prod_id_placeholder, 'model_id' => $cid];
                                            }
                                        }
                                        $processed_external_ids[] = $external_id;
                                        $iii++;
                                    }
                                    if ($iii >= $testcount || count($batches['products']) >= $batchSize || count($batches['updates']) >= $batchSize || count($image_data_batch) >= $batch_size) {
                                        log_comment("Перед вызовом processBatches: products=" . count($batches['products']) . ", images=" . count($image_data_batch));
                                        processBatches($dbcnx, $batches, $processed_external_ids, $image_data_batch);
                                        $batches = array_map(function () { return []; }, $batches);
                                        $image_data_batch = [];
                                        file_put_contents(dirname(__FILE__) . '/tmp/start.txt', "$man_i|$mod_i|$cat_i");
                                        unset($cat['products'], $product_responses);
                                        gc_collect_cycles();
                                        if ($iii >= $testcount) break;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            if ($iii < $testcount) {
                file_put_contents(dirname(__FILE__) . '/tmp/start.txt', "$man_i|$mod_i|0");
            }
        }
    }
}

if (!empty($image_data_batch) || !empty($batches['products']) || !empty($batches['updates'])) {
    processBatches($dbcnx, $batches, $processed_external_ids, $image_data_batch);
}

if ($updateall) {
    log_comment("Снятие товаров с продажи (updateall = 1)");
    $missing_prods = array_diff(array_keys($allprods), $processed_external_ids);
    log_comment('На снятие: ' . count($missing_prods));
    foreach ($missing_prods as $external_id) {
        $prod_id = $allprods[$external_id];
        db_queryi("UPDATE oc_product SET status = '0', quantity = '0' WHERE product_id = '$prod_id'");
        log_comment("ID $prod_id (external_id: $external_id) - товар пропал с API, наличие 0");
        if ($redis) $redis->del("product:external_id:$external_id");
    }
}

function processBatches($dbcnx, &$batches, $processed_external_ids = [], &$image_data_batch) {
    global $location, $redis, $allprods, $batch_size, $batch_count;
    mysqli_begin_transaction($dbcnx);
    try {
        if (getenv('RUN_MIGRATION')) {
            $required_columns = ['external_id', 'quantity', 'location', 'sku', 'mpn', 'upc', 'ean', 'jan', 'model', 'stock_status_id', 'shipping', 'price', 'date_available', 'status', 'date_added', 'subtract', 'weight', 'manufacturer_id', 'price_opt', 'product_comment', 'bundle_contains', 'bundle_contained_in', 'bundle_split', 'wearout', 'compatibility'];
            $q = mysqli_query($dbcnx, "SHOW COLUMNS FROM oc_product");
            $existing_columns = array_column(mysqli_fetch_all($q, MYSQLI_ASSOC), 'Field');
            if ($missing = array_diff($required_columns, $existing_columns)) {
                throw new Exception("Отсутствуют столбцы в oc_product: " . implode(', ', $missing));
            }
        }

        $allProdIds = [];
        if (!empty($batches['products'])) {
            $productChunks = array_chunk($batches['products'], 100);
            foreach ($productChunks as $chunk) {
                $values = array_map(function ($product) use ($dbcnx) {
                    return sprintf("('%s',%d,'%s','%s','%s','%s','%s','%s','%s',%d,1,%.2f,'%s',%d,'%s',0,%.2f,%d,%.2f,'%s','%s','%s',%d,%s,'%s')",
                        $product['external_id'], (int)$product['quantity'], $product['location'], $product['sku'], $product['mpn'],
                        $product['upc'], $product['ean'], $product['jan'], $product['model'], (int)$product['stock_status_id'],
                        $product['price'], $product['date_available'], (int)$product['status'], $product['date_added'],
                        $product['weight'], (int)$product['manufacturer_id'], $product['price_opt'], $product['product_comment'],
                        $product['bundle_contains'], $product['bundle_contained_in'], (int)$product['bundle_split'],
                        $product['wearout'] !== null ? (int)$product['wearout'] : 'NULL', $product['compatibility']
                    );
                }, $chunk);
                $sql = "INSERT IGNORE INTO oc_product (external_id, quantity, location, sku, mpn, upc, ean, jan, model, stock_status_id, shipping, price, date_available, status, date_added, subtract, weight, manufacturer_id, price_opt, product_comment, bundle_contains, bundle_contained_in, bundle_split, wearout, compatibility) VALUES " . implode(',', $values);
                if (!mysqli_query($dbcnx, $sql)) throw new Exception("Ошибка вставки продуктов: " . mysqli_error($dbcnx));
                $firstId = mysqli_insert_id($dbcnx);
                if ($firstId > 0) {
                    $newProdIds = range($firstId, $firstId + count($chunk) - 1);
                    $allProdIds = array_merge($allProdIds, $newProdIds);
                    foreach ($chunk as $index => $product) {
                        if ($redis) $redis->set("product:external_id:{$product['external_id']}", $newProdIds[$index], 86400);
                        $allprods[$product['external_id']] = $newProdIds[$index];
                    }
                }
            }
        }

        if (!empty($image_data_batch) && !empty($allProdIds)) {
            $valid_image_data_batch = [];
            foreach ($image_data_batch as $image_data) {
                if (preg_match('/{{PROD_ID_(\d+)}}/', $image_data['product_id'], $matches) && isset($allProdIds[$matches[1]])) {
                    $image_data['product_id'] = $allProdIds[$matches[1]];
                    $valid_image_data_batch[] = $image_data;
                } else {
                    log_comment("Ошибка: Плейсхолдер {$image_data['product_id']} не найден в allProdIds для SKU={$image_data['sku']}");
                }
            }
            $image_data_batch = $valid_image_data_batch;
        }

        if (!empty($batches['products']) && !empty($allProdIds)) {
            foreach ($batches['products'] as $index => $product) {
                if ($product['is_element'] && isset($allProdIds[$index])) {
                    $product_id = $allProdIds[$index];
                    foreach ($batches['seo'] as &$seo_entry) {
                        if ($seo_entry['query'] === 'product_id={{PROD_ID_' . $index . '}}') {
                            $new_keyword = $seo_entry['keyword'] . '-' . $product_id;
                            $sql = "UPDATE oc_seo_url SET keyword = '" . mysqli_real_escape_string($dbcnx, $new_keyword) . "' WHERE query = 'product_id=$product_id' AND language_id = 1";
                            if (!mysqli_query($dbcnx, $sql)) throw new Exception("Ошибка обновления SEO: " . mysqli_error($dbcnx));
                            $seo_entry['keyword'] = $new_keyword;
                            break;
                        }
                    }
                }
            }
        }

        $tables = [
            'descriptions' => ['table' => 'oc_product_description', 'fields' => ['product_id', 'language_id', 'name', 'description', 'meta_title', 'meta_description', 'meta_keyword']],
            'stores' => ['table' => 'oc_product_to_store', 'fields' => ['product_id', 'store_id']],
            'layouts' => ['table' => 'oc_product_to_layout', 'fields' => ['product_id', 'store_id', 'layout_id']],
            'seo' => ['table' => 'oc_seo_url', 'fields' => ['language_id', 'query', 'keyword']],
            'images' => ['table' => 'oc_product_image', 'fields' => ['product_id', 'image', 'sort_order']],
            'attributes' => ['table' => 'oc_product_attribute', 'fields' => ['product_id', 'attribute_id', 'language_id', 'text']],
            'categories' => ['table' => 'oc_product_to_category', 'fields' => ['product_id', 'category_id', 'main_category']],
            'models' => ['table' => 'oc_product_to_model', 'fields' => ['product_id', 'model_id']]
        ];

        foreach ($tables as $batchKey => $config) {
            if (!empty($batches[$batchKey])) {
                foreach ($batches[$batchKey] as &$row) {
                    if (isset($row['product_id']) && preg_match('/{{PROD_ID_(\d+)}}/', $row['product_id'], $matches) && isset($allProdIds[$matches[1]])) {
                        $row['product_id'] = $allProdIds[$matches[1]];
                    }
                }
                $values = array_map(function($row) use ($dbcnx, $config) {
                    $escaped = array_map(function($field) use ($row, $dbcnx) {
                        $value = $row[$field] ?? '';
                        return is_numeric($value) ? $value : "'" . mysqli_real_escape_string($dbcnx, $value) . "'";
                    }, $config['fields']);
                    return '(' . implode(',', $escaped) . ')';
                }, $batches[$batchKey]);
                $sql = "INSERT IGNORE INTO {$config['table']} (" . implode(',', $config['fields']) . ") VALUES " . implode(',', $values);
                if (!mysqli_query($dbcnx, $sql)) throw new Exception("Ошибка вставки в {$config['table']}: " . mysqli_error($dbcnx));
            }
        }

        if (!empty($batches['updates'])) {
            $ids = [];
            $cases = ['quantity' => [], 'price' => [], 'status' => [], 'stock_status_id' => []];
            foreach ($batches['updates'] as $update) {
                $product_id = $update['product_id'];
                $external_id = array_search($product_id, $allprods);
                if ($external_id && in_array($external_id, $processed_external_ids)) {
                    $ids[] = (int)$product_id;
                    $cases['quantity'][] = "WHEN $product_id THEN " . (int)$update['quantity'];
                    $cases['price'][] = "WHEN $product_id THEN " . (float)$update['price'];
                    $cases['status'][] = "WHEN $product_id THEN " . (int)$update['status'];
                    $cases['stock_status_id'][] = "WHEN $product_id THEN " . (int)$update['stock_status_id'];
                }
            }
            if (!empty($ids)) {
                $sql = "UPDATE oc_product SET " .
                    implode(', ', array_map(function($key) use ($cases) { return "$key = CASE product_id " . implode(' ', $cases[$key]) . " END"; }, array_keys($cases))) .
                    " WHERE product_id IN (" . implode(',', $ids) . ")";
                if (!mysqli_query($dbcnx, $sql)) throw new Exception("Ошибка обновления продуктов: " . mysqli_error($dbcnx));
                log_comment("Обновлено: " . count($ids) . " продуктов");
            }
        }

        if (!empty($image_data_batch)) {
            $batch_file = '/tmp/image_data_batch_' . time() . '_' . $batch_count++ . '.json';
            file_put_contents($batch_file, json_encode($image_data_batch));
            log_comment("Сохранён файл партии изображений: $batch_file");
            $spool_dir = '/tmp/image_queue/';
            if (!is_dir($spool_dir)) mkdir($spool_dir, 0777, true);
            $queued_file = $spool_dir . basename($batch_file);
            rename($batch_file, $queued_file);
            log_comment("Партия изображений добавлена в очередь: $queued_file");
        }

        mysqli_commit($dbcnx);
        gc_collect_cycles();
    } catch (Exception $e) {
        mysqli_rollback($dbcnx);
        log_comment("Ошибка батча: " . $e->getMessage());
        throw $e;
    }
}

// Отображение финальной статистики кэширования
display_cache_stats();
log_comment("Скрипт завершился, ничего не запущено");

?>
