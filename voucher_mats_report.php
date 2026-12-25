<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';
include 'dbcon_mats-new.php';

$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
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

// สร้างรายการ Period (YYMM) ตั้งแต่ ปีปัจจุบัน + 1 ลงไปถึง 2006 ตาม Logic เดิมใน mc1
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
    <title>Meyer Aluminium - Voucher & WHT Certificate Generator</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .inv-control-card { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 24px; overflow: hidden; }
        .inv-card-header { background: linear-gradient(to right, #f8fafc, #fff); padding: 14px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .inv-card-title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px; }
        .inv-card-badge { font-size: 11.5px; font-weight: 600; color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 3px 10px; border-radius: 20px; }
        .inv-card-body { padding: 20px 24px; }
        .form-label-modern { font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; display: block; text-transform: uppercase; }
        .form-control-modern { width: 100%; height: 40px; padding: 6px 12px; font-size: 13.5px; font-weight: 600; color: #0f172a; border: 1.5px solid #cbd5e1; border-radius: 8px; background-color: #f8fafc; }
        .form-control-modern:focus { border-color: #2563eb; background-color: #fff; outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }
        .input-highlight { border-color: #93c5fd; background-color: #eff6ff; color: #1e3a8a; font-size: 14px; }
        .btn-modern { height: 40px; padding: 0 16px; font-size: 13.5px; font-weight: 600; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px; }
        .btn-modern-primary { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #fff; }
        .btn-modern-success { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #fff; }
        .btn-modern-excel { height: 36px; padding: 0 14px; font-size: 12.5px; background: #fff; color: #15803d; border: 1.5px solid #bbf7d0; }
        .inv-options-bar { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
        .option-pill { display: inline-flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #cbd5e1; padding: 5px 12px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; margin: 0; }

        /* Preview & Print Layout */
        .preview-scroll-wrapper { width: 100%; overflow-x: auto; padding-bottom: 20px; display: flex; flex-direction: column; align-items: center; gap: 20px; }
        .a4-portrait-sheet { width: 210mm; min-height: 297mm; height: 297mm; background: #fff; padding: 10mm 10mm; box-shadow: 0 10px 25px rgba(0,0,0,0.08); box-sizing: border-box; position: relative; display: flex; flex-direction: column; page-break-after: always; }
        .a4-portrait-sheet:last-child { page-break-after: auto; }
        .empty-state-box { width: 100%; background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; text-align: center; color: #64748b; padding: 80px 20px; }

        /* ================= VOUCHER STYLES (PMNTFORM1 / PMNTFORM3) ================= */
        .vch-doc { font-family: 'Tahoma', 'Arial', sans-serif; color: #000; font-size: 11px; line-height: 1.3; }
        .vch-company { text-align: center; font-size: 16px; font-weight: 700; letter-spacing: 0.4px; margin-bottom: 4px; }
        .vch-title { text-align: center; font-size: 13.5px; font-weight: 700; margin-bottom: 6px; }
        .vch-meta-wrap { display: flex; justify-content: flex-end; margin-bottom: 6px; font-size: 11px; }
        .vch-meta-table td { padding: 1px 4px; }
        .vch-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .vch-table th, .vch-table td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        .vch-table th { text-align: center; font-weight: 700; vertical-align: middle; }
        .vch-sign-table { width: 100%; border-collapse: collapse; margin-top: 0; font-size: 10.5px; }
        .vch-sign-table td { border: 1px solid #000; border-top: none; text-align: center; padding: 5px; font-weight: 700; }
        .vch-sign-space { height: 52px; }

        /* ================= 50 ทวิ STYLES (PMNTFORM2) - ขยายเต็ม A4 ================= */
        .wht-doc {
            font-family: 'Tahoma', 'Sarabun', sans-serif;
            color: #000;
            font-size: 11.5px;
            line-height: 1.42;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .wht-top-note {
            text-align: center;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .wht-header-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 8px;
        }
        .wht-title {
            font-size: 16px;
            font-weight: 700;
        }
        .wht-title small {
            font-size: 11.5px;
            font-weight: 400;
        }
        .wht-no {
            font-size: 13px;
            font-weight: 700;
        }
        .wht-box {
            border: 1.2px solid #000;
            padding: 7px 10px;
            margin-bottom: 6px;
            border-radius: 3px;
        }
        .wht-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        .wht-tax-boxes {
            display: inline-flex;
            align-items: center;
            gap: 1.5px;
        }
        .wht-digit {
            display: inline-block;
            width: 16px;
            height: 20px;
            border: 1.2px solid #000;
            text-align: center;
            line-height: 20px;
            font-size: 12px;
            font-weight: 700;
            background: #fff;
        }
        .wht-dash {
            padding: 0 2px;
            font-weight: 700;
        }
        .wht-chk {
            display: inline-block;
            width: 16px;
            height: 15px;
            border: 1.2px solid #000;
            text-align: center;
            line-height: 15px;
            font-size: 11.5px;
            font-weight: 700;
            margin-right: 5px;
            vertical-align: middle;
        }
        .wht-income-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.8px;
            flex: 1;
        }
        .wht-income-table th,
        .wht-income-table td {
            border: 1.2px solid #000;
            padding: 4px 7px;
            vertical-align: top;
        }
        .wht-income-table th {
            text-align: center;
            font-weight: 700;
            padding: 7px 4px;
            font-size: 11.2px;
        }
        .wht-dotted {
            border-bottom: 1px dotted #000;
            display: inline-block;
            min-width: 90px;
        }
        .wht-footer-grid {
            display: flex;
            gap: 6px;
            margin-top: 6px;
        }
        .wht-footer-left {
            width: 32%;
            border: 1.2px solid #000;
            padding: 8px;
            font-size: 10px;
            line-height: 1.45;
        }
        .wht-footer-right {
            width: 68%;
            border: 1.2px solid #000;
            padding: 8px 12px;
            font-size: 10.8px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .wht-stamp {
            width: 58px;
            height: 58px;
            border: 1.2px solid #000;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 9px;
            line-height: 1.15;
        }
        .wht-remark-bottom {
            font-size: 10px;
            margin-top: 6px;
            line-height: 1.4;
        }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; float: none !important; }
            .preview-scroll-wrapper { overflow: visible; padding: 0; gap: 0; display: block; }
            .a4-portrait-sheet { width: 210mm; height: 297mm; box-shadow: none; margin: 0; padding: 10mm 10mm; }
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
                    <a class="navbar-brand" href="#">ระบบพิมพ์ Voucher & หนังสือรับรองหักภาษี ณ ที่จ่าย (50 ทวิ)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="inv-control-card no-print">
                    <div class="inv-card-header">
                        <h4 class="inv-card-title">ตั้งค่าและพิมพ์เอกสาร Voucher / หนังสือรับรองหักภาษี ณ ที่จ่าย</h4>
                        <span class="inv-card-badge">A4 Portrait Format</span>
                    </div>

                    <div class="inv-card-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">ประเภทเอกสาร (Journal Type)</label>
                                <select id="cmbJournalType" class="form-control-modern">
                                    <option value="PV" selected>PV - Payment Voucher (PMNTFORM1)</option>
                                    <option value="JV">JV - Journal Voucher (PMNTFORM3)</option>
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Period (YY/MM)</label>
                                <select id="cmbPeriod" class="form-control-modern">
                                    <?php foreach ($periodOptions as $p): ?>
                                        <option value="<?= $p ?>" <?= ($p === $defaultPeriod) ? 'selected' : '' ?>><?= $p ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Journal No. (เลขที่เอกสาร)</label>
                                <input type="text" id="txtCode" class="form-control-modern input-highlight" style="text-transform: uppercase;" placeholder="เช่น PV2612071 หรือ JV2607001">
                            </div>

                            <div class="col-md-3 col-sm-6" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="loadVoucher()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="window.print()">พิมพ์เอกสาร</button>
                            </div>
                        </div>
                    </div>

                    <div class="inv-options-bar">
                        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <label class="option-pill">
                                <input type="checkbox" id="chkShowWHT" checked onchange="renderSelectedVoucher()">
                                <span>แสดงหนังสือรับรองหักภาษี ณ ที่จ่าย (PMNTFORM2) ต่อท้าย Voucher</span>
                            </label>
                            <label class="option-pill">
                                <input type="checkbox" id="chkWHTAllCopies" checked onchange="renderSelectedVoucher()">
                                <span>พิมพ์ 50 ทวิ ครบทั้ง 4 ฉบับ (ต้นฉบับ 1-2 + สำเนา 3-4)</span>
                            </label>
                        </div>
                        <div>
                            <button type="button" class="btn-modern btn-modern-excel" onclick="exportVoucherExcel()">Export Excel</button>
                        </div>
                    </div>
                </div>

                <div id="previewWrapper" class="preview-scroll-wrapper">
                    <div id="printArea" class="empty-state-box">
                        <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลเอกสาร Voucher</div>
                        <div style="font-size: 13.5px;">กรุณาเลือก <b>Journal Type</b>, <b>Period</b> และกรอก <b>Journal No.</b> แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<script src="model/voucher_templates.js"></script>
<script>
let currentVoucherData = null;

document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); loadVoucher(); }
});

// แนะนำ Journal Type และ Period (YYMM) อัตโนมัติเมื่อพิมพ์เลขที่เอกสาร เช่น PV2612071 หรือ JV2607001
document.getElementById('txtCode').addEventListener('input', function(e) {
    const val = e.target.value.trim().toUpperCase();

    // 1. เลือก Journal Type อัตโนมัติ
    if (val.startsWith('PV')) {
        document.getElementById('cmbJournalType').value = 'PV';
    } else if (val.startsWith('JV')) {
        document.getElementById('cmbJournalType').value = 'JV';
    }

    // 2. ดึงตัวเลข 4 หลัก (YYMM) หลัง PV/JV เพื่อเลือก Period อัตโนมัติ
    const match = val.match(/^(?:PV|JV)(\d{4})/);
    if (match) {
        const period = match[1];
        const cmbPeriod = document.getElementById('cmbPeriod');
        const exists = Array.from(cmbPeriod.options).some(opt => opt.value === period);
        if (exists) {
            cmbPeriod.value = period;
        }
    }
});

async function loadVoucher() {
    const journalType = document.getElementById('cmbJournalType').value;
    const period = document.getElementById('cmbPeriod').value;
    const code = document.getElementById('txtCode').value.trim().toUpperCase();

    if (!code) return alert('กรุณากรอกเลขที่เอกสาร (Journal No.)');

    const params = new URLSearchParams({
        type: journalType,
        period: period,
        code: code
    });

    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = '<div class="empty-state-box">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_voucher.php?${params.toString()}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            wrapper.innerHTML = `<div class="empty-state-box"><span style="color:#dc2626;">${data.message}</span></div>`;
            return;
        }

        currentVoucherData = data;
        renderSelectedVoucher();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function renderSelectedVoucher() {
    if (!currentVoucherData) return;
    const showWHT = document.getElementById('chkShowWHT').checked;
    const allCopies = document.getElementById('chkWHTAllCopies').checked;
    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = renderVoucherPages(currentVoucherData, { showWHT, allCopies });
}

function exportVoucherExcel() {
    if (!currentVoucherData) return alert('กรุณาดึงข้อมูลก่อน Export');
    const wb = XLSX.utils.book_new();
    const wsVch = XLSX.utils.json_to_sheet(currentVoucherData.voucher_items || []);
    XLSX.utils.book_append_sheet(wb, wsVch, "Voucher");
    if (currentVoucherData.wht && currentVoucherData.wht.items && currentVoucherData.wht.items.length > 0) {
        const wsWht = XLSX.utils.json_to_sheet(currentVoucherData.wht.items);
        XLSX.utils.book_append_sheet(wb, wsWht, "WHT_50Tawi");
    }
    XLSX.writeFile(wb, `${currentVoucherData.header.journal_no}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>