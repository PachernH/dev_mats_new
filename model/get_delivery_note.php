<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php'; // อ้างอิงไฟล์เชื่อมต่อ SQL Server 2005 ของคุณ

$code = isset($_GET['code']) ? trim($_GET['code']) : '';
$refCoil = isset($_GET['ref_coil']) ? intval($_GET['ref_coil']) : 0;

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุเลขที่ Invoice No.']);
    exit;
}

try {
    // 1. ดึงข้อมูล Header และ Detail จาก INVCPRCS3 LEFT JOIN INVCPRCS1
    $sql = "SELECT A.*, B.INVOICE_DATE 
            FROM INVCPRCS3 AS A 
            LEFT JOIN INVCPRCS1 AS B ON A.INVOICE_NO = B.INVOICE_NO 
            WHERE A.INVOICE_NO = :code 
            ORDER BY A.INVOICE_NO, A.INVOICE_ITEM ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':code' => $code]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows || count($rows) === 0) {
        echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูลเอกสารเลขที่ {$code}"]);
        exit;
    }

    // 2. ดึงข้อมูลลูกค้า (Consignee) จาก CSSPMSTR1 (ตาม Logic GetData)
    $customerId = trim($rows[0]['CSTMSPPL_ID'] ?? '');
    $consignee = [
        'company' => '',
        'address1' => '',
        'address2' => '',
        'address3' => '',
        'telephone' => '',
        'fax' => ''
    ];

    if ($customerId !== '') {
        $stmtCust = $conn->prepare("SELECT CONSIGNEE_COMPANY, CONSIGNEE_ADDRESS1, CONSIGNEE_ADDRESS2, CONSIGNEE_ADDRESS3, CONSIGNEE_TELEPHONE, CONSIGNEE_FAX 
                                    FROM CSSPMSTR1 WHERE CSTMSPPL_ID = :cust_id");
        $stmtCust->execute([':cust_id' => $customerId]);
        $custRow = $stmtCust->fetch(PDO::FETCH_ASSOC);
        if ($custRow) {
            $consignee['company']   = trim($custRow['CONSIGNEE_COMPANY'] ?? '');
            $consignee['address1']  = trim($custRow['CONSIGNEE_ADDRESS1'] ?? '');
            $consignee['address2']  = trim($custRow['CONSIGNEE_ADDRESS2'] ?? '');
            $consignee['address3']  = trim($custRow['CONSIGNEE_ADDRESS3'] ?? '');
            $consignee['telephone'] = trim($custRow['CONSIGNEE_TELEPHONE'] ?? '');
            $consignee['fax']       = trim($custRow['CONSIGNEE_FAX'] ?? '');
        }
    }

    // จัดรูปแบบวันที่เป็น December 04, 2026 ตามตัวอย่างภาพ
    $rawDate = $rows[0]['INVOICE_DATE'] ?? '';
    $formattedDate = $rawDate ? date('F d, Y', strtotime($rawDate)) : '';

    // 3. วนลูปประมวลผลรายการสินค้าแต่ละบรรทัด
    $items = [];
    $stmtCoilWidth = $conn->prepare("SELECT ACTUAL_WIDTH FROM COILPROD1 WHERE COIL_NO = :prod_no");
    $stmtInv2      = $conn->prepare("SELECT SALEORDER_NO, ORDER_CATEGORY FROM INVCPRCS2 WHERE INVOICE_NO = :inv_no AND INVOICE_ITEM = :inv_item");
    $stmtOrder     = $conn->prepare("SELECT CTM1_SCRAPWIRE FROM CSTMORDR1 WHERE SALEORDER_NO = :so_no");
    $stmtCoilRef   = $conn->prepare("SELECT COIL_NO, PRODUCT_REFERENCE FROM COILPROD1 WHERE COIL_NO = :coil_no");

    foreach ($rows as $index => $r) {
        $alloy = trim($r['ALLOY'] ?? '');
        $productNo = trim($r['PRODUCT_NO'] ?? '');
        $invItem = trim($r['INVOICE_ITEM'] ?? '');

        // คำนวณ Cubic Meter
        $dimW = floatval($r['INV3_DimensionWidth'] ?? $r['IN3U_DIMENSIONWIDTH'] ?? 0);
        $dimL = floatval($r['INV3_DimensionLength'] ?? $r['IN3U_DIMENSIONLENGTH'] ?? 0);
        $dimH = floatval($r['INV3_DimensionHigh'] ?? $r['IN3U_DIMENSIONHIGH'] ?? 0);
        $cubicMeter = round(($dimW * $dimL * $dimH) / 1000000000, 2);

        // เช็ก Actual Width กรณีลูกค้า CSNF และสินค้า CO
        $actualWidth = 0;
        if ($customerId === 'CSNF' && trim($r['PRODUCT_ID'] ?? '') === 'CO') {
            $stmtCoilWidth->execute([':prod_no' => $productNo]);
            $cwRow = $stmtCoilWidth->fetch(PDO::FETCH_ASSOC);
            if ($cwRow) {
                $actualWidth = floatval($cwRow['ACTUAL_WIDTH'] ?? 0);
            }
        }

        // เช็ก ORDER_CATEGORY และ CTM1_SCRAPWIRE เพื่อเติม SW ท้าย Alloy
        $saleOrderNo = '';
        $orderCategory = '';
        $stmtInv2->execute([':inv_no' => $code, ':inv_item' => $invItem]);
        $inv2Row = $stmtInv2->fetch(PDO::FETCH_ASSOC);
        if ($inv2Row) {
            $saleOrderNo = trim($inv2Row['SALEORDER_NO'] ?? '');
            if (trim($inv2Row['ORDER_CATEGORY'] ?? '') === 'OVMI') {
                $orderCategory = 'VMI';
            }
        }

        if ($saleOrderNo !== '') {
            $stmtOrder->execute([':so_no' => $saleOrderNo]);
            $ordRow = $stmtOrder->fetch(PDO::FETCH_ASSOC);
            if ($ordRow && intval($ordRow['CTM1_SCRAPWIRE'] ?? 0) === 1) {
                $alloy .= 'SW';
            }
        }

        // เช็ก Checkbox: Reference to Customer Coil
        $customerPartNo = trim($r['INV3_CUSTOMERPARTNO'] ?? '');
        if ($refCoil === 1) {
            $currentCoil = trim($r['COIL_NO'] ?? '');
            $loopCount = 0;
            // ใน VB6 Mid(str, 8, 3) คือตำแหน่ง index ที่ 7 ใน PHP (0-based)
            while ($loopCount <= 20 && $currentCoil !== '') {
                $loopCount++;
                $midCode = substr($currentCoil, 7, 3);
                if ($midCode === '-M-' || $midCode === '-S-' || $midCode === '-R-') {
                    $stmtCoilRef->execute([':coil_no' => $currentCoil]);
                    $refRow = $stmtCoilRef->fetch(PDO::FETCH_ASSOC);
                    if ($refRow && trim($refRow['PRODUCT_REFERENCE'] ?? '') !== '') {
                        $currentCoil = trim($refRow['PRODUCT_REFERENCE']);
                    } else {
                        break;
                    }
                } else {
                    break;
                }
            }
            $customerPartNo = $currentCoil;
        }

        $items[] = [
            'no'               => $index + 1,
            'product_no'       => $productNo,
            'invoice_item'     => $invItem,
            'customer_part_no' => $customerPartNo,
            'po_no'            => trim($r['INV3_PONO'] ?? ''),
            'po_item'          => trim($r['INV3_POITEM'] ?? ''),
            'alloy'            => $alloy,
            'temper'           => trim($r['TEMPER'] ?? ''),
            'thickness'        => floatval($r['IN3U_THICKNESS'] ?? 0),
            'width'            => floatval($r['IN3U_WIDTH'] ?? 0),
            'length'           => floatval($r['IN3U_LENGTH'] ?? 0),
            'actual_width'     => $actualWidth,
            'dim_width'        => floatval($r['IN3U_DIMENSIONWIDTH'] ?? 0),
            'dim_length'       => floatval($r['IN3U_DIMENSIONLENGTH'] ?? 0),
            'dim_high'         => floatval($r['IN3U_DIMENSIONHIGH'] ?? 0),
            'uom_dimension'    => trim($r['IN3U_UOMDIMENSION'] ?? ''),
            'net_piece'        => floatval($r['IN3U_NETPIECE'] ?? 0),
            'net_weight'       => floatval($r['IN3U_NETWEIGHT'] ?? 0),
            'gross_weight'     => floatval($r['IN3U_GROSSWEIGHT'] ?? 0),
            'uom_weight'       => trim($r['IN3U_UOMWEIGHT'] ?? ''),
            'cubic_meter'      => $cubicMeter,
            'order_category'   => $orderCategory
        ];
    }

    echo json_encode([
        'status' => 'success',
        'header' => [
            'invoice_no'   => $code,
            'invoice_date' => $formattedDate,
            'customer_id'  => $customerId,
            'consignee'    => $consignee
        ],
        'items' => $items
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
}