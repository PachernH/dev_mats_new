<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';

// ป้องกันกรณีไม่มี Session เพื่อไม่ให้เกิด Undefined array key Warning
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func   = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func  = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';
?>

<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Meyer Aluminium - Mill Certificate Generator</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <!-- เรียกใช้ CSS จัดหน้ากระดาษ A4 -->
    <link href="model/print_a4.css" rel="stylesheet" />
    <!-- Library Export Excel -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f8fafc; color: #334155; }
        .filter-card {
            background: #ffffff; border-radius: 12px; padding: 20px 24px;
            border: 1px solid #e2e8f0; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .form-label-sm { font-size: 12.5px; font-weight: 700; color: #475569; margin-bottom: 4px; display: block; }
        .form-control-custom {
            width: 100%; height: 36px; padding: 4px 10px; font-size: 13.5px; font-weight: 600;
            color: #1e293b; border: 1px solid #cbd5e1; border-radius: 6px; background-color: #fff;
        }
        .form-control-custom:focus { border-color: #2563eb; outline: none; }
        .btn-mc {
            height: 36px; padding: 0 16px; font-size: 13px; font-weight: 700;
            border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        }
        .btn-mc-primary { background-color: #2563eb; color: #fff; }
        .btn-mc-primary:hover { background-color: #1d4ed8; }
        .btn-mc-success { background-color: #059669; color: #fff; }
        .btn-mc-success:hover { background-color: #047857; }
        .btn-mc-outline { background-color: #fff; color: #334155; border: 1px solid #cbd5e1; }
        .btn-mc-outline:hover { background-color: #f1f5f9; }

        /* กรอบเลื่อนแนวนอนบนหน้าจอ กรณีจอเล็กกว่ากระดาษ A4 */
        .preview-scroll-wrapper {
            width: 100%;
            overflow-x: auto;
            padding-bottom: 20px;
        }
    </style>
</head>

<body>
<div class="wrapper">
    <?php $menu = 'mats'; ?>
    
    <!-- เมนูด้านซ้าย (ซ่อนอัตโนมัติตอนสั่งพิมพ์) -->
    <div class="no-print">
        <?php include 'include/'.$folder_func.'/navigation.php'; ?>
    </div>

    <div class="main-panel">
        <!-- แถบด้านบน (ซ่อนอัตโนมัติตอนสั่งพิมพ์) -->
        <nav class="navbar navbar-default navbar-fixed no-print">
            <div class="container-fluid">
                <div class="navbar-header">
                    <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#navigation-example-2">
                        <span class="sr-only">Toggle navigation</span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </button>
                    <a class="navbar-brand" href="#">ระบบออกใบรับรองคุณภาพ (Mill Certificate)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <!-- พื้นที่ทำงานหลัก -->
        <div class="content">
            <div class="container-fluid">
                
                <!-- กล่องค้นหาและตัวเลือก (ซ่อนอัตโนมัติตอนสั่งพิมพ์) -->
                <div class="filter-card no-print">
                    <div class="row" style="margin-bottom: 12px;">
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label-sm">Invoice / Pre-Pack No.</label>
                            <input type="text" id="txtCode" class="form-control-custom" style="text-transform: uppercase;" placeholder="เช่น MAT-E-260220">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label-sm">รูปแบบฟอร์ม (Template)</label>
                            <select id="cmbTemplate" class="form-control-custom" onchange="toggleOptions()">
                                <option value="FORM1">MCTFFORM1 / PPMCFORM1 (1 แถวมาตรฐาน)</option>
                                <option value="FORM2" selected>MCTFFORM2 (3 แถว MAX/MIN/ACTUAL)</option>
                                <option value="FORM21">MCTFFORM21 (3 แถว + ธาตุ Pb)</option>
                                <option value="FORM3">MCTFFORM3 (4 แถว + ธาตุรอง 2 ชั้น)</option>
                                <option value="FORM4">MCTFFORM4 (ASTM B209 - MPa)</option>
                                <option value="FORM4_KSI">MCTFFORM4-1 (ASTM B209 - KSI)</option>
                                <option value="FORM4A">MCTFFORM4A (ASTM B209 + Country Smelt - MPa)</option>
                                <option value="FORM4A_KSI">MCTFFORM4A-1 (ASTM B209 + Country Smelt - KSI)</option>
                                <option value="FORM5">MCTFFORM5 (3 แถว + KSI + SCD/MD)</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label-sm">หัวข้อเอกสาร (Form Name)</label>
                            <select id="cmbFormTitle" class="form-control-custom">
                                <option>MILL CERTIFICATE</option>
                                <option>TEST CERTIFICATE</option>
                                <option>MILL TEST CERTIFICATE</option>
                                <option>MANUFACTURER 'S CERTIFICATE</option>
                                <option>RAW MATERIAL TEST CERTIFICATE</option>
                                <option>SELF INSPECTION CERTIFICATE</option>
                                <option>SELF INSPECTION REPORT</option>
                                <option>CHEMICAL PROPERTIES</option>
                                <option>MATERIAL CERTIFICATE (MILL TEST CERTIFICATE)</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label-sm">Special Invoice (HAITI)</label>
                            <input type="text" id="txtSpecialInvoice" class="form-control-custom" style="text-transform: uppercase;" placeholder="ระบุถ้ามี">
                        </div>
                        <div class="col-md-2 col-sm-12" style="padding-top: 22px; display: flex; gap: 6px;">
                            <button type="button" class="btn-mc btn-mc-primary" style="flex:1;" onclick="loadCertificate()">ดึงข้อมูล</button>
                            <button type="button" class="btn-mc btn-mc-success" style="flex:1;" onclick="window.print()">พิมพ์ PDF</button>
                        </div>
                    </div>

                    <div class="row" style="align-items: center; border-top: 1px solid #f1f5f9; padding-top: 12px;">
                        <div class="col-md-6 col-sm-12" style="display: flex; flex-wrap: wrap; align-items: center; gap: 15px;">
                            <label style="margin: 0; font-size: 13px; cursor: pointer;">
                                <input type="checkbox" id="chkMaxMin"> Show Max-Min Thickness
                            </label>
                            <label style="margin: 0; font-size: 13px; cursor: pointer;">
                                <input type="checkbox" id="chkStandard" checked> Show Standard:
                            </label>
                            <select id="cmbStandard" class="form-control-custom" style="width: 210px; height: 32px; font-size: 12.5px;">
                                <option value="ALUMINIUM ASSOCIATION">ALUMINIUM ASSOCIATION</option>
                                <option value="ASTM B209">ASTM B209</option>
                                <option value="ASTM B209-14">ASTM B209-14</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-sm-12 text-right">
                            <button type="button" class="btn-mc btn-mc-outline" onclick="exportExcel('DATA')">Export Data (Excel)</button>
                            <button type="button" class="btn-mc btn-mc-outline" onclick="exportExcel('MAB')">Export MAB (Excel)</button>
                        </div>
                    </div>
                </div>

                <!-- พื้นที่แสดงตัวอย่างเอกสาร A4 -->
                <div class="preview-scroll-wrapper">
                    <div id="printArea" class="sheet-container">
                        <div style="text-align: center; color: #94a3b8; padding: 60px 0; font-size: 15px;">
                            กรุณากรอกเลขที่ Invoice หรือ Pre-Pack No. แล้วกดปุ่ม <b>"ดึงข้อมูล"</b>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="no-print">
            <?php include 'include/content-footer.php'; ?>
        </div>
    </div>
</div>

<!-- เรียกใช้ Template JS -->
<script src="model/templates.js"></script>
<script>
let currentCertData = null;

// กด Enter ในช่อง txtCode ให้ดึงข้อมูลทันที
document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        loadCertificate();
    }
});

function toggleOptions() {
    const tpl = document.getElementById('cmbTemplate').value;
    if (tpl.startsWith('FORM4')) {
        document.getElementById('cmbStandard').value = 'ASTM B209-14';
        document.getElementById('cmbFormTitle').value = 'MILL TEST CERTIFICATE';
    }
}

async function loadCertificate() {
    const code = document.getElementById('txtCode').value.trim();
    if (!code) return alert('กรุณากรอกเลขที่เอกสาร');

    const params = new URLSearchParams({
        code: code,
        special_invoice: document.getElementById('txtSpecialInvoice').value.trim(),
        form_title: document.getElementById('cmbFormTitle').value,
        show_max_min: document.getElementById('chkMaxMin').checked ? 1 : 0,
        show_standard: document.getElementById('chkStandard').checked ? 1 : 0,
        standard_name: document.getElementById('cmbStandard').value
    });

    document.getElementById('printArea').innerHTML = '<div style="text-align:center; padding: 60px 0;">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_mill_cert.php?${params.toString()}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            document.getElementById('printArea').innerHTML = `<div style="text-align:center; color:#dc2626; padding: 60px 0;">${data.message}</div>`;
            return;
        }

        currentCertData = data;
        renderSelectedTemplate();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function renderSelectedTemplate() {
    if (!currentCertData) return;
    const tpl = document.getElementById('cmbTemplate').value;
    const area = document.getElementById('printArea');

    switch (tpl) {
        case 'FORM1':      area.innerHTML = renderTemplateForm1(currentCertData); break;
        case 'FORM2':      area.innerHTML = renderTemplateForm2(currentCertData, false); break;
        case 'FORM21':     area.innerHTML = renderTemplateForm2(currentCertData, true); break;
        case 'FORM3':      area.innerHTML = renderTemplateForm3(currentCertData); break;
        case 'FORM4':      area.innerHTML = renderTemplateForm4(currentCertData, false, false); break;
        case 'FORM4_KSI':  area.innerHTML = renderTemplateForm4(currentCertData, true, false); break;
        case 'FORM4A':     area.innerHTML = renderTemplateForm4(currentCertData, false, true); break;
        case 'FORM4A_KSI': area.innerHTML = renderTemplateForm4(currentCertData, true, true); break;
        case 'FORM5':      area.innerHTML = renderTemplateForm5(currentCertData); break;
    }
}

document.getElementById('cmbTemplate').addEventListener('change', renderSelectedTemplate);

function exportExcel(mode) {
    if (!currentCertData) return alert('กรุณาดึงข้อมูลก่อน Export');
    const rows = currentCertData.items.map(item => {
        if (mode === 'MAB') {
            return {
                INVOICE_NO: currentCertData.header.invoice_no,
                PRODUCT_NO: item.product_no,
                ALLOY: item.alloy,
                TEMPER: item.temper,
                THICKNESS: item.dimension.thickness,
                WIDTH: item.dimension.width,
                LENGTH: item.dimension.length,
                NET_WEIGHT: item.net_weight,
                UTS1_MPa: item.mechanical.uts_mpa,
                UTS2_MPa: item.mechanical.uts2_mpa,
                EARING1: item.mechanical.earing,
                EARING2: item.mechanical.earing2,
                ELONG1: item.mechanical.elong,
                ELONG2: item.mechanical.elong2,
                AL: item.chemical.actual.AL,
                FE: item.chemical.actual.FE,
                SI: item.chemical.actual.SI,
                MN: item.chemical.actual.MN,
                CU: item.chemical.actual.CU,
                MG: item.chemical.actual.MG,
                CR: item.chemical.actual.CR,
                PB: item.chemical.actual.PB
            };
        }
        return {
            PRODUCT_NO: item.product_no,
            COIL_NO: item.ref_coil_no,
            ALLOY: item.alloy,
            TEMPER: item.temper,
            THICKNESS: item.dimension.thickness,
            WIDTH: item.dimension.width,
            LENGTH: item.dimension.length,
            FE: item.chemical.actual.FE,
            SI: item.chemical.actual.SI,
            MN: item.chemical.actual.MN,
            MG: item.chemical.actual.MG,
            CU: item.chemical.actual.CU,
            TI: item.chemical.actual.TI,
            UTS1_KSI: item.mechanical.uts_ksi,
            ELONG1: item.mechanical.elong
        };
    });

    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "MillCert");
    XLSX.writeFile(wb, `${currentCertData.header.invoice_no}_${mode}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>