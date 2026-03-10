<?php
// เริ่ม session
session_start();

// ลบตัวแปร session ทั้งหมด
$_SESSION = array();

// ทำลาย session
session_destroy();

// กลับไปยังหน้า login
header("location: login.php");
exit;
?>
