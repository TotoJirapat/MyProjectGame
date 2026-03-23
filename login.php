<?php
// 1 เริ่มต้นระบบ Session
session_start();

// 2 ดึงไฟล์ตั้งค่าเพื่อเชื่อมต่อกับฐานข้อมูล
require 'connectDB.php'; 

// 3 เช็คว่าผู้ใช้มีการส่งข้อมูลผ่านฟอร์ม จาก login เข้ามาหรือไม่
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

//4. รับค่าข้อมูลเบื้องต้น ใช้ trim ตัดช่องว่างหัวท้าย เผื่อกดเว้นวรรคติดมา
    $username = trim($_POST['username']);
    $password = $_POST['password'];

// 5 ค้นหาข้อมูลผู้ใช้จากฐานข้อมูลด้วย Username
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
   
    // นำค่า username ไปแทนที่เครื่องหมาย ? เป็น String
    $stmt->bind_param("s", $username); 
    $stmt->execute();

    // ดึงผลลัพธ์ และ แปลงข้อมูลแถวแบบ Array
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

// 6 เช็คว่า userมีข้อมูลในระบบ และตรวจสอบรหัสผ่านที่กรอกมา เทียบกับรหัสที่ถูกเข้าในฐานข้อมูล
if ($user && password_verify($password, $user['password_hash'])) {
    
    // 7 ถ้ารหัสผ่านถูกต้อง ให้เก็บข้อมูลในตัวแปร Session
    $_SESSION['user_id'] = $user['id']; 
    $_SESSION['username'] = $user['username'];

    // เก็บสิทธิ์การใช้งาน เช่น customer หรือ admin
    $_SESSION['role'] = trim($user['role']);

    // 8 ล็อกอินสำเร็จ ส่งผู้ใช้กลับไปที่หน้าแรกของร้านค้า
    header("Location: index.php"); 
    exit();

    } else {
        $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Login - GameShop</title>
    <link rel="icon" type="image/x-icon" href="swordsman.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
       /*ตั้งค่าสีพื้นหลัง ฟอนต์ ล็อกอิน*/ 
       body { background-color: #f5f5f7; color: #1d1d1f; font-family: 'Roboto', sans-serif; }
        .card { background-color: #ffffff; border: 1px solid #e5e5ea; border-radius: 16px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); padding: 1.5rem; }
        h3 { color: #1d1d1f; font-weight: 800; text-transform: uppercase; font-family: 'Oswald', sans-serif; letter-spacing: 1px; }
        
        /*ตั้งค่าช่องกรอกข้อมูล*/
        .form-control { background-color: #fcfcfc; border: 1px solid #d1d1d6; color: #1d1d1f; border-radius: 8px; padding: 12px; }
        .form-control:focus { background-color: #ffffff; color: #1d1d1f; border-color: #e60000; box-shadow: 0 0 0 3px rgba(230,0,0,0.15); }
        
        /*ตั้งค่าปุ่มกด Login */
        .btn-primary { background-color: #e60000; border: none; font-weight: bold; border-radius: 8px; padding: 12px; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; }
        .btn-primary:hover { background-color: #cc0000; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(230,0,0,0.2); }
       
        /* ตั้งค่าลิงก์ไปสมัครสมชิก */       
        a { color: #e60000; text-decoration: none; font-weight: 600; transition: 0.3s; }
        a:hover { color: #cc0000; text-decoration: underline; }
        .form-label { color: #86868b; font-size: 0.9rem; font-weight: 500; }
        .text-white { color: #e60000 !important; } /* เปลี่ยน text-white ที่ปุ่มสมัครสมาชิกเป็นสีแดงแทน */
    </style>
</head>

<body>
    <div class="container mt-5 pt-5">
        <div class="row justify-content-center">
            <div class="col-md-4 card shadow p-4">
                <h3 class="text-center mb-4">เข้าสู่ระบบ</h3>
                <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="ชื่อผู้ใช้งาน" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="รหัสผ่าน" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                    <div class="text-center mt-3 small">
                        ยังไม่มีบัญชี? <a href="register.php" class="text-white fw-bold">สมัครสมาชิก</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>