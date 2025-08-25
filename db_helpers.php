<?php
// db_helpers.php - Optimized database helper functions for OpenCart

require_once __DIR__ . '/func.php';

/**
 * Get or create manufacturer record.
 * @param string $name Manufacturer name
 * @param int $language_id OpenCart language id
 * @param int $store_id Store id
 * @param string $pref Table prefix (without trailing underscore)
 * @return int manufacturer_id
 */
function get_or_insert_manufacturer(string $name, int $language_id = 1, int $store_id = 0, string $pref = 'oc'): int {
    global $dbcnx, $redis, $debug_mode;
    if (!$dbcnx) connect_to_db();

    $cacheKey = 'manuf:' . md5($name);
    if ($redis && ($id = $redis->get($cacheKey)) !== false) {
        if ($debug_mode) comment("$name - manufacturer from cache. ID=$id");
        return (int)$id;
    }

    $sql = "SELECT manufacturer_id FROM {$pref}_manufacturer WHERE name = ? LIMIT 1";
    $stmt = mysqli_prepare($dbcnx, $sql);
    mysqli_stmt_bind_param($stmt, 's', $name);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id);
    $id = 0;
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!$id) {
        mysqli_begin_transaction($dbcnx);
        try {
            $stmt = mysqli_prepare($dbcnx, "INSERT INTO {$pref}_manufacturer (name, sort_order, image) VALUES (?,0,'')");
            mysqli_stmt_bind_param($stmt, 's', $name);
            mysqli_stmt_execute($stmt);
            $id = mysqli_insert_id($dbcnx);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($dbcnx, "INSERT INTO {$pref}_manufacturer_description (manufacturer_id, language_id, description, meta_description, meta_keyword) VALUES (?,?,?, '', '')");
            $desc = $name;
            mysqli_stmt_bind_param($stmt, 'iis', $id, $language_id, $desc);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($dbcnx, "INSERT INTO {$pref}_manufacturer_to_store (manufacturer_id, store_id) VALUES (?,?)");
            mysqli_stmt_bind_param($stmt, 'ii', $id, $store_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($dbcnx);
            if ($debug_mode) comment("$name - manufacturer ADDED. ID=$id");
        } catch (Throwable $e) {
            mysqli_rollback($dbcnx);
            comment('get_or_insert_manufacturer error: ' . $e->getMessage());
            throw $e;
        }
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $id);
    return (int)$id;
}

/**
 * Get or create attribute record.
 * @param string $name Attribute name
 * @param int $group_id Attribute group id
 * @param int $language_id language id
 * @return int attribute_id
 */
function get_or_insert_attribute(string $name, int $group_id = 8, int $language_id = 1): int {
    global $dbcnx, $redis, $debug_mode;
    if (!$dbcnx) connect_to_db();

    $cacheKey = 'attr:' . md5($name);
    if ($redis && ($id = $redis->get($cacheKey)) !== false) return (int)$id;

    $stmt = mysqli_prepare($dbcnx, "SELECT attribute_id FROM oc_attribute_description WHERE name=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $name);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id);
    $id = 0;
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!$id) {
        mysqli_begin_transaction($dbcnx);
        try {
            $stmt = mysqli_prepare($dbcnx, "INSERT INTO oc_attribute (attribute_group_id) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 'i', $group_id);
            mysqli_stmt_execute($stmt);
            $id = mysqli_insert_id($dbcnx);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($dbcnx, "INSERT INTO oc_attribute_description (attribute_id, language_id, name) VALUES (?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iis', $id, $language_id, $name);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($dbcnx);
            if ($debug_mode) comment("$name - attribute ADDED. ID=$id");
        } catch (Throwable $e) {
            mysqli_rollback($dbcnx);
            comment('get_or_insert_attribute error: ' . $e->getMessage());
            throw $e;
        }
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $id);
    return (int)$id;
}

/**
 * Get or create filter value record.
 * @param string $name Filter value
 * @param int $filter_group_id filter group id
 * @param int $language_id language id
 * @return int filter_id
 */
function get_or_insert_filter_value(string $name, int $filter_group_id, int $language_id = 1): int {
    global $dbcnx, $redis, $debug_mode;
    if (!$dbcnx) connect_to_db();

    $cacheKey = 'filter_val:' . md5($name . '_' . $filter_group_id);
    if ($redis && ($id = $redis->get($cacheKey)) !== false) return (int)$id;

    $stmt = mysqli_prepare($dbcnx, "SELECT filter_id FROM oc_filter_description WHERE name=? AND filter_group_id=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'si', $name, $filter_group_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id);
    $id = 0;
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!$id) {
        mysqli_begin_transaction($dbcnx);
        try {
            $stmt = mysqli_prepare($dbcnx, "INSERT INTO oc_filter (filter_group_id) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 'i', $filter_group_id);
            mysqli_stmt_execute($stmt);
            $id = mysqli_insert_id($dbcnx);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($dbcnx, "INSERT INTO oc_filter_description (filter_id, language_id, name, filter_group_id) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iisi', $id, $language_id, $name, $filter_group_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($dbcnx);
            if ($debug_mode) comment("$name - filter ADDED. ID=$id");
        } catch (Throwable $e) {
            mysqli_rollback($dbcnx);
            comment('get_or_insert_filter_value error: ' . $e->getMessage());
            throw $e;
        }
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $id);
    return (int)$id;
}

/**
 * Get or create customer by firstname, lastname and phone.
 * @param array $data Expecting keys firstName, lastName, cellPhone
 * @return int customer_id
 */
function get_or_insert_customer(array $data): int {
    global $dbcnx, $redis, $debug_mode;
    if (!$dbcnx) connect_to_db();

    $key = md5(strtolower(trim($data['firstName'] ?? '')) . '|' . strtolower(trim($data['lastName'] ?? '')) . '|' . strtolower(trim($data['cellPhone'] ?? '')));
    $cacheKey = 'cust:' . $key;
    if ($redis && ($cid = $redis->get($cacheKey)) !== false) return (int)$cid;

    $stmt = mysqli_prepare($dbcnx, "SELECT customer_id FROM oc_customer WHERE firstname=? AND lastname=? AND telephone=? LIMIT 1");
    $first = $data['firstName'] ?? '';
    $last = $data['lastName'] ?? '';
    $phone = $data['cellPhone'] ?? '';
    mysqli_stmt_bind_param($stmt, 'sss', $first, $last, $phone);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $cid);
    $cid = 0;
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!$cid) {
        mysqli_begin_transaction($dbcnx);
        try {
            $stmt = mysqli_prepare($dbcnx, "INSERT INTO oc_customer (firstname, lastname, telephone, customer_group_id, language_id, status, approved, date_added) VALUES (?,?,?,?,?,?,?,NOW())");
            $group = 1;
            $lang = 1;
            $status = 1;
            $approved = 1;
            mysqli_stmt_bind_param($stmt, 'sssiiii', $first, $last, $phone, $group, $lang, $status, $approved);
            mysqli_stmt_execute($stmt);
            $cid = mysqli_insert_id($dbcnx);
            mysqli_stmt_close($stmt);

            mysqli_commit($dbcnx);
            if ($debug_mode) comment("Customer $first $last ADDED. ID=$cid");
        } catch (Throwable $e) {
            mysqli_rollback($dbcnx);
            comment('get_or_insert_customer error: ' . $e->getMessage());
            throw $e;
        }
    }

    if ($redis) $redis->setEx($cacheKey, CACHE_TTL, $cid);
    return (int)$cid;
}

?>