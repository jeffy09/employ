<?php
// เริ่ม session เพื่อจัดการข้อความ error
session_start();

$error_message = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'notfound') {
        $error_message = 'ไม่พบข้อมูลของท่านในระบบ กรุณาตรวจสอบอีกครั้ง';
    } elseif ($_GET['error'] === 'completed') {
        $error_message = 'ท่านได้ทำแบบสอบถามนี้เรียบร้อยแล้ว';
    } elseif ($_GET['error'] === 'missing') {
        $error_message = 'กรุณากรอกข้อมูลเพื่อเข้าสู่ระบบ';
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - แบบสอบถามบัณฑิต</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f1f5f9;
            /* Slate 100 */
        }

        .login-container {
            max-width: 450px;
            margin: 8rem auto;
            background: #fff;
            padding: 2.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }

        .error-message {
            background-color: #fee2e2;
            /* red-100 */
            color: #b91c1c;
            /* red-700 */
            border: 1px solid #f87171;
            /* red-400 */
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        
    </style>
</head>

<body>
    <div class="login-container">
        <div class="text-center mb-6">
            <img class="img-responsive" src="LOGO-Recovered.png">
            <h1 class="text-2xl font-bold text-indigo-700">แบบสอบถามภาวะการมีงานทำ</h1>
            <p class="text-gray-600">มหาวิทยาลัยมหามกุฏราชวิทยาลัย</p>
            <p class="text-gray-600">สำหรับบัณฑิต ปี 2568</p>
        </div>

        <?php if ($error_message): ?>
            <div class="error-message">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form action="check_login.php" method="POST" class="space-y-6">
            <div>
                <label for="login_id" class="form-label">กรุณากรอก เลขทะเบียนบัณฑิต หรือ รหัสนักศึกษา</label>
                <input type="text" name="login_id" id="login_id" class="form-input" required>
            </div>

            <button type="submit" class="form-button form-button-next w-full">เข้าสู่ระบบ</button>
        </form>
    </div>
</body>

</html>