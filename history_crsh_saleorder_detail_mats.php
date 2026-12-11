<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า SALEORDER_NO และ JOB_ORDER จาก URL
$saleorder_no = isset($_GET['search_no']) ? htmlspecialchars(trim($_GET['search_no']), ENT_QUOTES, 'UTF-8') : (isset($_GET['SALEORDER_NO']) ? htmlspecialchars(trim($_GET['SALEORDER_NO']), ENT_QUOTES, 'UTF-8') : '');
$job_order    = isset($_GET['JOB_ORDER']) ? htmlspecialchars(trim($_GET['JOB_ORDER']), ENT_QUOTES, 'UTF-8') : (isset($_GET['job_order']) ? htmlspecialchars(trim($_GET['job_order']), ENT_QUOTES, 'UTF-8') : '');

// ป้องกันกรณีไม่มี Session
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

$so_data   = null;
$item_list = [];
$crsh_data = null;

if (!empty($saleorder_no)) {
    // 1. Query ดึงข้อมูล Sale Order Information จาก CSTMORDR1
    $sql_so = "SELECT 
                    SALEORDER_NO, SALEORDER_DATE, ORDER_CATEGORY, CSTMSPPL_ID, CTM1_PONO, CUSTOMS_CODE, CTM1_TOTALAMOUNT 
               FROM CSTMORDR1 
               WHERE SALEORDER_NO = :saleorder_no";
            
    $stmt_so = $conn->prepare($sql_so);
    $stmt_so->bindParam(':saleorder_no', $saleorder_no, PDO::PARAM_STR);
    $stmt_so->execute();
    $so_data = $stmt_so->fetch(PDO::FETCH_ASSOC);

    if ($so_data) {
        // 1.1 ดึง Name Customer จาก CSSPMSTR1
        if (!empty($so_data['CSTMSPPL_ID'])) {
            $sql_cust = "SELECT CSTMSPPL_ID, CONSIGNEE_COMPANY FROM CSSPMSTR1 WHERE CSTMSPPL_ID = :cstm_id";
            $stmt_cust = $conn->prepare($sql_cust);
            $stmt_cust->bindParam(':cstm_id', $so_data['CSTMSPPL_ID'], PDO::PARAM_STR);
            $stmt_cust->execute();
            $cust_row = $stmt_cust->fetch(PDO::FETCH_ASSOC);
            $so_data['CONSIGNEE_COMPANY'] = $cust_row['CONSIGNEE_COMPANY'] ?? '-';
        } else {
            $so_data['CONSIGNEE_COMPANY'] = '-';
        }

        // 1.2 ดึง Description ของ ORDER CATEGORY จาก ODCTMSTR1
        if (!empty($so_data['ORDER_CATEGORY'])) {
            $sql_cat = "SELECT ORDER_CATEGORY, DESCRIPTION FROM ODCTMSTR1 WHERE ORDER_CATEGORY = :order_cat";
            $stmt_cat = $conn->prepare($sql_cat);
            $stmt_cat->bindParam(':order_cat', $so_data['ORDER_CATEGORY'], PDO::PARAM_STR);
            $stmt_cat->execute();
            $cat_row = $stmt_cat->fetch(PDO::FETCH_ASSOC);
            $so_data['DESCRIPTION'] = $cat_row['DESCRIPTION'] ?? '-';
        } else {
            $so_data['DESCRIPTION'] = '-';
        }
    }

    // 2. Query ดึงข้อมูล Sale Order Item List จาก CRSHPROD1
    $where_item = "WHERE SALEORDER_NO = :saleorder_no";
    if (!empty($job_order)) {
        $where_item .= " AND JOB_ORDER = :job_order";
    }

    $sql_item = "SELECT 
                    PRODUCT_NO, PRODUCT_ID, ALLOY, TEMPER, GRADE, SURFACE_GRADE, METALLURGICAL_GRADE,
                    THICKNESS, WIDTH, LENGTH, CRSH_PRODUCEWEIGHT, CRSH_PRODUCEPIECE, CRSH_STATUS, JOB_ORDER
                 FROM CRSHPROD1 
                 {$where_item}
                 ORDER BY CRSH_STARTDATE DESC";

    $stmt_item = $conn->prepare($sql_item);
    $stmt_item->bindParam(':saleorder_no', $saleorder_no, PDO::PARAM_STR);
    if (!empty($job_order)) {
        $stmt_item->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    }
    $stmt_item->execute();
    $item_list = $stmt_item->fetchAll(PDO::FETCH_ASSOC);

    // 3. Query ดึงข้อมูล History Product Process (Sale Order) จาก CRSHPROD1
    // แก้ไข alias totalcutshP ให้ไม่ซ้ำกับ totalPunP
    $sql_crsh = "SELECT 
                    sum(CRSH_ACTUALWEIGHT) as totalAct, sum(CRSH_ACTUALPIECE) as totalActP,
                    sum(CRSH_PRODUCEWEIGHT) as totalPro, sum(CRSH_PRODUCEPIECE) as totalProP,
                    sum(CRSH_STRETCHERWEIGHT) as totalStr, sum(CRSH_STRETCHERPIECE) as totalStrP,
                    sum(CRSH_CUTSHEETWEIGHT) as totalcutsh, sum(CRSH_CUTSHEETPIECE) as totalcutshP,
                    sum(CRSH_SHEARWEIGHT) as totalsher, sum(CRSH_SHEARPIECE) as totalsherP,
                    sum(CRSH_PUNCHWEIGHT) as totalPun, sum(CRSH_PUNCHPIECE) as totalPunP,
                    sum(CRSH_BATCHANNEALWEIGHT) as totalBatch, sum(CRSH_BATCHANNEALPIECE) as totalBatchP,
                    sum(CRSH_TRANSFERWEIGHT) as totaltran, sum(CRSH_TRANSFERPIECE) as totaltranP,
                    sum(CRSH_ANNEALWEIGHT) as totalAnn, sum(CRSH_ANNEALPIECE) as totalAnnP,
                    sum(CRSH_COMBINEWEIGHT) as totalCom, sum(CRSH_COMBINEPIECE) as totalComP,
                    sum(CRSH_SORTWEIGHT) as TotalSort, sum(CRSH_SORTPIECE) as TotalSortP,
                    sum(CRSH_TAKEOUTWEIGHT) as totalTake, sum(CRSH_TAKEOUTPIECE) as totalTakeP,
                    sum(CRSH_PACKWEIGHT) as totalPack, sum(CRSH_PACKPIECE) as totalPackP
                FROM CRSHPROD1 
                WHERE SALEORDER_NO = :saleorder_no";

    $stmt_crsh = $conn->prepare($sql_crsh);
    $stmt_crsh->bindParam(':saleorder_no', $saleorder_no, PDO::PARAM_STR);
    $stmt_crsh->execute();
    $crsh_data = $stmt_crsh->fetch(PDO::FETCH_ASSOC);
}

// ฟังก์ชันช่วยจัดรูปแบบตัวเลข
function format_pcs($value) {
    return function_exists('fmt0') ? fmt0($value) : number_format((float)($value ?? 0), 0);
}
function format_wt($value) {
    return function_exists('fmt2') ? fmt2($value) : number_format((float)($value ?? 0), 2);
}
function format_dim($value) {
    return function_exists('fmt3') ? fmt3($value) : number_format((float)($value ?? 0), 3);
}
function format_num($value) {
    return function_exists('fmt2') ? fmt2($value) : number_format((float)($value ?? 0), 2);
}
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Sale Order History</title>
    <?php include 'include/header.php';?>
    <link href="assets-graph/styles.css" rel="stylesheet" />

    <style>
        /* สไตล์อ้างอิงจาก job_order_view_mats.php */
        body { 
            font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif;
            background-color: #f1f5f9; 
            color: #1e293b; 
            -webkit-font-smoothing: antialiased;
        }
        .main-panel { background-color: #f1f5f9 !important; }
        .main-panel .content { padding: 14px 18px !important; }
        
        .group-card {
            background: #ffffff; 
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            padding: 14px 16px; 
            margin-bottom: 12px; 
            border: 1px solid #cbd5e1;
        }
        .group-card-header {
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            border-bottom: 1.5px solid #cbd5e1; 
            padding-bottom: 6px; 
            margin-bottom: 12px;
        }
        .group-card-title {
            font-size: 13px; 
            font-weight: 700; 
            color: #1e293b;
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            margin: 0;
        }

        .f-label {
            font-size: 10.5px; 
            font-weight: 700; 
            color: #1d4ed8; 
            margin-bottom: 3px;
            letter-spacing: 0.3px; 
            text-transform: uppercase; 
            display: block;
        }
        .f-view-box {
            background-color: #f8fafc; 
            border: 1px solid #cbd5e1; 
            border-radius: 4px;
            padding: 5px 8px; 
            font-size: 12.5px; 
            font-weight: 700; 
            color: #0f172a;
            min-height: 30px; 
            display: flex; 
            align-items: center;
            word-break: break-word;
        }
        .f-view-box-accent {
            background-color: #eff6ff; 
            border-color: #93c5fd; 
            color: #1d4ed8; 
            font-weight: 800;
        }
        .f-view-box-success {
            background-color: #ecfdf5; 
            border-color: #6ee7b7; 
            color: #047857; 
            font-weight: 800;
        }

        .btn-act-back {
            background-color: #475569; 
            color: #fff; 
            font-weight: 600; 
            font-size: 12px;
            height: 32px; 
            padding: 0 14px; 
            border-radius: 6px; 
            border: none; 
            cursor: pointer; 
            text-decoration: none;
            display: inline-flex; 
            align-items: center; 
            gap: 4px;
            transition: background-color 0.15s;
        }
        .btn-act-back:hover { background-color: #334155; color: #fff; }

        /* ตารางสไตล์ cmp-table จาก job_order_view_mats */
        .cmp-table { width: 100%; border-collapse: collapse; }
        .cmp-table th {
            background-color: #f8fafc; 
            color: #475569; 
            font-size: 11px; 
            font-weight: 700;
            padding: 6px 8px; 
            border: 1px solid #cbd5e1; 
            text-transform: uppercase;
            white-space: nowrap;
        }
        .cmp-table td { 
            padding: 5px 8px; 
            border: 1px solid #cbd5e1; 
            font-size: 12px; 
            font-weight: 600;
            color: #1e293b;
        }
        .cmp-table tbody tr:hover {
            background-color: #f1f5f9;
        }
        /* แถวแบ่งหมวดหมู่ในตาราง Process */
        .cat-divider td {
            background-color: #e2e8f0 !important;
            color: #334155 !important;
            font-size: 10.5px !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 3px 8px !important;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
    </style>
</head>
<body>

<div class="wrapper">
    <?php $menu = 'HI'; ?>
    <?php 
    if (!empty($folder_func) && !empty($group_func)) {
        include 'include/'.$folder_func.'/navigation.php'; 
    }
    ?>

    <div class="main-panel">
        <nav class="navbar navbar-default navbar-fixed">
            <div class="container-fluid">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navigation-example-2">
                        <span class="sr-only">Toggle navigation</span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </button>
                    <a class="navbar-brand" style="font-weight:700; color:#1e293b; font-size: 18px;" href="history_crsh_log_mats.php?func=<?php echo $folder_func ?>">
                        Circle or Sheet Information
                    </a>
                </div>
                <?php include 'include/navbar.php';?>
            </div>
        </nav>
        
        <div class="container-fluid" style="padding-top: 15px;">
            
            <!-- Top Action Bar -->
            <div class="group-card" style="padding: 8px 14px; margin-bottom: 12px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div style="display:flex; align-items:center; gap: 10px;">
                        <button type="button" class="btn-act-back" onclick="back_home()">
                            ⬅️ BACK
                        </button>
                        <span style="font-weight:700; font-size:15px; color:#1e293b;">
                            SALE ORDER DETAILS: 
                            <a href="history_crsh_log_mats.php?func=<?php echo $folder_func ?>&pno=<?php echo $saleorder_no ?>" style="color:#1d4ed8; text-decoration:underline;">
                                <?php echo htmlspecialchars($saleorder_no); ?>
                            </a>
                        </span>
                    </div>
                    <?php if (!empty($job_order)): ?>
                        <div class="f-view-box f-view-box-accent" style="height:26px; font-size:11.5px;">
                            FILTER JOB: <?php echo htmlspecialchars($job_order); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$so_data): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0; font-size: 13px;">
                        No details were found for Sale Order No: <strong><?php echo htmlspecialchars($saleorder_no); ?></strong>
                    </div>
                </div>
            <?php else: ?>

                <!-- TOP SECTION: 2 COLUMNS (เหมือน job_order_view_mats) -->
                <div class="row">
                    
                    <!-- ================= LEFT COLUMN: 1. SALE ORDER INFORMATION ================= -->
                    <div class="col-md-6" style="padding-right: 6px;">
                        
                        <!-- Group 1.1: Order & Customer Identification -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">1. Sale Order & Customer Information</h4>
                                <span class="f-view-box f-view-box-accent" style="height:22px; padding:0 8px; font-size:11px;">
                                    <?php echo htmlspecialchars($so_data['ORDER_CATEGORY'] ?? '-'); ?>
                                </span>
                            </div>

                            <div class="row" style="margin-bottom: 8px;">
                                <div class="col-xs-6">
                                    <span class="f-label">Sale Order No.</span>
                                    <div class="f-view-box f-view-box-accent"><?php echo htmlspecialchars($so_data['SALEORDER_NO'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-6">
                                    <span class="f-label">Sale Order Date</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($so_data['SALEORDER_DATE'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row" style="margin-bottom: 8px;">
                                <div class="col-xs-4">
                                    <span class="f-label">Customer ID</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($so_data['CSTMSPPL_ID'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-8">
                                    <span class="f-label">Customer Name</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($so_data['CONSIGNEE_COMPANY'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row" style="margin-bottom: 8px;">
                                <div class="col-xs-6">
                                    <span class="f-label">Purchase Order No. (P.O.)</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($so_data['CTM1_PONO'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-6">
                                    <span class="f-label">Customs Code</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($so_data['CUSTOMS_CODE'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-xs-7">
                                    <span class="f-label">Order Category Description</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($so_data['DESCRIPTION'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-5">
                                    <span class="f-label">Total Amount</span>
                                    <div class="f-view-box f-view-box-success" style="justify-content: flex-end;">
                                        <?php echo format_num($so_data['CTM1_TOTALAMOUNT']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- ================= RIGHT COLUMN: 2. HISTORY PRODUCT PROCESS (TABLE GROUPED) ================= -->
                    <div class="col-md-6" style="padding-left: 6px;">
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">2. History Product Process Summary (Sale Order)</h4>
                                <span style="font-size:11px; font-weight:700; color:#64748b;">ALL JOBS TOTAL</span>
                            </div>

                            <table class="cmp-table">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;">Process Stage</th>
                                        <th style="width:120px; text-align:right;">Weight (kg.)</th>
                                        <th style="width:100px; text-align:right;">Pieces (Pcs.)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- หมวด 1: Primary Input & Production -->
                                    <tr class="cat-divider"><td colspan="3">A. Input & Production Output</td></tr>
                                    <tr style="background-color:#eff6ff;">
                                        <td style="color:#1d4ed8; font-weight:700;">Actual Qty</td>
                                        <td align="right" style="color:#1d4ed8; font-weight:700;"><?php echo format_wt($crsh_data['totalAct'] ?? 0); ?></td>
                                        <td align="right" style="color:#1d4ed8; font-weight:700;"><?php echo format_pcs($crsh_data['totalActP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Produce Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalPro'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalProP'] ?? 0); ?></td>
                                    </tr>

                                    <!-- หมวด 2: Cutting, Forming & Punching -->
                                    <tr class="cat-divider"><td colspan="3">B. Cutting, Forming & Punching</td></tr>
                                    <tr>
                                        <td>Stretcher Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalStr'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalStrP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Cut Sheet Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalcutsh'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalcutshP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Shearing Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalsher'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalsherP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Punch Hole Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalPun'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalPunP'] ?? 0); ?></td>
                                    </tr>

                                    <!-- หมวด 3: Thermal Treatment & Transfer -->
                                    <tr class="cat-divider"><td colspan="3">C. Thermal Treatment & Transfer</td></tr>
                                    <tr>
                                        <td>Batch Anneal Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalBatch'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalBatchP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Annealing Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalAnn'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalAnnP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Transfer Pallet Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totaltran'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totaltranP'] ?? 0); ?></td>
                                    </tr>

                                    <!-- หมวด 4: Finishing, Sorting & Packing -->
                                    <tr class="cat-divider"><td colspan="3">D. Finishing, Sorting & Packing</td></tr>
                                    <tr>
                                        <td>Combine Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalCom'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalComP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Sorting Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['TotalSort'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['TotalSortP'] ?? 0); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Takeout Qty</td>
                                        <td align="right"><?php echo format_wt($crsh_data['totalTake'] ?? 0); ?></td>
                                        <td align="right"><?php echo format_pcs($crsh_data['totalTakeP'] ?? 0); ?></td>
                                    </tr>
                                    <tr style="background-color:#ecfdf5;">
                                        <td style="color:#047857; font-weight:700;">Packing Qty</td>
                                        <td align="right" style="color:#047857; font-weight:700;"><?php echo format_wt($crsh_data['totalPack'] ?? 0); ?></td>
                                        <td align="right" style="color:#047857; font-weight:700;"><?php echo format_pcs($crsh_data['totalPackP'] ?? 0); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM SECTION: 3. SALE ORDER ITEM LIST (FULL WIDTH) -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title">
                            3. Sale Order Item List 
                            <span style="font-weight: 600; color: #64748b; text-transform: none;">
                                (Refer: <?php echo htmlspecialchars($saleorder_no); ?><?php echo !empty($job_order) ? ' / Job: ' . htmlspecialchars($job_order) : ''; ?>)
                            </span>
                        </h4>
                        <span style="font-size:11px; font-weight:700; color:#1d4ed8;">
                            TOTAL ITEMS: <?php echo count($item_list); ?>
                        </span>
                    </div>

                    <div class="table-responsive" style="margin-top: 4px;">
                        <table class="cmp-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center; width: 40px;">#</th>
                                    <th style="text-align: left;">Product No</th>
                                    <th style="text-align: left;">Job Order</th>
                                    <th style="text-align: center;">Product ID</th>
                                    <th style="text-align: center;">Alloy</th>
                                    <th style="text-align: center;">Temper</th>
                                    <th style="text-align: center;">Grade</th>
                                    <th style="text-align: center;">SG</th>
                                    <th style="text-align: center;">MG</th>
                                    <th style="text-align: right;">Thickness</th>
                                    <th style="text-align: right;">Width</th>
                                    <th style="text-align: right;">Length</th>
                                    <th style="text-align: right;">Produce Wt. (kg)</th>
                                    <th style="text-align: right;">Produce Pcs.</th>
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($item_list)): ?>
                                    <tr>
                                        <td colspan="15" align="center" style="color: #64748b; padding: 16px;">
                                            No item records found for this sale order.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($item_list as $index => $item): ?>
                                        <tr>
                                            <td align="center" style="color:#64748b;"><?php echo $index + 1; ?></td>
                                            <td style="font-weight: 700; color: #1d4ed8; white-space: nowrap;"><?php echo htmlspecialchars($item['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td style="font-weight: 700; color: #0369a1; white-space: nowrap;"><?php echo htmlspecialchars($item['JOB_ORDER'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($item['PRODUCT_ID'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($item['ALLOY'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($item['TEMPER'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($item['GRADE'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($item['SURFACE_GRADE'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($item['METALLURGICAL_GRADE'] ?? '-'); ?></td>
                                            <td align="right"><?php echo format_dim($item['THICKNESS']); ?></td>
                                            <td align="right"><?php echo format_wt($item['WIDTH']); ?></td>
                                            <td align="right"><?php echo format_wt($item['LENGTH']); ?></td>
                                            <td align="right" style="font-weight: 700;"><?php echo format_wt($item['CRSH_PRODUCEWEIGHT']); ?></td>
                                            <td align="right" style="font-weight: 700;"><?php echo format_pcs($item['CRSH_PRODUCEPIECE']); ?></td>
                                            <td align="center">
                                                <span class="status-badge"><?php echo htmlspecialchars($item['CRSH_STATUS'] ?? '-'); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php endif; ?>

        </div>

        <input type="hidden" id="func" name="func" value="<?php echo $folder_func;?>" />
        <?php include 'include/content-footer.php';?>
    </div>
</div>

<?php include 'include/footer.php';?>

<script>
function back_home(){   
    var data_fun = document.getElementById("func").value;
    window.location.assign('history_crsh_log_mats.php?func='+encodeURIComponent(data_fun)); 
}
</script>
</body>
</html>