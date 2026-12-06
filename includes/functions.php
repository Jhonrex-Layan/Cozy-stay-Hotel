<?php
require_once __DIR__ . '/db.php';

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return '₱' . number_format((float)$v, 2); }
function dt($v, $fmt = 'M j, Y g:i A'): string { return $v ? date($fmt, strtotime($v)) : '—'; }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_valid(): bool {
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $s = $_SESSION['csrf'] ?? '';
    return is_string($t) && $s !== '' && hash_equals($s, $t);   // an empty token must never match an empty session value
}
function csrf_check(): void {
    if (!csrf_valid()) { http_response_code(419); exit('Session expired. Please go back and reload the page.'); }
}

function setting(string $key, $default = null) {
    static $cache = null;
    if ($cache === null) $cache = db()->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $cache[$key] ?? $default;
}

function log_activity(string $action, string $details = ''): void {
    $st = db()->prepare('INSERT INTO activity_log (user_id, action, details) VALUES (?,?,?)');
    $st->execute([$_SESSION['user']['id'] ?? null, $action, $details]);
}

const ROOM_STATUSES = ['available' => 'Available', 'occupied' => 'Occupied', 'cleaning' => 'Cleaning', 'maintenance' => 'Maintenance', 'reserved' => 'Reserved'];
const CHARGE_CATEGORIES = ['food' => 'Food & Beverage', 'laundry' => 'Laundry', 'minibar' => 'Minibar', 'service' => 'Room Service', 'damage' => 'Damage/Penalty', 'other' => 'Other'];
const PAY_METHODS = ['cash' => 'Cash', 'card' => 'Card', 'gcash' => 'GCash/E-wallet', 'bank' => 'Bank Transfer', 'other' => 'Other'];

/** Nights between two datetimes by calendar date (min 1). */
function nights_between(string $from, string $to): int {
    $a = new DateTime(date('Y-m-d', strtotime($from)));
    $b = new DateTime(date('Y-m-d', strtotime($to)));
    return max(1, (int)$a->diff($b)->format('%r%a'));
}

/** Full bill for a stay. Active stays bill max(planned, elapsed) nights; closed stays use the stored value. */
function stay_bill(int $stayId): array {
    $pdo = db();
    $st = $pdo->prepare('SELECT s.*, r.room_number, rt.name AS type_name, g.full_name, g.phone, g.email
        FROM stays s JOIN rooms r ON r.id = s.room_id JOIN room_types rt ON rt.id = r.type_id JOIN guests g ON g.id = s.guest_id WHERE s.id = ?');
    $st->execute([$stayId]);
    $stay = $st->fetch();
    if (!$stay) return [];
    if ($stay['status'] === 'checked_out' && $stay['nights_billed']) {
        $nights = (int)$stay['nights_billed'];
    } else {
        $planned = nights_between($stay['check_in'], $stay['expected_checkout']);
        $elapsed = nights_between($stay['check_in'], date('Y-m-d H:i:s'));
        $nights = max($planned, $elapsed);
    }
    $c = $pdo->prepare('SELECT * FROM charges WHERE stay_id = ? AND voided = 0 ORDER BY created_at');
    $c->execute([$stayId]);
    $charges = $c->fetchAll();
    $p = $pdo->prepare('SELECT * FROM payments WHERE stay_id = ? ORDER BY created_at');
    $p->execute([$stayId]);
    $payments = $p->fetchAll();

    $roomTotal = $nights * (float)$stay['rate'];
    $chargesTotal = array_sum(array_map(fn($x) => $x['qty'] * $x['unit_price'], $charges));
    $discount = min((float)$stay['discount'], $roomTotal + $chargesTotal);
    $subtotal = $roomTotal + $chargesTotal - $discount;
    $taxRate = (float)setting('tax_rate', 12);
    $tax = round($subtotal * $taxRate / 100, 2);
    $total = round($subtotal + $tax, 2);
    $paid = array_sum(array_column($payments, 'amount'));
    return compact('stay', 'nights', 'charges', 'payments', 'roomTotal', 'chargesTotal', 'discount', 'subtotal', 'taxRate', 'tax', 'total', 'paid') + ['balance' => round($total - $paid, 2)];
}
