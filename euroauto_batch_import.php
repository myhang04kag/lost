<?php
require_once __DIR__ . '/func.php';
require_once __DIR__ . '/redis_conf.php';

function fetchProductsBatch(array $ids, $headers, $account) {
    $chunks = array_chunk($ids, 10);
    $results = [];
    foreach ($chunks as $chunk) {
        // Используем правильный формат API согласно документации
        // /v2/offers?offer_ids[]=id1&offer_ids[]=id2
        $url = 'https://whls.euroauto.ru/api/v2/offers?' . 
               implode('&', array_map(function($id) { 
                   return 'offer_ids[]=' . urlencode($id); 
               }, $chunk));
        
        $resp = safe_get_page($url, null, $headers, [], 8, $account);
        $data = json_decode($resp, true);
        
        // Обновляем обработку ответа для нового формата API
        foreach ($data['data']['offers'] ?? [] as $offer) {
            $product_id = $offer['product_id'] ?? $offer['id'] ?? null;
            if ($product_id) {
                $results[$product_id] = $offer;
            }
        }
    }
    return $results;
}

function getModelYears($modelId, $modelName, $headers, $account) {
    global $redis;
    $key = 'model_years:' . $modelId;
    if ($redis && ($cached = $redis->get($key))) return $cached;
    $offersUrl = 'https://whls.euroauto.ru/api/offers/vehicles/models/' . $modelId . '/used';
    $resp = safe_get_page($offersUrl, null, $headers, [], 8, $account);
    $data = json_decode($resp, true);
    $first = $data['data']['products'][0]['id'] ?? null;
    if (!$first) return '';
    $pd = safe_get_page('https://whls.euroauto.ru/api/products/' . $first, null, $headers, [], 8, $account);
    $pjson = json_decode($pd, true);
    $compat = $pjson['data']['compatibility']['vehicle']['models'] ?? [];
    foreach ($compat as $vehicle) {
        $clean = str_replace([' [', ']'], '', $modelName);
        if (stripos($vehicle['name'], $clean) !== false) {
            $years = !empty($vehicle['years']) ? ($vehicle['years'][0] ?? '') . (isset($vehicle['years'][1]) ? '-' . $vehicle['years'][1] : '') : '';
            if ($redis && $years) $redis->set($key, $years, 86400);
            return $years;
        }
    }
    return '';
}

// Example usage
if (!debug_backtrace()) {
    connect_to_db();
    $account = 'account1';
    $headers = ['Accept: application/json'];
    $ids = [1001,1002,1003]; // sample ids
    $products = fetchProductsBatch($ids, $headers, $account);
    foreach ($products as $id => $prod) {
        echo "Fetched product $id\n";
    }
}
?>
