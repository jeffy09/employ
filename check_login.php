<?php
// 1. เริ่ม Session
session_start();

// 2. เชื่อมต่อฐานข้อมูล
require 'db_connect.php';

// 3. ตรวจสอบว่ามีข้อมูลส่งมา
if (!isset($_POST['login_id']) || empty($_POST['login_id'])) {
    header('Location: login.php?error=missing');
    exit;
}

$login_id = $_POST['login_id'];

// 4. ค้นหาผู้ใช้ในตาราง graduates
// (ค้นหาจากทั้งสองคอลัมน์ ตามที่คุณต้องการ)
try {
    // **** START: แก้ไข ****
    // เปลี่ยนจาก named parameter (:login_id) เป็น positional parameter (?)
    $stmt = $pdo->prepare("SELECT * FROM graduates WHERE graduate_id = ? OR student_id = ?");
    // ส่ง $login_id เข้าไป 2 ครั้ง สำหรับ ? แต่ละตัว
    $stmt->execute([$login_id, $login_id]);
    // **** END: แก้ไข ****
    
    $user = $stmt->fetch();

    // 5. ตรวจสอบผลลัพธ์
    if ($user) {
        // 5.1. พบผู้ใช้ - ตรวจสอบสถานะการทำแบบสอบถาม
        if ($user['survey_status'] == 1) {
            // 5.1.1. เคยทำแล้ว
            header('Location: login.php?error=completed');
            exit;
        } else {
            // 5.1.2. ยังไม่เคยทำ - บันทึกข้อมูลลง Session
            $_SESSION['logged_in'] = true;
            $_SESSION['graduate_data'] = $user; // เก็บข้อมูลทั้งหมดของผู้ใช้
            
            // 5.1.3. ไปที่หน้าแบบสอบถาม
            header('Location: index.php');
            exit;
        }
    } else {
        // 5.2. ไม่พบผู้ใช้
        header('Location: login.php?error=notfound');
        exit;
    }

} catch (\PDOException $e) {
    die("เกิดข้อผิดพลาดในการตรวจสอบข้อมูล: " . $e->getMessage());
}
?>

