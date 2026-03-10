<?php
// 1. เริ่ม Session
session_start();

// 2. ตรวจสอบว่าล็อกอินหรือยัง
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// 3. ดึงข้อมูลผู้ใช้จาก Session
$graduate_data = $_SESSION['graduate_data'];

// 4. เชื่อมต่อฐานข้อมูล
require 'db_connect.php';

// 5. สร้าง Campus ID Mapping
$campus_map = [
    1 => '18600', 2 => '18601', 3 => '18606', 4 => '18607', 5 => '18603',
    6 => '18604', 7 => '18602', 8 => '18605', 9 => '18611', 10 => '18609', 11 => '18610',
];

// 6. ดึงข้อมูลที่จะ Pre-fill
$citizen_id = $graduate_data['card_id'] ?? '';
$student_id = $graduate_data['student_id'] ?? '';
$univ_id = $campus_map[$graduate_data['campus_id']] ?? '';
$gender = $graduate_data['gender'] ?? '1'; 

// 7. ดึงข้อมูลสำหรับแสดงผล
$full_name = trim(($graduate_data['fname_th'] ?? '') . ' ' . ($graduate_data['mname_th'] ?? '') . ' ' . ($graduate_data['lname_th'] ?? ''));
$faculty_major = 'คณะ: ' . ($graduate_data['faculty'] ?? '-') . ' / สาขา: ' . ($graduate_data['major'] ?? '-');

// 8. ดึงข้อมูลสำหรับ Dropdowns
try {
    $universities = $pdo->query("SELECT UNIV_ID, UNIV_NAME FROM REF_UNIV ORDER BY UNIV_NAME")->fetchAll();
    $work_statuses = $pdo->query("SELECT WORK_STATUS, DESCRIPTION FROM REF_QN_WORKSTATUS")->fetchAll();
    $military_statuses = $pdo->query("SELECT MILITARY_STATUS, DESCRIPTION FROM REF_QN_MILITARY_STATUS")->fetchAll();
    $ordinate_statuses = $pdo->query("SELECT ORDINATE_STATUS, DESCRIPTION FROM REF_QN_ORDINATE_STATUS")->fetchAll();
    $occup_types = $pdo->query("SELECT OCCUP_TYPE, DESCRIPTION FROM REF_QN_OCCUP_TYPE")->fetchAll();
    $nationalities = $pdo->query("SELECT NATIONALITY, DESCRIPTION FROM REF_NATIONALITY WHERE NATIONALITY != 'TH' ORDER BY DESCRIPTION")->fetchAll();
    $time_findwork = $pdo->query("SELECT TIME_FINDWORK, DESCRIPTION FROM REF_QN_TIME_FINDWORK")->fetchAll();
    $talents = $pdo->query("SELECT TALENT_ID, DESCRIPTION FROM REF_TALENT")->fetchAll();
    $positions = $pdo->query("SELECT POSITION_CAREER, DESCRIPTION FROM REF_POSITION_CAREER")->fetchAll();
    $work_types = $pdo->query("SELECT WORKTYPE_ID, DESCRIPTION FROM REF_QN_WORKTYPE")->fetchAll();
    $match_edu = $pdo->query("SELECT MATCH_EDU, DESCRIPTION FROM REF_QN_MATCH_EDU")->fetchAll();
    $apply_edu = $pdo->query("SELECT APPLY_EDU, DESCRIPTION FROM REF_QN_APPLY_EDU")->fetchAll();
    $work_satisfy = $pdo->query("SELECT WORK_SATISFY, DESCRIPTION FROM REF_QN_WORK_SATISFY")->fetchAll();
    $cause_nowork = $pdo->query("SELECT CAUSE_NOWORK, DESCRIPTION FROM REF_QN_CAUSE_NOWORK")->fetchAll();
    $prob_findwork = $pdo->query("SELECT PROB_FINDWORK, DESCRIPTION FROM REF_QN_PROB_FINDWORK")->fetchAll();
    $workneed = $pdo->query("SELECT WORKNEED_ID, DESCRIPTION FROM REF_WORKNEED")->fetchAll();
    $disclosure = $pdo->query("SELECT DISCLOSURE_AGREEMENT_ID, DESCRIPTION FROM REF_DISCLOSURE_AGREEMENT")->fetchAll();
    $edu_levels = $pdo->query("SELECT LEV_ID, DESCRIPTION FROM REF_LEV")->fetchAll();
    $type_univ = $pdo->query("SELECT TYPE_UNIV, DESCRIPTION FROM REF_QN_TYPE_UNIV")->fetchAll();
    $cause_edu = $pdo->query("SELECT CAUSE_EDU, DESCRIPTION FROM REF_QN_CAUSE_EDU")->fetchAll();
    $prob_edu = $pdo->query("SELECT PROB_EDU, DESCRIPTION FROM REF_QN_PROB_EDU")->fetchAll();
    $require_edu = $pdo->query("SELECT REQUIRE_EDU, REQUIRE_EDU_NAME FROM REF_QN_REQUIRE_EDU")->fetchAll();
} catch (\PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage());
}

// 9. ฟังก์ชัน Helper
function generateOptions($items, $valueKey, $textKey, $prompt = "-- กรุณาเลือก --", $selectedValue = null, $isDisabled = false) {
    $disabledAttr = $isDisabled ? 'disabled' : '';
    echo "<option value=\"\">$prompt</option>";
    foreach ($items as $item) {
        $value = htmlspecialchars($item[$valueKey], ENT_QUOTES);
        $text = htmlspecialchars($item[$textKey], ENT_QUOTES);
        $selected = ($selectedValue !== null && (string)$value === (string)$selectedValue) ? 'selected' : '';
        echo "<option value=\"$value\" $selected $disabledAttr>$text</option>";
    }
}
function generateRadios($items, $name, $valueKey, $textKey, $isRequired = false) {
    $requiredAttr = $isRequired ? 'required' : '';
    foreach ($items as $item) {
        $id = $name . '_' . htmlspecialchars($item[$valueKey], ENT_QUOTES);
        echo "<div class=\"flex items-center\">"
           . "<input id=\"$id\" name=\"$name\" type=\"radio\" value=\"" . htmlspecialchars($item[$valueKey], ENT_QUOTES) . "\" $requiredAttr class=\"h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500\">"
           . "<label for=\"$id\" class=\"ml-3 block text-sm text-gray-700\">" . htmlspecialchars($item[$textKey], ENT_QUOTES) . "</label>"
           . "</div>";
    }
}
function generateCheckboxes($items, $name, $valueKey, $textKey) {
    foreach ($items as $item) {
        $id = $name . '_' . htmlspecialchars($item[$valueKey], ENT_QUOTES);
        echo "<div class=\"flex items-center\">"
           . "<input id=\"$id\" name=\"{$name}[]\" type=\"checkbox\" value=\"" . htmlspecialchars($item[$valueKey], ENT_QUOTES) . "\" class=\"h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500\">"
           . "<label for=\"$id\" class=\"ml-3 block text-sm text-gray-700\">" . htmlspecialchars($item[$textKey], ENT_QUOTES) . "</label>"
           . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แบบสอบถามภาวะการมีงานทำของบัณฑิต</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white p-6 rounded-lg shadow-lg mb-6">
            <h1 class="text-2xl font-bold text-center text-indigo-700">แบบสอบถามภาวะการมีงานทำของบัณฑิต</h1>
            <p class="text-center text-gray-600">ประจำปี 2568</p>
        </div>

        <div class="progress-container bg-white p-4 rounded-lg shadow-md">
             <div class="progress-step active" data-step-indicator="1"><div class="progress-step-circle">1</div><div class="progress-step-text">ข้อมูลทั่วไป</div></div>
            <div class="progress-step-line"></div>
            <div class="progress-step" data-step-indicator="2"><div class="progress-step-circle">2</div><div class="progress-step-text">ผู้มีงานทำ</div></div>
            <div class="progress-step-line"></div>
            <div class="progress-step" data-step-indicator="3"><div class="progress-step-circle">3</div><div class="progress-step-text">ผู้ยังไม่มีงานทำ</div></div>
            <div class="progress-step-line"></div>
            <div class="progress-step" data-step-indicator="4"><div class="progress-step-circle">4</div><div class="progress-step-text">การศึกษาต่อ</div></div>
            <div class="progress-step-line"></div>
            <div class="progress-step" data-step-indicator="5"><div class="progress-step-circle">5</div><div class="progress-step-text">ความคิดเห็น</div></div>
        </div>

        <form id="surveyForm" action="submit_survey.php" method="POST" class="mt-8">
            <div class="form-step" data-step="1">
                <div class="bg-indigo-50 p-4 rounded-lg border border-indigo-200 mb-6">
                    <div class="flex justify-between items-center flex-wrap gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-indigo-800"><?php echo htmlspecialchars($full_name); ?></h3>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($faculty_major); ?></p>
                        </div>
                        <a href="logout.php" class="form-button bg-red-600 hover:bg-red-700 text-white py-2 px-4 text-sm">ออกจากระบบ</a>
                    </div>
                </div>
                <h2 class="section-title">ตอนที่ 1: ข้อมูลทั่วไป</h2>
                <input type="hidden" name="QN_YEAR" value="2568">
                <input type="hidden" name="CITIZEN_ID" id="CITIZEN_ID" value="<?php echo htmlspecialchars($citizen_id); ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="UNIV_ID" class="form-label">1. ชื่อสถานศึกษา <span class="text-red-500">*</span></label>
                        <select name="UNIV_ID_SHOW" class="form-select bg-gray-100" disabled> 
                            <?php generateOptions($universities, 'UNIV_ID', 'UNIV_NAME', '-- กรุณาเลือก --', $univ_id, false); ?>
                        </select>
                        <input type="hidden" name="UNIV_ID" value="<?php echo htmlspecialchars($univ_id); ?>">
                    </div>
                    <div>
                        <label for="STD_ID" class="form-label">3. เลขประจำตัวนิสิต/นักศึกษา <span class="text-red-500">*</span></label>
                        <input type="text" name="STD_ID" id="STD_ID" class="form-input bg-gray-100" value="<?php echo htmlspecialchars($student_id); ?>" readonly>
                    </div>
                </div>
                
                <?php if ($gender == '1' || $gender == '2'): ?>
                    <div id="military_section">
                        <div id="radio-group-military">
                            <label class="form-label">6. สถานะการเกณฑ์ทหารปัจจุบัน <span class="text-red-500">*</span></label>
                            <div class="mt-2 space-y-2">
                                <?php generateRadios($military_statuses, 'QN_MILITARY_STATUS', 'MILITARY_STATUS', 'DESCRIPTION', true); ?>
                                <?php if ($gender == '2'): ?>
                                <div class="flex items-center"><input id="military_status_female" name="QN_MILITARY_STATUS" type="radio" value="-" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500"><label for="military_status_female" class="ml-3 block text-sm text-gray-700">เพศหญิง</label></div>
                                <?php endif; ?>
                            </div>
                            <p id="radio-error-military" class="text-red-500 text-sm mt-1 hidden-section">กรุณาเลือกสถานะการเกณฑ์ทหาร</p>
                        </div>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="QN_MILITARY_STATUS" value="-">
                    <div id="military_section" class="hidden-section"></div> 
                <?php endif; ?>

                <div id="radio-group-ordinate">
                    <label class="form-label">7. สถานะการเป็นนักบวชปัจจุบัน <span class="text-red-500">*</span></label>
                    <div class="mt-2 space-y-2">
                        <?php generateRadios($ordinate_statuses, 'QN_ORDINATE_STATUS', 'ORDINATE_STATUS', 'DESCRIPTION', true); ?>
                    </div>
                    <p id="radio-error-ordinate" class="text-red-500 text-sm mt-1 hidden-section">กรุณาเลือกสถานะการเป็นนักบวช</p>
                </div>

                <div>
                    <label for="QN_WORK_STATUS" class="form-label">8. สถานะการทำงานปัจจุบัน <span class="text-red-500">*</span></label>
                    <select name="QN_WORK_STATUS" id="QN_WORK_STATUS" class="form-select" required>
                        <?php generateOptions($work_statuses, 'WORK_STATUS', 'DESCRIPTION'); ?>
                    </select>
                </div>
            </div>

            <div class="form-step hidden" data-step="2">
                <h2 class="section-title">ตอนที่ 2: สำหรับผู้มีงานทำ</h2>
                <div><label for="QN_OCCUP_TYPE" class="form-label">1. ท่านทำงานประเภทใด</label><select name="QN_OCCUP_TYPE" id="QN_OCCUP_TYPE" class="form-select"><?php generateOptions($occup_types, 'OCCUP_TYPE', 'DESCRIPTION'); ?></select><input type="text" name="QN_OCCUP_TYPE_TXT" id="QN_OCCUP_TYPE_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุประเภทงาน (อื่นๆ)"></div>
                <div><label for="QN_TALENT_ID" class="form-label">ความสามารถพิเศษ</label><select name="QN_TALENT_ID" id="QN_TALENT_ID" class="form-select"><?php generateOptions($talents, 'TALENT_ID', 'DESCRIPTION'); ?></select><input type="text" name="QN_TALENT_TXT" id="QN_TALENT_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุ (อื่นๆ)"></div>
                <div><label for="QN_POS_ID" class="form-label">ตำแหน่งงาน</label><select name="QN_POS_ID" id="QN_POS_ID" class="form-select searchable-select"><?php generateOptions($positions, 'POSITION_CAREER', 'DESCRIPTION'); ?></select></div>
                <div><label for="QN_WORKTYPE_ID" class="form-label">ประเภทกิจการ</label><select name="QN_WORKTYPE_ID" id="QN_WORKTYPE_ID" class="form-select"><?php generateOptions($work_types, 'WORKTYPE_ID', 'DESCRIPTION'); ?></select></div>
                <div><label for="QN_WORK_NAME" class="form-label">2. ชื่อสถานที่ทำงาน</label><input type="text" name="QN_WORK_NAME" id="QN_WORK_NAME" class="form-input" maxlength="255"></div>
                
                <h3 class="text-md font-medium text-gray-800 pt-2">ที่อยู่สถานที่ทำงาน</h3>
                <div class="space-y-2">
                    <label class="form-label">ประเภทที่ตั้ง</label>
                    <div class="flex gap-x-6">
                        <div class="flex items-center"><input id="work_location_domestic" name="work_location_type" type="radio" value="domestic" checked class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500"><label for="work_location_domestic" class="ml-3 block text-sm text-gray-700">ในประเทศ</label></div>
                        <div class="flex items-center"><input id="work_location_foreign" name="work_location_type" type="radio" value="foreign" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500"><label for="work_location_foreign" class="ml-3 block text-sm text-gray-700">ต่างประเทศ</label></div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div><label for="QN_WORK_ADD" class="form-label">ที่อยู่ (เลขที่)</label><input type="text" name="QN_WORK_ADD" id="QN_WORK_ADD" class="form-input"></div>
                    <div><label for="QN_WORK_MOO" class="form-label">หมู่</label><input type="text" name="QN_WORK_MOO" id="QN_WORK_MOO" class="form-input"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div><label for="QN_WORK_BUILDING" class="form-label">อาคาร</label><input type="text" name="QN_WORK_BUILDING" id="QN_WORK_BUILDING" class="form-input"></div>
                    <div><label for="QN_WORK_SOI" class="form-label">ซอย</label><input type="text" name="QN_WORK_SOI" id="QN_WORK_SOI" class="form-input"></div>
                </div>
                <div><label for="QN_WORK_STREET" class="form-label">ถนน</label><input type="text" name="QN_WORK_STREET" id="QN_WORK_STREET" class="form-input"></div>
                <div id="domestic_address_fields" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div><label for="QN_WORK_COUNTRY_ID_DOMESTIC" class="form-label">ประเทศ</label><input type="text" id="QN_WORK_COUNTRY_ID_DOMESTIC" class="form-input bg-gray-100" value="ประเทศไทย" readonly><input type="hidden" name="QN_WORK_COUNTRY_ID" id="QN_WORK_COUNTRY_ID_DOMESTIC_HIDDEN" value="TH"></div>
                        <div><label for="QN_WORK_PROVINCE" class="form-label">จังหวัด</label><select id="QN_WORK_PROVINCE" class="form-select"><option value="">-- กรุณาเลือกจังหวัด --</option></select></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div><label for="QN_WORK_DISTRICT" class="form-label">อำเภอ/เขต</label><select id="QN_WORK_DISTRICT" class="form-select" disabled><option value="">-- กรุณาเลือกอำเภอ --</option></select></div>
                        <div><label for="QN_WORK_TAMBON" class="form-label">ตำบล/แขวง</label><select name="QN_WORK_TAMBON" id="QN_WORK_TAMBON" class="form-select" disabled><option value="">-- กรุณาเลือกตำบล --</option></select></div>
                    </div>
                </div>
                <div id="foreign_address_fields" class="space-y-6 hidden-section">
                    <div><label for="QN_WORK_COUNTRY_ID_FOREIGN" class="form-label">ประเทศ</label><select name="QN_WORK_COUNTRY_ID" id="QN_WORK_COUNTRY_ID_FOREIGN" class="form-select" disabled><?php generateOptions($nationalities, 'NATIONALITY', 'DESCRIPTION', '-- เลือกประเทศ --'); ?></select></div>
                    <input type="hidden" name="QN_WORK_TAMBON" id="QN_WORK_TAMBON_FOREIGN_HIDDEN" value="090000" disabled>
                </div>
                <div><label for="QN_WORK_ZIPCODE" class="form-label">รหัสไปรษณีย์</label><input type="text" name="QN_WORK_ZIPCODE" id="QN_WORK_ZIPCODE" class="form-input bg-gray-100" maxlength="10" readonly placeholder="จะแสดงอัตโนมัติเมื่อเลือกตำบล"></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div><label for="QN_WORK_TEL" class="form-label">โทรศัพท์</label><input type="tel" name="QN_WORK_TEL" id="QN_WORK_TEL" class="form-input"></div>
                    <div><label for="QN_WORK_FAX" class="form-label">โทรสาร (Fax)</label><input type="tel" name="QN_WORK_FAX" id="QN_WORK_FAX" class="form-input" placeholder="หากไม่มี ให้เว้นว่าง"></div>
                </div>
                <div><label for="QN_WORK_EMAIL" class="form-label">อีเมล</label><input type="email" name="QN_WORK_EMAIL" id="QN_WORK_EMAIL" class="form-input"></div>
                <hr class="my-4">
                <div><label for="QN_SALARY" class="form-label">3. เงินเดือน/รายได้ (บาท)</label><input type="number" name="QN_SALARY" id="QN_SALARY" class="form-input" min="0" step="0.01"></div>
                <div><label for="QN_WORK_SATISFY" class="form-label">4. ความพึงพอใจต่องานที่ทำ</label><select name="QN_WORK_SATISFY" id="QN_WORK_SATISFY" class="form-select"><?php generateOptions($work_satisfy, 'WORK_SATISFY', 'DESCRIPTION'); ?></select><input type="text" name="QN_WORK_SATISFY_TXT" id="QN_WORK_SATISFY_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุเหตุผล (อื่นๆ)"></div>
                <div id="radio-group-match-edu"><label class="form-label">5. งานที่ทำตรงกับที่สำเร็จการศึกษามา <span class="text-red-500">*</span></label><div class="mt-2 space-y-2"><?php generateRadios($match_edu, 'QN_MATCH_EDU', 'MATCH_EDU', 'DESCRIPTION', true); ?></div></div>
                <div><label for="QN_APPLY_EDU" class="form-label">6. การนำความรู้ที่เรียนมาประยุกต์ใช้กับการทำงาน <span class="text-red-500">*</span></label><select name="QN_APPLY_EDU" id="QN_APPLY_EDU" class="form-select" required><?php generateOptions($apply_edu, 'APPLY_EDU', 'DESCRIPTION'); ?></select></div>
                <div><label for="QN_TIME_FINDWORK" class="form-label">7. ระยะเวลาในการหางาน</label><select name="QN_TIME_FINDWORK" id="QN_TIME_FINDWORK" class="form-select"><?php generateOptions($time_findwork, 'TIME_FINDWORK', 'DESCRIPTION'); ?></select></div>
                <div id="radio-group-require-edu-step2"><label class="form-label">8. ความต้องการศึกษาต่อ <span class="text-red-500">*</span></label><div class="mt-2 space-y-2"><?php generateRadios($require_edu, 'QN_REQUIRE_EDU', 'REQUIRE_EDU', 'REQUIRE_EDU_NAME', true); ?></div></div>
            </div>

            <div class="form-step hidden" data-step="3">
                <h2 class="section-title">ตอนที่ 3: สำหรับผู้ที่ยังไม่มีงานทำ</h2>
                <div><label for="QN_CAUSE_NOWORK" class="form-label">1. เหตุผลที่ท่านยังไม่มีงานทำ</label><select name="QN_CAUSE_NOWORK" id="QN_CAUSE_NOWORK" class="form-select"><?php generateOptions($cause_nowork, 'CAUSE_NOWORK', 'DESCRIPTION'); ?></select><input type="text" name="QN_CAUSE_NOWORK_TXT" id="QN_CAUSE_NOWORK_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุเหตุผล (อื่นๆ)"></div>
                <div><label for="QN_PROB_FINDWORK" class="form-label">2. ปัญหาในการหางาน</label><select name="QN_PROB_FINDWORK" id="QN_PROB_FINDWORK" class="form-select"><?php generateOptions($prob_findwork, 'PROB_FINDWORK', 'DESCRIPTION'); ?></select><input type="text" name="QN_PROB_FINDWORK_TXT" id="QN_PROB_FINDWORK_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุปัญหา (อื่นๆ)"></div>
                <hr class="my-4">
                <div><label for="QN_WORKNEED_ID" class="form-label">3. ความต้องการทำงาน</label><select name="QN_WORKNEED_ID" id="QN_WORKNEED_ID" class="form-select"><?php generateOptions($workneed, 'WORKNEED_ID', 'DESCRIPTION'); ?></select></div>
                <div id="workneed_country_section" class="hidden-section"><label for="QN_WORKNEED_COUNTRY_ID" class="form-label">4. ประเทศที่ต้องการทำงาน</label><select name="QN_WORKNEED_COUNTRY_ID" id="QN_WORKNEED_COUNTRY_ID" class="form-select" disabled><?php generateOptions($nationalities, 'NATIONALITY', 'DESCRIPTION', '-- เลือกประเทศ --'); ?></select></div>
                <input type="hidden" name="QN_WORKNEED_COUNTRY_ID" id="QN_WORKNEED_COUNTRY_ID_HIDDEN" value="TH" disabled>
                <div><label for="QN_WORKNEED_POSITION" class="form-label">5. ตำแหน่งที่ต้องการทำงาน</label><input type="text" name="QN_WORKNEED_POSITION" id="QN_WORKNEED_POSITION" class="form-input" maxlength="100"></div>
                <div><label for="QN_SKILL_DEVELOPMENT" class="form-label">6. ความต้องการพัฒนาทักษะ</label><input type="text" name="QN_SKILL_DEVELOPMENT" id="QN_SKILL_DEVELOPMENT" class="form-input" maxlength="100"></div>
                <div><label for="QN_DISCLOSURE_AGREEMENT_ID" class="form-label">7. ความประสงค์ในการเปิดเผยข้อมูลฯ</label><select name="QN_DISCLOSURE_AGREEMENT_ID" id="QN_DISCLOSURE_AGREEMENT_ID" class="form-select"><?php generateOptions($disclosure, 'DISCLOSURE_AGREEMENT_ID', 'DESCRIPTION'); ?></select></div>
                <hr class="my-4">
                <div id="radio-group-require-edu-step3"><label class="form-label">8. ความต้องการศึกษาต่อ <span class="text-red-500">*</span></label><div class="mt-2 space-y-2"><?php generateRadios($require_edu, 'QN_REQUIRE_EDU', 'REQUIRE_EDU', 'REQUIRE_EDU_NAME', true); ?></div></div>
            </div>

            <div class="form-step hidden" data-step="4">
                <h2 class="section-title">ตอนที่ 4: การศึกษาต่อ</h2>
                <div><label class="form-label">1. ระดับการศึกษาที่ท่านต้องการ/กำลังศึกษาต่อ <span class="text-red-500">*</span></label><select name="QN_LEVEL_EDU" id="QN_LEVEL_EDU" class="form-select" required><?php generateOptions($edu_levels, 'LEV_ID', 'DESCRIPTION'); ?></select></div>
                <div id="radio-group-program-edu"><label class="form-label">2. สาขาวิชาที่ท่านต้องการศึกษา/กำลังศึกษาต่อ <span class="text-red-500">*</span></label><div class="mt-2 space-y-2"><div class="flex items-center"><input id="edu_prog_1" name="QN_PROGRAM_EDU_ID" type="radio" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" required><label for="edu_prog_1" class="ml-3 block text-sm text-gray-700">สาขาวิชาเดิม</label></div><div class="flex items-center"><input id="edu_prog_2" name="QN_PROGRAM_EDU_ID" type="radio" value="2" class="h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500" required><label for="edu_prog_2" class="ml-3 block text-sm text-gray-700">สาขาวิชาอื่น</label></div></div><input type="text" name="QN_PROGRAM_EDU" id="QN_PROGRAM_EDU" class="form-input mt-2 hidden-section" placeholder="โปรดระบุสาขาวิชา"></div>
                <div id="radio-group-type-univ"><label class="form-label">3. ประเภทของสถาบันการศึกษาฯ <span class="text-red-500">*</span></label><div class="mt-2 space-y-2"><?php generateRadios($type_univ, 'QN_TYPE_UNIV', 'TYPE_UNIV', 'DESCRIPTION', true); ?></div></div>
                <div id="radio-group-cause-edu"><label class="form-label">4. เหตุผลที่ตัดสินใจศึกษาต่อ <span class="text-red-500">*</span></label><div class="mt-2 space-y-2"><?php generateRadios($cause_edu, 'QN_CAUSE_EDU', 'CAUSE_EDU', 'DESCRIPTION', true); ?></div><input type="text" name="QN_CAUSE_EDU_TXT" id="QN_CAUSE_EDU_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุเหตุผล (อื่นๆ)"></div>
                <div><label class="form-label">5. ปัญหาในการศึกษาต่อ (เลือกได้หลายข้อ)</label><div class="mt-2 space-y-2"><?php generateCheckboxes($prob_edu, 'QN_PROB_EDU', 'PROB_EDU', 'DESCRIPTION'); ?></div><input type="text" name="QN_PROB_EDU_TXT" id="QN_PROB_EDU_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุปัญหา (อื่นๆ)"></div>
            </div>

            <div class="form-step hidden" data-step="5">
                <h2 class="section-title">ตอนที่ 5: ความคิดเห็นเพิ่มเติม</h2>
                <p class="form-label">สิ่งที่หลักสูตร/สถาบัน ควรเพิ่มเติม (เลือกได้หลายข้อ)</p>
                 <div class="space-y-3">
                    <div class="flex items-center"><input id="QN_ADDPROGRAM1" name="QN_ADDPROGRAM1" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM1" class="ml-3 block text-sm text-gray-700">ภาษาอังกฤษ</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM2" name="QN_ADDPROGRAM2" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM2" class="ml-3 block text-sm text-gray-700">คอมพิวเตอร์</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM3" name="QN_ADDPROGRAM3" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM3" class="ml-3 block text-sm text-gray-700">บัญชี</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM4" name="QN_ADDPROGRAM4" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM4" class="ml-3 block text-sm text-gray-700">การใช้อินเทอร์เน็ต</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM5" name="QN_ADDPROGRAM5" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM5" class="ml-3 block text-sm text-gray-700">การฝึกปฏิบัติงานจริง</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM6" name="QN_ADDPROGRAM6" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM6" class="ml-3 block text-sm text-gray-700">เทคนิคการวิจัย</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM8" name="QN_ADDPROGRAM8" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM8" class="ml-3 block text-sm text-gray-700">ภาษาจีน</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM9" name="QN_ADDPROGRAM9" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM9" class="ml-3 block text-sm text-gray-700">ภาษาในอาเซียน</label></div>
                    <div class="flex items-center"><input id="QN_ADDPROGRAM7" name="QN_ADDPROGRAM7" type="checkbox" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"><label for="QN_ADDPROGRAM7" class="ml-3 block text-sm text-gray-700">อื่นๆ</label></div>
                    <div><input type="text" name="QN_ADDPROGRAM7_TXT" id="QN_ADDPROGRAM7_TXT" class="form-input mt-2 hidden-section" placeholder="โปรดระบุ (อื่นๆ)"></div>
                 </div>
                 <hr class="my-6">
                 <h3 class="text-md font-medium text-gray-800">ข้อเสนอแนะเพิ่มเติม</h3>
                 <div><label for="QN_COMMENT_PROGRAM" class="form-label">1. ข้อเสนอแนะเกี่ยวกับหลักสูตร</label><textarea name="QN_COMMENT_PROGRAM" id="QN_COMMENT_PROGRAM" rows="3" class="form-input" maxlength="255" required></textarea></div>
                 <div><label for="QN_COMMENT_LEARN" class="form-label">2. ข้อเสนอแนะเกี่ยวกับการเรียนการสอน</label><textarea name="QN_COMMENT_LEARN" id="QN_COMMENT_LEARN" rows="3" class="form-input" maxlength="255" required></textarea></div>
                 <div><label for="QN_COMMENT_ACTIVITY" class="form-label">3. ข้อเสนอแนะเกี่ยวกับกิจกรรมพัฒนาการศึกษา</label><textarea name="QN_COMMENT_ACTIVITY" id="QN_COMMENT_ACTIVITY" rows="3" class="form-input" maxlength="255" required></textarea></div>
            </div>

            <div class="navigation-buttons">
                <button type="button" id="prevButton" class="form-button form-button-prev hidden-button">ย้อนกลับ</button>
                <button type="button" id="nextButton" class="form-button form-button-next ml-auto">ถัดไป</button>
                <button type="submit" id="submitButton" class="form-button form-button-submit ml-auto hidden-button">ส่งข้อมูล</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('surveyForm');
            const nextButton = document.getElementById('nextButton');
            const prevButton = document.getElementById('prevButton');
            const submitButton = document.getElementById('submitButton');
            const steps = Array.from(document.querySelectorAll('.form-step'));
            const progressSteps = Array.from(document.querySelectorAll('.progress-step'));
            let currentStep = 1;

            // --- Logic อื่นๆ ---
            setupOtherTextField('QN_OCCUP_TYPE', 'QN_OCCUP_TYPE_TXT', ['00'], 'select-one');
            setupOtherTextField('QN_WORK_SATISFY', 'QN_WORK_SATISFY_TXT', ['00'], 'select-one');
            setupOtherTextField('QN_CAUSE_NOWORK', 'QN_CAUSE_NOWORK_TXT', ['0'], 'select-one');
            setupOtherTextField('QN_PROB_FINDWORK', 'QN_PROB_FINDWORK_TXT', ['00'], 'select-one');
            setupOtherTextField('QN_TALENT_ID', 'QN_TALENT_TXT', ['00'], 'select-one'); 
            setupOtherTextField('QN_ADDPROGRAM7', 'QN_ADDPROGRAM7_TXT', ['1'], 'checkbox'); 
            setupOtherTextField('QN_CAUSE_EDU', 'QN_CAUSE_EDU_TXT', ['0'], 'radio');
            setupOtherTextField('QN_PROB_EDU_00', 'QN_PROB_EDU_TXT', ['00'], 'checkbox'); // แก้ไขให้ชี้ไปที่ ID ของ Checkbox

            // Logic ระบุสาขาวิชา
            const eduProgramRadio = document.getElementsByName('QN_PROGRAM_EDU_ID');
            const eduProgramText = document.getElementById('QN_PROGRAM_EDU');
            eduProgramRadio.forEach(radio => {
                radio.addEventListener('change', function() {
                    const isDisabled = !(this.value === '2' && this.checked);
                    eduProgramText.classList.toggle('hidden-section', isDisabled);
                    eduProgramText.disabled = isDisabled;
                    if (isDisabled) eduProgramText.value = '';
                });
            });

            // Logic ความต้องการทำงาน
            const workneedSelect = document.getElementById('QN_WORKNEED_ID');
            const workneedCountrySection = document.getElementById('workneed_country_section');
            const workneedCountrySelect = document.getElementById('QN_WORKNEED_COUNTRY_ID');
            const workneedCountryHidden = document.getElementById('QN_WORKNEED_COUNTRY_ID_HIDDEN');
            if (workneedSelect) {
                workneedSelect.addEventListener('change', function() { toggleWorkneedCountry(this.value); });
            }
            function toggleWorkneedCountry(selectedValue) {
                 if (selectedValue === '01') { 
                    workneedCountrySection.classList.add('hidden-section');
                    workneedCountrySelect.disabled = true; workneedCountrySelect.value = ''; 
                    workneedCountryHidden.disabled = false; 
                } else if (selectedValue === '02') { 
                    workneedCountrySection.classList.remove('hidden-section');
                    workneedCountrySelect.disabled = false; 
                    workneedCountryHidden.disabled = true;
                } else { 
                    workneedCountrySection.classList.add('hidden-section');
                    workneedCountrySelect.disabled = true; workneedCountrySelect.value = '';
                    workneedCountryHidden.disabled = true;
                }
            }
            
            // --- Helper เพื่อ Set Disabled ทั้ง Step (ใช้เฉพาะตอนข้าม) ---
            function setStepDisabled(stepNumber, isDisabled) {
                const stepEl = document.querySelector(`.form-step[data-step="${stepNumber}"]`);
                if (stepEl) {
                    stepEl.querySelectorAll('input, select, textarea').forEach(input => {
                        if (input.type !== 'hidden') input.disabled = isDisabled;
                    });
                    // Re-apply logic ถ้าปิด
                    if (isDisabled) {
                        if (stepNumber === 2) {
                            const currentWorkLocation = document.querySelector('input[name="work_location_type"]:checked');
                            if (currentWorkLocation) toggleWorkLocation(currentWorkLocation.value, true);
                        }
                        if (stepNumber === 3) {
                            if (workneedSelect) toggleWorkneedCountry(workneedSelect.value); // ปิดตาม step
                        }
                        if (stepNumber === 4) eduProgramText.disabled = true;
                    }
                }
            }
            
            nextButton.addEventListener('click', function() {
                if (validateStep(currentStep)) {
                    if (currentStep === 1) { 
                        const workStatus = document.getElementById('QN_WORK_STATUS').value;
                        const isEmployed = ['1', '2', '5', '6', '7'].includes(workStatus);
                        if (isEmployed) {
                            setStepDisabled(3, true); setStepDisabled(2, false); currentStep = 2;
                        } else {
                            setStepDisabled(2, true); setStepDisabled(3, false); currentStep = 3;
                        }
                    } else if (currentStep === 2 || currentStep === 3) {
                        const requireEdu = form.querySelector('input[name="QN_REQUIRE_EDU"]:checked').value;
                        if (requireEdu === '1') { 
                            setStepDisabled(4, false); currentStep = 4;
                        } else {
                            setStepDisabled(4, true); currentStep = 5;
                        }
                    } else if (currentStep === 4) {
                        currentStep = 5;
                    }
                    setStepDisabled(5, false);
                    showStep(currentStep);
                }
            });

            prevButton.addEventListener('click', function() {
                if (currentStep === 5) {
                    const workStatus = document.getElementById('QN_WORK_STATUS').value;
                    const isEmployed = ['1', '2', '5', '6', '7'].includes(workStatus);
                    let requireEdu = '2'; 
                    let requireEduRadio;
                    if (isEmployed) requireEduRadio = document.querySelector('#radio-group-require-edu-step2 input[name="QN_REQUIRE_EDU"]:checked');
                    else requireEduRadio = document.querySelector('#radio-group-require-edu-step3 input[name="QN_REQUIRE_EDU"]:checked');
                    if (requireEduRadio) requireEdu = requireEduRadio.value;

                    if (requireEdu === '1') currentStep = 4;
                    else if (isEmployed) currentStep = 2;
                    else currentStep = 3;
                } else if (currentStep === 4) {
                    const workStatus = document.getElementById('QN_WORK_STATUS').value;
                    const isEmployed = ['1', '2', '5', '6', '7'].includes(workStatus);
                    currentStep = isEmployed ? 2 : 3;
                } else if (currentStep === 3 || currentStep === 2) { 
                    currentStep = 1;
                }
                showStep(currentStep);
            });
            
            // *** แก้ไขการ Submit ***
            form.addEventListener('submit', function(e) {
                let allValid = true;
                let firstInvalidStep = 0;
                
                // ตรวจสอบเฉพาะขั้นตอนที่เปิดใช้งาน (ไม่ disabled)
                for (let i = 1; i <= steps.length; i++) {
                     const stepEl = document.querySelector(`.form-step[data-step="${i}"]`);
                     // เช็คว่ามี input ที่ไม่ disable อยู่ข้างในไหม (หมายถึงขั้นตอนนี้ใช้งานอยู่)
                     const activeInput = stepEl.querySelector('input:not([type="hidden"]):not(:disabled), select:not(:disabled)');
                     
                     if (activeInput) {
                         if (!validateStep(i)) {
                             allValid = false;
                             firstInvalidStep = i;
                             break; // เจออันแรกที่ผิดก็หยุด
                         }
                     }
                }

                if (!allValid) {
                    e.preventDefault();
                    // ย้ายไปหน้าที่ผิดและแจ้งเตือน
                    showStep(firstInvalidStep);
                    setTimeout(() => validateStep(firstInvalidStep), 100); // Trigger bubble again
                }
            });

            function showStep(stepNumber) {
                steps.forEach((step, index) => {
                    const stepEl = step;
                    stepEl.classList.toggle('hidden', (index + 1) !== stepNumber);
                    // *** ลบ code disabled ออกจากตรงนี้ เพื่อให้ค่าส่งไปได้ ***
                });
                prevButton.classList.toggle('hidden-button', stepNumber === 1);
                nextButton.classList.toggle('hidden-button', stepNumber === steps.length);
                submitButton.classList.toggle('hidden-button', stepNumber !== steps.length);
                updateProgressBar(stepNumber);
                reapplyDynamicFields(stepNumber);
            }

            function reapplyDynamicFields(stepNumber) {
                 if (stepNumber === 2) {
                    const currentWorkLocation = document.querySelector('input[name="work_location_type"]:checked:not(:disabled)');
                    if (currentWorkLocation) currentWorkLocation.dispatchEvent(new Event('change'));
                }
                if (stepNumber === 3 && workneedSelect) toggleWorkneedCountry(workneedSelect.value);
                if (stepNumber === 4) {
                    const eduProg = document.querySelector('input[name="QN_PROGRAM_EDU_ID"]:checked:not(:disabled)');
                    if (eduProg) eduProg.dispatchEvent(new Event('change'));
                    const causeEdu = document.querySelector('input[name="QN_CAUSE_EDU"]:checked:not(:disabled)');
                    if (causeEdu) causeEdu.dispatchEvent(new Event('change'));
                    const probEdu = document.getElementById('QN_PROB_EDU_00');
                    if (probEdu) probEdu.dispatchEvent(new Event('change'));
                }
                if (stepNumber === 5) {
                    const addProgram7 = document.getElementById('QN_ADDPROGRAM7');
                    if(addProgram7) addProgram7.dispatchEvent(new Event('change'));
                }
            }
            
            function updateProgressBar(stepNumber) {
                progressSteps.forEach((step) => {
                    const stepIndicator = step.getAttribute('data-step-indicator');
                    const line = step.previousElementSibling; 
                    if (stepIndicator < stepNumber) {
                        step.classList.add('completed'); step.classList.remove('active');
                        if(line) line.classList.add('completed');
                    } else if (stepIndicator == stepNumber) {
                        step.classList.add('active'); step.classList.remove('completed');
                        if(line) line.classList.remove('completed');
                    } else {
                        step.classList.remove('active', 'completed');
                        if(line) line.classList.remove('completed');
                    }
                });
            }

            function validateStep(stepNumber) {
                let isValid = true;
                const currentStepElement = document.querySelector(`.form-step[data-step="${stepNumber}"]`);
                if (!currentStepElement || currentStepElement.classList.contains('hidden')) return true; 
                
                const inputs = currentStepElement.querySelectorAll('input[required], select[required]');
                inputs.forEach(input => {
                    if (!input.disabled) { 
                        if (!input.checkValidity()) {
                            input.reportValidity(); 
                            isValid = false;
                        }
                    }
                });
                if (!isValid) return false; 

                if (stepNumber === 1) {
                    const militarySection = document.getElementById('military_section');
                    if (militarySection && !militarySection.classList.contains('hidden-section')) {
                        if (!validateRadioGroup('QN_MILITARY_STATUS', 'radio-group-military', null)) isValid = false;
                    }
                    if (!validateRadioGroup('QN_ORDINATE_STATUS', 'radio-group-ordinate', null)) isValid = false;
                }
                if (stepNumber === 2) {
                     if (!validateRadioGroup('QN_REQUIRE_EDU', 'radio-group-require-edu-step2', null)) isValid = false;
                     if (!validateRadioGroup('QN_MATCH_EDU', 'radio-group-match-edu', null)) isValid = false;
                }
                if (stepNumber === 3) {
                     if (!validateRadioGroup('QN_REQUIRE_EDU', 'radio-group-require-edu-step3', null)) isValid = false;
                }
                if (stepNumber === 4) {
                    if (!validateRadioGroup('QN_PROGRAM_EDU_ID', 'radio-group-program-edu', null)) isValid = false;
                    if (!validateRadioGroup('QN_TYPE_UNIV', 'radio-group-type-univ', null)) isValid = false;
                    if (!validateRadioGroup('QN_CAUSE_EDU', 'radio-group-cause-edu', null)) isValid = false;
                }
                return isValid;
            }

            function validateRadioGroup(name, groupId, errorId) { 
                const isChecked = form.querySelector(`input[name="${name}"]:checked:not(:disabled)`);
                if (!groupId) {
                    if (!isChecked) {
                         const firstRadio = form.querySelector(`input[name="${name}"]:not(:disabled)`);
                         if (firstRadio) firstRadio.reportValidity();
                    }
                    return !!isChecked;
                }
                const group = document.getElementById(groupId);
                const error = document.getElementById(errorId);
                if (!isChecked) {
                    if (group) group.classList.add('radio-group-error');
                    if (error) error.classList.remove('hidden-section');
                    return false;
                } else {
                    if (group) group.classList.remove('radio-group-error');
                    if (error) error.classList.add('hidden-section');
                    return true;
                }
            }

            function setupOtherTextField(elementIdOrName, textId, otherValues, type) {
                const textEl = document.getElementById(textId);
                if (!textEl) return;
                
                let elements;
                if (type === 'radio') elements = document.getElementsByName(elementIdOrName);
                else elements = [document.getElementById(elementIdOrName)];
                if (!elements || elements.length === 0 || !elements[0]) return;

                const eventType = (type === 'checkbox') ? 'change' : 'change';
                Array.from(elements).forEach(el => {
                    el.addEventListener(eventType, function() {
                        let isTriggered = false;
                        if (type === 'radio') isTriggered = otherValues.includes(this.value) && this.checked;
                        else if (type === 'checkbox') isTriggered = this.checked && otherValues.includes(this.value);
                        else isTriggered = otherValues.includes(this.value);
                        
                        const isDisabled = !isTriggered || this.disabled;
                        textEl.classList.toggle('hidden-section', isDisabled);
                        textEl.disabled = isDisabled;
                        if (isDisabled) textEl.value = '';
                    });
                });
            }
            
            // Logic ที่อยู่
            const locationRadios = document.getElementsByName('work_location_type');
            const domesticFields = document.getElementById('domestic_address_fields');
            const foreignFields = document.getElementById('foreign_address_fields');
            const countryDomesticHidden = document.getElementById('QN_WORK_COUNTRY_ID_DOMESTIC_HIDDEN');
            const provinceSelect = document.getElementById('QN_WORK_PROVINCE');
            const districtSelect = document.getElementById('QN_WORK_DISTRICT');
            const tambonSelect = document.getElementById('QN_WORK_TAMBON');
            const countryForeignSelect = document.getElementById('QN_WORK_COUNTRY_ID_FOREIGN');
            const tambonForeignHidden = document.getElementById('QN_WORK_TAMBON_FOREIGN_HIDDEN');
            const zipcodeField = document.getElementById('QN_WORK_ZIPCODE');

            async function populateSelect(selectEl, url, prompt) {
                selectEl.disabled = true; selectEl.innerHTML = `<option value="">${prompt}</option>`;
                try {
                    const response = await fetch(url);
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    data.forEach(item => {
                        const valueKey = Object.keys(item)[0]; const textKey = Object.keys(item)[1];
                        selectEl.innerHTML += `<option value="${item[valueKey]}">${item[textKey]}</option>`;
                    });
                    selectEl.disabled = false;
                } catch (error) { console.error('Error:', error); }
            }
             async function populateTambonSelect(selectEl, url, prompt) {
                selectEl.disabled = true; selectEl.innerHTML = `<option value="">${prompt}</option>`; zipcodeField.value = '';
                try {
                    const response = await fetch(url);
                    if (!response.ok) throw new Error();
                    const data = await response.json();
                    data.forEach(item => {
                        selectEl.innerHTML += `<option value="${item.SUB_DISTRICT_ID}" data-zipcode="${item.zipcode || ''}">${item.SUB_DISTRICT_NAME_TH}</option>`;
                    });
                    selectEl.disabled = false;
                } catch (error) { console.error('Error:', error); }
            }
            
            function toggleWorkLocation(value, forceDisable = false) {
                const isDomestic = (value === 'domestic');
                zipcodeField.value = ''; 
                domesticFields.classList.toggle('hidden-section', !isDomestic);
                foreignFields.classList.toggle('hidden-section', isDomestic);
                countryDomesticHidden.disabled = !isDomestic || forceDisable;
                provinceSelect.disabled = !isDomestic || forceDisable;
                districtSelect.disabled = !isDomestic || (provinceSelect.value === "") || forceDisable;
                tambonSelect.disabled = !isDomestic || (districtSelect.value === "") || forceDisable;
                countryForeignSelect.disabled = isDomestic || forceDisable;
                tambonForeignHidden.disabled = isDomestic || forceDisable;
                zipcodeField.readOnly = isDomestic;
                zipcodeField.classList.toggle('bg-gray-100', isDomestic);
                zipcodeField.placeholder = isDomestic ? 'จะแสดงอัตโนมัติเมื่อเลือกตำบล' : 'กรอกรหัสไปรษณีย์ (ถ้ามี)';
                if(isDomestic && !forceDisable) provinceSelect.dispatchEvent(new Event('change'));
            }

            populateSelect(provinceSelect, 'api_address.php?action=get_provinces', '-- กำลังโหลด... --');
            provinceSelect.addEventListener('change', function() {
                if (this.disabled) return;
                districtSelect.disabled = false; tambonSelect.innerHTML = '<option value="">-- กรุณาเลือกตำบล --</option>'; tambonSelect.disabled = true; zipcodeField.value = '';
                populateSelect(districtSelect, `api_address.php?action=get_districts&province_id=${this.value}`, '-- กำลังโหลด... --');
            });
            districtSelect.addEventListener('change', function() {
                if (this.disabled) return;
                tambonSelect.disabled = false;
                populateTambonSelect(tambonSelect, `api_address.php?action=get_sub_districts&district_id=${this.value}`, '-- กำลังโหลด... --');
            });
            tambonSelect.addEventListener('change', function() {
                if (this.disabled) return;
                const selectedOption = this.options[this.selectedIndex];
                zipcodeField.value = selectedOption.getAttribute('data-zipcode') || '';
            });
            locationRadios.forEach(radio => {
                radio.addEventListener('change', function() {
                    if (this.disabled) return;
                    toggleWorkLocation(this.value, false);
                });
            });

            // เริ่มต้น (ปิดทุกขั้นตอนยกเว้น 1)
            setStepDisabled(2, true); setStepDisabled(3, true); setStepDisabled(4, true); setStepDisabled(5, true);
            setStepDisabled(1, false);
            showStep(currentStep);
            
            reapplyDynamicFields(1); reapplyDynamicFields(2); reapplyDynamicFields(3); reapplyDynamicFields(4); reapplyDynamicFields(5);
        });
    </script>
</body>
</html>