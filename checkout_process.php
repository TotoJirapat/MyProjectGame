<?php
// 1 เริ่ม Session เพื่อดึงข้อมูลผู้ใช้และสินค้าในตะกร้า
session_start();
require 'connectDB.php';
// ถ้าไม่ได้ล็อกอิน หรือ ตะกร้าสินค้าว่างเปล่า ให้เด้งกลับไปหน้าอื่นทันที
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_counts = array_count_values($_SESSION['cart']);// นับจำนวนเกมแต่ละเกม
$payment_method = $_POST['payment_method'] ?? 'promptpay';// รับวิธีชำระเงิน

$order_success = false;// สถานะการสั่งซื้อว่าสำเร็จไหม
$error_msg = "";// เก็บข้อความแจ้งเตือนกรณีเกิดข้อผิดพลาด

// Transaction 
$conn->begin_transaction();

try {
    // เช็คโปรโมชั่น
    $current_time = date('Y-m-d H:i:s');
    $promo_res = $conn->query("SELECT * FROM promotions WHERE '$current_time' BETWEEN start_date AND end_date LIMIT 1");
    $global_promo = ($promo_res && $promo_res->num_rows > 0) ? $promo_res->fetch_assoc() : null;

    // วนลูปจัดการสินค้าทีละรายการในตะกร้า
    foreach ($cart_counts as $game_id => $qty) {
        // ดึงข้อมูลเกมมาดูว่ายังมีสถานะ active ไหม และราคาเท่าไหร่
        $stmt = $conn->prepare("SELECT title, price FROM games WHERE id = ? AND status = 'active'");
        if (!$stmt) throw new Exception("Error (games): " . $conn->error);
        $stmt->bind_param("i", $game_id);
        $stmt->execute();
        $game_data = $stmt->get_result()->fetch_assoc();
        if (!$game_data) throw new Exception("ไม่พบข้อมูลเกม (ID: $game_id)");

        // คำนวณราคาสุทธิและอาจมีส่วนลด
        $original_price = (float)$game_data['price'];
        $final_unit_price = $original_price;
        $promo_id = null;

        if ($global_promo) {
            $promo_id = isset($global_promo['id']) ? $global_promo['id'] : null;
            if (!empty($global_promo['discount_percent']) && (float)$global_promo['discount_percent'] > 0) {
                $final_unit_price = $original_price - ($original_price * ((float)$global_promo['discount_percent'] / 100));
            }
        }

        //ค้นหาคีย์เกมที่ว่างอยู่ status = available ให้พอดีกับจำนวนที่ซื้อ
        //ใช้คำสั่ง FOR UPDATE เพื่อล็อกคีย์นี้ไว้ชั่วคราว ป้องกันคนอื่นกดซื้อตัดหน้าพร้อมกัน
        $key_stmt = $conn->prepare("SELECT game_key FROM game_keys WHERE game_id = ? AND status = 'available' LIMIT ? FOR UPDATE");
        if (!$key_stmt) throw new Exception("Error (game_keys): " . $conn->error);
        $key_stmt->bind_param("ii", $game_id, $qty);
        $key_stmt->execute();
        $keys_result = $key_stmt->get_result();

        // เช็คว่าจำนวนคีย์ พอดีกับจำนวนที่ลูกค้าอยากซื้อไหม
        if ($keys_result->num_rows < $qty) {
            throw new Exception("ขออภัย สต็อกคีย์เกม '" . $game_data['title'] . "' มีไม่เพียงพอ");
        }
        //ถ้าคีย์มีพอ ให้วนลูปจัดการทีละคีย์
        while ($key_row = $keys_result->fetch_assoc()) {
            $current_key = $key_row['game_key'];
            //บันทึกลงในตารางคำสั่งซื้อ (orders)
            $ins_sql = "INSERT INTO orders (user_id, total_price, order_status, payment_method, payment_status, game_key_id, promotion_id) VALUES (?, ?, 'completed', ?, 'paid', ?, ?)";
            $ins_stmt = $conn->prepare($ins_sql);
            if (!$ins_stmt) throw new Exception("Error (orders insert): " . $conn->error);
            $ins_stmt->bind_param("idssi", $user_id, $final_unit_price, $payment_method, $current_key, $promo_id);
            if (!$ins_stmt->execute()) throw new Exception("ไม่สามารถบันทึกข้อมูลคำสั่งซื้อได้");

            //อัปเดตสถานะคีย์เกมในตาราง game_keys ให้เป็น ขายแล้ว (sold)
            $upd_stmt = $conn->prepare("UPDATE game_keys SET status = 'sold' WHERE game_key = ?");
            if (!$upd_stmt) throw new Exception("Error (keys update): " . $conn->error);
            $upd_stmt->bind_param("s", $current_key);
            if (!$upd_stmt->execute()) throw new Exception("ไม่สามารถตัดสต็อกคีย์ได้");
        }
    }

    // ยืนยันการสั่งซื้อสำเร็จ 
    $conn->commit(); // ยืนยันการเปลี่ยนแปลงข้อมูลทั้งหมดลงฐานข้อมูลจริงๆ
    $_SESSION['cart'] = []; // ล้างข้อมูลในตะกร้าทิ้ง
    $order_success = true; // ตั้งสถานะว่าสั่งซื้อสำเร็จ

    // กรณีสั่งซื้อไม่สำเร็จ
} catch (Exception $e) {
    $conn->rollback();
    $error_msg = $e->getMessage();
    $order_success = false;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Status — GameStore</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --red: #D0021B; --red-dark: #A50015; --red-light: rgba(208,2,27,0.08);
            --green: #16a34a; --green-light: rgba(22,163,74,0.08);
            --white: #fff; --off: #F6F4F4; --border: #E5DEDE; --text: #1A1212; --muted: #887070;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--off); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Barlow', sans-serif; padding: 20px; }
        body::before { content: ''; position: fixed; inset: 0; background: radial-gradient(ellipse 70% 50% at 50% 0%, rgba(208,2,27,0.06) 0%, transparent 60%); pointer-events: none; }
        /* แสดงผลลัพธ์สินค้า */
        .card { background: var(--white); border-radius: 14px; border: 1px solid var(--border); max-width: 520px; width: 100%; overflow: hidden; box-shadow: 0 12px 48px rgba(208,2,27,0.12); position: relative; z-index: 1; text-align: center; }
        .card-top-success { height: 6px; background: var(--green); }
        .card-top-error { height: 6px; background: var(--red); }
        .card-body { padding: 48px 40px 40px; }
        /* ไอคอนวงกลม */
        .icon-circle { width: 90px; height: 90px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.8rem; margin: 0 auto 24px; }
        .icon-circle.success { background: var(--green-light); color: var(--green); border: 2px solid rgba(22,163,74,0.2); }
        .icon-circle.error { background: var(--red-light); color: var(--red); border: 2px solid rgba(208,2,27,0.2); }
        h2 { font-family: 'Barlow Condensed', sans-serif; font-size: 2rem; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; color: var(--text); margin-bottom: 12px; }
        p { color: var(--muted); line-height: 1.7; font-size: 0.95rem; }
        /* กล่องแสดงข้อความ error */
        .error-detail { background: var(--red-light); border: 1px solid rgba(208,2,27,0.2); border-left: 4px solid var(--red); border-radius: 6px; padding: 14px 16px; margin: 20px 0; text-align: left; font-size: 0.87rem; color: var(--red); }
        .divider { height: 1px; background: var(--border); margin: 28px 0; }
        /* ปุ่มต่างๆ */
        .btn-primary { display: block; width: 100%; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1.1rem; letter-spacing: 2px; text-transform: uppercase; border: none; border-radius: 8px; padding: 16px; cursor: pointer; text-decoration: none; transition: background 0.2s, transform 0.15s, box-shadow 0.2s; box-shadow: 0 4px 16px rgba(208,2,27,0.25); margin-bottom: 12px; }
        .btn-primary:hover { background: var(--red-dark); transform: translateY(-2px); color: #fff; }
        .btn-ghost { display: block; text-align: center; color: var(--muted); font-size: 0.88rem; text-decoration: none; padding: 8px; transition: color 0.2s; }
        .btn-ghost:hover { color: var(--red); }
    </style>
</head>
<body>
<div class="card">
    <?php if ($order_success): ?>
        <div class="card-top-success"></div>
        <div class="card-body">
            <div class="icon-circle success"><i class="bi bi-check-lg"></i></div>
            <h2>สำเร็จแล้ว!</h2>
            <p>ระบบได้รับคำสั่งซื้อและตัดยอดชำระเงินเรียบร้อยแล้ว<br>สินค้าถูกส่งเข้าบัญชีของคุณเรียบร้อย</p>
            <div class="divider"></div>
            <a href="order_history.php" class="btn-primary"><i class="bi bi-box-seam"></i> รับคีย์เกมของฉัน</a>
            <a href="index.php" class="btn-ghost">กลับหน้าแรก</a>
        </div>
    <?php else: ?>
        <div class="card-top-error"></div>
        <div class="card-body">
            <div class="icon-circle error"><i class="bi bi-exclamation-lg"></i></div>
            <h2>เกิดข้อผิดพลาด</h2>
            <p>ไม่สามารถดำเนินการสั่งซื้อได้ในขณะนี้</p>
            <div class="error-detail">⚠ <?php echo htmlspecialchars($error_msg); ?></div>
            <a href="cart.php" class="btn-primary" style="background:#666;">กลับไปที่ตะกร้า</a>
            <a href="index.php" class="btn-ghost">กลับหน้าแรก</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>