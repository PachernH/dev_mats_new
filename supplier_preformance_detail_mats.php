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

$req_no   = strtoupper(trim((string)($_GET['req_no'] ?? '')));
$seq_num  = trim((string)($_GET['seq_num'] ?? ''));
$item_num = strtoupper(trim((string)($_GET['item_num'] ?? '')));
$po_num   = strtoupper(trim((string)($_GET['po_num'] ?? '')));

$detail        = getSupplierPerformanceDetail($conn, $req_no, $seq_num, $item_num, $po_num);
$is_old_record = !empty($detail['exists_in_prfmrcrd1']);
$is_urgent     = ($detail['ITEM_STATUS'] === 'URGENT');

$fmtDisplayDate = function (?string $ymd): string {
    if (empty($ymd) || $ymd === '1900-01-01') {
        return '-';
    }
    $ts = strtotime($ymd);
    return $ts !== false ? date('d/m/Y', $ts) : '-';
};
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Supplier Performance Detail</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />

    <style>
        body {
            font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            -webkit-font-smoothing: antialiased;
        }
        .main-panel { background-color: #f1f5f9 !important; }
        .main-panel .content { padding: 16px 20px !important; }

        .sp-full-wrap {
            width: 100%;
            max-width: 100%;
            margin: 0;
        }

        .sp-top-bar {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .sp-top-title {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .sp-pill-pr {
            background: #1d4ed8;
            color: #ffffff;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 700;
        }
        .sp-pill-po {
            background: #e2e8f0;
            color: #0f172a;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
        }
        .sp-sub-meta {
            margin-top: 6px;
            font-size: 12.5px;
            color: #64748b;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .sp-tag {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
        }
        .sp-tag-old { background: #e0f2fe; color: #0369a1; }
        .sp-tag-new { background: #fef3c7; color: #b45309; }
        .sp-tag-mode { background: #e2e8f0; color: #334155; }
        .sp-tag-mode.edit { background: #fef08a; color: #854d0e; }
        .sp-tag-urgent { background: #fee2e2; color: #b91c1c; }
        .sp-tag-normal { background: #f1f5f9; color: #475569; }

        .sp-btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .sp-btn {
            height: 36px;
            padding: 0 15px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 700;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.15s ease;
        }
        .sp-btn-back { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .sp-btn-back:hover { background: #e2e8f0; color: #0f172a; }
        .sp-btn-edit { background: #2563eb; color: #ffffff; }
        .sp-btn-edit:hover { background: #1d4ed8; color: #ffffff; }
        .sp-btn-save { background: #059669; color: #ffffff; }
        .sp-btn-save:hover { background: #047857; color: #ffffff; }
        .sp-btn-cancel { background: #ffffff; color: #475569; border: 1px solid #cbd5e1; }
        .sp-btn-cancel:hover { background: #f8fafc; color: #0f172a; }
        .sp-btn-del { background: #dc2626; color: #ffffff; }
        .sp-btn-del:hover { background: #b91c1c; color: #ffffff; }

        /* Category Table Cards */
        .sp-cat-box {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            margin-bottom: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .sp-cat-header {
            padding: 11px 16px;
            font-size: 13.5px;
            font-weight: 800;
            letter-spacing: 0.3px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #cbd5e1;
        }
        .sp-cat-header.tracking {
            background: #eff6ff;
            color: #1e3a8a;
            border-left: 5px solid #2563eb;
        }
        .sp-cat-header.doc {
            background: #f8fafc;
            color: #0f172a;
            border-left: 5px solid #0f172a;
        }
        .sp-cat-header.qty {
            background: #f8fafc;
            color: #0f172a;
            border-left: 5px solid #475569;
        }
        .sp-cat-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.08);
            color: #334155;
        }

        .sp-grid-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        .sp-grid-table th.sp-th-lbl {
            width: 18%;
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            text-align: left;
            vertical-align: middle;
        }
        .sp-grid-table td.sp-td-val {
            width: 32%;
            background: #ffffff;
            padding: 7px 12px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .sp-tbl-control {
            height: 34px;
            padding: 4px 10px;
            font-size: 13px;
            border-radius: 6px;
            box-shadow: none !important;
        }
        .sp-ctrl-readonly {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            color: #1e293b !important;
            font-weight: 600;
        }
        .sp-ctrl-key {
            background-color: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
            color: #0f172a !important;
            font-weight: 700;
        }
        .sp-ctrl-edit-active {
            background-color: #ffffff !important;
            border-color: #2563eb !important;
            color: #0f172a !important;
            font-weight: 600;
        }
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
                        Supplier Performance Detail
                    </a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="container-fluid" style="padding-top: 16px;">
            <div class="sp-full-wrap">

                <!-- Header Bar -->
                <div class="sp-top-bar">
                    <div>
                        <h4 class="sp-top-title">
                            <span>PR / PO Detail</span>
                            <span class="sp-pill-pr"><?php echo htmlspecialchars($detail['REQUISITIONNUM'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($detail['PONUM'] !== ''): ?>
                                <span class="sp-pill-po">PO: <?php echo htmlspecialchars($detail['PONUM'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </h4>
                        <div class="sp-sub-meta">
                            <span>Seq: <strong><?php echo htmlspecialchars($detail['SEQNUM'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong></span>
                            <span>|</span>
                            <span>Item: <strong><?php echo htmlspecialchars($detail['ITEMNUM'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong></span>
                            <span class="sp-tag <?php echo $is_old_record ? 'sp-tag-old' : 'sp-tag-new'; ?>">
                                <?php echo htmlspecialchars($detail['record_status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <span id="modeTag" class="sp-tag sp-tag-mode">MODE: VIEW</span>
                            <span class="sp-tag <?php echo $is_urgent ? 'sp-tag-urgent' : 'sp-tag-normal'; ?>">
                                <?php echo $is_urgent ? 'URGENT' : 'NORMAL'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="sp-btn-group">
                        <a href="supplier_preformance_mats.php?func=<?php echo $folder_func; ?>" class="sp-btn sp-btn-back">
                            ⬅️ Back to List
                        </a>
                        <?php if ($can_manage): ?>
                            <button type="button" id="btnEnableEdit" class="sp-btn sp-btn-edit" onclick="enableEditMode()">
                                Edit
                            </button>
                            <button type="submit" form="spDetailForm" id="btnSaveDetail" class="sp-btn sp-btn-save" style="display:none;">
                                Save Changes
                            </button>
                            <button type="button" id="btnCancelEdit" class="sp-btn sp-btn-cancel" style="display:none;" onclick="window.location.reload()">
                                Cancel
                            </button>
                            <?php if ($is_old_record): ?>
                                <button type="button" id="btnDeleteRecord" class="sp-btn sp-btn-del" onclick="confirmDeleteRecord()">
                                    Del
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <form id="spDetailForm" onsubmit="submitDetailSave(event)">
                    <input type="hidden" name="action" value="save" />
                    <input type="hidden" name="DATEGENERATED" value="<?php echo htmlspecialchars($detail['DATEGENERATED'], ENT_QUOTES, 'UTF-8'); ?>" />

                    <!-- หมวด 1: การติดตามสถานะและวันที่ (PRFMRCRD1) -->
                    <div class="sp-cat-box">
                        <div class="sp-cat-header tracking">
                            <span>หมวดที่ 1: การติดตามสถานะและวันที่ (PRFMRCRD1)</span>
                            <span class="sp-cat-badge">Tracking &amp; Status</span>
                        </div>
                        <div class="table-responsive">
                            <table class="sp-grid-table">
                                <tbody>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="DATEPRRECEIVED" style="margin:0;">PR Received Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DATEPRRECEIVED" id="DATEPRRECEIVED"
                                                   class="form-control sp-tbl-control sp-ctrl-readonly sp-editable" disabled
                                                   value="<?php echo htmlspecialchars($detail['DATEPRRECEIVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="DATEPOGENERATED" style="margin:0;">PO Generated Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DATEPOGENERATED" id="DATEPOGENERATED"
                                                   class="form-control sp-tbl-control sp-ctrl-readonly sp-editable" disabled
                                                   value="<?php echo htmlspecialchars($detail['DATEPOGENERATED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="DATEPOAPPROVED" style="margin:0;">PO Approved Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DATEPOAPPROVED" id="DATEPOAPPROVED"
                                                   class="form-control sp-tbl-control sp-ctrl-readonly sp-editable" disabled
                                                   value="<?php echo htmlspecialchars($detail['DATEPOAPPROVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="DUEDATE" style="margin:0;">Due Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DUEDATE" id="DUEDATE"
                                                   class="form-control sp-tbl-control sp-ctrl-readonly sp-editable" disabled
                                                   value="<?php echo htmlspecialchars($detail['DUEDATE'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="ITEM_STATUS" style="margin:0;">Item Status</label></th>
                                        <td class="sp-td-val">
                                            <select name="ITEM_STATUS" id="ITEM_STATUS"
                                                    class="form-control sp-tbl-control sp-ctrl-readonly sp-editable" disabled>
                                                <option value="" <?php echo $detail['ITEM_STATUS'] === '' ? 'selected' : ''; ?>>NORMAL</option>
                                                <option value="URGENT" <?php echo $detail['ITEM_STATUS'] === 'URGENT' ? 'selected' : ''; ?>>URGENT</option>
                                            </select>
                                        </td>
                                        <th class="sp-th-lbl"><label for="REMARK" style="margin:0;">Remark</label></th>
                                        <td class="sp-td-val">
                                            <select name="REMARK" id="REMARK"
                                                    class="form-control sp-tbl-control sp-ctrl-readonly sp-editable" disabled>
                                                <?php foreach ($remark_options as $opt): ?>
                                                    <option value="<?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>"
                                                        <?php echo $detail['REMARK'] === $opt ? 'selected' : ''; ?>>
                                                        <?php echo $opt === '' ? '-- Select Remark --' : htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- หมวด 2: ข้อมูลหลักเอกสาร PR / PO และผู้ขาย -->
                    <div class="sp-cat-box">
                        <div class="sp-cat-header doc">
                            <span>หมวดที่ 2: ข้อมูลหลัก PR / PO สินค้า และผู้ขาย (PURREQ / REQSTION / VENDOR)</span>
                            <span class="sp-cat-badge">Document &amp; Vendor</span>
                        </div>
                        <div class="table-responsive">
                            <table class="sp-grid-table">
                                <tbody>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="REQUISITIONNUM" style="margin:0;">Requisition No</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="REQUISITIONNUM" id="REQUISITIONNUM"
                                                   class="form-control sp-tbl-control sp-ctrl-key" readonly
                                                   value="<?php echo htmlspecialchars($detail['REQUISITIONNUM'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="SEQNUM" style="margin:0;">Seq No</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="SEQNUM" id="SEQNUM"
                                                   class="form-control sp-tbl-control sp-ctrl-key" readonly
                                                   value="<?php echo htmlspecialchars($detail['SEQNUM'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="ITEMNUM" style="margin:0;">Item No</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="ITEMNUM" id="ITEMNUM"
                                                   class="form-control sp-tbl-control sp-ctrl-key" readonly
                                                   value="<?php echo htmlspecialchars($detail['ITEMNUM'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="PONUM" style="margin:0;">PO No</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="PONUM" id="PONUM"
                                                   class="form-control sp-tbl-control sp-ctrl-key sp-editable" readonly
                                                   value="<?php echo htmlspecialchars($detail['PONUM'], ENT_QUOTES, 'UTF-8'); ?>"
                                                   oninput="this.value=this.value.toUpperCase()" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl">Job Order (Catalog No)</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['CATALOGNUM'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl">Department</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['DEPT'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl">Description on PO</th>
                                        <td class="sp-td-val" colspan="3">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['DESCRIPTIONONPO'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl">Vendor ID</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['VENDORID'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl">Vendor Name</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['VENDORNAME'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- หมวด 3: จำนวน หน่วย เงื่อนไข และวันที่รับของ -->
                    <div class="sp-cat-box">
                        <div class="sp-cat-header qty">
                            <span>หมวดที่ 3: จำนวน หน่วย เงื่อนไขการส่ง และวันที่รับของ (PURREQ / VENDOR / PORECEIV)</span>
                            <span class="sp-cat-badge">Quantity &amp; Receiving</span>
                        </div>
                        <div class="table-responsive">
                            <table class="sp-grid-table">
                                <tbody>
                                    <tr>
                                        <th class="sp-th-lbl">Qty Requested</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly text-right" readonly
                                                   value="<?php echo htmlspecialchars($detail['QTYREQUESTED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl">Qty Received</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly text-right" readonly
                                                   value="<?php echo htmlspecialchars($detail['QTYRECEIVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl">Unit (UOP)</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['UOP'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl">Freight Terms</th>
                                        <td class="sp-td-val">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['FREIGHTTERMS'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl">Date Received (PORECEIV)</th>
                                        <td class="sp-td-val" colspan="3">
                                            <input type="text" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['DATERECEIVED'] ? $fmtDisplayDate($detail['DATERECEIVED']) : '', ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        <input type="hidden" id="func" value="<?php echo $folder_func; ?>" />
        <?php include 'include/content-footer.php'; ?>
    </div>
</div>

<?php include 'include/footer.php'; ?>

<script type="text/javascript">
function enableEditMode() {
    var els = document.querySelectorAll('.sp-editable');
    els.forEach(function (el) {
        el.disabled = false;
        el.readOnly = false;
        el.classList.remove('sp-ctrl-readonly', 'sp-ctrl-key');
        el.classList.add('sp-ctrl-edit-active');
    });

    var btnEdit = document.getElementById('btnEnableEdit');
    var btnSave = document.getElementById('btnSaveDetail');
    var btnCancel = document.getElementById('btnCancelEdit');
    var tag = document.getElementById('modeTag');

    if (btnEdit) btnEdit.style.display = 'none';
    if (btnSave) btnSave.style.display = 'inline-flex';
    if (btnCancel) btnCancel.style.display = 'inline-flex';
    if (tag) {
        tag.textContent = 'MODE: EDIT';
        tag.classList.add('edit');
    }
}

function submitDetailSave(e) {
    e.preventDefault();
    var btnSave = document.getElementById('btnSaveDetail');
    if (btnSave) btnSave.disabled = true;

    var formData = new FormData(document.getElementById('spDetailForm'));
    fetch('model/supplier_preformance_model.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(function (res) { return res.json(); })
    .then(function (json) {
        if (btnSave) btnSave.disabled = false;
        alert(json.message || (json.ok ? 'บันทึกการแก้ไขเรียบร้อยแล้ว' : 'บันทึกไม่สำเร็จ'));
        if (json.ok) {
            window.location.reload();
        }
    })
    .catch(function (err) {
        if (btnSave) btnSave.disabled = false;
        alert('เกิดข้อผิดพลาดในการบันทึก: ' + err);
    });
}

function confirmDeleteRecord() {
    if (!confirm('ยืนยันการลบข้อมูลรายการนี้หรือไม่?')) {
        return;
    }

    var params = new URLSearchParams();
    params.append('action', 'delete');
    params.append('REQUISITIONNUM', document.getElementById('REQUISITIONNUM').value);
    params.append('SEQNUM', document.getElementById('SEQNUM').value);
    params.append('ITEMNUM', document.getElementById('ITEMNUM').value);

    fetch('model/supplier_preformance_model.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString(),
        credentials: 'same-origin'
    })
    .then(function (res) { return res.json(); })
    .then(function (json) {
        alert(json.message || (json.ok ? 'ลบข้อมูลเรียบร้อยแล้ว' : 'ลบข้อมูลไม่สำเร็จ'));
        if (json.ok) {
            var func = document.getElementById('func').value;
            window.location.assign('supplier_preformance_mats.php?func=' + encodeURIComponent(func));
        }
    })
    .catch(function (err) {
        alert('เกิดข้อผิดพลาดในการลบข้อมูล: ' + err);
    });
}
</script>
</body>
</html>