<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';
include 'dbcon_mats-new.php'; // ใช้ $conn (PDO dblib)

$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

// รับค่า Filter
$reportType = isset($_GET['report_type']) ? trim($_GET['report_type']) : 'SCHEDULE_DATE';
$dateFrom   = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : date('Y-m-d');
$dateTo     = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $_GET['date_to'] : date('Y-m-d', strtotime('+1 day'));
$soFrom     = isset($_GET['so_from']) && trim($_GET['so_from']) !== '' ? strtoupper(trim($_GET['so_from'])) : '0';
$soTo       = isset($_GET['so_to']) && trim($_GET['so_to']) !== '' ? strtoupper(trim($_GET['so_to'])) : 'Z';
$poNo       = isset($_GET['po_no']) && trim($_GET['po_no']) !== '' ? strtoupper(trim($_GET['po_no'])) : 'ALL';
$custId     = isset($_GET['cust_id']) ? trim($_GET['cust_id']) : 'ALL';
$prodId     = isset($_GET['prod_id']) ? trim($_GET['prod_id']) : 'ALL';
$statusId   = isset($_GET['status_id']) ? trim($_GET['status_id']) : 'ALL';
$isSearch   = isset($_GET['action']) && $_GET['action'] === 'search';

$reportTitles = [
    'SCHEDULE_DATE'   => 'CUSTOMER ORDER BY SCHEDULE DATE REPORT',
    'PO_DATE'         => 'CUSTOMER ORDER BY P.O. DATE REPORT',
    'PASS_DUE'        => 'ORDER PASS DUE REPORT',
    'PRODUCT_OVERRUN' => 'CUSTOMER ORDER & PRODUCT OVERRUN REPORT',
    'NEW_OVERRUN'     => 'NEW ORDER & PRODUCT OVERRUN REPORT',
];
$currentReportTitle = $reportTitles[$reportType] ?? $reportTitles['SCHEDULE_DATE'];

// โหลดรายชื่อลูกค้าจาก CSSPMSTR1
$customers = [];
try {
    $stmtCust = $conn->query("SELECT CSTMSPPL_ID, CONSIGNEE_COMPANY FROM dbo.CSSPMSTR1 ORDER BY CSTMSPPL_ID ASC");
    $customers = $stmtCust->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMsg = "Error loading customers: " . $e->getMessage();
}

// Helper Functions
function fmtDate($val) {
    if (empty($val)) return '';
    $ts = strtotime($val);
    if (!$ts || date('Y', $ts) <= 1999) return '';
    return date('m/d/Y', $ts);
}
function fmtNum($val, $dec = 0, $blankZero = true) {
    $num = (float)$val;
    if ($blankZero && abs($num) < 0.00001) return '';
    return number_format($num, $dec);
}
function calcWorkWeek($conn, $dateStr, &$weekCache) {
    if (empty($dateStr)) return '';
    $ts = strtotime($dateStr);
    if (!$ts || date('Y', $ts) <= 1999) return '';
    $key = date('Y-m-d', $ts);
    if (isset($weekCache[$key])) return $weekCache[$key];

    $sql = "SELECT TOP 1 WEEK_NO FROM dbo.WKWKMSTR1 WHERE WORK_FROM <= :d1 AND WORK_TO >= :d2";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':d1' => $key . ' 00:00:00', ':d2' => $key . ' 00:00:00']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $weekCache[$key] = $row ? trim($row['WEEK_NO']) : '';
    return $weekCache[$key];
}

// ดึงข้อมูลรายงานเมื่อกด Search
$rows = [];
$weekCache = [];
$todayStr = date('Y-m-d');
$todayTs  = strtotime($todayStr);

if ($isSearch) {
    try {
        if ($reportType === 'SCHEDULE_DATE' || $reportType === 'PO_DATE') {
            $dateCol  = ($reportType === 'SCHEDULE_DATE') ? 'B.CONFIRM_DATE' : 'B.CTM2_PODATE';
            $orderCol = ($reportType === 'SCHEDULE_DATE') ? 'B.CONFIRM_DATE ASC, A.SALEORDER_NO ASC, B.SALEORDER_ITEM ASC' : 'B.CTM2_PODATE ASC, A.SALEORDER_NO ASC, B.SALEORDER_ITEM ASC';

            $sql = "SELECT 
                        A.SALEORDER_NO, A.SALEORDER_DATE, A.CSTMSPPL_ID, A.CURRENCY_ID,
                        B.SALEORDER_ITEM, B.CTM2_STATUS, B.CTM2_PONO, B.CTM2_PODATE,
                        B.PRODUCT_ID, B.CTM2_CUSTOMERPARTNO, B.REQUEST_DATE, B.CONFIRM_DATE,
                        B.ALLOY, B.TEMPER, B.SURFACE_GRADE, B.METALLURGICAL_GRADE,
                        B.THICKNESS, B.WIDTH, B.LENGTH, B.CTM2_UOMDIMENSION,
                        B.CTM2_REJECTWEIGHT, B.CTM2_REPLACEWEIGHT, B.CTM2_ORDERWEIGHT, B.CTM2_ORDERPIECE,
                        B.CTM2_RELEASEWEIGHT, B.CTM2_RELEASEPIECE, B.CTM2_PRODUCEWEIGHT, B.CTM2_PRODUCEPIECE,
                        B.CTM2_COLDMILLWEIGHT, B.CTM2_COLDMILLPIECE, B.CTM2_BATCHANNEALWEIGHT, B.CTM2_BATCHANNEALPIECE,
                        B.CTM2_TRANSFERWEIGHT, B.CTM2_TRANSFERPIECE, B.CTM2_STRETCHERWEIGHT, B.CTM2_STRETCHERPIECE,
                        B.CTM2_SHEARWEIGHT, B.CTM2_SHEARPIECE, B.CTM2_CUTSHEETWEIGHT, B.CTM2_CUTSHEETPIECE,
                        B.CTM2_PUNCHWEIGHT, B.CTM2_PUNCHPIECE, B.CTM2_ANNEALWEIGHT, B.CTM2_ANNEALPIECE,
                        B.CTM2_SORTWEIGHT, B.CTM2_SORTPIECE, B.CTM2_PACKWEIGHT, B.CTM2_PACKPIECE,
                        B.CTM2_STOCKWEIGHT, B.CTM2_STOCKPIECE, B.CTM2_INVOICEWEIGHT, B.CTM2_INVOICEPIECE,
                        B.CTM2_PROVISIONALPRICE, B.CTM2_ACTUALPRICE, B.CTM2_UOMWEIGHT,
                        BTCH.NEW_BA_WEIGHT, BTCH.NEW_BA_PIECE
                    FROM dbo.CSTMORDR1 A
                    LEFT JOIN dbo.CSTMORDR2 B ON A.SALEORDER_NO = B.SALEORDER_NO
                    OUTER APPLY (
                        SELECT 
                            SUM(ISNULL(B1.BTCH_ACCEPTWEIGHT, 0)) AS NEW_BA_WEIGHT,
                            SUM(ISNULL(B1.BTCH_ACCEPTPIECE, 0)) AS NEW_BA_PIECE
                        FROM dbo.BTCHPROD0 B0
                        INNER JOIN dbo.BTCHPROD1 B1 ON B0.BTCH_NO = B1.BTCH_NO AND B0.PRODUCT_NO = B1.PRODUCT_NO
                        WHERE B0.SALEORDER_NO = B.SALEORDER_NO 
                          AND B0.SALEORDER_ITEM = B.SALEORDER_ITEM 
                          AND B0.BTCH_STATUS = 'OT'
                    ) BTCH
                    WHERE ($dateCol BETWEEN :d_from AND :d_to)
                      AND (A.SALEORDER_NO BETWEEN :so_from AND :so_to)";

            $params = [
                ':d_from'  => $dateFrom . ' 00:00:00',
                ':d_to'    => $dateTo . ' 23:59:59',
                ':so_from' => $soFrom,
                ':so_to'   => $soTo,
            ];

            if ($poNo !== 'ALL') {
                $sql .= " AND B.CTM2_PONO = :po_no";
                $params[':po_no'] = $poNo;
            }
            if ($custId !== 'ALL') {
                $sql .= " AND A.CSTMSPPL_ID = :cust_id";
                $params[':cust_id'] = $custId;
            }
            if ($prodId !== 'ALL') {
                $sql .= " AND B.PRODUCT_ID = :prod_id";
                $params[':prod_id'] = $prodId;
            }
            if ($statusId !== 'ALL') {
                $sql .= " AND B.CTM2_STATUS = :status_id";
                $params[':status_id'] = $statusId;
            }

            $sql .= " ORDER BY $orderCol";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } elseif ($reportType === 'PASS_DUE') {
            $sql = "SELECT 
                        SALEORDER_NO, SALEORDER_ITEM, CSTMSPPL_ID, CTM2_PONO, REQUEST_DATE, COIL_FROM, PRODUCT_ID, ALLOY,
                        TEMPER, SURFACE_GRADE, METALLURGICAL_GRADE, THICKNESS, WIDTH, LENGTH, CTM2_MINTOLERANCE,
                        CTM2_ORDERWEIGHT, CTM2_INVOICEWEIGHT, CTM2_STATUS,
                        (ISNULL(CTM2_ORDERWEIGHT,0) - ISNULL(CTM2_ORDERWEIGHT,0) * ISNULL(CTM2_MINTOLERANCE,0) / 100.0) AS MIN_ORDERWEIGHT,
                        (ISNULL(CTM2_ORDERWEIGHT,0) - ISNULL(CTM2_INVOICEWEIGHT,0)) AS ORDER_BALANCEWEIGHT,
                        DATEDIFF(day, REQUEST_DATE, GETDATE()) AS AGING_DAY
                    FROM dbo.CSTMORDR2
                    WHERE (ORDER_CATEGORY = 'ORDR' OR ORDER_CATEGORY = 'ORD1')
                      AND PRODUCT_ID <> 'WR'
                      AND (SALEORDER_NO BETWEEN 'SO-23-0001' AND 'SO-30-9999')
                      AND REQUEST_DATE < :today
                      AND CTM2_STATUS = 'OP'
                      AND (ISNULL(CTM2_ORDERWEIGHT,0) - ISNULL(CTM2_ORDERWEIGHT,0) * ISNULL(CTM2_MINTOLERANCE,0) / 100.0 - ISNULL(CTM2_INVOICEWEIGHT,0) > 0)";

            $params = [':today' => $todayStr . ' 00:00:00'];
            if ($poNo !== 'ALL') {
                $sql .= " AND CTM2_PONO = :po_no";
                $params[':po_no'] = $poNo;
            }
            if ($custId !== 'ALL') {
                $sql .= " AND CSTMSPPL_ID = :cust_id";
                $params[':cust_id'] = $custId;
            }
            if ($prodId !== 'ALL') {
                $sql .= " AND PRODUCT_ID = :prod_id";
                $params[':prod_id'] = $prodId;
            }

            $sql .= " ORDER BY CSTMSPPL_ID ASC, REQUEST_DATE ASC, SALEORDER_NO ASC, SALEORDER_ITEM ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } elseif ($reportType === 'PRODUCT_OVERRUN') {
            $sql = "SELECT 
                        O2.SALEORDER_NO, O2.SALEORDER_ITEM, O2.ORDER_CATEGORY, O2.CSTMSPPL_ID, O2.CTM2_PONO,
                        O2.CTM2_POITEM, O2.CTM2_CUSTOMERPARTNO, O2.CTM2_ENDCUSTOMERNAME, O2.CTM2_ENDCUSTOMERPO,
                        O2.CTM2_PODATE, O2.REQUEST_DATE, O2.CONFIRM_DATE, O2.CTM2_MINTOLERANCE, O2.CTM2_RELEASEWEIGHT,
                        O2.CTM2_ORDERWEIGHT, O2.CTM2_PRODUCEWEIGHT, O2.CTM2_STOCKWEIGHT, O2.CTM2_INVOICEWEIGHT,
                        O2.CTM2_STATUS, CR.JOB_ORDER, CR.PRODUCT_NO, CR.COIL_NO, O2.COIL_FROM, CR.MATERIAL_IN,
                        CR.PRODUCT_ID, CR.PRODUCT_MODEL, CR.ALLOY, CR.TEMPER, CR.GRADE, CR.SURFACE_GRADE,
                        CR.METALLURGICAL_GRADE, CR.T5_TEMPERATURE, CR.FLATNESS_GRADE, CR.PAPER_INTERLEAVE, CR.THICKNESS,
                        CR.WIDTH, CR.LENGTH, CR.CRSH_ACTUALWEIGHT, CR.CRSH_ACTUALPIECE, PK.PACK_NETWEIGHT,
                        PK.PACK_NETPIECE, CR.CRSH_DIMENSIONWIDTH, CR.CRSH_DIMENSIONLENGTH, CR.CRSH_DIMENSIONHIGH,
                        CR.CRSH_ENDDATE, CR.CRSH_WORKPROCESS, CR.CRSH_NEXTPROCESS, CR.CRSH_STATUS, PK.PACK_DATE
                    FROM dbo.PACKPROD1 PK
                    RIGHT OUTER JOIN dbo.CRSHPROD1 CR ON PK.PRODUCT_NO = CR.PRODUCT_NO
                    RIGHT OUTER JOIN dbo.CSTMORDR2 O2 ON CR.SALEORDER_NO = O2.SALEORDER_NO AND CR.SALEORDER_ITEM = O2.SALEORDER_ITEM
                    WHERE (
                        (O2.CTM2_STATUS = 'CP' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS')) OR
                        (O2.CTM2_STATUS = 'HL' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS')) OR
                        (O2.ORDER_CATEGORY = 'DSTK' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS'))
                    )
                    AND CR.PRODUCT_ID <> 'WR'";

            $params = [];
            if ($poNo !== 'ALL') {
                $sql .= " AND O2.CTM2_PONO = :po_no";
                $params[':po_no'] = $poNo;
            }
            if ($custId !== 'ALL') {
                $sql .= " AND O2.CSTMSPPL_ID = :cust_id";
                $params[':cust_id'] = $custId;
            }

            $sql .= " ORDER BY O2.CSTMSPPL_ID ASC, O2.ORDER_CATEGORY ASC, O2.SALEORDER_NO ASC, O2.SALEORDER_ITEM ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } elseif ($reportType === 'NEW_OVERRUN') {
            // Query 1: New Order for Matching
            $sqlNew = "SELECT 
                        O2.SALEORDER_NO, O2.SALEORDER_ITEM, O2.ORDER_CATEGORY, O2.CSTMSPPL_ID, O2.CTM2_PONO,
                        O2.CTM2_POITEM, O2.CTM2_CUSTOMERPARTNO, O2.CTM2_ENDCUSTOMERNAME, O2.CTM2_ENDCUSTOMERPO,
                        O2.CTM2_PODATE, O2.REQUEST_DATE, O2.CONFIRM_DATE, O2.CTM2_MINTOLERANCE, O2.CTM2_ORDERWEIGHT,
                        O2.CTM2_RELEASEWEIGHT, O2.CTM2_PRODUCEWEIGHT, O2.CTM2_INVOICEWEIGHT, O2.CTM2_STATUS,
                        JB.JOB_ORDER, O2.COIL_FROM, JB.MATERIAL_IN, JB.PRODUCT_ID, JB.PRODUCT_MODEL, JB.ALLOY,
                        JB.TEMPER, JB.PRODUCE_TEMPER1, JB.PRODUCE_TEMPER2, JB.GRADE, JB.PRODUCE_GRADE1,
                        JB.PRODUCE_GRADE2, JB.SURFACE_GRADE, JB.METALLURGICAL_GRADE, JB.T5_TEMPERATURE, JB.FLATNESS_GRADE,
                        JB.PAPER_INTERLEAVE, JB.THICKNESS, JB.WIDTH, JB.LENGTH, JB.JOB_STATUS
                    FROM dbo.CSTMORDR2 O2
                    LEFT OUTER JOIN dbo.JOBORDER1 JB ON O2.SALEORDER_NO = JB.SALEORDER_NO AND O2.SALEORDER_ITEM = JB.SALEORDER_ITEM
                    WHERE (JB.PRODUCT_ID <> 'CO' AND JB.PRODUCT_ID <> 'WR')
                      AND (O2.CTM2_PODATE BETWEEN :d_from AND :d_to)
                      AND (O2.SALEORDER_NO BETWEEN :so_from AND :so_to)";

            $paramsNew = [
                ':d_from'  => $dateFrom . ' 00:00:00',
                ':d_to'    => $dateTo . ' 23:59:59',
                ':so_from' => $soFrom,
                ':so_to'   => $soTo,
            ];
            if ($poNo !== 'ALL') {
                $sqlNew .= " AND O2.CTM2_PONO = :po_no";
                $paramsNew[':po_no'] = $poNo;
            }
            if ($custId !== 'ALL') {
                $sqlNew .= " AND O2.CSTMSPPL_ID = :cust_id";
                $paramsNew[':cust_id'] = $custId;
            }
            $sqlNew .= " ORDER BY O2.CSTMSPPL_ID ASC, O2.ORDER_CATEGORY ASC, O2.SALEORDER_NO ASC, O2.SALEORDER_ITEM ASC";
            $stmtNew = $conn->prepare($sqlNew);
            $stmtNew->execute($paramsNew);
            $newOrders = $stmtNew->fetchAll(PDO::FETCH_ASSOC);

            // Query 2: ดึง Pool ของ Product Overrun ทั้งหมดครั้งเดียวเพื่อ Match ใน PHP (เร็วกว่ายิง Query ใน Loop หลายเท่า)
            $sqlPool = "SELECT 
                            CR.SALEORDER_NO AS PROD_SALEORDERNO, CR.SALEORDER_ITEM AS PROD_SALEORDERITEM,
                            O2.CSTMSPPL_ID AS PROD_CSTMSPPLID, CR.JOB_ORDER AS PROD_JOBORDER,
                            CR.PRODUCT_NO, CR.COIL_NO AS PROD_COILNO, O2.COIL_FROM AS PROD_COILFROM,
                            CR.MATERIAL_IN AS PROD_MATERIALIN, CR.PRODUCT_ID AS PROD_PRODUCTID,
                            CR.PRODUCT_MODEL AS PROD_PRODUCTMODEL, CR.ALLOY AS PROD_ALLOY,
                            CR.TEMPER AS PROD_TEMPER, CR.GRADE AS PROD_GRADE,
                            CR.SURFACE_GRADE AS PROD_SG, CR.METALLURGICAL_GRADE AS PROD_MG,
                            CR.T5_TEMPERATURE AS PROD_T5TEMPERATURE, CR.FLATNESS_GRADE AS PROD_FLATNESSGRADE,
                            CR.PAPER_INTERLEAVE AS PROD_PAPERINTERLEAVE, CR.THICKNESS AS PROD_THICKNESS,
                            CR.WIDTH AS PROD_WIDTH, CR.LENGTH AS PROD_LENGTH,
                            CR.CRSH_ACTUALWEIGHT, CR.CRSH_ACTUALPIECE, PK.PACK_NETWEIGHT, PK.PACK_NETPIECE,
                            CR.CRSH_DIMENSIONWIDTH, CR.CRSH_DIMENSIONLENGTH, CR.CRSH_DIMENSIONHIGH,
                            CR.CRSH_ENDDATE, CR.CRSH_STATUS, PK.PACK_DATE
                        FROM dbo.PACKPROD1 PK
                        RIGHT OUTER JOIN dbo.CRSHPROD1 CR ON PK.PRODUCT_NO = CR.PRODUCT_NO
                        RIGHT OUTER JOIN dbo.CSTMORDR2 O2 ON CR.SALEORDER_NO = O2.SALEORDER_NO AND CR.SALEORDER_ITEM = O2.SALEORDER_ITEM
                        WHERE (
                            (O2.CTM2_STATUS = 'CP' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS')) OR
                            (O2.CTM2_STATUS = 'HL' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS')) OR
                            (O2.ORDER_CATEGORY = 'DSTK' AND CR.CRSH_STATUS IN ('OP','AC','ST','DS'))
                        )";
            $overrunPool = $conn->query($sqlPool)->fetchAll(PDO::FETCH_ASSOC);

            // จับคู่ตามเงื่อนไข VB6
            foreach ($newOrders as $ord) {
                $pId    = trim((string)$ord['PRODUCT_ID']);
                $alloy  = trim((string)$ord['ALLOY']);
                $temper = trim((string)$ord['TEMPER']);
                $thick  = (float)$ord['THICKNESS'];
                $width  = (float)$ord['WIDTH'];
                $length = (float)$ord['LENGTH'];

                $matchedList = [];
                foreach ($overrunPool as $pool) {
                    if (trim((string)$pool['PROD_PRODUCTID']) !== $pId) continue;
                    if (trim((string)$pool['PROD_ALLOY']) !== $alloy) continue;
                    if (trim((string)$pool['PROD_TEMPER']) !== $temper) continue;
                    if (abs((float)$pool['PROD_THICKNESS'] - $thick) > 0.0001) continue;

                    $pW = (float)$pool['PROD_WIDTH'];
                    $pL = (float)$pool['PROD_LENGTH'];

                    if ($pId === 'CC') {
                        if (abs($pW - $width) <= 0.01) $matchedList[] = $pool;
                    } elseif ($pId === 'SH') {
                        if (abs($pW - $width) <= 0.01 && abs($pL - $length) <= 0.01) $matchedList[] = $pool;
                    } elseif ($pId === 'NC') {
                        if ((abs($pW - $width) <= 0.01 && abs($pL - $length) <= 0.01) ||
                            (abs($pW - $length) <= 0.01 && abs($pL - $width) <= 0.01)) {
                            $matchedList[] = $pool;
                        }
                    }
                }

                if (count($matchedList) > 0) {
                    foreach ($matchedList as $m) {
                        $rows[] = array_merge($ord, $m, ['IS_MATCHED' => true]);
                    }
                } else {
                    $rows[] = array_merge($ord, ['PRODUCT_NO' => 'NOT FOUND', 'IS_MATCHED' => false]);
                }
            }
        }
    } catch (PDOException $e) {
        $errorMsg = "Database Error: " . $e->getMessage();
    }
}

$exportUrl = 'customer_order_report_export.php?' . http_build_query([
    'report_type' => $reportType,
    'date_from'   => $dateFrom,
    'date_to'     => $dateTo,
    'so_from'     => $soFrom,
    'so_to'       => $soTo,
    'po_no'       => $poNo,
    'cust_id'     => $custId,
    'prod_id'     => $prodId,
    'status_id'   => $statusId,
]);
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium - Customer Order Reports</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <style>
        /* ===== WEB SCREEN UI STYLES ===== */
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .report-header-card {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff; border-radius: 12px; padding: 18px 24px; margin-bottom: 18px;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
        }
        .report-header-card h4 { margin: 0; font-weight: 700; font-size: 18px; letter-spacing: 0.3px; }
        .report-header-card p { margin: 4px 0 0; font-size: 12.5px; color: #94a3b8; }

        .filter-card {
            background: #ffffff; border-radius: 12px; padding: 20px 24px;
            border: 1px solid #e2e8f0; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .filter-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px 18px; align-items: end;
        }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group.col-span-2 { grid-column: span 2; }
        .filter-label { font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.4px; }
        .form-control-modern {
            border: 1px solid #cbd5e1; border-radius: 8px; height: 38px; padding: 0 12px;
            font-size: 13.5px; font-weight: 600; color: #0f172a; background-color: #ffffff; transition: all 0.15s;
        }
        .form-control-modern:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); outline: none; }
        .form-control-modern:disabled { background-color: #f1f5f9; color: #94a3b8; cursor: not-allowed; border-color: #e2e8f0; }

        .action-bar {
            display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: center;
            margin-top: 18px; padding-top: 16px; border-top: 1px solid #f1f5f9;
        }
        .btn-modern {
            height: 38px; padding: 0 18px; border-radius: 8px; font-size: 13px; font-weight: 700;
            border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; transition: all 0.15s;
        }
        .btn-primary-dark { background: #1e293b; color: #ffffff; }
        .btn-primary-dark:hover { background: #0f172a; color: #ffffff; }
        .btn-print-blue { background: #2563eb; color: #ffffff; }
        .btn-print-blue:hover { background: #1d4ed8; color: #ffffff; }
        .btn-excel-green { background: #059669; color: #ffffff; }
        .btn-excel-green:hover { background: #047857; color: #ffffff; }
        .btn-reset-gray { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .btn-reset-gray:hover { background: #e2e8f0; color: #1e293b; }

        /* Report Container */
        .report-sheet-wrapper {
            background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        }
        .table-responsive-report { width: 100%; overflow-x: auto; }

        /* ===== INDUSTRIAL REPORT TABLE STYLES (SCREEN + PRINT) ===== */
        .print-doc-header {
            display: flex; justify-content: space-between; align-items: flex-start;
            margin-bottom: 10px; border-bottom: 2px solid #000000; padding-bottom: 6px;
        }
        .company-title { font-size: 15px; font-weight: 800; color: #000000; letter-spacing: 0.3px; }
        .report-sub-title { font-size: 13.5px; font-weight: 800; color: #000000; margin-top: 2px; }
        .report-meta { font-size: 11px; color: #000000; text-align: right; line-height: 1.45; font-weight: 600; }

        .mats-report-table {
            width: 100%; border-collapse: collapse; font-variant-numeric: tabular-nums;
            font-size: 10.5px; color: #000000; background: #ffffff;
        }
        .mats-report-table th {
            border-top: 1.5px solid #000000; border-bottom: 1.5px solid #000000;
            border-left: 1px solid #94a3b8; border-right: 1px solid #94a3b8;
            background-color: #f8fafc; color: #000000; font-weight: 800;
            padding: 4px 4px; text-align: center; vertical-align: middle; line-height: 1.25;
        }
        .mats-report-table td {
            border-bottom: 1px solid #94a3b8; border-left: 1px solid #cbd5e1; border-right: 1px solid #cbd5e1;
            padding: 3.5px 4px; vertical-align: top; line-height: 1.3;
        }
        .mats-report-table tbody tr:hover { background-color: #f1f5f9; }
        .cell-stack div { min-height: 13px; white-space: nowrap; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-left { text-align: left !important; }
        .font-bold { font-weight: 700; }
        .neg-val { color: #b91c1c; font-weight: 700; }
        .not-found-badge { font-weight: 800; color: #dc2626; }

        .row-subtotal td, .row-grandtotal td {
            background-color: #f1f5f9 !important;
            border-top: 1.2px solid #000000 !important;
            border-bottom: 1.5px solid #000000 !important;
            font-weight: 800; color: #000000; padding: 4px 5px;
        }
        .row-grandtotal td {
            background-color: #e2e8f0 !important;
            border-top: 1.5px solid #000000 !important;
            border-bottom: 2px double #000000 !important;
        }

        /* ===== CSS PRINT A4 LANDSCAPE ===== */
        @media print {
            @page {
                size: A4 landscape;
                margin: 7mm 6mm 7mm 6mm;
            }
            html, body {
                background: #ffffff !important;
                margin: 0 !important; padding: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .sidebar, .navbar, .footer, .report-header-card, .filter-card, .no-print {
                display: none !important;
            }
            .main-panel, .content, .container-fluid, .report-sheet-wrapper {
                width: 100% !important; max-width: 100% !important;
                margin: 0 !important; padding: 0 !important;
                border: none !important; box-shadow: none !important;
                float: none !important; position: static !important;
            }
            .table-responsive-report { overflow: visible !important; }
            .mats-report-table { width: 100% !important; table-layout: auto; }
            .mats-report-table thead { display: table-header-group; }
            .mats-report-table tr { break-inside: avoid; page-break-inside: avoid; }

            /* ปรับขนาดฟอนต์ให้พอดี A4 Landscape ตามความหนาแน่นแต่ละรายงาน */
            .report-wide th, .report-wide td { font-size: 6.3px !important; padding: 2px 2px !important; line-height: 1.18 !important; }
            .report-wide .cell-stack div { min-height: 8.5px !important; }

            .report-medium th, .report-medium td { font-size: 6.8px !important; padding: 2px 2.5px !important; line-height: 1.2 !important; }
            .report-medium .cell-stack div { min-height: 9px !important; }

            .report-compact th, .report-compact td { font-size: 7.8px !important; padding: 3px 3.5px !important; line-height: 1.25 !important; }

            .mats-report-table th { border-color: #000000 !important; background-color: #f1f5f9 !important; }
            .mats-report-table td { border-color: #64748b !important; }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php $menu = 'r_sm'; ?>
    <?php include 'include/' . $folder_func . '/navigation.php'; ?>

    <div class="main-panel">
        <nav class="navbar navbar-default navbar-fixed no-print">
            <div class="container-fluid">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navigation-example-2">
                        <span class="sr-only">Toggle navigation</span>
                        <span class="icon-bar"></span><span class="icon-bar"></span><span class="icon-bar"></span>
                    </button>
                    <a class="navbar-brand" href="#">Planning & Sales Order Reports</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <!-- Header Banner -->
                <div class="report-header-card no-print">
                    <div>
                        <h4>CUSTOMER ORDER & PRODUCTION OVERRUN REPORTS</h4>
                        <p>ระบบรายงานแผนการผลิต สถานะคำสั่งซื้อ งานค้างส่ง และงานผลิตเกิน (Direct SQL Query • A4 Landscape Print • Excel Export)</p>
                    </div>
                    <div>
                        <span style="background: rgba(255,255,255,0.12); padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                            User: <?= $iduser_func ?>
                        </span>
                    </div>
                </div>

                <!-- Filter Card -->
                <div class="filter-card no-print">
                    <form method="GET" action="" id="reportFilterForm">
                        <input type="hidden" name="action" value="search">
                        <div class="filter-grid">
                            <div class="filter-group col-span-2">
                                <label class="filter-label">Report Type (ประเภทรายงาน)</label>
                                <select name="report_type" id="cmbReport" class="form-control-modern" onchange="updateFilterState()">
                                    <option value="SCHEDULE_DATE" <?= $reportType === 'SCHEDULE_DATE' ? 'selected' : '' ?>>1. CUSTOMER ORDER BY SCHEDULE DATE REPORT</option>
                                    <option value="PO_DATE" <?= $reportType === 'PO_DATE' ? 'selected' : '' ?>>2. CUSTOMER ORDER BY P.O. DATE REPORT</option>
                                    <option value="PASS_DUE" <?= $reportType === 'PASS_DUE' ? 'selected' : '' ?>>3. ORDER PASS DUE REPORT</option>
                                    <option value="PRODUCT_OVERRUN" <?= $reportType === 'PRODUCT_OVERRUN' ? 'selected' : '' ?>>4. CUSTOMER ORDER & PRODUCT OVERRUN REPORT</option>
                                    <option value="NEW_OVERRUN" <?= $reportType === 'NEW_OVERRUN' ? 'selected' : '' ?>>5. NEW ORDER & PRODUCT OVERRUN REPORT</option>
                                </select>
                            </div>

                            <div class="filter-group">
                                <label class="filter-label" id="lblDateFrom">Schedule Date From</label>
                                <input type="date" name="date_from" id="dtpProduceFrom" class="form-control-modern" value="<?= htmlspecialchars($dateFrom) ?>">
                            </div>

                            <div class="filter-group">
                                <label class="filter-label" id="lblDateTo">Schedule Date To</label>
                                <input type="date" name="date_to" id="dtpProduceTo" class="form-control-modern" value="<?= htmlspecialchars($dateTo) ?>">
                            </div>

                            <div class="filter-group">
                                <label class="filter-label">Sale Order From</label>
                                <input type="text" name="so_from" id="txtSaleOrderFrom" class="form-control-modern" value="<?= htmlspecialchars($soFrom) ?>" style="text-transform:uppercase;">
                            </div>

                            <div class="filter-group">
                                <label class="filter-label">Sale Order To</label>
                                <input type="text" name="so_to" id="txtSaleOrderTo" class="form-control-modern" value="<?= htmlspecialchars($soTo) ?>" style="text-transform:uppercase;">
                            </div>

                            <div class="filter-group">
                                <label class="filter-label">Customer (ลูกค้า)</label>
                                <select name="cust_id" id="cmbCSTMSPPLID" class="form-control-modern">
                                    <option value="ALL">ALL : ALL CUSTOMERS</option>
                                    <?php foreach ($customers as $c): ?>
                                        <?php $cid = trim($c['CSTMSPPL_ID']); $cname = trim($c['CONSIGNEE_COMPANY']); ?>
                                        <option value="<?= htmlspecialchars($cid) ?>" <?= $custId === $cid ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cid . ' : ' . $cname) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-group">
                                <label class="filter-label">P.O. No.</label>
                                <input type="text" name="po_no" id="txtPONo" class="form-control-modern" value="<?= htmlspecialchars($poNo) ?>" style="text-transform:uppercase;">
                            </div>

                            <div class="filter-group">
                                <label class="filter-label">Product ID</label>
                                <select name="prod_id" id="cmbProductID" class="form-control-modern">
                                    <?php foreach (['ALL', 'CO', 'CC', 'SH', 'NC', 'WR'] as $pid): ?>
                                        <option value="<?= $pid ?>" <?= $prodId === $pid ? 'selected' : '' ?>><?= $pid ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-group">
                                <label class="filter-label">Status ID</label>
                                <select name="status_id" id="cmbStatusID" class="form-control-modern">
                                    <?php foreach (['ALL', 'OP', 'HL', 'CL', 'CP'] as $sid): ?>
                                        <option value="<?= $sid ?>" <?= $statusId === $sid ? 'selected' : '' ?>><?= $sid ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="action-bar">
                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <button type="submit" class="btn-modern btn-primary-dark">
                                    <i class="pe-7s-search"></i> View Report
                                </button>
                                <button type="button" class="btn-modern btn-print-blue" onclick="window.print()" <?= empty($rows) ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                                    <i class="pe-7s-print"></i> Print A4 Landscape
                                </button>
                                <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn-modern btn-excel-green" <?= empty($rows) ? 'style="pointer-events:none;opacity:0.5;"' : '' ?>>
                                    <i class="pe-7s-cloud-download"></i> Export Excel
                                </a>
                                <a href="customer_order_report.php" class="btn-modern btn-reset-gray">
                                    <i class="pe-7s-refresh-2"></i> Clear / Reset
                                </a>
                            </div>
                            <div id="filterHint" style="font-size: 12px; color: #64748b; font-weight: 600;"></div>
                        </div>
                    </form>
                </div>

                <?php if (!empty($errorMsg)): ?>
                    <div class="alert alert-danger no-print"><?= htmlspecialchars($errorMsg) ?></div>
                <?php endif; ?>

                <!-- Report Output Area -->
                <?php if ($isSearch): ?>
                    <div class="report-sheet-wrapper">
                        <div class="print-doc-header">
                            <div>
                                <div class="company-title">MEYER ALUMINIUM (THAILAND) CO.,LTD.</div>
                                <div class="report-sub-title"><?= htmlspecialchars($currentReportTitle) ?></div>
                            </div>
                            <div class="report-meta">
                                <div>PRINT DATE : <?= date('m/d/Y') ?> &nbsp;&nbsp; TOTAL RECORDS : <?= number_format(count($rows)) ?></div>
                                <div>PRINTING BY : <?= htmlspecialchars($iduser_func) ?></div>
                            </div>
                        </div>

                        <?php if (empty($rows)): ?>
                            <div style="text-align:center; padding: 40px; color: #64748b; font-weight: 600;">
                                ไม่พบข้อมูลตามเงื่อนไขที่ระบุ (No records found)
                            </div>
                        <?php else: ?>
                            <div class="table-responsive-report">
                                <?php if ($reportType === 'SCHEDULE_DATE' || $reportType === 'PO_DATE'): ?>
                                    <!-- ==================== REPORT 1 & 2: CUSTOMER ORDER ==================== -->
                                    <?php
                                    $tot = [
                                        'order_w'=>0, 'rej_w'=>0, 'rep_w'=>0,
                                        'rel_w'=>0, 'rel_p'=>0, 'prd_w'=>0, 'prd_p'=>0,
                                        'cm_w'=>0, 'cm_p'=>0, 'ba_w'=>0, 'ba_p'=>0,
                                        'tr_w'=>0, 'tr_p'=>0, 'st_w'=>0, 'st_p'=>0,
                                        'cs_w'=>0, 'cs_p'=>0, 'sh_w'=>0, 'sh_p'=>0,
                                        'pu_w'=>0, 'pu_p'=>0, 'an_w'=>0, 'an_p'=>0,
                                        'so_w'=>0, 'so_p'=>0, 'pk_w'=>0, 'pk_p'=>0,
                                        'sk_w'=>0, 'sk_p'=>0, 'iv_w'=>0, 'iv_p'=>0,
                                        'bal_ord'=>0, 'bal_stk'=>0
                                    ];
                                    ?>
                                    <table class="mats-report-table report-wide">
                                        <thead>
                                            <tr>
                                                <th style="width:24px;">NO.</th>
                                                <th class="text-left" style="min-width:95px;">SALE ORDER NO. / STATUS<br>CUSTOMER<br>P.O. NO.<br>CUSTOMER ITEM</th>
                                                <th style="min-width:56px;">S.C. DATE<br>P.O. DATE<br>REQ. DATE<br>ETD</th>
                                                <th style="min-width:34px;">A<br>TP<br>SG<br>MG</th>
                                                <th style="min-width:42px;">TH<br>W<br>L<br>UOM</th>
                                                <th style="min-width:48px;">CURRENCY<br>PROV. PRICE<br>ACT. PRICE</th>
                                                <th class="text-right" style="min-width:48px;">ORDER<br>REJECT<br>REPLACE<br>UOM WT.</th>
                                                <th class="text-right">RELEASE<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">PRODUCE<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">COLD<br>MILL<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">BATCH<br>ANNEAL<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">TRASFER<br>TO PALLET<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">STRET.<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">CUT<br>SHEET<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">SHEAR<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">PUNCH<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">ANNEAL<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">SORT<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">PACK<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">STOCK<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right">INVOICE<br>WEIGHT<br>PIECE</th>
                                                <th class="text-right" style="min-width:46px;">BALANCE<br>ORDER<br>-<br>STOCK</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $idx => $r): ?>
                                                <?php
                                                $baW = ($r['NEW_BA_WEIGHT'] !== null) ? (float)$r['NEW_BA_WEIGHT'] : (float)$r['CTM2_BATCHANNEALWEIGHT'];
                                                $baP = ($r['NEW_BA_PIECE'] !== null) ? (float)$r['NEW_BA_PIECE'] : (float)$r['CTM2_BATCHANNEALPIECE'];

                                                $ordW = (float)$r['CTM2_ORDERWEIGHT'];
                                                $invW = (float)$r['CTM2_INVOICEWEIGHT'];
                                                $stkW = (float)$r['CTM2_STOCKWEIGHT'];
                                                $balOrder = $ordW - $invW;
                                                $balStock = $stkW - $invW;

                                                // Accumulate Totals
                                                $tot['order_w'] += $ordW;
                                                $tot['rej_w']   += (float)$r['CTM2_REJECTWEIGHT'];
                                                $tot['rep_w']   += (float)$r['CTM2_REPLACEWEIGHT'];
                                                $tot['rel_w']   += (float)$r['CTM2_RELEASEWEIGHT'];  $tot['rel_p'] += (float)$r['CTM2_RELEASEPIECE'];
                                                $tot['prd_w']   += (float)$r['CTM2_PRODUCEWEIGHT'];  $tot['prd_p'] += (float)$r['CTM2_PRODUCEPIECE'];
                                                $tot['cm_w']    += (float)$r['CTM2_COLDMILLWEIGHT']; $tot['cm_p']  += (float)$r['CTM2_COLDMILLPIECE'];
                                                $tot['ba_w']    += $baW;                             $tot['ba_p']  += $baP;
                                                $tot['tr_w']    += (float)$r['CTM2_TRANSFERWEIGHT']; $tot['tr_p']  += (float)$r['CTM2_TRANSFERPIECE'];
                                                $tot['st_w']    += (float)$r['CTM2_STRETCHERWEIGHT'];$tot['st_p']  += (float)$r['CTM2_STRETCHERPIECE'];
                                                $tot['cs_w']    += (float)$r['CTM2_CUTSHEETWEIGHT']; $tot['cs_p']  += (float)$r['CTM2_CUTSHEETPIECE'];
                                                $tot['sh_w']    += (float)$r['CTM2_SHEARWEIGHT'];    $tot['sh_p']  += (float)$r['CTM2_SHEARPIECE'];
                                                $tot['pu_w']    += (float)$r['CTM2_PUNCHWEIGHT'];    $tot['pu_p']  += (float)$r['CTM2_PUNCHPIECE'];
                                                $tot['an_w']    += (float)$r['CTM2_ANNEALWEIGHT'];   $tot['an_p']  += (float)$r['CTM2_ANNEALPIECE'];
                                                $tot['so_w']    += (float)$r['CTM2_SORTWEIGHT'];     $tot['so_p']  += (float)$r['CTM2_SORTPIECE'];
                                                $tot['pk_w']    += (float)$r['CTM2_PACKWEIGHT'];     $tot['pk_p']  += (float)$r['CTM2_PACKPIECE'];
                                                $tot['sk_w']    += $stkW;                            $tot['sk_p']  += (float)$r['CTM2_STOCKPIECE'];
                                                $tot['iv_w']    += $invW;                            $tot['iv_p']  += (float)$r['CTM2_INVOICEPIECE'];
                                                $tot['bal_ord'] += $balOrder;
                                                $tot['bal_stk'] += $balStock;
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?= $idx + 1 ?></td>
                                                    <td class="cell-stack">
                                                        <div><span class="font-bold"><?= htmlspecialchars(trim($r['SALEORDER_NO']) . ' - ' . trim($r['SALEORDER_ITEM'])) ?></span> &nbsp; <span class="font-bold"><?= htmlspecialchars(trim($r['CTM2_STATUS'])) ?></span></div>
                                                        <div><?= htmlspecialchars(trim($r['CSTMSPPL_ID'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_PONO'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_CUSTOMERPARTNO'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= fmtDate($r['CONFIRM_DATE']) ?></div>
                                                        <div><?= fmtDate($r['CTM2_PODATE']) ?></div>
                                                        <div><?= fmtDate($r['REQUEST_DATE']) ?></div>
                                                        <div><?= fmtDate($r['CONFIRM_DATE']) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['ALLOY'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['TEMPER'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['SURFACE_GRADE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['METALLURGICAL_GRADE'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($r['THICKNESS'], 3) ?></div>
                                                        <div><?= fmtNum($r['WIDTH'], 2) ?></div>
                                                        <div><?= fmtNum($r['LENGTH'], 2) ?></div>
                                                        <div class="text-center"><?= htmlspecialchars(trim($r['CTM2_UOMDIMENSION'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div class="text-left"><?= htmlspecialchars(trim($r['CURRENCY_ID'])) ?></div>
                                                        <div><?= fmtNum($r['CTM2_PROVISIONALPRICE'], 2) ?></div>
                                                        <div><?= fmtNum($r['CTM2_ACTUALPRICE'], 2) ?></div>
                                                        <div></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div class="font-bold"><?= fmtNum($ordW, 0) ?></div>
                                                        <div><?= fmtNum($r['CTM2_REJECTWEIGHT'], 0) ?></div>
                                                        <div><?= fmtNum($r['CTM2_REPLACEWEIGHT'], 0) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_UOMWEIGHT'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_RELEASEWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_RELEASEPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_PRODUCEWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_PRODUCEPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_COLDMILLWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_COLDMILLPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($baW, 0) ?></div><div><?= fmtNum($baP, 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_TRANSFERWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_TRANSFERPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_STRETCHERWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_STRETCHERPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_CUTSHEETWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_CUTSHEETPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_SHEARWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_SHEARPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_PUNCHWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_PUNCHPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_ANNEALWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_ANNEALPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_SORTWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_SORTPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($r['CTM2_PACKWEIGHT'], 0) ?></div><div><?= fmtNum($r['CTM2_PACKPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($stkW, 0) ?></div><div><?= fmtNum($r['CTM2_STOCKPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right"><div><?= fmtNum($invW, 0) ?></div><div><?= fmtNum($r['CTM2_INVOICEPIECE'], 0) ?></div></td>
                                                    <td class="cell-stack text-right">
                                                        <div class="<?= $balOrder < 0 ? 'neg-val' : '' ?>"><?= fmtNum($balOrder, 0, false) ?></div>
                                                        <div></div>
                                                        <div></div>
                                                        <div><?= fmtNum($balStock, 0, true) ?></div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="row-grandtotal">
                                                <td colspan="6" class="text-right">GRAND TOTAL (WEIGHT / PIECE) :</td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['order_w'], 0, false) ?></div><div><?= fmtNum($tot['rej_w'], 0) ?></div><div><?= fmtNum($tot['rep_w'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['rel_w'], 0) ?></div><div><?= fmtNum($tot['rel_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['prd_w'], 0) ?></div><div><?= fmtNum($tot['prd_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['cm_w'], 0) ?></div><div><?= fmtNum($tot['cm_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['ba_w'], 0) ?></div><div><?= fmtNum($tot['ba_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['tr_w'], 0) ?></div><div><?= fmtNum($tot['tr_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['st_w'], 0) ?></div><div><?= fmtNum($tot['st_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['cs_w'], 0) ?></div><div><?= fmtNum($tot['cs_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['sh_w'], 0) ?></div><div><?= fmtNum($tot['sh_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['pu_w'], 0) ?></div><div><?= fmtNum($tot['pu_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['an_w'], 0) ?></div><div><?= fmtNum($tot['an_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['so_w'], 0) ?></div><div><?= fmtNum($tot['so_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['pk_w'], 0) ?></div><div><?= fmtNum($tot['pk_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['sk_w'], 0) ?></div><div><?= fmtNum($tot['sk_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['iv_w'], 0) ?></div><div><?= fmtNum($tot['iv_p'], 0) ?></div></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($tot['bal_ord'], 0, false) ?></div><div></div><div></div><div><?= fmtNum($tot['bal_stk'], 0) ?></div></td>
                                            </tr>
                                        </tfoot>
                                    </table>

                                <?php elseif ($reportType === 'PASS_DUE'): ?>
                                    <!-- ==================== REPORT 3: ORDER PASS DUE ==================== -->
                                    <?php
                                    $subOrd = 0; $subInv = 0; $subBal = 0;
                                    $grdOrd = 0; $grdInv = 0; $grdBal = 0;
                                    $totalRows = count($rows);
                                    ?>
                                    <table class="mats-report-table report-compact">
                                        <thead>
                                            <tr>
                                                <th>ITEM</th>
                                                <th>CUSTOMER</th>
                                                <th>SALEORDER NO</th>
                                                <th>STATUS</th>
                                                <th>PO NO.</th>
                                                <th>REQUEST<br>DATE</th>
                                                <th>AGING<br>DAY</th>
                                                <th>COIL<br>FROM</th>
                                                <th>PROD.</th>
                                                <th>ALLOY</th>
                                                <th>TEMPER</th>
                                                <th>SG</th>
                                                <th>MG</th>
                                                <th class="text-right">THICK</th>
                                                <th class="text-right">WIDTH</th>
                                                <th class="text-right">LENGTH</th>
                                                <th class="text-right">MIN<br>TOLERANCE</th>
                                                <th class="text-right">MIN ORDER<br>WEIGHT</th>
                                                <th class="text-right">ORDER<br>WEIGHT</th>
                                                <th class="text-right">SHIP<br>WEIGHT</th>
                                                <th class="text-right">BALANCE<br>WEIGHT</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $idx => $r): ?>
                                                <?php
                                                $currCust = trim($r['CSTMSPPL_ID']);
                                                $nextCust = ($idx + 1 < $totalRows) ? trim($rows[$idx + 1]['CSTMSPPL_ID']) : null;

                                                $ordW = (float)$r['CTM2_ORDERWEIGHT'];
                                                $invW = (float)$r['CTM2_INVOICEWEIGHT'];
                                                $balW = (float)$r['ORDER_BALANCEWEIGHT'];

                                                $subOrd += $ordW; $subInv += $invW; $subBal += $balW;
                                                $grdOrd += $ordW; $grdInv += $invW; $grdBal += $balW;
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?= $idx + 1 ?></td>
                                                    <td class="text-center font-bold"><?= htmlspecialchars($currCust) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['SALEORDER_NO']) . ' - ' . trim($r['SALEORDER_ITEM'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['CTM2_STATUS'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['CTM2_PONO'])) ?></td>
                                                    <td class="text-center"><?= fmtDate($r['REQUEST_DATE']) ?></td>
                                                    <td class="text-right"><?= number_format((int)$r['AGING_DAY']) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['COIL_FROM'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['PRODUCT_ID'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['ALLOY'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['TEMPER'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['SURFACE_GRADE'])) ?></td>
                                                    <td class="text-center"><?= htmlspecialchars(trim($r['METALLURGICAL_GRADE'])) ?></td>
                                                    <td class="text-right"><?= fmtNum($r['THICKNESS'], 3, false) ?></td>
                                                    <td class="text-right"><?= fmtNum($r['WIDTH'], 2, false) ?></td>
                                                    <td class="text-right"><?= fmtNum($r['LENGTH'], 2, false) ?></td>
                                                    <td class="text-right"><?= fmtNum($r['CTM2_MINTOLERANCE'], 0, false) ?></td>
                                                    <td class="text-right"><?= fmtNum($r['MIN_ORDERWEIGHT'], 0, false) ?></td>
                                                    <td class="text-right"><?= fmtNum($ordW, 0, false) ?></td>
                                                    <td class="text-right"><?= fmtNum($invW, 0, false) ?></td>
                                                    <td class="text-right font-bold"><?= fmtNum($balW, 0, false) ?></td>
                                                </tr>
                                                <?php if ($currCust !== $nextCust): ?>
                                                    <tr class="row-subtotal">
                                                        <td colspan="18" class="text-right">TOTAL (<?= htmlspecialchars($currCust) ?>)</td>
                                                        <td class="text-right"><?= fmtNum($subOrd, 0, false) ?></td>
                                                        <td class="text-right"><?= fmtNum($subInv, 0, false) ?></td>
                                                        <td class="text-right"><?= fmtNum($subBal, 0, false) ?></td>
                                                    </tr>
                                                    <?php $subOrd = 0; $subInv = 0; $subBal = 0; ?>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="row-grandtotal">
                                                <td colspan="18" class="text-right">GRAND TOTAL</td>
                                                <td class="text-right"><?= fmtNum($grdOrd, 0, false) ?></td>
                                                <td class="text-right"><?= fmtNum($grdInv, 0, false) ?></td>
                                                <td class="text-right"><?= fmtNum($grdBal, 0, false) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>

                                <?php elseif ($reportType === 'PRODUCT_OVERRUN'): ?>
                                    <!-- ==================== REPORT 4: PRODUCT OVERRUN ==================== -->
                                    <?php
                                    $totOrderW = 0; $totStockW = 0; $totNetW = 0; $totNetP = 0; $totCubic = 0;
                                    ?>
                                    <table class="mats-report-table report-medium">
                                        <thead>
                                            <tr>
                                                <th>NO.</th>
                                                <th>SALEORDER NO.<br>ORDER CATEGORY<br>STATUS</th>
                                                <th>CUSTOMER<br>PO NO.<br>JOB ORDER</th>
                                                <th>CUSTOMER PART NO.<br>END CUSTOMER NAME<br>END CUSTOMER PO</th>
                                                <th>PO DATE<br>REQ.DATE (SSD)<br>CON.DATE (ETD)</th>
                                                <th class="text-right">MIN TLR.<br>MIN ORDER</th>
                                                <th class="text-right">ORDER WT.<br>RELEASE WT.<br>PROD. WT.</th>
                                                <th class="text-right">STOCK WT.<br>INVOICE WT.<br>BALANCE WT.</th>
                                                <th>PRODUCT NO.<br>COIL NO.<br>STATUS</th>
                                                <th>COIL FROM<br>MATERIAL IN<br>PROD ID / MODEL</th>
                                                <th>ALLOY<br>TEMPER</th>
                                                <th>SG<br>MG<br>GRADE</th>
                                                <th>TS TEMP<br>FLATNESS G.<br>PAPER INT.</th>
                                                <th class="text-right">THICK<br>WIDTH<br>LENGTH</th>
                                                <th>PROD. DATE - WEEK<br>PACK DATE - WEEK</th>
                                                <th class="text-right">NET WEIGHT<br>NET PIECE</th>
                                                <th class="text-right">DIM. MM<br>WIDTH<br>LENGTH<br>HIGH</th>
                                                <th class="text-right">DIM. INCH<br>WIDTH<br>LENGTH<br>HIGH</th>
                                                <th class="text-right">CUBIC M.<br><br>ADGING</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $idx => $r): ?>
                                                <?php
                                                $ordW = (float)$r['CTM2_ORDERWEIGHT'];
                                                $minT = (float)$r['CTM2_MINTOLERANCE'];
                                                $minOrdW = $ordW - ($ordW * ($minT / 100.0));
                                                $invW = (float)$r['CTM2_INVOICEWEIGHT'];
                                                $balW = $ordW - $invW;

                                                $crStatus = trim((string)$r['CRSH_STATUS']);
                                                if ($crStatus === 'OP' || $crStatus === 'AC') {
                                                    $netP = (float)$r['CRSH_ACTUALPIECE'];
                                                    $netW = (float)$r['CRSH_ACTUALWEIGHT'];
                                                } else {
                                                    $netP = (float)$r['PACK_NETPIECE'];
                                                    $netW = (float)$r['PACK_NETWEIGHT'];
                                                }

                                                $dw1 = (float)$r['CRSH_DIMENSIONWIDTH'];
                                                $dl1 = (float)$r['CRSH_DIMENSIONLENGTH'];
                                                $dh1 = (float)$r['CRSH_DIMENSIONHIGH'];
                                                $dw2 = $dw1 / 25.4;
                                                $dl2 = $dl1 / 25.4;
                                                $dh2 = $dh1 / 25.4;
                                                $cubic = ($dw1 * $dl1 * $dh1) / 1000000000.0;

                                                $aging = 0;
                                                $prodWeek = calcWorkWeek($conn, $r['CRSH_ENDDATE'], $weekCache);
                                                if (!empty($r['CRSH_ENDDATE']) && strtotime($r['CRSH_ENDDATE']) > strtotime('1999-01-01')) {
                                                    $aging = floor(($todayTs - strtotime(date('Y-m-d', strtotime($r['CRSH_ENDDATE'])))) / 86400);
                                                }
                                                $packWeek = calcWorkWeek($conn, $r['PACK_DATE'], $weekCache);
                                                if (!empty($r['PACK_DATE']) && strtotime($r['PACK_DATE']) > strtotime('1999-01-01')) {
                                                    $aging = floor(($todayTs - strtotime(date('Y-m-d', strtotime($r['PACK_DATE'])))) / 86400);
                                                }

                                                $totOrderW += $ordW;
                                                $totStockW += (float)$r['CTM2_STOCKWEIGHT'];
                                                $totNetW   += $netW;
                                                $totNetP   += $netP;
                                                $totCubic  += $cubic;
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?= $idx + 1 ?></td>
                                                    <td class="cell-stack text-center">
                                                        <div class="font-bold"><?= htmlspecialchars(trim($r['SALEORDER_NO']) . ' : ' . trim($r['SALEORDER_ITEM'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['ORDER_CATEGORY'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_STATUS'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div class="font-bold"><?= htmlspecialchars(trim($r['CSTMSPPL_ID'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_PONO'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['JOB_ORDER'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['CTM2_CUSTOMERPARTNO'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_ENDCUSTOMERNAME'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_ENDCUSTOMERPO'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= fmtDate($r['CTM2_PODATE']) ?></div>
                                                        <div><?= fmtDate($r['REQUEST_DATE']) ?></div>
                                                        <div><?= fmtDate($r['CONFIRM_DATE']) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($minT, 0, false) ?></div>
                                                        <div><?= fmtNum($minOrdW, 0) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($ordW, 0) ?></div>
                                                        <div><?= fmtNum($r['CTM2_RELEASEWEIGHT'], 0) ?></div>
                                                        <div><?= fmtNum($r['CTM2_PRODUCEWEIGHT'], 0) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($r['CTM2_STOCKWEIGHT'], 0) ?></div>
                                                        <div><?= fmtNum($invW, 0) ?></div>
                                                        <div><?= fmtNum($balW, 0) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div class="font-bold"><?= htmlspecialchars(trim($r['PRODUCT_NO'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['COIL_NO'])) ?></div>
                                                        <div><?= htmlspecialchars($crStatus) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['COIL_FROM'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['MATERIAL_IN'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['PRODUCT_ID']) . ' ' . trim($r['PRODUCT_MODEL'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['ALLOY'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['TEMPER'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['SURFACE_GRADE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['METALLURGICAL_GRADE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['GRADE'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['T5_TEMPERATURE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['FLATNESS_GRADE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['PAPER_INTERLEAVE'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($r['THICKNESS'], 3) ?></div>
                                                        <div><?= fmtNum($r['WIDTH'], 2) ?></div>
                                                        <div><?= fmtNum($r['LENGTH'], 2) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= fmtDate($r['CRSH_ENDDATE']) ?><?= $prodWeek !== '' ? ' - ' . $prodWeek : '' ?></div>
                                                        <div><?= fmtDate($r['PACK_DATE']) ?><?= $packWeek !== '' ? ' - ' . $packWeek : '' ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div class="font-bold"><?= fmtNum($netW, 0, false) ?></div>
                                                        <div><?= fmtNum($netP, 0) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($dw1, 0) ?></div>
                                                        <div><?= fmtNum($dl1, 0) ?></div>
                                                        <div><?= fmtNum($dh1, 0) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($dw2, 2) ?></div>
                                                        <div><?= fmtNum($dl2, 2) ?></div>
                                                        <div><?= fmtNum($dh2, 2) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($cubic, 2) ?></div>
                                                        <div></div>
                                                        <div><?= $aging > 0 ? number_format($aging) : '' ?></div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="row-grandtotal">
                                                <td colspan="6" class="text-right">GRAND TOTAL :</td>
                                                <td class="text-right"><?= fmtNum($totOrderW, 0, false) ?></td>
                                                <td class="text-right"><?= fmtNum($totStockW, 0, false) ?></td>
                                                <td colspan="7"></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($totNetW, 0, false) ?></div><div><?= fmtNum($totNetP, 0, false) ?></div></td>
                                                <td colspan="2"></td>
                                                <td class="text-right"><?= fmtNum($totCubic, 2, false) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>

                                <?php elseif ($reportType === 'NEW_OVERRUN'): ?>
                                    <!-- ==================== REPORT 5: NEW ORDER & PRODUCT OVERRUN ==================== -->
                                    <?php
                                    $totOrdW = 0; $totNetW = 0; $totNetP = 0; $totCubic = 0;
                                    ?>
                                    <table class="mats-report-table report-wide">
                                        <thead>
                                            <tr>
                                                <th>NO.</th>
                                                <th>SALEORDER NO.<br>ORDER CATEGORY<br>CUSTOMER<br>STATUS</th>
                                                <th>PO NO.<br>CUSTOMER PART NO.<br>END CUSTOMER NAME<br>END CUSTOMER PO</th>
                                                <th>PO DATE<br>REQ.DATE (SSD)<br>CON.DATE (ETD)</th>
                                                <th class="text-right">MIN TLR.<br>MIN ORDER</th>
                                                <th class="text-right">PROD. WT.<br>INVOICE WT.<br>BALANCE WT.<br>RELEASE WT.</th>
                                                <th>JOB ORDER<br>STATUS</th>
                                                <th>COIL FROM<br>MATERIAL IN<br>PROD ID / MODEL</th>
                                                <th>ALLOY<br>TEMPER<br>GRADE<br>SG / MG</th>
                                                <th>TS TEMP<br>FLATNESS G.<br>PAPER INT.</th>
                                                <th class="text-right">THICKNESS<br>WIDTH<br>LENGTH</th>
                                                <th style="border-left: 2px solid #000;">PRODUCT NO.<br>SALEORDER NO.<br>JOB ORDER</th>
                                                <th>COIL NO.<br>COIL FROM<br>MATERIAL IN<br>PROD ID / MODEL</th>
                                                <th>ALLOY<br>TEMPER<br>GRADE<br>SG / MG</th>
                                                <th>TS TEMP<br>FLATNESS G.<br>PAPER INT.</th>
                                                <th class="text-right">THICKNESS<br>WIDTH<br>LENGTH</th>
                                                <th>PROD. DATE<br>PROD. WEEK<br>PACK DATE<br>PACK WEEK</th>
                                                <th class="text-right">NET WEIGHT<br>NET PIECE</th>
                                                <th class="text-right">DIM. (MM)<br>WIDTH<br>LENGTH<br>HIGH</th>
                                                <th class="text-right">DIM. (INCH)<br>WIDTH<br>LENGTH<br>HIGH</th>
                                                <th class="text-right">CUBIC M.<br><br>ADGING<br>STATUS</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rows as $idx => $r): ?>
                                                <?php
                                                $ordW = (float)$r['CTM2_ORDERWEIGHT'];
                                                $minT = (float)$r['CTM2_MINTOLERANCE'];
                                                $minOrdW = $ordW - ($ordW * ($minT / 100.0));
                                                $invW = (float)$r['CTM2_INVOICEWEIGHT'];
                                                $balW = $ordW - $invW;
                                                $isMatched = !empty($r['IS_MATCHED']);

                                                $netP = 0; $netW = 0; $dw1 = 0; $dl1 = 0; $dh1 = 0; $dw2 = 0; $dl2 = 0; $dh2 = 0; $cubic = 0; $aging = 0;
                                                $prodWeek = ''; $packWeek = ''; $crStatus = '';

                                                if ($isMatched) {
                                                    $crStatus = trim((string)$r['CRSH_STATUS']);
                                                    if ($crStatus === 'OP' || $crStatus === 'AC') {
                                                        $netP = (float)$r['CRSH_ACTUALPIECE'];
                                                        $netW = (float)$r['CRSH_ACTUALWEIGHT'];
                                                    } else {
                                                        $netP = (float)$r['PACK_NETPIECE'];
                                                        $netW = (float)$r['PACK_NETWEIGHT'];
                                                    }
                                                    $dw1 = (float)$r['CRSH_DIMENSIONWIDTH'];
                                                    $dl1 = (float)$r['CRSH_DIMENSIONLENGTH'];
                                                    $dh1 = (float)$r['CRSH_DIMENSIONHIGH'];
                                                    $dw2 = $dw1 / 25.4; $dl2 = $dl1 / 25.4; $dh2 = $dh1 / 25.4;
                                                    $cubic = ($dw1 * $dl1 * $dh1) / 1000000000.0;

                                                    $prodWeek = calcWorkWeek($conn, $r['CRSH_ENDDATE'], $weekCache);
                                                    $packWeek = calcWorkWeek($conn, $r['PACK_DATE'], $weekCache);

                                                    if (!empty($r['PACK_DATE']) && strtotime($r['PACK_DATE']) > strtotime('1999-01-01')) {
                                                        $aging = floor(($todayTs - strtotime(date('Y-m-d', strtotime($r['PACK_DATE'])))) / 86400);
                                                    }
                                                }

                                                $totOrdW  += $ordW;
                                                $totNetW  += $netW;
                                                $totNetP  += $netP;
                                                $totCubic += $cubic;
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?= $idx + 1 ?></td>
                                                    <td class="cell-stack text-center">
                                                        <div class="font-bold"><?= htmlspecialchars(trim($r['SALEORDER_NO']) . ' : ' . trim($r['SALEORDER_ITEM'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['ORDER_CATEGORY'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CSTMSPPL_ID'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_STATUS'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['CTM2_PONO'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_CUSTOMERPARTNO'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_ENDCUSTOMERNAME'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['CTM2_ENDCUSTOMERPO'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= fmtDate($r['CTM2_PODATE']) ?></div>
                                                        <div><?= fmtDate($r['REQUEST_DATE']) ?></div>
                                                        <div><?= fmtDate($r['CONFIRM_DATE']) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($minT, 0, false) ?></div>
                                                        <div><?= fmtNum($minOrdW, 0) ?></div>
                                                        <div><?= fmtNum($ordW, 0) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($r['CTM2_PRODUCEWEIGHT'], 0, false) ?></div>
                                                        <div><?= fmtNum($invW, 0, false) ?></div>
                                                        <div class="<?= $balW < 0 ? 'neg-val' : '' ?>"><?= fmtNum($balW, 0, false) ?></div>
                                                        <div><?= fmtNum($r['CTM2_RELEASEWEIGHT'], 0, false) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['JOB_ORDER'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['JOB_STATUS'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['COIL_FROM'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['MATERIAL_IN'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['PRODUCT_ID']) . ' ' . trim($r['PRODUCT_MODEL'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['ALLOY'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['TEMPER'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['GRADE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['SURFACE_GRADE']) . ' ' . trim($r['METALLURGICAL_GRADE'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-center">
                                                        <div><?= htmlspecialchars(trim($r['T5_TEMPERATURE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['FLATNESS_GRADE'])) ?></div>
                                                        <div><?= htmlspecialchars(trim($r['PAPER_INTERLEAVE'])) ?></div>
                                                    </td>
                                                    <td class="cell-stack text-right">
                                                        <div><?= fmtNum($r['THICKNESS'], 3) ?></div>
                                                        <div><?= fmtNum($r['WIDTH'], 2) ?></div>
                                                        <div><?= fmtNum($r['LENGTH'], 2) ?></div>
                                                    </td>

                                                    <!-- Matched Product Section -->
                                                    <?php if (!$isMatched): ?>
                                                        <td class="cell-stack text-center" style="border-left: 2px solid #000;">
                                                            <div class="not-found-badge">NOT FOUND</div>
                                                            <div>:</div>
                                                        </td>
                                                        <td colspan="4"></td>
                                                        <td class="text-center">01/01/1999</td>
                                                        <td colspan="4"></td>
                                                    <?php else: ?>
                                                        <td class="cell-stack text-center" style="border-left: 2px solid #000;">
                                                            <div class="font-bold"><?= htmlspecialchars(trim($r['PRODUCT_NO'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_SALEORDERNO']) . ' : ' . trim($r['PROD_SALEORDERITEM'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_JOBORDER'])) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-center">
                                                            <div><?= htmlspecialchars(trim($r['PROD_COILNO'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_COILFROM'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_MATERIALIN'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_PRODUCTID']) . ' ' . trim($r['PROD_PRODUCTMODEL'])) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-center">
                                                            <div><?= htmlspecialchars(trim($r['PROD_ALLOY'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_TEMPER'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_GRADE'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_SG']) . ' ' . trim($r['PROD_MG'])) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-center">
                                                            <div><?= htmlspecialchars(trim($r['PROD_T5TEMPERATURE'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_FLATNESSGRADE'])) ?></div>
                                                            <div><?= htmlspecialchars(trim($r['PROD_PAPERINTERLEAVE'])) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-right">
                                                            <div><?= fmtNum($r['PROD_THICKNESS'], 3) ?></div>
                                                            <div><?= fmtNum($r['PROD_WIDTH'], 2) ?></div>
                                                            <div><?= fmtNum($r['PROD_LENGTH'], 2) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-center">
                                                            <div><?= fmtDate($r['CRSH_ENDDATE']) ?></div>
                                                            <div><?= htmlspecialchars($prodWeek) ?></div>
                                                            <div><?= fmtDate($r['PACK_DATE']) ?></div>
                                                            <div><?= htmlspecialchars($packWeek) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-right">
                                                            <div class="font-bold"><?= fmtNum($netW, 0, false) ?></div>
                                                            <div><?= fmtNum($netP, 0) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-right">
                                                            <div><?= fmtNum($dw1, 0) ?></div>
                                                            <div><?= fmtNum($dl1, 0) ?></div>
                                                            <div><?= fmtNum($dh1, 0) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-right">
                                                            <div><?= fmtNum($dw2, 2) ?></div>
                                                            <div><?= fmtNum($dl2, 2) ?></div>
                                                            <div><?= fmtNum($dh2, 2) ?></div>
                                                        </td>
                                                        <td class="cell-stack text-right">
                                                            <div><?= fmtNum($cubic, 2) ?></div>
                                                            <div></div>
                                                            <div><?= $aging > 0 ? number_format($aging) : '' ?></div>
                                                            <div><?= htmlspecialchars($crStatus) ?></div>
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="row-grandtotal">
                                                <td colspan="4" class="text-right">GRAND TOTAL :</td>
                                                <td class="text-right"><?= fmtNum($totOrdW, 0, false) ?></td>
                                                <td colspan="12"></td>
                                                <td class="cell-stack text-right"><div><?= fmtNum($totNetW, 0, false) ?></div><div><?= fmtNum($totNetP, 0, false) ?></div></td>
                                                <td colspan="2"></td>
                                                <td class="text-right"><?= fmtNum($totCubic, 2, false) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php include 'include/content-footer.php'; ?>
    </div>
</div>

<script>
function updateFilterState() {
    const rpt = document.getElementById('cmbReport').value;
    const lblFrom = document.getElementById('lblDateFrom');
    const lblTo   = document.getElementById('lblDateTo');
    const dFrom   = document.getElementById('dtpProduceFrom');
    const dTo     = document.getElementById('dtpProduceTo');
    const soFrom  = document.getElementById('txtSaleOrderFrom');
    const soTo    = document.getElementById('txtSaleOrderTo');
    const prod    = document.getElementById('cmbProductID');
    const status  = document.getElementById('cmbStatusID');
    const hint    = document.getElementById('filterHint');

    // Reset default enabled
    dFrom.disabled = false; dTo.disabled = false;
    soFrom.disabled = false; soTo.disabled = false;
    prod.disabled = false; status.disabled = false;

    if (rpt === 'SCHEDULE_DATE') {
        lblFrom.textContent = 'Schedule Date From';
        lblTo.textContent   = 'Schedule Date To';
        hint.textContent    = 'กรองตาม Confirm Date (ETD) และช่วง Sale Order';
    } else if (rpt === 'PO_DATE') {
        lblFrom.textContent = 'P.O. Date From';
        lblTo.textContent   = 'P.O. Date To';
        hint.textContent    = 'กรองตาม P.O. Date และช่วง Sale Order';
    } else if (rpt === 'PASS_DUE') {
        lblFrom.textContent = 'P.O. Date From';
        lblTo.textContent   = 'P.O. Date To';
        dFrom.disabled = true; dTo.disabled = true;
        soFrom.disabled = true; soTo.disabled = true;
        status.disabled = true;
        hint.textContent = 'ดึงเฉพาะ Order สถานะ OP ที่เลยกำหนด Request Date (ยกเว้น WR)';
    } else if (rpt === 'PRODUCT_OVERRUN') {
        lblFrom.textContent = 'P.O. Date From';
        lblTo.textContent   = 'P.O. Date To';
        dFrom.disabled = true; dTo.disabled = true;
        soFrom.disabled = true; soTo.disabled = true;
        prod.disabled = true; status.disabled = true;
        hint.textContent = 'กรองได้เฉพาะ Customer และ P.O. No. (ดึงงาน Overrun ทั้งหมดยกเว้น WR)';
    } else if (rpt === 'NEW_OVERRUN') {
        lblFrom.textContent = 'P.O. Date From';
        lblTo.textContent   = 'P.O. Date To';
        prod.disabled = true; status.disabled = true;
        hint.textContent = 'เทียบ New Order (ตาม P.O. Date / SO) กับสต็อก Product Overrun ตามสเปก';
    }
}
document.addEventListener('DOMContentLoaded', updateFilterState);
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>