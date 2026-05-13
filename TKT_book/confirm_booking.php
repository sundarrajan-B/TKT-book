<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$show_id        = (int)$_POST['show_id'];
$seat_ids_raw   = trim($_POST['seats'] ?? '');
$total          = (float)$_POST['total'];
$fee            = (float)$_POST['fee'];
$payment_method = $_POST['payment_method'] ?? 'card';
$offer_code     = strtoupper(trim($_POST['offer_code'] ?? ''));
$user_id        = $_SESSION['user_id'];

if (!$show_id || !$seat_ids_raw) {
    header('Location: index.php?err=invalid'); exit;
}

$seat_ids = array_map('intval', explode(',', $seat_ids_raw));
if (empty($seat_ids)) { header('Location: index.php?err=no_seats'); exit; }

// Server-side cap: max 10 seats per booking
if (count($seat_ids) > 10) {
    header('Location: booking.php?show=' . $show_id . '&err=max_seats');
    exit;
}

try {
    db()->beginTransaction();

    // Verify seats not already booked
    $placeholders = implode(',', array_fill(0, count($seat_ids), '?'));
    $check = db()->prepare("
        SELECT bs.seat_id FROM booking_seats bs
        JOIN bookings b ON b.id = bs.booking_id
        WHERE b.show_id = ? AND b.booking_status = 'confirmed'
        AND bs.seat_id IN ($placeholders)
    ");
    $check->execute(array_merge([$show_id], $seat_ids));
    if ($check->rowCount() > 0) {
        db()->rollBack();
        header('Location: booking.php?show=' . $show_id . '&err=seat_taken'); exit;
    }

    // Get seat prices
    $sp = db()->prepare("SELECT se.id, st.price FROM seats se JOIN seat_types st ON st.id = se.seat_type_id WHERE se.id IN ($placeholders)");
    $sp->execute($seat_ids);
    $seat_prices = $sp->fetchAll(PDO::FETCH_KEY_PAIR);

    // Offer discount
    $discount = 0;
    if ($offer_code) {
        $of = db()->prepare("SELECT * FROM offers WHERE code=? AND is_active=1 AND valid_from<=CURDATE() AND valid_to>=CURDATE()");
        $of->execute([$offer_code]);
        $offer = $of->fetch();
        if ($offer) {
            $subtotal = array_sum($seat_prices);
            $discount = min($subtotal * $offer['discount_pct'] / 100, $offer['max_discount']);
            $total = max(0, $subtotal - $discount + $fee);
        }
    }

    // Create booking
    $ref = gen_ref();
    $ins = db()->prepare("INSERT INTO bookings (booking_ref,user_id,show_id,total_seats,total_amount,convenience_fee,payment_method,payment_status,booking_status) VALUES(?,?,?,?,?,?,'$payment_method','paid','confirmed')");
    $ins->execute([$ref, $user_id, $show_id, count($seat_ids), $total, $fee]);
    $booking_id = db()->lastInsertId();

    // Insert booking seats
    $bs = db()->prepare("INSERT INTO booking_seats (booking_id,seat_id,price_paid) VALUES(?,?,?)");
    foreach ($seat_ids as $sid) {
        $bs->execute([$booking_id, $sid, $seat_prices[$sid] ?? 0]);
    }

    db()->commit();
    audit('BOOK', 'bookings', $booking_id, "ref=$ref seats=$seat_ids_raw");
    header('Location: ticket.php?ref=' . $ref);
    exit;

} catch (Exception $e) {
    db()->rollBack();
    header('Location: booking.php?show=' . $show_id . '&err=db_error');
    exit;
}
?>
