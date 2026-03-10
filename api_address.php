<?php
/*
 * api_address.php
 * API สำหรับดึงข้อมูล จังหวัด, อำเภอ, ตำบล (และรหัสไปรษณีย์)
 */

// 1. เชื่อมต่อฐานข้อมูล
require 'db_connect.php'; // ใช้ไฟล์เชื่อมต่อเดิม

// 2. ตั้งค่า Header เป็น JSON
header('Content-Type: application/json; charset=utf-8');

// 3. อ่านค่า 'action' ที่ส่งมาจาก JavaScript
$action = $_GET['action'] ?? '';

try {
    $response = [];

    if ($action === 'get_provinces') {
        // ดึงจังหวัดทั้งหมด (ยกเว้น 'ต่างประเทศ' และ 'ไม่ระบุ')
        $stmt = $pdo->query("SELECT PROVINCE_ID, PROVINCE_NAME_TH 
                             FROM REF_SUB_DISTRICT 
                             WHERE PROVINCE_ID NOT IN ('09', '00') AND STATUS = 'Y'
                             GROUP BY PROVINCE_ID, PROVINCE_NAME_TH 
                             ORDER BY PROVINCE_NAME_TH");
        $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } 
    
    elseif ($action === 'get_districts' && isset($_GET['province_id'])) {
        // ดึงอำเภอจาก PROVINCE_ID
        $province_id = $_GET['province_id'];
        $stmt = $pdo->prepare("SELECT DISTRICT_ID, DISTRICT_NAME_TH 
                              FROM REF_SUB_DISTRICT 
                              WHERE PROVINCE_ID = ? AND STATUS = 'Y'
                              GROUP BY DISTRICT_ID, DISTRICT_NAME_TH 
                              ORDER BY DISTRICT_NAME_TH");
        $stmt->execute([$province_id]);
        $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } 
    
    elseif ($action === 'get_sub_districts' && isset($_GET['district_id'])) {
        // ดึงตำบลจาก DISTRICT_ID
        // **** START: อัปเดต SQL ****
        // เพิ่มการ SELECT 'zipcode'
        $district_id = $_GET['district_id'];
        $stmt = $pdo->prepare("SELECT SUB_DISTRICT_ID, SUB_DISTRICT_NAME_TH, zipcode 
                              FROM REF_SUB_DISTRICT 
                              WHERE DISTRICT_ID = ? AND STATUS = 'Y'
                              ORDER BY SUB_DISTRICT_NAME_TH");
        // **** END: อัปเดต SQL ****
        $stmt->execute([$district_id]);
        $response = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } 
    
    else {
        // ถ้าไม่มี action ที่ถูกต้อง
        http_response_code(400); // Bad Request
        $response = ['error' => 'Invalid action or missing parameters'];
    }

    // ส่งผลลัพธ์กลับเป็น JSON
    echo json_encode($response);

} catch (\PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => 'Database query failed: ' . $e->getMessage()]);
}
?>