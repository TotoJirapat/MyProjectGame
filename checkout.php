<?php
// 1. เริ่มใช้งาน Session
session_start();
require 'connectDB.php';

// ถ้ายังไม่ล็อกอิน ให้เด้งไปหน้า login
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
// ถ้าตะกร้าสินค้าว่างเปล่า ให้เด้งกลับไปหน้าตะกร้า
if (empty($_SESSION['cart'])) { header("Location: cart.php"); exit(); }

// เก็บข้อมูลสรุปยอด
$cart_counts = array_count_values($_SESSION['cart']);// นับจำนวนเกมแต่ละ ID ในตะกร้า
$display_items = []; // เก็บข้อมูลเกมแต่ละชิ้นที่จะเอาไปแสดง
$total_original_price = 0; // ยอดรวมก่อนหักส่วนลด
$total_price = 0; // ยอดรวมหลังหักส่วนลด
$total_items = 0; // จำนวนชิ้นสินค้าทั้งหมด

// ดึงข้อมูลเกมและคำนวณราคา
if (!empty($cart_counts)) {
    // นำ ID เกมทั้งหมดในตะกร้ามาเรียงต่อกันเป็น String
    $ids = implode(',', array_map('intval', array_keys($cart_counts)));
    $promo_res = $conn->query("SELECT * FROM promotions ORDER BY id DESC LIMIT 1");
    $global_promo = ($promo_res && $promo_res->num_rows > 0) ? $promo_res->fetch_assoc() : null;
    // ดึงข้อมูลเกมที่ผู้ใช้เลือกไว้ในตะกร้า
    $sql_games = "SELECT * FROM games WHERE id IN ($ids)";
    $res_games = $conn->query($sql_games);
    if ($res_games) {
        // วนลูปประมวลผลเกมแต่ละรายการ
        while($row = $res_games->fetch_assoc()) {
            $row['qty'] = $cart_counts[$row['id']];// จำนวนชิ้นของเกมนี้
            $original_price = (float)$row['price'];// ราคาเต็มต่อชิ้น
            $final_price = $original_price;
            // ถ้ามีโปรโมชั่นคำนวณส่วนลด
            if ($global_promo) {
                if (!empty($global_promo['discount_percent']) && (float)$global_promo['discount_percent'] > 0) {
                    $final_price = $original_price - ($original_price * ((float)$global_promo['discount_percent'] / 100));
                }
            }
            // บันทึกราคาที่คำนวณเสร็จแล้วลงใน Array
            $row['final_price'] = $final_price;
            $row['line_subtotal'] = $row['final_price'] * $row['qty']; //(ราคาขาย * จำนวน)
            // บันทึกยอดรวม
            $total_original_price += ($original_price * $row['qty']);
            $total_price += $row['line_subtotal'];
            $total_items += $row['qty'];
            $display_items[] = $row;
        }
    }
}
// คำนวณหาส่วนลดรวม
$total_discount = $total_original_price - $total_price;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment — GameStore</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --red: #D0021B; --red-dark: #A50015; --red-light: rgba(208,2,27,0.07);
            --white: #fff; --off: #F6F4F4; --border: #E5DEDE; --text: #1A1212; --muted: #887070;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--off); color: var(--text); font-family: 'Barlow', sans-serif; }

        /* แถบด้านบน Top bar มีปุ่มกดย้อนกลับ */
        .top-bar { background: var(--white); border-bottom: 2px solid var(--red); padding: 14px 0; box-shadow: 0 2px 12px rgba(208,2,27,0.08); }
        .top-bar-inner { max-width: 1100px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; gap: 16px; }
        .back-link { font-size: 0.9rem; font-weight: 600; color: var(--red); text-decoration: none; display: flex; align-items: center; gap: 6px; }
        .back-link:hover { color: var(--red-dark); }
        .top-bar-title { font-family: 'Barlow Condensed', sans-serif; font-size: 1.4rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--text); }

        /* การจัด Layout หน้าจอแบบ Grid แบ่งเป็น 2 คอลัมน์ ช่องทางชำระ, สรุปยอด) */
        .container { max-width: 1100px; margin: 40px auto; padding: 0 24px; }
        .grid { display: grid; grid-template-columns: 1fr 380px; gap: 32px; align-items: start; }
        @media(max-width: 900px){ .grid { grid-template-columns: 1fr; } }
        .section-head { font-family: 'Barlow Condensed', sans-serif; font-size: 1.5rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--text); margin-bottom: 20px; padding-bottom: 12px; border-bottom: 2px solid var(--border); }

        /* ตัวเลือกช่องทางชำระเงิน */
        .pay-option { background: var(--white); border: 2px solid var(--border); border-radius: 10px; padding: 18px 20px; margin-bottom: 12px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; transition: border-color 0.2s, background 0.2s, box-shadow 0.2s; }
        .pay-option:hover { border-color: var(--red); background: var(--red-light); }
        .pay-option.active { border-color: var(--red); background: var(--red-light); box-shadow: 0 2px 12px rgba(208,2,27,0.12); }
        .pay-option input[type="radio"] { width: 20px; height: 20px; accent-color: var(--red); cursor: pointer; margin-right: 14px; flex-shrink: 0; }
        .pay-label { font-weight: 600; font-size: 1rem; color: var(--text); }
        .pay-icon { font-size: 1.6rem; color: var(--muted); }

        /* ส่วนข้อตกลงและเงื่อนไข */
        .terms-wrap { background: var(--white); border: 1px solid var(--border); border-radius: 10px; padding: 20px; margin-top: 20px; }
        .terms-check { display: flex; align-items: flex-start; gap: 12px; cursor: pointer; }
        .terms-check input { width: 20px; height: 20px; accent-color: var(--red); margin-top: 2px; flex-shrink: 0; cursor: pointer; }
        .terms-check span { font-size: 0.9rem; color: var(--muted); line-height: 1.5; }
        .terms-check a { color: var(--red); text-decoration: underline; }

        /* ปุ่มยืนยันชำระเงิน */
        .btn-buy { display: block; width: 100%; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1.2rem; letter-spacing: 2px; text-transform: uppercase; border: none; border-radius: 8px; padding: 17px; cursor: pointer; margin-top: 20px; transition: background 0.2s, transform 0.15s, box-shadow 0.2s; box-shadow: 0 4px 20px rgba(208,2,27,0.28); }
        .btn-buy:hover:not(:disabled) { background: var(--red-dark); transform: translateY(-2px); box-shadow: 0 6px 28px rgba(208,2,27,0.38); }
        .btn-buy:disabled { background: #ddd; color: #aaa; box-shadow: none; cursor: not-allowed; }

        .secure-note { display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 0.8rem; color: var(--muted); margin-top: 16px; text-align: center; }
        .secure-note i { color: var(--red); }

        /* สรุปบิล */
        .summary-card { background: var(--white); border: 1px solid var(--border); border-top: 4px solid var(--red); border-radius: 10px; padding: 28px; box-shadow: 0 4px 24px rgba(208,2,27,0.10); position: sticky; top: 20px; }
        .summary-title { font-family: 'Barlow Condensed', sans-serif; font-size: 1.4rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 20px; color: var(--text); }
        /* รายการสินค้าในบิล */
        .game-item-row { display: flex; align-items: center; gap: 14px; padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid var(--border); }
        .game-thumb-wrap { position: relative; flex-shrink: 0; }
        .game-thumb { width: 58px; height: 78px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border); }
        .qty-dot { position: absolute; bottom: -6px; left: -6px; background: var(--red); color: #fff; width: 20px; height: 20px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.68rem; font-weight: 700; border: 2px solid var(--white); }
        .game-info { flex: 1; min-width: 0; }
        .game-title { font-weight: 600; font-size: 0.9rem; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .game-platform { font-size: 0.78rem; color: var(--muted); margin-top: 3px; }
        .game-price { font-weight: 700; font-size: 0.97rem; color: var(--text); white-space: nowrap; }

        .summary-row { display: flex; justify-content: space-between; font-size: 0.92rem; color: var(--muted); margin-bottom: 8px; }
        .summary-discount { display: flex; justify-content: space-between; font-size: 0.92rem; color: #16a34a; font-weight: 600; margin-bottom: 8px; }
        .summary-divider { height: 1px; background: var(--border); margin: 14px 0; }
        .summary-total-row { display: flex; justify-content: space-between; align-items: center; }
        .summary-total-label { font-family: 'Barlow Condensed', sans-serif; font-size: 1.3rem; font-weight: 700; color: var(--text); }
        .summary-total-price { font-family: 'Barlow Condensed', sans-serif; font-size: 2rem; font-weight: 800; color: var(--red); }

        .billing-note { font-size: 0.78rem; color: var(--muted); margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="top-bar-inner">
        <a href="cart.php" class="back-link"><i class="bi bi-chevron-left"></i> กลับตะกร้า</a>
        <span style="color:var(--border);">|</span>
        <div class="top-bar-title">ชำระเงิน</div>
    </div>
</div>

<div class="container">
    <form action="checkout_process.php" method="POST">
        <div class="grid">
            <!-- LEFT: PAYMENT -->
            <div>
                <div class="section-head">เลือกช่องทางชำระเงิน</div>
                <p class="billing-note">เลือกวิธีชำระเงินที่สะดวกสำหรับคุณ</p>

                <label class="pay-option" id="opt-credit">
                    <div style="display:flex;align-items:center;">
                        <input type="radio" name="payment_method" value="credit_card" onchange="updateActive()">
                        <span class="pay-label">บัตรเครดิต / เดบิต</span>
                    </div>
                    <i class="bi bi-credit-card-fill pay-icon"></i>
                </label>

                <label class="pay-option active" id="opt-promptpay">
                    <div style="display:flex;align-items:center;">
                        <input type="radio" name="payment_method" value="promptpay" checked onchange="updateActive()">
                        <span class="pay-label">PromptPay</span>
                    </div>
                    <i class="bi bi-qr-code-scan pay-icon" style="color:#1a56db;"></i>
                </label>

                <label class="pay-option" id="opt-truemoney">
                    <div style="display:flex;align-items:center;">
                        <input type="radio" name="payment_method" value="Truemoney" onchange="updateActive()">
                        <span class="pay-label">TrueMoney Wallet</span>
                    </div>
                    <span style="background:#f59e0b;color:#1a1a1a;font-weight:700;font-size:0.78rem;padding:4px 10px;border-radius:4px;">TrueMoney</span>
                </label>

                <div class="terms-wrap">
                    <label class="terms-check" for="termsChk">
                        <input type="checkbox" id="termsChk" onchange="toggleBtn()">
                        <span>ฉันยอมรับ <a href="#">ข้อกำหนดการใช้งาน</a> และ <a href="#">นโยบายความเป็นส่วนตัว</a> และยืนยันว่าข้อมูลการสั่งซื้อถูกต้อง</span>
                    </label>
                </div>

                <button type="submit" class="btn-buy" id="btnBuy" disabled>ชำระเงินเลย →</button>
                <div class="secure-note"><i class="bi bi-shield-lock-fill"></i> ข้อมูลการชำระเงินของคุณถูกเข้ารหัสอย่างปลอดภัย</div>
            </div>

            <!-- RIGHT: SUMMARY -->
            <div>
                <div class="summary-card">
                    <div class="summary-title">สรุปรายการ</div>
                    <?php foreach ($display_items as $item): ?>
                        <div class="game-item-row">
                            <div class="game-thumb-wrap">
                                <img src="uploads/<?php echo $item['image']; ?>" class="game-thumb">
                                <div class="qty-dot"><?php echo $item['qty']; ?></div>
                            </div>
                            <div class="game-info">
                                <div class="game-title" title="<?php echo htmlspecialchars($item['title']); ?>"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div class="game-platform"><i class="bi bi-windows"></i> <?php echo htmlspecialchars($item['platform']); ?></div>
                            </div>
                            <div class="game-price">฿<?php echo number_format($item['line_subtotal'], 2); ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="summary-row"><span>ราคาเต็ม</span><span>฿<?php echo number_format($total_original_price, 2); ?></span></div>
                    <?php if($total_discount > 0): ?>
                    <div class="summary-discount"><span><i class="bi bi-tags-fill"></i> ส่วนลด</span><span>-฿<?php echo number_format($total_discount, 2); ?></span></div>
                    <?php endif; ?>
                    <div class="summary-divider"></div>
                    <div class="summary-total-row">
                        <div class="summary-total-label">ยอดชำระ</div>
                        <div class="summary-total-price">฿<?php echo number_format($total_price, 2); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    // ฟังก์ชันจัดการเวลกดเลือกวิธีชำระเงิน
    function updateActive() {
        document.querySelectorAll('.pay-option').forEach(el => el.classList.remove('active'));
        const checked = document.querySelector('input[name="payment_method"]:checked');
        if(checked) checked.closest('.pay-option').classList.add('active');
    }
    // ฟังก์ชันปลดล็อกปุ่มชำระเงิน
    function toggleBtn() {
        document.getElementById('btnBuy').disabled = !document.getElementById('termsChk').checked;
    }
</script>
</body>
</html>