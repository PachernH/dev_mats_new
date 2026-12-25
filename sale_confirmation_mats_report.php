<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';

$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';

$department_func = isset($_SESSION['DEPARTMENT']) ? strtoupper(trim($_SESSION['DEPARTMENT'])) : '';
$selection_func = isset($_SESSION['SECTION']) ? strtoupper(trim($_SESSION['SECTION'])) : '';
$position_func   = isset($_SESSION['POSITION']) ? strtoupper(trim($_SESSION['POSITION'])) : '';

$is_authorized = ($position_func === 'MANAGER' || $department_func === 'IT' || $selection_func === 'MK' || $selection_func === 'PP') ;


 if (!$is_authorized) {
    echo "<script>
            alert('เตือน: สิทธิ์การทำงานของคุณ ไม่ตรงกับกระบวนการนี้ กรุณาติดต่อผู้ดูแลระบบ');
            window.location.href = 'dashboard_mats.php';
          </script>";
 } 
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Meyer Aluminium - Sale Confirmation Generator</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .inv-control-card { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 24px; overflow: hidden; }
        .inv-card-header { background: linear-gradient(to right, #f8fafc, #fff); padding: 14px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .inv-card-title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 0; }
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
        .inv-options-bar { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 24px; display: flex; justify-content: flex-end; align-items: center; }

        /* Preview & Print Layout */
        .preview-scroll-wrapper { width: 100%; overflow-x: auto; padding-bottom: 20px; display: flex; flex-direction: column; align-items: center; gap: 20px; }
        .a4-portrait-sheet { width: 210mm; height: 297mm; background: #fff; padding: 10mm 8mm; box-shadow: 0 10px 25px rgba(0,0,0,0.08); box-sizing: border-box; position: relative; }
        .empty-state-box { width: 100%; background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; text-align: center; color: #64748b; padding: 80px 20px; }

        /* Sale Confirmation Document Styles */
        .sc-doc { font-family: 'Tahoma', 'Arial', sans-serif; color: #000; font-size: 10px; line-height: 1.35; height: 100%; display: flex; flex-direction: column; }

        .sc-outer-box { border: 1px solid #000; flex: 1; display: flex; flex-direction: column; }
        .sc-header-box { padding: 12px 10px 8px 10px; }
        .sc-title { text-align: center; font-size: 18px; font-weight: 700; margin-bottom: 10px; letter-spacing: 0.4px; }
        .sc-header-grid { display: flex; justify-content: space-between; align-items: flex-end; gap: 10px; }
        .sc-company-info { width: 62%; font-size: 9.2px; line-height: 1.4; }
        .sc-company-name { font-size: 15px; font-weight: 700; margin-bottom: 3px; }
        .sc-meta-wrap { width: 38%; display: flex; justify-content: flex-end; }
        .sc-meta-tbl { border-collapse: collapse; font-size: 9.8px; }
        .sc-meta-tbl td { padding: 1px 2px; }

        .sc-row { display: flex; width: 100%; }
        .sc-col-half { width: 50%; box-sizing: border-box; }
        .sc-border-right { border-right: 1px solid #000; }
        .sc-border-top { border-top: 1px solid #000; }

        .sc-info-tbl { width: 100%; border-collapse: collapse; font-size: 9.8px; }
        .sc-info-tbl td { padding: 1.5px 0; vertical-align: top; }
        .sc-lbl { width: 72px; }
        .sc-lbl-wide { width: 98px; }
        .sc-lbl-port { width: 142px; }

        .sc-items-tbl { width: 100%; border-collapse: collapse; font-size: 9.8px; }
        .sc-items-tbl th { border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 5px 4px; text-align: center; font-weight: 400; vertical-align: top; }
        .sc-items-tbl th:last-child { border-right: none; }
        .sc-data-row td { border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 5px; }
        .sc-data-row td:last-child { border-right: none; }

        /* แถว TOTAL: มีเส้นขวางบน-ล่าง และมีเส้นแนวตั้งคั่นก่อนคอลัมน์ AMOUNT */
        .sc-total-row td { border-bottom: 1px solid #000; padding: 4px 5px; font-weight: 400; }
        .sc-total-row td:first-child { border-right: 1px solid #000; }

        /* แถวค่าใช้จ่ายเพิ่มเติม: ไม่มีเส้นใดๆ */
        .sc-charge-row td { border: none; padding: 2.5px 5px; }

        /* GRAND TOTAL AMOUNT: มีเส้นขวางด้านบน 1 เส้น และเส้นคู่ด้านล่าง */
        .sc-charge-row td.sc-grand-amount {
            border-top: 1px solid #000 !important;
            border-bottom: 3px double #000 !important;
            padding-top: 3px;
            padding-bottom: 3px;
        }

        /* แถวตัวอักษรจำนวนเงิน: มีเฉพาะเส้นขวางด้านล่างปิดกล่อง */
        .sc-words-row td { border: none !important; border-bottom: 1px solid #000 !important; padding: 10px 4px 6px 4px; font-weight: 400; }

        .sc-remark-box { flex: 1; padding: 8px 8px; font-size: 9.8px; min-height: 160px; }
        .sc-cert-box { display: flex; justify-content: space-between; padding: 6px 8px 10px 8px; font-size: 9.8px; }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; float: none !important; }
            .preview-scroll-wrapper { overflow: visible; padding: 0; gap: 0; display: block; }
            .a4-portrait-sheet { width: 210mm; height: 297mm; box-shadow: none; margin: 0; padding: 10mm 8mm; }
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
                    <a class="navbar-brand" href="#">ระบบออกใบยืนยันการสั่งซื้อ (Sale Confirmation)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="inv-control-card no-print">
                    <div class="inv-card-header">
                        <h4 class="inv-card-title">ตั้งค่าและพิมพ์เอกสาร Sale Confirmation</h4>
                        <span class="inv-card-badge">A4 Portrait Format</span>
                    </div>

                    <div class="inv-card-body">
                        <div class="row">
                            <div class="col-md-8 col-sm-7" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Sale Order No.</label>
                                <input type="text" id="txtCode" class="form-control-modern input-highlight" style="text-transform: uppercase;" placeholder="เช่น TT-26-0030">
                            </div>

                            <div class="col-md-4 col-sm-5" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="loadSaleConfirmation()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="window.print()">พิมพ์ PDF</button>
                            </div>
                        </div>
                    </div>

                    <div class="inv-options-bar">
                        <button type="button" class="btn-modern btn-modern-excel" onclick="exportSCExcel()">Export Excel</button>
                    </div>
                </div>

                <div id="previewWrapper" class="preview-scroll-wrapper">
                    <div id="printArea" class="empty-state-box">
                        <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลเอกสาร Sale Confirmation</div>
                        <div style="font-size: 13.5px;">กรุณากรอกเลขที่ <b>Sale Confirmation No.</b> ด้านบน แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<script src="model/sale_confirmation_templates.js"></script>
<script>
let currentSCData = null;

document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); loadSaleConfirmation(); }
});

async function loadSaleConfirmation() {
    const code = document.getElementById('txtCode').value.trim().toUpperCase();
    if (!code) return alert('กรุณากรอกเลขที่ Sale Confirmation No.');

    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = '<div class="empty-state-box">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_sale_confirmation.php?code=${encodeURIComponent(code)}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            wrapper.innerHTML = `<div class="empty-state-box"><span style="color:#dc2626;">${data.message}</span></div>`;
            return;
        }

        currentSCData = data;
        wrapper.innerHTML = renderSaleConfirmationPages(currentSCData);
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function exportSCExcel() {
    if (!currentSCData) return alert('กรุณาดึงข้อมูลก่อน Export');
    const ws = XLSX.utils.json_to_sheet(currentSCData.items);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "SaleConfirmation");
    XLSX.writeFile(wb, `SC_${currentSCData.header.saleorder_no}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>