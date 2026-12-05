<?php
header('Content-Type: application/json; charset=utf-8');
include("../dbcon_mats-new.php"); // ตรวจสอบ path ให้ตรงกับโครงสร้างโฟลเดอร์

$product_no = isset($_POST['product_no']) ? trim($_POST['product_no']) : '';

if (empty($product_no)) {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบรหัส Product No']);
    exit();
}

try {
    // 1. ดึงสเปกของ Product No จากตาราง CRSHPROD1
    $sqlProd = "SELECT TOP 1 
                    ALLOY, SURFACE_GRADE, METALLURGICAL_GRADE, 
                    THICKNESS, WIDTH, LENGTH, PRODUCT_ID, PRODUCT_MODEL
                FROM CRSHPROD1 
                WHERE PRODUCT_NO = :pno";
    $stmtProd = $conn->prepare($sqlProd);
    $stmtProd->execute([':pno' => $product_no]);
    $prod = $stmtProd->fetch(PDO::FETCH_ASSOC);

    if (!$prod) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลสเปกของสินค้านี้ในระบบ']);
        exit();
    }

    // 2. นำสเปกที่ได้ไปค้นหา Job Order ที่สถานะเป็น OP ในตาราง JOBORDER1
    $sqlJob = "SELECT 
                    JOB_ORDER, SALEORDER_NO, SALEORDER_ITEM, ALLOY, 
                    SURFACE_GRADE, METALLURGICAL_GRADE, THICKNESS, 
                    WIDTH, LENGTH, PRODUCT_ID, PRODUCT_MODEL, JOB_STATUS 
               FROM [MATS-NEW].dbo.JOBORDER1
               WHERE ALLOY = :alloy 
                 AND SURFACE_GRADE = :s_grade 
                 AND METALLURGICAL_GRADE = :m_grade 
                 AND ROUND(THICKNESS, 3) = ROUND(:thickness, 3)
                 AND ROUND(WIDTH, 3) = ROUND(:width, 3)
                 AND ROUND(LENGTH, 3) = ROUND(:length, 3)
                 AND PRODUCT_ID = :prod_id 
                 AND PRODUCT_MODEL = :prod_model 
                 AND JOB_STATUS = 'OP'
               ORDER BY JOB_ORDER DESC";

    $stmtJob = $conn->prepare($sqlJob);
    $stmtJob->execute([
        ':alloy'      => trim($prod['ALLOY'] ?? ''),
        ':s_grade'    => trim($prod['SURFACE_GRADE'] ?? ''),
        ':m_grade'    => trim($prod['METALLURGICAL_GRADE'] ?? ''),
        ':thickness'  => (float)($prod['THICKNESS'] ?? 0),
        ':width'      => (float)($prod['WIDTH'] ?? 0),
        ':length'     => (float)($prod['LENGTH'] ?? 0),
        ':prod_id'    => trim($prod['PRODUCT_ID'] ?? ''),
        ':prod_model' => trim($prod['PRODUCT_MODEL'] ?? '')
    ]);

    $jobs = $stmtJob->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'spec'   => $prod,
        'jobs'   => $jobs
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>