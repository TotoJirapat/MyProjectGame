<?php
// 1 เริ่มระบบ Session
session_start();
// 2 เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล
require 'connectDB.php';

// การจัดการตะกร้าสินค้า (เพิ่ม/ลด/ลบ)
if (isset($_GET['action'])) {
    $game_id = (int)$_GET['id'];

    //ลบสินค้านี้ออกจากตะกร้าทั้งหมด
    if ($_GET['action'] === 'delete') {
        $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], function($id) use ($game_id) {
            return $id != $game_id;
        }));
    // เพิ่มจำนวนสินค้า 
    } elseif ($_GET['action'] === 'increase') {
        $_SESSION['cart'][] = $game_id;
    // ลดจำนวนสินค้า
    } elseif ($_GET['action'] === 'decrease') {
        $key = array_search($game_id, $_SESSION['cart']);
        if ($key !== false) {
            unset($_SESSION['cart'][$key]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        }
    }
    header("Location: cart.php");
    exit();
}

// นับจำนวนและดึงข้อมูลมาแสดงผล 
$cart_counts = array_count_values($_SESSION['cart'] ?? []);
$display_items = [];
$total_price = 0;

// ถ้ามีของในตะกร้า ให้ดึงข้อมูลเกมจากฐานข้อมูลมาแสดง
if (!empty($cart_counts)) {
    $ids = implode(',', array_map('intval', array_keys($cart_counts)));
    
    // ดึงข้อมูลโปรโมชั่น
    $promo_res = $conn->query("SELECT * FROM promotions ORDER BY id DESC LIMIT 1");
    $global_promo = ($promo_res && $promo_res->num_rows > 0) ? $promo_res->fetch_assoc() : null;
    
    // ดึงข้อมูลเกมทั้งหมดที่มี ID ตรงกับของในตะกร้า
    $sql_games = "SELECT * FROM games WHERE id IN ($ids)";
    $res_games = $conn->query($sql_games);
    
    if ($res_games) {
        // วนลูปข้อมูลเกมแต่ละเกมที่ดึงมาได้
        while($row = $res_games->fetch_assoc()) {
            //เพิ่มข้อมูล จำนวนชิ้น
            $row['qty'] = $cart_counts[$row['id']];
            $original_price = (float)$row['price'];
            $final_price = $original_price;
            //ถ้ามีโปรโมชั่น ให้คำนวณส่วนลด
            if ($global_promo) {
                $row['promo_name'] = $global_promo['promo_name'];
                $row['discount_percent'] = $global_promo['discount_percent'];
                // ถ้ามีโปรโมชั่นกำหนดเป็น เปอร์เซ็นต์ส่วนลด
                if (!empty($global_promo['discount_percent']) && (float)$global_promo['discount_percent'] > 0) {
                    $final_price = $original_price - ($original_price * ((float)$global_promo['discount_percent'] / 100));
                }
            }
            //สรุปราคาของเกม
            $row['final_price'] = $final_price;// ราคาต่อชิ้น
            $row['line_subtotal'] = $row['final_price'] * $row['qty'];// ย่อยรวม (ราคาต่อชิ้น x จำนวน)
            $total_price += $row['line_subtotal'];// รวมทั้งหมดในตะกร้า
            $display_items[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart — GameStore</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --red: #e60000; 
            --red-dark: #cc0000; 
            --red-light: rgba(230,0,0,0.07);
            --white: #ffffff; 
            --off: #f5f5f7; 
            --border: #e5e5ea; 
            --text: #1d1d1f; 
            --muted: #86868b;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        
        /* footer*/
        body { 
            background: var(--off); 
            color: var(--text); 
            font-family: 'Barlow', sans-serif; 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh; 
        }

        /* แถบเมนูด้านบน TOP BAR */
        .top-bar { background: var(--white); border-bottom: 2px solid var(--red); padding: 14px 0; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 12px rgba(208,2,27,0.08); }
        .top-bar-inner { max-width: 1100px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; justify-content: space-between; }
        .brand-name { font-family: 'Barlow Condensed', sans-serif; font-size: 1.8rem; font-weight: 800; letter-spacing: 2px; color: var(--text); text-decoration: none; }
        .brand-name span { color: var(--red); }
        .back-link { font-size: 0.9rem; font-weight: 600; color: var(--red); text-decoration: none; letter-spacing: 0.5px; display: flex; align-items: center; gap: 6px; padding: 8px 18px; border: 1.5px solid var(--red); border-radius: 6px; transition: all 0.2s; }
        .back-link:hover { background: var(--red); color: #fff; }

        /* LAYOUT หลักตะกร้า */
        /* เพิ่ม flex-grow: 1 เพื่อให้ container ขยายพื้นที่ดัน footer ลงไป */
        .container { max-width: 1100px; margin: 40px auto; padding: 0 24px; flex-grow: 1; width: 100%; }
        .page-title { font-family: 'Barlow Condensed', sans-serif; font-size: 2rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--text); margin-bottom: 28px; display: flex; align-items: center; gap: 12px; }
        .page-title i { color: var(--red); }
        /* สร้าง Grid แบ่งเป็น 2 คอลัมน์ รายการของ, สรุปบิล) */
        .grid { display: grid; grid-template-columns: 1fr 340px; gap: 28px; align-items: start; }
        @media(max-width:768px){ .grid { grid-template-columns: 1fr; } }

        /* สินค้าแต่ละชิ้น CART ITEMS */
        .cart-item { background: var(--white); border: 1px solid var(--border); border-left: 4px solid var(--red); border-radius: 10px; padding: 20px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; gap: 16px; box-shadow: 0 2px 10px rgba(208,2,27,0.06); transition: box-shadow 0.2s; }
        .cart-item:hover { box-shadow: 0 4px 20px rgba(208,2,27,0.12); }
        .cart-item img { width: 72px; height: 98px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border); flex-shrink: 0; }
        .item-info { flex: 1; min-width: 0; }
        .item-title { font-family: 'Barlow Condensed', sans-serif; font-size: 1.15rem; font-weight: 700; letter-spacing: 0.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .promo-badge { display: inline-flex; align-items: center; gap: 5px; background: var(--red-light); color: var(--red); font-size: 0.75rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; padding: 3px 8px; border-radius: 4px; margin: 6px 0; }
        .pct-tag { background: var(--red); color: #fff; font-size: 0.68rem; padding: 1px 5px; border-radius: 3px; }
        .price-old { font-size: 0.85rem; color: var(--muted); text-decoration: line-through; }
        .price-new { font-size: 1.1rem; font-weight: 700; color: var(--red); margin-left: 6px; }
        .price-normal { font-size: 1.05rem; font-weight: 700; color: var(--text); }

        /* ปุ่มควบคุมจำนวน (เพิ่ม/ลด/ลบ) */
        .qty-wrap { display: flex; flex-direction: column; align-items: center; gap: 8px; }
        .qty-controls { display: flex; align-items: center; gap: 0; border: 1.5px solid var(--border); border-radius: 6px; overflow: hidden; }
        .qty-btn { width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; background: var(--off); color: var(--red); font-weight: 700; font-size: 1.1rem; text-decoration: none; border: none; transition: background 0.15s, color 0.15s; }
        .qty-btn:hover { background: var(--red); color: #fff; }
        .qty-num { width: 36px; height: 34px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.97rem; background: var(--white); border-left: 1px solid var(--border); border-right: 1px solid var(--border); }
        .delete-link { font-size: 0.78rem; color: var(--muted); text-decoration: none; transition: color 0.2s; }
        .delete-link:hover { color: var(--red); }

        /* ยอดรวมย่อย Subtotal */
        .subtotal-wrap { text-align: right; min-width: 110px; }
        .subtotal-label { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
        .subtotal-price { font-family: 'Barlow Condensed', sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--red); }

        /* กล่องสรุปบิลด้านขวา */
        .summary-card { background: var(--white); border: 1px solid var(--border); border-top: 4px solid var(--red); border-radius: 10px; padding: 28px; box-shadow: 0 4px 24px rgba(208,2,27,0.10); position: sticky; top: 80px; }
        .summary-title { font-family: 'Barlow Condensed', sans-serif; font-size: 1.4rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid var(--border); }
        .summary-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-size: 0.95rem; color: var(--muted); }
        .summary-total { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; padding-top: 16px; border-top: 2px solid var(--border); }
        .summary-total-label { font-family: 'Barlow Condensed', sans-serif; font-size: 1.3rem; font-weight: 700; }
        .summary-total-price { font-family: 'Barlow Condensed', sans-serif; font-size: 2rem; font-weight: 800; color: var(--red); }
        .btn-checkout { display: block; width: 100%; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1.15rem; letter-spacing: 2px; text-transform: uppercase; border: none; border-radius: 8px; padding: 16px; cursor: pointer; margin-top: 20px; transition: background 0.2s, transform 0.15s, box-shadow 0.2s; box-shadow: 0 4px 16px rgba(208,2,27,0.28); text-align: center; text-decoration: none; }
        .btn-checkout:hover { background: var(--red-dark); transform: translateY(-2px); box-shadow: 0 6px 24px rgba(208,2,27,0.38); color: #fff; }
        .btn-disabled { background: #ddd; color: #aaa; box-shadow: none; cursor: not-allowed; }
        .btn-disabled:hover { transform: none; background: #ddd; }

        /* กรณีตะกร้าว่างเปล่า */
        .empty-box { background: var(--white); border: 2px dashed var(--border); border-radius: 10px; padding: 60px 20px; text-align: center; }
        .empty-box i { font-size: 3rem; color: #ddd; display: block; margin-bottom: 16px; }
        .empty-box p { color: var(--muted); font-size: 1.05rem; }

        /* FOOTER */
        /* เปลี่ยนเป็น margin-top: auto เพื่อดันลงไปล่างสุดเสมอ */
        footer { background: var(--text); color: rgba(255,255,255,0.5); text-align: center; padding: 24px; font-size: 0.83rem; margin-top: auto; width: 100%; }
        footer span { color: var(--red); }
    </style>
</head>
<body>

<div class="top-bar">
    <div class="top-bar-inner">
        <a href="index.php" class="brand-name">GAME<span>STORE</span></a>
        <a href="index.php" class="back-link"><i class="bi bi-grid"></i> เลือกเกมเพิ่ม</a>
    </div>
</div>

<div class="container">
    <div class="page-title">
        <i class="bi bi-cart3"></i> ตะกร้าสินค้า
    </div>

    <div class="grid">
        <div>
            <?php if (empty($display_items)): ?>
                <div class="empty-box">
                    <i class="bi bi-cart-x"></i>
                    <p>ไม่มีสินค้าในตะกร้า</p>
                </div>
            <?php else: ?>
                <?php foreach ($display_items as $item):
                    $is_discounted = ($item['final_price'] < $item['price']);
                ?>
                <div class="cart-item">
                    <img src="uploads/<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                    <div class="item-info">
                        <div class="item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        <?php if ($is_discounted): ?>
                            <div class="promo-badge">
                                <i class="bi bi-tag-fill" style="font-size:0.7rem;"></i>
                                <?php echo htmlspecialchars($item['promo_name'] ?? 'SPECIAL OFFER'); ?>
                                <?php if(!empty($item['discount_percent'])): ?>
                                    <span class="pct-tag">-<?php echo (int)$item['discount_percent']; ?>%</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="price-old">฿<?php echo number_format($item['price'], 2); ?></span>
                                <span class="price-new">฿<?php echo number_format($item['final_price'], 2); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="price-normal" style="margin-top:8px;">฿<?php echo number_format($item['price'], 2); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="qty-wrap">
                        <div class="qty-controls">
                            <a href="cart.php?action=decrease&id=<?php echo $item['id']; ?>" class="qty-btn">−</a>
                            <div class="qty-num"><?php echo $item['qty']; ?></div>
                            <a href="cart.php?action=increase&id=<?php echo $item['id']; ?>" class="qty-btn">+</a>
                        </div>
                        <a href="cart.php?action=delete&id=<?php echo $item['id']; ?>" class="delete-link"><i class="bi bi-trash3"></i> ลบ</a>
                    </div>
                    <div class="subtotal-wrap">
                        <div class="subtotal-label">ราคารวม</div>
                        <div class="subtotal-price">฿<?php echo number_format($item['line_subtotal'], 2); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div>
            <div class="summary-card">
                <div class="summary-title">สรุปคำสั่งซื้อ</div>
                <div class="summary-row">
                    <span><?php echo count($display_items); ?> รายการ</span>
                    <span>฿<?php echo number_format($total_price, 2); ?></span>
                </div>
                <div class="summary-total">
                    <div class="summary-total-label">ยอดสุทธิ</div>
                    <div class="summary-total-price">฿<?php echo number_format($total_price, 2); ?></div>
                </div>
                <?php if (!empty($display_items)): ?>
                    <a href="checkout.php" class="btn-checkout">ชำระเงิน →</a>
                <?php else: ?>
                    <span class="btn-checkout btn-disabled">ตะกร้าว่าง</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<footer>&copy; 2026 <span>GameStore</span> Inc.</footer>
</body>
</html>
