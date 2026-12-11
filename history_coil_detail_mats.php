<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า COIL และตรวจสอบข้อมูลนำเข้า
$coil_no = isset($_GET['COIL']) ? htmlspecialchars(trim($_GET['COIL']), ENT_QUOTES, 'UTF-8') : (isset($_GET['coil_no']) ? htmlspecialchars(trim($_GET['coil_no']), ENT_QUOTES, 'UTF-8') : '');

// ป้องกันกรณีไม่มี Session เพื่อไม่ให้เกิด Undefined array key Warning
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

// Query ดึงข้อมูล Coil Product Details
$row_data = null;
$cmbn_list = [];
$coil_tree_list = [];
$scrap_list = [];

if (!empty($coil_no)) {
    // 1. Query ดึงข้อมูล Coil หลัก (Group 1) - เพิ่ม COUNTRY_MELT, COUNTRY_ORIGIN, LOCATION_ID, RSET_NO
    $sql = "SELECT 
            p.COIL_NO, p.PRIMARY_SMELT, p.SECONDARY_SMELT, p.COUNTRY_MELT, p.COUNTRY_ORIGIN,
            p.PRODUCT_REFERENCE, p.BATCH_NO, p.MATERIAL_IN, p.CSTMSPPL_ID, p.LOCATION_ID,
            p.ALLOY, p.F_TEMPER, p.TEMPER, p.GRADE, p.SURFACE_GRADE, p.METALLURGICAL_GRADE, 
            p.THICKNESS, p.WIDTH, p.F_THICKNESS, p.F_WIDTH, p.ACTUAL_WIDTH,
            p.COIL_STARTTIME, p.COIL_ENDTIME, p.T5_TEMPERATURE, p.COIL_STATUS, 
            p.COIL_WORKPROCESS, p.COIL_NEXTPROCESS, p.USE_FORPROCESS,
            p.COIL_CASTWEIGHT, p.COIL_ACTUALWEIGHT, p.COIL_COLDMILLWEIGHT, p.COIL_BATCHANNEALWEIGHT,
            p.COIL_PACKWEIGHT, p.COIL_PRODUCEWEIGHT, p.COIL_SCRAPWEIGHT, p.COIL_ADJUSTWEIGHT, 
            p.COIL_BALANCEWEIGHT, p.COIL_COMBINEWEIGHT, p.COIL_TOPWEIGHT, p.COIL_BOTTOMWEIGHT,
            p.COIL_OPERATOR1, p.COIL_REMARK, p.LINE_PROCESS, p.RSET_NO, p.RECIPE_NO, p.RECIPE_ITEM, 
            i.INSPECTION_DATE, i.MAL_CASTNO
            FROM COILPROD1 p
            LEFT JOIN COILINSP1 i ON p.COIL_NO = i.COIL_NO
            WHERE p.COIL_NO = :coil";
            
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':coil', $coil_no, PDO::PARAM_STR);
    $stmt->execute();
    $row_data = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Query ดึงข้อมูลจาก CMBNPROD2 (Group 2) โดยเชื่อมโยง PRODUCT_REFERENCE = Coil หลัก
    if ($row_data) {
        $sql_cmbn = "SELECT COIL_NO, PRODUCT_REFERENCE, MATERIAL_IN, CMBN_DATE, CMBN_WEIGHT, CMBN_OPERATOR 
                     FROM CMBNPROD2 
                     WHERE PRODUCT_REFERENCE = :coil
                     ORDER BY COIL_NO ASC";

        $stmt_cmbn = $conn->prepare($sql_cmbn);
        $stmt_cmbn->bindParam(':coil', $coil_no, PDO::PARAM_STR);
        $stmt_cmbn->execute();
        $cmbn_list = $stmt_cmbn->fetchAll(PDO::FETCH_ASSOC);

        // 3. Query ดึงข้อมูล Group 3: Coil Split Tree Details (Recursive CTE)
        $sql_tree = "WITH CoilTree AS (
                        SELECT 
                            c.COIL_NO, c.PRODUCT_REFERENCE, c.JOB_PROCESS, c.JOB_ORDER, c.LINE_PROCESS, c.COIL_ENDDATE, 
                            c.COIL_ACTUALWEIGHT, c.CSTMSPPL_ID, c.ALLOY, c.THICKNESS, c.WIDTH, 
                            c.COIL_STATUS, c.COIL_OPERATEDATE,
                            0 AS Level 
                        FROM COILPROD1 AS c 
                        WHERE c.COIL_NO = :coil_no

                        UNION ALL

                        SELECT 
                            child.COIL_NO, child.PRODUCT_REFERENCE, child.JOB_PROCESS, child.JOB_ORDER, child.LINE_PROCESS, child.COIL_ENDDATE, 
                            child.COIL_ACTUALWEIGHT, child.CSTMSPPL_ID, child.ALLOY, child.THICKNESS, child.WIDTH, 
                            child.COIL_STATUS, child.COIL_OPERATEDATE,
                            parent.Level + 1
                        FROM COILPROD1 AS child
                        INNER JOIN CoilTree AS parent ON child.PRODUCT_REFERENCE = parent.COIL_NO
                    )
                    SELECT * FROM CoilTree
                    ORDER BY COIL_OPERATEDATE ASC";

        $stmt_tree = $conn->prepare($sql_tree);
        $stmt_tree->bindParam(':coil_no', $coil_no, PDO::PARAM_STR);
        $stmt_tree->execute();
        $coil_tree_list = $stmt_tree->fetchAll(PDO::FETCH_ASSOC);

        // 4. Query ดึงข้อมูล Group 4: Scrap for Coil Split Product Details (SCRPPROD1)
        $sql_scrap = "SELECT PRODUCT_NO, SCRP_DATE, COIL_NO, LINE_PROCESS, PROCESS, SCRP_WEIGHT, SCRP_STATUS       
                      FROM SCRPPROD1 
                      WHERE COIL_NO = :coil_no
                      ORDER BY SCRP_DATE ASC";

        $stmt_scrap = $conn->prepare($sql_scrap);
        $stmt_scrap->bindParam(':coil_no', $coil_no, PDO::PARAM_STR);
        $stmt_scrap->execute();
        $scrap_list = $stmt_scrap->fetchAll(PDO::FETCH_ASSOC);
    }
}

// กรอง $coil_tree_list สำหรับแสดงใน Group 3 (เฉพาะ Level > 0)
$split_tree_list = array_filter($coil_tree_list, function($item) {
    return isset($item['Level']) && (int)$item['Level'] > 0;
});
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Coil Information</title>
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

        /* Card Container สไตล์ Job Order View */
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

        /* สีแยกตาม Group บนเส้นขอบหัวข้อ */
        .header-g1 { border-bottom-color: #93c5fd; }
        .header-g1 .group-card-title { color: #1d4ed8; }
        
        .header-g2 { border-bottom-color: #7dd3fc; }
        .header-g2 .group-card-title { color: #0369a1; }
        
        .header-g3 { border-bottom-color: #6ee7b7; }
        .header-g3 .group-card-title { color: #047857; }
        
        .header-g4 { border-bottom-color: #fca5a5; }
        .header-g4 .group-card-title { color: #b91c1c; }

        /* Badge สไตล์ Job Order View */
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

        /* ปุ่ม Back สไตล์ Job Order View */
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

        /* ตารางจัดหมวดหมู่สำหรับ Group 1 (อ้างอิง cmp-table และ f-label สีน้ำเงิน) */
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

        /* ตารางข้อมูลรายการสำหรับ Group 2, 3, 4 */
        .table-responsive {
            border: none !important;
            margin-top: 6px;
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
        .status-badge-scrap {
            color: #dc2626;
            font-weight: 700;
            background-color: #fef2f2;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #fecaca;
            font-size: 11px;
            display: inline-block;
        }
        .level-badge {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 11px;
        }

        @media (max-width: 991px) {
            .spec-table { table-layout: auto; }
            .spec-table th, .spec-table td { width: auto; }
        }
    </style>

    <!-- Mermaid.js สำหรับวาด Genealogy Tree Chart -->
    <script src="assets/js/mermaid.min.js"></script>
    <script>
        mermaid.initialize({ 
            startOnLoad: true, 
            theme: 'neutral',
            flowchart: { 
                useMaxWidth: false, 
                htmlLabels: true,
                curve: 'basis'
            } 
        });
    </script>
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
            
            <!-- Top Action Bar สไตล์ job_order_view_mats -->
            <div class="group-card" style="padding: 8px 14px; margin-bottom: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <button type="button" class="btn-act-back" onclick="back_home_coil()">
                            ⬅️ BACK TO LIST
                        </button>
                        <span style="font-weight: 700; font-size: 15px; color: #1e293b;">
                            COIL NO: 
                            <a href="history_coil_log_mats.php?func=<?php echo $folder_func ?>&search_no=<?php echo $coil_no?>" class="f-view-box-accent" style="text-decoration:none; margin-left:4px;">
                                <?php echo htmlspecialchars($coil_no); ?>
                            </a>
                        </span>
                    </div>
                    <?php if ($row_data): ?>
                    <div>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b; margin-right: 4px;">STATUS:</span>
                        <span class="status-badge-ac" style="font-size: 12px; padding: 3px 10px;">
                            <?php echo htmlspecialchars($row_data['COIL_STATUS'] ?? '-'); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$row_data): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0;">
                        No details were found for Coil Number: <strong><?php echo htmlspecialchars($coil_no); ?></strong>
                    </div>
                </div>
            <?php else: ?>

                <!-- GROUP 1: Product Information (จัดหมวดหมู่ในรูปแบบตารางสไตล์ Job Order View) -->
                <div class="group-card">
                    <div class="group-card-header header-g1">
                        <h4 class="group-card-title">📦 Group 1: Coil Product Details</h4>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b;">
                            LINE PROCESS: <strong style="color:#0f172a;"><?php echo htmlspecialchars($row_data['LINE_PROCESS'] ?? '-'); ?></strong>
                        </span>
                    </div>

                    <!-- หมวดหมู่ 1.1: Identification & Origin -->
                    <div class="sub-cat-title">1. Identification & Smelt Origin</div>
                    <div class="table-responsive" style="margin-top:0;">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Product No.</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($row_data['COIL_NO'] ?? '-'); ?></td>
                                    <th>Product Ref.</th>
                                    <td><?php echo htmlspecialchars($row_data['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                    <th>MAL Cast No.</th>
                                    <td><?php echo htmlspecialchars($row_data['MAL_CASTNO'] ?? '-'); ?></td>
                                    <th>Furnace Batch No.</th>
                                    <td><?php echo htmlspecialchars($row_data['BATCH_NO'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Primary Smelt</th>
                                    <td><?php echo htmlspecialchars($row_data['PRIMARY_SMELT'] ?? '-'); ?></td>
                                    <th>Secondary Smelt</th>
                                    <td><?php echo htmlspecialchars($row_data['SECONDARY_SMELT'] ?? '-'); ?></td>
                                    <th>Country of Melt</th>
                                    <td><?php echo htmlspecialchars($row_data['COUNTRY_MELT'] ?? '-'); ?></td>
                                    <th>Country of Origin</th>
                                    <td><?php echo htmlspecialchars($row_data['COUNTRY_ORIGIN'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Material In / From</th>
                                    <td colspan="3"><?php echo htmlspecialchars(trim(($row_data['MATERIAL_IN'] ?? '').' '.(!empty($row_data['CSTMSPPL_ID']) ? '('.$row_data['CSTMSPPL_ID'].')' : '')) ?: '-'); ?></td>
                                    <th>Inspection Date</th>
                                    <td><?php echo htmlspecialchars($row_data['INSPECTION_DATE'] ?? '-'); ?></td>
                                    <th>Location ID</th>
                                    <td><?php echo htmlspecialchars($row_data['LOCATION_ID'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.2: Metallurgical & Dimensions -->
                    <div class="sub-cat-title">2. Specification & Dimensions</div>
                    <div class="table-responsive" style="margin-top:0;">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Alloy</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($row_data['ALLOY'] ?? '-'); ?></td>
                                    <th>Temper (Org / Cur)</th>
                                    <td><?php echo htmlspecialchars(($row_data['F_TEMPER'] ?? '-').' / '.($row_data['TEMPER'] ?? '-')); ?></td>
                                    <th>Grade</th>
                                    <td><?php echo htmlspecialchars($row_data['GRADE'] ?? '-'); ?></td>
                                    <th>SG / MG</th>
                                    <td><?php echo htmlspecialchars(($row_data['SURFACE_GRADE'] ?? '-').' / '.($row_data['METALLURGICAL_GRADE'] ?? '-')); ?></td>
                                </tr>
                                <tr>
                                    <th>Original Thickness</th>
                                    <td class="val-num"><?php echo function_exists('fmt3') ? fmt3($row_data['F_THICKNESS']) : number_format((float)($row_data['F_THICKNESS'] ?? 0), 3); ?></td>
                                    <th>Thickness (mm)</th>
                                    <td class="val-num val-highlight"><?php echo function_exists('fmt3') ? fmt3($row_data['THICKNESS']) : number_format((float)($row_data['THICKNESS'] ?? 0), 3); ?></td>
                                    <th>Original Width</th>
                                    <td class="val-num"><?php echo function_exists('fmt3') ? fmt3($row_data['F_WIDTH']) : number_format((float)($row_data['F_WIDTH'] ?? 0), 3); ?></td>
                                    <th>Actual Width (mm)</th>
                                    <td class="val-num val-highlight"><?php echo function_exists('fmt3') ? fmt3($row_data['ACTUAL_WIDTH']) : number_format((float)($row_data['ACTUAL_WIDTH'] ?? 0), 3); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.3: Process & Schedule -->
                    <div class="sub-cat-title">3. Process Routing & Schedule</div>
                    <div class="table-responsive" style="margin-top:0;">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Work Process</th>
                                    <td><?php echo htmlspecialchars($row_data['COIL_WORKPROCESS'] ?? '-'); ?></td>
                                    <th>Next Process</th>
                                    <td><?php echo htmlspecialchars($row_data['COIL_NEXTPROCESS'] ?? '-'); ?></td>
                                    <th>Use For Process</th>
                                    <td><?php echo htmlspecialchars($row_data['USE_FORPROCESS'] ?? '-'); ?></td>
                                    <th>T5 Temperature</th>
                                    <td><?php echo htmlspecialchars($row_data['T5_TEMPERATURE'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Start Date / Time</th>
                                    <td><?php echo htmlspecialchars($row_data['COIL_STARTTIME'] ?? '-'); ?></td>
                                    <th>End Date / Time</th>
                                    <td><?php echo htmlspecialchars($row_data['COIL_ENDTIME'] ?? '-'); ?></td>
                                    <th>Roll Set No.</th>
                                    <td><?php echo htmlspecialchars($row_data['RSET_NO'] ?? '-'); ?></td>
                                    <th>Recipe (No / Item)</th>
                                    <td><?php echo htmlspecialchars(($row_data['RECIPE_NO'] ?? '-').' / '.($row_data['RECIPE_ITEM'] ?? '-')); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 1.4: Weight Summary & Remarks -->
                    <div class="sub-cat-title">4. Weight Summary (KG) & Operator Details</div>
                    <div class="table-responsive" style="margin-top:0;">
                        <table class="spec-table" style="margin-bottom: 0;">
                            <tbody>
                                <tr>
                                    <th>Cast Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_CASTWEIGHT']) : number_format((float)($row_data['COIL_CASTWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Actual Weight</th>
                                    <td class="val-num val-highlight"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_ACTUALWEIGHT']) : number_format((float)($row_data['COIL_ACTUALWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Cold Mill Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_COLDMILLWEIGHT']) : number_format((float)($row_data['COIL_COLDMILLWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Batch Anneal Wt.</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_BATCHANNEALWEIGHT']) : number_format((float)($row_data['COIL_BATCHANNEALWEIGHT'] ?? 0), 2); ?></td>
                                </tr>
                                <tr>
                                    <th>Packing Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_PACKWEIGHT']) : number_format((float)($row_data['COIL_PACKWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Product Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_PRODUCEWEIGHT']) : number_format((float)($row_data['COIL_PRODUCEWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Scrap Weight</th>
                                    <td class="val-num" style="color:#b91c1c;"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_SCRAPWEIGHT']) : number_format((float)($row_data['COIL_SCRAPWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Adjust Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_ADJUSTWEIGHT']) : number_format((float)($row_data['COIL_ADJUSTWEIGHT'] ?? 0), 2); ?></td>
                                </tr>
                                <tr>
                                    <th>Balance Weight</th>
                                    <td class="val-num" style="color:#047857;"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_BALANCEWEIGHT']) : number_format((float)($row_data['COIL_BALANCEWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Top Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_TOPWEIGHT']) : number_format((float)($row_data['COIL_TOPWEIGHT'] ?? 0), 2); ?></td>
                                    <th>Bottom Weight</th>
                                    <td class="val-num"><?php echo function_exists('fmt2') ? fmt2($row_data['COIL_BOTTOMWEIGHT']) : number_format((float)($row_data['COIL_BOTTOMWEIGHT'] ?? 0), 2); ?></td>
                                    <th>User Operator</th>
                                    <td><?php echo htmlspecialchars($row_data['COIL_OPERATOR1'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Coil Remark</th>
                                    <td colspan="7" class="val-remark"><?php echo htmlspecialchars($row_data['COIL_REMARK'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 2: Combine Production Records (CMBNPROD2) -->
                <div class="group-card">
                    <div class="group-card-header header-g2">
                        <h4 class="group-card-title">🔗 Group 2: Combine Production Records</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-job-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center;">#</th>
                                    <th>Coil No</th>
                                    <th>Product Reference</th>
                                    <th>Material In</th>
                                    <th style="text-align: center;">Combine Date</th>
                                    <th style="text-align: right;">Combine Weight</th>
                                    <th style="text-align: center;">Operator</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($cmbn_list)): ?>
                                    <tr>
                                        <td colspan="7" align="center" style="color: #64748b; padding: 16px;">
                                            No combine production records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($cmbn_list as $index => $cmbn): ?>
                                        <tr>
                                            <td align="center"><?php echo $index + 1; ?></td>
                                            <td style="font-weight: 700; color: #0284c7;"><?php echo htmlspecialchars($cmbn['COIL_NO'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($cmbn['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($cmbn['MATERIAL_IN'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($cmbn['CMBN_DATE'] ?? '-'); ?></td>
                                            <td align="right"><?php echo function_exists('fmt2') ? fmt2($cmbn['CMBN_WEIGHT']) : number_format((float)($cmbn['CMBN_WEIGHT'] ?? 0), 2); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($cmbn['CMBN_OPERATOR'] ?? '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 3: Product Information (Coil Split Tree Details - Level > 0 Only) -->
                <div class="group-card">
                    <div class="group-card-header header-g3">
                        <h4 class="group-card-title">📦 Group 3: Coil Split Product Details</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-job-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center;">#</th>
                                    <th style="text-align: center;">Tree Level</th>
                                    <th>Coil No</th>
                                    <th>Product Reference</th>
                                    <th>Job Process</th>
                                    <th>Job Order</th>
                                    <th style="text-align: center;">Line Process</th>
                                    <th>Operate Date</th>
                                    <th>End Date</th>
                                    <th>Alloy</th>
                                    <th style="text-align: center;">Thickness</th>
                                    <th style="text-align: center;">Width</th>
                                    <th style="text-align: right;">Actual Weight</th>
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($split_tree_list)): ?>
                                    <tr>
                                        <td colspan="14" align="center" style="color: #64748b; padding: 16px;">
                                            No Split product tree records found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php 
                                    $idx = 1;
                                    foreach ($split_tree_list as $tree_item): 
                                    ?>
                                        <tr>
                                            <td align="center"><?php echo $idx++; ?></td>
                                            <td align="center">
                                                <span class="level-badge">Level <?php echo htmlspecialchars($tree_item['Level'] ?? '0'); ?></span>
                                            </td>
                                            <td style="font-weight: 700; color: #2563eb;"><?php echo htmlspecialchars($tree_item['COIL_NO'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($tree_item['PRODUCT_REFERENCE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($tree_item['JOB_PROCESS'] ?? '-'); ?></td>
                                            <td style="font-weight: 600; color: #0284c7;"><?php echo htmlspecialchars($tree_item['JOB_ORDER'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($tree_item['LINE_PROCESS'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($tree_item['COIL_OPERATEDATE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($tree_item['COIL_ENDDATE'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($tree_item['ALLOY'] ?? '-'); ?></td>
                                            <td align="center"><?php echo function_exists('fmt3') ? fmt3($tree_item['THICKNESS']) : number_format((float)($tree_item['THICKNESS'] ?? 0), 3); ?></td>
                                            <td align="center"><?php echo function_exists('fmt2') ? fmt2($tree_item['WIDTH']) : number_format((float)($tree_item['WIDTH'] ?? 0), 2); ?></td>
                                            <td align="right"><?php echo function_exists('fmt2') ? fmt2($tree_item['COIL_ACTUALWEIGHT']) : number_format((float)($tree_item['COIL_ACTUALWEIGHT'] ?? 0), 2); ?></td>
                                            <td align="center">
                                                <span class="status-badge-ac"><?php echo htmlspecialchars($tree_item['COIL_STATUS'] ?? '-'); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 4: Scrap for Coil Split Product Details (SCRPPROD1) -->
                <div class="group-card">
                    <div class="group-card-header header-g4">
                        <h4 class="group-card-title">♻️ Group 4: Scrap for Coil Product Details</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-job-table">
                            <thead>
                                <tr>
                                    <th style="text-align: center;">#</th>
                                    <th>Product No</th>
                                    <th style="text-align: center;">Scrap Date</th>
                                    <th>Coil No</th>
                                    <th style="text-align: center;">Line Process</th>
                                    <th>Process</th>
                                    <th style="text-align: right;">Scrap Weight</th>
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($scrap_list)): ?>
                                    <tr>
                                        <td colspan="8" align="center" style="color: #64748b; padding: 16px;">
                                            No scrap records found for this coil.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($scrap_list as $index => $scrap): ?>
                                        <tr>
                                            <td align="center"><?php echo $index + 1; ?></td>
                                            <td style="font-weight: 700; color: #b91c1c;"><?php echo htmlspecialchars($scrap['PRODUCT_NO'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($scrap['SCRP_DATE'] ?? '-'); ?></td>
                                            <td style="font-weight: 600; color: #2563eb;"><?php echo htmlspecialchars($scrap['COIL_NO'] ?? '-'); ?></td>
                                            <td align="center"><?php echo htmlspecialchars($scrap['LINE_PROCESS'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($scrap['PROCESS'] ?? '-'); ?></td>
                                            <td align="right" style="font-weight: 600; color: #b91c1c;">
                                                <?php echo function_exists('fmt2') ? fmt2($scrap['SCRP_WEIGHT']) : number_format((float)($scrap['SCRP_WEIGHT'] ?? 0), 2); ?>
                                            </td>
                                            <td align="center">
                                                <span class="status-badge-scrap"><?php echo htmlspecialchars($scrap['SCRP_STATUS'] ?? '-'); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- GROUP 5: Graph Coil Traceability Genealogy Tree -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title" style="color: #475569;">
                            📋 Graph Coil Traceability Genealogy Tree
                        </h4>
                    </div>
                    
                    <div style="width: 100%; overflow-x: auto; padding: 20px 0; text-align: center;">
                        <?php if (empty($coil_tree_list)): ?>
                            <div style="color: #64748b; padding: 20px;">No genealogy tree data available.</div>
                        <?php else: 
                            // สร้างโครงสร้าง Mermaid Flowchart Diagram จาก $coil_tree_list
                            $mermaid_syntax = "graph TD\n";
                            
                            // Style สำหรับกล่อง Node
                            $mermaid_syntax .= "    classDef parentNode fill:#f1f5f9,stroke:#94a3b8,stroke-width:1px,color:#1e293b,font-weight:bold;\n";
                            $mermaid_syntax .= "    classDef childNode fill:#fef08a,stroke:#ca8a04,stroke-width:1px,color:#1e293b,font-weight:bold;\n";

                            foreach ($coil_tree_list as $node) {
                                $c_no = trim($node['COIL_NO'] ?? '');
                                $p_ref = trim($node['PRODUCT_REFERENCE'] ?? '');
                                $thick = function_exists('fmt3') ? fmt3($node['THICKNESS']) : number_format((float)($node['THICKNESS'] ?? 0), 2);
                                $width = function_exists('fmt2') ? fmt2($node['WIDTH']) : number_format((float)($node['WIDTH'] ?? 0), 2);
                                $level = (int)($node['Level'] ?? 0);

                                // รหัส Node ID เพื่อป้องกันปัญหาสัญลักษณ์พิเศษใน ID
                                $node_id = preg_replace('/[^a-zA-Z0-9_]/', '_', $c_no);

                                // ข้อความในกล่อง Node
                                if ($level === 0 && empty($p_ref)) {
                                    // Node แม่ด้านบนสุด (กรณีไม่มี Parent)
                                    $label = "<b>{$c_no}</b>";
                                    $mermaid_syntax .= "    {$node_id}[\"{$label}\"]:::parentNode\n";
                                } else {
                                    // Node คอยล์ลูกและโหนดหลัก
                                    $label = "<b>{$c_no}</b><br/><span style='font-size:11px; font-weight:normal;'>{$thick} x {$width}</span>";
                                    $style_class = ($level === 0) ? "parentNode" : "childNode";
                                    $mermaid_syntax .= "    {$node_id}[\"{$label}\"]:::{$style_class}\n";

                                    // สร้างเส้นเชื่อมโยง Parent -> Child
                                    if (!empty($p_ref)) {
                                        $parent_id = preg_replace('/[^a-zA-Z0-9_]/', '_', $p_ref);
                                        $mermaid_syntax .= "    {$parent_id} --> {$node_id}\n";
                                    }
                                }
                            }
                        ?>
                            <div class="mermaid" style="display: inline-block; min-width: 600px;">
                                <?php echo $mermaid_syntax; ?>
                            </div>
                        <?php endif; ?>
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
function back_home_coil(){   
    var data_fun = document.getElementById("func").value;
    window.location.assign('history_coil_log_mats.php?func='+encodeURIComponent(data_fun)); 
}   
</script>
</html>