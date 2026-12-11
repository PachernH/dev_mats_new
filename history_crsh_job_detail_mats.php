<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า JOB_ORDER จาก URL (รองรับทั้ง search_no และ JOB_ORDER)
$job_order = isset($_GET['search_no']) ? htmlspecialchars(trim($_GET['search_no']), ENT_QUOTES, 'UTF-8') : (isset($_GET['JOB_ORDER']) ? htmlspecialchars(trim($_GET['JOB_ORDER']), ENT_QUOTES, 'UTF-8') : '');

// ป้องกันกรณีไม่มี Session
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

$job_data   = null;
$job_items  = [];
$crsh_data  = null;
$batch_list = [];

if (!empty($job_order)) {
    // 1. Query ดึงข้อมูล JOB Information จาก JOBORDER1
    $sql_job = "SELECT 
                    JOB_ORDER, JOB_STATUS, ALLOY, TEMPER, PRODUCE_TEMPER1, PRODUCE_TEMPER2, GRADE, PRODUCE_GRADE1, PRODUCE_GRADE2,
                    SURFACE_GRADE, METALLURGICAL_GRADE, T5_TEMPERATURE, FLATNESS_GRADE, THICKNESS, WIDTH, LENGTH, WEIGHT_PIECE,
                    CUT_WIDTH, CUT_LENGTH, CUT_WEIGHTPIECE, JOB_WORKPROCESS, JOBORDER_DATE, SCHEDULE_DATE,
                    JOB_RELEASEWEIGHT, JOB_RELEASEPIECE, JOB_MAXTOLERANCE, JOB_MINTOLERANCE, JOB_REMARK
                FROM JOBORDER1
                WHERE JOB_ORDER = :job_order";
            
    $stmt_job = $conn->prepare($sql_job);
    $stmt_job->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    $stmt_job->execute();
    $job_data = $stmt_job->fetch(PDO::FETCH_ASSOC);

    // 2. Query ดึงข้อมูล JOB Order Item List จาก CRSHPROD1
    $sql_item = "SELECT 
                    PRODUCT_NO, SALEORDER_NO, PRODUCT_ID, ALLOY, TEMPER, GRADE, SURFACE_GRADE, METALLURGICAL_GRADE,
                    THICKNESS, WIDTH, LENGTH, CRSH_PRODUCEWEIGHT, CRSH_PRODUCEPIECE, CRSH_STATUS
                 FROM CRSHPROD1 
                 WHERE JOB_ORDER = :job_order
                 ORDER BY CRSH_STARTDATE DESC";

    $stmt_item = $conn->prepare($sql_item);
    $stmt_item->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    $stmt_item->execute();
    $job_items = $stmt_item->fetchAll(PDO::FETCH_ASSOC);

    // 3. Query ดึงข้อมูล History Job Product Process จาก CRSHPROD1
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
                WHERE JOB_ORDER = :job_order";

    $stmt_crsh = $conn->prepare($sql_crsh);
    $stmt_crsh->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    $stmt_crsh->execute();
    $crsh_data = $stmt_crsh->fetch(PDO::FETCH_ASSOC);

    // 4. Query ดึงข้อมูล Batch Annealing by Job Order จาก BTCHPROD0
    $sql_batch = "SELECT 
                    PRODUCT_NO, BTCH_NO, PALLET_ITEM, BTCH_STATUS, PRODUCT_ID, ALLOY, TEMPER_INITIAL, TEMPER_TARGET,
                    THICKNESS, WIDTH, LENGTH, BTCH_INPUTWEIGHT, BTCH_INPUTPIECE, 
                    BTCH_STARTDATE AS START_Date, BTCH_INPUTDATE AS OPEN_Date,
                    BTCH_PRODREMARK AS Product_Remark, BTCH_TECHREMARK AS Technical_Remark,
                    BTCH_OPERATOR AS OPERATOR, BTCH_UPDATE AS OPERATOR_UPDATE
                  FROM BTCHPROD0
                  WHERE JOB_ORDER = :job_order
                  ORDER BY BTCH_NO ASC, PALLET_ITEM ASC";

    $stmt_batch = $conn->prepare($sql_batch);
    $stmt_batch->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    $stmt_batch->execute();
    $batch_list = $stmt_batch->fetchAll(PDO::FETCH_ASSOC);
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
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Job Order History</title>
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
        }
        .cmp-table tbody tr:hover {
            background-color: #f1f5f9;
        }
        /* แถวแบ่งหมวดหมู่ในตาราง Process */
        .cat-divider td {
            background-color: #e2e8f0 !important;
            color: #334155 !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 3px 8px !important;
        }
        .status-badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 4px;
            font-size: 10.5px;
            font-weight: 700;
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .sub-section-divider {
            border-top: 1px dashed #cbd5e1;
            margin: 10px 0 8px 0;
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
                            JOB ORDER DETAILS: 
                            <a href="history_crsh_log_mats.php?func=<?php echo $folder_func ?>&pno=<?php echo $job_order ?>" style="color:#1d4ed8; text-decoration:underline;">
                                <?php echo htmlspecialchars($job_order); ?>
                            </a>
                        </span>
                    </div>
                    <?php if ($job_data): ?>
                        <div class="f-view-box f-view-box-success" style="height:26px; font-size:11.5px;">
                            STATUS: <?php echo htmlspecialchars($job_data['JOB_STATUS'] ?? '-'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$job_data): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0; font-size: 13px;">
                        No details were found for Job Order: <strong><?php echo htmlspecialchars($job_order); ?></strong>
                    </div>
                </div>
            <?php else: ?>

                <!-- TOP SECTION: 2 COLUMNS (สไตล์เดียวกับ job_order_view_mats) -->
                <div class="row">
                    
                    <!-- ================= LEFT COLUMN: 1. JOB IDENTIFICATION & SPECIFICATION ================= -->
                    <div class="col-md-6" style="padding-right: 6px;">
                        
                        <!-- Group 1.1: Job Identification & Dates -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">1. Job Order Identification & Schedule</h4>
                                <span class="f-view-box f-view-box-accent" style="height:22px; padding:0 8px; font-size:10.5px;">
                                    <?php echo htmlspecialchars($job_data['JOB_STATUS'] ?? '-'); ?>
                                </span>
                            </div>

                            <div class="row" style="margin-bottom: 6px;">
                                <div class="col-xs-6">
                                    <span class="f-label">Job Order No.</span>
                                    <div class="f-view-box f-view-box-accent"><?php echo htmlspecialchars($job_data['JOB_ORDER'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-6">
                                    <span class="f-label">Work Process</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['JOB_WORKPROCESS'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row" style="margin-bottom: 6px;">
                                <div class="col-xs-6">
                                    <span class="f-label">Job Order Date</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['JOBORDER_DATE'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-6">
                                    <span class="f-label">Schedule Date</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['SCHEDULE_DATE'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-xs-12">
                                    <span class="f-label">Job Remark</span>
                                    <div class="f-view-box" style="font-family: monospace; font-size: 11.5px;">
                                        <?php echo htmlspecialchars(!empty(trim($job_data['JOB_REMARK'] ?? '')) ? $job_data['JOB_REMARK'] : '-'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Group 1.2: Order Specification & Cutting Size -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">2. Order Specification & Dimensions</h4>
                            </div>

                            <div class="row" style="margin-bottom: 6px;">
                                <div class="col-xs-4">
                                    <span class="f-label">Alloy</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['ALLOY'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-4">
                                    <span class="f-label">Surface Grade (SG)</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['SURFACE_GRADE'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-4">
                                    <span class="f-label">Metallurgical (MG)</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['METALLURGICAL_GRADE'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row" style="margin-bottom: 6px;">
                                <div class="col-xs-4">
                                    <span class="f-label">Temper</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['TEMPER'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-4">
                                    <span class="f-label">Produce Temper 1</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['PRODUCE_TEMPER1'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-4">
                                    <span class="f-label">Produce Temper 2</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['PRODUCE_TEMPER2'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row" style="margin-bottom: 6px;">
                                <div class="col-xs-4">
                                    <span class="f-label">Grade</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['GRADE'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-4">
                                    <span class="f-label">Produce Grade 1</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['PRODUCE_GRADE1'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-4">
                                    <span class="f-label">Produce Grade 2</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['PRODUCE_GRADE2'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <div class="row" style="margin-bottom: 6px;">
                                <div class="col-xs-6">
                                    <span class="f-label">T5 Temperature</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['T5_TEMPERATURE'] ?? '-'); ?></div>
                                </div>
                                <div class="col-xs-6">
                                    <span class="f-label">Flatness Grade</span>
                                    <div class="f-view-box"><?php echo htmlspecialchars($job_data['FLATNESS_GRADE'] ?? '-'); ?></div>
                                </div>
                            </div>

                            <!-- Finish Dimensions -->
                            <div class="sub-section-divider">
                                <span class="f-label" style="color:#475569; margin-bottom:4px;">Finished Dimensions & Unit Weight</span>
                                <div class="row">
                                    <div class="col-xs-3" style="padding-right:4px;">
                                        <span class="f-label">Thick (mm)</span>
                                        <div class="f-view-box"><?php echo format_dim($job_data['THICKNESS']); ?></div>
                                    </div>
                                    <div class="col-xs-3" style="padding:0 4px;">
                                        <span class="f-label">Width (mm)</span>
                                        <div class="f-view-box"><?php echo format_wt($job_data['WIDTH']); ?></div>
                                    </div>
                                    <div class="col-xs-3" style="padding:0 4px;">
                                        <span class="f-label">Length (mm)</span>
                                        <div class="f-view-box"><?php echo format_wt($job_data['LENGTH']); ?></div>
                                    </div>
                                    <div class="col-xs-3" style="padding-left:4px;">
                                        <span class="f-label">Wt / Pc (kg)</span>
                                        <div class="f-view-box" style="color:#047857;"><?php echo format_dim($job_data['WEIGHT_PIECE']); ?></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Sheet Size for Circle Shear & Stretcher -->
                            <div class="sub-section-divider">
                                <span class="f-label" style="color:#475569; margin-bottom:4px;">Sheet Size for Circle Shear & Stretcher</span>
                                <div class="row">
                                    <div class="col-xs-4" style="padding-right:4px;">
                                        <span class="f-label">Cut Width</span>
                                        <div class="f-view-box"><?php echo format_wt($job_data['CUT_WIDTH']); ?></div>
                                    </div>
                                    <div class="col-xs-4" style="padding:0 4px;">
                                        <span class="f-label">Cut Length</span>
                                        <div class="f-view-box"><?php echo format_wt($job_data['CUT_LENGTH']); ?></div>
                                    </div>
                                    <div class="col-xs-4" style="padding-left:4px;">
                                        <span class="f-label">Cut Wt / Pc</span>
                                        <div class="f-view-box" style="color:#1d4ed8;"><?php echo format_dim($job_data['CUT_WEIGHTPIECE']); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- ================= RIGHT COLUMN: 3. RELEASE & HISTORY PROCESS TABLE ================= -->
                    <div class="col-md-6" style="padding-left: 6px;">
                        
                        <!-- Group 3.1: Job Order Release & Tolerance -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">3. Job Order Release & Tolerance</h4>
                            </div>

                            <div class="row">
                                <div class="col-xs-6">
                                    <span class="f-label">Release Qty (Weight / Pieces)</span>
                                    <div class="f-view-box f-view-box-accent">
                                        <?php echo format_wt($job_data['JOB_RELEASEWEIGHT']); ?> kg. &nbsp;/&nbsp; <?php echo format_pcs($job_data['JOB_RELEASEPIECE']); ?> pcs.
                                    </div>
                                </div>
                                <div class="col-xs-3" style="padding-left:4px;">
                                    <span class="f-label">Max Tol (%)</span>
                                    <div class="f-view-box"><?php echo format_wt($job_data['JOB_MAXTOLERANCE']); ?>%</div>
                                </div>
                                <div class="col-xs-3" style="padding-left:4px;">
                                    <span class="f-label">Min Tol (%)</span>
                                    <div class="f-view-box"><?php echo format_wt($job_data['JOB_MINTOLERANCE']); ?>%</div>
                                </div>
                            </div>
                        </div>

                        <!-- Group 3.2: History Job Product Process (Grouped Table) -->
                        <div class="group-card">
                            <div class="group-card-header">
                                <h4 class="group-card-title">4. History Job Product Process</h4>
                                <span style="font-size:10.5px; font-weight:700; color:#64748b;">PROCESS SUMMARY</span>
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
                                    <!-- หมวด A -->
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

                                    <!-- หมวด B -->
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

                                    <!-- หมวด C -->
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

                                    <!-- หมวด D -->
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

                <!-- BOTTOM SECTION 1: 5. JOB ORDER ITEM LIST (FULL WIDTH) -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title">
                            5. JOB Order Item List 
                            <span style="font-weight: 600; color: #64748b; text-transform: none;">
                                (Refer: <?php echo htmlspecialchars($job_order); ?>)
                            </span>
                        </h4>
                        <span style="font-size:11px; font-weight:700; color:#1d4ed8;">
                            TOTAL ITEMS: <?php echo count($job_items); ?>
                        </span>
                    </div>

                    <div class="table-responsive" style="margin-top: 4px;">
                        <table class="cmp-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center; width: 40px;">#</th>
                                    <th style="text-align: left;">Product No</th>
                                    <th style="text-align: left;">Sale Order No</th>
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
                                <?php if (empty($job_items)): ?>
                                    <tr>
                                        <td colspan="15" align="center" style="color: #64748b; padding: 16px;">
                                            No item records found for this job order.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($job_items as $index => $item): ?>
                                        <tr>
                                            <td align="center" style="color:#64748b;"><?php echo $index + 1; ?></td>
                                            <td style="font-weight: 700; color: #1d4ed8; white-space: nowrap;"><?php echo htmlspecialchars($item['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td style="font-weight: 700; color: #0369a1; white-space: nowrap;"><?php echo htmlspecialchars($item['SALEORDER_NO'] ?? '-'); ?></td>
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

                <!-- BOTTOM SECTION 2: 6. BATCH ANNEALING DETAILS BY JOB ORDER (FULL WIDTH) -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title">
                            6. Batch Annealing Details by Job Order
                        </h4>
                        <span style="font-size:11px; font-weight:700; color:#047857;">
                            TOTAL BATCH RECORDS: <?php echo count($batch_list); ?>
                        </span>
                    </div>

                    <div class="table-responsive" style="margin-top: 4px;">
                        <table class="cmp-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center; width: 36px;">#</th>
                                    <th style="text-align: left;">Product No</th>
                                    <th style="text-align: left;">Batch No</th>
                                    <th style="text-align: center;">Item</th>
                                    <th style="text-align: center;">Status</th>
                                    <th style="text-align: center;">P.ID</th>
                                    <th style="text-align: center;">Alloy</th>
                                    <th style="text-align: center;">Temper (Init → Target)</th>
                                    <th style="text-align: right;">Thick</th>
                                    <th style="text-align: right;">Width</th>
                                    <th style="text-align: right;">Length</th>
                                    <th style="text-align: right;">Input Wt. (kg)</th>
                                    <th style="text-align: right;">Input Pcs.</th>
                                    <th style="text-align: center;">Start Date</th>
                                    <th style="text-align: center;">Open Date</th>
                                    <th style="text-align: center;">Operator</th>
                                    <th style="text-align: center;">Op. Update</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($batch_list)): ?>
                                    <tr>
                                        <td colspan="17" align="center" style="color: #64748b; padding: 16px;">
                                            No batch annealing records found for this job order.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($batch_list as $index => $btch): ?>
                                        <tr>
                                            <td align="center" style="color:#64748b;"><?php echo $index + 1; ?></td>
                                            <td style="font-weight: 700; color: #1d4ed8; white-space: nowrap;"><?php echo htmlspecialchars($btch['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td style="font-weight: 700; color: #0369a1; white-space: nowrap;"><?php echo htmlspecialchars($btch['BTCH_NO'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($btch['PALLET_ITEM'] ?? '-'); ?></td>
                                            <td align="center">
                                                <span class="status-badge"><?php echo htmlspecialchars($btch['BTCH_STATUS'] ?? '-'); ?></span>
                                            </td>
                                            <td align="center"><?php echo htmlspecialchars($btch['PRODUCT_ID'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($btch['ALLOY'] ?? '-'); ?></td>
                                            <td align="center" style="white-space: nowrap;">
                                                <?php echo htmlspecialchars($btch['TEMPER_INITIAL'] ?? '-'); ?> 
                                                <span style="color:#64748b;">→</span> 
                                                <span style="color:#1d4ed8; font-weight:700;"><?php echo htmlspecialchars($btch['TEMPER_TARGET'] ?? '-'); ?></span>
                                            </td>
                                            <td align="right"><?php echo format_dim($btch['THICKNESS']); ?></td>
                                            <td align="right"><?php echo format_wt($btch['WIDTH']); ?></td>
                                            <td align="right"><?php echo format_wt($btch['LENGTH']); ?></td>
                                            <td align="right" style="font-weight: 700;"><?php echo format_wt($btch['BTCH_INPUTWEIGHT']); ?></td>
                                            <td align="right" style="font-weight: 700;"><?php echo format_pcs($btch['BTCH_INPUTPIECE']); ?></td>
                                            <td align="center" style="white-space: nowrap;"><?php echo htmlspecialchars($btch['START_Date'] ?? '-'); ?></td>
                                            <td align="center" style="white-space: nowrap;"><?php echo htmlspecialchars($btch['OPEN_Date'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($btch['OPERATOR'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($btch['OPERATOR_UPDATE'] ?? '-'); ?></td>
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