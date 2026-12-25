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
    <title>Meyer Aluminium - Mill Certificate Generator</title>
    <?php include 'include/header.php'; ?>
    <link href="assets-graph/styles.css" rel="stylesheet" />
    <!-- เรียกใช้ CSS จัดหน้ากระดาษ A4 -->
    <link href="model/print_a4.css" rel="stylesheet" />
    <!-- Library Export Excel -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <style>
        body { 
            font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif; 
            background-color: #f1f5f9; 
            color: #1e293b; 
        }

        /* การ์ดควบคุมหลัก */
        .mc-control-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            margin-bottom: 24px;
            overflow: hidden;
        }

        /* แถบหัวข้อด้านบนของการ์ด */
        .mc-card-header {
            background: linear-gradient(to right, #f8fafc, #ffffff);
            padding: 14px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .mc-card-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
        }
        .mc-card-badge {
            font-size: 11.5px;
            font-weight: 600;
            color: #2563eb;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 3px 10px;
            border-radius: 20px;
        }

        /* พื้นที่ฟอร์มด้านใน */
        .mc-card-body {
            padding: 20px 24px;
        }

        .form-label-modern {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        /* ช่อง Input และ Select */
        .form-control-modern {
            width: 100%;
            height: 40px;
            padding: 6px 12px;
            font-size: 13.5px;
            font-weight: 600;
            color: #0f172a;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            background-color: #f8fafc;
            transition: all 0.2s ease;
        }
        .form-control-modern:hover {
            border-color: #94a3b8;
            background-color: #ffffff;
        }
        .form-control-modern:focus {
            border-color: #2563eb;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            outline: none;
        }

        /* เน้นช่องกรอกเลข Invoice ให้เด่น */
        .input-highlight {
            border-color: #93c5fd;
            background-color: #eff6ff;
            color: #1e3a8a;
            font-size: 14px;
        }

        /* ปุ่มกดต่างๆ */
        .btn-modern {
            height: 40px;
            padding: 0 16px;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-modern:active {
            transform: translateY(1px);
        }

        .btn-modern-primary {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            box-shadow: 0 2px 4px rgba(37, 99, 235, 0.25);
        }
        .btn-modern-primary:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            box-shadow: 0 4px 8px rgba(37, 99, 235, 0.35);
        }

        .btn-modern-success {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #ffffff;
            box-shadow: 0 2px 4px rgba(5, 150, 105, 0.25);
        }
        .btn-modern-success:hover {
            background: linear-gradient(135deg, #047857 0%, #065f46 100%);
            box-shadow: 0 4px 8px rgba(5, 150, 105, 0.35);
        }

        .btn-modern-excel {
            height: 36px;
            padding: 0 14px;
            font-size: 12.5px;
            background-color: #ffffff;
            color: #15803d;
            border: 1.5px solid #bbf7d0;
        }
        .btn-modern-excel:hover {
            background-color: #f0fdf4;
            border-color: #4ade80;
        }

        /* แถบตัวเลือกด้านล่าง (Footer Bar ของการ์ด) */
        .mc-options-bar {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 12px 24px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .option-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            margin: 0;
            transition: all 0.15s ease;
        }
        .option-pill:hover {
            border-color: #94a3b8;
            background: #f1f5f9;
        }
        .option-pill input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #2563eb;
            cursor: pointer;
            margin: 0;
        }

        .select-standard-inline {
            height: 34px;
            padding: 2px 10px;
            font-size: 12.5px;
            font-weight: 600;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background-color: #ffffff;
        }

        /* กรอบเลื่อนแนวนอนบนหน้าจอ */
        .preview-scroll-wrapper {
            width: 100%;
            overflow-x: auto;
            padding-bottom: 20px;
        }

        /* กล่องว่างตอนยังไม่ค้นหาข้อมูล */
        .empty-state-box {
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 14px;
            text-align: center;
            color: #64748b;
            padding: 80px 20px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
<div class="wrapper">
    <?php $menu = 'f_data'; ?>
    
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
                
                <!-- กล่องค้นหาและตัวเลือก -->
                <div class="mc-control-card no-print">
                    <div class="mc-card-header">
                        <h4 class="mc-card-title">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                            ตั้งค่าและออกใบรับรองคุณภาพ (Mill Certificate)
                        </h4>
                        <span class="mc-card-badge">A4 Landscape Format</span>
                    </div>

                    <div class="mc-card-body">
                        <div class="row">
                            <!-- ช่องค้นหารวม Invoice / Pre-Pack / Special Invoice (HAITI) -->
                            <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    Invoice / Pre-Pack / Special Inv.
                                </label>
                                <div style="position: relative;">
                                    <input type="text" id="txtCode" class="form-control-modern input-highlight" style="text-transform: uppercase;" placeholder="เช่น MAT-E-250257">
                                    <input type="hidden" id="txtSpecialInvoice" value="">
                                </div>
                                <div id="haitiBadgeArea" style="display:none; margin-top: 6px;">
                                    <span style="display:inline-flex; align-items:center; gap:6px; background:#fef3c7; color:#92400e; border:1px solid #f59e0b; padding:3px 9px; border-radius:6px; font-size:11.5px; font-weight:600;">
                                        <span>HAITI Special Inv: <b id="lblSpecialInv">-</b></span>
                                        <a href="javascript:void(0)" onclick="promptHaitiSpecialInvoice()" style="color:#b45309; text-decoration:underline; margin-left:4px;">แก้ไข</a>
                                    </span>
                                </div>
                            </div>

                            <!-- รูปแบบฟอร์ม (Template) -->
                            <div class="col-md-4 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">รูปแบบฟอร์ม (Template)</label>
                                <select id="cmbTemplate" class="form-control-modern" onchange="toggleOptions()">
                                    <option value="FORM1">MCTFFORM1 (1 แถวมาตรฐาน)</option>
                                    <option value="FORM2" selected>MCTFFORM2 (3 แถว MAX/MIN/ACTUAL)</option>
                                    <option value="FORM2A">MCTFFORM2A (3 แถว + ธาตุ Pb)</option>
                                    <option value="FORM3">MCTFFORM3 (4 แถว + ธาตุรอง 2 ชั้น)</option>
                                    <option value="FORM4">MCTFFORM4 (Standard)</option>
                                    <option value="FORM4A">MCTFFORM4A (Canada)</option>
                                </select>
                            </div>

                            <!-- หัวข้อเอกสาร (Form Name) -->
                            <div class="col-md-3 col-sm-6" style="margin-bottom: 10px;">
                                <label class="form-label-modern">หัวข้อเอกสาร (Form Name)</label>
                                <select id="cmbFormTitle" class="form-control-modern">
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

                            <!-- ปุ่มดำเนินการ -->
                            <div class="col-md-2 col-sm-6" style="padding-top: 23px; display: flex; gap: 8px;">
                                <button type="button" class="btn-modern btn-modern-primary" style="flex:1;" onclick="resetAndLoad()">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                    ดึงข้อมูล
                                </button>
                                <button type="button" class="btn-modern btn-modern-success" style="flex:1;" onclick="printCertificate()">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                    พิมพ์ PDF
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mc-options-bar">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                            <label class="option-pill">
                                <input type="checkbox" id="chkMaxMin">
                                <span>Show Max-Min Thickness</span>
                            </label>

                            <div class="option-pill" style="padding-right: 6px;">
                                <label style="margin:0; display:flex; align-items:center; gap:7px; cursor:pointer;">
                                    <input type="checkbox" id="chkStandard" checked onchange="renderSelectedTemplate()">
                                    <span>Standard :</span>
                                </label>
                                <select id="cmbStandard" class="select-standard-inline" onchange="renderSelectedTemplate()">
                                    <option value="ALUMINIUM ASSOCIATION">ALUMINIUM ASSOCIATION</option>
                                    <option value="ASTM B209">ASTM B209</option>
                                    <option value="ASTM B209-14">ASTM B209-14</option>
                                </select>
                            </div>

                            <div class="option-pill" style="padding-right: 6px;">
                                <span>Unit :</span>
                                <select id="cmbUnit" class="select-standard-inline" onchange="renderSelectedTemplate()">
                                    <option value="MPa">MPa</option>
                                    <option value="KSI" selected>KSI</option>
                                </select>
                            </div>

                            <div class="option-pill" style="padding-right: 6px;">
                                <span>Country Smelt :</span>
                                <select id="cmbCountrySmelt" class="select-standard-inline" onchange="renderSelectedTemplate()">
                                    <option value="0">No Country</option>
                                    <option value="1">Yes Country Smelt</option>
                                </select>
                            </div>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <button type="button" class="btn-modern btn-modern-excel" onclick="exportExcel('DATA')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                Export Data (Excel)
                            </button>
                            <button type="button" class="btn-modern btn-modern-excel" onclick="exportExcel('MAB')">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                Export MAB (Excel)
                            </button>
                        </div>
                    </div>
                

                <!-- พื้นที่แสดงตัวอย่างเอกสาร A4 -->
                <div class="preview-scroll-wrapper">
                    <div id="printArea" class="sheet-container">
                        <div class="empty-state-box">
                            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin-bottom: 12px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            <div style="font-size: 16px; font-weight: 600; color: #475569; margin-bottom: 4px;">ยังไม่มีข้อมูลเอกสารที่แสดง</div>
                            <div style="font-size: 13.5px;">กรุณากรอกเลขที่ <b>Invoice</b> หรือ <b>Pre-Pack No.</b> ด้านบน แล้วกดปุ่ม <b>"ดึงข้อมูล"</b></div>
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

// กด Enter ในช่อง txtCode ให้ล้างค่า Special Invoice เก่าแล้วดึงข้อมูลทันที
document.getElementById('txtCode').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        resetAndLoad();
    }
});

function toggleOptions() {
    const tpl = document.getElementById('cmbTemplate').value;
    if (tpl === 'FORM4' || tpl === 'FORM4A') {
        document.getElementById('cmbStandard').value = 'ASTM B209';
        document.getElementById('cmbFormTitle').value = 'MILL TEST CERTIFICATE';
    }
    if (tpl === 'FORM4A') {
        document.getElementById('cmbCountrySmelt').value = '1';
    }
    renderSelectedTemplate();
}

function resetAndLoad() {
    document.getElementById('txtSpecialInvoice').value = '';
    document.getElementById('haitiBadgeArea').style.display = 'none';
    window._askedHaitiForCode = null;
    loadCertificate();
}

function promptHaitiSpecialInvoice() {
    const currentSp = document.getElementById('txtSpecialInvoice').value;
    const sp = prompt('ลูกค้ารายนี้คือ HAITI\nกรุณาระบุเลข Special Invoice No. (ห้ามขึ้นต้นด้วย MAT-...):', currentSp);
    if (sp !== null) {
        const cleanSp = sp.trim().toUpperCase();
        const invalidPrefixes = ["MAT-Z-", "MAT-E-", "MAT-C-", "MAT-S-", "MAT-H-", "MAT-N-", "MAT-T-", "MAT-PP"];
        if (invalidPrefixes.some(p => cleanSp.startsWith(p))) {
            alert('Special Invoice No. ไม่ถูกต้อง (ห้ามขึ้นต้นด้วยรหัสเอกสารภายใน MAT-...)');
            return promptHaitiSpecialInvoice();
        }
        document.getElementById('txtSpecialInvoice').value = cleanSp;
        loadCertificate();
    }
}

async function loadCertificate() {
    const code = document.getElementById('txtCode').value.trim().toUpperCase();
    if (!code) return alert('กรุณากรอกเลขที่เอกสาร');

    const specialInv = document.getElementById('txtSpecialInvoice').value.trim().toUpperCase();

    const params = new URLSearchParams({
        code: code,
        special_invoice: specialInv,
        form_title: document.getElementById('cmbFormTitle').value,
        show_max_min: document.getElementById('chkMaxMin').checked ? 1 : 0,
        show_standard: document.getElementById('chkStandard').checked ? 1 : 0,
        standard_name: document.getElementById('cmbStandard').value
    });

    document.getElementById('printArea').innerHTML = '<div style="text-align:center; padding: 60px 0;">กำลังโหลดข้อมูลจากฐานข้อมูล...</div>';

    try {
        const res = await fetch(`model/get_mill_cert.php?${params.toString()}`);
        const data = await res.json();

        // กรณีผู้ใช้พิมพ์เลข Special Invoice เข้ามาตรงๆ แต่ระบบต้องใช้เลข MAT-... อ้างอิง
        if (data.status === 'require_internal_code') {
            const internalCode = prompt(`ตรวจพบเลข Special Invoice: ${data.special_invoice}\nกรุณาระบุเลขที่ Invoice ภายใน (เช่น MAT-E-xxxxxx) เพื่อดึงข้อมูล:`);
            if (internalCode && internalCode.trim() !== '') {
                document.getElementById('txtCode').value = internalCode.trim().toUpperCase();
                document.getElementById('txtSpecialInvoice').value = data.special_invoice;
                return loadCertificate();
            } else {
                document.getElementById('printArea').innerHTML = `<div style="text-align:center; color:#dc2626; padding: 60px 0;">ยกเลิกการดึงข้อมูล</div>`;
                return;
            }
        }

        if (data.status !== 'success') {
            alert(data.message);
            document.getElementById('printArea').innerHTML = `<div style="text-align:center; color:#dc2626; padding: 60px 0;">${data.message}</div>`;
            return;
        }

        currentCertData = data;

        // ตรวจสอบเงื่อนไขลูกค้า HAITI อัตโนมัติ
        if (data.header.customer_id === 'HAITI') {
            const activeSp = data.header.special_invoice || specialInv;
            document.getElementById('haitiBadgeArea').style.display = 'block';
            document.getElementById('lblSpecialInv').innerText = activeSp || '(ใช้เลข Invoice ปกติ)';
            
            // ถ้ายังไม่ได้กรอก Special Invoice ให้เด้งถามอัตโนมัติครั้งแรก
            if (activeSp === '' && window._askedHaitiForCode !== code) {
                window._askedHaitiForCode = code;
                setTimeout(() => promptHaitiSpecialInvoice(), 150);
            }
        } else {
            document.getElementById('haitiBadgeArea').style.display = 'none';
            window._askedHaitiForCode = null;
        }

        renderSelectedTemplate();
    } catch (err) {
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ API: ' + err.message);
    }
}

function renderSelectedTemplate() {
    if (!currentCertData) return;

    const tpl = document.getElementById('cmbTemplate').value;
    const area = document.getElementById('printArea');
    const useKSI = (document.getElementById('cmbUnit').value === 'KSI');
    const showCountrySmelt = (document.getElementById('cmbCountrySmelt').value === '1');
    const showStandard = document.getElementById('chkStandard').checked ? 1 : 0;
    const standardName = document.getElementById('cmbStandard').value;

    // อัปเดตค่า Standard และ Form Title ในข้อมูลที่กำลังแสดงอยู่ทันที
    currentCertData.header.show_standard = showStandard;
    currentCertData.header.standard_name = standardName;
    currentCertData.header.form_title = document.getElementById('cmbFormTitle').value;

    switch (tpl) {
        case 'FORM1':  area.innerHTML = renderTemplateForm1(currentCertData, useKSI, showCountrySmelt); break;
        case 'FORM2':  area.innerHTML = renderTemplateForm2(currentCertData, false, useKSI, showCountrySmelt); break;
        case 'FORM2A': area.innerHTML = renderTemplateForm2(currentCertData, true, useKSI, showCountrySmelt); break;
        case 'FORM3':  area.innerHTML = renderTemplateForm3(currentCertData, useKSI, showCountrySmelt); break;
        case 'FORM4':  area.innerHTML = renderTemplateForm4(currentCertData, useKSI, showCountrySmelt); break;
        case 'FORM4A': area.innerHTML = renderTemplateForm4A(currentCertData, useKSI, showCountrySmelt); break;
    }
}

document.getElementById('cmbFormTitle').addEventListener('change', renderSelectedTemplate);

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

function printCertificate() {
    if (!currentCertData) {
        alert('กรุณาดึงข้อมูลก่อนสั่งพิมพ์');
        return;
    }

    const printContent = document.getElementById('printArea').innerHTML;

    // ลบ iframe เก่าถ้ามีอยู่
    const oldFrame = document.getElementById('printIframe');
    if (oldFrame) oldFrame.remove();

    // สร้าง iframe แยกสำหรับการพิมพ์โดยเฉพาะ (ไม่โดน CSS ของธีมหลักกวน)
    const iframe = document.createElement('iframe');
    iframe.id = 'printIframe';
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`
        <!doctype html>
        <html lang="th">
        <head>
            <meta charset="UTF-8">
            <title>Mill Certificate - ${currentCertData.header.invoice_no}</title>
            <link href="model/print_a4.css?v=${Date.now()}" rel="stylesheet" />
            <style>
                @page { size: A4 landscape; margin: 5mm 6mm 5mm 6mm; }
                body { margin: 0; padding: 0; background: #fff; font-family: Arial, Helvetica, sans-serif; }
            </style>
        </head>
        <body>
            <div class="sheet-container">${printContent}</div>
        </body>
        </html>
    `);
    doc.close();

    // รอให้โหลด CSS เสร็จแล้วค่อยสั่งพิมพ์
    iframe.onload = function() {
        setTimeout(() => {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }, 250);
    };
}

</script>
</body>
<?php include 'include/footer.php'; ?>
</html>