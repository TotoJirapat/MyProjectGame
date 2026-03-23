<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods:POST,GET,PUT,DELETE');
header('Access-Control-Allow-Headers: content-type or other');

$servername = "172.18.111.42";
$username = "6620310135";
$password = "6620310135";
$dbname = "6620310135_Game";

// สร้างการเชื่อมต่อ
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4"); // ตั้งค่าให้อ่านภาษาไทยได้

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>