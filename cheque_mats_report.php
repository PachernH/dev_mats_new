<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';
include 'dbcon_mats-new.php';

$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';

$department_func = isset($_SESSION['DEPARTMENT']) ? strtoupper(trim($_SESSION['DEPARTMENT'])) : '';
$selection_func = isset($_SESSION['SECTION']) ? strtoupper(trim($_SESSION['SECTION'])) : '';
$position_func   = isset($_SESSION['POSITION']) ? strtoupper(trim($_SESSION['POSITION'])) : '';

$is_authorized = ($position_func === 'MANAGER' || $department_func === 'IT' || $selection_func === 'FN') ;


 if (!$is_authorized) {
    echo "<script>
            alert('เตือน: สิทธิ์การทำงานของคุณ ไม่ตรงกับกระบวนการนี้ กรุณาติดต่อผู้ดูแลระบบ');
            window.location.href = 'dashboard_mats.php';
          </script>";
 } 

$currentYear = (int)date('Y');
$defaultPeriod = date('ym');
$periodOptions = [];
for ($y = $currentYear + 1; $y >= 2006; $y--) {
    $yy = substr((string)$y, 2, 2);
    for ($m = 1; $m <= 12; $m++) {
        $mm = str_pad((string)$m, 2, '0', STR_PAD_LEFT);
        $periodOptions[] = $yy . $mm;
    }
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Meyer Aluminium - Print Cheques System</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />

    <style>
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .inv-control-card { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 20px; overflow: hidden; }
        .inv-card-header { background: linear-gradient(to right, #f8fafc, #fff); padding: 14px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .inv-card-title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 0; }
        .inv-card-badge { font-size: 11.5px; font-weight: 600; color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 3px 10px; border-radius: 20px; }
        .inv-card-body { padding: 18px 24px; }
        .form-label-modern { font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 5px; display: block; text-transform: uppercase; }
        .form-control-modern { width: 100%; height: 38px; padding: 5px 10px; font-size: 13px; font-weight: 600; color: #0f172a; border: 1.5px solid #cbd5e1; border-radius: 8px; background-color: #f8fafc; }
        .form-control-modern:focus { border-color: #2563eb; background-color: #fff; outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }
        .input-highlight { border-color: #93c5fd; background-color: #eff6ff; color: #1e3a8a; }
        .btn-modern { height: 38px; padding: 0 14px; font-size: 13px; font-weight: 600; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
        .btn-modern-primary { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #fff; }
        .btn-modern-success { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #fff; }
        .btn-modern-secondary { background: #e2e8f0; color: #334155; }
        .inv-options-bar { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; }
        .option-pill { display: inline-flex; align-items: center; gap: 6px; background: #fff; border: 1px solid #cbd5e1; padding: 4px 10px; border-radius: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer; margin: 0; }

        /* Cheque Preview Area (178mm x 89mm มาตรฐานไทย) */
        .preview-scroll-wrapper { width: 100%; overflow-x: auto; padding: 20px 0; display: flex; flex-direction: column; align-items: center; }
        .cheque-sheet {
            width: 178mm;
            height: 89mm;
            background: #fff;
            border: 1px dashed #94a3b8;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            position: relative;
            font-family: 'Tahoma', 'Arial', sans-serif;
            color: #000;
            box-sizing: border-box;
            overflow: hidden;
        }
        .chq-field { position: absolute; white-space: normal; word-wrap: break-word; }
        .chq-ac-payee {
            font-size: 12px;
            font-weight: 700;
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            padding: 1px 10px;
            letter-spacing: 0.5px;
        }

        /* Print Settings */
        @media print {
            @page { size: 178mm 89mm; margin: 0; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; float: none !important; }
            .preview-scroll-wrapper { padding: 0; overflow: visible; display: block; }
            .cheque-sheet { border: none; box-shadow: none; margin: 0; }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <?php $menu = 'f_data'; ?>
    <div class="no-print"><?php include 'include/'.$folder_func.'/navigation.php'; ?></div>

    <div class="main-panel">
        <nav class="navbar navbar-default navbar-fixed no-print">
            <div class="container-fluid">
                <div class="navbar-header">
                    <a class="navbar-brand" href="#">ระบบพิมพ์เช็ค (Print Cheques)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="inv-control-card no-print">
                    <div class="inv-card-header">
                        <h4 class="inv-card-title">ตั้งค่าและพิมพ์เช็คธนาคาร</h4>
                        <span class="inv-card-badge">Standard Cheque 178 × 89 mm</span>
                    </div>

                    <div class="inv-card-body">
                        <div class="row">
                            <div class="col-md-2 col-sm-4" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Period (YYMM)</label>
                                <select id="cmbPeriod" class="form-control-modern">
                                    <?php foreach ($periodOptions as $p): ?>
                                        <option value="<?= $p ?>" <?= ($p === $defaultPeriod) ? 'selected' : '' ?>><?= $p ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-5" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Payment No. (PV)</label>
                                <div style="display:flex; gap:6px;">
                                    <input type="text" id="txtPaymentNo" class="form-control-modern input-highlight" style="text-transform:uppercase;" placeholder="เช่น PV2612071">
                                    <button type="button" class="btn-modern btn-modern-secondary" onclick="openLookupModal()" title="ค้นหา PV">ค้นหา</button>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-3" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Cheque No.</label>
                                <input type="text" id="txtChequeNo" maxlength="7" class="form-control-modern" style="text-transform:uppercase;" placeholder="เลขที่เช็ค">
                            </div>
                            <div class="col-md-2 col-sm-4" style="margin-bottom: 10px;">
                                <label class="form-label-modern">วันที่เช็ค (Due Date)</label>
                                <input type="date" id="dtpDueDate" class="form-control-modern" onchange="updatePreview()">
                            </div>
                            <div class="col-md-3 col-sm-8" style="margin-bottom: 10px;">
                                <label class="form-label-modern">ธนาคาร (Bank)</label>
                                <select id="cmbBank" class="form-control-modern" onchange="onBankChange()">
                                    <option value="KASIKORN BANK">KASIKORN BANK</option>
                                    <option value="BANK OF ASIA">BANK OF ASIA</option>
                                    <option value="BNP PARIBAS">BNP PARIBAS</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 col-sm-8" style="margin-bottom: 10px;">
                                <label class="form-label-modern">ผู้รับเงิน (Supplier)</label>
                                <select id="cmbSupplierID" class="form-control-modern" onchange="updatePreview()"></select>
                            </div>
                            <div class="col-md-2 col-sm-4" style="margin-bottom: 10px;">
                                <label class="form-label-modern">จำนวนเงิน (Amount)</label>
                                <input type="number" step="0.01" id="txtAmount" class="form-control-modern" style="text-align:right;" placeholder="0.00" oninput="updatePreview()">
                            </div>
                            <div class="col-md-4 col-sm-12" style="padding-top: 22px; display:flex; gap:8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="loadCheque()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1.2;" onclick="saveAndPrint()">บันทึก & พิมพ์</button>
                                <button type="button" class="btn-modern btn-modern-secondary" onclick="clearForm()">ล้างค่า</button>
                            </div>
                        </div>
                    </div>

                    <div class="inv-options-bar">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <label class="option-pill"><input type="checkbox" id="chkDetail" checked onchange="updatePreview()"> พิมพ์รายละเอียด</label>
                            <label class="option-pill"><input type="checkbox" id="chkAmount" checked onchange="updatePreview()"> พิมพ์ยอดเงิน</label>
                            <label class="option-pill"><input type="checkbox" id="chkACPayee" checked onchange="updatePreview()"> A/C PAYEE ONLY</label>
                            <label class="option-pill"><input type="checkbox" id="chkBearer" checked onchange="updatePreview()"> ขีดฆ่าผู้ถือ (XXXXXXX)</label>
                        </div>
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; font-size:12px; font-weight:600;">
                            <label>ตัดบรรทัด (ตัวอักษร):
                                <input type="number" id="txtMaxChars" value="85" style="width:52px; padding:2px 5px; border:1px solid #cbd5e1; border-radius:4px;" oninput="updatePreview()">
                            </label>
                            <label>Offset X (mm):
                                <input type="number" step="0.5" id="txtOffsetX" value="0" style="width:52px; padding:2px 5px; border:1px solid #cbd5e1; border-radius:4px;" oninput="updatePreview()">
                            </label>
                            <label>Offset Y (mm):
                                <input type="number" step="0.5" id="txtOffsetY" value="0" style="width:52px; padding:2px 5px; border:1px solid #cbd5e1; border-radius:4px;" oninput="updatePreview()">
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Live Cheque Preview -->
                <div id="previewWrapper" class="preview-scroll-wrapper"></div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<!-- Modal Lookup PV (แทน ULOOKDATA1 เดิม) -->
<div class="modal fade no-print" id="lookupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">ค้นหาใบสำคัญจ่าย (Payment Voucher)</h4>
            </div>
            <div class="modal-body">
                <div style="display:flex; gap:8px; margin-bottom:12px;">
                    <input type="text" id="txtLookupSearch" class="form-control-modern" placeholder="พิมพ์เลขที่ PV เพื่อกรอง...">
                    <button type="button" class="btn-modern btn-modern-primary" onclick="searchLookup()">ค้นหา</button>
                </div>
                <div style="max-height:350px; overflow-y:auto;">
                    <table class="table table-bordered table-hover" style="font-size:12.5px;">
                        <thead>
                            <tr class="active">
                                <th>Period</th>
                                <th>Journal No.</th>
                                <th>Cheque No.</th>
                                <th>Supplier ID</th>
                                <th style="width:80px; text-align:center;">เลือก</th>
                            </tr>
                        </thead>
                        <tbody id="lookupTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="model/cheque_templates.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    document.getElementById('dtpDueDate').value = new Date().toISOString().split('T')[0];
    loadSuppliers();
    updatePreview();
});

document.getElementById('txtPaymentNo').addEventListener('keypress', e => {
    if (e.key === 'Enter') { e.preventDefault(); loadCheque(); }
});

async function loadSuppliers() {
    try {
        const res = await fetch('model/get_cheque.php?action=suppliers');
        const json = await res.json();
        if (json.status === 'success') {
            const sel = document.getElementById('cmbSupplierID');
            sel.innerHTML = json.data.map(item => `<option value="${item.name.replace(/"/g, '&quot;')}">${item.name || '-- เลือกผู้รับเงิน --'}</option>`).join('');
        }
    } catch (err) {
        console.error(err);
    }
}

function onBankChange() {
    const bank = document.getElementById('cmbBank').value;
    const defaults = { "KASIKORN BANK": 85, "BANK OF ASIA": 75, "BNP PARIBAS": 89 };
    document.getElementById('txtMaxChars').value = defaults[bank] || 85;
    updatePreview();
}

async function loadCheque() {
    const period = document.getElementById('cmbPeriod').value;
    const code = document.getElementById('txtPaymentNo').value.trim().toUpperCase();
    if (!code) return alert('กรุณากรอก Payment No.');

    try {
        const res = await fetch(`model/get_cheque.php?period=${encodeURIComponent(period)}&code=${encodeURIComponent(code)}`);
        const json = await res.json();
        if (json.status !== 'success') return alert(json.message);

        const d = json.data;
        document.getElementById('txtChequeNo').value = d.cheque_no || '';
        document.getElementById('dtpDueDate').value = d.due_date;
        document.getElementById('cmbBank').value = d.bank;
        document.getElementById('txtMaxChars').value = d.max_chars;
        document.getElementById('txtAmount').value = d.amount.toFixed(2);

        const sel = document.getElementById('cmbSupplierID');
        if (d.supplier_name) {
            const exists = Array.from(sel.options).some(o => o.value === d.supplier_name);
            if (!exists) sel.add(new Option(d.supplier_name, d.supplier_name));
            sel.value = d.supplier_name;
        }
        updatePreview();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ: ' + err.message);
    }
}

function updatePreview() {
    const state = {
        bank: document.getElementById('cmbBank').value,
        dueDate: document.getElementById('dtpDueDate').value,
        supplierName: document.getElementById('cmbSupplierID').value,
        amount: document.getElementById('txtAmount').value,
        maxChars: document.getElementById('txtMaxChars').value,
        showDetail: document.getElementById('chkDetail').checked,
        showAmount: document.getElementById('chkAmount').checked,
        showACPayee: document.getElementById('chkACPayee').checked,
        showBearer: document.getElementById('chkBearer').checked,
        offsetX: document.getElementById('txtOffsetX').value,
        offsetY: document.getElementById('txtOffsetY').value
    };
    document.getElementById('previewWrapper').innerHTML = renderChequeHTML(state);
}

async function saveAndPrint() {
    const showDetail = document.getElementById('chkDetail').checked;
    const showAmount = document.getElementById('chkAmount').checked;
    const supplier = document.getElementById('cmbSupplierID').value;
    const amount = parseFloat(document.getElementById('txtAmount').value || 0);
    const period = document.getElementById('cmbPeriod').value;
    const paymentNo = document.getElementById('txtPaymentNo').value.trim().toUpperCase();
    const chequeNo = document.getElementById('txtChequeNo').value.trim().toUpperCase();

    // Validation ก่อนบันทึก (แก้ไขลำดับให้ถูกต้องกว่า VB6 เดิม)
    if (showDetail && !supplier) return alert('Error!!! ข้อมูลไม่ครบถ้วน กรุณาเลือกผู้รับเงิน');
    if (showAmount && amount <= 0) return alert('Error!!! จำนวนเงินต้องไม่ว่างหรือเท่ากับศูนย์');

    if (paymentNo) {
        try {
            const res = await fetch('model/save_cheque.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ period, payment_no: paymentNo, cheque_no: chequeNo })
            });
            const json = await res.json();
            if (json.status !== 'success') return alert(json.message);
        } catch (err) {
            return alert('บันทึกเลขที่เช็คไม่สำเร็จ: ' + err.message);
        }
    }

    updatePreview();
    window.print();
}

function clearForm() {
    document.getElementById('txtPaymentNo').value = '';
    document.getElementById('txtChequeNo').value = '';
    document.getElementById('txtAmount').value = '';
    document.getElementById('cmbSupplierID').selectedIndex = 0;
    document.getElementById('dtpDueDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('txtOffsetX').value = 0;
    document.getElementById('txtOffsetY').value = 0;
    updatePreview();
}

function openLookupModal() {
    document.getElementById('txtLookupSearch').value = document.getElementById('txtPaymentNo').value;
    $('#lookupModal').modal('show');
    searchLookup();
}

async function searchLookup() {
    const kw = document.getElementById('txtLookupSearch').value.trim();
    const tbody = document.getElementById('lookupTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="text-center">กำลังค้นหา...</td></tr>';
    try {
        const res = await fetch(`model/get_cheque.php?action=lookup&keyword=${encodeURIComponent(kw)}`);
        const json = await res.json();
        if (json.status !== 'success' || !json.data.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">ไม่พบข้อมูล</td></tr>';
            return;
        }
        tbody.innerHTML = json.data.map(r => `
            <tr>
                <td>${r.JOURNAL_PERIOD}</td>
                <td>${r.JOURNAL_NO}</td>
                <td>${r.CHEQUE_NO || '-'}</td>
                <td>${r.CSTMSPPL_ID || '-'}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-xs btn-primary" onclick="selectLookup('${r.JOURNAL_PERIOD}', '${r.JOURNAL_NO}')">เลือก</button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>';
    }
}

function selectLookup(period, journalNo) {
    document.getElementById('cmbPeriod').value = period;
    document.getElementById('txtPaymentNo').value = journalNo;
    $('#lookupModal').modal('hide');
    loadCheque();
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>