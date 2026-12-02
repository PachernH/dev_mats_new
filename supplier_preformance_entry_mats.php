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

$init_req  = strtoupper(trim((string)($_GET['req_no'] ?? '')));
$init_seq  = trim((string)($_GET['seq_num'] ?? ''));
$init_item = strtoupper(trim((string)($_GET['item_num'] ?? '')));
$init_po   = strtoupper(trim((string)($_GET['po_num'] ?? '')));

$detail = [
    'record_status'   => 'New Record',
    'REQUISITIONNUM'  => $init_req,
    'SEQNUM'          => $init_seq,
    'ITEMNUM'         => $init_item,
    'SERVICECODE'     => '',
    'PONUM'           => $init_po,
    'CATALOGNUM'      => '',
    'DESCRIPTIONONPO' => '',
    'DEPT'            => '',
    'QTYREQUESTED'    => '0.00',
    'QTYRECEIVED'     => '0.00',
    'UOP'             => '',
    'VENDORID'        => '',
    'VENDORNAME'      => '',
    'FREIGHTTERMS'    => '',
    'DATERECEIVED'    => '',
    'DATEGENERATED'   => '1900-01-01',
    'DATEPRRECEIVED'  => date('Y-m-d'),
    'DATEPOGENERATED' => '1900-01-01',
    'DATEPOAPPROVED'  => '1900-01-01',
    'DUEDATE'         => '1900-01-01',
    'ITEM_STATUS'     => '',
    'REMARK'          => '',
];

if (isset($conn) && ($conn instanceof PDO) && ($init_req !== '' || ($init_item !== '' && $init_po !== ''))) {
    $detail = getSupplierPerformanceDetail($conn, $init_req, $init_seq, $init_item, $init_po);
    if (empty($detail['DATEPRRECEIVED'])) {
        $detail['DATEPRRECEIVED'] = date('Y-m-d');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD. - Create Supplier Performance</title>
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
        }
        .sp-sub-meta {
            margin-top: 4px;
            font-size: 12.5px;
            color: #64748b;
        }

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
        .sp-btn-load { background: #2563eb; color: #ffffff; }
        .sp-btn-load:hover { background: #1d4ed8; color: #ffffff; }
        .sp-btn-save { background: #059669; color: #ffffff; height: 38px; padding: 0 20px; }
        .sp-btn-save:hover { background: #047857; color: #ffffff; }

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
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #cbd5e1;
        }
        .sp-cat-header.lookup {
            background: #f8fafc;
            color: #0f172a;
            border-left: 5px solid #0f172a;
        }
        .sp-cat-header.tracking {
            background: #ecfdf5;
            color: #065f46;
            border-left: 5px solid #059669;
        }
        .sp-cat-header.ref {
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
        .sp-ctrl-input {
            background-color: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: #0f172a !important;
            font-weight: 600;
        }
        .sp-ctrl-input:focus {
            border-color: #2563eb !important;
        }
        .sp-ctrl-readonly {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
            color: #334155 !important;
            font-weight: 600;
        }
        .sp-lookup-footer {
            padding: 10px 14px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .sp-submit-footer {
            padding: 12px 16px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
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
                        Create Supplier Performance Record
                    </a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="container-fluid" style="padding-top: 16px;">
            <div class="sp-full-wrap">

                <?php if (!$can_manage): ?>
                    <div class="alert alert-warning" style="border-radius:10px;">
                        <strong>แจ้งเตือนสิทธิ์:</strong> บัญชีของคุณ (Department: <strong><?php echo htmlspecialchars($department_func, ENT_QUOTES, 'UTF-8'); ?></strong>, ส่วนงาน: <strong><?php echo htmlspecialchars($current_func, ENT_QUOTES, 'UTF-8'); ?></strong>) มีสิทธิ์เข้าดูเท่านั้น การสร้าง/บันทึกข้อมูลสงวนสิทธิ์สำหรับ <strong>Department AD</strong> และส่วนงาน <strong>PR</strong> หรือ <strong>ST</strong>
                    </div>
                <?php endif; ?>

                <div class="sp-top-bar">
                    <div>
                        <h4 class="sp-top-title">สร้างรายการติดตาม PR / PO ใหม่</h4>
                        <div class="sp-sub-meta">ดึงข้อมูลต้นทางจากตาราง PURREQ, REQSTION, POHEADER, VENDOR, PORECEIV และบันทึกลง PRFMRCRD1</div>
                    </div>
                    <div class="sp-btn-group">
                        <a href="supplier_preformance_mats.php?func=<?php echo $folder_func; ?>" class="sp-btn sp-btn-back">
                            ⬅️ Back to List
                        </a>
                    </div>
                </div>

                <form id="spCreateForm" onsubmit="submitCreateForm(event)">
                    <input type="hidden" name="action" value="save" />
                    <input type="hidden" name="DATEGENERATED" id="DATEGENERATED" value="<?php echo htmlspecialchars($detail['DATEGENERATED'], ENT_QUOTES, 'UTF-8'); ?>" />

                    <!-- หมวด 1: ค้นหาและระบุคีย์หลัก -->
                    <div class="sp-cat-box">
                        <div class="sp-cat-header lookup">
                            <span>หมวดที่ 1: ค้นหาและระบุคีย์หลัก (PR / Seq / Item / PO)</span>
                            <span class="sp-cat-badge">Key &amp; Lookup</span>
                        </div>
                        <div class="table-responsive">
                            <table class="sp-grid-table">
                                <tbody>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="REQUISITIONNUM" style="margin:0;">Requisition No (PR No)</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="REQUISITIONNUM" id="REQUISITIONNUM"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   placeholder="เช่น PR2500145"
                                                   value="<?php echo htmlspecialchars($detail['REQUISITIONNUM'], ENT_QUOTES, 'UTF-8'); ?>"
                                                   oninput="this.value=this.value.toUpperCase()"
                                                   onblur="togglePoByPr()" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="SEQNUM" style="margin:0;">Seq No</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="SEQNUM" id="SEQNUM"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   placeholder="ลำดับรายการ"
                                                   value="<?php echo htmlspecialchars($detail['SEQNUM'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="ITEMNUM" style="margin:0;">Item No / Service Code</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="ITEMNUM" id="ITEMNUM"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   placeholder="รหัสสินค้าหรือบริการ"
                                                   value="<?php echo htmlspecialchars($detail['ITEMNUM'], ENT_QUOTES, 'UTF-8'); ?>"
                                                   oninput="this.value=this.value.toUpperCase()"
                                                   onkeydown="handleItemKeyDown(event)" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="PONUM" style="margin:0;">PO No</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" name="PONUM" id="PONUM"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   placeholder="เลขที่ใบสั่งซื้อ (PO)"
                                                   value="<?php echo htmlspecialchars($detail['PONUM'], ENT_QUOTES, 'UTF-8'); ?>"
                                                   oninput="this.value=this.value.toUpperCase()" />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="sp-lookup-footer">
                            <button type="button" class="sp-btn sp-btn-load" onclick="loadSourceData()">
                                Load PR / PO Data
                            </button>
                            <span id="loadStatusText" style="font-size:12.5px; font-weight:600; color:#475569;"></span>
                        </div>
                    </div>

                    <!-- หมวด 2: ข้อมูลสถานะและวันที่สำหรับบันทึก (PRFMRCRD1) -->
                    <div class="sp-cat-box">
                        <div class="sp-cat-header tracking">
                            <span>หมวดที่ 2: ข้อมูลสถานะและวันที่สำหรับบันทึก (PRFMRCRD1)</span>
                            <span class="sp-cat-badge">Save Target</span>
                        </div>
                        <div class="table-responsive">
                            <table class="sp-grid-table">
                                <tbody>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="DATEPRRECEIVED" style="margin:0;">PR Received Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DATEPRRECEIVED" id="DATEPRRECEIVED"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   value="<?php echo htmlspecialchars($detail['DATEPRRECEIVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="DATEPOGENERATED" style="margin:0;">PO Generated Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DATEPOGENERATED" id="DATEPOGENERATED"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   value="<?php echo htmlspecialchars($detail['DATEPOGENERATED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="DATEPOAPPROVED" style="margin:0;">PO Approved Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DATEPOAPPROVED" id="DATEPOAPPROVED"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   value="<?php echo htmlspecialchars($detail['DATEPOAPPROVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="DUEDATE" style="margin:0;">Due Date</label></th>
                                        <td class="sp-td-val">
                                            <input type="date" name="DUEDATE" id="DUEDATE"
                                                   class="form-control sp-tbl-control sp-ctrl-input"
                                                   value="<?php echo htmlspecialchars($detail['DUEDATE'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="ITEM_STATUS" style="margin:0;">Item Status</label></th>
                                        <td class="sp-td-val">
                                            <select name="ITEM_STATUS" id="ITEM_STATUS" class="form-control sp-tbl-control sp-ctrl-input">
                                                <option value="" <?php echo $detail['ITEM_STATUS'] === '' ? 'selected' : ''; ?>>NORMAL</option>
                                                <option value="URGENT" <?php echo $detail['ITEM_STATUS'] === 'URGENT' ? 'selected' : ''; ?>>URGENT</option>
                                            </select>
                                        </td>
                                        <th class="sp-th-lbl"><label for="REMARK" style="margin:0;">Remark</label></th>
                                        <td class="sp-td-val">
                                            <select name="REMARK" id="REMARK" class="form-control sp-tbl-control sp-ctrl-input">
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

                    <!-- หมวด 3: ข้อมูลอ้างอิงจากระบบจัดซื้อ (Read-Only) -->
                    <div class="sp-cat-box">
                        <div class="sp-cat-header ref">
                            <span>หมวดที่ 3: ข้อมูลอ้างอิงจากระบบจัดซื้อ (Read-Only Reference)</span>
                            <span class="sp-cat-badge">PURREQ / VENDOR / PORECEIV</span>
                        </div>
                        <div class="table-responsive">
                            <table class="sp-grid-table">
                                <tbody>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="CATALOGNUM" style="margin:0;">Job Order (Catalog No)</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="CATALOGNUM" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['CATALOGNUM'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="DEPT" style="margin:0;">Department</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="DEPT" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['DEPT'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="DESCRIPTIONONPO" style="margin:0;">Description on PO</label></th>
                                        <td class="sp-td-val" colspan="3">
                                            <input type="text" id="DESCRIPTIONONPO" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['DESCRIPTIONONPO'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="VENDORID" style="margin:0;">Vendor ID</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="VENDORID" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['VENDORID'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="VENDORNAME" style="margin:0;">Vendor Name</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="VENDORNAME" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['VENDORNAME'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="QTYREQUESTED" style="margin:0;">Qty Requested</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="QTYREQUESTED" class="form-control sp-tbl-control sp-ctrl-readonly text-right" readonly
                                                   value="<?php echo htmlspecialchars($detail['QTYREQUESTED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="QTYRECEIVED" style="margin:0;">Qty Received</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="QTYRECEIVED" class="form-control sp-tbl-control sp-ctrl-readonly text-right" readonly
                                                   value="<?php echo htmlspecialchars($detail['QTYRECEIVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="UOP" style="margin:0;">Unit (UOP)</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="UOP" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['UOP'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                        <th class="sp-th-lbl"><label for="FREIGHTTERMS" style="margin:0;">Freight Terms</label></th>
                                        <td class="sp-td-val">
                                            <input type="text" id="FREIGHTTERMS" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['FREIGHTTERMS'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="sp-th-lbl"><label for="DATERECEIVED" style="margin:0;">Date Received (PORECEIV)</label></th>
                                        <td class="sp-td-val" colspan="3">
                                            <input type="text" id="DATERECEIVED" class="form-control sp-tbl-control sp-ctrl-readonly" readonly
                                                   value="<?php echo htmlspecialchars($detail['DATERECEIVED'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="sp-submit-footer">
                            <a href="supplier_preformance_mats.php?func=<?php echo $folder_func; ?>" class="sp-btn sp-btn-back">
                                Cancel
                            </a>
                            <?php if ($can_manage): ?>
                                <button type="submit" id="btnSaveCreate" class="sp-btn sp-btn-save">
                                    Save Record
                                </button>
                            <?php endif; ?>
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
$(document).ready(function () {
    togglePoByPr();
});

function togglePoByPr() {
    var reqNo = document.getElementById('REQUISITIONNUM').value.trim();
    var poInput = document.getElementById('PONUM');
    if (reqNo !== '') {
        poInput.readOnly = true;
        poInput.classList.remove('sp-ctrl-input');
        poInput.classList.add('sp-ctrl-readonly');
    } else {
        poInput.readOnly = false;
        poInput.classList.remove('sp-ctrl-readonly');
        poInput.classList.add('sp-ctrl-input');
    }
}

function handleItemKeyDown(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        var itemVal = document.getElementById('ITEMNUM').value.trim();
        if (itemVal.length >= 13) {
            loadSourceData();
        }
    }
}

function loadSourceData() {
    var reqNo    = document.getElementById('REQUISITIONNUM').value.trim();
    var seqNum   = document.getElementById('SEQNUM').value.trim();
    var itemNum  = document.getElementById('ITEMNUM').value.trim();
    var poNum    = document.getElementById('PONUM').value.trim();
    var statusEl = document.getElementById('loadStatusText');

    statusEl.textContent = 'กำลังดึงข้อมูล...';

    var url = 'model/supplier_preformance_model.php?action=detail'
        + '&req_no=' + encodeURIComponent(reqNo)
        + '&seq_num=' + encodeURIComponent(seqNum)
        + '&item_num=' + encodeURIComponent(itemNum)
        + '&po_num=' + encodeURIComponent(poNum);

    fetch(url, { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (!json.ok || !json.data) {
                statusEl.textContent = 'ไม่พบข้อมูลที่ตรงกัน';
                return;
            }
            var d = json.data;
            if (d.REQUISITIONNUM) document.getElementById('REQUISITIONNUM').value = d.REQUISITIONNUM;
            if (d.SEQNUM) document.getElementById('SEQNUM').value = d.SEQNUM;
            if (d.ITEMNUM) document.getElementById('ITEMNUM').value = d.ITEMNUM;
            if (d.PONUM) document.getElementById('PONUM').value = d.PONUM;
            document.getElementById('DATEGENERATED').value = d.DATEGENERATED || '1900-01-01';
            document.getElementById('CATALOGNUM').value = d.CATALOGNUM || '';
            document.getElementById('DEPT').value = d.DEPT || '';
            document.getElementById('DESCRIPTIONONPO').value = d.DESCRIPTIONONPO || '';
            document.getElementById('QTYREQUESTED').value = d.QTYREQUESTED || '0.00';
            document.getElementById('QTYRECEIVED').value = d.QTYRECEIVED || '0.00';
            document.getElementById('UOP').value = d.UOP || '';
            document.getElementById('VENDORID').value = d.VENDORID || '';
            document.getElementById('VENDORNAME').value = d.VENDORNAME || '';
            document.getElementById('FREIGHTTERMS').value = d.FREIGHTTERMS || '';
            document.getElementById('DATERECEIVED').value = d.DATERECEIVED || '';
            if (d.DATEPRRECEIVED) document.getElementById('DATEPRRECEIVED').value = d.DATEPRRECEIVED;
            if (d.DATEPOGENERATED) document.getElementById('DATEPOGENERATED').value = d.DATEPOGENERATED;
            if (d.DATEPOAPPROVED) document.getElementById('DATEPOAPPROVED').value = d.DATEPOAPPROVED;
            if (d.DUEDATE) document.getElementById('DUEDATE').value = d.DUEDATE;
            document.getElementById('ITEM_STATUS').value = d.ITEM_STATUS || '';
            document.getElementById('REMARK').value = d.REMARK || '';

            togglePoByPr();
            statusEl.textContent = 'โหลดข้อมูลเรียบร้อย (' + (d.record_status || 'New Record') + ')';
        })
        .catch(function (err) {
            statusEl.textContent = 'เกิดข้อผิดพลาด: ' + err;
        });
}

function submitCreateForm(e) {
    e.preventDefault();
    var btn = document.getElementById('btnSaveCreate');
    if (!btn) return;
    btn.disabled = true;

    var formData = new FormData(document.getElementById('spCreateForm'));
    fetch('model/supplier_preformance_model.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(function (res) { return res.json(); })
    .then(function (json) {
        btn.disabled = false;
        alert(json.message || (json.ok ? 'บันทึกสำเร็จ' : 'บันทึกไม่สำเร็จ'));
        if (json.ok) {
            var func = document.getElementById('func').value;
            window.location.assign('supplier_preformance_mats.php?func=' + encodeURIComponent(func));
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