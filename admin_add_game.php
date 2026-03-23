<?php
// เปิดโหมด(Error Reporting) เพื่อให้เห็นบั๊กเวลาระบบมีปัญหาตอนพัฒนา
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1 เริ่มระบบ Session
session_start();
require 'connectDB.php';

// 2 รักษาความปลอดภัย เช็คว่าคนที่เข้าหน้านี้มีสิทธิ์เป็น 'admin' หรือไม่
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$msg = ""; // ตัวแปรสำหรับเก็บข้อความแจ้งเตือน เช่น "เพิ่มเกมสำเร็จ"
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// การจัดการข้อมูล การเพิ่ม / ลบ / อัปเดตข้อมูล 
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    // ก่อนลบข้อมูลในฐานข้อมูล ต้องดึงชื่อไฟล์รูปภาพมาลบออกจากโฟลเดอร์ uploads ก่อน เพื่อไม่ให้ไฟล์ขยะล้นเซิร์ฟเวอร์
    $res = $conn->query("SELECT image FROM games WHERE id = $del_id");
    if ($game = $res->fetch_assoc()) {
        if ($game['image'] && file_exists("uploads/" . $game['image'])) unlink("uploads/" . $game['image']);
    }
    // ลบข้อมูลคีย์
    $conn->query("DELETE FROM game_keys WHERE game_id = $del_id");
    $conn->query("DELETE FROM games WHERE id = $del_id");
    header("Location: admin_add_game.php?tab=game&msg=ลบเกมเรียบร้อย");
    exit();
}

// เพิ่มเกมใหม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_game'])) {
    // รับค่าจากฟอร์ม
    $title = $_POST['title'];
    $description = $_POST['description'];
    $publisher = $_POST['publisher'];
    $platform = $_POST['platform'];
    $price = $_POST['price'];
    // หมวดหมู่เป็น Checkbox
    $category = (isset($_POST['category']) && is_array($_POST['category'])) ? implode(", ", $_POST['category']) : "General";

    // การอัปโหลดไฟล์รูปภาพ โดยเอาเวลา time() ไปใส่หน้าชื่อไฟล์ ป้องกันชื่อไฟล์ซ้ำกัน
    $image_db_name = time() . "_" . basename($_FILES['image']['name']);
    if (move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $image_db_name)) {
        // อัปโหลดรูปสำเร็จ ให้บันทึกข้อมูลลงฐานข้อมูล
        $stmt = $conn->prepare("INSERT INTO games (title, description, publisher, platform, category, price, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("sssssds", $title, $description, $publisher, $platform, $category, $price, $image_db_name);
        if ($stmt->execute()) $msg = "เพิ่มเกมสำเร็จ!";
    }
}

// อัปเดตเกม หรือแก้ไข
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_game'])) {
    $update_id = (int)$_POST['game_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $publisher = $_POST['publisher'];
    $platform = $_POST['platform'];
    $price = $_POST['price'];
    $category = (isset($_POST['category']) && is_array($_POST['category'])) ? implode(", ", $_POST['category']) : "General";

    // ดึงชื่อรูปเดิมมาก่อน
    $res = $conn->query("SELECT image FROM games WHERE id = $update_id");
    $old_game = $res->fetch_assoc();
    $image_db_name = $old_game['image'];

    // ถ้ามีการอัปโหลดรูปใหม่
    if (!empty($_FILES['image']['name'])) {
        $new_image_name = time() . "_" . basename($_FILES['image']['name']);
        if (move_uploaded_file($_FILES['image']['tmp_name'], "uploads/" . $new_image_name)) {
            if ($old_game['image'] && file_exists("uploads/" . $old_game['image'])) unlink("uploads/" . $old_game['image']);
            $image_db_name = $new_image_name;
        }
    }

    $stmt = $conn->prepare("UPDATE games SET title=?, description=?, publisher=?, platform=?, category=?, price=?, image=? WHERE id=?");
    $stmt->bind_param("sssssdsi", $title, $description, $publisher, $platform, $category, $price, $image_db_name, $update_id);
    if ($stmt->execute()) {
        header("Location: admin_add_game.php?tab=game&msg=อัปเดตข้อมูลเกมสำเร็จ!");
        exit();
    }
}

// เพิ่ม Key
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_key'])) {
    $game_id = $_POST['game_id'];
    $game_key = $_POST['game_key'];
    $stmt = $conn->prepare("INSERT INTO game_keys (game_id, game_key, status) VALUES (?, ?, 'available')");
    $stmt->bind_param("is", $game_id, $game_key);
    if ($stmt->execute()) $msg = "เพิ่ม Key สำเร็จ!";
}

// อัปเดต Key หรือแก้ไข
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_key'])) {
    $original_key = $_POST['original_key'];
    $new_key = $_POST['game_key'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE game_keys SET game_key=?, status=? WHERE game_key=?");
    $stmt->bind_param("sss", $new_key, $status, $original_key);
    if ($stmt->execute()) {
        header("Location: admin_add_game.php?tab=key&msg=อัปเดตคีย์สำเร็จ!");
        exit();
    }
}

// ลบ Key
if (isset($_GET['delete_key_id'])) {
    $key_val = $_GET['delete_key_id'];
    $stmt = $conn->prepare("DELETE FROM game_keys WHERE game_key = ?");
    $stmt->bind_param("s", $key_val);
    $stmt->execute();
    header("Location: admin_add_game.php?tab=key&msg=ลบ Key สำเร็จ");
    exit();
}

// ตั้งค่าโปรโมชั่น
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_promo'])) {
    $promo_name = $_POST['promo_name'];
    $discount_percent = $_POST['discount_percent'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    //สร้างโฟลเดอร์ promotions
    if (!file_exists("uploads/promotions")) mkdir("uploads/promotions", 0777, true);

    $promo_image_name = time() . "_" . basename($_FILES['promo_image']['name']);
    if (move_uploaded_file($_FILES['promo_image']['tmp_name'], "uploads/promotions/" . $promo_image_name)) {
        $stmt = $conn->prepare("INSERT INTO promotions (promo_name, promo_image, discount_percent, start_date, end_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiss", $promo_name, $promo_image_name, $discount_percent, $start_date, $end_date);
        if ($stmt->execute()) $msg = "ตั้งค่าแคมเปญลดราคาทั้งร้านสำเร็จ!";
    }
}

// ดึงข้อมูลสำหรับโหมดแก้ไข ถ้าเข้ามา
// เพื่อเช็คว่าแอดมินกดปุ่มแก้ไขเกมไหน หรือแก้ไขคีย์ไหน

$edit_game_data = null;
if (isset($_GET['edit_game_id'])) {
    $active_tab = 'game'; // บังคับให้เปิดแท็บเกม
    $eid = (int)$_GET['edit_game_id'];
    $edit_game_data = $conn->query("SELECT * FROM games WHERE id = $eid")->fetch_assoc();
}

$edit_key_data = null;
if (isset($_GET['edit_key'])) {
    $active_tab = 'key'; // บังคับให้เปิดแท็บคีย์
    $stmt = $conn->prepare("SELECT k.*, g.title FROM game_keys k JOIN games g ON k.game_id = g.id WHERE k.game_key = ?");
    $stmt->bind_param("s", $_GET['edit_key']);
    $stmt->execute();
    $edit_key_data = $stmt->get_result()->fetch_assoc();
}
// ดึงข้อมูลมาแสดงผลใน Dashboard 

// ยอดขายรวมทั้งหมด
$stat_sales = 0;
$res_sales = @$conn->query("SELECT SUM(total_price) as total FROM orders");
if ($res_sales && $res_sales->num_rows > 0) { $stat_sales = $res_sales->fetch_assoc()['total'] ?? 0; }

// จำนวนสั่งซื้อทั้งหมด
$stat_orders = 0;
$res_orders = @$conn->query("SELECT COUNT(*) as count FROM orders");
if ($res_orders && $res_orders->num_rows > 0) { $stat_orders = $res_orders->fetch_assoc()['count'] ?? 0; }
// จำนวนลูกค้าทั้งหมด
$stat_users = 0;
$res_users = @$conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'");
if ($res_users && $res_users->num_rows > 0) { $stat_users = $res_users->fetch_assoc()['count']; }

// ข้อมูลสำหรับตารางต่างๆ

// ตารางเกม
$sql_games = "SELECT g.*, (SELECT COUNT(*) FROM game_keys k WHERE k.game_id = g.id AND k.status = 'available') as stock_count FROM games g ORDER BY g.id DESC";
$games_result = $conn->query($sql_games);

// ตารางคีย์
$keys_result = $conn->query("SELECT k.*, g.title FROM game_keys k JOIN games g ON k.game_id = g.id ORDER BY k.status ASC"); 
$games_dropdown = $conn->query("SELECT id, title FROM games ORDER BY title ASC");
$promo_result = @$conn->query("SELECT * FROM promotions ORDER BY id DESC");

// ตัวเลือกประเภทเกมทั้งหมด
$all_cats = ['Action', 'Adventure', 'RPG', 'Open World', 'Survival', 'Horror', 'Sports', 'Fantasy'];
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Inter', sans-serif; }
        .admin-nav { background: #1a1a1a; color: white; padding: 1rem 0; margin-bottom: 2rem; }
        .nav-pills .nav-link { color: #555; font-weight: 600; padding: 12px 20px; border-radius: 8px;}
        .nav-pills .nav-link.active { background-color: #0d6efd; color: white; }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .game-img { width: 40px; height: 55px; object-fit: cover; border-radius: 4px; }
        .dashboard-icon { font-size: 3rem; margin-bottom: 10px; }
        /* ไฮไลต์ฟอร์มเวลาแก้ไข */
        .edit-mode { border: 2px solid #ffc107; background-color: #fffdf5; } 
    </style>
</head>
<body>

<div class="admin-nav shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <h4 class="mb-0 fw-bold"><i class="bi bi-speedometer2 me-2"></i>ADMIN PANEL</h4>
        <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-house-door me-1"></i> กลับหน้าหลัก</a>
    </div>
</div>

<div class="container pb-5">
    <?php if($msg || isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i> <?php echo $msg ?: $_GET['msg']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm gap-2" role="tablist">
        <li class="nav-item flex-fill"><a href="?tab=dashboard" class="nav-link w-100 text-center <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>">สรุปผล</a></li>
        <li class="nav-item flex-fill"><a href="?tab=game" class="nav-link w-100 text-center <?php echo $active_tab == 'game' ? 'active' : ''; ?>">จัดการเกม</a></li>
        <li class="nav-item flex-fill"><a href="?tab=key" class="nav-link w-100 text-center <?php echo $active_tab == 'key' ? 'active' : ''; ?>">จัดการคีย์</a></li>
        <li class="nav-item flex-fill"><a href="?tab=promo" class="nav-link w-100 text-center <?php echo $active_tab == 'promo' ? 'active' : ''; ?>">โปรโมชั่นร้านค้า</a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade <?php echo $active_tab == 'dashboard' ? 'show active' : ''; ?>">
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="card p-5 h-100">
                        <i class="bi bi-currency-bitcoin dashboard-icon text-primary"></i>
                        <h6 class="text-muted fw-bold">ยอดขายสะสม</h6>
                        <h2 class="text-dark fw-bold mb-0">฿<?php echo number_format($stat_sales, 2); ?></h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-5 h-100">
                        <i class="bi bi-cart-check dashboard-icon text-success"></i>
                        <h6 class="text-muted fw-bold">รายการสั่งซื้อ</h6>
                        <h2 class="text-dark fw-bold mb-0"><?php echo number_format($stat_orders); ?></h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-5 h-100">
                        <i class="bi bi-people dashboard-icon text-info"></i>
                        <h6 class="text-muted fw-bold">ลูกค้าทั้งหมด</h6>
                        <h2 class="text-dark fw-bold mb-0"><?php echo number_format($stat_users); ?> <span class="fs-5 text-muted">คน</span></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade <?php echo $active_tab == 'game' ? 'show active' : ''; ?>">
            
            <div class="card p-4 mb-4 <?php echo $edit_game_data ? 'edit-mode' : ''; ?>">
                <div class="d-flex justify-content-between align-items-center">
                    <h5>
                        <?php if($edit_game_data): ?>
                            <i class="bi bi-pencil-square text-warning me-2"></i>แก้ไขข้อมูลเกม (ID: <?php echo $edit_game_data['id']; ?>)
                        <?php else: ?>
                            <i class="bi bi-plus-circle-fill text-primary me-2"></i>เพิ่มเกมใหม่
                        <?php endif; ?>
                    </h5>
                    <?php if($edit_game_data): ?>
                        <a href="?tab=game" class="btn btn-sm btn-outline-secondary">ยกเลิกการแก้ไข</a>
                    <?php endif; ?>
                </div>
                <hr>
                
                <form method="POST" enctype="multipart/form-data">
                    <?php if($edit_game_data): ?>
                        <input type="hidden" name="update_game" value="1">
                        <input type="hidden" name="game_id" value="<?php echo $edit_game_data['id']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="add_game" value="1">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">ชื่อเกม</label><input type="text" name="title" class="form-control" value="<?php echo $edit_game_data['title'] ?? ''; ?>" required></div>
                        <div class="col-md-3">
                            <label class="form-label">แพลตฟอร์ม</label>
                            <select name="platform" class="form-select">
                                <option <?php echo (isset($edit_game_data) && $edit_game_data['platform'] == 'Steam') ? 'selected' : ''; ?>>Steam</option>
                                <option <?php echo (isset($edit_game_data) && $edit_game_data['platform'] == 'Epic Games') ? 'selected' : ''; ?>>Epic Games</option>
                            </select>
                        </div>
                        <div class="col-md-3"><label class="form-label">ราคา</label><input type="number" step="0.01" name="price" class="form-control" value="<?php echo $edit_game_data['price'] ?? ''; ?>" required></div>
                        
                        <div class="col-12"><label class="form-label">รายละเอียดเกม (Description)</label><textarea name="description" class="form-control" rows="3" required><?php echo $edit_game_data['description'] ?? ''; ?></textarea></div>
                        
                        <div class="col-12">
                            <label class="form-label">หมวดหมู่เกม (Category)</label>
                            <div class="p-3 border rounded bg-white">
                                <?php 
                                $current_cats = isset($edit_game_data) ? explode(", ", $edit_game_data['category']) : [];
                                foreach($all_cats as $cat) {
                                    $checked = in_array($cat, $current_cats) ? 'checked' : '';
                                    echo "<div class='form-check form-check-inline'><input class='form-check-input' type='checkbox' name='category[]' value='$cat' $checked> <label class='form-check-label'>$cat</label></div>";
                                }
                                ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">รูปภาพหน้าปก <?php if($edit_game_data) echo "<small class='text-muted'>(อัปโหลดใหม่หากต้องการเปลี่ยน)</small>"; ?></label>
                            <input type="file" name="image" class="form-control" accept="image/*" <?php echo $edit_game_data ? '' : 'required'; ?>>
                        </div>
                        <div class="col-md-6"><label class="form-label">ผู้จัดจำหน่าย (Publisher)</label><input type="text" name="publisher" class="form-control" value="<?php echo $edit_game_data['publisher'] ?? ''; ?>"></div>
                        
                        <div class="col-12 mt-4">
                            <?php if($edit_game_data): ?>
                                <button class="btn btn-warning px-5 fw-bold">บันทึกการแก้ไข</button>
                            <?php else: ?>
                                <button class="btn btn-primary px-5 fw-bold">บันทึกเกม</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="card p-3">
                <table class="table align-middle">
                    <thead><tr><th>รูป</th><th>ชื่อเกม</th><th>หมวดหมู่</th><th>ราคา</th><th>สต็อก</th><th>จัดการ</th></tr></thead>
                    <tbody>
                        <?php while($row = $games_result->fetch_assoc()): ?>
                        <tr>
                            <td><img src="uploads/<?php echo $row['image']; ?>" class="game-img"></td>
                            <td>
                                <strong class="d-block"><?php echo $row['title']; ?></strong>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;"><?php echo $row['description']; ?></small>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?php echo $row['category']; ?></span></td>
                            <td>฿<?php echo number_format($row['price']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo $row['stock_count']; ?></span></td>
                            <td>
                                <a href="?tab=game&edit_game_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning me-1" title="แก้ไข"><i class="bi bi-pencil-square"></i></a>
                                <a href="?tab=game&delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันการลบเกมนี้?')" title="ลบ"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade <?php echo $active_tab == 'key' ? 'show active' : ''; ?>">
            
            <div class="card p-4 mb-4 <?php echo $edit_key_data ? 'edit-mode' : ''; ?>">
                 <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">
                        <?php if($edit_key_data): ?>
                            <i class="bi bi-pencil-square text-warning me-2"></i>แก้ไขรหัสคีย์
                        <?php else: ?>
                            <i class="bi bi-key-fill text-success me-2"></i>เพิ่มคีย์ใหม่
                        <?php endif; ?>
                    </h5>
                    <?php if($edit_key_data): ?>
                        <a href="?tab=key" class="btn btn-sm btn-outline-secondary">ยกเลิกการแก้ไข</a>
                    <?php endif; ?>
                </div>

                <form method="POST">
                    <?php if($edit_key_data): ?>
                        <input type="hidden" name="update_key" value="1">
                        <input type="hidden" name="original_key" value="<?php echo $edit_key_data['game_key']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="add_key" value="1">
                    <?php endif; ?>

                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">ผูกกับเกม</label>
                            <?php if($edit_key_data): ?>
                                <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($edit_key_data['title']); ?>" readonly>
                            <?php else: ?>
                                <select name="game_id" class="form-select" required>
                                    <option value="">-- เลือกเกม --</option>
                                    <?php $games_dropdown->data_seek(0); while($g = $games_dropdown->fetch_assoc()) echo "<option value='{$g['id']}'>{$g['title']}</option>"; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">รหัสคีย์</label>
                            <input type="text" name="game_key" class="form-control" placeholder="รหัสคีย์ (เช่น XXXX-YYYY-ZZZZ)" value="<?php echo $edit_key_data['game_key'] ?? ''; ?>" required>
                        </div>

                        <?php if($edit_key_data): ?>
                            <div class="col-md-2">
                                <label class="form-label">สถานะ</label>
                                <select name="status" class="form-select">
                                    <option value="available" <?php if($edit_key_data['status']=='available') echo 'selected'; ?>>available</option>
                                    <option value="used" <?php if($edit_key_data['status']=='used') echo 'selected'; ?>>used</option>
                                </select>
                            </div>
                            <div class="col-md-2"><button class="btn btn-warning w-100">อัปเดต</button></div>
                        <?php else: ?>
                            <div class="col-md-4"><button class="btn btn-success w-100">เพิ่มคีย์</button></div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="card p-3">
                <table class="table align-middle">
                    <thead><tr><th>ชื่อเกม</th><th>รหัสคีย์</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
                    <tbody>
                        <?php while($k = $keys_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $k['title']; ?></td>
                            <td>
                                <code>
                                    <?php 
                                        $key_str = $k['game_key'];
                                        $key_parts = explode('-', $key_str);
                                        if (count($key_parts) > 1) {
                                            echo $key_parts[0] . '-****-****-****';
                                        } else {
                                            echo substr($key_str, 0, 4) . '********';
                                        }
                                    ?>
                                </code>
                            </td>
                            <td><span class="badge <?php echo $k['status'] == 'available' ? 'bg-success' : 'bg-danger'; ?>"><?php echo $k['status']; ?></span></td>
                            <td>
                                <a href="?tab=key&edit_key=<?php echo urlencode($k['game_key']); ?>" class="btn btn-sm btn-outline-warning me-1" title="แก้ไข"><i class="bi bi-pencil-square"></i></a>
                                <a href="?tab=key&delete_key_id=<?php echo urlencode($k['game_key']); ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันการลบรหัสคีย์?')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade <?php echo $active_tab == 'promo' ? 'show active' : ''; ?>">
            <div class="card p-4 mb-4 border-primary">
                <h5><i class="bi bi-tags-fill text-danger me-2"></i>สร้างแคมเปญลดราคาทั้งร้าน (Global Sale)</h5>
                <hr>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="add_promo" value="1">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">ชื่อแคมเปญโปรโมชั่น</label><input type="text" name="promo_name" class="form-control" placeholder="เช่น Summer Sale, Ramadan" required></div>
                        <div class="col-md-6"><label class="form-label">ลดราคากี่เปอร์เซ็นต์ (%)</label><input type="number" name="discount_percent" class="form-control" placeholder="เช่น 45" required></div>
                        
                        <div class="col-12"><label class="form-label">อัปโหลดรูปภาพ Banner</label><input type="file" name="promo_image" class="form-control" accept="image/*" required></div>
                        
                        <div class="col-md-6"><label class="form-label">วันที่เริ่ม</label><input type="datetime-local" name="start_date" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">วันที่สิ้นสุด</label><input type="datetime-local" name="end_date" class="form-control" required></div>
                        
                        <div class="col-12 mt-4"><button class="btn btn-primary w-100 fw-bold py-2 fs-5">บันทึกและเริ่มโปรโมชั่นทันที</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>