<?php
// Shared helpers: session, security, auth, cart, pricing, orders
session_start();
require_once __DIR__ . '/../config/db.php';

// Works whatever the project folder is called inside htdocs
$docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
$projDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
define('BASE_URL', str_replace(' ', '%20', substr($projDir, strlen($docRoot))));
define('UPLOAD_DIR', realpath(__DIR__ . '/..') . '/uploads/');

// ---- Pricing rules (change here) ----
const DELIVERY_FEE = 40.0;          // charged below the free-delivery limit
const FREE_DELIVERY_ABOVE = 500.0;  // subtotal at which delivery is free
const TAX_RATE = 5.0;               // GST %
const ORDER_STATUSES = ['Pending', 'Preparing', 'Out for Delivery', 'Delivered', 'Cancelled'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '₹' . number_format((float)$n, 2); }
function redirect($path) { header('Location: ' . BASE_URL . '/' . ltrim($path, '/')); exit; }
function current_page() { return basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''); }

function flash($msg = null, $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---- CSRF ----
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Invalid request (CSRF check failed). Go back and try again.');
    }
}

// ---- Auth (user is re-read from the DB on every request, so blocking takes effect at once) ----
if (!empty($_SESSION['user'])) {
    $st = $pdo->prepare("SELECT id,name,role,phone,is_blocked FROM users WHERE id=?");
    $st->execute([$_SESSION['user']['id']]);
    $u = $st->fetch();
    if (!$u || $u['is_blocked']) {
        unset($_SESSION['user'], $_SESSION['cart'], $_SESSION['coupon']);
        flash('Your account is not active. Contact the admin.', 'danger');
    } else {
        $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role'], 'phone' => $u['phone']];
    }
}
function is_logged_in() { return !empty($_SESSION['user']); }
function is_admin() { return is_logged_in() && $_SESSION['user']['role'] === 'admin'; }
function is_delivery() { return is_logged_in() && $_SESSION['user']['role'] === 'delivery'; }
function require_login() {
    if (!is_logged_in()) { flash('Please log in first.', 'warning'); redirect('login.php'); }
}
function require_admin() {
    if (!is_admin()) { flash('Admin access only.', 'danger'); redirect('login.php'); }
}
function require_delivery() {
    if (!is_delivery()) { flash('Delivery partner access only.', 'danger'); redirect('login.php'); }
}
function home_for_role($role) {
    return ['admin' => 'admin/index.php', 'delivery' => 'delivery/index.php'][$role] ?? 'index.php';
}

// ---- Cart (session: food_id => quantity) ----
function cart_items(PDO $pdo) {
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return [];
    $ids = array_map('intval', array_keys($cart));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM food_items WHERE is_available = 1 AND id IN ($in)");
    $st->execute($ids);
    $rows = [];
    foreach ($st->fetchAll() as $r) {
        $r['qty'] = (int)$cart[$r['id']];
        $r['subtotal'] = $r['qty'] * $r['price'];
        $rows[] = $r;
    }
    return $rows;
}
function cart_count() { return array_sum($_SESSION['cart'] ?? []); }

// ---- Coupons and totals ----
// Returns [coupon|null, error|null]
function check_coupon(PDO $pdo, $code, $subtotal) {
    $st = $pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1");
    $st->execute([strtoupper(trim($code))]);
    $c = $st->fetch();
    if (!$c) return [null, 'Invalid coupon code.'];
    if ($c['expires_at'] && $c['expires_at'] < date('Y-m-d')) return [null, 'This coupon has expired.'];
    if ($subtotal < $c['min_order']) return [null, 'Coupon needs a minimum order of ' . money($c['min_order']) . '.'];
    return [$c, null];
}
function calc_totals($subtotal, $coupon = null) {
    $discount = 0.0;
    if ($coupon) {
        $discount = $coupon['type'] === 'percent' ? $subtotal * $coupon['value'] / 100 : (float)$coupon['value'];
        $discount = min(round($discount, 2), $subtotal);
    }
    $tax = round(($subtotal - $discount) * TAX_RATE / 100, 2);
    $delivery = $subtotal >= FREE_DELIVERY_ABOVE ? 0.0 : DELIVERY_FEE;
    return ['subtotal' => round($subtotal, 2), 'discount' => $discount, 'tax' => $tax,
            'delivery' => $delivery, 'total' => round($subtotal - $discount + $tax + $delivery, 2)];
}
// Totals for the current session cart (drops the coupon if it stopped being valid)
function cart_totals(PDO $pdo, $items) {
    $sub = array_sum(array_column($items, 'subtotal'));
    $coupon = null; $err = null;
    if (!empty($_SESSION['coupon'])) {
        [$coupon, $err] = check_coupon($pdo, $_SESSION['coupon'], $sub);
        if (!$coupon) { unset($_SESSION['coupon']); }
    }
    return [calc_totals($sub, $coupon), $coupon, $err];
}

// ---- Orders ----
// Single place that applies side effects of a status change.
function set_order_status(PDO $pdo, $orderId, $status) {
    if (!in_array($status, ORDER_STATUSES, true)) return false;
    $sql = "UPDATE orders SET status=?,
              delivered_at = IF(?='Delivered', COALESCE(delivered_at, NOW()), delivered_at),
              payment_status = CASE
                 WHEN ?='Delivered' AND payment_method='Cash on Delivery' THEN 'Paid'
                 WHEN ?='Cancelled' AND payment_status='Paid' THEN 'Refunded'
                 ELSE payment_status END
            WHERE id=?";
    return $pdo->prepare($sql)->execute([$status, $status, $status, $status, $orderId]);
}
function status_class($s) { return 'status-' . preg_replace('/\s+/', '', $s); }
function order_timeline($status) {
    if ($status === 'Cancelled') return '<div class="timeline"><div class="step cancelled"><i class="bi bi-x-circle-fill"></i><span>Cancelled</span></div></div>';
    $steps = ['Pending' => 'Placed', 'Preparing' => 'Preparing', 'Out for Delivery' => 'On the way', 'Delivered' => 'Delivered'];
    $idx = array_search($status, array_keys($steps));
    $html = '<div class="timeline">'; $i = 0;
    foreach ($steps as $label) {
        $cls = $i < $idx ? 'done' : ($i === $idx ? 'current' : '');
        if ($status === 'Delivered') $cls = 'done';
        $html .= '<div class="step ' . $cls . '"><i class="bi bi-' . ($cls ? 'check-circle-fill' : 'circle') . '"></i><span>' . $label . '</span></div>';
        $i++;
    }
    return $html . '</div>';
}
function can_review(PDO $pdo, $userId, $foodId) {
    $st = $pdo->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id=oi.order_id
                         WHERE o.user_id=? AND o.status='Delivered' AND oi.food_id=? LIMIT 1");
    $st->execute([$userId, $foodId]);
    return (bool)$st->fetchColumn();
}

// ---- Food helpers ----
function bestseller_ids(PDO $pdo) {
    static $ids = null;
    if ($ids === null) {
        $ids = $pdo->query("SELECT oi.food_id FROM order_items oi JOIN orders o ON o.id=oi.order_id
                            WHERE o.status<>'Cancelled' AND oi.food_id IS NOT NULL
                            GROUP BY oi.food_id ORDER BY SUM(oi.quantity) DESC LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
    }
    return $ids;
}
function favourite_ids(PDO $pdo) {
    if (!is_logged_in()) return [];
    $st = $pdo->prepare("SELECT food_id FROM favourites WHERE user_id=?");
    $st->execute([$_SESSION['user']['id']]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}
function stars($avg) {
    $avg = (float)$avg; $h = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        $h .= '<i class="bi bi-star' . ($avg >= $i ? '-fill' : ($avg >= $i - .5 ? '-half' : '')) . '"></i>';
    }
    return $h . '</span>';
}
function veg_mark($isVeg) {
    return '<span class="veg-mark ' . ($isVeg ? 'veg' : 'nonveg') . '" title="' . ($isVeg ? 'Vegetarian' : 'Non-vegetarian') . '"><i></i></span>';
}
function food_image($img) {
    return $img ? BASE_URL . '/uploads/' . e($img) : BASE_URL . '/assets/placeholder.svg';
}

// Image upload (jpg/png/webp, max 2MB). Returns filename, null if none, false if invalid.
function upload_image($field) {
    if (empty($_FILES[$field]['name'])) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) return false;
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) return false;
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name) ? $name : false;
}
