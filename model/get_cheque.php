<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
if (!isset($_SESSION['ID'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

include '../dbcon_mats-new.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'get';

try {
    // 1. ดึงรายชื่อ Supplier ทั้งหมดใส่ ComboBox
    if ($action === 'suppliers') {
        $sql = "SELECT CSTMSPPL_ID, EN_COMPANY FROM CSSPMSTR22 ORDER BY CSTMSPPL_ID ASC";
        $stmt = $conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Hardcode 2 รายการเดิมจาก VB6
        $list = [
            ['id' => '', 'name' => ''],
            ['id' => 'HC1', 'name' => 'ธ.กสิกรไทยสาขาแหลมฉบังเพื่อซื้อแคชเชียร์เช็คจ่ายกรมศุลกากรโดยบจก.ไมย์เออร์ อลูมิเนียม(ประเทศไทย)'],
            ['id' => 'HC2', 'name' => 'ธ.กสิกรไทยสาขาแหลมฉบังเพื่อซื้อแคชเชียร์เช็คจ่ายกองคลัง กรมบังคับคดี (อายัดที่3)โดยบจก.ไมย์เออร์ อลูมิเนียม(ประเทศไทย)']
        ];
        foreach ($rows as $r) {
            $id = trim($r['CSTMSPPL_ID']);
            $name = trim($r['EN_COMPANY']);
            $list[] = ['id' => $id, 'name' => $id . ': ' . $name];
        }
        echo json_encode(['status' => 'success', 'data' => $list]);
        exit();
    }

    // 2. ค้นหา PV (จำลอง ULOOKDATA1 เดิม)
    if ($action === 'lookup') {
        $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
        if ($keyword !== '') {
            $sql = "SELECT TOP 100 JOURNAL_PERIOD, JOURNAL_NO, DUE_DATE, CHEQUE_NO, CSTMSPPL_ID
                    FROM JRNLVCHR10
                    WHERE JOURNAL_TYPE = 'PV' AND JOURNAL_NO LIKE :kw
                    ORDER BY JOURNAL_PERIOD DESC, JOURNAL_NO DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':kw' => '%' . $keyword . '%']);
        } else {
            $sql = "SELECT TOP 100 JOURNAL_PERIOD, JOURNAL_NO, DUE_DATE, CHEQUE_NO, CSTMSPPL_ID
                    FROM JRNLVCHR10
                    WHERE JOURNAL_TYPE = 'PV'
                    ORDER BY JOURNAL_PERIOD DESC, JOURNAL_NO DESC";
            $stmt = $conn->query($sql);
        }
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit();
    }

    // 3. ดึงข้อมูลเช็คตาม Period + Payment No (ตรงกับ TakeVoucher Option = 'CHEQUE')
    $period = isset($_GET['period']) ? trim($_GET['period']) : '';
    $code   = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

    if ($period === '' || $code === '') {
        echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุ Period และ Payment No.']);
        exit();
    }

    $sql = "SELECT A.*, B.CHEQUE_NO, B.DUE_DATE, B.CSTMSPPL_ID
            FROM JRNLVCHR20 A
            LEFT OUTER JOIN JRNLVCHR10 B
                ON B.JOURNAL_PERIOD = A.JOURNAL_PERIOD AND B.JOURNAL_NO = A.JOURNAL_NO
            WHERE A.JOURNAL_TYPE = 'PV'
              AND A.JOURNAL_PERIOD = :period
              AND A.JOURNAL_NO = :code
              AND A.ACCOUNT_CODE LIKE '61%'
              AND A.CHECK_ITEM = 'C'";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':period' => $period, ':code' => $code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลเช็คของใบสำคัญจ่ายนี้ (ตรวจสอบ ACCOUNT_CODE ขึ้นต้น 61% และ CHECK_ITEM = C)']);
        exit();
    }

    // ดึงชื่อ Supplier จาก CSSPMSTR22
    $supplierName = '';
    $supplierId = isset($row['CSTMSPPL_ID']) ? trim($row['CSTMSPPL_ID']) : '';
    if ($supplierId !== '') {
        $stmtSup = $conn->prepare("SELECT EN_COMPANY FROM CSSPMSTR22 WHERE CSTMSPPL_ID = :id");
        $stmtSup->execute([':id' => $supplierId]);
        $supRow = $stmtSup->fetch(PDO::FETCH_ASSOC);
        if ($supRow) {
            $supplierName = $supplierId . ': ' . trim($supRow['EN_COMPANY']);
        }
    }

    // จับคู่ธนาคารและค่าความยาวตัวอักษรต่อบรรทัด (แก้บั๊กสลับค่าของ VB6 เดิมแล้ว)
    $accountCode = isset($row['ACCOUNT_CODE']) ? trim($row['ACCOUNT_CODE']) : '';
    $bank = 'KASIKORN BANK';
    $maxChars = 85;
    if (in_array($accountCode, ['6102', '6103', '6104', '6105'])) {
        $bank = 'KASIKORN BANK';
        $maxChars = 85;
    } elseif (in_array($accountCode, ['6107', '6108', '6109'])) {
        $bank = 'BANK OF ASIA';
        $maxChars = 75;
    } elseif (in_array($accountCode, ['6110', '6111'])) {
        $bank = 'BNP PARIBAS';
        $maxChars = 89;
    }

    // แปลง Due Date เป็น YYYY-MM-DD สำหรับ <input type="date">
    $dueDateFormatted = date('Y-m-d');
    if (!empty($row['DUE_DATE'])) {
        $ts = strtotime($row['DUE_DATE']);
        if ($ts !== false) $dueDateFormatted = date('Y-m-d', $ts);
    }

    echo json_encode([
        'status' => 'success',
        'data' => [
            'period'        => $period,
            'payment_no'    => $code,
            'cheque_no'     => isset($row['CHEQUE_NO']) ? trim($row['CHEQUE_NO']) : '',
            'due_date'      => $dueDateFormatted,
            'supplier_id'   => $supplierId,
            'supplier_name' => $supplierName,
            'account_code'  => $accountCode,
            'account_name'  => isset($row['ACCOUNT_NAME']) ? trim($row['ACCOUNT_NAME']) : '',
            'amount'        => isset($row['AMOUNT']) ? (float)$row['AMOUNT'] : 0,
            'bank'          => $bank,
            'max_chars'     => $maxChars
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}