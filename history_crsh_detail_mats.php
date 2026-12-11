<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า PRODUCT_NO จาก URL (รองรับทั้ง PRODUCT_NO และ search_no)
$product_no = isset($_GET['PRODUCT_NO']) ? htmlspecialchars(trim($_GET['PRODUCT_NO']), ENT_QUOTES, 'UTF-8') : (isset($_GET['search_no']) ? htmlspecialchars(trim($_GET['search_no']), ENT_QUOTES, 'UTF-8') : '');

// ป้องกันกรณีไม่มี Session
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

$prod_data   = null;
$crsh_data   = null;
$coil_data   = null;
$btch_status = '-';
$defect_list = [];

if (!empty($product_no)) {
    // 1. Query ดึงข้อมูล Product Information จาก CRSHPROD1
    $sql_prod = "SELECT 
                    PRODUCT_NO, PRODUCT_REFERENCE, SALEORDER_NO, SALEORDER_ITEM, JOB_ORDER, MATERIAL_IN, CRSH_STATUS, PRODUCT_ID, PRODUCT_MODEL, ALLOY, TEMPER, GRADE, SURFACE_GRADE, METALLURGICAL_GRADE,
                    T5_TEMPERATURE, THICKNESS, WIDTH, LENGTH, WEIGHT_PIECE, CUT_WIDTH, CUT_LENGTH, CUT_WEIGHTPIECE, MATERIAL_CODE, CRSH_STACKNUMBER, CRSH_STACKHIGH, CRSH_STARTDATE, CRSH_ENDDATE,
                    CRSH_WORKPROCESS, CRSH_NEXTPROCESS, PAPER_INTERLEAVE, XYB_SPEED, PC_MINUTE, PHSC_REMARK, CRSH_OPERATOR1, CRSH_OPERATEDATE,
                    CRSH_PRODUCEPIECE, COIL_NO
                 FROM CRSHPROD1 
                 WHERE PRODUCT_NO = :product_no";
            
    $stmt_prod = $conn->prepare($sql_prod);
    $stmt_prod->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_prod->execute();
    $prod_data = $stmt_prod->fetch(PDO::FETCH_ASSOC);

    if ($prod_data) {
        // ดึง Batch Status จาก BTCHPROD0 ตาม PRODUCT_NO และ JOB_ORDER
        if (!empty($prod_data['JOB_ORDER'])) {
            $sql_btch = "SELECT BTCH_STATUS 
                         FROM BTCHPROD0 
                         WHERE PRODUCT_NO = :product_no AND JOB_ORDER = :job_order";
            $stmt_btch = $conn->prepare($sql_btch);
            $stmt_btch->bindParam(':product_no', $product_no, PDO::PARAM_STR);
            $stmt_btch->bindParam(':job_order', $prod_data['JOB_ORDER'], PDO::PARAM_STR);
            $stmt_btch->execute();
            $btch_row = $stmt_btch->fetch(PDO::FETCH_ASSOC);
            if ($btch_row && isset($btch_row['BTCH_STATUS'])) {
                $btch_status = $btch_row['BTCH_STATUS'];
            }
        }

        // 2. Query ดึงข้อมูล Coil Information จาก COILPROD1 และเชื่อม Remark จาก COILINSP1, CRSHINSP1
        if (!empty($prod_data['COIL_NO'])) {
            $sql_coil = "SELECT c.COIL_NO, c.PRODUCT_REFERENCE, c.ALLOY, c.TEMPER, c.GRADE, c.SURFACE_GRADE, c.METALLURGICAL_GRADE,
                                c.T5_TEMPERATURE, c.THICKNESS, c.WIDTH, c.COIL_ACTUALWEIGHT, c.COIL_PRODUCEWEIGHT, c.COIL_SCRAPWEIGHT,
                                c.COIL_SBPRODUCEWEIGHT, c.COIL_SBSCRAPWEIGHT, c.COIL_SBADJUSTWEIGHT,
                                c.COIL_ADJUSTWEIGHT, c.COIL_BALANCEWEIGHT,
                                i.OIN1_REMARK AS COIL_INSP_REMARK,
                                p.CIN1_REMARK AS PROD_INSP_REMARK
                         FROM COILPROD1 c
                         LEFT JOIN COILINSP1 i ON c.COIL_NO = i.COIL_NO
                         LEFT JOIN CRSHINSP1 p ON c.COIL_NO = p.COIL_NO
                         WHERE c.COIL_NO = :coil_no";

            $stmt_coil = $conn->prepare($sql_coil);
            $stmt_coil->bindParam(':coil_no', $prod_data['COIL_NO'], PDO::PARAM_STR);
            $stmt_coil->execute();
            $coil_data = $stmt_coil->fetch(PDO::FETCH_ASSOC);
        }
    }

    // 3. Query ดึงข้อมูล History Product Process จาก CRSHPROD1 (Total Pallet)
    $sql_crsh = "SELECT 
                    sum(CRSH_ACTUALWEIGHT) as totalAct, sum(CRSH_ACTUALPIECE) as totalActP,
                    sum(CRSH_PRODUCEWEIGHT) as totalPro, sum(CRSH_PRODUCEPIECE) as totalProP,
                    sum(CRSH_STRETCHERWEIGHT) as totalStr, sum(CRSH_STRETCHERPIECE) as totalStrP,
                    sum(CRSH_CUTSHEETWEIGHT) as totalcutsh, sum(CRSH_CUTSHEETPIECE) as totalPunP,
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
                WHERE PRODUCT_NO = :product_no";

    $stmt_crsh = $conn->prepare($sql_crsh);
    $stmt_crsh->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_crsh->execute();
    $crsh_data = $stmt_crsh->fetch(PDO::FETCH_ASSOC);

    // 4. Query ดึงข้อมูล Product Defect จาก CRSHINSP4
    $sql_defect = "SELECT PRODUCT_NO, DEFECT_ID, DEFECT_QTY 
                   FROM CRSHINSP4 
                   WHERE PRODUCT_NO = :product_no";

    $stmt_defect = $conn->prepare($sql_defect);
    $stmt_defect->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_defect->execute();
    $defect_list = $stmt_defect->fetchAll(PDO::FETCH_ASSOC);
}

// ฟังก์ชันช่วยจัดรูปแบบจำนวนชิ้น (Pcs)
function format_pcs($value) {
    if (function_exists('fmt0')) {
        return fmt0($value);
    }
    return number_format((float)($value ?? 0), 0);
}

// ฟังก์ชันช่วยจัดรูปแบบน้ำหนัก (Weight 2 ทศนิยม)
function format_wt($value) {
    if (function_exists('fmt2')) {
        return fmt2($value);
    }
    return number_format((float)($value ?? 0), 2);
}

// ฟังก์ชันช่วยจัดรูปแบบขนาด (Thickness 3 ทศนิยม)
function format_dim($value) {
    if (function_exists('fmt3')) {
        return fmt3($value);
    }
    return number_format((float)($value ?? 0), 3);
}
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Circle or Sheet Information</title>
    <?php include 'include/header.php';?>
    <link href="assets-graph/styles.css" rel="stylesheet" />

    <style>
        /* สไตล์หลักอ้างอิงจาก job_order_view_mats.php */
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
            padding: 14px 18px;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
        }
        .group-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .group-card-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .header-g1 { border-bottom-color: #93c5fd; }
        .header-g1 .group-card-title { color: #1d4ed8; }
        
        .header-g2 { border-bottom-color: #7dd3fc; }
        .header-g2 .group-card-title { color: #0369a1; }
        
        .header-g3 { border-bottom-color: #6ee7b7; }
        .header-g3 .group-card-title { color: #047857; }
        
        .header-g4 { border-bottom-color: #fca5a5; }
        .header-g4 .group-card-title { color: #b91c1c; }

        .f-view-box-accent {
            background-color: #eff6ff;
            border: 1px solid #93c5fd;
            border-radius: 4px;
            color: #1d4ed8;
            font-weight: 800;
            padding: 2px 10px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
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
            transition: all 0.2s;
        }
        .btn-act-back:hover { background-color: #334155; color: #fff; }

        /* ตารางจัดหมวดหมู่ Label สีน้ำเงิน */
        .sub-cat-title {
            font-size: 11px;
            font-weight: 800;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0 0 5px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .spec-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            table-layout: fixed;
        }
        .spec-table th {
            background-color: #f0f7ff;
            color: #1d4ed8;
            font-size: 10.5px;
            font-weight: 700;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-transform: uppercase;
            text-align: left;
            width: 11%;
        }
        .spec-table td {
            background-color: #ffffff;
            color: #0f172a;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            width: 14%;
            word-break: break-word;
        }
        .spec-table td.val-highlight {
            background-color: #eff6ff;
            color: #1d4ed8;
            font-weight: 800;
        }
        .spec-table td.val-stock {
            background-color: #ecfdf5;
            color: #059669;
            font-weight: 800;
        }
        .spec-table td.val-scrap {
            background-color: #fef2f2;
            color: #dc2626;
            font-weight: 800;
        }
        .spec-table td.val-num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .spec-table td.val-remark {
            font-family: monospace;
            font-weight: 600;
            background-color: #f8fafc;
            color: #334155;
        }
        .unit-tag {
            font-size: 10.5px;
            font-weight: 600;
            color: #64748b;
            margin-left: 3px;
        }

        .status-badge-ac {
            color: #059669;
            font-weight: 700;
            background-color: #ecfdf5;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #a7f3d0;
            font-size: 11px;
            display: inline-block;
        }

        /* ตาราง Defect */
        .table-responsive {
            border: none !important;
            margin-top: 4px;
        }
        .custom-job-table {
            border-collapse: collapse !important;
            width: 100% !important;
        }
        .custom-job-table thead th {
            background-color: #f0f7ff !important;
            color: #1d4ed8 !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            font-size: 11px !important;
            letter-spacing: 0.4px !important;
            padding: 7px 8px !important;
            border: 1px solid #cbd5e1 !important;
            text-align: left !important;
            white-space: nowrap !important;
        }
        .custom-job-table tbody td {
            padding: 6px 8px !important;
            vertical-align: middle !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            color: #1e293b !important;
            white-space: nowrap !important;
        }
        .custom-job-table tbody tr:hover {
            background-color: #f8fafc;
        }

        @media (max-width: 991px) {
            .spec-table { table-layout: auto; }
            .spec-table th, .spec-table td { width: auto; }
        }
    </style>
</head>
<body>

<div class="wrapper">

<?php $menu = 'HI';?>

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
                        Circle or Sheet Information & Traceability
                    </a>
                </div>
                <?php include 'include/navbar.php';?>
            </div>
        </nav>
        
        <div class="container-fluid" style="padding-top: 15px;">
            
            <!-- Top Action Bar -->
            <div class="group-card" style="padding: 8px 14px; margin-bottom: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <button type="button" class="btn-act-back" onclick="back_home()">
                            ⬅️ BACK TO LIST
                        </button>
                        <span style="font-weight: 700; font-size: 15px; color: #1e293b;">
                            PRODUCT NO: 
                            <a href="history_crsh_log_mats.php?func=<?php echo $folder_func ?>&pno=<?php echo htmlspecialchars($product_no); ?>" class="f-view-box-accent" style="text-decoration:none; margin-left:4px;">
                                <?php echo htmlspecialchars($product_no); ?>
                            </a>
                        </span>
                    </div>
                    <?php if ($prod_data): ?>
                    <div>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b; margin-right: 4px;">STATUS:</span>
                        <span class="status-badge-ac" style="font-size: 12px; padding: 3px 10px;">
                            <?php echo htmlspecialchars($prod_data['CRSH_STATUS'] ?? '-'); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$prod_data): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0;">
                        No details were found for Product No: <strong><?php echo htmlspecialchars($product_no); ?></strong>
                    </div>
                </div>
            <?php else: ?>

                <!-- 1. Product Information -->
                <div class="group-card">
                    <div class="group-card-header header-g1">
                        <h4 class="group-card-title">📌 1. Product Information</h4>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b;">
                            JOB ORDER: <strong style="color:#1d4ed8;"><?php echo htmlspecialchars($prod_data['JOB_ORDER'] ?? '-'); ?></strong>
                        </span>
                    </div>

                    <!-- หมวดหมู่ 1.1: Identification & Order Ref -->
                    <div class="sub-cat-title">1. Identification & Order Reference</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Product No.</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($prod_data['PRODUCT_NO'] ?? '-'); ?></td>
                                    <th>Product Ref.</th>
                                    <td><?php echo htmlspecialchars($prod_data['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                    <th>Sale Order No.</th>
                                    <td><?php echo htmlspecialchars($prod_data['SALEORDER_NO'] ?? '-'); ?></td>
                                    <th>Sale Order Item</th>
                                    <td><?php echo htmlspecialchars($prod_data['SALEORDER_ITEM'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Job Order</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($prod_data['JOB_ORDER'] ?? '-'); ?></td>
                                    <th>Material In</th>
                                    <td><?php echo htmlspecialchars($prod_data['MATERIAL_IN'] ?? '-'); ?></td>
                                    <th>Product ID</th>
                                    <td><?php echo htmlspecialchars($prod_data['PRODUCT_ID'] ?? '-'); ?></td>
                                    <th>Product Model</th>
                                    <td><?php echo htmlspecialchars($prod_data['PRODUCT_MODEL'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.2: Alloy & Dimensions -->
                    <div class="sub-cat-title">2. Alloy Specification & Dimensions</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Alloy</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($prod_data['ALLOY'] ?? '-'); ?></td>
                                    <th>Temper</th>
                                    <td><?php echo htmlspecialchars($prod_data['TEMPER'] ?? '-'); ?></td>
                                    <th>Grade</th>
                                    <td><?php echo htmlspecialchars($prod_data['GRADE'] ?? '-'); ?></td>
                                    <th>SG / MG</th>
                                    <td><?php echo htmlspecialchars(($prod_data['SURFACE_GRADE'] ?? '-').' / '.($prod_data['METALLURGICAL_GRADE'] ?? '-')); ?></td>
                                </tr>
                                <tr>
                                    <th>T5 Temp.</th>
                                    <td><?php echo htmlspecialchars($prod_data['T5_TEMPERATURE'] ?? '-'); ?></td>
                                    <th>Thickness</th>
                                    <td class="val-num"><?php echo format_dim($prod_data['THICKNESS']); ?></td>
                                    <th>Width</th>
                                    <td class="val-num"><?php echo format_wt($prod_data['WIDTH']); ?></td>
                                    <th>Length</th>
                                    <td class="val-num"><?php echo format_wt($prod_data['LENGTH']); ?></td>
                                </tr>
                                <tr>
                                    <th>Weight / Piece</th>
                                    <td class="val-num"><?php echo format_dim($prod_data['WEIGHT_PIECE']); ?></td>
                                    <th>Cut Width</th>
                                    <td class="val-num"><?php echo format_wt($prod_data['CUT_WIDTH']); ?></td>
                                    <th>Cut Length</th>
                                    <td class="val-num"><?php echo format_wt($prod_data['CUT_LENGTH']); ?></td>
                                    <th>Cut Wt. / Piece</th>
                                    <td class="val-num"><?php echo format_dim($prod_data['CUT_WEIGHTPIECE']); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.3: Stack & Process Routing -->
                    <div class="sub-cat-title">3. Stack & Process Routing</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Stack Number</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_STACKNUMBER'] ?? '-'); ?></td>
                                    <th>Stack High</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_STACKHIGH'] ?? '-'); ?></td>
                                    <th>Start Date</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_STARTDATE'] ?? '-'); ?></td>
                                    <th>End Date</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_ENDDATE'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Work Process</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_WORKPROCESS'] ?? '-'); ?></td>
                                    <th>Next Process</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_NEXTPROCESS'] ?? '-'); ?></td>
                                    <th>Paper Interleave</th>
                                    <td><?php echo htmlspecialchars($prod_data['PAPER_INTERLEAVE'] ?? '-'); ?></td>
                                    <th>Operator 1</th>
                                    <td><?php echo htmlspecialchars($prod_data['CRSH_OPERATOR1'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.4: Speed & Remark -->
                    <div class="sub-cat-title">4. Line Speed & Remarks</div>
                    <div class="table-responsive">
                        <table class="spec-table" style="margin-bottom: 0;">
                            <tbody>
                                <tr>
                                    <th>XYB Speed</th>
                                    <td class="val-num"><?php echo format_wt($prod_data['XYB_SPEED']); ?></td>
                                    <th>PC / Minute</th>
                                    <td class="val-num"><?php echo format_wt($prod_data['PC_MINUTE']); ?></td>
                                    <th>Remark</th>
                                    <td colspan="3" class="val-remark"><?php echo htmlspecialchars($prod_data['PHSC_REMARK'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. History Product Process -->
                <div class="group-card">
                    <div class="group-card-header header-g2">
                        <h4 class="group-card-title">⚙️ 2. History Product Process (Weight / Pieces)</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="spec-table" style="margin-bottom: 0;">
                            <tbody>
                                <tr>
                                    <th>Actual Qty</th>
                                    <td class="val-num val-highlight"><?php echo format_wt($crsh_data['totalAct'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalActP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Produce Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalPro'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalProP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Stretcher Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalStr'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalStrP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Cut Sheet Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalcutsh'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalPunP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                </tr>
                                <tr>
                                    <th>Shearing Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalsher'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalsherP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Punch Hole Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalPun'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalPunP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Batch Anneal Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalBatch'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalBatchP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Batch Status</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($btch_status !== '' ? $btch_status : '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Transfer Pallet Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totaltran'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totaltranP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Annealing Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalAnn'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalAnnP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Combine Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalCom'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalComP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Sorting Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['TotalSort'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['TotalSortP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                </tr>
                                <tr>
                                    <th>Takeout Qty</th>
                                    <td class="val-num"><?php echo format_wt($crsh_data['totalTake'] ?? 0); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($crsh_data['totalTakeP'] ?? 0); ?><span class="unit-tag">pcs</span></td>
                                    <th>Packing Qty</th>
                                    <td colspan="5" class="val-num val-stock" style="text-align:left;">
                                        <?php echo format_wt($crsh_data['totalPack'] ?? 0); ?><span class="unit-tag" style="color:#059669;">kg</span> / <?php echo format_pcs($crsh_data['totalPackP'] ?? 0); ?><span class="unit-tag" style="color:#059669;">pcs</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. Coil Information -->
                <div class="group-card">
                    <div class="group-card-header header-g3">
                        <h4 class="group-card-title">🌀 3. Coil Information</h4>
                        <?php if ($coil_data): ?>
                        <span style="font-size: 11px; font-weight: 700; color: #047857;">
                            COIL NO: <strong style="color:#0f172a;"><?php echo htmlspecialchars($coil_data['COIL_NO'] ?? '-'); ?></strong>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!$coil_data): ?>
                        <div style="color: #64748b; padding: 16px; text-align: center;">ไม่พบข้อมูล Coil อ้างอิงสำหรับ Product นี้</div>
                    <?php else: ?>
                        <div class="sub-cat-title">1. Coil Specification & Weights</div>
                        <div class="table-responsive">
                            <table class="spec-table">
                                <tbody>
                                    <tr>
                                        <th>Coil No.</th>
                                        <td class="val-highlight"><?php echo htmlspecialchars($coil_data['COIL_NO'] ?? '-'); ?></td>
                                        <th>Product Ref.</th>
                                        <td><?php echo htmlspecialchars($coil_data['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                        <th>Alloy</th>
                                        <td><?php echo htmlspecialchars($coil_data['ALLOY'] ?? '-'); ?></td>
                                        <th>Temper</th>
                                        <td><?php echo htmlspecialchars($coil_data['TEMPER'] ?? '-'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Grade</th>
                                        <td><?php echo htmlspecialchars($coil_data['GRADE'] ?? '-'); ?></td>
                                        <th>SG / MG</th>
                                        <td><?php echo htmlspecialchars(($coil_data['SURFACE_GRADE'] ?? '-').' / '.($coil_data['METALLURGICAL_GRADE'] ?? '-')); ?></td>
                                        <th>T5 Temp.</th>
                                        <td><?php echo htmlspecialchars(!empty($coil_data['T5_TEMPERATURE']) ? $coil_data['T5_TEMPERATURE'] : '-'); ?></td>
                                        <th>Thickness</th>
                                        <td class="val-num"><?php echo format_dim($coil_data['THICKNESS']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Width</th>
                                        <td class="val-num"><?php echo format_wt($coil_data['WIDTH']); ?></td>
                                        <th>Actual Weight</th>
                                        <td class="val-num"><?php echo format_wt($coil_data['COIL_ACTUALWEIGHT']); ?><span class="unit-tag">kg</span></td>
                                        <th>Produce Weight</th>
                                        <td class="val-num"><?php echo format_wt($coil_data['COIL_PRODUCEWEIGHT']); ?><span class="unit-tag">kg</span></td>
                                        <th>Scrap Weight</th>
                                        <td class="val-num val-scrap"><?php echo format_wt($coil_data['COIL_SCRAPWEIGHT']); ?><span class="unit-tag" style="color:#dc2626;">kg</span></td>
                                    </tr>
                                    <tr>
                                        <th>Adjust Weight</th>
                                        <td class="val-num"><?php echo format_wt($coil_data['COIL_ADJUSTWEIGHT']); ?><span class="unit-tag">kg</span></td>
                                        <th>Balance Weight</th>
                                        <td colspan="5" class="val-num val-stock" style="text-align:left;">
                                            <?php echo format_wt($coil_data['COIL_BALANCEWEIGHT']); ?><span class="unit-tag" style="color:#059669;">kg</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="sub-cat-title">2. Inspection Remarks</div>
                        <div class="table-responsive">
                            <table class="spec-table" style="margin-bottom: 0;">
                                <tbody>
                                    <tr>
                                        <th>Coil Inspect Remark</th>
                                        <td colspan="7" class="val-remark"><?php echo htmlspecialchars(!empty($coil_data['COIL_INSP_REMARK']) ? $coil_data['COIL_INSP_REMARK'] : '-'); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Product Inspect Remark</th>
                                        <td colspan="7" class="val-remark"><?php echo htmlspecialchars(!empty($coil_data['PROD_INSP_REMARK']) ? $coil_data['PROD_INSP_REMARK'] : '-'); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 4. Product Defect -->
                <div class="group-card">
                    <div class="group-card-header header-g4">
                        <h4 class="group-card-title">⚠️ 4. Product Defect Details</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-job-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center;">#</th>
                                    <th>Product No</th>
                                    <th style="text-align: center;">Defect ID</th>
                                    <th style="text-align: right;">Defect Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($defect_list)): ?>
                                    <tr>
                                        <td colspan="4" align="center" style="color: #64748b; padding: 16px;">
                                            No defect records found for this product.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($defect_list as $index => $df): ?>
                                        <tr>
                                            <td align="center"><?php echo $index + 1; ?></td>
                                            <td style="font-weight: 700; color: #2563eb;"><?php echo htmlspecialchars($df['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td align="center" style="font-weight: 700; color: #b91c1c;"><?php echo htmlspecialchars($df['DEFECT_ID'] ?? '-'); ?></td>
                                            <td align="right" style="font-weight: 700; color: #dc2626;"><?php echo format_pcs($df['DEFECT_QTY']); ?></td>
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

</body>
<?php include 'include/footer.php';?>

<script>
function back_home(){   
    var data_fun = document.getElementById("func").value;
    window.location.assign('history_crsh_log_mats.php?func='+encodeURIComponent(data_fun)); 
}
</script>
</html>