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

$is_authorized = ($position_func === 'MANAGER' || $department_func === 'IT' || $selection_func === 'SH' || $selection_func === 'FN') ;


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
    <title>Meyer Aluminium - Packing List Generator (Dot Matrix Pre-print)</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        :root {
            --offset-top: 0mm;
            --offset-left: 0mm;
        }
        body { font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; background-color: #f1f5f9; color: #1e293b; }
        .pk-control-card { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 24px; overflow: hidden; }
        .pk-card-header { background: linear-gradient(to right, #f8fafc, #fff); padding: 14px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .pk-card-title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px; }
        .pk-card-badge { font-size: 11.5px; font-weight: 600; color: #0369a1; background: #e0f2fe; border: 1px solid #7dd3fc; padding: 3px 10px; border-radius: 20px; }
        .pk-card-body { padding: 20px 24px; }
        .form-label-modern { font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; display: block; text-transform: uppercase; }
        .form-control-modern { width: 100%; height: 40px; padding: 6px 12px; font-size: 13.5px; font-weight: 600; color: #0f172a; border: 1.5px solid #cbd5e1; border-radius: 8px; background-color: #f8fafc; }
        .form-control-modern:focus { border-color: #2563eb; background-color: #fff; outline: none; box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }
        .input-highlight { border-color: #93c5fd; background-color: #eff6ff; color: #1e3a8a; font-size: 14px; }
        .btn-modern { height: 40px; padding: 0 16px; font-size: 13.5px; font-weight: 600; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 7px; }
        .btn-modern-primary { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #fff; }
        .btn-modern-success { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #fff; }
        .btn-modern-excel { height: 36px; padding: 0 14px; font-size: 12.5px; background: #fff; color: #15803d; border: 1.5px solid #bbf7d0; }
        .pk-options-bar { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 24px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
        .offset-group { display: inline-flex; align-items: center; gap: 8px; font-size: 12.5px; color: #334155; }
        .offset-input { width: 64px; height: 32px; padding: 2px 6px; font-size: 12.5px; border: 1px solid #cbd5e1; border-radius: 6px; text-align: right; }
        .preview-scroll-wrapper { width: 100%; overflow-x: auto; padding-bottom: 20px; display: flex; justify-content: center; }

        /* ขนาดกระดาษต่อเนื่อง 9.5 x 11 นิ้ว (พื้นที่พิมพ์จริง 210mm x 279.4mm) */
        .dot-preprint-sheet {
            width: 210mm;
            min-height: 279.4mm;
            background: #fff;
            padding: 0;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            box-sizing: border-box;
            color: #000;
            position: relative;
        }
        .empty-state-box { width: 100%; background: #fff; border: 2px dashed #cbd5e1; border-radius: 14px; text-align: center; color: #64748b; padding: 80px 20px; }

        @media print {
            @page {
                size: 210mm 279.4mm; /* พื้นที่พิมพ์จริง 21 cm x 11 inch */
                margin: 0mm;         /* ปิด margin เบราว์เซอร์ เพื่อให้คุมพิกัดเป็น mm ได้แม่นยำ */
            }
            html, body {
                width: 210mm;
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print, .sidebar, .navbar, .footer { display: none !important; }
            .main-panel, .content, .container-fluid {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                float: none !important;
            }
            .preview-scroll-wrapper { overflow: visible; padding: 0; display: block; }
            .dot-preprint-sheet {
                width: 210mm;
                min-height: auto;
                box-shadow: none;
                padding: 0;
                margin: 0;
                transform: translate(var(--offset-left), var(--offset-top));
            }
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
                    <a class="navbar-brand" href="#">ระบบออกใบรายการบรรจุหีบห่อ (Packing List - Dot Matrix)</a>
                </div>
                <?php include 'include/navbar.php'; ?>
            </div>
        </nav>

        <div class="content">
            <div class="container-fluid">
                <div class="pk-control-card no-print">
                    <div class="pk-card-header">
                        <h4 class="pk-card-title">ตั้งค่าและพิมพ์เอกสาร Packing List (กระดาษต่อเนื่อง Pre-print)</h4>
                        <span class="pk-card-badge">Dot Matrix 21 x 27.9 cm (Header 5.4 cm)</span>
                    </div>

                    <div class="pk-card-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern" id="lblSearchCode">Invoice No.</label>
                                <input type="text" id="txtCode" class="form-control-modern input-highlight" style="text-transform: uppercase;" placeholder="เช่น MAT-E-260276">
                                <input type="hidden" id="txtSpecialInvoice" value="">
                                <div id="haitiBadgeArea" style="display:none; margin-top: 6px;">
                                    <span style="display:inline-flex; align-items:center; gap:6px; background:#fef3c7; color:#92400e; border:1px solid #f59e0b; padding:3px 9px; border-radius:6px; font-size:11.5px; font-weight:600;">
                                        <span>HAITI Special Inv: <b id="lblSpecialInv">-</b></span>
                                        <a href="javascript:void(0)" onclick="promptHaitiSpecialInvoice()" style="color:#b45309; text-decoration:underline;">แก้ไข</a>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-5 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">รูปแบบฟอร์ม (Form Template)</label>
                                <select id="cmbTemplate" class="form-control-modern" onchange="onTemplateChange()">
                                    <option value="PKLTFORM1" selected>PKLTFORM1 - มาตรฐาน (ค้นหาตาม Invoice)</option>
                                    <option value="PKLTFORM2">PKLTFORM2 - มาตรฐาน (ค้นหาตาม Container)</option>
                                    <option value="PKLTFORM3">PKLTFORM3 - กลุ่มลูกค้า MAB (รวม Size + สรุปตู้)</option>
                                    <option value="PKLTFORM4">PKLTFORM4 - อ้างอิง Product Reference (MAB)</option>
                                    <option value="PKLTFORM5">PKLTFORM5 - กลุ่มลูกค้า MAB (รูปแบบที่ 3)</option>
                                    <option value="PKLTFORM6">PKLTFORM6 - แสดง Flatness Grade (FLT GD)</option>
                                    <option value="PKLTFORM7">PKLTFORM7 - แสดง Shipping Mark ใต้ L/C</option>
                                    <option value="PKLTFORM8">PKLTFORM8 - เฉพาะ POMAL (Ship To + Seal No.)</option>
                                    <option value="PKLTFORM9">PKLTFORM9 - เฉพาะ POMAL-MAB (Ship To)</option>
                                    <option value="PKLTFORM10">PKLTFORM10 - มาตรฐาน (รูปแบบที่ 8)</option>
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-12" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="resetAndLoad()">ดึงข้อมูล</button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="window.print()">พิมพ์ Dot Matrix</button>
                            </div>
                        </div>
                    </div>

                    <div class="pk-options-bar">
                        <div style="font-size: 12.5px; color: #475569;" id="formModeHint">
                            โหมดดึงข้อมูล: <b>INVOICE</b> (แสดงรายละเอียดแยกตาม Invoice Item และ Subtotal)
                        </div>
                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:14px;">
                            <div class="offset-group" id="netPieceOptionWrap" style="display:inline-flex;">
                                <label style="margin:0; cursor:pointer; color:#0f172a; font-weight:600;">
                                    <input type="checkbox" id="chkShowNetPiece" checked onchange="renderSelectedPackingList()"> แสดงคอลัมน์ NET PIECE
                                </label>
                            </div>
                            <div class="offset-group">
                                <label style="margin:0; cursor:pointer;">
                                    <input type="checkbox" id="chkPreprintGuide" checked onchange="renderSelectedPackingList()"> แสดงพื้นที่โลโก้ MAT (เฉพาะบนจอ)
                                </label>
                            </div>
                            <div class="offset-group">
                                <span>ขยับบน/ล่าง(mm):</span>
                                <input type="number" id="numOffsetTop" class="offset-input" value="0" step="1" onchange="applyPrintOffset()">
                                <span>ซ้าย/ขวา(mm):</span>
                                <input type="number" id="numOffsetLeft" class="offset-input" value="0" step="1" onchange="applyPrintOffset()">
                            </div>
                            <button type="button" class="btn-modern btn-modern-excel" onclick="exportPackingListExcel()">Export Excel</button>
                        </div>
                    </div>
                </div>

                <div class="preview-scroll-wrapper">
                    <div id="printArea" class="empty-state-box">
                        <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลเอกสาร Packing List</div>
                        <div style="font-size: 13.5px;">กรุณากรอกเลขที่เอกสารด้านบน แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="no-print"><?php include 'include/content-footer.php'; ?></div>
    </div>
</div>

<script src="model/packing_list_templates.js"></script>
<script>
let currentPackingData = null;

document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); resetAndLoad(); }
});

function applyPrintOffset() {
    const topMm = parseFloat(document.getElementById('numOffsetTop').value) || 0;
    const leftMm = parseFloat(document.getElementById('numOffsetLeft').value) || 0;
    document.documentElement.style.setProperty('--offset-top', `${topMm}mm`);
    document.documentElement.style.setProperty('--offset-left', `${leftMm}mm`);
}

function onTemplateChange() {
    const tpl = document.getElementById('cmbTemplate').value;
    const lblCode = document.getElementById('lblSearchCode');
    const txtCode = document.getElementById('txtCode');
    const hint = document.getElementById('formModeHint');
    const netPieceWrap = document.getElementById('netPieceOptionWrap');

    // แสดงตัวเลือกซ่อน/แสดง NET PIECE เฉพาะ PKLTFORM1
    if (netPieceWrap) {
        netPieceWrap.style.display = (tpl === 'PKLTFORM1') ? 'inline-flex' : 'none';
    }

    if (tpl === 'PKLTFORM2') {
        lblCode.innerText = 'Container No.';
        txtCode.placeholder = 'เช่น TGHU1234567';
        hint.innerHTML = 'โหมดดึงข้อมูล: <b>CONTAINER</b> (ดึงรายการสินค้าทั้งหมดในตู้คอนเทนเนอร์)';
    } else {
        lblCode.innerText = 'Invoice No.';
        txtCode.placeholder = 'เช่น MAT-E-260276';
        const modeMap = {
            'PKLTFORM1': 'INVOICE (แสดงรายละเอียดแยกตาม Invoice Item และ Subtotal)',
            'PKLTFORM3': 'MAB (รวมคอลัมน์ Alloy/Temper, Size และสรุปยอดรายตู้)',
            'PKLTFORM4': 'REFERENCE (ดึงรหัส Product Reference จากฝ่ายผลิต)',
            'PKLTFORM5': 'MAB (รูปแบบที่ 3 สรุปยอดรายตู้ด้านล่าง)',
            'PKLTFORM6': 'MAB + FLT GD (เพิ่มคอลัมน์ Flatness Grade สำหรับงานแผ่น)',
            'PKLTFORM7': 'INVOICE + SHIPPING MARK (แสดง Shipping Mark ใต้ L/C)',
            'PKLTFORM8': 'POMAL (ใช้หัวข้อ SHIP TO และแสดง Container / Seal No.)',
            'PKLTFORM9': 'POMAL-MAB (ใช้หัวข้อ SHIP TO และสรุปยอดรายตู้)',
            'PKLTFORM10': 'INVOICE (รูปแบบที่ 8 แยกขนาด A/TP/TH/W/L)'
        };
        hint.innerHTML = `โหมดดึงข้อมูล: <b>${modeMap[tpl] || 'INVOICE'}</b>`;
    }

    if (currentPackingData && txtCode.value.trim() !== '') {
        loadPackingList();
    }
}

function resetAndLoad() {
    document.getElementById('txtSpecialInvoice').value = '';
    document.getElementById('haitiBadgeArea').style.display = 'none';
    window._askedHaitiForCode = null;
    loadPackingList();
}

function promptHaitiSpecialInvoice() {
    const currentSp = document.getElementById('txtSpecialInvoice').value;
    const sp = prompt('ลูกค้ารายนี้คือ HAITI\nกรุณาระบุเลข Special Invoice No. (ห้ามขึ้นต้นด้วย MAT-...):', currentSp);
    if (sp !== null) {
        const cleanSp = sp.trim().toUpperCase();
        const invalidPrefixes = ["MAT-Z-", "MAT-E-", "MAT-C-", "MAT-S-", "MAT-H-", "MAT-N-", "MAT-T-"];
        if (invalidPrefixes.some(p => cleanSp.startsWith(p))) {
            alert('Invoice No. ไม่ถูกต้อง');
            return promptHaitiSpecialInvoice();
        }
        document.getElementById('txtSpecialInvoice').value = cleanSp;
        loadPackingList();
    }
}

async function loadPackingList() {
    const code = document.getElementById('txtCode').value.trim().toUpperCase();
    const formCode = document.getElementById('cmbTemplate').value;
    if (!code) {
        return alert(formCode === 'PKLTFORM2' ? 'กรุณากรอกเลขที่ Container' : 'กรุณากรอกเลขที่ Invoice');
    }

    const params = new URLSearchParams({
        code: code,
        form_code: formCode,
        special_invoice: document.getElementById('txtSpecialInvoice').value.trim().toUpperCase()
    });

    document.getElementById('printArea').className = 'empty-state-box';
    document.getElementById('printArea').innerHTML = 'กำลังโหลดข้อมูลจากฐานข้อมูล...';

    try {
        const res = await fetch(`model/get_packing_list.php?${params.toString()}`);
        const data = await res.json();

        if (data.status !== 'success') {
            alert(data.message);
            document.getElementById('printArea').innerHTML = `<span style="color:#dc2626;">${data.message}</span>`;
            return;
        }

        currentPackingData = data;

        if (data.header.customer_id === 'HAITI' && ['PKLTFORM3', 'PKLTFORM4', 'PKLTFORM5', 'PKLTFORM6'].includes(formCode)) {
            const activeSp = data.header.special_invoice || document.getElementById('txtSpecialInvoice').value;
            document.getElementById('haitiBadgeArea').style.display = 'block';
            document.getElementById('lblSpecialInv').innerText = activeSp || '(ใช้เลข Invoice ปกติ)';
            if (activeSp === '' && window._askedHaitiForCode !== code) {
                window._askedHaitiForCode = code;
                setTimeout(() => promptHaitiSpecialInvoice(), 150);
            }
        } else {
            document.getElementById('haitiBadgeArea').style.display = 'none';
        }

        renderSelectedPackingList();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function renderSelectedPackingList() {
    if (!currentPackingData) return;
    const formCode = document.getElementById('cmbTemplate').value;
    const showGuide = document.getElementById('chkPreprintGuide')?.checked ?? true;
    const showNetPiece = (formCode === 'PKLTFORM1')
        ? (document.getElementById('chkShowNetPiece')?.checked ?? true)
        : true;

    const area = document.getElementById('printArea');
    area.className = 'dot-preprint-sheet';
    area.innerHTML = renderPackingListDocument(currentPackingData, formCode, {
        showPreprintGuide: showGuide,
        showNetPiece: showNetPiece
    });
}

function exportPackingListExcel() {
    if (!currentPackingData) return alert('กรุณาดึงข้อมูลก่อน Export');
    const ws = XLSX.utils.json_to_sheet(currentPackingData.items);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "PackingList");
    XLSX.writeFile(wb, `PKLT_${currentPackingData.header.invoice_no}.xlsx`);
}
</script>
</body>
<?php include 'include/footer.php'; ?>
</html>