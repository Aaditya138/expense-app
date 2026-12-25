<?php
require __DIR__ . '/../config/db.php';
date_default_timezone_set('Asia/Kolkata');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], post('csrf'))) {
    http_response_code(403);
    exit('Form expired. Go back and refresh the page.');
}

// Every page needs login, except those that define PUBLIC_PAGE
if (!defined('PUBLIC_PAGE') && !uid()) go('login.php');

function uid() { return $_SESSION['user_id'] ?? null; }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function post($k) { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get($k) { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function csrf() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function money($v) { return '₹' . number_format((float)$v, 2); }
function go($to) { header("Location: $to"); exit; }
function query($sql, $args = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($args); return $s; }
function valid_amount($v) { return preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v) && $v > 0; }
function valid_date($v) { $d = DateTime::createFromFormat('!Y-m-d', $v); return $d && $d->format('Y-m-d') === $v; }
function categories() { return query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR); }
function options($list, $selected) {
    foreach ($list as $value => $label)
        echo '<option value="' . h($value) . '"' . ((string)$value === (string)$selected ? ' selected' : '') . '>' . h($label) . '</option>';
}
// Your own spending: your share if the expense is split, otherwise the full amount
const MY_SHARE = 'COALESCE((SELECT s.amount FROM expense_splits s WHERE s.expense_id = e.id AND s.member_id IS NULL), e.amount)';
