<?php
// 1. เริ่ม Session
session_start();

// 2. ตรวจสอบ Login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['graduate_data'])) {
    die("Session หมดอายุหรือไม่ถูกต้อง กรุณาเข้าสู่ระบบใหม่");
}

// 3. เชื่อมต่อฐานข้อมูล
require 'db_connect.php';

// 4. ตรวจสอบ POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request method.");
}

// 5. ดึงข้อมูลผู้ใช้จาก Session
$graduate_data = $_SESSION['graduate_data'];

// 6. สร้าง Campus ID Mapping
$campus_map = [
    1 => '18600', 2 => '18601', 3 => '18606', 4 => '18607', 5 => '18603',
    6 => '18604', 7 => '18602', 8 => '18605', 9 => '18611', 10 => '18609', 11 => '18610',
];

// 7. รายการฟิลด์ทั้งหมด (Expected fields)
$expected_fields = [
    'QN_YEAR', 'CITIZEN_ID', 'UNIV_ID', 'STD_ID', 'QN_WORK_STATUS',
    'QN_MILITARY_STATUS', 'QN_ORDINATE_STATUS', 
    
    // ตอนที่ 2
    'QN_OCCUP_TYPE', 'QN_OCCUP_TYPE_TXT',
    'QN_TALENT_ID', 'QN_TALENT_TXT', 
    'QN_POS_ID', 
    'QN_WORK_NAME', 'QN_WORKTYPE_ID', 
    'QN_WORK_ADD', 'QN_WORK_MOO', 'QN_WORK_BUILDING', 'QN_WORK_SOI',
    'QN_WORK_STREET', 'QN_WORK_TAMBON', 'QN_WORK_COUNTRY_ID', 'QN_WORK_ZIPCODE',
    'QN_WORK_TEL', 'QN_WORK_FAX', 'QN_WORK_EMAIL', 
    'QN_SALARY', 'QN_WORK_SATISFY', 'QN_WORK_SATISFY_TXT', 'QN_TIME_FINDWORK',
    'QN_MATCH_EDU', 'QN_APPLY_EDU', 

    // ตอนที่ 3
    'QN_CAUSE_NOWORK', 'QN_CAUSE_NOWORK_TXT', 'QN_PROB_FINDWORK', 'QN_PROB_FINDWORK_TXT',
    'QN_WORKNEED_ID', 'QN_WORKNEED_COUNTRY_ID', 'QN_WORKNEED_POSITION', 
    'QN_SKILL_DEVELOPMENT', 'QN_DISCLOSURE_AGREEMENT_ID', 

    // ตอนที่ 2 และ 3
    'QN_REQUIRE_EDU', 

    // ตอนที่ 4
    'QN_LEVEL_EDU', 'QN_PROGRAM_EDU', 'QN_PROGRAM_EDU_ID',
    'QN_TYPE_UNIV', 'QN_CAUSE_EDU', 'QN_CAUSE_EDU_TXT', 'QN_PROB_EDU', 'QN_PROB_EDU_TXT',

    // ตอนที่ 5
    'QN_ADDPROGRAM1', 'QN_ADDPROGRAM2', 'QN_ADDPROGRAM3', 'QN_ADDPROGRAM4',
    'QN_ADDPROGRAM5', 'QN_ADDPROGRAM6', 'QN_ADDPROGRAM7', 'QN_ADDPROGRAM8',
    'QN_ADDPROGRAM9', 'QN_ADDPROGRAM7_TXT',
    'QN_COMMENT_PROGRAM', 'QN_COMMENT_LEARN', 'QN_COMMENT_ACTIVITY',
    
    // QN_DATE_UPDATE (จะถูกเพิ่มอัตโนมัติ)
];


// 8. เตรียมข้อมูลสำหรับบันทึก
$data_to_insert = [];

// กำหนดค่าหลักจาก Session (เพื่อความปลอดภัย)
$data_to_insert['CITIZEN_ID'] = $graduate_data['card_id'] ?? null;
$data_to_insert['STD_ID'] = $graduate_data['student_id'] ?? null;
$data_to_insert['UNIV_ID'] = $_POST['UNIV_ID'] ?? $campus_map[$graduate_data['campus_id']] ?? null; // (Fix) รับค่าจาก hidden input

// ดึงข้อมูลที่เหลือจาก POST
foreach ($expected_fields as $field) {
    // ข้ามฟิลด์ที่เรากำหนดจาก Session/POST (UNIV_ID) ไปแล้ว
    if (in_array($field, ['CITIZEN_ID', 'STD_ID', 'UNIV_ID'])) {
        continue;
    }

    // (Logic การจัดการที่อยู่ 'domestic'/'foreign')
    if ($field === 'QN_WORK_COUNTRY_ID') {
        $data_to_insert[$field] = $_POST['QN_WORK_COUNTRY_ID'] ?? null;
        continue;
    }
    if ($field === 'QN_WORK_TAMBON') {
        $data_to_insert[$field] = $_POST['QN_WORK_TAMBON'] ?? null;
        continue;
    }

    // (Logic "ความต้องการทำงาน")
    if ($field === 'QN_WORKNEED_COUNTRY_ID') {
         $data_to_insert[$field] = $_POST['QN_WORKNEED_COUNTRY_ID'] ?? null;
         continue;
    }
    
    // (Logic สำหรับ QN_WORK_FAX)
    if ($field === 'QN_WORK_FAX') {
        if (isset($_POST[$field]) && !empty(trim($_POST[$field]))) {
            $data_to_insert[$field] = $_POST[$field];
        } else {
            $data_to_insert[$field] = '023456789';
        }
        continue;
    }

    // (Logic สำหรับ QN_PROB_EDU (Checkbox Array))
    if ($field === 'QN_PROB_EDU') {
        if (isset($_POST['QN_PROB_EDU']) && is_array($_POST['QN_PROB_EDU'])) {
            $safe_values = array_map('htmlspecialchars', $_POST['QN_PROB_EDU']);
            $data_to_insert[$field] = implode('|', $safe_values);
        } else {
            $data_to_insert[$field] = null;
        }
        continue; 
    }
    
    // **** START: (Fix 2) แก้ไข Logic QN_ADDPROGRAM ****
   if (strpos($field, 'QN_ADDPROGRAM') === 0 && $field !== 'QN_ADDPROGRAM7_TXT') {
        // ใน HTML เราแก้เป็น name="QN_ADDPROGRAM1" (ไม่มี []) แล้ว
        if (isset($_POST[$field]) && $_POST[$field] == '1') {
             $data_to_insert[$field] = '1';
        } else {
             $data_to_insert[$field] = null;
        }
        continue;
    }
    // **** END: (Fix 2) ****

    // Logic เดิมสำหรับฟิลด์อื่นๆ
    if (isset($_POST[$field]) && !empty(trim((string)$_POST[$field]))) {
         $data_to_insert[$field] = $_POST[$field];
    } else {
        if (isset($_POST[$field]) && $_POST[$field] === '0') {
             $data_to_insert[$field] = '0';
        } else {
             $data_to_insert[$field] = null;
        }
    }
}

// 8.1. เพิ่มวันที่บันทึก (ปี พ.ศ.)
$buddhist_year = (int)date('Y') + 543;
$data_to_insert['QN_DATE_UPDATE'] = $buddhist_year . date('-m-d');


// 9. สร้าง SQL INSERT Statement
$columns = array_map(function($key) { return "`$key`"; }, array_keys($data_to_insert));
$placeholders = array_map(function($key) { return ":$key"; }, array_keys($data_to_insert));

$sql = "INSERT INTO survey_responses (" . implode(', ', $columns) . ") 
        VALUES (" . implode(', ', $placeholders) . ")";

// 10. ใช้ Prepared Statements และ Transaction
$pdo->beginTransaction();
try {
    // 10.1. บันทึกคำตอบ
    $stmt = $pdo->prepare($sql);
    
    foreach ($data_to_insert as $key => &$value) { 
        if ($key === 'QN_SALARY') {
             $stmt->bindValue(":$key", $value, PDO::PARAM_STR); 
        } elseif (is_null($value)) {
            $stmt->bindValue(":$key", $value, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(":$key", $value, PDO::PARAM_STR);
        }
    }
    unset($value); 

    $stmt->execute();
    
    // 10.2. อัปเดตสถานะ graduates
    $update_sql = "UPDATE graduates SET survey_status = 1 WHERE graduate_id = :graduate_id";
    $update_stmt = $pdo->prepare($update_sql);
    $update_stmt->execute(['graduate_id' => $graduate_data['graduate_id']]);

    // 10.3. Commit
    $pdo->commit();
    
    // 10.4. ทำลาย Session
    session_unset();
    session_destroy();

    // 11. เปลี่ยนหน้า
    header('Location: thank_you.html');
    exit;

} catch (\PDOException $e) {
    // Rollback
    $pdo->rollBack();
    
    if ($e->getCode() == 23000) {
        die("เกิดข้อผิดพลาด: ข้อมูลนี้ (อาจจะเป็นเลขประจำตัวประชาชน) มีอยู่ในระบบแล้ว " . $e->getMessage());
    } else {
        die("เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage() . "<br><br>SQL: " . $sql . "<br><br>Data: " . print_r($data_to_insert, true));
    }
}
?>