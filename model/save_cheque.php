<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
if (!isset($_SESSION['ID'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

include '../dbcon_mats-new.php';

$input = json_decode(file_get_contents('php://input'), true);
$period    = isset($input['period']) ? trim($input['period']) : '';
$paymentNo = isset($input['payment_no']) ? strtoupper(trim($input['payment_no'])) : '';
$chequeNo  = isset($input['cheque_no']) ? strtoupper(trim($input['cheque_no'])) : '';

if ($period === '' || $paymentNo === '') {
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูล Period หรือ Payment No. ไม่ครบถ้วน']);
    exit();
}

// จำกัดความยาว CHEQUE_NO ไม่เกิน 7 ตัวอักษร ตาม Parameter ใน VB6 เดิม
$chequeNo = substr($chequeNo, 0, 7);

try {
    $sql = "UPDATE JRNLVCHR10
            SET CHEQUE_NO = :cheque_no
            WHERE JOURNAL_TYPE = 'PV'
              AND JOURNAL_PERIOD = :period
              AND JOURNAL_NO = :payment_no";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':cheque_no'  => $chequeNo,
        ':period'     => $period,
        ':payment_no' => $paymentNo
    ]);

    echo json_encode(['status' => 'success', 'message' => 'บันทึกเลขที่เช็คเรียบร้อยแล้ว']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถบันทึกข้อมูลได้: ' . $e->getMessage()]);
}