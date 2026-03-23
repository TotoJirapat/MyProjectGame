<?php
// 1เริ่มใช้งาน Session เพื่อเก็บข้อมูลตะกร้าสินค้าและสถานะการล็อกอิน
session_start();

// 2 ดึงไฟล์เชื่อมต่อฐานข้อมูล
require 'connectDB.php';

//ระบบจัดการตะกร้าสินค้า
if (isset($_POST['action'])) {
    $game_id = $_POST['game_id'];

    // ถ้าไม่มีสินค้าตะกร้าใน Session ให้สร้างเป็น Array ว่างๆ
    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }

    // นำรหัสเกมใส่เพิ่มเข้าไปในตะกร้า
    $_SESSION['cart'][] = $game_id;

    // ถ้าผู้ใช้กดปุ่ม buy now ให้พาไปหน้าตะกร้าสินค้าทันที
    if ($_POST['action'] === 'buy_now') {
        header("Location: cart.php");
        exit();
    }
    //ถ้ากดเพิ่มในตะกร้า ให้อยู่หน้าเดิม
    header("Location: index.php#game-" . $game_id);
    exit();
}

// ระบบแบ่งหน้า
$limit = 8; 
//รับเลขหน้าปัจจุบัน ถ้าไม่มีให้เป็นหน้า 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
// ป้องกันเลขหน้าติดลบ
if ($page < 1) $page = 1;
// คำนวณตำแหน่งเริ่มต้นแต่ละหน้า
$offset = ($page - 1) * $limit;

// ระบบดึงข้อมูลโปรโมชั่น
$current_time = date('Y-m-d H:i:s'); // ดึงเวลาปัจจุบัน
// ดึงโปรโมชั่นที่กำลังใช้งานอยู่ ถ้ามี โดยตรวจสอบว่าเวลาปัจจุบันอยู่ในช่วงโปรโมชั่นหรือไม่
$promo_sql = "SELECT * FROM promotions WHERE '$current_time' BETWEEN start_date AND end_date ORDER BY id DESC LIMIT 1";
$promo_res = $conn->query($promo_sql);
$current_promo = $promo_res->fetch_assoc();

$banner_to_show = ""; 
// ถ้ามีโปรโมชั่น ให้เตรียมรูปแบนเนอร์
if ($current_promo) {
    $promo_file_path = "uploads/promotions/" . $current_promo['promo_image'];
    if (!empty($current_promo['promo_image']) && file_exists($promo_file_path)) {
        $banner_to_show = $promo_file_path;
    } else {
        $banner_to_show = "https://images.unsplash.com/photo-1614850523296-d8c1af93d400?q=80&w=1920";
    }
}

// ระบบค้นหา 
$search_query = "";
$search_condition = "";

// พิมพ์ในช่องค้นหา
if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search_query = trim($_GET['search']);
    $safe_search = $conn->real_escape_string($search_query);
    // ค้นหาจากชื่อเกม
    $search_condition = " AND g.title LIKE '%$safe_search%' ";
}

// นับจำนวนเกมทั้งหมด ที่มีในระบบ เพื่อหาเกม และ ที่มี key 
$count_sql = "SELECT COUNT(*) as total FROM games g WHERE g.status = 'active' AND (SELECT COUNT(*) FROM game_keys k WHERE k.game_id = g.id AND k.status = 'available') > 0" . $search_condition;
$total_res = $conn->query($count_sql);
$total_games = $total_res->fetch_assoc()['total'];
$total_pages = ceil($total_games / $limit);

// ดึงข้อมูลเกมตาม Limit, Offset และ คำค้นหา
$sql = "SELECT g.*, 
        (SELECT COUNT(*) FROM game_keys k WHERE k.game_id = g.id AND k.status = 'available') as key_count 
        FROM games g 
        WHERE g.status = 'active' $search_condition
        HAVING key_count > 0 
        ORDER BY g.id DESC LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);
$games = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // ถ้ามีโปรโมชั่น ให้คำนวณส่วนลดลงใน Arrayด้วย
        if ($current_promo) {
            $row['promo_name'] = $current_promo['promo_name'];
            $row['discount_percent'] = $current_promo['discount_percent'];
            $row['dis_price'] = $row['price'] - ($row['price'] * ($current_promo['discount_percent'] / 100));
        } else {
            $row['dis_price'] = null;
        }
        $games[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAME STORE</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <style>
       :root { 
            --primary-color: #e60000; 
            --bg-dark: #f5f5f7; 
            --bg-card: #ffffff; 
            --text-main: #1d1d1f; 
            --text-sub: #86868b; 
        }
        body { background-color: var(--bg-dark); color: var(--text-main); font-family: 'Roboto', sans-serif; }
        h1, h2, h3, h4, h5, .navbar-brand, .btn { font-family: 'Oswald', sans-serif; text-transform: uppercase; letter-spacing: 1px; }
        
        /* Navbar & Top Bar */
        .navbar { background-color: #ffffff; border-bottom: 2px solid var(--primary-color); padding: 15px 0; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .navbar-brand { font-size: 1.8rem; font-weight: 700; color: #1d1d1f !important; }
        .navbar-brand span { color: var(--primary-color); }
        .cart-badge { background: var(--primary-color); font-size: 0.7rem; border-radius: 50%; padding: 2px 6px; vertical-align: top; margin-left: -5px; color: white; }
        .navbar-dark .navbar-toggler-icon { filter: invert(1); } 

        .text-white { color: #1d1d1f !important; }
        .text-muted { color: #86868b !important; }
        .bg-black, .bg-dark { background-color: #ffffff !important; color: #1d1d1f !important; }
        .border-secondary { border-color: #e5e5ea !important; }
        
        /* Dropdown Menu */
        .dropdown-menu-dark { background-color: #ffffff !important; border: 1px solid #e5e5ea; box-shadow: 0 8px 24px rgba(0,0,0,0.1); }
        .dropdown-menu-dark .dropdown-item { color: #1d1d1f !important; font-weight: 500; }
        .dropdown-menu-dark .dropdown-item:hover { background-color: #f5f5f7; color: var(--primary-color) !important; }
        .dropdown-menu-dark .dropdown-divider { border-color: #e5e5ea; }

        /* Hero Slider */
        .carousel-item { height: 60vh; min-height: 450px; background-color: #000; }
        .carousel-img { object-fit: cover; height: 100%; width: 100%; opacity: 0.6; }
        .carousel-caption { bottom: 15%; text-align: center; z-index: 10; color: white !important; } 
        .carousel-caption h1, .carousel-caption .text-white { color: white !important; text-shadow: 2px 2px 10px rgba(0,0,0,0.8); }
        .timer-display { display: flex; justify-content: center; gap: 15px; margin-top: 20px; }
        .timer-unit { background: rgba(255, 255, 255, 0.9); border: 2px solid var(--primary-color); padding: 10px; min-width: 80px; border-radius: 8px; }
        .timer-unit .number { display: block; font-size: 2rem; font-weight: 700; color: var(--primary-color); }
        .timer-unit .label { font-size: 0.7rem; color: #1d1d1f; font-weight: bold; }

        /* Game Cards */
        .game-card { background-color: var(--bg-card); border: 1px solid #e5e5ea; border-radius: 12px; transition: 0.3s; height: 100%; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .game-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(230,0,0,0.15); border-color: var(--primary-color); }
        .card-img-top { height: 250px; object-fit: cover; transition: 0.3s; }
        .game-price { color: var(--primary-color); font-size: 1.4rem; font-weight: 700; }
        
        /* Buttons */
        .btn-custom { background-color: var(--primary-color); color: white !important; border: none; font-weight: 600; transition: 0.3s; border-radius: 6px; }
        .btn-custom:hover { background-color: #cc0000; color: white !important; transform: translateY(-2px); }
        .btn-outline-light { color: var(--primary-color) !important; border: 1px solid var(--primary-color) !important; background: transparent; border-radius: 6px; font-weight: bold; }
        .btn-outline-light:hover { background-color: var(--primary-color) !important; color: white !important; }
        
        .promo-tag { background: var(--primary-color); color: white !important; font-size: 0.75rem; padding: 4px 10px; position: absolute; top: 10px; right: 10px; z-index: 10; font-weight: bold; border-radius: 4px; }

        /* Footer Override */
        .main-footer { background-color: #ffffff; border-top: 2px solid var(--primary-color); padding-top: 60px; margin-top: 100px; color: #1d1d1f; }
        .footer-title { color: #1d1d1f; font-size: 1.2rem; margin-bottom: 25px; position: relative; font-weight: bold; }
        .footer-title::after { content: ''; width: 40px; height: 3px; background: var(--primary-color); position: absolute; bottom: -8px; left: 0; }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #86868b; text-decoration: none; transition: 0.3s; font-size: 0.9rem; font-weight: 500; }
        .footer-links a:hover { color: var(--primary-color); padding-left: 5px; }
        .social-icons a { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: #f5f5f7; color: #1d1d1f !important; border-radius: 50%; margin-right: 10px; transition: 0.3s; text-decoration: none; border: 1px solid #e5e5ea; }
        .social-icons a:hover { background: var(--primary-color); color: white !important; transform: translateY(-3px); border-color: var(--primary-color); }
        .newsletter-form .form-control { background: #f5f5f7; border: 1px solid #e5e5ea; color: #1d1d1f; padding: 12px; border-radius: 6px 0 0 6px; }
        .bottom-footer { background: #f5f5f7; padding: 25px 0; margin-top: 60px; border-top: 1px solid #e5e5ea; }
        
        /* Payment Logos */
        .payment-methods img { filter: grayscale(1) opacity(0.6); transition: 0.3s; cursor: pointer; }
        .payment-methods img:hover { filter: grayscale(0) opacity(1); transform: scale(1.05); }
        
        /* Search Bar */
        #searchInput { background-color: #f5f5f7 !important; border: 1px solid #e5e5ea !important; color: #1d1d1f !important; }
        #searchInput:focus { border-color: var(--primary-color) !important; box-shadow: 0 0 0 3px rgba(230,0,0,0.1) !important; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">GAME<span>STORE</span></a>
            <div class="d-flex align-items-center order-lg-last ms-2">
                <a href="cart.php" class="text-white me-3 position-relative">
                    <i class="bi bi-cart3 fs-4"></i>
                    <?php if(isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                        <span class="cart-badge"><?php echo count($_SESSION['cart']); ?></span>
                    <?php endif; ?>
                </a>
                <button class="navbar-toggler navbar-dark border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>
            <div class="collapse navbar-collapse" id="navbarNav">
                
                <form method="GET" action="index.php#games-section" class="position-relative mx-lg-auto my-3 my-lg-0" style="max-width: 400px; width: 100%;">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted fs-5"></i>
                    <input type="text" name="search" id="searchInput" class="form-control rounded-pill ps-5 py-2 border-0 shadow-sm" placeholder="Search by title..." value="<?php echo htmlspecialchars($search_query); ?>" style="background-color: #fff; color: #333; font-weight: 500;">
                </form>

                <ul class="navbar-nav align-items-center">
                    <?php if (isset($_SESSION['role'])): ?>
                        <li class="nav-item dropdown ms-lg-2">
                            <a class="nav-link dropdown-toggle text-white border border-secondary px-3 py-1" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item text-warning" href="admin_add_game.php"><i class="bi bi-gear-fill me-2"></i> จัดการระบบ</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                
                                <li><a class="dropdown-item text-white" href="order_history.php"><i class="bi bi-box-seam me-2"></i> My Orders</a></li>
                                <li><hr class="dropdown-divider"></li>
                                
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-3">
                            <a class="btn btn-outline-light btn-sm me-2" href="login.php">LOGIN</a>
                            <a class="btn btn-custom btn-sm" href="register.php">SIGN UP</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
        </div>
        <div class="carousel-inner">
            
            <div class="carousel-item active" data-bs-interval="7000">
                <?php if ($current_promo): ?>
                    <img src="<?php echo $banner_to_show; ?>" class="carousel-img" alt="Promotion">
                    <div class="carousel-caption">
                        <span class="badge bg-danger mb-3 px-3 py-2 fs-6">SPECIAL EVENT</span>
                        <h1 class="display-2"><?php echo htmlspecialchars($current_promo['promo_name']); ?></h1>
                        <p class="lead">GET DISCOUNT UP TO <span class="text-danger fw-bold"><?php echo $current_promo['discount_percent']; ?>%</span> OFF ON ALL KEYS!</p>
                        
                        <div class="timer-display" id="promo-countdown">
                            <div class="timer-unit">
                                <span class="number" id="days">00</span>
                                <span class="label">DAYS</span>
                            </div>
                            <div class="timer-unit">
                                <span class="number" id="hours">00</span>
                                <span class="label">HRS</span>
                            </div>
                            <div class="timer-unit">
                                <span class="number" id="minutes">00</span>
                                <span class="label">MINS</span>
                            </div>
                            <div class="timer-unit">
                                <span class="number" id="seconds">00</span>
                                <span class="label">SECS</span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <!-- หน้าสไลด์อื่นๆ จะเป็นรูปภาพทั่วไป -->
            <div class="carousel-item" data-bs-interval="5000">
                <img src="12.png" class="carousel-img" alt="Slider 2">
                <div class="carousel-caption"></div>
            </div>
            <div class="carousel-item" data-bs-interval="5000">
                <img src="13.png" class="carousel-img" alt="Slider 3">
                <div class="carousel-caption"></div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>

    <main class="container my-5" id="games-section">
        <div class="d-flex justify-content-between align-items-end mb-4 border-bottom border-secondary pb-2">
            <h2 class="text-white mb-0">Deals</h2>
            <span class="text-muted small">
                <?php if($search_query !== ''): ?>
                    ผลการค้นหา: <strong><?php echo htmlspecialchars($search_query); ?></strong> (<?php echo $total_games; ?> รายการ)
                <?php else: ?>
                    Showing <?php echo count($games); ?> of <?php echo $total_games; ?> games
                <?php endif; ?>
            </span>
        </div>

            <div class="row g-4" id="game-cards-container">
            <?php if (count($games) > 0): ?>
                <?php foreach ($games as $game): 
                    $image_path = "uploads/" . $game['image'];
                ?> 
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3 game-item" id="game-<?php echo $game['id']; ?>">
                        <div class="card game-card position-relative">
                            <?php if (!empty($game['dis_price'])): ?>
                                <div class="promo-tag">-<?php echo $game['discount_percent']; ?>%</div>
                            <?php endif; ?>
                            
                            <a href="game_details.php?id=<?php echo $game['id']; ?>">
                                <img src="<?php echo $image_path; ?>" class="card-img-top" alt="Cover">
                            </a>
                            
                            <div class="card-body d-flex flex-column">
                                <div class="mb-2">
                                    <span class="badge bg-secondary" style="font-size: 0.6rem;"><?php echo htmlspecialchars($game['platform']); ?></span>
                                </div>
                                
                                <a href="game_details.php?id=<?php echo $game['id']; ?>" class="text-decoration-none text-white">
                                    <h5 class="text-truncate game-title" title="<?php echo htmlspecialchars($game['title']); ?>">
                                        <?php echo htmlspecialchars($game['title']); ?>
                                    </h5>
                                </a>

                                <div class="mt-auto pt-3 border-top border-secondary">
                                    <div class="game-price mb-3">
                                        <?php if (!empty($game['dis_price'])): ?>
                                            <span class="text-white text-decoration-line-through fs-6 opacity-50">฿<?php echo number_format($game['price']); ?></span>
                                            <span class="ms-2">฿<?php echo number_format($game['dis_price']); ?></span>
                                        <?php else: ?>
                                            ฿<?php echo number_format($game['price']); ?>
                                        <?php endif; ?>
                                    </div>

                                    <form method="POST">
                                        <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                                        <div class="row g-1">
                                            <div class="col-3">
                                                <button type="submit" name="action" value="add_cart" class="btn btn-outline-light w-100 rounded-0"><i class="bi bi-cart-plus"></i></button>
                                            </div>
                                            <div class="col-9">
                                                <button type="submit" name="action" value="buy_now" class="btn btn-custom w-100 rounded-0 fw-bold">BUY NOW</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="bi bi-search" style="font-size: 3rem; color: #ccc;"></i>
                    <h3 class="text-muted mt-3">ไม่พบเกมที่คุณค้นหา</h3>
                    <a href="index.php" class="btn btn-custom mt-2">ดูเกมทั้งหมด</a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): 
            $search_param = ($search_query !== '') ? '&search=' . urlencode($search_query) : '';
        ?>
        <nav class="mt-5">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo $search_param; ?>#games-section"> < </a>
                </li>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search_param; ?>#games-section"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>

                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo $search_param; ?>#games-section"> > </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>

    </main>

    <footer class="main-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <a class="navbar-brand mb-3 d-block" href="#">GAME<span>STORE</span></a>
                    <p class="text-sub small pe-lg-5">
                        เราคือผู้นำเข้าและจัดจำหน่ายคีย์เกมดิจิทัลลิขสิทธิ์แท้ 100% 
                        มอบประสบการณ์การเล่นเกมที่ดีที่สุดในราคาที่คุ้มค่าที่สุดสำหรับคุณ
                    </p>
                    <div class="social-icons mt-4">
                        <a href="https://www.facebook.com/residentevil" target="_blank"><i class="bi bi-facebook"></i></a>
                        <a href="https://discord.gg/hhsdDcFf" target="_blank"><i class="bi bi-discord"></i></a>
                        <a href="https://www.youtube.com/@PlayStation" target="_blank"><i class="bi bi-youtube"></i></a>
                        <a href="https://steamcommunity.com/profiles/76561198432717961/" target="_blank"><i class="bi bi-steam"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <h5 class="footer-title">Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="index.php">หน้าแรก</a></li>
                        <li><a href="#games-section">เกมทั้งหมด</a></li>
                        <li><a href="cart.php">ตะกร้าสินค้า</a></li>
                        <li><a href="order_history.php">ประวัติการสั่งซื้อ</a></li>
                    </ul>
                </div>


                <div class="col-lg-4 col-md-6">
                    <h5 class="footer-title">Newsletter</h5>
                    <p class="text-sub small">สมัครรับข่าวสารโปรโมชั่นใหม่ๆ ก่อนใคร!</p>
                    <form class="newsletter-form mt-3">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Your Email Address">
                            <button class="btn btn-custom px-3" type="button">Subscribe</button>
                        </div>
                    </form>
                 <div class="payment-methods mt-4">
                    <img src="pngegg (1).png" alt="TrueMoney Wallet" style="height: 25px;">
                    
                    <img src="https://upload.wikimedia.org/wikipedia/commons/c/c5/PromptPay-logo.png" alt="PromptPay" style="height: 25px;">
                                        
                    <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" alt="Mastercard" style="height: 25px;">
                </div>
            </div>
        </div>

        <div class="bottom-footer text-center">
            <div class="container">
                <p>&copy; 2026 GAMESTORE INC.| 6620310131 Jirapat Keawkrajang | 6620310135 Natthawat Jantaros | 6620310242 Anas Salae</p>
                <small class="text-muted" style="font-size: 10px;">All trademarks are property of their respective owners in the US and other countries.</small>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php if ($current_promo): ?>
    <script>
        // ดึงเวลาสิ้นสุดโปรโมชั่นจาก PHP มาแปลงเป็น Timestamp
        const promoEndDate = new window.Date("<?php echo date('Y-m-d\TH:i:s', strtotime($current_promo['end_date'])); ?>").getTime();
        const countdownEl = document.getElementById("promo-countdown");
        const daysEl = document.getElementById("days");
        const hoursEl = document.getElementById("hours");
        const minutesEl = document.getElementById("minutes");
        const secondsEl = document.getElementById("seconds");

        // ให้ฟังก์ชันรันทุกๆ 1 วินาที
        const updateCountdown = setInterval(function() {
            const now = new window.Date().getTime();
            const distance = promoEndDate - now;

            // ถ้าหมดเวลาแล้ว ให้หยุดนับและแสดงข้อความหมดโปร
            if (distance <= 0) {
                clearInterval(updateCountdown);
                countdownEl.innerHTML = "<h4 class='text-danger'>PROMOTION EXPIRED</h4>";
                return;
            }

            // คำนวณเวลาที่เหลือเป็น วัน, ชั่วโมง, นาที, วินาที
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            daysEl.innerText = String(days).padStart(2, '0');
            hoursEl.innerText = String(hours).padStart(2, '0');
            minutesEl.innerText = String(minutes).padStart(2, '0');
            secondsEl.innerText = String(seconds).padStart(2, '0');
        }, 1000);
    </script>
    <?php endif; ?>

    <script>
        const searchInput = document.getElementById('searchInput');
        const cardsContainer = document.getElementById('game-cards-container');
        const resultTextContainer = document.querySelector('#games-section .text-muted.small');
        
        // หากล่องจำนวนหน้า 
        let paginationNav = document.querySelector('nav.mt-5'); 
        if (!paginationNav) {
            paginationNav = document.createElement('nav');
            paginationNav.className = 'mt-5';
            document.getElementById('games-section').appendChild(paginationNav);
        }

        let fetchController;

        // ทำงานทันทีเมื่อมีการพิมพ์ตัวอักษร
        searchInput.addEventListener('input', function() {
            let keyword = this.value;

            // หาเกมอัตโนมัติเมื่อเริ่มพิมพ์
            if (keyword.length === 1) {
                document.getElementById('games-section').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            // ยกเลิกการค้นหาก่อนหน้าถ้าพิมพ์เร็ว จะได้ไม่โหลดซ้อนกัน
            if (fetchController) {
                fetchController.abort();
            }
            fetchController = new window.AbortController();

            // ส่งคำขอไปค้นหาที่ index โดยส่งคำค้นหาไปด้วย
            fetch('index.php?search=' + encodeURIComponent(keyword), {
                signal: fetchController.signal
            })
            .then(response => response.text())
            .then(html => {
                // จำลองหน้าเว็บใหม่ที่ระบบตอบกลับมา
                let parser = new window.DOMParser();
                let doc = parser.parseFromString(html, 'text/html');

                // อัปเดตเกมให้เป็นผลลัพธ์ใหม่
                let newCards = doc.getElementById('game-cards-container');
                if (newCards && cardsContainer) {
                    cardsContainer.innerHTML = newCards.innerHTML;
                }

                // อัปเดตข้อความผลการค้นหา
                let newText = doc.querySelector('#games-section .text-muted.small');
                if (newText && resultTextContainer) {
                    resultTextContainer.innerHTML = newText.innerHTML;
                }

                // อัปเดตปุ่มเปลี่ยนหน้า
                let newPagination = doc.querySelector('nav.mt-5');
                if (newPagination) {
                    paginationNav.innerHTML = newPagination.innerHTML;
                    paginationNav.style.display = '';
                } else {
                    paginationNav.innerHTML = '';
                    paginationNav.style.display = 'none';
                }
            })
            .catch(err => {
                if(err.name === 'AbortError') return; // ข้าม Error ที่เกิดจากการยกเลิกโหลด
                console.error('Search error:', err);
            });
        });

        // ป้องกันไม่ให้เว็บรีเฟรชเวลากดปุ่ม Enter 
        if(searchInput.form) {
            searchInput.form.addEventListener('submit', function(e) {
                e.preventDefault();
            });
        }
    </script>
</body>
</html>