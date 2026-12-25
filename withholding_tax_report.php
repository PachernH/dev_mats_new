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
    <title>Meyer Aluminium - รายงาน ภ.ง.ด. 3 / 53</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .inv-control-card { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 18px; overflow: hidden; }
        .inv-card-header { background: linear-gradient(to right, #f8fafc, #fff); padding: 14px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .inv-card-title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 0; }
        .inv-card-badge { font-size: 11.5px; font-weight: 600; color: #059669; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 3px 10px; border-radius: 20px; }
        .inv-card-body { padding: 18px 24px; }
        .form-label-modern { font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; display: block; }
        .form-control-modern { width: 100%; height: 40px; padding: 6px 12px; font-size: 13.5px; font-weight: 600; color: #0f172a; border: 1.5px solid #cbd5e1; border-radius: 8px; background-color: #f8fafc; }
        .btn-modern { height: 40px; padding: 0 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
        .btn-modern-primary { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #fff; }
        .btn-modern-success { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #fff; }
        .btn-modern-excel { height: 36px; padding: 0 14px; font-size: 12.5px; background: #fff; color: #15803d; border: 1.5px solid #bbf7d0; }
        .btn-modern-txt { height: 36px; padding: 0 14px; font-size: 12.5px; background: #fff; color: #1d4ed8; border: 1.5px solid #bfdbfe; }
        .inv-options-bar { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 10px 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; }

        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
        .summary-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; }
        .summary-label { font-size: 11.5px; color: #64748b; font-weight: 600; }
        .summary-value { font-size: 18px; color: #0f172a; font-weight: 700; margin-top: 2px; }

        .tab-bar { display: flex; gap: 8px; flex-wrap: wrap; }
        .tab-btn { padding: 6px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; font-size: 13px; font-weight: 600; cursor: pointer; color: #334155; }
        .tab-btn.active { background: #1e40af; color: #fff; border-color: #1e40af; }

        .preview-scroll-wrapper { width: 100%; overflow-x: auto; padding-bottom: 20px; display: flex; flex-direction: column; align-items: center; gap: 20px; }
        .a4-portrait-sheet { width: 210mm; min-height: 297mm; height: auto; background: #fff; padding: 10mm 10mm; box-shadow: 0 10px 25px rgba(0,0,0,0.08); box-sizing: border-box; display: flex; flex-direction: column; page-break-after: always; color: #000; font-family: 'Tahoma', 'Sarabun', sans-serif; }

        .a4-portrait-sheet:last-child { page-break-after: auto; }
        .empty-state-box { width: 100%; background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; text-align: center; color: #64748b; padding: 70px 20px; }

        /* PND Shared Form Styles */
        .pnd-digit { display: inline-block; width: 13px; height: 19px; border: 1px solid #000; text-align: center; line-height: 19px; font-size: 11px; font-weight: 700; background: #fff; }
        .pnd-digit-sm { display: inline-block; width: 13.5px; height: 18px; border: 1px solid #000; text-align: center; line-height: 18px; font-size: 10.5px; font-weight: 700; background: #fff; }
        .pnd-dash { padding: 0 1px; font-weight: 700; font-size: 10px; }
        .pnd-chk { display: inline-block; width: 13px; height: 13px; border: 1px solid #000; text-align: center; line-height: 13px; font-size: 10px; font-weight: 700; vertical-align: middle; }
        .pnd-line { display: inline-block; border-bottom: 1px dotted #000; min-height: 13px; }
        .pnd-cover-header { display: flex; gap: 10px; align-items: stretch; border-bottom: 2px solid #000; padding-bottom: 8px; }
        .pnd-cover-box { border: 1px solid #000; padding: 7px 9px; font-size: 10.5px; }
        .pnd-addr-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .pnd-addr-table td { padding: 2px 0; }
        .pnd-month-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 3px 6px; font-size: 10px; }
        .pnd-summary-box { width: 70%; margin: 14px auto 0; border-collapse: collapse; font-size: 12px; }
        .pnd-summary-box th, .pnd-summary-box td { border: 1px solid #000; padding: 6px 10px; }
        .pnd-attach-table { width: 100%; border-collapse: collapse; font-size: 9.5px; }
        .pnd-attach-table th, .pnd-attach-table td { border: 1px solid #000; padding: 3px 4px; }
        .pnd-attach-row, .pnd-attach-row-empty { height: 78px; }
        .pnd-dotted-full { border-bottom: 1px dotted #000; display: inline-block; width: 88%; }
        .pnd-report-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .pnd-report-table th, .pnd-report-table td { border: 1px solid #000; padding: 4px 6px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; float: none !important; }
            .preview-scroll-wrapper { overflow: visible; padding: 0; gap: 0; display: block; }
            .a4-portrait-sheet {
                width: 210mm !important;
                height: 296mm !important;       /* ลดจาก 297mm เหลือ 296mm ป้องกันหน้าเปล่าเกิน */
                overflow: hidden !important;     /* กันเนื้อหาล้นไปสร้างหน้าใหม่ */
                box-shadow: none !important;
                margin: 0 !important;
                padding: 5mm 6mm !important;
                page-break-after: always !important;
                page-break-inside: avoid !important;
            }
            .a4-portrait-sheet:last-child { page-break-after: auto !important; }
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
                    <a class="navbar-brand" href="#">ระบบรายงานภาษีเงินได้หัก ณ ที่จ่าย (ภ.ง.ด. 3 / 53)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="inv-control-card no-print">
                    <div class="inv-card-header">
                        <h4 class="inv-card-title">ตั้งค่าและพิมพ์รายงาน ภ.ง.ด. 3 / ภ.ง.ด. 53</h4>
                        <span class="inv-card-badge">Direct DB (No Temp Table)</span>
                    </div>

                    <div class="inv-card-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Period (YYMM)</label>
                                <select id="cmbPeriod" class="form-control-modern">
                                    <?php foreach ($periodOptions as $p): ?>
                                        <option value="<?= $p ?>" <?= ($p === $defaultPeriod) ? 'selected' : '' ?>><?= $p ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">ประเภทภาษี (Tax Category)</label>
                                <select id="cmbTaxCategory" class="form-control-modern">
                                    <option value="53" selected>53 - ภ.ง.ด. 53 (นิติบุคคล)</option>
                                    <option value="3">3 - ภ.ง.ด. 3 (บุคคลธรรมดา)</option>
                                </select>
                            </div>
                            <div class="col-md-6 col-sm-12" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="loadPndData()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="window.print()">พิมพ์เอกสาร (ที่แสดงอยู่)</button>
                            </div>
                        </div>
                    </div>

                    <div class="inv-options-bar">
                        <div class="tab-bar">
                            <button type="button" class="tab-btn active" data-tab="all" onclick="switchTab('all', this)">ทั้งหมด (พร้อมพิมพ์)</button>
                            <button type="button" class="tab-btn" data-tab="cover" onclick="switchTab('cover', this)">ใบปะหน้า ภ.ง.ด.</button>
                            <button type="button" class="tab-btn" data-tab="attach" onclick="switchTab('attach', this)">ใบแนบ (หน้าละ 8 รายการ)</button>
                            <button type="button" class="tab-btn" data-tab="summary" onclick="switchTab('summary', this)">รายงานสรุปรายชื่อ</button>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <button type="button" class="btn-modern btn-modern-excel" onclick="exportPndExcel()">Export Excel</button>
                            <button type="button" class="btn-modern btn-modern-txt" onclick="exportPndTxt()">Export Text (.txt)</button>
                        </div>
                    </div>
                </div>

                <div id="summaryBar" class="summary-grid no-print" style="display:none;">
                    <div class="summary-card"><div class="summary-label">จำนวนผู้รับเงิน</div><div id="sumRecords" class="summary-value">0 ราย</div></div>
                    <div class="summary-card"><div class="summary-label">จำนวนหน้าใบแนบ</div><div id="sumPages" class="summary-value">0 แผ่น</div></div>
                    <div class="summary-card"><div class="summary-label">ยอดเงินได้รวมทั้งสิ้น</div><div id="sumExcludeVat" class="summary-value">0.00</div></div>
                    <div class="summary-card"><div class="summary-label">ยอดภาษีหัก ณ ที่จ่ายรวม</div><div id="sumTax" class="summary-value">0.00</div></div>
                </div>

                <div id="previewWrapper" class="preview-scroll-wrapper">
                    <div class="empty-state-box">
                        <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลรายงาน</div>
                        <div style="font-size: 13.5px;">กรุณาเลือก <b>Period</b> และ <b>ประเภทภาษี</b> แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<script src="model/pnd_templates.js"></script>
<script>
let currentPndData = null;
let currentTab = 'all';

async function loadPndData() {
    const period = document.getElementById('cmbPeriod').value;
    const taxCategory = document.getElementById('cmbTaxCategory').value;
    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = '<div class="empty-state-box">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_pnd.php?period=${encodeURIComponent(period)}&tax_category=${encodeURIComponent(taxCategory)}&action=json`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            document.getElementById('summaryBar').style.display = 'none';
            wrapper.innerHTML = `<div class="empty-state-box"><span style="color:#dc2626;">${data.message}</span></div>`;
            return;
        }

        currentPndData = data;
        document.getElementById('sumRecords').textContent = `${data.meta.total_records} ราย`;
        document.getElementById('sumPages').textContent = `${data.meta.total_pages} แผ่น`;
        document.getElementById('sumExcludeVat').textContent = fmtNum(data.meta.grand_total_excludevat);
        document.getElementById('sumTax').textContent = fmtNum(data.meta.grand_total_taxamount);
        document.getElementById('summaryBar').style.display = 'grid';

        renderCurrentTab();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ: ' + err.message);
    }
}

function switchTab(tab, btn) {
    currentTab = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    if (currentPndData) renderCurrentTab();
}

function renderCurrentTab() {
    if (!currentPndData) return;
    const wrapper = document.getElementById('previewWrapper');
    if (currentTab === 'cover') {
        wrapper.innerHTML = renderPndCover(currentPndData);
    } else if (currentTab === 'attach') {
        wrapper.innerHTML = renderPndAttachments(currentPndData);
    } else if (currentTab === 'summary') {
        wrapper.innerHTML = renderPndSummaryReport(currentPndData);
    } else {
        wrapper.innerHTML = renderPndCover(currentPndData) + renderPndAttachments(currentPndData) + renderPndSummaryReport(currentPndData);
    }
}

function exportPndTxt() {
    const period = document.getElementById('cmbPeriod').value;
    const taxCategory = document.getElementById('cmbTaxCategory').value;
    window.location.href = `model/get_pnd.php?period=${encodeURIComponent(period)}&tax_category=${encodeURIComponent(taxCategory)}&action=export_txt`;
}

function exportPndExcel() {
    if (!currentPndData) return alert('กรุณาดึงข้อมูลก่อน Export Excel');
    const rows = [];
    currentPndData.records.forEach((rec, idx) => {
        rec.items.forEach((it, itemIdx) => {
            rows.push({
                'ลำดับ': idx + 1,
                'เลขที่เอกสาร': rec.taxdeduct_no,
                'เลขประจำตัวผู้เสียภาษี': rec.tax_registration,
                'ชื่อผู้มีเงินได้': rec.th_company,
                'ที่อยู่ 1': rec.th_address1,
                'ที่อยู่ 2': rec.th_address2,
                'วันที่จ่าย': rec.due_date,
                'รายการย่อยที่': itemIdx + 1,
                'ประเภทเงินได้': it.expense_category,
                'อัตราภาษี (%)': it.tax_percent,
                'จำนวนเงินที่จ่าย': it.excludevat_amount,
                'จำนวนเงินภาษีที่หัก': it.tax_amount,
                'เงื่อนไข': rec.pay_condition
            });
        });
    });

    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.json_to_sheet(rows);
    XLSX.utils.book_append_sheet(wb, ws, `PND${currentPndData.meta.tax_category}`);
    XLSX.writeFile(wb, `${currentPndData.meta.period}_PND${currentPndData.meta.tax_category}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>