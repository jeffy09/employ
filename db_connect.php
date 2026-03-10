<?php
/*
 * ไฟล์สำหรับเชื่อมต่อฐานข้อมูล MySQL
 * กรุณาแก้ไขค่าตัวแปร 4 ตัวด้านล่างให้ถูกต้อง
 */

$DB_HOST = 'localhost';     // เช่น 'localhost' หรือ '127.0.0.1'
$DB_NAME = 'admin_gradsystem';     // ชื่อฐานข้อมูลที่คุณสร้าง
$DB_USER = 'root';          // ชื่อผู้ใช้ฐานข้อมูล
$DB_PASS = '';              // รหัสผ่านฐานข้อมูล

$CHARSET = 'utf8mb4';

// Data Source Name
$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=$CHARSET";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (\PDOException $e) {
     // ในการใช้งานจริง ไม่ควรแสดง error นี้ให้ผู้ใช้เห็น
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>
