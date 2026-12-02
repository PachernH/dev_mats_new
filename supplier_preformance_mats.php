<?php
session_start();

$iduser_func     = isset($_SESSION['ID']) ? htmlspecialchars((string)$_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func     = isset($_SESSION['FUNC']) ? htmlspecialchars((string)$_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$position_func   = isset($_SESSION['POSITION']) ? strtoupper(trim((string)$_SESSION['POSITION'])) : '';
$department_func = isset($_SESSION['DEPARTMENT']) ? strtoupper(trim((string)$_SESSION['DEPARTMENT'])) : '';

if (empty($iduser_func)) {
    header("Location: index.php");
    exit();
}

require_once __DIR__ . '/model/supplier_preformance_model.php';

$current_func   = strtoupper(trim(!empty($folder_func) ? $folder_func : (string)($_GET['func'] ?? '')));
$can_manage     = canManageSupplierPerformance();
$remark_options = getRemarkOptions();

$search_kw  = isset($_GET['q']) ? htmlspecialchars(strtoupper(trim((string)$_GET['q'])), ENT_QUOTES, 'UTF-8') : '';
$date_from  = isset($_GET['date_from']) ? htmlspecialchars(trim((string)$_GET['date_from']), ENT_QUOTES, 'UTF-8') : '';
$date_to    = isset($_GET['date_to']) ? htmlspecialchars(trim((string)$_GET['date_to']), ENT_QUOTES, 'UTF-8') : '';
$active_tab = (($_GET['tab'] ?? 'completed') === 'pending') ? 'pending' : 'completed';

$filters = [
    'search'    => htmlspecialchars_decode($search_kw, ENT_QUOTES),
    'date_from' => $date_from,
    'date_to'   => $date_to,
];

$completed_rows = [];
$pending_rows   = [];
$db_error       = '';

if (isset($conn) && ($conn instanceof PDO)) {
    try {
        $completed_rows = getCompletedRecords($conn, $filters);
        $pending_rows   = getPendingRecords($conn, $filters);
    } catch (Throwable $e) {
        $db_error = $e->getMessage();
    }
} else {
    $db_error = 'ไม่สามารถเชื่อมต่อฐานข้อมูล MP2 ได้';
}
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Supplier Performance</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />

    <style>
        body {
            font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif;
            background-color: #f8fafc;
            color: #334155;
            -webkit-font-smoothing: antialiased;
        }
        .main-panel { background-color: #f8fafc !important; }
        .main-panel .content { padding: 20px !important; }

        .dashboard-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.08);
            padding: 24px;
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
        }

        .filter-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: flex-end;
            background: #ffffff;
            padding: 18px 24px;
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }
        .filter-item { display: flex; flex-direction: column; gap: 6px; }
        .filter-item label {
            font-size: 11.5px;
            font-weight: 700;
            color: #64748b;
            margin: 0;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .form-control-minimal {
            border: none !important;
            border-bottom: 2px solid #cbd5e1 !important;
            border-radius: 0 !important;
            background-color: transparent !important;
            padding-left: 4px !important;
            padding-right: 4px !important;
            height: 40px;
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            transition: border-color 0.2s ease;
            box-shadow: none !important;
        }
        .form-control-minimal:focus {
            border-bottom-color: #2563eb !important;
            outline: none;
        }

        .btn-search {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 0.5px;
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            transition: all 0.2s;
        }
        .btn-search:hover { background-color: #0f172a; color: #ffffff; transform: translateY(-1px); }

        .btn-reset {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            font-size: 13px;
            height: 40px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            transition: all 0.2s;
        }
        .btn-reset:hover { background-color: #e2e8f0; color: #0f172a; }

        .btn-create-sp {
            background-color: #059669;
            color: #ffffff;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 0.5px;
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .btn-create-sp:hover { background-color: #047857; color: #ffffff; transform: translateY(-1px); }

        .section-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }
        .sp-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: #475569;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .sp-tab-btn.active-completed {
            background-color: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.14);
        }
        .sp-tab-btn.active-pending {
            background-color: #b45309;
            color: #ffffff;
            border-color: #b45309;
            box-shadow: 0 4px 10px rgba(180, 83, 9, 0.16);
        }
        .tab-count-pill {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
        }
        .sp-tab-btn.active-completed .tab-count-pill,
        .sp-tab-btn.active-pending .tab-count-pill {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .badge-doc {
            display: inline-block;
            background-color: #eff6ff;
            color: #1d4ed8;
            font-weight: 700;
            font-size: 12px;
            padding: 4px 9px;
            border-radius: 6px;
            border: 1px solid #bfdbfe;
        }
        .badge-pending {
            display: inline-block;
            background-color: #fffbeb;
            color: #b45309;
            font-weight: 700;
            font-size: 12px;
            padding: 4px 9px;
            border-radius: 6px;
            border: 1px solid #fde68a;
        }
        .badge-urgent {
            background-color: #fee2e2;
            color: #b91c1c;
            font-weight: 700;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        .badge-normal {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .btn-row-update {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 5px 11px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-row-update:hover { background-color: #1d4ed8; color: #ffffff; }

        .btn-row-detail {
            background-color: #f8fafc;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s ease;
        }
        .btn-row-detail:hover { background-color: #e2e8f0; color: #0f172a; text-decoration: none; }

        .btn-row-create {
            background-color: #059669;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 5px 11px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s ease;
        }
        .btn-row-create:hover { background-color: #047857; color: #ffffff; text-decoration: none; }

        .sp-table { width: 100% !important; margin: 0 !important; border-collapse: collapse; }
        .sp-table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 8px !important;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }
        .sp-table td {
            padding: 9px 8px !important;
            vertical-align: middle;
            font-size: 13px;
            border-bottom: 1px solid #f1f5f9;
            white-space: nowrap;
        }
        .sp-table tbody tr:hover td { background-color: #f8fafc !important; }

        .dataTables_wrapper {
            width: 100%;
            clear: both;
        }

        .dataTables_scrollHead table.sp-table,
        .dataTables_scrollBody table.sp-table {
            width: 100% !important;
            margin: 0 !important;
        }

        .dataTables_scrollBody thead tr,
        .dataTables_scrollBody thead th {
            height: 0 !important;
            line-height: 0 !important;
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            margin: 0 !important;
            border: none !important;
            visibility: hidden !important;
            font-size: 0 !important;
        }

        .dataTables_scrollBody thead th::before,
        .dataTables_scrollBody thead th::after {
            display: none !important;
            content: "" !important;
        }

        .sp-table th {
            position: relative;
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 22px 10px 10px !important;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }


        /* Modal Quick Update */
        .sp-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .sp-modal-backdrop.open { display: flex; }
        .sp-modal-card {
            background: #ffffff;
            border-radius: 14px;
            width: 100%;
            max-width: 680px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .sp-modal-header {
            padding: 16px 22px;
            background: #0f172a;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sp-modal-body { padding: 20px 22px; max-height: 75vh; overflow-y: auto; }
        .sp-modal-footer {
            padding: 14px 22px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .readonly-box {
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            font-weight: 600;
        }
        .action-group { display: inline-flex; align-items: center; gap: 6px; }
    </style>
</head>
<body>

<div class="wrapper">
    <?php $menu = 'A9'; ?>
    <?php include 'include/' . $folder_func . '/navigation.php'; ?>

    <div class="main-panel">
        <nav class="navbar navbar-default navbar-fixed">
            <div class="container-fluid">
                <div class="navbar-header">
                    <a class="navbar-brand" style="font-weight:700; color:#1e293b; font-size: 20px;" href="supplier_preformance_mats.php?func=<?php echo $folder_func; ?>">
                        Supplier Performance (PR / PO Tracking)
                        <?php if (!$can_manage): ?>
                            <span class="badge" style="background-color:#64748b; font-size:11px; margin-left:8px;">VIEW ONLY</span>
                        <?php else: ?>
                            <span class="badge" style="background-color:#059669; font-size:11px; margin-left:8px;">MANAGE AUTHORIZED (<?php echo htmlspecialchars($department_func . '/' . $current_func, ENT_QUOTES, 'UTF-8'); ?>)</span>
                        <?php endif; ?>
                    </a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="container-fluid" style="padding-top: 20px;">
            <?php if ($db_error !== ''): ?>
                <div class="alert alert-danger" style="border-radius:10px;">
                    <strong>Database Error:</strong> <?php echo htmlspecialchars($db_error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- Search & Filter Bar -->
            <div class="filter-wrapper">
                <div class="filter-item" style="flex: 1.5; min-width: 220px;">
                    <label for="sp_search">Search PR No / PO No / Item No</label>
                    <input class="form-control-minimal" name="sp_search" id="sp_search" type="text"
                           placeholder="Enter PR No, PO No, Item No..."
                           value="<?php echo $search_kw; ?>"
                           oninput="this.value = this.value.toUpperCase()"
                           onkeydown="if(event.key==='Enter'){ event.preventDefault(); applyFilter(); }" />
                </div>
                <div class="filter-item" style="flex: 1; min-width: 155px;">
                    <label for="date_from">PO Generated From</label>
                    <input class="form-control" name="date_from" id="date_from" type="date"
                           value="<?php echo $date_from; ?>" onchange="applyFilter()" />
                </div>
                <div class="filter-item" style="flex: 1; min-width: 155px;">
                    <label for="date_to">PO Generated To</label>
                    <input class="form-control" name="date_to" id="date_to" type="date"
                           value="<?php echo $date_to; ?>" onchange="applyFilter()" />
                </div>
                <div class="filter-item" style="display: flex; flex-direction: row; flex-wrap: wrap; gap: 8px;">
                    <button type="button" class="btn btn-search" onclick="applyFilter()">SEARCH</button>
                    <button type="button" class="btn btn-reset" onclick="resetFilter()">CLEAR</button>
                    <?php if ($can_manage): ?>
                        <a href="supplier_preformance_entry_mats.php?func=<?php echo $folder_func; ?>" class="btn-create-sp">
                            + CREATE NEW
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section Switcher Tabs -->
            <div class="section-tabs">
                <button type="button"
                        id="tab_btn_completed"
                        class="sp-tab-btn <?php echo $active_tab === 'completed' ? 'active-completed' : ''; ?>"
                        onclick="switchSection('completed')">
                    <span>Completed</span>
                    <span class="tab-count-pill"><?php echo count($completed_rows); ?></span>
                </button>
                <button type="button"
                        id="tab_btn_pending"
                        class="sp-tab-btn <?php echo $active_tab === 'pending' ? 'active-pending' : ''; ?>"
                        onclick="switchSection('pending')">
                    <span>Pending</span>
                    <span class="tab-count-pill"><?php echo count($pending_rows); ?></span>
                </button>
            </div>

            <!-- SECTION 1: COMPLETED (PRFMRCRD1) -->
            <div id="section_completed" class="row" style="<?php echo $active_tab === 'completed' ? '' : 'display:none;'; ?>">
                <div class="col-md-12">
                    <div class="dashboard-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 15px;">
                            <h4 style="margin:0; font-weight:700; color:#1e293b; font-size:16px;">
                                Completed รายการที่ทำแล้ว แสดงสูงสุด 200 รายการล่าสุด 
                            </h4>
                        </div>

                        <div class="table-responsive">
                            <table id="tbl_completed" class="table sp-table">
                                <thead>
                                    <tr>
                                        <th style="text-align:center;">PR No</th>
                                        <th style="text-align:center;">Seq</th>
                                        <th style="text-align:left;">Item No</th>
                                        <th style="text-align:center;">PO No</th>
                                        <th style="text-align:center;">PR Received</th>
                                        <th style="text-align:center;">PO Generated</th>
                                        <th style="text-align:center;">PO Approved</th>
                                        <th style="text-align:center;">Status</th>
                                        <th style="text-align:center;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($completed_rows as $r): ?>
                                    <?php
                                        $req_no     = htmlspecialchars(trim((string)($r['REQUISITIONNUM'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $seq_num    = htmlspecialchars((string)($r['SEQNUM'] ?? ''), ENT_QUOTES, 'UTF-8');
                                        $item_num   = htmlspecialchars(trim((string)($r['ITEMNUM'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $po_num     = htmlspecialchars(trim((string)($r['PONUM'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $pr_rcv_raw = formatDateForInput($r['DATEPRRECEIVED'] ?? null, '');
                                        $po_gen_raw = formatDateForInput($r['DATEPOGENERATED'] ?? null, '');
                                        $po_app_raw = formatDateForInput($r['DATEPOAPPROVED'] ?? null, '');
                                        $pr_rcv_txt = $pr_rcv_raw !== '' ? date('d/m/Y', strtotime($pr_rcv_raw)) : '-';
                                        $po_gen_txt = $po_gen_raw !== '' ? date('d/m/Y', strtotime($po_gen_raw)) : '-';
                                        $po_app_txt = $po_app_raw !== '' ? date('d/m/Y', strtotime($po_app_raw)) : '-';
                                        $st_raw     = strtoupper(trim((string)($r['ITEM_STATUS'] ?? '')));
                                        $st_badge   = ($st_raw === 'URGENT')
                                            ? "<span class='badge-urgent'>URGENT</span>"
                                            : "<span class='badge-normal'>NORMAL</span>";

                                        $detail_url = 'supplier_preformance_detail_mats.php?func=' . urlencode($folder_func)
                                            . '&req_no=' . urlencode($req_no)
                                            . '&seq_num=' . urlencode($seq_num)
                                            . '&item_num=' . urlencode($item_num)
                                            . '&po_num=' . urlencode($po_num);
                                    ?>
                                    <tr>
                                        <td align="center"><span class="badge-doc"><?php echo $req_no; ?></span></td>
                                        <td align="center"><?php echo $seq_num; ?></td>
                                        <td align="left" style="font-weight:600;"><?php echo $item_num; ?></td>
                                        <td align="center"><?php echo $po_num !== '' ? $po_num : '-'; ?></td>
                                        <td align="center" data-order="<?php echo $pr_rcv_raw; ?>"><?php echo $pr_rcv_txt; ?></td>
                                        <td align="center" data-order="<?php echo $po_gen_raw; ?>"><?php echo $po_gen_txt; ?></td>
                                        <td align="center" data-order="<?php echo $po_app_raw; ?>"><?php echo $po_app_txt; ?></td>
                                        <td align="center"><?php echo $st_badge; ?></td>
                                        <td align="center">
                                            <div class="action-group">
                                                <?php if ($can_manage): ?>
                                                    <button type="button"
                                                            class="btn-row-update"
                                                            onclick="openUpdateModal('<?php echo $req_no; ?>', '<?php echo $seq_num; ?>', '<?php echo $item_num; ?>', '<?php echo $po_num; ?>')">
                                                        Update
                                                    </button>
                                                <?php endif; ?>
                                                <a href="<?php echo htmlspecialchars($detail_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-row-detail">
                                                    Detail
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: PENDING (PURREQ) -->
            <div id="section_pending" class="row" style="<?php echo $active_tab === 'pending' ? '' : 'display:none;'; ?>">
                <div class="col-md-12">
                    <div class="dashboard-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 15px;">
                            <h4 style="margin:0; font-weight:700; color:#92400e; font-size:16px;">
                                Pending รายการที่ยังไม่ได้ทำ แสดงสูงสุด 200 รายการล่าสุด
                            </h4>
                        </div>

                        <div class="table-responsive">
                            <table id="tbl_pending" class="table sp-table">
                                <thead>
                                    <tr>
                                        <th style="text-align:center;">PR No</th>
                                        <th style="text-align:center;">Seq</th>
                                        <th style="text-align:left;">Item No</th>
                                        <th style="text-align:left;">Service Code</th>
                                        <th style="text-align:center;">PO No</th>
                                        <th style="text-align:right;">Qty Requested</th>
                                        <th style="text-align:center;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($pending_rows as $p): ?>
                                    <?php
                                        $p_req     = htmlspecialchars(trim((string)($p['REQUISITIONNUM'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $p_seq     = htmlspecialchars((string)($p['SEQNUM'] ?? ''), ENT_QUOTES, 'UTF-8');
                                        $p_item    = htmlspecialchars(trim((string)($p['ITEMNUM'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $p_srv     = htmlspecialchars(trim((string)($p['SERVICECODE'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $p_po      = htmlspecialchars(trim((string)($p['PONUM'] ?? '')), ENT_QUOTES, 'UTF-8');
                                        $p_qty_raw = (float)($p['QTYREQUESTED'] ?? 0);
                                        $p_qty_txt = number_format($p_qty_raw, 2);

                                        $lookup_item = $p_item !== '' ? $p_item : $p_srv;
                                        $entry_url   = 'supplier_preformance_entry_mats.php?func=' . urlencode($folder_func)
                                            . '&req_no=' . urlencode($p_req)
                                            . '&seq_num=' . urlencode($p_seq)
                                            . '&item_num=' . urlencode($lookup_item)
                                            . '&po_num=' . urlencode($p_po);
                                        $detail_url  = 'supplier_preformance_detail_mats.php?func=' . urlencode($folder_func)
                                            . '&req_no=' . urlencode($p_req)
                                            . '&seq_num=' . urlencode($p_seq)
                                            . '&item_num=' . urlencode($lookup_item)
                                            . '&po_num=' . urlencode($p_po);
                                    ?>
                                    <tr>
                                        <td align="center"><span class="badge-pending"><?php echo $p_req; ?></span></td>
                                        <td align="center"><?php echo $p_seq; ?></td>
                                        <td align="left" style="font-weight:600;"><?php echo $p_item !== '' ? $p_item : '-'; ?></td>
                                        <td align="left"><?php echo $p_srv !== '' ? $p_srv : '-'; ?></td>
                                        <td align="center"><?php echo $p_po !== '' ? $p_po : '-'; ?></td>
                                        <td align="right" data-order="<?php echo $p_qty_raw; ?>" style="font-weight:600;"><?php echo $p_qty_txt; ?></td>
                                        <td align="center">
                                            <div class="action-group">
                                                <?php if ($can_manage): ?>
                                                    <a href="<?php echo htmlspecialchars($entry_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-row-create">
                                                        Create
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?php echo htmlspecialchars($detail_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn-row-detail">
                                                    Detail
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" id="func" value="<?php echo $folder_func; ?>" />
        <input type="hidden" id="active_tab" value="<?php echo htmlspecialchars($active_tab, ENT_QUOTES, 'UTF-8'); ?>" />
        <?php include 'include/content-footer.php'; ?>
    </div>
</div>

<!-- Quick Update Modal -->
<div id="spUpdateModal" class="sp-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="spModalTitle">
    <div class="sp-modal-card">
        <div class="sp-modal-header">
            <h4 id="spModalTitle" style="margin:0; font-weight:700; font-size:16px;">Update Supplier Performance Record</h4>
            <button type="button" onclick="closeUpdateModal()" style="background:none;border:none;color:#cbd5e1;font-size:22px;line-height:1;cursor:pointer;">&times;</button>
        </div>
        <form id="spQuickUpdateForm" onsubmit="submitQuickUpdate(event)">
            <div class="sp-modal-body">
                <input type="hidden" name="action" value="save" />
                <input type="hidden" name="DATEGENERATED" id="upd_DATEGENERATED" value="1900-01-01" />

                <div class="row">
                    <div class="col-sm-4 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Requisition No</label>
                        <input type="text" name="REQUISITIONNUM" id="upd_REQUISITIONNUM" class="form-control readonly-box" readonly />
                    </div>
                    <div class="col-sm-4 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Seq No</label>
                        <input type="text" name="SEQNUM" id="upd_SEQNUM" class="form-control readonly-box" readonly />
                    </div>
                    <div class="col-sm-4 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Item No</label>
                        <input type="text" name="ITEMNUM" id="upd_ITEMNUM" class="form-control readonly-box" readonly />
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">PO No</label>
                        <input type="text" name="PONUM" id="upd_PONUM" class="form-control" oninput="this.value=this.value.toUpperCase()" />
                    </div>
                    <div class="col-sm-6 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Item Status</label>
                        <select name="ITEM_STATUS" id="upd_ITEM_STATUS" class="form-control">
                            <option value="">NORMAL</option>
                            <option value="URGENT">URGENT</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">PR Received Date</label>
                        <input type="date" name="DATEPRRECEIVED" id="upd_DATEPRRECEIVED" class="form-control" />
                    </div>
                    <div class="col-sm-6 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">PO Generated Date</label>
                        <input type="date" name="DATEPOGENERATED" id="upd_DATEPOGENERATED" class="form-control" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">PO Approved Date</label>
                        <input type="date" name="DATEPOAPPROVED" id="upd_DATEPOAPPROVED" class="form-control" />
                    </div>
                    <div class="col-sm-6 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Due Date</label>
                        <input type="date" name="DUEDATE" id="upd_DUEDATE" class="form-control" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-12 form-group">
                        <label style="font-size:12px;font-weight:700;color:#475569;">Remark</label>
                        <select name="REMARK" id="upd_REMARK" class="form-control">
                            <?php foreach ($remark_options as $opt): ?>
                                <option value="<?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo $opt === '' ? '-- Select Remark --' : htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="sp-modal-footer">
                <button type="button" class="btn btn-default" onclick="closeUpdateModal()">Cancel</button>
                <button type="submit" id="btnSaveQuickUpdate" class="btn btn-primary" style="background-color:#2563eb;border-color:#2563eb;font-weight:700;">
                    Save Update
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'include/footer.php'; ?>

<script type="text/javascript">
var dtCompleted = null;
var dtPending = null;

$(document).ready(function () {
    dtCompleted = $("#tbl_completed").DataTable({
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        paging: true,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[0, 'desc'], [1, 'asc']],
        initComplete: function () {
            this.api().columns.adjust();
        }
    });

    dtPending = $("#tbl_pending").DataTable({
        autoWidth: false,
        scrollX: true,
        scrollCollapse: true,
        paging: true,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        order: [[0, 'desc'], [1, 'asc']],
        initComplete: function () {
            this.api().columns.adjust();
        }
    });

    $(window).on('resize', function () {
        if (dtCompleted) dtCompleted.columns.adjust();
        if (dtPending) dtPending.columns.adjust();
    });

    setTimeout(function () {
        if (dtCompleted) dtCompleted.columns.adjust();
        if (dtPending) dtPending.columns.adjust();
    }, 200);
});

function switchSection(tabName) {
    document.getElementById('active_tab').value = tabName;
    var btnComp = document.getElementById('tab_btn_completed');
    var btnPend = document.getElementById('tab_btn_pending');
    var secComp = document.getElementById('section_completed');
    var secPend = document.getElementById('section_pending');

    if (tabName === 'pending') {
        btnPend.classList.add('active-pending');
        btnComp.classList.remove('active-completed');
        secPend.style.display = '';
        secComp.style.display = 'none';
        if (dtPending) {
            setTimeout(function () { dtPending.columns.adjust(); }, 50);
        }
    } else {
        btnComp.classList.add('active-completed');
        btnPend.classList.remove('active-pending');
        secComp.style.display = '';
        secPend.style.display = 'none';
        if (dtCompleted) {
            setTimeout(function () { dtCompleted.columns.adjust(); }, 50);
        }
    }
}

function applyFilter() {
    var func  = document.getElementById("func").value;
    var q     = document.getElementById("sp_search").value.trim();
    var dfrom = document.getElementById("date_from").value;
    var dto   = document.getElementById("date_to").value;
    var tab   = document.getElementById("active_tab").value;

    var url = 'supplier_preformance_mats.php?func=' + encodeURIComponent(func)
        + '&tab=' + encodeURIComponent(tab)
        + '&q=' + encodeURIComponent(q)
        + '&date_from=' + encodeURIComponent(dfrom)
        + '&date_to=' + encodeURIComponent(dto);
    window.location.assign(url);
}

function resetFilter() {
    var func = document.getElementById("func").value;
    var tab  = document.getElementById("active_tab").value;
    window.location.assign('supplier_preformance_mats.php?func=' + encodeURIComponent(func) + '&tab=' + encodeURIComponent(tab));
}

function openUpdateModal(reqNo, seqNum, itemNum, poNum) {
    var url = 'model/supplier_preformance_model.php?action=detail'
        + '&req_no=' + encodeURIComponent(reqNo)
        + '&seq_num=' + encodeURIComponent(seqNum)
        + '&item_num=' + encodeURIComponent(itemNum)
        + '&po_num=' + encodeURIComponent(poNum);

    fetch(url, { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (!json.ok || !json.data) {
                alert(json.message || 'ไม่สามารถดึงข้อมูลเพื่ออัปเดตได้');
                return;
            }
            var d = json.data;
            document.getElementById('upd_REQUISITIONNUM').value = d.REQUISITIONNUM || reqNo;
            document.getElementById('upd_SEQNUM').value         = d.SEQNUM || seqNum;
            document.getElementById('upd_ITEMNUM').value        = d.ITEMNUM || itemNum;
            document.getElementById('upd_PONUM').value          = d.PONUM || poNum;
            document.getElementById('upd_DATEGENERATED').value  = d.DATEGENERATED || '1900-01-01';
            document.getElementById('upd_ITEM_STATUS').value    = d.ITEM_STATUS || '';
            document.getElementById('upd_DATEPRRECEIVED').value = d.DATEPRRECEIVED || '';
            document.getElementById('upd_DATEPOGENERATED').value= d.DATEPOGENERATED || '';
            document.getElementById('upd_DATEPOAPPROVED').value = d.DATEPOAPPROVED || '';
            document.getElementById('upd_DUEDATE').value        = d.DUEDATE || '';

            var remarkSel = document.getElementById('upd_REMARK');
            var hasOpt = false;
            for (var i = 0; i < remarkSel.options.length; i++) {
                if (remarkSel.options[i].value === (d.REMARK || '')) {
                    hasOpt = true;
                    break;
                }
            }
            if (!hasOpt && (d.REMARK || '') !== '') {
                var newOpt = document.createElement('option');
                newOpt.value = d.REMARK;
                newOpt.text = d.REMARK;
                remarkSel.add(newOpt);
            }
            remarkSel.value = d.REMARK || '';

            document.getElementById('spUpdateModal').classList.add('open');
        })
        .catch(function (err) {
            alert('เกิดข้อผิดพลาดในการโหลดข้อมูล: ' + err);
        });
}

function closeUpdateModal() {
    document.getElementById('spUpdateModal').classList.remove('open');
}

function submitQuickUpdate(e) {
    e.preventDefault();
    var btn = document.getElementById('btnSaveQuickUpdate');
    btn.disabled = true;

    var form = document.getElementById('spQuickUpdateForm');
    var formData = new FormData(form);

    fetch('model/supplier_preformance_model.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(function (res) { return res.json(); })
    .then(function (json) {
        btn.disabled = false;
        alert(json.message || (json.ok ? 'อัปเดตสำเร็จ' : 'อัปเดตไม่สำเร็จ'));
        if (json.ok) {
            closeUpdateModal();
            window.location.reload();
        }
    })
    .catch(function (err) {
        btn.disabled = false;
        alert('เกิดข้อผิดพลาดในการบันทึก: ' + err);
    });
}
</script>
</body>
</html>