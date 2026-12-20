<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';

$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Meyer Aluminium - Delivery Note Generator</title>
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
        .a4-portrait-sheet { width: 210mm; height: 297mm; background: #fff; padding: 8mm 10mm; box-shadow: 0 10px 25px rgba(0,0,0,0.08); box-sizing: border-box; position: relative; display: flex; flex-direction: column; justify-content: space-between; page-break-after: always; }
        .a4-portrait-sheet:last-child { page-break-after: auto; }
        .empty-state-box { width: 100%; background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; text-align: center; color: #64748b; padding: 80px 20px; }

        /* Document Internal Styles (รองรับ 47 บรรทัดต่อหน้า A4) */
        .dn-doc { font-family: 'Tahoma', 'Arial', sans-serif; color: #000; font-size: 10px; line-height: 1.25; height: 100%; display: flex; flex-direction: column; }
        .dn-title { text-align: center; font-size: 17px; font-weight: 700; letter-spacing: 0.5px; margin-top: 0; margin-bottom: 8px; }
        .dn-meta-wrap { display: flex; justify-content: flex-end; margin-bottom: 6px; }
        .dn-meta-table { border-collapse: collapse; font-size: 10px; }
        .dn-meta-table td { padding: 1px 3px; }
        .dn-meta-label { font-weight: 700; width: 88px; }
        .dn-meta-inv { font-size: 12px; font-weight: 700; }

        /* ปรับกล่องลูกค้าให้ติดกับหัวตารางด้านล่าง (เอา margin-bottom ออก และตัดเส้นขอบล่างออก) */
        .dn-cust-box { 
            border: 1px solid #000; 
            border-bottom: none; 
            padding: 4px 8px; 
            margin-bottom: 0; 
            display: flex; 
            justify-content: space-between; 
            font-size: 10px; 
        }
        .dn-cust-left { width: 65%; }
        .dn-cust-right { width: 33%; }
        .dn-cust-table { width: 100%; border-collapse: collapse; }
        .dn-cust-table td { padding: 1px 2px; vertical-align: top; }
        .dn-cust-lbl { font-weight: 700; width: 76px; }

        .dn-grid-wrapper { 
            flex: 1; 
            border: 1px solid #000; 
            display: flex; 
            flex-direction: column; 
            justify-content: space-between; 
            overflow: hidden; 
        }
        .dn-table { width: 100%; border-collapse: collapse; font-size: 8.8px; table-layout: fixed; }
        .dn-table th { 
            padding: 2.5px 2px; 
            font-weight: 700; 
            text-align: center; 
            overflow: hidden; 
            white-space: nowrap; 
            font-size: 8.5px;
        }
        .dn-table thead tr:last-child th {
            border-bottom: 1px solid #000;
        }
        .dn-table td { 
            padding: 1.2px 2.5px; 
            vertical-align: middle; 
            white-space: nowrap; 
            overflow: hidden;
            line-height: 1.18;
        }
        .dn-total-row td { 
            border-top: 1px solid #000; 
            border-bottom: 1px solid #000; 
            font-weight: 700; 
            padding: 3px 2.5px; 
            font-size: 9px;
        }

        /* กล่องลายเซ็น 3 ช่องด้านล่างสุด */
        .dn-sign-box { 
            border: 1px solid #000; 
            border-top: none; 
            height: 56px; 
            flex-shrink: 0;
            display: flex; 
            width: 100%;
        }
        .dn-sign-grid { 
            display: flex; 
            width: 100%; 
            height: 100%; 
        }
        .dn-sign-col { 
            flex: 1; 
            border-right: 1px solid #000; 
            display: flex; 
            flex-direction: column; 
            justify-content: flex-end; 
            align-items: center; 
            padding: 0 12px 5px 12px; 
            font-size: 9.5px; 
            font-weight: 700; 
        }
        .dn-sign-col:last-child { 
            border-right: none; 
        }
        .dn-sign-line { 
            width: 100%; 
            border-bottom: 1px solid #000; 
            margin-bottom: 3px; 
        }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid { width: 100% !important; margin: 0 !important; padding: 0 !important; float: none !important; }
            .preview-scroll-wrapper { overflow: visible; padding: 0; gap: 0; display: block; }
            .a4-portrait-sheet { width: 210mm; height: 297mm; box-shadow: none; margin: 0; padding: 8mm 10mm; }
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
                    <a class="navbar-brand" href="#">ระบบออกใบส่งสินค้า (Delivery Note)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="inv-control-card no-print">
                    <div class="inv-card-header">
                        <h4 class="inv-card-title">ตั้งค่าและพิมพ์เอกสาร Delivery Note</h4>
                        <span class="inv-card-badge">A4 Portrait Format</span>
                    </div>

                    <div class="inv-card-body">
                        <div class="row">
                            <div class="col-md-4 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">Invoice No.</label>
                                <input type="text" id="txtCode" class="form-control-modern input-highlight" style="text-transform: uppercase;" placeholder="เช่น MAT-Z-260645">
                            </div>

                            <div class="col-md-5 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">รูปแบบฟอร์ม (Form Template)</label>
                                <select id="cmbTemplate" class="form-control-modern" onchange="renderSelectedDeliveryNote()">
                                    <option value="DLVNFORM1" selected>DLVNFORM1 (มาตรฐาน - แสดงเฉพาะน้ำหนัก Net / Gross kg.)</option>
                                    <option value="DLVNFORM2">DLVNFORM2 (แสดงจำนวนชิ้น Net pcs. เพิ่มเติม)</option>
                                </select>
                            </div>

                            <div class="col-md-3 col-sm-12" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="loadDeliveryNote()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="window.print()">พิมพ์ PDF</button>
                            </div>
                        </div>
                    </div>

                    <div class="inv-options-bar">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <label class="option-pill">
                                <input type="checkbox" id="chkCustomerCoil" onchange="if(currentDNData) loadDeliveryNote();">
                                <span>Reference to Customer Coil (ดึงรหัส Coil ต้นทางลูกค้าแทน Part No.)</span>
                            </label>
                        </div>
                        <div>
                            <button type="button" class="btn-modern btn-modern-excel" onclick="exportDNExcel()">Export Excel</button>
                        </div>
                    </div>
                </div>

                <div id="previewWrapper" class="preview-scroll-wrapper">
                    <div id="printArea" class="empty-state-box">
                        <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลเอกสาร Delivery Note</div>
                        <div style="font-size: 13.5px;">กรุณากรอกเลขที่ <b>Invoice No.</b> ด้านบน แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<script src="model/delivery_note_templates.js"></script>
<script>
let currentDNData = null;

document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); loadDeliveryNote(); }
});

async function loadDeliveryNote() {
    const code = document.getElementById('txtCode').value.trim().toUpperCase();
    if (!code) return alert('กรุณากรอกเลขที่ Invoice');

    const refCoil = document.getElementById('chkCustomerCoil').checked ? '1' : '0';
    const params = new URLSearchParams({
        code: code,
        ref_coil: refCoil
    });

    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = '<div class="empty-state-box">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_delivery_note.php?${params.toString()}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            wrapper.innerHTML = `<div class="empty-state-box"><span style="color:#dc2626;">${data.message}</span></div>`;
            return;
        }

        currentDNData = data;
        renderSelectedDeliveryNote();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function renderSelectedDeliveryNote() {
    if (!currentDNData) return;
    const formCode = document.getElementById('cmbTemplate').value;
    const wrapper = document.getElementById('previewWrapper');
    wrapper.innerHTML = renderDeliveryNotePages(currentDNData, formCode);
}

function exportDNExcel() {
    if (!currentDNData) return alert('กรุณาดึงข้อมูลก่อน Export');
    const ws = XLSX.utils.json_to_sheet(currentDNData.items);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "DeliveryNote");
    XLSX.writeFile(wb, `DN_${currentDNData.header.invoice_no}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>