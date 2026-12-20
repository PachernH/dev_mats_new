<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php'; // ใช้ตัวแปร $conn (PDO dblib)

$code       = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';
$formCode   = isset($_GET['form_code']) ? strtoupper(trim($_GET['form_code'])) : 'PKLTFORM1';
$specialInv = isset($_GET['special_invoice']) ? strtoupper(trim($_GET['special_invoice'])) : '';

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุเลขที่เอกสาร']);
    exit;
}

// แมป Form Code ไปยัง Mode การดึงข้อมูลตาม VB6
$selectByMap = [
    'PKLTFORM1'  => 'INVOICE',
    'PKLTFORM2'  => 'CONTAINER',
    'PKLTFORM3'  => 'MAB',
    'PKLTFORM4'  => 'REFERENCE',
    'PKLTFORM5'  => 'MAB',
    'PKLTFORM6'  => 'MAB',
    'PKLTFORM7'  => 'INVOICE',
    'PKLTFORM8'  => 'POMAL',
    'PKLTFORM9'  => 'POMAL-MAB',
    'PKLTFORM10' => 'INVOICE'
];
$selectBy = $selectByMap[$formCode] ?? 'INVOICE';

try {
    // 1. สร้าง SQL Query หลักตาม Mode ให้ตรงกับ mc1 (VB6)
    if ($selectBy === 'INVOICE' || $selectBy === 'CONTAINER') {
        $whereField = ($selectBy === 'CONTAINER') ? 'C.CONTAINER_NO = :code' : 'A.INVOICE_NO = :code';
        $sql = "
            SELECT 
                A.INVOICE_NO, A.INVOICE_DATE, A.CSTMSPPL_ID, A.BOOK_NO, A.LETTER_CREDIT,
                A.INV1_SHIPPINGMARK, A.INV1_SHIPPINGMARK1, A.INV1_SHIPPINGMARK2, A.INV1_SHIPPINGMARK3,
                A.INV1_SHIPPINGMARK4, A.INV1_SHIPPINGMARK5, A.INV1_SHIPPINGMARK6, A.INV1_SHIPPINGMARK7,
                A.INV1_REMARK1, A.INV1_REMARK2, A.INV1_REMARK3, A.INV1_REMARK4,
                A.INV1_REMARK5, A.INV1_REMARK6, A.INV1_REMARK7,
                B.INV2_PONO, B.INV2_POITEM, B.INV2_CUSTOMERPARTNO,
                B.INV2_ENDCUSTOMERNAME, B.INV2_ENDCUSTOMERPO, B.INV2_PLACEDESTINATION, B.INV2_SKIDNO,
                C.PRODUCT_NO, C.COIL_NO, C.PRODUCT_ID, C.INVOICE_ITEM, C.SKID_NO, C.CONTAINER_NO,
                C.SALEORDER_NO, C.ALLOY, C.TEMPER,
                C.IN3U_THICKNESS, C.IN3U_WIDTH, C.IN3U_LENGTH, C.IN3U_UOMDIMENSION,
                C.IN3U_DIMENSIONWIDTH, C.IN3U_DIMENSIONLENGTH, C.IN3U_DIMENSIONHIGH,
                C.IN3U_NETPIECE, C.IN3U_NETWEIGHT, C.IN3U_GROSSWEIGHT, C.IN3U_UOMWEIGHT,
                C.INV3_PACKAGE, C.INV3_DIMENSIONWIDTH, C.INV3_DIMENSIONLENGTH, C.INV3_DIMENSIONHIGH,
                C.INV3_UOM, C.INV3_MATERIALIN,
                '' AS SEAL_NO,
                M.CSTMSPPL_BRANCH, M.CSTMSPPL_TAXID,
                M.CONSIGNEE_COMPANY, M.CONSIGNEE_ADDRESS1, M.CONSIGNEE_ADDRESS2, M.CONSIGNEE_ADDRESS3,
                M.CONSIGNEE_TELEPHONE, M.CONSIGNEE_FAX,
                M.NOTIFY_COMPANY, M.NOTIFY_ADDRESS1, M.NOTIFY_ADDRESS2, M.NOTIFY_ADDRESS3,
                M.NOTIFY_TELEPHONE, M.NOTIFY_FAX,
                BS.BSH1_SHIPPINGMARK, BS.BSH1_SHIPPINGMARK1, BS.BSH1_SHIPPINGMARK2, BS.BSH1_SHIPPINGMARK3,
                BS.BSH1_SHIPPINGMARK4, BS.BSH1_SHIPPINGMARK5, BS.BSH1_SHIPPINGMARK6, BS.BSH1_SHIPPINGMARK7,
                SO.CTM1_SCRAPWIRE
            FROM INVCPRCS1 AS A
            INNER JOIN INVCPRCS2 AS B ON A.INVOICE_NO = B.INVOICE_NO
            INNER JOIN INVCPRCS3 AS C ON B.INVOICE_NO = C.INVOICE_NO AND B.INVOICE_ITEM = C.INVOICE_ITEM
            LEFT JOIN CSSPMSTR1 AS M  ON A.CSTMSPPL_ID = M.CSTMSPPL_ID
            LEFT JOIN BOOKSHIP1 AS BS ON A.BOOK_NO = BS.BOOK_NO
            LEFT JOIN CSTMORDR1 AS SO ON C.SALEORDER_NO = SO.SALEORDER_NO
            WHERE {$whereField}
            ORDER BY B.INVOICE_ITEM ASC, C.SKID_NO ASC
        ";
    } else {
        // Mode: MAB, REFERENCE, POMAL, POMAL-MAB
        $sql = "
            SELECT 
                C.INVOICE_NO, C.INVOICE_ITEM, C.SALEORDER_NO, A.INVOICE_DATE, A.CSTMSPPL_ID, A.BOOK_NO, A.LETTER_CREDIT,
                A.INV1_SHIPPINGMARK, A.INV1_SHIPPINGMARK1, A.INV1_SHIPPINGMARK2, A.INV1_SHIPPINGMARK3,
                A.INV1_SHIPPINGMARK4, A.INV1_SHIPPINGMARK5, A.INV1_SHIPPINGMARK6, A.INV1_SHIPPINGMARK7,
                A.INV1_REMARK1, A.INV1_REMARK2, A.INV1_REMARK3, A.INV1_REMARK4,
                A.INV1_REMARK5, A.INV1_REMARK6, A.INV1_REMARK7,
                B.INV2_PONO, B.INV2_POITEM, B.INV2_CUSTOMERPARTNO,
                B.INV2_ENDCUSTOMERNAME, B.INV2_ENDCUSTOMERPO, B.INV2_PLACEDESTINATION, B.INV2_SKIDNO,
                C.PRODUCT_NO, C.COIL_NO, C.PRODUCT_ID, C.SKID_NO, C.CONTAINER_NO,
                C.ALLOY, C.TEMPER, C.IN3U_THICKNESS, C.IN3U_WIDTH, C.IN3U_LENGTH, C.IN3U_UOMDIMENSION,
                C.IN3U_DIMENSIONWIDTH, C.IN3U_DIMENSIONLENGTH, C.IN3U_DIMENSIONHIGH,
                C.IN3U_NETPIECE, C.IN3U_NETWEIGHT, C.IN3U_GROSSWEIGHT, C.IN3U_UOMWEIGHT,
                C.INV3_PACKAGE, C.INV3_DIMENSIONWIDTH, C.INV3_DIMENSIONLENGTH, C.INV3_DIMENSIONHIGH,
                C.INV3_UOM, C.INV3_MATERIALIN,
                BS2.SEAL_NO,
                M.CSTMSPPL_BRANCH, M.CSTMSPPL_TAXID,
                M.CONSIGNEE_COMPANY, M.CONSIGNEE_ADDRESS1, M.CONSIGNEE_ADDRESS2, M.CONSIGNEE_ADDRESS3,
                M.CONSIGNEE_TELEPHONE, M.CONSIGNEE_FAX,
                M.NOTIFY_COMPANY, M.NOTIFY_ADDRESS1, M.NOTIFY_ADDRESS2, M.NOTIFY_ADDRESS3,
                M.NOTIFY_TELEPHONE, M.NOTIFY_FAX,
                BS.BSH1_SHIPPINGMARK, BS.BSH1_SHIPPINGMARK1, BS.BSH1_SHIPPINGMARK2, BS.BSH1_SHIPPINGMARK3,
                BS.BSH1_SHIPPINGMARK4, BS.BSH1_SHIPPINGMARK5, BS.BSH1_SHIPPINGMARK6, BS.BSH1_SHIPPINGMARK7,
                SO.CTM1_SCRAPWIRE
            FROM INVCPRCS3 AS C
            LEFT JOIN BOOKSHIP2 AS BS2 ON BS2.BOOK_NO = C.BOOK_NO AND BS2.CONTAINER_NO = C.CONTAINER_NO
            LEFT JOIN INVCPRCS2 AS B   ON C.INVOICE_NO = B.INVOICE_NO AND C.INVOICE_ITEM = B.INVOICE_ITEM
            LEFT JOIN INVCPRCS1 AS A   ON A.INVOICE_NO = B.INVOICE_NO
            LEFT JOIN CSSPMSTR1 AS M   ON A.CSTMSPPL_ID = M.CSTMSPPL_ID
            LEFT JOIN BOOKSHIP1 AS BS  ON A.BOOK_NO = BS.BOOK_NO
            LEFT JOIN CSTMORDR1 AS SO  ON C.SALEORDER_NO = SO.SALEORDER_NO
            WHERE C.INVOICE_NO = :code
            ORDER BY B.INV2_ENDCUSTOMERNAME ASC, B.INV2_ENDCUSTOMERPO ASC, C.INVOICE_ITEM ASC, C.SKID_NO ASC
        ";
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute([':code' => $code]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows || count($rows) === 0) {
        $label = ($selectBy === 'CONTAINER') ? 'Container' : 'Invoice';
        echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูล Packing List สำหรับ {$label} เลขที่ {$code}"]);
        exit;
    }

    $first = $rows[0];
    $customerId = trim($first['CSTMSPPL_ID'] ?? '');

    // จัดการเลขที่ Invoice กรณีลูกค้า HAITI (เฉพาะกลุ่ม PKLTFORM2 ใน VB6: 3, 4, 5, 6, 8, 9)
    $displayInvoiceNo = trim($first['INVOICE_NO'] ?? '');
    $haitiAllowedForms = ['PKLTFORM3', 'PKLTFORM4', 'PKLTFORM5', 'PKLTFORM6', 'PKLTFORM8', 'PKLTFORM9'];
    if ($customerId === 'HAITI' && $specialInv !== '' && in_array($formCode, $haitiAllowedForms, true)) {
        $displayInvoiceNo = $specialInv;
    }

    $invDate = !empty($first['INVOICE_DATE']) ? date('F d, Y', strtotime($first['INVOICE_DATE'])) : '';

    // Shipping Mark ตาม VB6 (ไม่มี Fallback ข้ามตาราง)
    $bshMarks = array_values(array_filter([
        trim($first['BSH1_SHIPPINGMARK'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK1'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK2'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK3'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK4'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK5'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK6'] ?? ''),
        trim($first['BSH1_SHIPPINGMARK7'] ?? '')
    ], fn($v) => $v !== ''));

    $invMarks = array_values(array_filter([
        trim($first['INV1_SHIPPINGMARK'] ?? ''),
        trim($first['INV1_SHIPPINGMARK1'] ?? ''),
        trim($first['INV1_SHIPPINGMARK2'] ?? ''),
        trim($first['INV1_SHIPPINGMARK3'] ?? ''),
        trim($first['INV1_SHIPPINGMARK4'] ?? ''),
        trim($first['INV1_SHIPPINGMARK5'] ?? ''),
        trim($first['INV1_SHIPPINGMARK6'] ?? ''),
        trim($first['INV1_SHIPPINGMARK7'] ?? '')
    ], fn($v) => $v !== ''));

    $shippingMarks = ($selectBy === 'INVOICE' || $selectBy === 'CONTAINER') ? $bshMarks : $invMarks;

    $remarks = array_values(array_filter([
        trim($first['INV1_REMARK1'] ?? ''),
        trim($first['INV1_REMARK2'] ?? ''),
        trim($first['INV1_REMARK3'] ?? ''),
        trim($first['INV1_REMARK4'] ?? ''),
        trim($first['INV1_REMARK5'] ?? ''),
        trim($first['INV1_REMARK6'] ?? ''),
        trim($first['INV1_REMARK7'] ?? '')
    ], fn($v) => $v !== ''));

    // เตรียม Statement ย่อยสำหรับดึงข้อมูลเสริม (COILPROD1, CRSHINSP1, CRSHPROD1)
    $stmtCoil = $conn->prepare("SELECT PRIMARY_SMELT, SECONDARY_SMELT, COUNTRY_MELT, COUNTRY_ORIGIN FROM COILPROD1 WHERE COIL_NO = :coil");
    $stmtFlat = $conn->prepare("SELECT FLATNESS_GRADE FROM CRSHINSP1 WHERE PRODUCT_NO = :prod");
    $stmtRef  = $conn->prepare("SELECT PRODUCT_REFERENCE FROM CRSHPROD1 WHERE PRODUCT_NO = :prod");

    $items = [];
    $containerSummary = [];
    $poList = [];

    $prevEndCustPO = null;
    $currentInv2SkidNo = '';

    foreach ($rows as $r) {
        $prodNo = trim($r['PRODUCT_NO'] ?? '');
        $prodId = trim($r['PRODUCT_ID'] ?? '');
        $alloy  = trim($r['ALLOY'] ?? '');

        if ((int)($r['CTM1_SCRAPWIRE'] ?? 0) === 1) {
            $alloy = 'SW' . $alloy;
        }

        // หา Coil No. อ้างอิงเพื่อดึง Origin Remark
        $coilLookup = ($prodId === 'CO') ? $prodNo : (in_array($prodId, ['CC', 'SH', 'NC'], true) ? trim($r['COIL_NO'] ?? '') : '');
        $originRemark = '';
        if ($coilLookup !== '') {
            $stmtCoil->execute([':coil' => $coilLookup]);
            if ($cRow = $stmtCoil->fetch(PDO::FETCH_ASSOC)) {
                $oOrigin = trim($cRow['COUNTRY_ORIGIN'] ?? '');
                $oMelt   = trim($cRow['COUNTRY_MELT'] ?? '');
                $oPri    = trim($cRow['PRIMARY_SMELT'] ?? '');
                $oSec    = trim($cRow['SECONDARY_SMELT'] ?? '');
                $originRemark = "Country of origin: {$oOrigin}  Country of most recent cast: {$oMelt}  Country of largest smelt: {$oPri}  Country of second largest smelt: {$oSec}";
            }
        }

        // Product Type (เฉพาะ INVOICE / CONTAINER)
        $productType = '';
        if ($selectBy === 'INVOICE' || $selectBy === 'CONTAINER') {
            $matIn = trim($r['INV3_MATERIALIN'] ?? '');
            if ($matIn === 'BOI-MAT2') $productType = 'Green Product';
            elseif ($matIn === 'BOI-GRS1') $productType = 'GRS Product';
        }

        // Flatness Grade (เฉพาะงานแผ่น SH)
        $flatnessGrade = '';
        if ($prodId === 'SH') {
            $stmtFlat->execute([':prod' => $prodNo]);
            if ($fRow = $stmtFlat->fetch(PDO::FETCH_ASSOC)) {
                $flatnessGrade = trim($fRow['FLATNESS_GRADE'] ?? '');
            }
        }

        // Product Reference (เฉพาะ Mode REFERENCE / PKLTFORM4) - ไม่มี Fallback ตาม VB6
        $displayProdNo = $prodNo;
        if ($selectBy === 'REFERENCE') {
            $displayProdNo = '';
            $stmtRef->execute([':prod' => $prodNo]);
            if ($refRow = $stmtRef->fetch(PDO::FETCH_ASSOC)) {
                $displayProdNo = trim($refRow['PRODUCT_REFERENCE'] ?? '');
            }
        }

        // Logic INV2_SKIDNO ตาม End Customer PO
        $endCustPO = trim($r['INV2_ENDCUSTOMERPO'] ?? '');
        if ($prevEndCustPO !== $endCustPO) {
            $prevEndCustPO = $endCustPO;
            $currentInv2SkidNo = trim($r['INV2_SKIDNO'] ?? '');
        }

        // คำนวณขนาดและปริมาตร (CBM) เก็บ 4 ตำแหน่ง เพื่อให้กลุ่ม A แสดง 4 ตำแหน่ง และกลุ่ม B/C แสดง 3 ตำแหน่ง
        $thk = round((float)($r['IN3U_THICKNESS'] ?? 0), 3);
        $wid = round((float)($r['IN3U_WIDTH'] ?? 0), 3);
        $len = round((float)($r['IN3U_LENGTH'] ?? 0), 3);

        $productSize = ($len > 0)
            ? number_format($thk, 3, '.', '') . 'x' . number_format($wid, 3, '.', '') . 'x' . number_format($len, 3, '.', '')
            : number_format($thk, 3, '.', '') . 'x' . number_format($wid, 3, '.', '');

        $dimW = (float)($r['INV3_DIMENSIONWIDTH'] ?? 0);
        $dimL = (float)($r['INV3_DIMENSIONLENGTH'] ?? 0);
        $dimH = (float)($r['INV3_DIMENSIONHIGH'] ?? 0);
        $cubicMeter = round(($dimW * $dimL * $dimH) / 1000000000, 4);

        $uDimW = (int)round((float)($r['IN3U_DIMENSIONWIDTH'] ?? 0));
        $uDimL = (int)round((float)($r['IN3U_DIMENSIONLENGTH'] ?? 0));
        $uDimH = (int)round((float)($r['IN3U_DIMENSIONHIGH'] ?? 0));
        $packageDimension = "{$uDimW} X {$uDimL} X {$uDimH}";
        $uomDimensionText = "(W x L x H - " . trim($r['IN3U_UOMDIMENSION'] ?? '') . ")";

        $pkgCount = (float)($r['INV3_PACKAGE'] ?? 0);
        $grossWt  = (float)($r['IN3U_GROSSWEIGHT'] ?? 0);
        $netWt    = (float)($r['IN3U_NETWEIGHT'] ?? 0);
        $netPiece = (float)($r['IN3U_NETPIECE'] ?? 0);
        $contNo   = trim($r['CONTAINER_NO'] ?? '');
        $sealNo   = trim($r['SEAL_NO'] ?? '');
        $poNo     = trim($r['INV2_PONO'] ?? '');

        if ($poNo !== '' && !in_array($poNo, $poList, true)) {
            $poList[] = $poNo;
        }

        // สะสมยอดสรุปราย Container
        $contKey = ($contNo !== '') ? $contNo : 'NO_CONTAINER';
        if (!isset($containerSummary[$contKey])) {
            $containerSummary[$contKey] = [
                'container_no' => $contNo,
                'seal_no'      => $sealNo,
                'packages'     => 0,
                'gross_weight' => 0,
                'net_weight'   => 0,
                'net_piece'    => 0,
                'cubic_meter'  => 0
            ];
        }
        $containerSummary[$contKey]['packages']     += $pkgCount;
        $containerSummary[$contKey]['gross_weight'] += $grossWt;
        $containerSummary[$contKey]['net_weight']   += $netWt;
        $containerSummary[$contKey]['net_piece']    += $netPiece;
        $containerSummary[$contKey]['cubic_meter']  = round($containerSummary[$contKey]['cubic_meter'] + $cubicMeter, 4);

        $items[] = [
            'invoice_item'         => trim($r['INVOICE_ITEM'] ?? ''),
            'skid_no'              => trim($r['SKID_NO'] ?? ''),
            'inv2_skid_no'         => $currentInv2SkidNo,
            'product_no'           => $displayProdNo,
            'product_id'           => $prodId,
            'alloy'                => $alloy,
            'temper'               => trim($r['TEMPER'] ?? ''),
            'thickness'            => $thk,
            'width'                => $wid,
            'length'               => $len,
            'product_size'         => $productSize,
            'flatness_grade'       => $flatnessGrade,
            'package_dimension'    => $packageDimension,
            'uom_dimension'        => trim($r['IN3U_UOMDIMENSION'] ?? ''),
            'uom_dimension_label'  => $uomDimensionText,
            'uom_weight'           => trim($r['IN3U_UOMWEIGHT'] ?? 'kg.'),
            'package_uom'          => trim($r['INV3_UOM'] ?? ''),
            'packages'             => $pkgCount,
            'gross_weight'         => $grossWt,
            'net_weight'           => $netWt,
            'net_piece'            => $netPiece,
            'cubic_meter'          => $cubicMeter,
            'container_no'         => $contNo,
            'seal_no'              => $sealNo,
            'po_no'                => $poNo,
            'po_item'              => trim($r['INV2_POITEM'] ?? ''),
            'customer_part_no'     => trim($r['INV2_CUSTOMERPARTNO'] ?? ''),
            'end_customer_name'    => trim($r['INV2_ENDCUSTOMERNAME'] ?? ''),
            'end_customer_po'      => $endCustPO,
            'place_destination'    => trim($r['INV2_PLACEDESTINATION'] ?? ''),
            'product_type'         => $productType,
            'origin_remark'        => $originRemark
        ];
    }

    echo json_encode([
        'status' => 'success',
        'select_by' => $selectBy,
        'header' => [
            'invoice_no'      => $displayInvoiceNo,
            'internal_no'     => trim($first['INVOICE_NO'] ?? ''),
            'special_invoice' => $specialInv,
            'invoice_date'    => $invDate,
            'customer_id'     => $customerId,
            'branch'          => trim($first['CSTMSPPL_BRANCH'] ?? ''),
            'tax_id'          => trim($first['CSTMSPPL_TAXID'] ?? ''),
            'lc_no'           => trim($first['LETTER_CREDIT'] ?? ''),
            'consignee' => [
                'company'  => trim($first['CONSIGNEE_COMPANY'] ?? ''),
                'address1' => trim($first['CONSIGNEE_ADDRESS1'] ?? ''),
                'address2' => trim($first['CONSIGNEE_ADDRESS2'] ?? ''),
                'address3' => trim($first['CONSIGNEE_ADDRESS3'] ?? ''),
                'tel'      => trim($first['CONSIGNEE_TELEPHONE'] ?? ''),
                'fax'      => trim($first['CONSIGNEE_FAX'] ?? '')
            ],
            'notify' => [
                'company'  => trim($first['NOTIFY_COMPANY'] ?? ''),
                'address1' => trim($first['NOTIFY_ADDRESS1'] ?? ''),
                'address2' => trim($first['NOTIFY_ADDRESS2'] ?? ''),
                'address3' => trim($first['NOTIFY_ADDRESS3'] ?? ''),
                'tel'      => trim($first['NOTIFY_TELEPHONE'] ?? ''),
                'fax'      => trim($first['NOTIFY_FAX'] ?? '')
            ],
            'shipping_marks' => $shippingMarks,
            'remarks'        => $remarks,
            'po_list'        => $poList
        ],
        'items' => $items,
        'container_summary' => array_values($containerSummary)
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>