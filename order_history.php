<?php
// 1 เริ่ม Session เพื่อเช็คสถานะการล็อกอิน
session_start();
require 'connectDB.php';

// 2 ถ้ายังไม่ล็อกอิน ให้เด้งไปหน้า login ก่อน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// ดึงข้อมูลประวัติการสั่งซื้อ จาก 3 ตารางมารวมกัน
// 1 ตาราง orders ดึงข้อมูล ราคา, วันที่, วิธีจ่ายเงิน
// 2 ตาราง game_keys ตัวคีย์เกม 
// 3 ตาราง games  ดึงข้อมูลชื่อเกม, ภาพปก, แพลตฟอร์ม
$sql = "SELECT o.*, g.title, g.image, g.platform, k.game_key 
        FROM orders o 
        JOIN game_keys k ON o.game_key_id = k.game_key 
        JOIN games g ON k.game_id = g.id 
        WHERE o.user_id = ? 
        ORDER BY o.created_at DESC"; // เรียงจากวันที่สั่งซื้อล่าสุดขึ้นก่อน

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders — GameStore</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --red: #D0021B; --red-dark: #A50015; --red-light: rgba(208,2,27,0.07);
            --white: #fff; --off: #F6F4F4; --off2: #F0EDED;
            --border: #E5DEDE; --text: #1A1212; --muted: #887070;
            --green: #16a34a; --green-light: rgba(22,163,74,0.09);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        /* Footer อยู่ด้าง */
        body { background: var(--off); color: var(--text); font-family: 'Barlow', sans-serif; display: flex; flex-direction: column; min-height: 100vh; }

        /* แถบเมนูด้านบน */
        .top-bar { background: var(--white); border-bottom: 2px solid var(--red); padding: 14px 0; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 12px rgba(208,2,27,0.08); }
        .top-bar-inner { max-width: 1000px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .brand-name { font-family: 'Barlow Condensed', sans-serif; font-size: 1.8rem; font-weight: 800; letter-spacing: 2px; color: var(--text); text-decoration: none; }
        .brand-name span { color: var(--red); }
        .back-link { font-size: 0.88rem; font-weight: 600; color: var(--muted); text-decoration: none; display: flex; align-items: center; gap: 5px; transition: color 0.2s; }
        .back-link:hover { color: var(--red); }

        /* Layout  */
        .container { max-width: 1000px; margin: 40px auto; padding: 0 24px; flex: 1; width: 100%; }
        .page-title { font-family: 'Barlow Condensed', sans-serif; font-size: 2rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--text); margin-bottom: 28px; display: flex; align-items: center; gap: 12px; }
        .page-title i { color: var(--red); }
        .count-badge { background: var(--red); color: #fff; font-size: 0.9rem; font-weight: 700; padding: 2px 10px; border-radius: 20px; font-family: 'Barlow', sans-serif; letter-spacing: 0; }

        /* จำนวนรายการสั่งซื้อ */
        .empty-box { background: var(--white); border: 2px dashed var(--border); border-radius: 12px; padding: 64px 20px; text-align: center; }
        .empty-box i { font-size: 3rem; color: #ddd; display: block; margin-bottom: 16px; }
        .empty-box p { color: var(--muted); font-size: 1.05rem; margin-bottom: 20px; }
        .btn-shop { display: inline-block; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; padding: 12px 28px; border-radius: 6px; text-decoration: none; transition: background 0.2s; }
        .btn-shop:hover { background: var(--red-dark); color: #fff; }

        /*ประวัติการสั่งซื้อ */
        .order-card { background: var(--white); border: 1px solid var(--border); border-radius: 12px; margin-bottom: 20px; overflow: hidden; box-shadow: 0 2px 12px rgba(208,2,27,0.06); transition: box-shadow 0.2s; }
        .order-card:hover { box-shadow: 0 4px 24px rgba(208,2,27,0.12); }
        .order-grid { display: grid; grid-template-columns: 1fr 1fr; }
        @media(max-width: 700px) { .order-grid { grid-template-columns: 1fr; } }

       /* ฝั่งซ้าย ข้อมูลเกมและราคา */
        .order-left { padding: 24px; border-right: 1px solid var(--border); display: flex; align-items: flex-start; gap: 18px; }
        .order-img { width: 88px; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border); flex-shrink: 0; }
        .order-meta { flex: 1; }
        .order-title { font-family: 'Barlow Condensed', sans-serif; font-size: 1.2rem; font-weight: 700; letter-spacing: 0.5px; color: var(--text); margin-bottom: 10px; }
        .meta-row { font-size: 0.82rem; color: var(--muted); margin-bottom: 5px; display: flex; align-items: center; gap: 6px; }
        .meta-row strong { color: var(--text); font-weight: 600; }
        .platform-badge { background: var(--red-light); color: var(--red); font-weight: 700; font-size: 0.75rem; letter-spacing: 1px; padding: 2px 8px; border-radius: 4px; text-transform: uppercase; }
        .order-price { font-family: 'Barlow Condensed', sans-serif; font-size: 1.5rem; font-weight: 800; color: var(--red); margin-top: 10px; }

        /* ฝั่งขวา ส่วนรับคีย์เกม */
        .order-right { padding: 24px; background: var(--off); }
        .warning-box { background: rgba(208,2,27,0.05); border: 1px solid rgba(208,2,27,0.2); border-left: 3px solid var(--red); border-radius: 6px; padding: 10px 14px; font-size: 0.82rem; color: var(--red); margin-bottom: 16px; display: flex; align-items: flex-start; gap: 8px; }
        .warning-box i { flex-shrink: 0; margin-top: 1px; }

        .confirm-check { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 16px; cursor: pointer; }
        .confirm-check input { width: 18px; height: 18px; accent-color: var(--red); margin-top: 2px; cursor: pointer; flex-shrink: 0; }
        .confirm-check span { font-size: 0.82rem; color: var(--muted); line-height: 1.5; }

        /* ปุ่มรับคีย์ */
        .btn-get-code { width: 100%; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1rem; letter-spacing: 1.5px; text-transform: uppercase; border: none; border-radius: 6px; padding: 13px; cursor: pointer; transition: background 0.2s, transform 0.15s, box-shadow 0.2s; box-shadow: 0 3px 12px rgba(208,2,27,0.22); display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-get-code:hover:not(:disabled) { background: var(--red-dark); transform: translateY(-2px); box-shadow: 0 5px 18px rgba(208,2,27,0.32); }
        .btn-get-code:disabled { background: #ddd; color: #aaa; box-shadow: none; cursor: not-allowed; }

        /* ส่วนแสดงผลคีย์เกม (ถูกซ่อนไว้ในตอนแรก) */
        .code-area { display: none; }
        .code-success-msg { font-size: 0.82rem; color: var(--green); font-weight: 600; margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }
        .code-box { background: var(--white); border: 2px solid var(--red); border-radius: 8px; padding: 16px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .code-text { font-family: 'Courier New', monospace; font-size: 1.1rem; font-weight: 700; color: var(--red); letter-spacing: 2px; word-break: break-all; }
        .btn-copy { background: var(--red-light); border: 1px solid rgba(208,2,27,0.2); color: var(--red); padding: 6px 12px; border-radius: 5px; cursor: pointer; font-size: 0.82rem; font-weight: 600; white-space: nowrap; transition: background 0.2s; }
        .btn-copy:hover { background: var(--red); color: #fff; }
        .btn-hide { background: none; border: none; color: var(--muted); font-size: 0.8rem; cursor: pointer; text-decoration: underline; margin-top: 10px; display: block; transition: color 0.2s; }
        .btn-hide:hover { color: var(--red); }

        footer { background: var(--text); color: rgba(255,255,255,0.4); text-align: center; padding: 24px; font-size: 0.83rem; margin-top: auto; }
        footer span { color: var(--red); }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="top-bar-inner">
        <a href="index.php" class="brand-name">GAME<span>STORE</span></a>
        <a href="index.php" class="back-link"><i class="bi bi-house-door"></i> Back to Store</a>
    </div>
</div>

<div class="container">
    <div class="page-title">
        <i class="bi bi-box-seam"></i>
        My Orders
        <span class="count-badge"><?php echo $orders_result->num_rows; ?></span>
    </div>

    <?php if ($orders_result->num_rows == 0): ?>
        <div class="empty-box">
            <i class="bi bi-bag-x"></i>
            <p>คุณยังไม่มีประวัติการสั่งซื้อ</p>
            <a href="index.php" class="btn-shop">เลือกซื้อเกมเลย!</a>
        </div>
    <?php endif; ?>

    <?php while($order = $orders_result->fetch_assoc()): ?>
        <div class="order-card">
            <div class="order-grid">
                <!-- LEFT: GAME INFO -->
                <div class="order-left">
                    <img src="uploads/<?php echo $order['image']; ?>" class="order-img" alt="<?php echo htmlspecialchars($order['title']); ?>">
                    <div class="order-meta">
                        <div class="order-title"><?php echo htmlspecialchars($order['title']); ?></div>
                        <div class="meta-row">
                            <i class="bi bi-calendar3"></i>
                            <strong><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></strong>
                        </div>
                        <div class="meta-row">
                            <i class="bi bi-wallet2"></i>
                            <strong><?php echo strtoupper($order['payment_method'] ?? 'Unknown'); ?></strong>
                        </div>
                        <div class="meta-row">
                            <i class="bi bi-display"></i>
                            <span class="platform-badge"><?php echo $order['platform']; ?></span>
                        </div>
                        <div class="order-price">฿<?php echo number_format($order['total_price'], 2); ?></div>
                    </div>
                </div>

                <!-- RIGHT: GET CODE -->
                <div class="order-right">
                    <div id="reveal-<?php echo $order['id']; ?>">
                        <div class="warning-box">
                            <i class="bi bi-exclamation-circle-fill"></i>
                            <span>กรุณาตรวจสอบแพลตฟอร์มและข้อมูลเกมให้ถูกต้องก่อนกดรับคีย์ หากรับคีย์แล้วจะไม่สามารถขอคืนเงินได้</span>
                        </div>
                        <label class="confirm-check" for="chk-<?php echo $order['id']; ?>">
                            <input type="checkbox" id="chk-<?php echo $order['id']; ?>" onchange="toggleBtn(<?php echo $order['id']; ?>)">
                            <span>ข้าพเจ้าตรวจสอบแล้วว่าข้อมูลถูกต้อง และยอมรับเงื่อนไข</span>
                        </label>
                        <button id="btn-<?php echo $order['id']; ?>" class="btn-get-code" disabled onclick="showCode(<?php echo $order['id']; ?>)">
                            <i class="bi bi-eye"></i> GET MY CODE
                        </button>
                    </div>

                    <div class="code-area" id="code-<?php echo $order['id']; ?>">
                        <div class="code-success-msg"><i class="bi bi-check-circle-fill"></i> Your game code is ready:</div>
                        <div class="code-box">
                            <span class="code-text" id="key-<?php echo $order['id']; ?>"><?php echo htmlspecialchars($order['game_key']); ?></span>
                            <button class="btn-copy" onclick="copyKey('key-<?php echo $order['id']; ?>')"><i class="bi bi-copy"></i> Copy</button>
                        </div>
                        <button class="btn-hide" onclick="hideCode(<?php echo $order['id']; ?>)">ซ่อนคีย์</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<footer>&copy; 2026 <span>GameStore</span> Inc.</footer>

<script>
    // ปลดล็อกปุ่มรับคีย์
    function toggleBtn(id) {
        document.getElementById('btn-' + id).disabled = !document.getElementById('chk-' + id).checked;
    }
    // โชว์คีย์เกม
    function showCode(id) {
        document.getElementById('reveal-' + id).style.display = 'none';
        document.getElementById('code-' + id).style.display = 'block';
    }
    // ซ่อนคีย์เกม
    function hideCode(id) {
        document.getElementById('code-' + id).style.display = 'none';
        document.getElementById('reveal-' + id).style.display = 'block';
        document.getElementById('chk-' + id).checked = false;
        document.getElementById('btn-' + id).disabled = true;
    }
    // ฟังก์ชันคัดลอกข้อความ
    function copyKey(elemId) {
        var text = document.getElementById(elemId).innerText;
        navigator.clipboard.writeText(text).then(function() {
            alert('คัดลอกคีย์เรียบร้อย: ' + text);
        });
    }
</script>
</body>
</html>