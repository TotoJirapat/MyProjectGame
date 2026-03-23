<?php
// 1 เริ่มระบบ Session
session_start();
// 2. เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล
require 'connectDB.php';

// รับค่า IDเกม
$game_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ดึงข้อมูลเกม จำนวนคีย์ โปรโมชั่น
// ดึงข้อมูลเกมทั้งหมดจากตาราง games 
// นับจำนวนคีย์เกมที่ยังว่างอยู่ (status = 'available') ดูว่าของหมดหรือยัง
// นำไปเชื่อมLEFT JOIN กับตาราง promotions เพื่อดูว่ามีโปรลดราคาของเกมเท่าไหร่
$sql = "SELECT g.*, 
        (SELECT COUNT(*) FROM game_keys k WHERE k.game_id = g.id AND k.status = 'available') as key_count,
        p.discount_percent, p.promo_name
        FROM games g 
        LEFT JOIN promotions p ON (NOW() BETWEEN p.start_date AND p.end_date)
        WHERE g.id = ? AND g.status = 'active'
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $game_id);
$stmt->execute();
$result = $stmt->get_result();
$game = $result->fetch_assoc();

if (!$game) {
    header("Location: index.php");
    exit();
}

// คำนวณราคาส่วนลด
$original_price = $game['price'];
$discount_percent = isset($game['discount_percent']) ? $game['discount_percent'] : 0;
$final_price = $original_price - ($original_price * ($discount_percent / 100));

// เช็คว่าไฟล์รูปหน้าปก
$image_path = "uploads/" . $game['image'];

// วิดีโอตัวอย่างและรูปภาพเพิ่มเติม
$media_lib = [
    6 => [ // 6 = GTA V Legacy
        'video' => 'QkkoHAzjnUs',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_0231bf16835cd4f6d83523d76aa8d91cb2dfef9b.1920x1080_1_.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_6959cc5d64cce82cb68a27457cfa46fb4d50f897.1920x1080_1_.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_f2e70b5823510daa062293ff0b03821e1dee2d37.1920x1080_1_.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_8340fd391012e12be7e4c02e65801a2648a6b60e.1920x1080_1_.jpg'
        ]
    ],
    8 => [ // 8 = Resident Evil 4
        'video' => 'Id2EaldBaWw',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_69810f4cd155912fdfdd21da70181df7d454c874.1920x1080_6_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_0442f7fb4327d79802c2db8ea8d23d228a28d896.1920x1080_6_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_ab807f8ad9e968a620777caf483cb6020367b9ee.1920x1080_6_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_4f89b6690361d2f1895addd84f089f379cb19ab7.1920x1080.jpg'
        ]
    ],
    9 => [ // 9 = Resident Evil  Requeim
        'video' => 'HiHhCKypeaQ',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_b45795eca36c18edd5d1c38abae2ba4547d67a6f.1920x1080_3.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_eed8e67ec7e32fee512d1f7040f629ce08a18bf1.1920x1080_3.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_7e5a2f7b054ea4e44e69e8c6b803efeb811668b5.1920x1080_3.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_f0e4f9214541b02d2fe6c9edbdcf7beea955b0f3.1920x1080_3.jpg'
        ]
    ],
    11 => [ // 11 = Spider-Man Remastered
        'video' => '1E051WtpyWg',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_dfe778bf6d66e952e4acd4e1f926f7615b609ddf.1920x1080-min.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_dfba6f2477bfa42be69ddfdffbd421d3943d20bf.1920x1080-min.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_ad14a7daa190cb150fbb070afc70bc64d66a5e2e.1920x1080-min.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_5b5448df07bc74ba236f2c007fd0ec19cc1d22b6.1920x1080-min.jpg'
        ]
    ],
    13 => [ // 13 = EA SPORTS FC 26 
        'video' => 'TSi0iJYSQ24',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_bcf8cde56e46d969dfaff90c8a9d85a22b6342fc.1920x1080_4.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_d01fbbd32769bd7cd70215dedd22e4ffb7bc42bc.1920x1080_4.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_bb68762a90b41d0f9f66d570a8cf11c73aa5f598.1920x1080_4.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_b2bcda2e36966161937db451509f9922901b6145.1920x1080_4.jpg'
        ]
    ],
    14 => [ // 14 = Red Dead Redemption 2
        'video' => 'eaW0tYpxyp0',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/r/d/rdr2_screenshot_040.jpg',
            'https://cdn.loaded.com/media/catalog/product/r/d/rdr2_screenshot_024.jpg',
            'https://cdn.loaded.com/media/catalog/product/r/d/rdr2_screenshot_025.jpg',
            'https://cdn.loaded.com/media/catalog/product/r/d/rdr2_screenshot_023.jpg'
        ]
    ],
    17 => [ // 17 = Ghost of Tsushima
        'video' => 'Zbq7BnsQhrw',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/g/h/ghost_of_tsushima_directors_cut-steam3.jpg',
            'https://cdn.loaded.com/media/catalog/product/g/h/ghost_of_tsushima_directors_cut-steam1.jpg',
            'https://cdn.loaded.com/media/catalog/product/g/h/ghost_of_tsushima_directors_cut-steam2.jpg',
            'https://cdn.loaded.com/media/catalog/product/g/h/ghost_of_tsushima_directors_cut-steam4.jpg'
        ]
    ],
    19 => [ // 19 = The last of us part 1 
        'video' => 'R2Ebc_OFeug',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_d1beac05340d8882a4d11921bbc43954ebb6b2d5.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_f30a279fcc7792184b6c23d0969b49b08b0d0aa5.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_08cd2ac11ec5df7e6c6ec71f163cf1b1b305ab0c.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_5ac979b30184f5b395adee4d984c08820246a74c.1920x1080.jpg'
        ]
    ],
    20 => [ // 20 = The Last of Us Part II Remastered 
        'video' => 'W2Wnvvj33Wo',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_0836c38ed33276886d7aff26f199ab9a707c1fd5.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_ebd2126cf786cea9a0c245fe386b7343e368be53.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_0597b93e5e3d50cf6bd64bc8814386cd65f03410.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_1402c0e230a8a88045e24b1944c34428625e37d4.1920x1080.jpg'
        ]
    ],
    22 => [ // 22 = God of war
        'video' => 'K0u_kAWLJOA',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_f1bff24d3967a21d303d95e11ed892e3d9113057.1920x1080-min.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_1351cb512d008f7e47fc50b74197f4f8eb6f3419.1920x1080-min.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_1bd99270dcbd4ff9fe9c94b0d9c8ffc50ebb42c7.1920x1080-min.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_0858b868ea51d53f73bd805ba7382f027dd33dca.1920x1080-min.jpg'
        ]
    ],
    24 => [ // 24 = God of war Ragnarok
        'video' => 'hfJ4Km46A-0',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_c6240e5611e6aa1c2219dbf778f79b2b5244d912.1920x1080_1_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_78350297511e81f287b4bc361935efbc3016f6db.1920x1080_1_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_05f27139b15c5410d07cd59b7b52adbdf73e13da.1920x1080_1_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_974a7b998c0c14da7fe52a342cf36c98850a57ac.1920x1080_1_1.jpg'
        ]
    ],
    26 => [ // 26 = Elden Ring
        'video' => 'E3Huy2cdih0',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_c372274833ae6e5437b952fa1979430546a43ad9.1920x1080-min_1_3_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/e/l/elden-ring-gameplay-trailer-4k-screenshots-summer-of-games_wvuv.1080-min_1_3_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/e/l/elden_1_-min_1_3_1.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_ae44317e3bd07b7690b4d62cc5d0d1df30367a91.1920x1080-min_1_3_1.jpg'
        ]
    ],
    29 => [ // 29 = Clair Obscur: Expedition 33
        'video' => '-qgOZDRDynw',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_8439c07d7b1f2fcfc6449db5f051f8d0867f4785.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_483a27df5072beb3a4650634a764bda750fbcb82.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_e49800e906e8a0f00707458c836567c933603bac.1920x1080.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_b8089016095e6a16e324a59c45b2f24a439bd0b3.1920x1080.jpg'
        ]
    ],
    31 => [ // 31 = ARC Raiders
        'video' => 'U0jK145mxec',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_0b1fa1294fa269633112be2c3d8758df42baebe1.600x338.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_c411b8fa5b7bc12943e73a4818edb98c3c7c2fae.600x338.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_5188aa2b07920afe9753409ea9fe3d1324cfc294.600x338.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_cb49dfbcd7175c86e297b35ffc54cf779708f0ae.600x338.jpg'
        ]
    ],
    33 => [ // 33 = Crimson Desert
        'video' => 'pG_lpBoGK1c',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_a07b0108d37edd373b123fa03c0cf50853800959.600x338.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_cacf315d93ad9a6431b8d08da1e9800a70d15d57.600x338.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_653759c43cbc7900686a917d4b165f33b8cd334f.600x338.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_6606e67406b5dc6d43c34b3c82149e09db515346.600x338.jpg'
        ]
    ],
    35 => [ // 35 = NBA 2K26
        'video' => 'Mh57YWNaQC4',
        'images' => [
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_01e6e3303fb15a4abd013403ee80ae89b08e493a.1920x1080_5.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_dc8acb92de608bd8e4468aee8cb64db7eed61027.1920x1080_5.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_1c03f2ef9f5a77a360fbf8ba27319be4d2ff6629.1920x1080_5.jpg',
            'https://cdn.loaded.com/media/catalog/product/s/s/ss_72b771692371a91d795a993e3d5dd7375c1ae536.1920x1080_5.jpg'
        ]
    ]
];


$default_media = [
    'video' => 'lFD2eid8Ugw', 
    'images' => [
        'https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=1080',
        'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?q=80&w=1080',
        'https://images.unsplash.com/photo-1550745165-9bc0b252726f?q=80&w=1080',
        'https://images.unsplash.com/photo-1509198397868-475647b2a1e5?q=80&w=1080'
    ]
];

$current_media = isset($media_lib[$game_id]) ? $media_lib[$game_id] : $default_media;
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($game['title']); ?> - GAMESTORE</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;700&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <style>
        
        :root { 
            --primary-color: #ff3b30; 
            --bg-light: #f8f9fa; /* พื้นหลังหน้าเว็บ */
            --bg-card: #ffffff;  /* พื้นหลังกล่อง/การ์ด */
            --text-dark: #212529; /* สีตัวอักษรหลัก */
            --text-muted: #6c757d; /* สีตัวอักษรรอง */
        }
        
        body { 
            background-color: var(--bg-light); 
            color: var(--text-dark); 
            font-family: 'Roboto', sans-serif; 
        }
        
        h1, h2, h3, h4, .btn, .navbar-brand { 
            font-family: 'Oswald', sans-serif; 
            text-transform: uppercase; 
        }

        /* Navbar */
        .navbar {
            background-color: #1a1a1a; /* เมนูด้านบนยังคงสีดำไว้ให้ตัดกันสวยๆ */
        }

        /* การจัดแต่งส่วน Hero ส่วนหัวที่มีภาพเกม */
        .game-hero {
            position: relative;
            padding: 80px 0;
            overflow: hidden;
            border-bottom: 1px solid #e0e0e0;
            background-color: #ffffff;
        }
        
        /* ปรับเงาของรูปเบลอให้ดูสว่างขึ้น */
        .hero-bg {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(rgba(255,255,255,0.85), rgba(255,255,255,0.95)), url('<?php echo $image_path; ?>');
            background-size: cover; background-position: center;
            filter: blur(25px); transform: scale(1.1); z-index: -1;}

        .game-cover { box-shadow: 0 15px 35px rgba(0,0,0,0.15); border: 1px solid #eee; border-radius: 8px;}
        .price-tag { font-size: 2.5rem; color: var(--primary-color); font-weight: 700; line-height: 1; }
        .old-price { font-size: 1.2rem; color: #999; text-decoration: line-through; margin-bottom: 5px; }
        .discount-badge { background: #28a745; color: white; padding: 4px 10px; font-size: 1.1rem; border-radius: 4px; vertical-align: middle; margin-left: 10px; }
        .platform-badge { background: var(--text-dark); color: white; padding: 4px 12px; font-size: 0.9rem; border-radius: 4px; }
        
        /* ปุ่มสั่งซื้อ */
        .btn-buy-now { background: var(--primary-color); color: white; border-radius: 4px; padding: 15px 30px; font-size: 1.2rem; font-weight: bold; border: none; box-shadow: 0 4px 10px rgba(255, 59, 48, 0.3); }
        .btn-buy-now:hover { background: #d32f2f; color: white; transform: translateY(-2px); transition: 0.2s; box-shadow: 0 6px 15px rgba(255, 59, 48, 0.4); }
        .btn-cart-add { background: #fff; border: 2px solid #ccc; color: var(--text-dark); border-radius: 4px; padding: 15px 25px; transition: 0.2s; }
        .btn-cart-add:hover { background: var(--bg-light); border-color: var(--text-dark); }

        /* กล่องข้อมูลด้านข้าง */
        .spec-box { 
            background: var(--bg-card); 
            padding: 25px; 
            border-radius: 8px; 
            border-top: 4px solid var(--primary-color); 
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
        }
        
        /* ป้ายโปรโมชั่น */
        .promo-banner { 
            background: rgba(255, 59, 48, 0.05); 
            border: 1px dashed var(--primary-color); 
            padding: 12px; 
            border-radius: 6px; 
            margin-bottom: 20px; 
            color: var(--primary-color); 
            font-weight: bold; 
        }
        
        /* Media Gallery (วิดีโอและรูปเล็ก) */
        .media-gallery iframe { border-radius: 8px; }
        .media-gallery img { border-radius: 6px; border: 1px solid #ddd; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg border-bottom shadow-sm">
        <div class="container">
            <a class="navbar-brand text-white fw-bold" href="index.php">GAME<span class="text-danger">STORE</span></a>
            <div class="ms-auto">
                <a href="index.php" class="text-white-50 text-decoration-none small"><i class="bi bi-arrow-left"></i> BACK TO STORE</a>
            </div>
        </div>
    </nav>

    <div class="game-hero">
        <div class="hero-bg"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-4 mb-4 mb-md-0 text-center">
                    <img src="<?php echo $image_path; ?>" class="img-fluid game-cover" alt="Cover">
                </div>
                <div class="col-md-8">
                    <span class="platform-badge mb-3 d-inline-block"><i class="bi bi-controller me-1"></i> <?php echo htmlspecialchars($game['platform']); ?></span>
                    
                    <?php if($discount_percent > 0): ?>
                        <div class="promo-banner">
                            <i class="bi bi-tag-fill me-2"></i> แคมเปญพิเศษ: <?php echo htmlspecialchars($game['promo_name']); ?> ลดทันที <?php echo $discount_percent; ?>%
                        </div>
                    <?php endif; ?>

                    <h1 class="display-3 fw-bold mb-2 text-dark"><?php echo htmlspecialchars($game['title']); ?></h1>
                    
                    <div class="mb-4">
                        <?php if($game['key_count'] > 0): ?>
                            <span class="text-success small fw-bold"><i class="bi bi-check-circle-fill"></i> IN STOCK (<?php echo $game['key_count']; ?> KEYS AVAILABLE)</span>
                        <?php else: ?>
                            <span class="text-danger small fw-bold"><i class="bi bi-x-circle-fill"></i> OUT OF STOCK</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <?php if($discount_percent > 0): ?>
                            <div class="old-price">฿<?php echo number_format($original_price, 2); ?></div>
                            <div class="price-tag">
                                ฿<?php echo number_format($final_price, 2); ?>
                                <span class="discount-badge">-<?php echo $discount_percent; ?>%</span>
                            </div>
                        <?php else: ?>
                            <div class="price-tag">฿<?php echo number_format($original_price, 2); ?></div>
                        <?php endif; ?>
                    </div>

                    <form action="index.php" method="POST">
                        <input type="hidden" name="game_id" value="<?php echo $game['id']; ?>">
                        <div class="d-flex gap-2 mb-5">
                            <button type="submit" name="action" value="buy_now" class="btn btn-buy-now flex-grow-1 flex-md-grow-0" <?php echo ($game['key_count'] <= 0) ? 'disabled' : ''; ?>>
                                <i class="bi bi-lightning-fill"></i> BUY IT NOW
                            </button>
                            <button type="submit" name="action" value="add_cart" class="btn btn-cart-add" <?php echo ($game['key_count'] <= 0) ? 'disabled' : ''; ?>>
                                <i class="bi bi-cart-plus fs-5"></i>
                            </button>
                        </div>
                    </form>

                    <div class="row mt-4">
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block fw-bold mb-1">GENRE</small>
                            <p class="text-dark"><?php echo htmlspecialchars($game['category'] ?? 'Action / Digital'); ?></p>
                        </div>
                        <div class="col-6 col-md-3">
                            <small class="text-muted d-block fw-bold mb-1">DELIVERY</small>
                            <p class="text-dark"><i class="bi bi-envelope-check me-1"></i> Instant Digital</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container my-5">
        <div class="row g-5">
            <div class="col-lg-8">
                
                <div class="media-gallery mb-5">
                    <div class="ratio ratio-16x9 mb-3 shadow-sm border border-light rounded">
                        <iframe src="https://www.youtube.com/embed/<?php echo $current_media['video']; ?>?rel=0" title="YouTube video player" allowfullscreen style="border-radius: 8px;"></iframe>
                    </div>
                    
                    <div class="row g-2">
                        <?php foreach($current_media['images'] as $img_url): ?>
                        <div class="col-6">
                            <a href="<?php echo $img_url; ?>" target="_blank" class="d-block overflow-hidden shadow-sm" style="height: 200px; border-radius: 6px;">
                                <img src="<?php echo $img_url; ?>" class="w-100 h-100" style="object-fit: cover; transition: transform 0.3s ease;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <h3 class="mb-4 border-bottom pb-2 border-2" style="display: inline-block;">ABOUT THIS GAME</h3>
                <div class="text-dark lh-lg mt-3" style="font-size: 1.1rem; text-align: justify; color: #444 !important;">
                    <?php echo nl2br(htmlspecialchars($game['description'])); ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="spec-box sticky-top" style="top: 20px;">
                    <h4 class="mb-4 text-dark">PRODUCT INFO</h4>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3 d-flex justify-content-between border-bottom pb-2 border-light">
                            <span class="text-muted fw-bold">Status:</span>
                            <span class="text-success fw-bold"><i class="bi bi-circle-fill small me-1"></i>Active</span>
                        </li>
                        <li class="mb-3 d-flex justify-content-between border-bottom pb-2 border-light">
                            <span class="text-muted fw-bold">Platform:</span>
                            <span class="text-dark fw-semibold"><?php echo $game['platform']; ?></span>
                        </li>
                        <li class="d-flex justify-content-between">
                            <span class="text-muted fw-bold">Region:</span>
                            <span class="text-dark fw-semibold"><i class="bi bi-globe-americas me-1"></i> Global / TH</span>
                        </li>
                    </ul>
                    
                    <div class="mt-4 p-3 rounded" style="background-color: #f1f8f5; color: #1fb16a; border: 1px solid #c3e6cb; font-size: 0.9rem; text-align: center;">
                        <i class="bi bi-shield-check fs-5 d-block mb-1"></i>
                        <strong>100% Genuine Digital Key</strong><br>รับประกันคีย์แท้ ปลอดภัยแน่นอน
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white py-5 mt-5 text-center">
        <h4 class="fw-bold">GAME<span class="text-danger">STORE</span></h4>
        <p class="small text-white-50 mb-0">&copy; 2026 GameStore Inc. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>