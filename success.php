<?php
session_start();
if (!isset($_SESSION['last_purchase'])) { header("Location: index.php"); exit(); }
$purchased = $_SESSION['last_purchase'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Success — GameStore</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --red: #e60000; 
            --red-dark: #cc0000; 
            --red-light: rgba(230,0,0,0.07);
            --green: #16a34a; 
            --green-light: rgba(22,163,74,0.09);
            --white: #ffffff; 
            --off: #f5f5f7; 
            --border: #e5e5ea; 
            --text: #1d1d1f; 
            --muted: #86868b;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--off); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Barlow', sans-serif; padding: 24px; }
        .card { background: var(--white); border-radius: 14px; border: 1px solid var(--border); max-width: 540px; width: 100%; box-shadow: 0 8px 40px rgba(22,163,74,0.10); overflow: hidden; text-align: center; }
        .card-top { height: 6px; background: var(--green); }
        .card-body { padding: 48px 40px 40px; }
        .icon-circle { width: 90px; height: 90px; border-radius: 50%; background: var(--green-light); border: 2px solid rgba(22,163,74,0.2); display: flex; align-items: center; justify-content: center; font-size: 2.8rem; color: var(--green); margin: 0 auto 24px; }
        h1 { font-family: 'Barlow Condensed', sans-serif; font-size: 2.2rem; font-weight: 800; letter-spacing: 2px; text-transform: uppercase; color: var(--text); margin-bottom: 10px; }
        p { color: var(--muted); font-size: 0.95rem; line-height: 1.6; }
        .divider { height: 1px; background: var(--border); margin: 28px 0; }
        .keys-wrap { display: flex; flex-direction: column; gap: 14px; }
        .key-card { background: var(--off); border: 1px solid var(--border); border-left: 4px solid var(--red); border-radius: 8px; padding: 18px 20px; text-align: left; }
        .key-label { font-size: 0.78rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: var(--muted); margin-bottom: 8px; }
        .key-value { font-family: 'Courier New', monospace; font-size: 1.2rem; font-weight: 700; color: var(--red); letter-spacing: 3px; word-break: break-all; }
        .btn-home { display: block; width: 100%; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1.05rem; letter-spacing: 2px; text-transform: uppercase; border: none; border-radius: 8px; padding: 15px; cursor: pointer; text-decoration: none; transition: background 0.2s, transform 0.15s, box-shadow 0.2s; box-shadow: 0 4px 16px rgba(208,2,27,0.25); margin-top: 24px; }
        .btn-home:hover { background: var(--red-dark); transform: translateY(-2px); color: #fff; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-top"></div>
        <div class="card-body">
            <div class="icon-circle"><i class="bi bi-check-lg"></i></div>
            <h1>ขอบคุณ!</h1>
            <p>นี่คือรหัสเกมของคุณ — โปรดเก็บไว้เป็นความลับ</p>
            <div class="divider"></div>
            <div class="keys-wrap">
                <?php foreach ($purchased as $item): ?>
                    <div class="key-card">
                        <div class="key-label">Your CD-Key</div>
                        <div class="key-value"><?php echo htmlspecialchars($item['key']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="index.php" class="btn-home">กลับไปหน้าแรก →</a>
        </div>
    </div>
</body>
</html>