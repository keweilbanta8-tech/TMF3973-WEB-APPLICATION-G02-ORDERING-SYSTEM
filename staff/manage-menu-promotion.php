<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function reply($status, $data) { http_response_code($status); echo json_encode($data); exit; }
if (!isset($_SESSION['role'], $_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    reply(403, ['success'=>false, 'message'=>'Administrator access required.']);
}
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET','POST'], true)) { header('Allow: GET, POST'); reply(405,['success'=>false,'message'=>'Method not allowed.']); }
if ($method === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        reply(403, ['success'=>false,'message'=>'Invalid security token.']);
    }
}
require_once __DIR__ . '/../config/db.php';
function validId($v) {
    if ($v === null || $v === '') return null;
    $id = filter_var($v, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($id === false) reply(400,['success'=>false,'message'=>'Invalid item ID.']);
    return $id;
}
function textField($v, $max, $required = false) {
    if (!is_string($v)) reply(400,['success'=>false,'message'=>'Invalid text field.']);
    $v = trim($v);
    if (($required && $v === '') || mb_strlen($v) > $max) reply(400,['success'=>false,'message'=>'Invalid text length.']);
    return $v;
}
function money($v, $allowZero = false) {
    if (!is_numeric($v) || !is_finite((float)$v) || (float)$v > 99999.99 || (float)$v < ($allowZero ? 0 : 0.01) || round((float)$v,2) != (float)$v) {
        reply(400,['success'=>false,'message'=>'Invalid monetary value.']);
    }
    return number_format((float)$v, 2, '.', '');
}
function flag($v) { if ($v !== 0 && $v !== 1) reply(400,['success'=>false,'message'=>'Invalid status.']); return $v; }
try {
    $input = $method === 'POST' ? json_decode(file_get_contents('php://input'), true) : [];
    if (!is_array($input)) reply(400,['success'=>false,'message'=>'Invalid JSON.']);
    $type = $method === 'GET' ? ($_GET['type'] ?? '') : ($input['type'] ?? '');
    if (!in_array($type, ['menu','promotion'], true)) reply(400,['success'=>false,'message'=>'Invalid management section.']);
    if ($method === 'GET') {
        if ($type === 'menu') {
            $r=$conn->query('SELECT item_id,item_name,category,description,price,is_available FROM menu_items ORDER BY item_id DESC');
            reply(200,['success'=>true,'items'=>$r->fetch_all(MYSQLI_ASSOC)]);
        }
        $r=$conn->query('SELECT promotion_id,promotion_name,promo_code,description,discount_type,discount_value,start_date,end_date,is_active FROM promotions ORDER BY promotion_id DESC');
        reply(200,['success'=>true,'promotions'=>$r->fetch_all(MYSQLI_ASSOC)]);
    }
    if (($input['action'] ?? '') !== 'save') reply(400,['success'=>false,'message'=>'Unknown action.']);
    $id=validId($input['id'] ?? null);
    $name=textField($input['name'] ?? null,150,true);
    $description=textField($input['description'] ?? '',2000);
    $active=flag($input['active'] ?? null);
    if ($type === 'menu') {
        $category=textField($input['category'] ?? null,80,true);
        $price=money($input['price'] ?? null,true);
        if ($id === null) {
            $stmt=$conn->prepare('INSERT INTO menu_items (item_name,category,description,price,is_available) VALUES (?,?,?,?,?)');
            $stmt->bind_param('sssdi',$name,$category,$description,$price,$active);
        } else {
            $stmt=$conn->prepare('UPDATE menu_items SET item_name=?,category=?,description=?,price=?,is_available=? WHERE item_id=?');
            $stmt->bind_param('sssdii',$name,$category,$description,$price,$active,$id);
        }
    } else {
        $code=textField($input['code'] ?? null,40,true);
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $code)) reply(400,['success'=>false,'message'=>'Promo code must contain letters, numbers, underscores or hyphens.']);
        $code=strtoupper($code);
        $discountType=$input['discountType'] ?? '';
        if (!in_array($discountType,['percent','fixed'],true)) reply(400,['success'=>false,'message'=>'Invalid discount type.']);
        $discount=money($input['discountValue'] ?? null);
        if ($discountType === 'percent' && (float)$discount > 100) reply(400,['success'=>false,'message'=>'Percentage cannot exceed 100.']);
        $start=$input['startDate'] ?? ''; $end=$input['endDate'] ?? '';
        foreach ([$start,$end] as $date) {
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) reply(400,['success'=>false,'message'=>'Invalid date format.']);
            $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if (!$d || $d->format('Y-m-d') !== $date) reply(400,['success'=>false,'message'=>'Invalid calendar date.']);
        }
        if ($end < $start) reply(400,['success'=>false,'message'=>'End date must be on or after start date.']);
        if ($id === null) {
            $stmt=$conn->prepare('INSERT INTO promotions (promotion_name,promo_code,description,discount_type,discount_value,start_date,end_date,is_active) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->bind_param('ssssdssi',$name,$code,$description,$discountType,$discount,$start,$end,$active);
        } else {
            $stmt=$conn->prepare('UPDATE promotions SET promotion_name=?,promo_code=?,description=?,discount_type=?,discount_value=?,start_date=?,end_date=?,is_active=? WHERE promotion_id=?');
            $stmt->bind_param('ssssdssii',$name,$code,$description,$discountType,$discount,$start,$end,$active,$id);
        }
    }
    $stmt->execute();
    if ($id !== null && $stmt->affected_rows === 0) {
        // An unchanged existing row can also affect zero rows, so do not claim it was missing.
    }
    $stmt->close();
    reply(200,['success'=>true,'message'=>'Saved successfully.']);
} catch (mysqli_sql_exception $e) {
    error_log('UI-09 SQL error: '.$e->getMessage());
    if ($e->getCode() === 1062) reply(409,['success'=>false,'message'=>'That promotion code is already in use.']);
    reply(500,['success'=>false,'message'=>'Database operation failed.']);
} catch (Throwable $e) {
    error_log('UI-09 error: '.$e->getMessage());
    reply(500,['success'=>false,'message'=>'Unable to process request.']);
}
