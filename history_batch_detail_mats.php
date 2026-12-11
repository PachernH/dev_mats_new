<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

// ดึงค่า BATCH_NO จาก URL (ใช้พารามิเตอร์ search_no)
$batch_no = isset($_GET['search_no']) ? htmlspecialchars(trim($_GET['search_no']), ENT_QUOTES, 'UTF-8') : '';

// ป้องกันกรณีไม่มี Session
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

include("dbcon_mats-new.php");
include 'function_mats.php';

$batch_data = null;

if (!empty($batch_no)) {
    // Query ดึงข้อมูลจากตาราง FRNCPRCS1 ตาม BATCH_NO
    $sql_batch = "SELECT BATCH_NO, BATCH_REFERENCE, BATCH_DATE, LINE_PROCESS, PRIMARY_SMELT, SECONDARY_SMELT,
                         MATERIAL_IN, ALLOY, AL_REMAIN, AL_INGOT, COIL_REMELT, CAST_SCRAP, OTHER_SCRAP,
                         SCRAP_WIRE, RECYCLE_SCRAP, MASTER_ALLOY, TOTAL_CHARGE, TOTAL_DROSS, BALANCE_BATCH
                  FROM FRNCPRCS1
                  WHERE BATCH_NO = :batch_no";
            
    $stmt_batch = $conn->prepare($sql_batch);
    $stmt_batch->bindParam(':batch_no', $batch_no, PDO::PARAM_STR);
    $stmt_batch->execute();
    $batch_data = $stmt_batch->fetch(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Batch Information</title>
    <?php include 'include/header.php';?>
    <link href="assets-graph/styles.css" rel="stylesheet" />

    <style>
        /* สไตล์หลักอ้างอิงจาก job_order_view_mats.php และ history_coil_detail_mats.php */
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
            border-bottom: 1.5px solid #93c5fd;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .group-card-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #1d4ed8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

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
            width: 12%;
        }
        .spec-table td {
            background-color: #ffffff;
            color: #0f172a;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            width: 13%;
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
        .spec-table td.val-dross {
            background-color: #fef2f2;
            color: #dc2626;
            font-weight: 800;
        }
        .spec-table td.val-balance {
            background-color: #ecfdf5;
            color: #059669;
            font-weight: 800;
        }
        .unit-tag {
            font-size: 10.5px;
            font-weight: 600;
            color: #64748b;
            margin-left: 3px;
        }

        .table-responsive {
            border: none !important;
            margin-top: 0;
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
                            BATCH NO: 
                            <a href="history_coil_log_mats.php?func=<?php echo $folder_func ?>&search_no=<?php echo htmlspecialchars($batch_no); ?>" class="f-view-box-accent" style="text-decoration:none; margin-left:4px;">
                                <?php echo htmlspecialchars($batch_no); ?>
                            </a>
                        </span>
                    </div>
                    <?php if ($batch_data): ?>
                    <div style="font-size: 11px; font-weight: 700; color: #64748b;">
                        LINE PROCESS: <strong style="color:#0f172a;"><?php echo htmlspecialchars($batch_data['LINE_PROCESS'] ?? '-'); ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$batch_data): ?>
                <div class="group-card">
                    <div class="alert alert-warning" style="margin:0;">
                        No details were found for Batch No: <strong><?php echo htmlspecialchars($batch_no); ?></strong>
                    </div>
                </div>
            <?php else: ?>

                <!-- Furnace Melting Batch Information -->
                <div class="group-card">
                    <div class="group-card-header">
                        <h4 class="group-card-title">🔥 Furnace Melting Batch Information</h4>
                        <span style="font-size: 11px; font-weight: 700; color: #64748b;">
                            ALLOY: <strong style="color:#1d4ed8;"><?php echo htmlspecialchars($batch_data['ALLOY'] ?? '-'); ?></strong>
                        </span>
                    </div>

                    <!-- หมวดหมู่ 1: Batch Identification & Smelt Origin -->
                    <div class="sub-cat-title">1. Batch Identification & Smelt Origin</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>Batch No.</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($batch_data['BATCH_NO'] ?? '-'); ?></td>
                                    <th>Batch Reference</th>
                                    <td><?php echo htmlspecialchars($batch_data['BATCH_REFERENCE'] ?? '-'); ?></td>
                                    <th>Batch Date</th>
                                    <td><?php echo htmlspecialchars($batch_data['BATCH_DATE'] ?? '-'); ?></td>
                                    <th>Line Process</th>
                                    <td><?php echo htmlspecialchars($batch_data['LINE_PROCESS'] ?? '-'); ?></td>
                                </tr>
                                <tr>
                                    <th>Primary Smelt</th>
                                    <td><?php echo htmlspecialchars($batch_data['PRIMARY_SMELT'] ?? '-'); ?></td>
                                    <th>Secondary Smelt</th>
                                    <td><?php echo htmlspecialchars($batch_data['SECONDARY_SMELT'] ?? '-'); ?></td>
                                    <th>Material In</th>
                                    <td><?php echo htmlspecialchars($batch_data['MATERIAL_IN'] ?? '-'); ?></td>
                                    <th>Alloy</th>
                                    <td class="val-highlight"><?php echo htmlspecialchars($batch_data['ALLOY'] ?? '-'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 2: Materials & Charge Quantities -->
                    <div class="sub-cat-title">2. Materials & Charge Quantities (KG)</div>
                    <div class="table-responsive">
                        <table class="spec-table">
                            <tbody>
                                <tr>
                                    <th>AL Remain Batch</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['AL_REMAIN'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                    <th>AL Ingot Qty.</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['AL_INGOT'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                    <th>Coil Remelt Qty.</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['COIL_REMELT'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                    <th>Casting Scrap Qty.</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['CAST_SCRAP'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                </tr>
                                <tr>
                                    <th>Other Scrap Qty.</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['OTHER_SCRAP'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                    <th>Scrap Wire (Talon)</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['SCRAP_WIRE'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                    <th>Recycle Scrap (Talon)</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['RECYCLE_SCRAP'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                    <th>Master Alloy</th>
                                    <td class="val-num"><?php echo fmt2($batch_data['MASTER_ALLOY'] ?? 0); ?><span class="unit-tag">Kg.</span></td>
                                </tr>
                                <tr>
                                    <th>Total Charge Qty.</th>
                                    <td colspan="7" class="val-num val-highlight" style="text-align:left;">
                                        <?php echo fmt2($batch_data['TOTAL_CHARGE'] ?? 0); ?><span class="unit-tag">Kg.</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- หมวดหมู่ 3: Total Dross & Balance Qty. -->
                    <div class="sub-cat-title">3. Dross & Balance Summary (KG)</div>
                    <div class="table-responsive">
                        <table class="spec-table" style="margin-bottom: 0;">
                            <tbody>
                                <tr>
                                    <th>Total Dross Qty.</th>
                                    <td colspan="3" class="val-num val-dross" style="text-align:left;">
                                        <?php echo fmt2($batch_data['TOTAL_DROSS'] ?? 0); ?><span class="unit-tag" style="color:#dc2626;">Kg.</span>
                                    </td>
                                    <th>Balance Qty.</th>
                                    <td colspan="3" class="val-num val-balance" style="text-align:left;">
                                        <?php echo fmt2($batch_data['BALANCE_BATCH'] ?? 0); ?><span class="unit-tag" style="color:#059669;">Kg.</span>
                                    </td>
                                </tr>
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
    window.location.assign('history_coil_log_mats.php?func='+encodeURIComponent(data_fun)); 
}
</script>
</html>