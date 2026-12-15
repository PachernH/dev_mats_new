<?php
// เริ่ม session ก่อน ANY output
session_start();
// ถ้าไม่มี Session หรือไม่ได้ Login ให้กลับไปหน้า index.php
if (!isset($_SESSION['ID'])) {
    header("Location: index.php");
    exit();
}

include 'function_mats.php';

// ดึงค่าและตรวจสอบข้อมูลนำเข้า (Sanitize & Validate)
$d = !isset($_GET['d']) ? date('Y-m-d') : htmlspecialchars($_GET['d'], ENT_QUOTES, 'UTF-8');
$bno = !isset($_GET['bno']) ? '' : htmlspecialchars(trim($_GET['bno']), ENT_QUOTES, 'UTF-8');

// ป้องกันกรณีไม่มี Session เพื่อไม่ให้เกิด Undefined array key Warning
$iduser_func = isset($_SESSION['ID']) ? htmlspecialchars($_SESSION['ID'], ENT_QUOTES, 'UTF-8') : '';
$folder_func = isset($_SESSION['FUNC']) ? htmlspecialchars($_SESSION['FUNC'], ENT_QUOTES, 'UTF-8') : '';
$line_func = isset($_SESSION['LINE']) ? htmlspecialchars($_SESSION['LINE'], ENT_QUOTES, 'UTF-8') : '';
$group_func = isset($_SESSION['GROUP']) ? htmlspecialchars($_SESSION['GROUP'], ENT_QUOTES, 'UTF-8') : '';

$all_buffer = RT_BufferCoil();
$all_working = RT_CoilWorking();
?>
<!doctype html>
<html lang="en">
<head>
    <title>Meyer Aluminium Thailand Co.,LTD.</title>
    <?php include 'include/header.php';?>
    
    <link href="assets-graph/styles.css" rel="stylesheet" />
    
    <script src="assets/js/tailwindcss.js"></script>

    <style>
        /* บังคับไม่ให้ตัว Dashboard ทะลุขอบ และปรับ Font ให้เข้ากับ Template */
        body {  font-family: 'Segoe UI', 'Tahoma', 'Sarabun', sans-serif;}
        .flow-card { @apply transition-all duration-200 hover:shadow-md hover:-translate-y-1; cursor: pointer; }
        /* ปรับแต่ง Scrollbar สำหรับส่วน Production ที่อาจจะยาวข้ามจอ */
        .custom-scrollbar::-webkit-scrollbar { height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        
        /* แก้ไข Navbar ของ Template ไม่ให้ทับซ้อนกับ Tailwind */
        .main-panel .content { padding: 15px 15px !important; }
        
        /* ทำให้ปุ่มที่คลิกได้มี cursor pointer */
        .clickable { cursor: pointer; transition: all 0.2s ease; }
        .clickable:hover { transform: translateY(-2px); box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
    </style>
</head>

<body>
<div class="wrapper">
<?php $menu = 'f_data';?>

<?php   
include 'include/'.$folder_func.'/navigation.php';
?>

<div class="main-panel">
        <nav class="navbar navbar-default navbar-fixed">
            <div class="container-fluid">
                <div class="navbar-header">
                    <a class="navbar-brand" style="font-weight:700; color:#1e293b; font-size:20px;" href="#"> ✏️ Form Module</a>
                </div>
                <?php include 'include/navbar.php';?>
            </div>
        </nav>

        <div class="content">    
            <div class="w-full mx-auto">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                    
                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                            TECHNICAL MODULE
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="mill_cert_report.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">MILL CERTIFICATE</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="remelt_production_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">PRODUCT REMELT REQUISITION</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                          SALE MODULE  
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>
                    
                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                          PLANNING MODULE 
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>
 
                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-4 space-y-4"></div> 
                                <div class="lg:col-span-4 space-y-4"></div>  
                                <div class="lg:col-span-4 space-y-4"></div>    

                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                           PRODUCTION MODULE
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                         WAREHOUSE MODULE  
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>
                    
                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                         SHIPPING MODULE 
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="Invoice_mats_report.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">INVOICE</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="delivery_note_mats_report.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">DELIVERY NOTE</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">PACKING LIST</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-4 space-y-4"></div> 
                                <div class="lg:col-span-4 space-y-4"></div>  
                                <div class="lg:col-span-4 space-y-4"></div>   

                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                          ACCOUNT MODULE
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>

                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                         ENGINEERING MODULE  
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                        </div>
                                    </div>
                                </div>
                    
                                <div class="lg:col-span-4 space-y-4">
                                    <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200 relative">
                                        <div class="absolute -top-3 left-4 bg-blue-600 text-white px-3 py-0.5 rounded-full text-[14px] font-bold uppercase tracking-wider">
                                          HR&ADMIN MODULE 
                                        </div>
                                        
                                        <div class="flex flex-col gap-3 mt-2">
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=sale" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>

                                            <div class="flex justify-center text-slate-300 py-1">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                                            </div>
                                            
                                            <a href="template_mats.php?func=<?php echo $folder_func; ?>&type=job" class="flow-card p-3 bg-blue-50 border border-blue-100 rounded-lg flex items-center gap-3 no-underline hover:no-underline">
                                                <div class="w-8 h-8 bg-blue-500 rounded flex items-center justify-center text-white shadow-sm"></div>
                                                <div>
                                                    <div class="text-bg font-bold text-blue-900">...</div>
                                                    <div class="text-[10px] text-blue-600 uppercase">Form</div>
                                                </div>
                                            </a>
 
                                        </div>
                                    </div>
                                </div>                                

                                <div class="flex justify-center text-slate-300 py-1">                                   
                                </div>

                            
                </div>
            </div>
        </div>
        <?php include 'include/content-footer.php';?>
</div>
</div>
</body>
<?php include 'include/footer.php';?>
</html>