<?php
session_start();
ob_start();
header('Content-Type: application/json; charset=utf-8');

function sendJson(array $payload): void {
    if (ob_get_length()) {
        ob_clean();
    }
    $flags = JSON_UNESCAPED_UNICODE;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode($payload, $flags);
    if ($json === false) {
        $json = json_encode([
            'success' => false,
            'message' => 'JSON Encode Error: ' . json_last_error_msg()
        ], JSON_UNESCAPED_UNICODE);
    }
    echo $json;
    exit();
}

if (!isset($_SESSION['ID'])) {
    sendJson(['success' => false, 'message' => 'Session หมดอายุ กรุณา Login ใหม่']);
}

try {
    global $conn;
    $dbPaths = [
        __DIR__ . '/../dbcon_mats-new.php',
        __DIR__ . '/../include/dbcon_mats-new.php',
        __DIR__ . '/../function_mats.php'
    ];
    foreach ($dbPaths as $path) {
        if (file_exists($path)) {
            include_once $path;
            if (isset($conn) && ($conn instanceof PDO)) {
                break;
            }
        }
    }

    if (!isset($conn) || !($conn instanceof PDO)) {
        throw new Exception('ไม่สามารถเชื่อมต่อฐานข้อมูล MATS-NEWII ($conn) ได้ กรุณาตรวจสอบไฟล์ dbcon_mats-new.php');
    }

    require_once __DIR__ . '/EdiManualModel.php';
    $manualModel = new EdiManualModel($conn);
} catch (Throwable $e) {
    sendJson(['success' => false, 'message' => 'เกิดข้อผิดพลาดขณะเชื่อมต่อระบบ: ' . $e->getMessage()]);
}

$userOperate = $_SESSION['ID'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$jsonInput = [];

if (empty($action)) {
    $jsonInput = json_decode(file_get_contents('php://input'), true) ?? [];
    $action = $jsonInput['action'] ?? '';
}

// 1. ดาวน์โหลดไฟล์ต้นแบบ CSV สำหรับงาน Manual
if ($action === 'template') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="EDI_Manual_Template.csv"');
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    $headers = [
        'CSTMSPPL_ID', 'CTM2_PONO', 'CTM2_POITEM', 'ORDER_CATEGORY', 'MATERIAL_IN',
        'SCHEDULE_DATE', 'REQUEST_DATE', 'CTM2_ENDCUSTOMERNAME', 'CTM2_ENDCUSTOMERPO', 'CTM2_CUSTOMERPARTNO',
        'PRODUCT_ID', 'ALLOY', 'TEMPER', 'SURFACE_GRADE', 'METALLURGICAL_GRADE',
        'THICKNESS', 'WIDTH', 'LENGTH', 'CT2U_UOMDIMENSION', 'WORK_PROCESS',
        'CTM2_ORDERWEIGHT', 'CT2U_UOMWEIGHT', 'COIL_WEIGHTMAXPRICE', 'JOB_MAXTOLERANCE', 'JOB_MINTOLERANCE',
        'JOB_REMARK', 'EXCHANGE_RATE', 'CTM2_ACTUALPRICE', 'CURRENCY_ID', 'LMETYPE',
        'CTM2_LMEDATE', 'CTM2_ORDERLME', 'CTM2_MJPDATE', 'COIL_FROM'
    ];
    fputcsv($output, $headers);
    fclose($output);
    exit();
}

// 2. อ่านไฟล์ (.xlsx / .csv) และตรวจสอบเงื่อนไข Manual
if ($action === 'validate') {
    $uploadDate = $_POST['upload_date'] ?? date('Y-m-d');
    if (!isset($_FILES['manual_file']) || $_FILES['manual_file']['error'] !== UPLOAD_ERR_OK) {
        sendJson(['success' => false, 'message' => 'ไม่พบไฟล์ หรือไฟล์อัปโหลดมีปัญหา']);
    }
    try {
        $result = $manualModel->parseAndValidateFile(
            $_FILES['manual_file']['tmp_name'],
            $_FILES['manual_file']['name'],
            $uploadDate
        );
        sendJson(['success' => true, 'summary' => $result['summary'], 'rows' => $result['rows']]);
    } catch (Throwable $e) {
        sendJson(['success' => false, 'message' => $e->getMessage()]);
    }
}

// 3. ตรวจสอบซ้ำหลังแก้ไขบนหน้าเว็บ
if ($action === 'revalidate') {
    try {
        $uploadDate = $jsonInput['upload_date'] ?? date('Y-m-d');
        $inputRows  = $jsonInput['rows'] ?? [];
        $rows = []; $summary = ['total' => 0, 'valid' => 0, 'duplicate' => 0, 'error' => 0];

        foreach ($inputRows as $r) {
            $summary['total']++;
            $validated = $manualModel->validateRow($r, $uploadDate);
            if ($validated['status'] === 'ERROR') $summary['error']++;
            elseif ($validated['status'] === 'DUPLICATE') $summary['duplicate']++;
            else $summary['valid']++;
            $rows[] = $validated;
        }
        sendJson(['success' => true, 'summary' => $summary, 'rows' => $rows]);
    } catch (Throwable $e) {
        sendJson(['success' => false, 'message' => 'ตรวจสอบซ้ำไม่สำเร็จ: ' . $e->getMessage()]);
    }
}

// 4. บันทึกข้อมูลลง EDIORDER1 (UPLOAD_SOURCE = 'MANUAL_EXCEL')
if ($action === 'commit') {
    $uploadDate   = $jsonInput['upload_date'] ?? date('Y-m-d');
    $overwriteDup = $jsonInput['overwrite_dup'] ?? true;
    $rows         = $jsonInput['rows'] ?? [];
    try {
        $result  = $manualModel->saveBatchOrders($rows, $uploadDate, $overwriteDup, $userOperate);
        $pending = $manualModel->getPendingOrders($uploadDate);
        sendJson([
            'success'       => true,
            'message'       => "บันทึกลง EDIORDER1 สำเร็จ! (เพิ่มใหม่: {$result['inserted']} รายการ, อัปเดตทับ: {$result['updated']} รายการ)",
            'pending_count' => count($pending),
            'pending_rows'  => $pending
        ]);
    } catch (Throwable $e) {
        sendJson(['success' => false, 'message' => 'เกิดข้อผิดพลาด ระบบยกเลิกการบันทึกทั้งหมด: ' . $e->getMessage()]);
    }
}

// 5. ดึงรายการ Manual สถานะ OP ที่ค้างสร้าง SO / Job
if ($action === 'get_pending') {
    try {
        $uploadDate = $_GET['upload_date'] ?? $_POST['upload_date'] ?? date('Y-m-d');
        $pending    = $manualModel->getPendingOrders($uploadDate);
        sendJson([
            'success'       => true,
            'pending_count' => count($pending),
            'pending_rows'  => $pending
        ]);
    } catch (Throwable $e) {
        sendJson(['success' => false, 'message' => 'ดึงรายการค้างไม่สำเร็จ: ' . $e->getMessage()]);
    }
}

// 6. สร้าง Sale Order และ Job Order
if ($action === 'gen_so_job') {
    $uploadDate = $jsonInput['upload_date'] ?? date('Y-m-d');
    try {
        $generated = $manualModel->generateSoAndJob($uploadDate, $userOperate);
        sendJson([
            'success'   => true,
            'message'   => 'สร้าง Sale Order และ Job Order สำเร็จทั้งหมด ' . count($generated) . ' รายการ!',
            'generated' => $generated
        ]);
    } catch (Throwable $e) {
        sendJson(['success' => false, 'message' => 'ไม่สามารถสร้าง SO/Job Order ได้: ' . $e->getMessage()]);
    }
}

sendJson(['success' => false, 'message' => 'ไม่พบคำสั่ง Action ที่ระบุ']);