<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

$department_func = isset($_SESSION['DEPARTMENT']) ? strtoupper(trim($_SESSION['DEPARTMENT'])) : '';
$selection_func  = isset($_SESSION['SECTION']) ? strtoupper(trim($_SESSION['SECTION'])) : '';

$allowedRoles = ['MK', 'PP', 'IT'];
$canEdit = in_array($department_func, $allowedRoles) || in_array($selection_func, $allowedRoles);

$defaultFrom = date('Y-m-d', strtotime('-4 days'));
$defaultTo   = date('Y-m-d', strtotime('+3 days'));
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium - Cold Mill (CM-M) Production Schedule</title>
    <?php include 'include/header.php';?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <style>
        body { font-family: 'Segoe UI', 'Inter', 'Tahoma', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .content-wrapper { padding: 18px 22px; }

        /* Page Header */
        .page-header-box {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
            margin-bottom: 16px; gap: 12px;
        }
        .page-title { font-size: 21px; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 10px; }
        .page-subtitle { font-size: 13px; color: #64748b; margin: 2px 0 0 0; }
        .process-pill {
            background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;
            font-size: 12px; font-weight: 700; padding: 3px 12px; border-radius: 20px;
        }
        .readonly-badge {
            background: #fef3c7; color: #92400e; border: 1px solid #fde68a;
            font-size: 12.5px; font-weight: 700; padding: 6px 14px; border-radius: 8px;
        }
        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

        /* KPI Summary Cards */
        .kpi-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px; margin-bottom: 16px;
        }
        .kpi-card {
            background: #ffffff; border-radius: 12px; padding: 14px 18px;
            border: 1px solid #e2e8f0; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .kpi-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; display: block; }
        .kpi-value { font-size: 22px; font-weight: 700; color: #0f172a; margin-top: 4px; display: block; }
        .kpi-sub { font-size: 11.5px; color: #64748b; margin-top: 2px; display: block; }

        /* Filter Bar */
        .filter-wrapper {
            display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; justify-content: space-between;
            background: #ffffff; padding: 14px 20px; border-radius: 12px;
            border: 1px solid #e2e8f0; margin-bottom: 16px;
        }
        .filter-left, .filter-right { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
        .filter-item { display: flex; flex-direction: column; gap: 4px; }
        .filter-item label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin: 0; }
        .form-control-minimal {
            border: none !important; border-bottom: 2px solid #cbd5e1 !important; border-radius: 0 !important;
            background-color: transparent !important; height: 34px; font-size: 13.5px; font-weight: 600;
            color: #1e293b; outline: none; padding: 2px 6px;
        }
        .form-control-minimal:focus { border-bottom-color: #2563eb !important; }

        /* Buttons */
        .btn-dark-modern {
            background-color: #1e293b; color: #ffffff; font-weight: 600; font-size: 13px;
            height: 36px; padding: 0 18px; border-radius: 8px; border: none; cursor: pointer;
        }
        .btn-dark-modern:hover { background-color: #0f172a; }
        .btn-add-job {
            background-color: #059669; color: #ffffff; font-weight: 600; font-size: 13px;
            height: 36px; padding: 0 16px; border-radius: 8px; border: none; cursor: pointer;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-add-job:hover { background-color: #047857; }
        .btn-confirm-rollover {
            background-color: #ea580c; color: #ffffff; font-weight: 700; font-size: 13px;
            height: 36px; padding: 0 18px; border-radius: 8px; border: none; cursor: pointer;
            display: inline-flex; align-items: center; gap: 6px;
            box-shadow: 0 2px 6px rgba(234, 88, 12, 0.35); transition: all 0.2s;
        }
        .btn-confirm-rollover:hover:not(:disabled) { background-color: #c2410c; transform: translateY(-1px); }
        .btn-confirm-rollover:disabled {
            background-color: #e2e8f0; color: #94a3b8; box-shadow: none; cursor: not-allowed;
        }
        .btn-nav-date {
            background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;
            height: 34px; padding: 0 11px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;
        }
        .btn-nav-date:hover { background: #e2e8f0; }

        /* Fixed-Header Scrollable Table Container */
        .schedule-card {
            background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .table-scroll-container {
            width: 100%;
            height: calc(100vh - 285px);
            min-height: 420px;
            overflow: auto;
            position: relative;
        }
        .cm-table {
            width: max-content;
            min-width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 13px;
        }
        .cm-table th, .cm-table td {
            box-sizing: border-box !important;
        }
        .cm-table thead th {
            position: -webkit-sticky;
            position: sticky;
            top: 0;
            background: #1e293b !important;
            color: #f8fafc !important;
            font-weight: 600;
            padding: 9px 10px;
            border-bottom: 2px solid #0f172a;
            border-right: 1px solid #334155;
            text-align: center;
            z-index: 20;
            white-space: nowrap;
        }
        .cm-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #f1f5f9;
            vertical-align: middle;
            background-color: #ffffff;
        }
        .cm-table tbody tr:hover td { background-color: #f8fafc; }

        /* =====================================================================
           Fixed Left Columns (5 คอลัมน์ซ้ายตรึงตรงกัน 100% ทั้ง th และ td)
           ===================================================================== */
        .col-sticky-prio {
            position: -webkit-sticky !important;
            position: sticky !important;
            left: 0px !important;
            width: 64px !important;
            min-width: 64px !important;
            max-width: 64px !important;
            z-index: 15;
            text-align: center;
            background-color: #ffffff !important;
        }
        .col-sticky-job {
            position: -webkit-sticky !important;
            position: sticky !important;
            left: 64px !important;
            width: 245px !important;
            min-width: 245px !important;
            max-width: 245px !important;
            z-index: 15;
            background-color: #ffffff !important;
        }
        .col-sticky-cust {
            position: -webkit-sticky !important;
            position: sticky !important;
            left: 309px !important; /* 64 + 245 */
            width: 80px !important;
            min-width: 80px !important;
            max-width: 80px !important;
            z-index: 15;
            text-align: center;
            background-color: #ffffff !important;
        }
        .col-sticky-useat {
            position: -webkit-sticky !important;
            position: sticky !important;
            left: 389px !important; /* 309 + 80 */
            width: 76px !important;
            min-width: 76px !important;
            max-width: 76px !important;
            z-index: 15;
            text-align: center;
            background-color: #ffffff !important;
        }
        .col-sticky-coil {
            position: -webkit-sticky !important;
            position: sticky !important;
            left: 465px !important; /* 389 + 76 */
            width: 105px !important;
            min-width: 105px !important;
            max-width: 105px !important;
            z-index: 15;
            text-align: center;
            background-color: #ffffff !important;
            border-right: 2px solid #cbd5e1 !important;
            box-shadow: 3px 0 6px -2px rgba(15, 23, 42, 0.12);
        }

        .cm-table tbody tr:hover td.col-sticky-prio,
        .cm-table tbody tr:hover td.col-sticky-job,
        .cm-table tbody tr:hover td.col-sticky-cust,
        .cm-table tbody tr:hover td.col-sticky-useat,
        .cm-table tbody tr:hover td.col-sticky-coil {
            background-color: #f8fafc !important;
        }

        .cm-table thead th.col-sticky-prio,
        .cm-table thead th.col-sticky-job,
        .cm-table thead th.col-sticky-cust,
        .cm-table thead th.col-sticky-useat,
        .cm-table thead th.col-sticky-coil {
            z-index: 35 !important;
            background: #0f172a !important;
        }

        /* Action Buttons in Row */
        .prio-stack { display: flex; flex-direction: column; align-items: center; gap: 4px; }
        .prio-btn {
            background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px;
            font-weight: 700; font-size: 12px; width: 38px; height: 24px; cursor: pointer;
        }
        .prio-btn:hover { background: #2563eb; color: #fff; border-color: #2563eb; }
        .mini-row-btn {
            background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 4px;
            font-size: 10px; font-weight: 700; padding: 1px 4px; cursor: pointer; width: 44px;
        }
        .mini-row-btn:hover { background: #1d4ed8; color: #ffffff; }

        .job-link { font-weight: 700; font-size: 13.5px; color: #1d4ed8; text-decoration: none; cursor: pointer; }
        .job-link:hover { text-decoration: underline; }
        .spec-text { font-weight: 600; color: #334155; font-size: 12.5px; margin-top: 2px; }
        .dim-text  { font-size: 11.5px; color: #64748b; }
        .cust-pill { background: #f1f5f9; color: #475569; font-weight: 700; font-size: 11.5px; padding: 3px 6px; border-radius: 6px; display: inline-block; }
        .useat-pill { background: #fef3c7; color: #92400e; font-weight: 700; font-size: 11.5px; padding: 3px 6px; border-radius: 6px; display: inline-block; }
        .coil-pill {
            font-weight: 700; font-size: 12px; padding: 3px 8px; border-radius: 6px;
            display: inline-block; white-space: nowrap;
        }
        .coil-pill.pending { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .coil-pill.done    { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }

        /* Progress Bar */
        .prog-wrap { margin-top: 5px; }
        .prog-track { width: 100%; height: 6px; background: #e2e8f0; border-radius: 99px; overflow: hidden; }
        .prog-fill { height: 100%; border-radius: 99px; }
        .prog-meta { display: flex; justify-content: space-between; font-size: 11px; color: #64748b; margin-top: 2px; font-weight: 600; }

        /* Daily Header & Cells */
        .th-today { background: #1d4ed8 !important; }
        .th-past  { background: #334155 !important; color: #cbd5e1 !important; }
        .th-top-bar { display: flex; justify-content: space-between; align-items: center; gap: 4px; margin-bottom: 3px; }
        .btn-postpone {
            background: rgba(255,255,255,0.18); color: #fff; border: none; border-radius: 4px;
            font-size: 10px; padding: 1px 5px; cursor: pointer; font-weight: 700;
        }
        .btn-postpone:hover { background: #f59e0b; color: #0f172a; }
        .cap-badge {
            display: inline-block; margin-top: 3px; padding: 1px 8px; border-radius: 12px;
            font-size: 11px; font-weight: 700; background: rgba(255,255,255,0.16); color: #fff;
        }
        .cap-over { background: #ef4444 !important; color: #ffffff !important; }
        .day-sum-line { font-size: 11px; font-weight: 400; opacity: 0.92; line-height: 1.3; }

        .cell-day { min-width: 126px; width: 126px; max-width: 126px; text-align: right; }
        .cell-past { background-color: #f8fafc !important; }
        .cell-today { background-color: #eff6ff !important; }

        /* Plan Input (Blue & Rollover Highlight) */
        .input-plan {
            width: 100%; text-align: right; font-weight: 700; font-size: 13px;
            color: #1d4ed8; background: #ffffff; border: 1px solid #cbd5e1;
            border-radius: 6px; padding: 3px 7px;
        }
        .input-plan:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15); outline: none; }
        .input-plan.is-past { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
        .input-plan.is-zero { color: #94a3b8; font-weight: 400; }
        .input-plan:disabled { background: #f8fafc; cursor: not-allowed; opacity: 0.85; }

        /* ไฮไลต์ช่องที่มียอด Rollover คำนวณมาใหม่ (รอ Confirm) */
        .input-plan.is-rolled {
            background-color: #fff7ed !important;
            border: 2px solid #f97316 !important;
            color: #c2410c !important;
        }
        .db-old-hint {
            font-size: 10px;
            color: #ea580c;
            font-weight: 600;
            text-align: right;
            margin-top: 2px;
            line-height: 1.1;
        }

        /* Actual Badge (High-Contrast Green) */
        .actual-row {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 4px; padding: 3px 7px; border-radius: 5px;
            background-color: #ecfdf5; border: 1px solid #a7f3d0;
            font-size: 12px;
        }
        .actual-row.has-actual { background-color: #d1fae5; border-color: #6ee7b7; }
        .actual-lbl { color: #065f46; font-weight: 700; font-size: 11px; }
        .actual-val { color: #047857; font-weight: 800; font-size: 12px; }
        .actual-row.no-actual { background-color: #f8fafc; border-color: #e2e8f0; }
        .actual-row.no-actual .actual-lbl,
        .actual-row.no-actual .actual-val { color: #94a3b8; font-weight: 500; }

        /* Remark Cell */
        .remark-cell {
            min-width: 420px;
            white-space: nowrap;
            font-size: 12px;
            color: #475569;
            padding-right: 24px !important;
        }

        /* Modals */
        .custom-modal-backdrop {
            display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55);
            z-index: 1050; align-items: center; justify-content: center; padding: 16px;
        }
        .custom-modal-backdrop.show { display: flex; }
        .custom-modal-box {
            background: #ffffff; border-radius: 14px; width: 100%; max-width: 1020px;
            max-height: 88vh; display: flex; flex-direction: column;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15); overflow: hidden;
        }
        .custom-modal-box.sm-box { max-width: 460px; }
        .custom-modal-head {
            padding: 14px 20px; background: #0f172a; color: #ffffff;
            display: flex; justify-content: space-between; align-items: center;
        }
        .custom-modal-head h5 { margin: 0; font-size: 15.5px; font-weight: 700; }
        .btn-close-modal { background: transparent; border: none; color: #94a3b8; font-size: 22px; line-height: 1; cursor: pointer; }
        .btn-close-modal:hover { color: #ffffff; }
        .custom-modal-body { padding: 18px 20px; overflow-y: auto; flex: 1; }
        .custom-modal-foot {
            padding: 12px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0;
            display: flex; justify-content: flex-end; gap: 10px;
        }
        .form-group-modern { margin-bottom: 14px; }
        .form-group-modern label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 5px; }
        .input-modern { width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 12px; font-size: 13.5px; color: #1e293b; }
        .input-modern:focus { border-color: #2563eb; outline: none; }
        .input-modern:read-only { background: #f1f5f9; color: #64748b; }
    </style>
</head>

<body>
<div class="wrapper">
<?php $menu = 'A2';?>
<?php include 'include/'.$folder_func.'/navigation.php';?>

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
                    <a class="navbar-brand" href="#">Production Planning</a>
                </div>
                <?php include 'include/navbar.php';?>
            </div>
        </nav>

        <div class="content">
            <div class="content-wrapper">

                <!-- Page Title -->
                <div class="page-header-box">
                    <div>
                        <h1 class="page-title">
                            Cold Mill Production Schedule
                            <span class="process-pill">PROCESS: CM / LINE: M</span>
                        </h1>
                        <p class="page-subtitle">Auto-calculated rollover balance (orange highlight) — click <b>Confirm Rollover</b> to save changes within selected dates</p>
                    </div>
                    <div class="header-actions">
                        <?php if ($canEdit): ?>
                            <button type="button" class="btn-confirm-rollover" id="btnConfirmRolloverTop" onclick="confirmVisibleRollover()" disabled title="Save recalculated rollover values within From Date - To Date">
                                <span>&#10004; Confirm Rollover (0)</span>
                            </button>
                            <button type="button" class="btn-add-job" onclick="openAddJobModal()">
                                <span>+ Add Job Order</span>
                            </button>
                        <?php else: ?>
                            <span class="readonly-badge">
                                &#128274; VIEW ONLY MODE (<?= htmlspecialchars($department_func ?: $selection_func ?: 'GUEST', ENT_QUOTES, 'UTF-8') ?>)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- KPI Summary Cards -->
                <div class="kpi-grid">
                    <div class="kpi-card">
                        <span class="kpi-label">Period Planned Weight</span>
                        <span class="kpi-value text-primary" id="kpiTotalPlan">0 <small style="font-size:14px;color:#64748b;">Kg</small></span>
                        <span class="kpi-sub" id="kpiJobCount">0 Active Jobs</span>
                    </div>
                    <div class="kpi-card">
                        <span class="kpi-label">Period Actual Output</span>
                        <span class="kpi-value" style="color:#059669;" id="kpiTotalActual">0 <small style="font-size:14px;color:#64748b;">Kg</small></span>
                        <span class="kpi-sub">From Coil Production (Line M/S)</span>
                    </div>
                    <div class="kpi-card">
                        <span class="kpi-label">Schedule Achievement</span>
                        <span class="kpi-value" id="kpiAchievement">0%</span>
                        <span class="kpi-sub">Actual vs. Planned Ratio</span>
                    </div>
                    <div class="kpi-card">
                        <span class="kpi-label">Peak Daily Machine Load</span>
                        <span class="kpi-value" id="kpiPeakHour">0.00 <small style="font-size:14px;color:#64748b;">Hrs</small></span>
                        <span class="kpi-sub">Max Capacity: 24.00 Hrs / Day</span>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="filter-wrapper">
                    <div class="filter-left">
                        <div class="filter-item">
                            <label>From Date</label>
                            <input type="date" id="dateFrom" class="form-control-minimal" value="<?= $defaultFrom ?>">
                        </div>
                        <div class="filter-item">
                            <label>To Date</label>
                            <input type="date" id="dateTo" class="form-control-minimal" value="<?= $defaultTo ?>">
                        </div>
                        <button type="button" class="btn-dark-modern" onclick="loadSchedule()">Search</button>
                        <button type="button" class="btn-nav-date" onclick="shiftDates(-7)">&laquo; Prev Week</button>
                        <button type="button" class="btn-nav-date" onclick="resetToday()">Today</button>
                        <button type="button" class="btn-nav-date" onclick="shiftDates(7)">Next Week &raquo;</button>
                    </div>

                    <div class="filter-right">
                        <div class="filter-item" style="min-width: 270px;">
                            <label>Quick Filter</label>
                            <input type="text" id="searchBox" class="form-control-minimal" placeholder="Filter Job, Alloy, Customer, Use At..." onkeyup="filterTable()">
                        </div>
                    </div>
                </div>

                <!-- Main Schedule Matrix Table -->
                <div class="schedule-card">
                    <div class="table-scroll-container">
                        <table class="cm-table" id="scheduleTable">
                            <thead id="scheduleHead"></thead>
                            <tbody id="scheduleBody">
                                <tr><td colspan="13" style="text-align:center; padding:40px; color:#64748b;">Loading production schedule...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>

        <?php include 'include/content-footer.php';?>
    </div>
</div>

<!-- Modals for Authorized Users -->
<?php if ($canEdit): ?>

<!-- Modal 1: Add Job Order with Auto-Split Days -->
<div class="custom-modal-backdrop" id="addJobModal">
    <div class="custom-modal-box">
        <div class="custom-modal-head">
            <h5>Add Open Job Order (Auto-Split Release Weight by Days)</h5>
            <button type="button" class="btn-close-modal" onclick="closeModal('addJobModal')">&times;</button>
        </div>
        <div class="custom-modal-body">
            <div style="display:flex; flex-wrap:wrap; gap:16px; margin-bottom:16px; align-items:flex-end;">
                <div class="form-group-modern" style="margin:0; min-width:180px;">
                    <label>Start Schedule Date</label>
                    <input type="date" id="newJobStartDate" class="input-modern" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group-modern" style="margin:0; width:140px;">
                    <label>Split Across (Days)</label>
                    <input type="number" id="newJobSplitDays" class="input-modern" value="3" min="1" max="30" oninput="renderOpenJobs(openJobsCache)">
                </div>
                <div class="form-group-modern" style="margin:0; flex:1; min-width:220px;">
                    <label>Search Open Jobs</label>
                    <input type="text" id="modalSearch" class="input-modern" placeholder="Type Job Order, Alloy, Grade, or Customer..." onkeyup="filterModalJobs()">
                </div>
            </div>

            <div style="overflow-x:auto; max-height:52vh; border:1px solid #e2e8f0; border-radius:8px;">
                <table class="cm-table" id="openJobsTable">
                    <thead>
                        <tr>
                            <th>Job Order</th>
                            <th>Alloy / Temper / Grade</th>
                            <th>Size (T x W)</th>
                            <th>ETD</th>
                            <th>Customer</th>
                            <th style="text-align:right;">Release (Kg)</th>
                            <th style="text-align:right;">Actual (Kg)</th>
                            <th style="text-align:right;">Remaining (Kg)</th>
                            <th style="text-align:right;">Avg / Day (Kg)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="openJobsBody"></tbody>
                </table>
            </div>
        </div>
        <div class="custom-modal-foot">
            <button type="button" class="btn-nav-date" onclick="closeModal('addJobModal')">Close</button>
        </div>
    </div>
</div>

<!-- Modal 3: Shift Job Schedule -->
<div class="custom-modal-backdrop" id="shiftJobModal">
    <div class="custom-modal-box sm-box">
        <div class="custom-modal-head">
            <h5>Reschedule Job: <span id="shiftJobTitle" style="color:#60a5fa;"></span></h5>
            <button type="button" class="btn-close-modal" onclick="closeModal('shiftJobModal')">&times;</button>
        </div>
        <div class="custom-modal-body">
            <input type="hidden" id="shiftJobOrder">
            <div class="form-group-modern">
                <label>Shift Schedules Starting From Date</label>
                <input type="date" id="shiftFromDate" class="input-modern" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group-modern" style="margin-bottom:0;">
                <label>Number of Days to Shift (+ Postpone / - Move Earlier)</label>
                <div style="display:flex; gap:8px; margin-bottom:8px;">
                    <button type="button" class="btn-nav-date" onclick="document.getElementById('shiftDaysInput').value = -1">-1 Day</button>
                    <button type="button" class="btn-nav-date" onclick="document.getElementById('shiftDaysInput').value = 1">+1 Day</button>
                    <button type="button" class="btn-nav-date" onclick="document.getElementById('shiftDaysInput').value = 2">+2 Days</button>
                    <button type="button" class="btn-nav-date" onclick="document.getElementById('shiftDaysInput').value = 3">+3 Days</button>
                </div>
                <input type="number" id="shiftDaysInput" class="input-modern" value="1">
            </div>
        </div>
        <div class="custom-modal-foot">
            <button type="button" class="btn-nav-date" onclick="closeModal('shiftJobModal')">Cancel</button>
            <button type="button" class="btn-add-job" onclick="executeShiftJob()">Confirm Shift</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal 2: View / Edit Job Details -->
<div class="custom-modal-backdrop" id="editMetaModal">
    <div class="custom-modal-box sm-box">
        <div class="custom-modal-head">
            <h5><?= $canEdit ? 'Edit' : 'View' ?> Schedule Details: <span id="metaJobTitle" style="color:#60a5fa;"></span></h5>
            <button type="button" class="btn-close-modal" onclick="closeModal('editMetaModal')">&times;</button>
        </div>
        <div class="custom-modal-body">
            <input type="hidden" id="metaJobOrder">
            <div class="form-group-modern">
                <label>Schedule Priority (1 - 40)</label>
                <input type="number" id="metaPriority" class="input-modern" min="1" max="40" <?= $canEdit ? '' : 'readonly' ?>>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="form-group-modern">
                    <label>Customer ID</label>
                    <input type="text" id="metaCustomer" class="input-modern" style="text-transform:uppercase;" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
                <div class="form-group-modern">
                    <label>Use At Process</label>
                    <input type="text" id="metaUseAt" class="input-modern" style="text-transform:uppercase;" <?= $canEdit ? '' : 'readonly' ?>>
                </div>
            </div>
            <div class="form-group-modern" style="margin-bottom:0;">
                <label>Remark</label>
                <textarea id="metaRemark" class="input-modern" rows="3" <?= $canEdit ? '' : 'readonly' ?>></textarea>
            </div>
        </div>
        <div class="custom-modal-foot">
            <button type="button" class="btn-nav-date" onclick="closeModal('editMetaModal')"><?= $canEdit ? 'Cancel' : 'Close' ?></button>
            <?php if ($canEdit): ?>
                <button type="button" class="btn-dark-modern" onclick="saveJobMeta()">Save Changes</button>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
<?php include 'include/footer.php';?>

<script>
const CAN_EDIT = <?= $canEdit ? 'true' : 'false' ?>;
let currentData = null;
let openJobsCache = [];

document.addEventListener('DOMContentLoaded', () => {
    loadSchedule();
});

function openModal(id) { const el = document.getElementById(id); if (el) el.classList.add('show'); }
function closeModal(id) { const el = document.getElementById(id); if (el) el.classList.remove('show'); }

function shiftDates(days) {
    const fromEl = document.getElementById('dateFrom');
    const toEl   = document.getElementById('dateTo');
    const f = new Date(fromEl.value);
    const t = new Date(toEl.value);
    f.setDate(f.getDate() + days);
    t.setDate(t.getDate() + days);
    fromEl.value = f.toISOString().split('T')[0];
    toEl.value   = t.toISOString().split('T')[0];
    loadSchedule();
}

function resetToday() {
    document.getElementById('dateFrom').value = '<?= $defaultFrom ?>';
    document.getElementById('dateTo').value   = '<?= $defaultTo ?>';
    loadSchedule();
}

async function loadSchedule() {
    const from  = document.getElementById('dateFrom').value;
    const to    = document.getElementById('dateTo').value;
    const tbody = document.getElementById('scheduleBody');
    tbody.innerHTML = '<tr><td colspan="16" style="text-align:center; padding:40px; color:#64748b;">Loading production schedule...</td></tr>';

    try {
        const res  = await fetch(`model/get_schedule.php?from=${from}&to=${to}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert('Error: ' + data.message);
            return;
        }
        currentData = data;
        updateKPIs(data);
        updateConfirmButtonState(data);
        renderTable(data);
        filterTable();
    } catch (err) {
        alert('Connection error: ' + err);
    }
}

function updateConfirmButtonState(data) {
    const btn = document.getElementById('btnConfirmRolloverTop');
    if (!btn) return;
    const count = data.pending_rollover_jobs || 0;
    if (count > 0) {
        btn.disabled = false;
        btn.innerHTML = `<span>&#10004; Confirm Rollover (${count} Jobs)</span>`;
    } else {
        btn.disabled = true;
        btn.innerHTML = `<span>&#10004; Confirm Rollover (0)</span>`;
    }
}

function updateKPIs(data) {
    let sumPlan = 0;
    let sumActual = 0;
    let peakHr = 0;

    data.dates.forEach(d => {
        const s = data.daily_summary[d];
        sumPlan   += s.plan_kg;
        sumActual += s.actual_kg;
        if (s.capacity_hours > peakHr) peakHr = s.capacity_hours;
    });

    const achievePct = sumPlan > 0 ? Math.round((sumActual / sumPlan) * 100) : 0;

    document.getElementById('kpiTotalPlan').innerHTML   = `${sumPlan.toLocaleString()} <small style="font-size:14px;color:#64748b;">Kg</small>`;
    document.getElementById('kpiJobCount').innerText    = `${data.jobs.length} Scheduled Job Orders`;
    document.getElementById('kpiTotalActual').innerHTML = `${sumActual.toLocaleString()} <small style="font-size:14px;color:#64748b;">Kg</small>`;
    document.getElementById('kpiAchievement').innerText = `${achievePct}%`;
    document.getElementById('kpiPeakHour').innerHTML    = `${peakHr.toFixed(2)} <small style="font-size:14px;color:#64748b;">Hrs</small>`;
}

function renderTable(data) {
    const thead = document.getElementById('scheduleHead');
    const tbody = document.getElementById('scheduleBody');
    const today = data.today;

    let headHtml = `
        <tr>
            <th class="col-sticky-prio">Prio</th>
            <th class="col-sticky-job" style="text-align:left;">Job Order & Specification</th>
            <th class="col-sticky-cust">Customer</th>
            <th class="col-sticky-useat">Use At</th>
            <th class="col-sticky-coil">Coils (Act/Plan)</th>
    `;

    data.dates.forEach(d => {
        const sum     = data.daily_summary[d];
        const isToday = (d === today);
        const isPast  = (d < today);
        const thClass = isToday ? 'th-today' : (isPast ? 'th-past' : '');
        const capClass = sum.capacity_hours > 24 ? 'cap-badge cap-over' : 'cap-badge';

        const parts = d.split('-');
        const dateLabel = `${parts[2]}/${parts[1]}`;
        const dayName = new Date(d).toLocaleDateString('en-US', { weekday: 'short' });

        const nextObj = new Date(d);
        nextObj.setDate(nextObj.getDate() + 1);
        const nextDateStr = nextObj.toISOString().split('T')[0];

        const moveBtn = (CAN_EDIT && sum.plan_kg > 0)
            ? `<button type="button" class="btn-postpone" onclick="postponeDay('${d}', '${nextDateStr}')" title="Move all plans of ${dateLabel} to next day">&raquo;</button>`
            : '';

        headHtml += `
            <th class="${thClass}">
                <div class="th-top-bar">
                    <span style="font-size:13px;">${dateLabel} <small style="font-weight:400;">(${dayName})</small></span>
                    ${moveBtn}
                </div>
                <div class="day-sum-line">Plan: <b>${sum.plan_kg.toLocaleString()}</b></div>
                <div class="day-sum-line">Act: <b>${sum.actual_kg.toLocaleString()}</b></div>
                <div class="${capClass}">${sum.capacity_hours.toFixed(1)} hrs</div>
            </th>
        `;
    });
    headHtml += `<th style="text-align:left;">Remark</th></tr>`;
    thead.innerHTML = headHtml;

    if (data.jobs.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${6 + data.dates.length}" style="text-align:center; padding:40px; color:#64748b;">No production schedule found for the selected date range.</td></tr>`;
        return;
    }

    let bodyHtml = '';
    data.jobs.forEach(job => {
        const pct = job.release_weight > 0 ? Math.min(100, Math.round((job.total_actual_weight / job.release_weight) * 100)) : 0;
        const fillColor = pct >= 100 ? '#059669' : '#2563eb';
        const jobJson = JSON.stringify(job).replace(/'/g, "&#39;");

        const planCoil  = job.plan_coil || 0;
        const actCoil   = job.actual_coil || 0;
        const coilDone  = (planCoil > 0 && actCoil >= planCoil);
        const coilClass = coilDone ? 'coil-pill done' : 'coil-pill pending';

        const shiftBtnHtml = CAN_EDIT
            ? `<button type="button" class="mini-row-btn" onclick="openShiftModal('${job.job_order}')" title="Shift Schedule Dates">&#8644; Shift</button>`
            : '';

        bodyHtml += `
            <tr data-search="${job.job_order} ${job.alloy} ${job.grade} ${job.customer} ${job.use_at_process}">
                <td class="col-sticky-prio">
                    <div class="prio-stack">
                        <button type="button" class="prio-btn" onclick='openMetaModal(${jobJson})' title="${CAN_EDIT ? 'Edit Priority & Details' : 'View Details'}">${job.priority}</button>
                        ${shiftBtnHtml}
                    </div>
                </td>
                <td class="col-sticky-job">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <a class="job-link" onclick='openMetaModal(${jobJson})'>${job.job_order}</a>
                        <span style="font-size:11px; color:#64748b;">ETD: ${job.etd_date}</span>
                    </div>
                    <div class="spec-text">${job.alloy}-${job.temper} <span style="color:#64748b;font-weight:400;">(${job.grade})</span></div>
                    <div class="dim-text">${job.thickness.toFixed(3)} mm &times; ${job.width} mm</div>
                    <div class="prog-wrap">
                        <div class="prog-track">
                            <div class="prog-fill" style="width:${pct}%; background:${fillColor};"></div>
                        </div>
                        <div class="prog-meta">
                            <span>${job.total_actual_weight.toLocaleString()} / ${job.release_weight.toLocaleString()} Kg</span>
                            <span style="color:${fillColor};">${pct}%</span>
                        </div>
                    </div>
                </td>
                <td class="col-sticky-cust"><span class="cust-pill">${job.customer || '-'}</span></td>
                <td class="col-sticky-useat"><span class="useat-pill">${job.use_at_process || '-'}</span></td>
                <td class="col-sticky-coil">
                    <span class="${coilClass}" title="Actual Finished Coils / Planned Coils">
                        ${actCoil} / ${planCoil}
                    </span>
                </td>
        `;

        data.dates.forEach(d => {
            const cell         = job.schedule[d];
            const isPast       = (d < today);
            const isToday      = (d === today);
            const tdClass      = isToday ? 'cell-day cell-today' : (isPast ? 'cell-day cell-past' : 'cell-day');
            const isRolled     = cell.is_rolled;
            const inpClass     = `input-plan ${isPast ? 'is-past' : ''} ${cell.disp_plan_kg <= 0 ? 'is-zero' : ''} ${isRolled ? 'is-rolled' : ''}`;
            const planVal      = cell.disp_plan_kg > 0 ? cell.disp_plan_kg : '';
            const actClass     = cell.actual_kg > 0 ? 'actual-row has-actual' : 'actual-row no-actual';
            const disabledAttr = CAN_EDIT ? '' : 'disabled';
            const coilDayText  = (cell.actual_coil && cell.actual_coil > 0) ? ` <small style="font-weight:700;">(${cell.actual_coil}c)</small>` : '';

            const oldHintHtml  = isRolled
                ? `<div class="db-old-hint" title="Current saved value in DB">DB: ${cell.db_plan_kg.toLocaleString()}</div>`
                : '';

            bodyHtml += `
                <td class="${tdClass}">
                    <input type="number"
                           class="${inpClass}"
                           value="${planVal}"
                           data-old="${cell.db_plan_kg}"
                           data-past="${isPast ? '1' : '0'}"
                           placeholder="0"
                           ${disabledAttr}
                           onchange="onPlanChange(this, '${job.job_order}', '${d}', ${job.priority}, '${job.use_at_process}', '${job.customer}')">
                    ${oldHintHtml}
                    <div class="${actClass}">
                        <span class="actual-lbl">ACT</span>
                        <span class="actual-val">${cell.actual_kg.toLocaleString()}${coilDayText}</span>
                    </div>
                </td>
            `;
        });

        bodyHtml += `<td class="remark-cell">${job.remark || '-'}</td></tr>`;
    });

    tbody.innerHTML = bodyHtml;
}

// Confirm & Save Rollover Values ONLY within Visible Date Range (From Date - To Date)
async function confirmVisibleRollover() {
    if (!CAN_EDIT || !currentData) return;

    const from = document.getElementById('dateFrom').value;
    const to   = document.getElementById('dateTo').value;
    const items = [];

    currentData.jobs.forEach(job => {
        currentData.dates.forEach(d => {
            const cell = job.schedule[d];
            if (cell && cell.is_rolled) {
                items.push({
                    job_order: job.job_order,
                    schedule_date: d,
                    weight: cell.disp_plan_kg,
                    priority: job.priority,
                    use_at_process: job.use_at_process,
                    customer: job.customer
                });
            }
        });
    });

    if (items.length === 0) {
        alert('No pending rollover changes to confirm.');
        return;
    }

    const ok = confirm(`Confirm Rollover Update:\nSave recalculated rollover weights for ${currentData.pending_rollover_jobs} job(s) strictly within ${from} to ${to}?`);
    if (!ok) return;

    const btn = document.getElementById('btnConfirmRolloverTop');
    btn.disabled = true;

    try {
        const res = await fetch('model/save_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'confirm_visible_rollover',
                items: items
            })
        });
        const text = await res.text();
        let result;
        try {
            result = JSON.parse(text);
        } catch (parseErr) {
            alert('Server response error:\n' + text.substring(0, 300));
            btn.disabled = false;
            return;
        }

        if (result.status === 'success') {
            loadSchedule();
        } else {
            alert('Confirm failed: ' + result.message);
            btn.disabled = false;
        }
    } catch (err) {
        alert('Connection error: ' + err);
        btn.disabled = false;
    }
}

// Inline Save on Plan Weight Change
async function onPlanChange(inputEl, jobOrder, scheduleDate, priority, useAtProcess, customer) {
    if (!CAN_EDIT) return;

    const newWeight = parseFloat(inputEl.value) || 0;
    const oldWeight = parseFloat(inputEl.dataset.old) || 0;
    const isPast    = inputEl.dataset.past === '1';

    if (newWeight === oldWeight) return;

    if (isPast) {
        const ok = confirm(`Past Date Confirmation:\n${scheduleDate} is in the past.\nDo you want to change planned weight from ${oldWeight.toLocaleString()} to ${newWeight.toLocaleString()} Kg?`);
        if (!ok) {
            inputEl.value = oldWeight > 0 ? oldWeight : '';
            return;
        }
    }

    inputEl.disabled = true;
    try {
        const res = await fetch('model/save_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save_cell',
                job_order: jobOrder,
                schedule_date: scheduleDate,
                weight: newWeight,
                priority: priority,
                use_at_process: useAtProcess,
                customer: customer
            })
        });
        const result = await res.json();
        if (result.status === 'success') {
            loadSchedule();
        } else {
            alert('Save failed: ' + result.message);
            inputEl.value = oldWeight > 0 ? oldWeight : '';
            inputEl.disabled = false;
        }
    } catch (err) {
        alert('Connection error: ' + err);
        inputEl.disabled = false;
    }
}

// Shift Single Job Modal & Execution
function openShiftModal(jobOrder) {
    if (!CAN_EDIT) return;
    document.getElementById('shiftJobTitle').innerText = jobOrder;
    document.getElementById('shiftJobOrder').value     = jobOrder;
    document.getElementById('shiftFromDate').value     = currentData ? currentData.today : '<?= date('Y-m-d') ?>';
    document.getElementById('shiftDaysInput').value    = 1;
    openModal('shiftJobModal');
}

async function executeShiftJob() {
    if (!CAN_EDIT) return;
    const jobOrder  = document.getElementById('shiftJobOrder').value;
    const fromDate  = document.getElementById('shiftFromDate').value;
    const shiftDays = parseInt(document.getElementById('shiftDaysInput').value) || 0;

    if (shiftDays === 0) {
        alert('Please enter a non-zero number of days.');
        return;
    }

    const res = await fetch('model/save_schedule.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'shift_job',
            job_order: jobOrder,
            from_date: fromDate,
            shift_days: shiftDays
        })
    });
    const result = await res.json();
    if (result.status === 'success') {
        closeModal('shiftJobModal');
        loadSchedule();
    } else {
        alert('Shift failed: ' + result.message);
    }
}

// Postpone Entire Day to Next Day
async function postponeDay(sourceDate, targetDate) {
    if (!CAN_EDIT) return;
    const ok = confirm(`Postpone Entire Day:\nMove ALL scheduled jobs from ${sourceDate} to ${targetDate}?`);
    if (!ok) return;

    const res = await fetch('model/save_schedule.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'postpone_day',
            source_date: sourceDate,
            target_date: targetDate
        })
    });
    const result = await res.json();
    if (result.status === 'success') {
        loadSchedule();
    } else {
        alert('Postpone failed: ' + result.message);
    }
}

// Open Add Job Modal
async function openAddJobModal() {
    if (!CAN_EDIT) return;
    document.getElementById('modalSearch').value = '';
    openModal('addJobModal');
    await fetchOpenJobs('');
}

async function fetchOpenJobs(query) {
    const tbody = document.getElementById('openJobsBody');
    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center; padding:24px; color:#64748b;">Fetching Cold Mill jobs...</td></tr>';

    try {
        const res = await fetch(`model/get_open_jobs.php?q=${encodeURIComponent(query)}`);
        const result = await res.json();
        if (result.status === 'success') {
            openJobsCache = result.data;
            renderOpenJobs(openJobsCache);
        } else {
            tbody.innerHTML = `<tr><td colspan="10" style="text-align:center; padding:24px; color:#dc2626;">Error: ${result.message}</td></tr>`;
        }
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="10" style="text-align:center; padding:24px; color:#dc2626;">Connection error: ${err}</td></tr>`;
    }
}

function renderOpenJobs(list) {
    const tbody = document.getElementById('openJobsBody');
    const splitDays = Math.max(1, parseInt(document.getElementById('newJobSplitDays').value) || 1);
    let html = '';

    list.forEach(j => {
        const rem = Math.max(0, j.release_weight - j.actual_weight);
        const target = rem > 0 ? rem : j.release_weight;
        const avgPerDay = Math.round(target / splitDays);

        html += `
            <tr>
                <td style="font-weight:700; color:#1d4ed8; white-space:nowrap;">${j.job_order}</td>
                <td style="white-space:nowrap;">${j.alloy}-${j.temper} (${j.grade})</td>
                <td style="white-space:nowrap;">${j.thickness.toFixed(3)} &times; ${j.width}</td>
                <td style="text-align:center; white-space:nowrap;">${j.etd_date}</td>
                <td style="text-align:center;"><span class="cust-pill">${j.customer || '-'}</span></td>
                <td style="text-align:right; font-weight:700;">${j.release_weight.toLocaleString()}</td>
                <td style="text-align:right; color:#059669; font-weight:600;">${j.actual_weight.toLocaleString()}</td>
                <td style="text-align:right; color:#d97706; font-weight:700;">${rem.toLocaleString()}</td>
                <td style="text-align:right; color:#1d4ed8; font-weight:700; white-space:nowrap;">~${avgPerDay.toLocaleString()} / d</td>
                <td style="text-align:center; white-space:nowrap;">
                    <button type="button" class="btn-add-job" style="height:28px; padding:0 10px; font-size:11.5px;" onclick="addJobWithSplit('${j.job_order}', '${j.customer}')">+ Add</button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html || '<tr><td colspan="10" style="text-align:center; padding:24px; color:#64748b;">No matching Job Orders found.</td></tr>';
}

async function addJobWithSplit(jobOrder, customer) {
    if (!CAN_EDIT) return;
    const startDate = document.getElementById('newJobStartDate').value;
    const numDays   = Math.max(1, parseInt(document.getElementById('newJobSplitDays').value) || 1);

    const res = await fetch('model/save_schedule.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'split_add',
            job_order: jobOrder,
            start_date: startDate,
            num_days: numDays,
            priority: 1,
            customer: customer
        })
    });
    const result = await res.json();
    if (result.status === 'success') {
        closeModal('addJobModal');
        const endDateObj = new Date(startDate);
        endDateObj.setDate(endDateObj.getDate() + numDays - 1);
        const endDateStr = endDateObj.toISOString().split('T')[0];

        if (startDate < document.getElementById('dateFrom').value) document.getElementById('dateFrom').value = startDate;
        if (endDateStr > document.getElementById('dateTo').value) document.getElementById('dateTo').value = endDateStr;
        loadSchedule();
    } else {
        alert('Failed to add job: ' + result.message);
    }
}

// View / Edit Job Metadata Modal
function openMetaModal(job) {
    document.getElementById('metaJobTitle').innerText = job.job_order;
    document.getElementById('metaJobOrder').value     = job.job_order;
    document.getElementById('metaPriority').value     = job.priority;
    document.getElementById('metaCustomer').value     = job.customer;
    document.getElementById('metaUseAt').value        = job.use_at_process;
    document.getElementById('metaRemark').value       = job.remark;
    openModal('editMetaModal');
}

async function saveJobMeta() {
    if (!CAN_EDIT) return;
    const payload = {
        action: 'update_meta',
        job_order: document.getElementById('metaJobOrder').value,
        priority: document.getElementById('metaPriority').value,
        customer: document.getElementById('metaCustomer').value,
        use_at_process: document.getElementById('metaUseAt').value,
        remark: document.getElementById('metaRemark').value
    };
    const res = await fetch('model/save_schedule.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await res.json();
    if (result.status === 'success') {
        closeModal('editMetaModal');
        loadSchedule();
    } else {
        alert('Error: ' + result.message);
    }
}

// Quick Filters
function filterTable() {
    const q = document.getElementById('searchBox').value.toUpperCase();
    document.querySelectorAll('#scheduleBody tr').forEach(tr => {
        const text = (tr.dataset.search || '').toUpperCase();
        tr.style.display = text.includes(q) ? '' : 'none';
    });
}

function filterModalJobs() {
    clearTimeout(window.modalSearchTimer);
    const q = document.getElementById('modalSearch').value.trim();
    window.modalSearchTimer = setTimeout(() => {
        fetchOpenJobs(q);
    }, 350);
}
</script>
</html>