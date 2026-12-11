<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า JOB_ORDER จาก URL
$job_order = isset($_GET['search_no']) ? htmlspecialchars(trim($_GET['search_no']), ENT_QUOTES, 'UTF-8') : (isset($_GET['JOB_ORDER']) ? htmlspecialchars(trim($_GET['JOB_ORDER']), ENT_QUOTES, 'UTF-8') : '');

// ป้องกันกรณีไม่มี Session
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

$job_data          = null;
$coils_list        = [];
$total_coil_count  = 0;
$total_cm_weight   = 0;

if (!empty($job_order)) {
    // 1. Query ดึงข้อมูล JOB Detail & History Job Product Process จาก JOBORDER1
    $sql_job = "SELECT 
                    JOB_ORDER, JOBORDER_DATE, ALLOY, SURFACE_GRADE, METALLURGICAL_GRADE, TEMPER, PRODUCE_TEMPER1, PRODUCE_TEMPER2,
                    GRADE, PRODUCE_GRADE1, PRODUCE_GRADE2, THICKNESS, WIDTH, JOB_UOMDIMENSION, WEIGHT_PIECE, 
                    T5_TEMPERATURE, CUST_MAXTOLERANCE, CUST_MINTOLERANCE, JOB_MAXTOLERANCE, JOB_WORKPROCESS, USE_FORPROCESS,
                    JOB_REMARK, JOB_STATUS, JOB_OPERATOR, JOB_UOMWEIGHT,
                    /*** History Job Product Process ***/
                    JOB_RELEASEWEIGHT, JOB_RELEASEPIECE, JOB_ACTUALWEIGHT, JOB_ACTUALPIECE,
                    JOB_COLDMILLWEIGHT, JOB_COLDMILLPIECE, JOB_PRODUCEWEIGHT, JOB_PRODUCEPIECE,
                    JOB_STRETCHERWEIGHT, JOB_STRETCHERPIECE, JOB_CUTSHEETWEIGHT, JOB_CUTSHEETPIECE,
                    JOB_SHEARWEIGHT, JOB_SHEARPIECE, JOB_PUNCHWEIGHT, JOB_PUNCHPIECE,
                    JOB_BATCHANNEALWEIGHT, JOB_BATCHANNEALPIECE, JOB_TRANSFERWEIGHT, JOB_TRANSFERPIECE,
                    JOB_ANNEALWEIGHT, JOB_ANNEALPIECE, JOB_SORTWEIGHT, JOB_SORTPIECE,
                    JOB_TAKEOUTWEIGHT, JOB_TAKEOUTPIECE, JOB_PACKWEIGHT, JOB_PACKPIECE,
                    JOB_STOCKWEIGHT, JOB_STOCKPIECE
                FROM JOBORDER1
                WHERE JOB_ORDER = :job_order
                ORDER BY JOBORDER_DATE DESC";
            
    $stmt_job = $conn->prepare($sql_job);
    $stmt_job->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    $stmt_job->execute();
    $job_data = $stmt_job->fetch(PDO::FETCH_ASSOC);

    // 2. Query ดึงข้อมูล Group 3: Coil Cold Mill Detail List จาก COILPROD1
    $sql_coils = "SELECT JOB_PROCESS, COIL_NO, PRODUCT_REFERENCE, PRODUCT_ID, ALLOY, TEMPER, GRADE, SURFACE_GRADE, METALLURGICAL_GRADE,
                         THICKNESS, WIDTH, COIL_WORKPROCESS, COIL_NEXTPROCESS, RECIPE_NO, RECIPE_ITEM, TOTAL_PASS, CURRENT_PASS, THICKNESS_FINAL,
                         COIL_ACTUALWEIGHT, COIL_COLDMILLWEIGHT, PRODUCE_FLAG, COIL_OPERATEDATE, COIL_STATUS
                  FROM COILPROD1
                  WHERE JOB_PROCESS = :job_order AND PRODUCT_REFERENCE is not null AND PRODUCT_REFERENCE != ''";

    $stmt_coils = $conn->prepare($sql_coils);
    $stmt_coils->bindParam(':job_order', $job_order, PDO::PARAM_STR);
    $stmt_coils->execute();
    $coils_list = $stmt_coils->fetchAll(PDO::FETCH_ASSOC);

    // คำนวณหาผลรวมจำนวน และ น้ำหนักรวม Cold Mill Weight
    if (!empty($coils_list)) {
        $total_coil_count = count($coils_list);
        foreach ($coils_list as $c_row) {
            $total_cm_weight += (float)($c_row['COIL_COLDMILLWEIGHT'] ?? 0);
        }
    }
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
    <title>Meyer Aluminium Thailand Co.,LTD. - Job Order Information</title>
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
        .spec-table td.val-num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .spec-table td.val-remark {
            font-family: monospace;
            font-weight: 600;
            background-color: #fff8f1;
            color: #9a3412;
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

        /* ตารางรายการ Coil Cold Mill List */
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
    background-color: #f8fafc !important;
}
.custom-job-table tfoot td {
    background-color: #f0f7ff !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    padding: 8px !important;
    border: 1px solid #cbd5e1 !important;
    font-size: 12.5px !important;
    white-space: nowrap !important;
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
                    <a class="navbar-brand" style="font-weight:700; color:#1e293b; font-size: 18px;" href="history_coil_log_mats.php?func=<?php echo $folder_func ?>">
                        Coil Information & Traceability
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
                            JOB ORDER: 
                            <a href="history_coil_log_mats.php?func=<?php echo $folder_func ?>&search_no=<?php echo htmlspecialchars($job_order); ?>" class="f-view-box-accent" style="text-decoration:none; margin-left:4px;">
                                <?php echo htmlspecialchars($job_order); ?>
                            </a>
                        </span>
                    </div>
                    <?php if ($job_data): ?>
                    <div>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b; margin-right: 4px;">STATUS:</span>
                        <span class="status-badge-ac" style="font-size: 12px; padding: 3px 10px;">
                            <?php echo htmlspecialchars($job_data['JOB_STATUS'] ?? '-'); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$job_data): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0;">
                        No details were found for Job Order: <strong><?php echo htmlspecialchars($job_order); ?></strong>
                    </div>
                </div>
            <?php else: ?>

                <!-- GROUP 1: JOB Order Details -->
                <div class="group-card">
                    <div class="group-card-header header-g1">
                        <h4 class="group-card-title">📌 Group 1: Job Order Details</h4>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b;">
                            WORK PROCESS: <strong style="color:#0f172a;"><?php echo htmlspecialchars($job_data['JOB_WORKPROCESS'] ?? '-'); ?></strong>
                        </span>
                    </div>

                    <!-- หมวดหมู่ 1.1: General & Primary Info -->
                    <div class="sub-cat-title">1. Job Identification & Status</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Job Order</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($job_data['JOB_ORDER'] ?? '-'); ?></td>
                                    <th>Job Order Date</th>
                                    <td><?php echo htmlspecialchars($job_data['JOBORDER_DATE'] ?? '-'); ?></td>
                                    <th>Job Status</th>
                                    <td class="val-stock"><?php echo htmlspecialchars($job_data['JOB_STATUS'] ?? '-'); ?></td>
                                    <th>Operator</th>
                                    <td><?php echo htmlspecialchars($job_data['JOB_OPERATOR'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.2: Alloy, Temper & Grade Specification -->
                    <div class="sub-cat-title">2. Alloy, Temper & Grade Specification</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Alloy</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($job_data['ALLOY'] ?? '-'); ?></td>
                                    <th>Temper</th>
                                    <td><?php echo htmlspecialchars($job_data['TEMPER'] ?? '-'); ?></td>
                                    <th>Produce Temper 1</th>
                                    <td><?php echo htmlspecialchars($job_data['PRODUCE_TEMPER1'] ?? '-'); ?></td>
                                    <th>Produce Temper 2</th>
                                    <td><?php echo htmlspecialchars($job_data['PRODUCE_TEMPER2'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Grade</th>
                                    <td><?php echo htmlspecialchars($job_data['GRADE'] ?? '-'); ?></td>
                                    <th>Produce Grade 1</th>
                                    <td><?php echo htmlspecialchars($job_data['PRODUCE_GRADE1'] ?? '-'); ?></td>
                                    <th>Produce Grade 2</th>
                                    <td><?php echo htmlspecialchars($job_data['PRODUCE_GRADE2'] ?? '-'); ?></td>
                                    <th>SG / MG</th>
                                    <td><?php echo htmlspecialchars(($job_data['SURFACE_GRADE'] ?? '-').' / '.($job_data['METALLURGICAL_GRADE'] ?? '-')); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.3: Dimensions, Process & Tolerance -->
                    <div class="sub-cat-title">3. Dimensions, Process Routing & Tolerance</div>
                    <div class="table-responsive">
                        <?php
                            $MAXReleaseWeight = ($job_data['JOB_RELEASEWEIGHT']) + ((($job_data['JOB_RELEASEWEIGHT']) * $job_data['JOB_MAXTOLERANCE']) / 100);
                            $MAXReleasePiece = ($job_data['WEIGHT_PIECE'] > 0) ? number_format(($MAXReleaseWeight / $job_data['WEIGHT_PIECE']), 0) : 0;
                        ?>
                        <table class="spec-table" style="margin-bottom: 0;">
                            <tbody>
                                <tr>
                                    <th>Thickness</th>
                                    <td class="val-num"><?php echo format_dim($job_data['THICKNESS']); ?></td>
                                    <th>Width</th>
                                    <td class="val-num"><?php echo format_dim($job_data['WIDTH']); ?></td>
                                    <th>Dimension UOM</th>
                                    <td><?php echo htmlspecialchars($job_data['JOB_UOMDIMENSION'] ?? '-'); ?></td>
                                    <th>T5 Temperature</th>
                                    <td><?php echo htmlspecialchars($job_data['T5_TEMPERATURE'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Work Process</th>
                                    <td><?php echo htmlspecialchars($job_data['JOB_WORKPROCESS'] ?? '-'); ?></td>
                                    <th>Use For Process</th>
                                    <td><?php echo htmlspecialchars($job_data['USE_FORPROCESS'] ?? '-'); ?></td>
                                    <th>Cust Min / Max Tol.</th>
                                    <td><?php echo format_dim($job_data['CUST_MINTOLERANCE']); ?> / <?php echo format_dim($job_data['CUST_MAXTOLERANCE']); ?></td>
                                    <th>Max Release Wt/Pc</th>
                                    <td><?php echo format_wt($MAXReleaseWeight); ?> <span class="unit-tag">kg</span> / <?php echo htmlspecialchars($MAXReleasePiece); ?> <span class="unit-tag">pcs</span></td>
                                </tr>
                                <tr>
                                    <th>Job Remark</th>
                                    <td colspan="7" class="val-remark"><?php echo htmlspecialchars($job_data['JOB_REMARK'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 2: History Job Product Process -->
                <div class="group-card">
                    <div class="group-card-header header-g2">
                        <h4 class="group-card-title">⚙️ Group 2: History Job Product Process (Weight / Pieces)</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="spec-table" style="margin-bottom: 0;">
                            <tbody>
                                <tr>
                                    <th>Release Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_RELEASEWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_RELEASEPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Actual Qty</th>
                                    <td class="val-num val-highlight"><?php echo format_wt($job_data['JOB_ACTUALWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_ACTUALPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Cold Mill Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_COLDMILLWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_COLDMILLPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Produce Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_PRODUCEWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_PRODUCEPIECE']); ?><span class="unit-tag">pcs</span></td>
                                </tr>
                                <tr>
                                    <th>Stretcher Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_STRETCHERWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_STRETCHERPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Cut Sheet Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_CUTSHEETWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_CUTSHEETPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Shearing Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_SHEARWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_SHEARPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Punch Hole Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_PUNCHWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_PUNCHPIECE']); ?><span class="unit-tag">pcs</span></td>
                                </tr>
                                <tr>
                                    <th>Batch Anneal Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_BATCHANNEALWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_BATCHANNEALPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Transfer Pallet Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_TRANSFERWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_TRANSFERPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Annealing Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_ANNEALWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_ANNEALPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Sorting Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_SORTWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_SORTPIECE']); ?><span class="unit-tag">pcs</span></td>
                                </tr>
                                <tr>
                                    <th>Takeout Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_TAKEOUTWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_TAKEOUTPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Packing Qty</th>
                                    <td class="val-num"><?php echo format_wt($job_data['JOB_PACKWEIGHT']); ?><span class="unit-tag">kg</span> / <?php echo format_pcs($job_data['JOB_PACKPIECE']); ?><span class="unit-tag">pcs</span></td>
                                    <th>Stock Qty</th>
                                    <td colspan="3" class="val-num val-stock" style="text-align:left;">
                                        <?php echo format_wt($job_data['JOB_STOCKWEIGHT']); ?><span class="unit-tag" style="color:#059669;">kg</span> / <?php echo format_pcs($job_data['JOB_STOCKPIECE']); ?><span class="unit-tag" style="color:#059669;">pcs</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 3: Coil Cold Mill Detail List -->
                <div class="group-card">
                    <div class="group-card-header header-g3">
                        <h4 class="group-card-title">🌀 Group 3: Coil Cold Mill List (Job Process: <?php echo htmlspecialchars($job_order); ?>)</h4>
                        <span style="font-size: 11px; font-weight: 700; color: #047857;">
                            TOTAL: <?php echo number_format($total_coil_count); ?> ROLLS (<?php echo format_wt($total_cm_weight); ?> KG)
                        </span>
                    </div>
                    
                    <?php if (empty($coils_list)): ?>
                        <div style="color: #64748b; padding: 16px; text-align: center;">ไม่พบข้อมูลรายการ Coil ใน Job Process นี้</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table custom-job-table">
<thead>
    <tr>
        <th style="text-align: center !important;">#</th>
        <th>Coil No</th>
        <th>Product Ref</th>
        <th>Alloy</th>
        <th>Temper</th>
        <th>Grade</th>
        <th>Surface Grade</th>
        <th>Met Grade</th>
        <th style="text-align: right !important;">Thickness</th>
        <th style="text-align: right !important;">Width</th>
        <th>Work Process</th>
        <th>Next Process</th>
        <th>Recipe No</th>
        <th style="text-align: right !important;">Cold Mill Weight</th>
        <th>Operate Date</th>
        <th style="text-align: center !important;">Status</th>
    </tr>
</thead>
                                <tbody>
                                    <?php foreach ($coils_list as $index => $coil): ?>
                                        <tr>
                                            <td align="center"><?php echo $index + 1; ?></td>
                                            <td style="font-weight:700; color:#2563eb;"><?php echo htmlspecialchars($coil['COIL_NO'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['ALLOY'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['TEMPER'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['GRADE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['SURFACE_GRADE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['METALLURGICAL_GRADE'] ?? '-'); ?></td>
                                            <td align="right"><?php echo format_dim($coil['THICKNESS']); ?></td>
                                            <td align="right"><?php echo format_dim($coil['WIDTH']); ?></td>
                                            <td><?php echo htmlspecialchars($coil['COIL_WORKPROCESS'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['COIL_NEXTPROCESS'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($coil['RECIPE_NO'] ?? '-'); ?></td>
                                            <td align="right" style="font-weight: 700; color: #0369a1;"><?php echo format_wt($coil['COIL_COLDMILLWEIGHT']); ?> kg.</td>
                                            <td><?php echo htmlspecialchars($coil['COIL_OPERATEDATE'] ?? '-'); ?></td>
                                            <td align="center"><span class="status-badge-ac"><?php echo htmlspecialchars($coil['COIL_STATUS'] ?? '-'); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="13" align="right" style="color: #1d4ed8;">
                                            TOTAL ITEMS / TOTAL COLD MILL WEIGHT:
                                        </td>
                                        <td align="right" style="color: #1d4ed8;">
                                            <?php echo format_wt($total_cm_weight); ?> kg.
                                        </td>
                                        <td colspan="2" align="left" style="color: #059669;">
                                            (<?php echo number_format($total_coil_count); ?> Rolls)
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>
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
    window.location.assign('history_coil_log_mats.php?func='+encodeURIComponent(data_fun)); 
}
</script>
</html>