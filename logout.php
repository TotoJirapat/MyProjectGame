<?php
//เริ่มใช้งาน Session
session_start();
//ล้างข้อมูลล็อกอินทั้งหมดใน Session
session_destroy();
//เด้งกลับไปหน้า index
header("Location: index.php");
exit();
?>