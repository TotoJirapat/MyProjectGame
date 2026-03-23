<?php
// 1 เริ่มต้นระบบ Session
session_start();

// 2 ดึงไฟล์ตั้งค่าเพื่อเชื่อมต่อกับฐานข้อมูล
require 'connectDB.php';

// 3 เช็คว่าผู้ใช้กดปุ่ม สมัครสมาชิกส่งฟอร์มPOST เข้ามาไม่
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

// 4 รับค่าข้อมูล ใช้ trim เผื่อผู้ใช้เผลอกดเว้นวรรค
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password_raw = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // username ต้องเป็นตัวอักษรภาษาอังกฤษหรือตัวเลขเท่านั้น
    if (!preg_match("/^[a-zA-Z0-9]+$/", $username)) {
        $error = "Username ต้องเป็นตัวอักษรภาษาอังกฤษหรือตัวเลขเท่านั้น";
    } 
    // เช็ค Email ใช้ฟังก์ชันของ PHP ตรวจสอบฟอร์แมต email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "รูปแบบ Email ไม่ถูกต้อง (ตัวอย่าง: name@email.com)";
    } 
    elseif (strlen($password_raw) < 8) {
        $error = "รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร";

    } elseif (!preg_match("/[A-Z]/", $password_raw)) {
        $error = "รหัสผ่านต้องมีตัวอักษรพิมพ์ใหญ่อย่างน้อย 1 ตัว";

    } elseif (!preg_match("/[0-9]/", $password_raw)) {
        $error = "รหัสผ่านต้องมีตัวเลขอย่างน้อย 1 ตัว";

    } elseif ($password_raw !== $confirm_password) {
        $error = "รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน";
    } else {

        // ตรวจสอบว่ามี Username หรือ Email นี้มีในระบบแล้วหรือยัง
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "ขออภัย: Username หรือ Email นี้ถูกใช้ไปแล้ว";
        } else {

            $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);
            //เพิ่มข้อมูลผู้ใช้ใหม่ โดยกำหนดสิทธิ์เริ่มต้นให้เป็น customer 
            $sql = "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'customer')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $username, $email, $password_hash);
            
            // บันทึกข้อมูล ถ้าสำเร็จจะไปหน้า Login
            if ($stmt->execute()) {
                echo "<script>alert('สมัครสมาชิกสำเร็จ!'); window.location='login.php';</script>";
                exit();
            } else {
                $error = "เกิดข้อผิดพลาดในการสมัครสมาชิก: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — GameStore</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --red: #D0021B; --red-dark: #A50015;
            --red-light: rgba(208,2,27,0.08);
            --white: #fff; --off: #F6F4F4;
            --border: #E5DEDE; --text: #1A1212; --muted: #887070;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        
        /* จัดวางให้อยู่กึ่งกลางหน้าจอ */
        body { background: var(--off); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Barlow', sans-serif; padding: 20px 0; }
        body::before { content: ''; position: fixed; inset: 0; background: radial-gradient(ellipse 80% 50% at 10% 20%, rgba(208,2,27,0.07) 0%, transparent 60%), radial-gradient(ellipse 60% 40% at 90% 80%, rgba(208,2,27,0.05) 0%, transparent 60%); pointer-events: none; }
        .wrap { width: 100%; max-width: 460px; padding: 20px; position: relative; z-index: 1; }
        .brand { text-align: center; margin-bottom: 28px; }
        .brand-name { font-family: 'Barlow Condensed', sans-serif; font-size: 2.4rem; font-weight: 800; letter-spacing: 3px; color: var(--text); text-transform: uppercase; }
        .brand-name span { color: var(--red); }
        .brand-tag { font-size: 0.78rem; letter-spacing: 4px; text-transform: uppercase; color: var(--muted); margin-top: 4px; }
        
        /*ช่องกรอกข้อมูล */
        .reg-card { background: var(--white); border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 8px 40px rgba(208,2,27,0.10), 0 2px 8px rgba(0,0,0,0.04); overflow: hidden; }
        .card-header { background: var(--red); padding: 22px 32px 18px; }
        .card-header h2 { font-family: 'Barlow Condensed', sans-serif; font-size: 1.6rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #fff; margin: 0; }
        .card-header p { color: rgba(255,255,255,0.75); font-size: 0.85rem; margin-top: 4px; }
        .card-body { padding: 28px 32px 32px; }
        .field-label { display: block; font-size: 0.78rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: var(--muted); margin-bottom: 7px; }
        .field-input { width: 100%; background: var(--off); border: 1.5px solid var(--border); border-radius: 6px; padding: 12px 16px; color: var(--text); font-family: 'Barlow', sans-serif; font-size: 0.97rem; transition: border-color 0.2s, box-shadow 0.2s, background 0.2s; }
        .field-input:focus { outline: none; border-color: var(--red); background: #fff; box-shadow: 0 0 0 3px rgba(208,2,27,0.12); }
        .mb-f { margin-bottom: 18px; }
        .password-hint { font-size: 0.78rem; color: var(--muted); margin-top: 5px; }
        
        /* ปุ่มกดและข้อความerror*/
        .btn-reg { width: 100%; background: var(--red); color: #fff; font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1.1rem; letter-spacing: 2px; text-transform: uppercase; border: none; border-radius: 6px; padding: 15px; cursor: pointer; margin-top: 8px; transition: background 0.2s, transform 0.15s, box-shadow 0.2s; box-shadow: 0 4px 16px rgba(208,2,27,0.28); }
        .btn-reg:hover { background: var(--red-dark); transform: translateY(-2px); box-shadow: 0 6px 24px rgba(208,2,27,0.38); }
        .error-box { background: var(--red-light); border: 1px solid rgba(208,2,27,0.3); border-left: 4px solid var(--red); color: var(--red); padding: 12px 16px; border-radius: 6px; font-size: 0.9rem; margin-bottom: 20px; }
        .divider { height: 1px; background: var(--border); margin: 24px 0; }
        .footer-link { text-align: center; font-size: 0.88rem; color: var(--muted); }
        .footer-link a { color: var(--red); font-weight: 600; text-decoration: none; }
        .footer-link a:hover { color: var(--red-dark); text-decoration: underline; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    </style>
</head>

<body>
    <div class="wrap">
        <div class="brand">
            <div class="brand-name">GAME<span>STORE</span></div>
            <div class="brand-tag">Premium Game Keys</div>
        </div>
        <div class="reg-card">
            <div class="card-header">
                <h2>Create Account</h2>
                <p>เข้าร่วมกับผู้เล่นนับพัน — สมัครฟรี ไม่มีค่าใช้จ่าย</p>
            </div>
            <div class="card-body">
                <?php if(isset($error)): ?>
                    <div class="error-box">⚠ <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-f">
                        <label class="field-label">Username</label>
                        <input type="text" name="username" class="field-input" required placeholder="กรอกชื่อผู้ใช้งาน" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
                    </div>
                    <div class="mb-f">
                        <label class="field-label">Email Address</label>
                        <input type="email" name="email" class="field-input" required placeholder="name@email.com" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>
                    <div class="row-2">
                        <div class="mb-f">
                            <label class="field-label">Password</label>
                            <input type="password" name="password" class="field-input" required placeholder="รหัสผ่าน">
                        </div>
                        <div class="mb-f">
                            <label class="field-label">Confirm</label>
                            <input type="password" name="confirm_password" class="field-input" required placeholder="ยืนยันอีกครั้ง">
                        </div>
                    </div>
                    <div class="password-hint" style="margin-top:-10px; margin-bottom:18px;">อย่างน้อย 8 ตัว, มีตัวพิมพ์ใหญ่ และตัวเลข</div>
                    <button type="submit" class="btn-reg">สมัครสมาชิก →</button>
                </form>
                <div class="divider"></div>
                <div class="footer-link">มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a></div>
            </div>
        </div>
    </div>
</body>
</html>