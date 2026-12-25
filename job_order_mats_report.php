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
    <title>Meyer Aluminium - Job Order Card</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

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

        /* Preview & Print Layout (A4 Landscape) */
        .preview-scroll-wrapper { width: 100%; overflow-x: auto; padding-bottom: 20px; display: flex; flex-direction: column; align-items: center; gap: 20px; }
        .a4-landscape-sheet { width: 297mm; height: 210mm; background: #fff; padding: 6mm 8mm; box-shadow: 0 10px 25px rgba(0,0,0,0.08); box-sizing: border-box; position: relative; }
        .empty-state-box { width: 100%; background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; text-align: center; color: #64748b; padding: 80px 20px; }

        /* Job Order Document Styles */
        .jo-doc { font-family: 'Tahoma', 'Arial', sans-serif; color: #000; font-size: 9px; line-height: 1.25; height: 100%; display: flex; flex-direction: column; }
        .jo-top-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 4px; }
        .jo-comp-name { font-size: 14px; font-weight: 700; }
        .jo-doc-title { font-size: 12px; font-weight: 700; margin-top: 2px; }
        .jo-meta-right { text-align: right; font-size: 8.8px; line-height: 1.4; }
        .jo-mlbl { font-weight: 700; }

        .jo-upper-wrap {
            display: flex;
            gap: 6px;
            align-items: stretch; /* ยืดความสูงให้เท่ากับตารางฝั่งซ้าย */
            margin-bottom: 6px;
        }
        .jo-upper-left { width: 73%; }
        /* ใส่กรอบสี่เหลี่ยมล้อมรอบช่อง Barcode */
        .jo-barcode-box {
            width: 27%;
            border: 1px solid #000;
            display: flex;
            justify-content: center;
            align-items: flex-start; /* วาง Barcode ไว้ด้านบนของกรอบ */
            padding: 8px 6px 6px 6px;
            box-sizing: border-box;
        }        
        .jo-info-tbl, .jo-spec-tbl { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        .jo-info-tbl th, .jo-info-tbl td, .jo-spec-tbl th, .jo-spec-tbl td { border: 1px solid #000; padding: 2px 3px; vertical-align: middle; }
        .jo-info-tbl th, .jo-spec-tbl th { font-weight: 400; text-align: center; background: #fff; }

        .jo-grid-tbl { width: 100%; border-collapse: collapse; font-size: 8px; flex: 1; table-layout: fixed; }
        .jo-grid-tbl th { border: 1px solid #000; padding: 2px 2px; text-align: center; font-weight: 400; vertical-align: middle; line-height: 1.15; }
        .jo-grid-row td { border: 1px solid #000; padding: 2px 2.5px; height: 18px; white-space: nowrap; overflow: hidden; }

        .jo-c { text-align: center; }
        .jo-l { text-align: left; }
        .jo-r { text-align: right; }
        .jo-b { font-weight: 700; }

        .jo-footer { display: flex; justify-content: space-between; font-size: 8.5px; margin-top: 4px; }

        /* กรอบนอกสุดล้อมรอบเอกสารทั้งแผ่น */
        .jo-outer-box {
            border: 1.5px solid #000;
            padding: 5px 6px;
            flex: 1;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }        

        @media print {
            @page { size: A4 landscape; margin: 0; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; float: none !important; }
            .preview-scroll-wrapper { overflow: visible; padding: 0; gap: 0; display: block; }
            .a4-landscape-sheet { width: 297mm; height: 210mm; box-shadow: none; margin: 0; padding: 6mm 8mm; }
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
                    <a class="navbar-brand" href="#">ระบบพิมพ์ใบสั่งผลิต (Job Order Card)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="inv-control-card no-print">
                    <div class="inv-card-header">
                        <h4 class="inv-card-title">ตั้งค่าและพิมพ์เอกสาร Job Order Card</h4>
                        <span class="inv-card-badge">A4 Landscape Format</span>
                    </div>

                    <div class="inv-card-body">
                        <div class="row">
                            <div class="col-md-8 col-sm-7" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Job Order No.</label>
                                <input type="text" id="txtCode" class="form-control-modern input-highlight" style="text-transform: uppercase;" placeholder="เช่น JB-26-4473">
                            </div>

                            <div class="col-md-4 col-sm-5" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="loadJobOrder()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="window.print()">พิมพ์ PDF</button>
                            </div>
                        </div>
                    </div>

                    <div class="inv-options-bar">
                        <button type="button" class="btn-modern btn-modern-excel" onclick="exportJOExcel()">Export Excel</button>
                    </div>
                </div>

                <div id="previewWrapper" class="preview-scroll-wrapper">
                    <div id="printArea" class="empty-state-box">
                        <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลเอกสาร Job Order</div>
                        <div style="font-size: 13.5px;">กรุณากรอกเลขที่ <b>Job Order No.</b> ด้านบน แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<script src="model/job_order_templates.js"></script>
<script>
let currentJOData = null;

document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); loadJobOrder(); }
});

async function loadJobOrder() {
    const code = document.getElementById('txtCode').value.trim().toUpperCase();
    if (!code) return alert('กรุณากรอกเลขที่ Job Order No.');

    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = '<div class="empty-state-box">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_job_order.php?code=${encodeURIComponent(code)}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            wrapper.innerHTML = `<div class="empty-state-box"><span style="color:#dc2626;">${data.message}</span></div>`;
            return;
        }

        currentJOData = data;
        wrapper.innerHTML = renderJobOrderPages(currentJOData);
        renderJobOrderBarcodes();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function exportJOExcel() {
    if (!currentJOData) return alert('กรุณาดึงข้อมูลก่อน Export');
    const ws = XLSX.utils.json_to_sheet(currentJOData.items);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "JobOrder");
    XLSX.writeFile(wb, `JO_${currentJOData.header.job_order}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>