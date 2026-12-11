<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า PRODUCT_NO และ COIL_NO จาก URL (รองรับทั้ง PRODUCT_NO และ search_no)
$product_no = isset($_GET['PRODUCT_NO']) ? htmlspecialchars(trim($_GET['PRODUCT_NO']), ENT_QUOTES, 'UTF-8') : (isset($_GET['search_no']) ? htmlspecialchars(trim($_GET['search_no']), ENT_QUOTES, 'UTF-8') : '');
$coil_no    = isset($_GET['COIL_NO']) ? htmlspecialchars(trim($_GET['COIL_NO']), ENT_QUOTES, 'UTF-8') : '';

// ป้องกันกรณีไม่มี Session
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

// ตัวแปรสำหรับเก็บข้อมูลทั้ง 5 ส่วน
$pack_data        = null; // 1. Packing Information
$pallet_combine   = [];   // 2. List Pallet Combine
$pallet_split     = [];   // 3. List Pallet Split
$sort_data        = null; // 4. List Sort
$scrap_list       = [];   // 5. List Scrap

// ตัวแปรเช็คการมีอยู่ของแต่ละ Process ใน Pallet Split
$has_split_cols = [
    'actual'       => false,
    'produce'      => false,
    'combine'      => false,
    'anneal'       => false,
    'stretcher'    => false,
    'cutsheet'     => false,
    'shear'        => false,
    'punch'        => false,
    'batch_anneal' => false,
    'transfer'     => false,
    'sort'         => false,
    'pack'         => false,
];

if (!empty($product_no)) {

    /*** 0. ดึง WEIGHT_PIECE จาก CRSHPROD1 เพื่อใช้คำนวณ PACK_NETPIECE ***/
    $weight_piece = 0;
    $sql_crsh_base = "SELECT WEIGHT_PIECE, COIL_NO FROM CRSHPROD1 WHERE PRODUCT_NO = :product_no";
    $stmt_crsh_base = $conn->prepare($sql_crsh_base);
    $stmt_crsh_base->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_crsh_base->execute();
    $crsh_base = $stmt_crsh_base->fetch(PDO::FETCH_ASSOC);
    if ($crsh_base) {
        $weight_piece = floatval($crsh_base['WEIGHT_PIECE'] ?? 0);
        if (empty($coil_no) && !empty($crsh_base['COIL_NO'])) {
            $coil_no = $crsh_base['COIL_NO'];
        }
    }

    /*** 1. Packing Information (PACKPROD1) ***/
    $sql_pack = "SELECT TRANSFER_NO, TRANSFER_DATE, PACK_DATE, PACK_NETWEIGHT, PACK_PACKAGEWEIGHT, 
                        PACK_REMARK, PACK_OPERATOR1, PACK_OPERATEDATE, PACK_UPDATE, PACK_UPDATEDATE 
                 FROM PACKPROD1 WHERE PRODUCT_NO = :product_no";
    $stmt_pack = $conn->prepare($sql_pack);
    $stmt_pack->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_pack->execute();
    $row_pack = $stmt_pack->fetch(PDO::FETCH_ASSOC);

    if ($row_pack) {
        $net_weight     = floatval($row_pack['PACK_NETWEIGHT'] ?? 0);
        $package_weight = floatval($row_pack['PACK_PACKAGEWEIGHT'] ?? 0);
        
        $net_piece    = ($weight_piece != 0) ? round($net_weight / $weight_piece) : 0;
        $gross_weight = $net_weight + $package_weight;

        $pack_data = [
            'TRANSFER_NO'        => $row_pack['TRANSFER_NO'] ?? '-',
            'TRANSFER_DATE'      => $row_pack['TRANSFER_DATE'] ?? '-',
            'PACK_DATE'          => $row_pack['PACK_DATE'] ?? '-',
            'PACK_NETWEIGHT'     => $net_weight,
            'PACK_PACKAGEWEIGHT' => $package_weight,
            'PACK_NETPIECE'      => $net_piece,
            'PACK_GROSSWEIGHT'   => $gross_weight,
            'PACK_REMARK'        => $row_pack['PACK_REMARK'] ?? '-',
            'PACK_OPERATOR'      => trim(($row_pack['PACK_OPERATOR1'] ?? '') . " " . ($row_pack['PACK_OPERATEDATE'] ?? '')),
            'PACK_UPDATE'        => trim(($row_pack['PACK_UPDATE'] ?? '') . " " . ($row_pack['PACK_UPDATEDATE'] ?? ''))
        ];
    }

    /*** 2. List Pallet Combine (CMBNPROD1) ***/
    $sql_cmb = "SELECT PRODUCT_NO, PRODUCT_REFERENCE, CMBN_WEIGHT, CMBN_PIECE, CMBN_OPERATOR FROM CMBNPROD1 WHERE PRODUCT_NO = :product_no";
    $stmt_cmb = $conn->prepare($sql_cmb);
    $stmt_cmb->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_cmb->execute();
    $pallet_combine = $stmt_cmb->fetchAll(PDO::FETCH_ASSOC);

    /*** 3. List Pallet Split (CRSHPROD1) ***/
    $sql_split = "SELECT PRODUCT_NO, CRSH_WORKPROCESS, CRSH_NEXTPROCESS, 
                         WEIGHT_PIECE, CUT_WEIGHTPIECE, 
                         CRSH_ACTUALPIECE, CRSH_ACTUALWEIGHT, 
                         CRSH_PRODUCEWEIGHT, CRSH_PRODUCEPIECE, 
                         CRSH_COMBINEPIECE, CRSH_COMBINEWEIGHT, 
                         CRSH_ANNEALWEIGHT, CRSH_ANNEALPIECE, 
                         CRSH_STRETCHERWEIGHT, CRSH_STRETCHERPIECE, 
                         CRSH_CUTSHEETWEIGHT, CRSH_CUTSHEETPIECE, 
                         CRSH_SHEARWEIGHT, CRSH_SHEARPIECE, 
                         CRSH_PUNCHWEIGHT, CRSH_PUNCHPIECE, 
                         CRSH_BATCHANNEALWEIGHT, CRSH_BATCHANNEALPIECE, 
                         CRSH_TRANSFERWEIGHT, CRSH_TRANSFERPIECE, 
                         CRSH_SORTWEIGHT, CRSH_SORTPIECE, 
                         CRSH_PACKWEIGHT, CRSH_PACKPIECE 
                  FROM CRSHPROD1 WHERE PRODUCT_REFERENCE = :product_no";
    $stmt_split = $conn->prepare($sql_split);
    $stmt_split->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_split->execute();
    $pallet_split = $stmt_split->fetchAll(PDO::FETCH_ASSOC);

    // ตรวจสอบว่ามีข้อมูลในแต่ละคอลัมน์ของ Split หรือไม่ เพื่อแสดงเฉพาะคอลัมน์ที่มีข้อมูล
    foreach ($pallet_split as $r) {
        if (floatval($r['CRSH_ACTUALWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_ACTUALPIECE'] ?? 0) > 0) $has_split_cols['actual'] = true;
        if (floatval($r['CRSH_PRODUCEWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_PRODUCEPIECE'] ?? 0) > 0) $has_split_cols['produce'] = true;
        if (floatval($r['CRSH_COMBINEWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_COMBINEPIECE'] ?? 0) > 0) $has_split_cols['combine'] = true;
        if (floatval($r['CRSH_ANNEALWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_ANNEALPIECE'] ?? 0) > 0) $has_split_cols['anneal'] = true;
        if (floatval($r['CRSH_STRETCHERWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_STRETCHERPIECE'] ?? 0) > 0) $has_split_cols['stretcher'] = true;
        if (floatval($r['CRSH_CUTSHEETWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_CUTSHEETPIECE'] ?? 0) > 0) $has_split_cols['cutsheet'] = true;
        if (floatval($r['CRSH_SHEARWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_SHEARPIECE'] ?? 0) > 0) $has_split_cols['shear'] = true;
        if (floatval($r['CRSH_PUNCHWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_PUNCHPIECE'] ?? 0) > 0) $has_split_cols['punch'] = true;
        if (floatval($r['CRSH_BATCHANNEALWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_BATCHANNEALPIECE'] ?? 0) > 0) $has_split_cols['batch_anneal'] = true;
        if (floatval($r['CRSH_TRANSFERWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_TRANSFERPIECE'] ?? 0) > 0) $has_split_cols['transfer'] = true;
        if (floatval($r['CRSH_SORTWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_SORTPIECE'] ?? 0) > 0) $has_split_cols['sort'] = true;
        if (floatval($r['CRSH_PACKWEIGHT'] ?? 0) > 0 || floatval($r['CRSH_PACKPIECE'] ?? 0) > 0) $has_split_cols['pack'] = true;
    }

    /*** 4. List Sort (SORTPROD1) ***/
    $sql_sort = "SELECT SORT_ACCEPTWEIGHT, SORT_REJECTWEIGHT FROM SORTPROD1 WHERE PRODUCT_NO = :product_no";
    $stmt_sort = $conn->prepare($sql_sort);
    $stmt_sort->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_sort->execute();
    $sort_data = $stmt_sort->fetch(PDO::FETCH_ASSOC);

    /*** 5. List Scrap (CMBNSCRP1 & SCRPPROD1) ***/
    $sql_scrap = "SELECT B.PRODUCT_NO, A.PRODUCT_REFERENCE, A.REFERENCE_NO, B.COIL_NO, B.MATERIAL_IN, B.LINE_PROCESS, B.PROCESS,
                         B.SCRP_FROM, B.ALLOY, B.SCRP_WEIGHT, B.LOCATION_ID, B.SCRP_OPERATOR, B.SCRP_OPERATEDATE 
                  FROM CMBNSCRP1 AS A RIGHT OUTER JOIN SCRPPROD1 AS B ON A.PRODUCT_NO = B.PRODUCT_NO 
                  WHERE (A.PRODUCT_REFERENCE = :product_no) OR (B.COIL_NO = :coil_no AND :coil_no_check != '')";
    $stmt_scrap = $conn->prepare($sql_scrap);
    $stmt_scrap->bindParam(':product_no', $product_no, PDO::PARAM_STR);
    $stmt_scrap->bindParam(':coil_no', $coil_no, PDO::PARAM_STR);
    $stmt_scrap->bindParam(':coil_no_check', $coil_no, PDO::PARAM_STR);
    $stmt_scrap->execute();
    $scrap_list = $stmt_scrap->fetchAll(PDO::FETCH_ASSOC);
}

// ฟังก์ชันช่วยจัดรูปแบบตัวเลข
function format_pcs($value) {
    return function_exists('fmt0') ? fmt0($value) : number_format((float)($value ?? 0), 0);
}
function format_wt($value) {
    return function_exists('fmt2') ? fmt2($value) : number_format((float)($value ?? 0), 2);
}
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Shop Floor History</title>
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
            padding: 12px 16px; 
            margin-bottom: 12px; 
            border: 1px solid #cbd5e1;
        }
        .group-card-header {
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            border-bottom: 1.5px solid #cbd5e1; 
            padding-bottom: 6px; 
            margin-bottom: 10px;
        }
        .group-card-title {
            font-size: 12.5px; 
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
            margin-bottom: 2px;
            letter-spacing: 0.3px; 
            text-transform: uppercase; 
            display: block;
        }
        .f-view-box {
            background-color: #f8fafc; 
            border: 1px solid #cbd5e1; 
            border-radius: 4px;
            padding: 4px 8px; 
            font-size: 12px; 
            font-weight: 700; 
            color: #0f172a;
            min-height: 28px; 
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
        .f-view-box-danger {
            background-color: #fef2f2; 
            border-color: #fca5a5; 
            color: #b91c1c; 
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
            font-size: 10.5px; 
            font-weight: 700;
            padding: 5px 8px; 
            border: 1px solid #cbd5e1; 
            text-transform: uppercase;
            white-space: nowrap;
        }
        .cmp-table td { 
            padding: 4px 8px; 
            border: 1px solid #cbd5e1; 
            font-size: 11.5px; 
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
        }
        .cmp-table tfoot td {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 12px;
            font-weight: 800;
        }
        .cmp-table tbody tr:hover {
            background-color: #f1f5f9;
        }

        .proc-badge {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 4px;
            font-size: 10.5px;
            font-weight: 700;
            background-color: #e2e8f0;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .proc-badge-next {
            background-color: #e0f2fe;
            color: #0369a1;
            border-color: #7dd3fc;
        }
        .sub-section-divider {
            border-top: 1px dashed #cbd5e1;
            margin: 8px 0;
            padding-top: 6px;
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
                            SHOP FLOOR DETAILS: 
                            <a href="history_crsh_log_mats.php?func=<?php echo $folder_func ?>&pno=<?php echo $product_no ?>" style="color:#1d4ed8; text-decoration:underline;">
                                <?php echo htmlspecialchars($product_no); ?>
                            </a>
                        </span>
                    </div>
                    <?php if (!empty($coil_no)): ?>
                        <div class="f-view-box f-view-box-accent" style="height:26px; font-size:11.5px;">
                            COIL NO: <?php echo htmlspecialchars($coil_no); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($product_no)): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0; font-size: 13px;">
                        Please specify a valid <strong>PRODUCT_NO</strong>.
                    </div>
                </div>
            <?php else: ?>

                <!-- TOP SECTION: 2 COLUMNS (สไตล์เดียวกับ job_order_view_mats) -->
                <div class="row">
                    
                    <!-- ================= LEFT COLUMN: 1. PACKING INFORMATION ================= -->
                    <div class="col-md-6" style="padding-right: 6px;">
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">1. Packing Information</h4>
                                <?php if ($pack_data): ?>
                                    <span class="f-view-box f-view-box-success" style="height:22px; padding:0 8px; font-size:10.5px;">
                                        PACKED
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if (!$pack_data): ?>
                                <div style="padding: 24px 12px; text-align: center; color: #64748b; background-color: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; font-size: 12.5px; font-weight: 600;">
                                    ไม่พบข้อมูล Packing Information สำหรับ Product No. นี้
                                </div>
                            <?php else: ?>
                                <div class="row" style="margin-bottom: 6px;">
                                    <div class="col-xs-4">
                                        <span class="f-label">Transfer No.</span>
                                        <div class="f-view-box f-view-box-accent"><?php echo htmlspecialchars($pack_data['TRANSFER_NO']); ?></div>
                                    </div>
                                    <div class="col-xs-4">
                                        <span class="f-label">Transfer Date</span>
                                        <div class="f-view-box"><?php echo htmlspecialchars($pack_data['TRANSFER_DATE']); ?></div>
                                    </div>
                                    <div class="col-xs-4">
                                        <span class="f-label">Pack Date</span>
                                        <div class="f-view-box"><?php echo htmlspecialchars($pack_data['PACK_DATE']); ?></div>
                                    </div>
                                </div>

                                <!-- หมวดน้ำหนักและจำนวนชิ้น -->
                                <div class="sub-section-divider">
                                    <span class="f-label" style="color:#475569; margin-bottom:4px;">Weight & Piece Summary</span>
                                    <div class="row">
                                        <div class="col-xs-3" style="padding-right:4px;">
                                            <span class="f-label">Net Wt. (kg)</span>
                                            <div class="f-view-box"><?php echo format_wt($pack_data['PACK_NETWEIGHT']); ?></div>
                                        </div>
                                        <div class="col-xs-3" style="padding:0 4px;">
                                            <span class="f-label">Pkg Wt. (kg)</span>
                                            <div class="f-view-box"><?php echo format_wt($pack_data['PACK_PACKAGEWEIGHT']); ?></div>
                                        </div>
                                        <div class="col-xs-3" style="padding:0 4px;">
                                            <span class="f-label">Gross Wt. (kg)</span>
                                            <div class="f-view-box f-view-box-accent"><?php echo format_wt($pack_data['PACK_GROSSWEIGHT']); ?></div>
                                        </div>
                                        <div class="col-xs-3" style="padding-left:4px;">
                                            <span class="f-label">Net Pcs.</span>
                                            <div class="f-view-box f-view-box-success"><?php echo format_pcs($pack_data['PACK_NETPIECE']); ?></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- หมวดผู้บันทึกและหมายเหตุ -->
                                <div class="sub-section-divider" style="margin-bottom:0;">
                                    <div class="row" style="margin-bottom: 6px;">
                                        <div class="col-xs-6">
                                            <span class="f-label">Packing Operator</span>
                                            <div class="f-view-box"><?php echo htmlspecialchars($pack_data['PACK_OPERATOR'] !== '' ? $pack_data['PACK_OPERATOR'] : '-'); ?></div>
                                        </div>
                                        <div class="col-xs-6">
                                            <span class="f-label">User Update</span>
                                            <div class="f-view-box"><?php echo htmlspecialchars($pack_data['PACK_UPDATE'] !== '' ? $pack_data['PACK_UPDATE'] : '-'); ?></div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12">
                                            <span class="f-label">Pack Remark</span>
                                            <div class="f-view-box" style="font-family: monospace; font-size: 11.5px;">
                                                <?php echo htmlspecialchars($pack_data['PACK_REMARK'] !== '' ? $pack_data['PACK_REMARK'] : '-'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ================= RIGHT COLUMN: 2. SORTING & 3. PALLET COMBINE ================= -->
                    <div class="col-md-6" style="padding-left: 6px;">
                        
                        <!-- Group 2: Pallet Scrap from Sort -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">2. Pallet Sorting Summary</h4>
                            </div>

                            <div class="row">
                                <div class="col-xs-6">
                                    <span class="f-label">Accept Weight (kg.)</span>
                                    <div class="f-view-box f-view-box-success">
                                        <?php echo format_wt($sort_data['SORT_ACCEPTWEIGHT'] ?? 0); ?> kg.
                                    </div>
                                </div>
                                <div class="col-xs-6">
                                    <span class="f-label">Reject Weight / Scrap (kg.)</span>
                                    <div class="f-view-box f-view-box-danger">
                                        <?php echo format_wt($sort_data['SORT_REJECTWEIGHT'] ?? 0); ?> kg.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Group 3: List Pallet Combine -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">3. Pallet Combine List</h4>
                                <span style="font-size:10.5px; font-weight:700; color:#1d4ed8;">
                                    TOTAL: <?php echo count($pallet_combine); ?>
                                </span>
                            </div>

                            <div class="table-responsive">
                                <table class="cmp-table">
                                    <thead>
                                        <tr>
                                            <th style="text-align: center; width: 36px;">#</th>
                                            <th style="text-align: left;">Main Product</th>
                                            <th style="text-align: left;">Combined Ref</th>
                                            <th style="text-align: right;">Weight (kg.)</th>
                                            <th style="text-align: right;">Pieces</th>
                                            <th style="text-align: center;">Operator</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($pallet_combine)): ?>
                                            <tr>
                                                <td colspan="6" align="center" style="color: #64748b; padding: 12px;">
                                                    No pallet combine records found.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($pallet_combine as $idx => $row): ?>
                                                <tr>
                                                    <td align="center" style="color:#64748b;"><?php echo $idx + 1; ?></td>
                                                    <td style="font-weight: 700; color: #1d4ed8;"><?php echo htmlspecialchars($row['PRODUCT_NO'] ?? '-'); ?></td>
                                                    <td style="font-weight: 700; color: #0369a1;"><?php echo htmlspecialchars($row['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                                    <td align="right" style="font-weight: 700;"><?php echo format_wt($row['CMBN_WEIGHT']); ?></td>
                                                    <td align="right" style="font-weight: 700;"><?php echo format_pcs($row['CMBN_PIECE']); ?></td>
                                                    <td align="center"><?php echo htmlspecialchars($row['CMBN_OPERATOR'] ?? '-'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- BOTTOM SECTION 1: 4. LIST PALLET SPLIT (FULL WIDTH) -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title">4. Pallet Split List</h4>
                        <span style="font-size:11px; font-weight:700; color:#047857;">
                            TOTAL SPLIT RECORDS: <?php echo count($pallet_split); ?>
                        </span>
                    </div>

                    <div class="table-responsive" style="margin-top: 4px;">
                        <table class="cmp-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center; width: 36px;">#</th>
                                    <th style="text-align: left;">Product No</th>
                                    <th style="text-align: center;">Work Process</th>
                                    <th style="text-align: center;">Next Process</th>
                                    <th style="text-align: right;">Wt. / Pc</th>
                                    <th style="text-align: right;">Cut Wt. / Pc</th>
                                    
                                    <!-- แสดง Header เฉพาะคอลัมน์ที่มีข้อมูลมากกว่า 0 -->
                                    <?php if ($has_split_cols['actual']): ?><th style="text-align: right;">Actual (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['produce']): ?><th style="text-align: right;">Produce (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['combine']): ?><th style="text-align: right;">Combine (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['anneal']): ?><th style="text-align: right;">Anneal (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['stretcher']): ?><th style="text-align: right;">Stretcher (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['cutsheet']): ?><th style="text-align: right;">Cut Sheet (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['shear']): ?><th style="text-align: right;">Shear (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['punch']): ?><th style="text-align: right;">Punch (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['batch_anneal']): ?><th style="text-align: right;">Batch Anneal (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['transfer']): ?><th style="text-align: right;">Transfer (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['sort']): ?><th style="text-align: right;">Sort (Wt / Pcs)</th><?php endif; ?>
                                    <?php if ($has_split_cols['pack']): ?><th style="text-align: right;">Pack (Wt / Pcs)</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pallet_split)): ?>
                                    <tr>
                                        <td colspan="18" align="center" style="color: #64748b; padding: 15px;">
                                            No pallet split records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pallet_split as $idx => $row): ?>
                                        <tr>
                                            <td align="center" style="color:#64748b;"><?php echo $idx + 1; ?></td>
                                            <td style="font-weight: 700; color: #047857;"><?php echo htmlspecialchars($row['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td align="center"><span class="proc-badge"><?php echo htmlspecialchars($row['CRSH_WORKPROCESS'] ?? '-'); ?></span></td>
                                            <td align="center"><span class="proc-badge proc-badge-next"><?php echo htmlspecialchars($row['CRSH_NEXTPROCESS'] ?? '-'); ?></span></td>
                                            <td align="right"><?php echo format_wt($row['WEIGHT_PIECE']); ?></td>
                                            <td align="right"><?php echo format_wt($row['CUT_WEIGHTPIECE']); ?></td>

                                            <!-- แสดง Row Data เฉพาะคอลัมน์ที่ถูกเปิดการแสดงผล -->
                                            <?php if ($has_split_cols['actual']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_ACTUALWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_ACTUALPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['produce']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_PRODUCEWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_PRODUCEPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['combine']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_COMBINEWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_COMBINEPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['anneal']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_ANNEALWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_ANNEALPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['stretcher']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_STRETCHERWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_STRETCHERPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['cutsheet']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_CUTSHEETWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_CUTSHEETPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['shear']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_SHEARWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_SHEARPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['punch']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_PUNCHWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_PUNCHPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['batch_anneal']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_BATCHANNEALWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_BATCHANNEALPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['transfer']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_TRANSFERWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_TRANSFERPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['sort']): ?>
                                                <td align="right"><?php echo format_wt($row['CRSH_SORTWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_SORTPIECE']); ?> pcs.</td>
                                            <?php endif; ?>

                                            <?php if ($has_split_cols['pack']): ?>
                                                <td align="right" style="font-weight:700; color:#1d4ed8;"><?php echo format_wt($row['CRSH_PACKWEIGHT']); ?> kg. / <?php echo format_pcs($row['CRSH_PACKPIECE']); ?> pcs.</td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- BOTTOM SECTION 2: 5. SCRAP INFORMATION (FULL WIDTH) -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title">5. Scrap Information</h4>
                        <span style="font-size:11px; font-weight:700; color:#b91c1c;">
                            TOTAL SCRAP RECORDS: <?php echo count($scrap_list); ?>
                        </span>
                    </div>

                    <div class="table-responsive" style="margin-top: 4px;">
                        <table class="cmp-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center; width: 36px;">#</th>
                                    <th style="text-align: left;">Product No</th>
                                    <th style="text-align: left;">Product Ref</th>
                                    <th style="text-align: left;">Ref No</th>
                                    <th style="text-align: left;">Coil No</th>
                                    <th style="text-align: center;">Line Process</th>
                                    <th style="text-align: center;">Process</th>
                                    <th style="text-align: left;">Scrap From</th>
                                    <th style="text-align: center;">Alloy</th>
                                    <th style="text-align: right;">Scrap Wt. (kg.)</th>
                                    <th style="text-align: center;">Location</th>
                                    <th style="text-align: left;">Operator / Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($scrap_list)): ?>
                                    <tr>
                                        <td colspan="12" align="center" style="color: #64748b; padding: 15px;">
                                            No scrap records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php 
                                    $total_scrap_wt = 0;
                                    foreach ($scrap_list as $idx => $row): 
                                        $total_scrap_wt += floatval($row['SCRP_WEIGHT'] ?? 0);
                                    ?>
                                        <tr>
                                            <td align="center" style="color:#64748b;"><?php echo $idx + 1; ?></td>
                                            <td style="font-weight: 700; color: #b91c1c;"><?php echo htmlspecialchars($row['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($row['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($row['REFERENCE_NO'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($row['COIL_NO'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($row['LINE_PROCESS'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($row['PROCESS'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($row['SCRP_FROM'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($row['ALLOY'] ?? '-'); ?></td>
                                            <td align="right" style="font-weight: 700; color: #b91c1c;"><?php echo format_wt($row['SCRP_WEIGHT']); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($row['LOCATION_ID'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($row['SCRP_OPERATOR'] ?? '') . " " . ($row['SCRP_OPERATEDATE'] ?? ''))); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($scrap_list)): ?>
                                <tfoot>
                                    <tr>
                                        <td colspan="9" align="right" style="color:#475569;">TOTAL SCRAP WEIGHT (kg.)</td>
                                        <td align="right" style="color:#b91c1c; background-color:#fef2f2;"><?php echo format_wt($total_scrap_wt); ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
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