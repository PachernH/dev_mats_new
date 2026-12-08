<?php
session_start();
if (!isset($_SESSION['ID'])) {
    exit('Unauthorized');
}

include 'dbcon_mats-new.php';

$reportType = isset($_GET['report_type']) ? trim($_GET['report_type']) : 'SCHEDULE_DATE';
$dateFrom   = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : date('Y-m-d');
$dateTo     = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $_GET['date_to'] : date('Y-m-d', strtotime('+1 day'));
$soFrom     = isset($_GET['so_from']) && trim($_GET['so_from']) !== '' ? strtoupper(trim($_GET['so_from'])) : '0';
$soTo       = isset($_GET['so_to']) && trim($_GET['so_to']) !== '' ? strtoupper(trim($_GET['so_to'])) : 'Z';
$poNo       = isset($_GET['po_no']) && trim($_GET['po_no']) !== '' ? strtoupper(trim($_GET['po_no'])) : 'ALL';
$custId     = isset($_GET['cust_id']) ? trim($_GET['cust_id']) : 'ALL';
$prodId     = isset($_GET['prod_id']) ? trim($_GET['prod_id']) : 'ALL';
$statusId   = isset($_GET['status_id']) ? trim($_GET['status_id']) : 'ALL';

$fileMap = [
    'SCHEDULE_DATE'   => 'Customer_Order_By_Schedule_Date',
    'PO_DATE'         => 'Customer_Order_By_PO_Date',
    'PASS_DUE'        => 'Order_Pass_Due_Report',
    'PRODUCT_OVERRUN' => 'Customer_Order_Product_Overrun',
    'NEW_OVERRUN'     => 'New_Order_Product_Overrun',
];
$fileName = ($fileMap[$reportType] ?? 'Report') . '_' . date('Ymd_His') . '.xls';

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$fileName\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM

function exDate($val) {
    if (empty($val)) return '';
    $ts = strtotime($val);
    if (!$ts || date('Y', $ts) <= 1999) return '';
    return date('m/d/Y', $ts);
}
function exWeek($conn, $dateStr, &$cache) {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    if (!$ts || date('Y', $ts) <= 1999) return '';
    $k = date('Y-m-d', $ts);
    if (isset($cache[$k])) return $cache[$k];
    $st = $conn->prepare("SELECT TOP 1 WEEK_NO FROM dbo.WKWKMSTR1 WHERE WORK_FROM <= :d1 AND WORK_TO >= :d2");
    $st->execute([':d1' => $k.' 00:00:00', ':d2' => $k.' 00:00:00']);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $cache[$k] = $row ? trim($row['WEEK_NO']) : '';
}

$weekCache = [];
$todayTs = strtotime(date('Y-m-d'));
?>
<html>
<head><meta charset="UTF-8"></head>
<body>
<?php
if ($reportType === 'SCHEDULE_DATE' || $reportType === 'PO_DATE') {
    $dateCol  = ($reportType === 'SCHEDULE_DATE') ? 'B.CONFIRM_DATE' : 'B.CTM2_PODATE';
    $orderCol = ($reportType === 'SCHEDULE_DATE') ? 'B.CONFIRM_DATE ASC, A.SALEORDER_NO ASC, B.SALEORDER_ITEM ASC' : 'B.CTM2_PODATE ASC, A.SALEORDER_NO ASC, B.SALEORDER_ITEM ASC';

    $sql = "SELECT A.SALEORDER_NO, A.SALEORDER_DATE, A.CSTMSPPL_ID, A.CURRENCY_ID,
                B.SALEORDER_ITEM, B.CTM2_STATUS, B.CTM2_PONO, B.CTM2_PODATE, B.PRODUCT_ID, B.CTM2_CUSTOMERPARTNO,
                B.REQUEST_DATE, B.CONFIRM_DATE, B.ALLOY, B.TEMPER, B.SURFACE_GRADE, B.METALLURGICAL_GRADE,
                B.THICKNESS, B.WIDTH, B.LENGTH, B.CTM2_UOMDIMENSION, B.CTM2_REJECTWEIGHT, B.CTM2_REPLACEWEIGHT,
                B.CTM2_ORDERWEIGHT, B.CTM2_ORDERPIECE, B.CTM2_RELEASEWEIGHT, B.CTM2_RELEASEPIECE,
                B.CTM2_PRODUCEWEIGHT, B.CTM2_PRODUCEPIECE, B.CTM2_COLDMILLWEIGHT, B.CTM2_COLDMILLPIECE,
                B.CTM2_BATCHANNEALWEIGHT, B.CTM2_BATCHANNEALPIECE, B.CTM2_TRANSFERWEIGHT, B.CTM2_TRANSFERPIECE,
                B.CTM2_STRETCHERWEIGHT, B.CTM2_STRETCHERPIECE, B.CTM2_SHEARWEIGHT, B.CTM2_SHEARPIECE,
                B.CTM2_CUTSHEETWEIGHT, B.CTM2_CUTSHEETPIECE, B.CTM2_PUNCHWEIGHT, B.CTM2_PUNCHPIECE,
                B.CTM2_ANNEALWEIGHT, B.CTM2_ANNEALPIECE, B.CTM2_SORTWEIGHT, B.CTM2_SORTPIECE,
                B.CTM2_PACKWEIGHT, B.CTM2_PACKPIECE, B.CTM2_STOCKWEIGHT, B.CTM2_STOCKPIECE,
                B.CTM2_INVOICEWEIGHT, B.CTM2_INVOICEPIECE, B.CTM2_PROVISIONALPRICE, B.CTM2_ACTUALPRICE, B.CTM2_UOMWEIGHT,
                BTCH.NEW_BA_WEIGHT, BTCH.NEW_BA_PIECE
            FROM dbo.CSTMORDR1 A
            LEFT JOIN dbo.CSTMORDR2 B ON A.SALEORDER_NO = B.SALEORDER_NO
            OUTER APPLY (
                SELECT SUM(ISNULL(B1.BTCH_ACCEPTWEIGHT,0)) AS NEW_BA_WEIGHT, SUM(ISNULL(B1.BTCH_ACCEPTPIECE,0)) AS NEW_BA_PIECE
                FROM dbo.BTCHPROD0 B0 INNER JOIN dbo.BTCHPROD1 B1 ON B0.BTCH_NO = B1.BTCH_NO AND B0.PRODUCT_NO = B1.PRODUCT_NO
                WHERE B0.SALEORDER_NO = B.SALEORDER_NO AND B0.SALEORDER_ITEM = B.SALEORDER_ITEM AND B0.BTCH_STATUS = 'OT'
            ) BTCH
            WHERE ($dateCol BETWEEN :d_from AND :d_to) AND (A.SALEORDER_NO BETWEEN :so_from AND :so_to)";
    $params = [':d_from' => $dateFrom.' 00:00:00', ':d_to' => $dateTo.' 23:59:59', ':so_from' => $soFrom, ':so_to' => $soTo];
    if ($poNo !== 'ALL') { $sql .= " AND B.CTM2_PONO = :po"; $params[':po'] = $poNo; }
    if ($custId !== 'ALL') { $sql .= " AND A.CSTMSPPL_ID = :cu"; $params[':cu'] = $custId; }
    if ($prodId !== 'ALL') { $sql .= " AND B.PRODUCT_ID = :pr"; $params[':pr'] = $prodId; }
    if ($statusId !== 'ALL') { $sql .= " AND B.CTM2_STATUS = :st"; $params[':st'] = $statusId; }
    $sql .= " ORDER BY $orderCol";
    $stmt = $conn->prepare($sql); $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<table border="1"><thead><tr style="background:#e2e8f0;font-weight:bold;">
        <th>NO</th><th>SALEORDER_NO</th><th>ITEM</th><th>STATUS</th><th>CUSTOMER</th><th>PO_NO</th><th>CUSTOMER_PART_NO</th>
        <th>SC_DATE</th><th>PO_DATE</th><th>REQ_DATE</th><th>ETD</th><th>PRODUCT_ID</th><th>ALLOY</th><th>TEMPER</th><th>SG</th><th>MG</th>
        <th>THICKNESS</th><th>WIDTH</th><th>LENGTH</th><th>UOM_DIM</th><th>CURRENCY</th><th>PROV_PRICE</th><th>ACT_PRICE</th>
        <th>ORDER_WT</th><th>REJECT_WT</th><th>REPLACE_WT</th><th>UOM_WT</th>
        <th>RELEASE_WT</th><th>RELEASE_PC</th><th>PRODUCE_WT</th><th>PRODUCE_PC</th><th>COLDMILL_WT</th><th>COLDMILL_PC</th>
        <th>BATCH_ANNEAL_WT</th><th>BATCH_ANNEAL_PC</th><th>TRANSFER_WT</th><th>TRANSFER_PC</th><th>STRETCHER_WT</th><th>STRETCHER_PC</th>
        <th>CUTSHEET_WT</th><th>CUTSHEET_PC</th><th>SHEAR_WT</th><th>SHEAR_PC</th><th>PUNCH_WT</th><th>PUNCH_PC</th>
        <th>ANNEAL_WT</th><th>ANNEAL_PC</th><th>SORT_WT</th><th>SORT_PC</th><th>PACK_WT</th><th>PACK_PC</th>
        <th>STOCK_WT</th><th>STOCK_PC</th><th>INVOICE_WT</th><th>INVOICE_PC</th><th>BALANCE_ORDER_WT</th><th>BALANCE_STOCK_WT</th>
    </tr></thead><tbody>';

    foreach ($rows as $i => $r) {
        $baW = ($r['NEW_BA_WEIGHT'] !== null) ? (float)$r['NEW_BA_WEIGHT'] : (float)$r['CTM2_BATCHANNEALWEIGHT'];
        $baP = ($r['NEW_BA_PIECE'] !== null) ? (float)$r['NEW_BA_PIECE'] : (float)$r['CTM2_BATCHANNEALPIECE'];
        $balOrd = (float)$r['CTM2_ORDERWEIGHT'] - (float)$r['CTM2_INVOICEWEIGHT'];
        $balStk = (float)$r['CTM2_STOCKWEIGHT'] - (float)$r['CTM2_INVOICEWEIGHT'];
        echo '<tr>
            <td>'.($i+1).'</td><td>'.$r['SALEORDER_NO'].'</td><td>'.$r['SALEORDER_ITEM'].'</td><td>'.$r['CTM2_STATUS'].'</td>
            <td>'.$r['CSTMSPPL_ID'].'</td><td style="mso-number-format:\'\@\';">'.$r['CTM2_PONO'].'</td><td>'.$r['CTM2_CUSTOMERPARTNO'].'</td>
            <td>'.exDate($r['CONFIRM_DATE']).'</td><td>'.exDate($r['CTM2_PODATE']).'</td><td>'.exDate($r['REQUEST_DATE']).'</td><td>'.exDate($r['CONFIRM_DATE']).'</td>
            <td>'.$r['PRODUCT_ID'].'</td><td>'.$r['ALLOY'].'</td><td>'.$r['TEMPER'].'</td><td>'.$r['SURFACE_GRADE'].'</td><td>'.$r['METALLURGICAL_GRADE'].'</td>
            <td>'.$r['THICKNESS'].'</td><td>'.$r['WIDTH'].'</td><td>'.$r['LENGTH'].'</td><td>'.$r['CTM2_UOMDIMENSION'].'</td>
            <td>'.$r['CURRENCY_ID'].'</td><td>'.$r['CTM2_PROVISIONALPRICE'].'</td><td>'.$r['CTM2_ACTUALPRICE'].'</td>
            <td>'.$r['CTM2_ORDERWEIGHT'].'</td><td>'.$r['CTM2_REJECTWEIGHT'].'</td><td>'.$r['CTM2_REPLACEWEIGHT'].'</td><td>'.$r['CTM2_UOMWEIGHT'].'</td>
            <td>'.$r['CTM2_RELEASEWEIGHT'].'</td><td>'.$r['CTM2_RELEASEPIECE'].'</td><td>'.$r['CTM2_PRODUCEWEIGHT'].'</td><td>'.$r['CTM2_PRODUCEPIECE'].'</td>
            <td>'.$r['CTM2_COLDMILLWEIGHT'].'</td><td>'.$r['CTM2_COLDMILLPIECE'].'</td><td>'.$baW.'</td><td>'.$baP.'</td>
            <td>'.$r['CTM2_TRANSFERWEIGHT'].'</td><td>'.$r['CTM2_TRANSFERPIECE'].'</td><td>'.$r['CTM2_STRETCHERWEIGHT'].'</td><td>'.$r['CTM2_STRETCHERPIECE'].'</td>
            <td>'.$r['CTM2_CUTSHEETWEIGHT'].'</td><td>'.$r['CTM2_CUTSHEETPIECE'].'</td><td>'.$r['CTM2_SHEARWEIGHT'].'</td><td>'.$r['CTM2_SHEARPIECE'].'</td>
            <td>'.$r['CTM2_PUNCHWEIGHT'].'</td><td>'.$r['CTM2_PUNCHPIECE'].'</td><td>'.$r['CTM2_ANNEALWEIGHT'].'</td><td>'.$r['CTM2_ANNEALPIECE'].'</td>
            <td>'.$r['CTM2_SORTWEIGHT'].'</td><td>'.$r['CTM2_SORTPIECE'].'</td><td>'.$r['CTM2_PACKWEIGHT'].'</td><td>'.$r['CTM2_PACKPIECE'].'</td>
            <td>'.$r['CTM2_STOCKWEIGHT'].'</td><td>'.$r['CTM2_STOCKPIECE'].'</td><td>'.$r['CTM2_INVOICEWEIGHT'].'</td><td>'.$r['CTM2_INVOICEPIECE'].'</td>
            <td>'.$balOrd.'</td><td>'.$balStk.'</td>
        </tr>';
    }
    echo '</tbody></table>';

} elseif ($reportType === 'PASS_DUE') {
    $sql = "SELECT SALEORDER_NO, SALEORDER_ITEM, CSTMSPPL_ID, CTM2_PONO, REQUEST_DATE, COIL_FROM, PRODUCT_ID, ALLOY,
                TEMPER, SURFACE_GRADE, METALLURGICAL_GRADE, THICKNESS, WIDTH, LENGTH, CTM2_MINTOLERANCE,
                CTM2_ORDERWEIGHT, CTM2_INVOICEWEIGHT, CTM2_STATUS,
                (ISNULL(CTM2_ORDERWEIGHT,0) - ISNULL(CTM2_ORDERWEIGHT,0) * ISNULL(CTM2_MINTOLERANCE,0) / 100.0) AS MIN_ORDERWEIGHT,
                (ISNULL(CTM2_ORDERWEIGHT,0) - ISNULL(CTM2_INVOICEWEIGHT,0)) AS ORDER_BALANCEWEIGHT,
                DATEDIFF(day, REQUEST_DATE, GETDATE()) AS AGING_DAY
            FROM dbo.CSTMORDR2
            WHERE (ORDER_CATEGORY = 'ORDR' OR ORDER_CATEGORY = 'ORD1') AND PRODUCT_ID <> 'WR'
              AND (SALEORDER_NO BETWEEN 'SO-23-0001' AND 'SO-30-9999') AND REQUEST_DATE < :today AND CTM2_STATUS = 'OP'
              AND (ISNULL(CTM2_ORDERWEIGHT,0) - ISNULL(CTM2_ORDERWEIGHT,0) * ISNULL(CTM2_MINTOLERANCE,0) / 100.0 - ISNULL(CTM2_INVOICEWEIGHT,0) > 0)";
    $params = [':today' => date('Y-m-d').' 00:00:00'];
    if ($poNo !== 'ALL') { $sql .= " AND CTM2_PONO = :po"; $params[':po'] = $poNo; }
    if ($custId !== 'ALL') { $sql .= " AND CSTMSPPL_ID = :cu"; $params[':cu'] = $custId; }
    if ($prodId !== 'ALL') { $sql .= " AND PRODUCT_ID = :pr"; $params[':pr'] = $prodId; }
    $sql .= " ORDER BY CSTMSPPL_ID ASC, REQUEST_DATE ASC, SALEORDER_NO ASC, SALEORDER_ITEM ASC";
    $stmt = $conn->prepare($sql); $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<table border="1"><thead><tr style="background:#e2e8f0;font-weight:bold;">
        <th>ITEM</th><th>CUSTOMER</th><th>SALEORDER NO</th><th>STATUS</th><th>PO NO.</th><th>REQUEST DATE</th>
        <th>AGING DAY</th><th>COIL FROM</th><th>PROD.</th><th>ALLOY</th><th>TEMPER</th><th>SG</th><th>MG</th>
        <th>THICK</th><th>WIDTH</th><th>LENGTH</th><th>MIN TOLERANCE</th><th>MIN ORDER WEIGHT</th>
        <th>ORDER WEIGHT</th><th>SHIP WEIGHT</th><th>BALANCE WEIGHT</th>
    </tr></thead><tbody>';
    foreach ($rows as $i => $r) {
        echo '<tr>
            <td>'.($i+1).'</td><td>'.$r['CSTMSPPL_ID'].'</td><td>'.$r['SALEORDER_NO'].' - '.$r['SALEORDER_ITEM'].'</td>
            <td>'.$r['CTM2_STATUS'].'</td><td style="mso-number-format:\'\@\';">'.$r['CTM2_PONO'].'</td><td>'.exDate($r['REQUEST_DATE']).'</td>
            <td>'.$r['AGING_DAY'].'</td><td>'.$r['COIL_FROM'].'</td><td>'.$r['PRODUCT_ID'].'</td><td>'.$r['ALLOY'].'</td>
            <td>'.$r['TEMPER'].'</td><td>'.$r['SURFACE_GRADE'].'</td><td>'.$r['METALLURGICAL_GRADE'].'</td>
            <td>'.$r['THICKNESS'].'</td><td>'.$r['WIDTH'].'</td><td>'.$r['LENGTH'].'</td><td>'.$r['CTM2_MINTOLERANCE'].'</td>
            <td>'.$r['MIN_ORDERWEIGHT'].'</td><td>'.$r['CTM2_ORDERWEIGHT'].'</td><td>'.$r['CTM2_INVOICEWEIGHT'].'</td><td>'.$r['ORDER_BALANCEWEIGHT'].'</td>
        </tr>';
    }
    echo '</tbody></table>';

} else {
    // PRODUCT_OVERRUN หรือ NEW_OVERRUN (Export แบบ Flat Table ครบทุกคอลัมน์สำหรับนำไป Pivot / Filter ใน Excel)
    $sqlPool = "SELECT O2.SALEORDER_NO, O2.SALEORDER_ITEM, O2.ORDER_CATEGORY, O2.CSTMSPPL_ID, O2.CTM2_PONO,
                    O2.CTM2_POITEM, O2.CTM2_CUSTOMERPARTNO, O2.CTM2_ENDCUSTOMERNAME, O2.CTM2_ENDCUSTOMERPO,
                    O2.CTM2_PODATE, O2.REQUEST_DATE, O2.CONFIRM_DATE, O2.CTM2_MINTOLERANCE, O2.CTM2_RELEASEWEIGHT,
                    O2.CTM2_ORDERWEIGHT, O2.CTM2_PRODUCEWEIGHT, O2.CTM2_STOCKWEIGHT, O2.CTM2_INVOICEWEIGHT,
                    O2.CTM2_STATUS, CR.JOB_ORDER, CR.PRODUCT_NO, CR.COIL_NO, O2.COIL_FROM, CR.MATERIAL_IN,
                    CR.PRODUCT_ID, CR.PRODUCT_MODEL, CR.ALLOY, CR.TEMPER, CR.GRADE, CR.SURFACE_GRADE,
                    CR.METALLURGICAL_GRADE, CR.T5_TEMPERATURE, CR.FLATNESS_GRADE, CR.PAPER_INTERLEAVE, CR.THICKNESS,
                    CR.WIDTH, CR.LENGTH, CR.CRSH_ACTUALWEIGHT, CR.CRSH_ACTUALPIECE, PK.PACK_NETWEIGHT,
                    PK.PACK_NETPIECE, CR.CRSH_DIMENSIONWIDTH, CR.CRSH_DIMENSIONLENGTH, CR.CRSH_DIMENSIONHIGH,
                    CR.CRSH_ENDDATE, CR.CRSH_STATUS, PK.PACK_DATE
                FROM dbo.PACKPROD1 PK
                RIGHT OUTER JOIN dbo.CRSHPROD1 CR ON PK.PRODUCT_NO = CR.PRODUCT_NO
                RIGHT OUTER JOIN dbo.CSTMORDR2 O2 ON CR.SALEORDER_NO = O2.SALEORDER_NO AND CR.SALEORDER_ITEM = O2.SALEORDER_ITEM
                WHERE (
                    (O2.CTM2_STATUS = 'CP' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS')) OR
                    (O2.CTM2_STATUS = 'HL' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS')) OR
                    (O2.ORDER_CATEGORY = 'DSTK' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS'))
                ) AND CR.PRODUCT_ID <> 'WR'";
    $params = [];
    if ($reportType === 'PRODUCT_OVERRUN') {
        if ($poNo !== 'ALL') { $sqlPool .= " AND O2.CTM2_PONO = :po"; $params[':po'] = $poNo; }
        if ($custId !== 'ALL') { $sqlPool .= " AND O2.CSTMSPPL_ID = :cu"; $params[':cu'] = $custId; }
    }
    $sqlPool .= " ORDER BY O2.CSTMSPPL_ID ASC, O2.ORDER_CATEGORY ASC, O2.SALEORDER_NO ASC, O2.SALEORDER_ITEM ASC";
    $stmt = $conn->prepare($sqlPool); $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<table border="1"><thead><tr style="background:#e2e8f0;font-weight:bold;">
        <th>NO</th><th>SALEORDER_NO</th><th>ITEM</th><th>CATEGORY</th><th>CUSTOMER</th><th>PO_NO</th><th>JOB_ORDER</th>
        <th>CUST_PART_NO</th><th>END_CUST_NAME</th><th>END_CUST_PO</th><th>PO_DATE</th><th>REQ_DATE</th><th>CON_DATE</th>
        <th>MIN_TLR</th><th>ORDER_WT</th><th>RELEASE_WT</th><th>PRODUCE_WT</th><th>STOCK_WT</th><th>INVOICE_WT</th><th>STATUS</th>
        <th>PRODUCT_NO</th><th>COIL_NO</th><th>COIL_FROM</th><th>MATERIAL_IN</th><th>PROD_ID</th><th>MODEL</th>
        <th>ALLOY</th><th>TEMPER</th><th>GRADE</th><th>SG</th><th>MG</th><th>THICK</th><th>WIDTH</th><th>LENGTH</th>
        <th>PROD_DATE</th><th>PROD_WEEK</th><th>PACK_DATE</th><th>PACK_WEEK</th><th>NET_WEIGHT</th><th>NET_PIECE</th>
        <th>DIM_W_MM</th><th>DIM_L_MM</th><th>DIM_H_MM</th><th>CUBIC_M</th><th>PROD_STATUS</th>
    </tr></thead><tbody>';
    foreach ($rows as $i => $r) {
        $st = trim((string)$r['CRSH_STATUS']);
        $netW = ($st === 'OP' || $st === 'AC') ? $r['CRSH_ACTUALWEIGHT'] : $r['PACK_NETWEIGHT'];
        $netP = ($st === 'OP' || $st === 'AC') ? $r['CRSH_ACTUALPIECE']  : $r['PACK_NETPIECE'];
        $cubic = round(((float)$r['CRSH_DIMENSIONWIDTH'] * (float)$r['CRSH_DIMENSIONLENGTH'] * (float)$r['CRSH_DIMENSIONHIGH']) / 1000000000.0, 2);
        echo '<tr>
            <td>'.($i+1).'</td><td>'.$r['SALEORDER_NO'].'</td><td>'.$r['SALEORDER_ITEM'].'</td><td>'.$r['ORDER_CATEGORY'].'</td>
            <td>'.$r['CSTMSPPL_ID'].'</td><td style="mso-number-format:\'\@\';">'.$r['CTM2_PONO'].'</td><td>'.$r['JOB_ORDER'].'</td>
            <td>'.$r['CTM2_CUSTOMERPARTNO'].'</td><td>'.$r['CTM2_ENDCUSTOMERNAME'].'</td><td>'.$r['CTM2_ENDCUSTOMERPO'].'</td>
            <td>'.exDate($r['CTM2_PODATE']).'</td><td>'.exDate($r['REQUEST_DATE']).'</td><td>'.exDate($r['CONFIRM_DATE']).'</td>
            <td>'.$r['CTM2_MINTOLERANCE'].'</td><td>'.$r['CTM2_ORDERWEIGHT'].'</td><td>'.$r['CTM2_RELEASEWEIGHT'].'</td>
            <td>'.$r['CTM2_PRODUCEWEIGHT'].'</td><td>'.$r['CTM2_STOCKWEIGHT'].'</td><td>'.$r['CTM2_INVOICEWEIGHT'].'</td><td>'.$r['CTM2_STATUS'].'</td>
            <td>'.$r['PRODUCT_NO'].'</td><td>'.$r['COIL_NO'].'</td><td>'.$r['COIL_FROM'].'</td><td>'.$r['MATERIAL_IN'].'</td>
            <td>'.$r['PRODUCT_ID'].'</td><td>'.$r['PRODUCT_MODEL'].'</td><td>'.$r['ALLOY'].'</td><td>'.$r['TEMPER'].'</td>
            <td>'.$r['GRADE'].'</td><td>'.$r['SURFACE_GRADE'].'</td><td>'.$r['METALLURGICAL_GRADE'].'</td>
            <td>'.$r['THICKNESS'].'</td><td>'.$r['WIDTH'].'</td><td>'.$r['LENGTH'].'</td>
            <td>'.exDate($r['CRSH_ENDDATE']).'</td><td>'.exWeek($conn, $r['CRSH_ENDDATE'], $weekCache).'</td>
            <td>'.exDate($r['PACK_DATE']).'</td><td>'.exWeek($conn, $r['PACK_DATE'], $weekCache).'</td>
            <td>'.$netW.'</td><td>'.$netP.'</td><td>'.$r['CRSH_DIMENSIONWIDTH'].'</td><td>'.$r['CRSH_DIMENSIONLENGTH'].'</td>
            <td>'.$r['CRSH_DIMENSIONHIGH'].'</td><td>'.$cubic.'</td><td>'.$st.'</td>
        </tr>';
    }
    echo '</tbody></table>';
}
?>
</body>
</html>