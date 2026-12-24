<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../dbcon_mats-new.php';

$code = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณากรอกเลขที่ Job Order']);
    exit();
}

$str = function($val) {
    return $val === null ? '' : trim((string)$val);
};

$fmtDateShort = function($val) {
    if (!$val) return '';
    $clean = explode(' ', trim((string)$val))[0];
    $parts = explode('-', $clean);
    if (count($parts) === 3) {
        return $parts[1] . '/' . $parts[2] . '/' . $parts[0];
    }
    return $clean;
};

$fmtTime = function($val) {
    if (!$val) return '';
    $s = trim((string)$val);
    if (preg_match('/(\d{2}:\d{2}:\d{2})/', $s, $m)) {
        return $m[1];
    }
    return $s;
};

try {
    // 1. ดึงข้อมูลหัวเอกสาร JOBORDER1 LEFT JOIN CSTMORDR2
    $sqlHead = "
        SELECT 
            A.JOB_ORDER, A.SALEORDER_NO, A.SALEORDER_ITEM, A.MATERIAL_IN, A.SCHEDULE_DATE,
            A.PRODUCT_ID, A.PRODUCT_MODEL, A.AREA_SIZE, A.JOB_WORKPROCESS,
            A.ALLOY, A.TEMPER, A.PRODUCE_TEMPER1, A.PRODUCE_TEMPER2,
            A.GRADE, A.PRODUCE_GRADE1, A.PRODUCE_GRADE2,
            A.SURFACE_GRADE, A.METALLURGICAL_GRADE,
            A.THICKNESS, A.WIDTH, A.LENGTH, A.JOB_UOMDIMENSION,
            A.WEIGHT_PIECE, A.CUT_WIDTH, A.CUT_LENGTH, A.CUT_WEIGHTPIECE,
            A.JOB_MAXTOLERANCE, A.JOB_MINTOLERANCE, A.JOB_RELEASEWEIGHT, A.JOB_RELEASEPIECE,
            A.JOB_UOMWEIGHT, A.JOB_LABEL, A.JOB_REMARK,
            B.CSTMSPPL_ID, B.CTM2_PONO, B.CONFIRM_DATE, B.FULL_COIL,
            B.CTM2_MAXTOLERANCE, B.CTM2_MINTOLERANCE, B.CTM2_UOMDIMENSION,
            B.CTM2_UOMWEIGHT, B.CTM2_ORDERWEIGHT, B.CTM2_ORDERPIECE,
            C.CONSIGNEE_COMPANY AS CUSTOMER_NAME
        FROM JOBORDER1 AS A
        LEFT JOIN CSTMORDR2 AS B ON A.SALEORDER_NO = B.SALEORDER_NO AND A.SALEORDER_ITEM = B.SALEORDER_ITEM
        LEFT JOIN CSSPMSTR1 AS C ON B.CSTMSPPL_ID = C.CSTMSPPL_ID
        WHERE A.JOB_ORDER = :job_order
    ";

    $stmt = $conn->prepare($sqlHead);
    $stmt->execute([':job_order' => $code]);
    $hRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hRow) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูล Job Order : ' . $code]);
        exit();
    }

    $productIdRaw = $str($hRow['PRODUCT_ID']);
    $displayProductId = ($productIdRaw === 'NC') ? $str($hRow['PRODUCT_MODEL']) : $productIdRaw;

    // ตัดให้ตรงกับของเก่า เช่น MC11-324X289 -> MC11-324
    if (stripos($displayProductId, 'X') !== false) {
        $displayProductId = explode('X', strtoupper($displayProductId))[0];
    }

    $workProcess = $str($hRow['JOB_WORKPROCESS']);
    $printingBy = isset($_SESSION['ID']) ? strtoupper(trim((string)$_SESSION['ID'])) : '';

    $header = [
        'job_order'           => $str($hRow['JOB_ORDER']),
        'schedule_date'       => $fmtDateShort($hRow['SCHEDULE_DATE']),
        'material_in'         => $str($hRow['MATERIAL_IN']),
        'product_id'          => $displayProductId,
        'work_process'        => $workProcess,
        'job_alloy'           => $str($hRow['ALLOY']),
        'job_temper'          => $str($hRow['TEMPER']),
        'job_produce_temper1' => $str($hRow['PRODUCE_TEMPER1']),
        'job_produce_temper2' => $str($hRow['PRODUCE_TEMPER2']),
        'job_grade'           => $str($hRow['GRADE']),
        'job_produce_grade1'  => $str($hRow['PRODUCE_GRADE1']),
        'job_produce_grade2'  => $str($hRow['PRODUCE_GRADE2']),
        'job_surface_grade'   => $str($hRow['SURFACE_GRADE']),
        'job_metal_grade'     => $str($hRow['METALLURGICAL_GRADE']),
        'job_thickness'       => (float)($hRow['THICKNESS'] ?? 0),
        'job_width'           => (float)($hRow['WIDTH'] ?? 0),
        'job_length'          => (float)($hRow['LENGTH'] ?? 0),
        'job_uom_dimension'   => $str($hRow['JOB_UOMDIMENSION']),
        'job_max_tolerance'   => (int)($hRow['JOB_MAXTOLERANCE'] ?? 0),
        'job_min_tolerance'   => (int)($hRow['JOB_MINTOLERANCE'] ?? 0),
        'job_release_piece'   => (float)($hRow['JOB_RELEASEPIECE'] ?? 0),
        'job_release_weight'  => (float)($hRow['JOB_RELEASEWEIGHT'] ?? 0),
        'job_uom_weight'      => $str($hRow['JOB_UOMWEIGHT']) ?: 'kg.',
        'weight_piece'        => (float)($hRow['WEIGHT_PIECE'] ?? 0),
        'cut_width'           => (float)($hRow['CUT_WIDTH'] ?? 0),
        'cut_length'          => (float)($hRow['CUT_LENGTH'] ?? 0),
        'cut_weight_piece'    => (float)($hRow['CUT_WEIGHTPIECE'] ?? 0),
        'job_label'           => (int)($hRow['JOB_LABEL'] ?? 0),
        'job_remark'          => $str($hRow['JOB_REMARK']),
        'saleorder_no'        => $str($hRow['SALEORDER_NO']),
        'saleorder_item'      => $str($hRow['SALEORDER_ITEM']),
        'confirm_date'        => $fmtDateShort($hRow['CONFIRM_DATE']),
        'customer_id'         => $str($hRow['CSTMSPPL_ID']),
        'customer_name'       => $str($hRow['CUSTOMER_NAME']),
        'full_coil'           => $str($hRow['FULL_COIL']),
        'po_no'               => $str($hRow['CTM2_PONO']),
        'ctm2_max_tolerance'  => (int)($hRow['CTM2_MAXTOLERANCE'] ?? 0),
        'ctm2_min_tolerance'  => (int)($hRow['CTM2_MINTOLERANCE'] ?? 0),
        'ctm2_order_piece'    => (float)($hRow['CTM2_ORDERPIECE'] ?? 0),
        'ctm2_order_weight'   => (float)($hRow['CTM2_ORDERWEIGHT'] ?? 0),
        'ctm2_uom_dimension'  => $str($hRow['CTM2_UOMDIMENSION']) ?: 'mm.',
        'ctm2_uom_weight'     => $str($hRow['CTM2_UOMWEIGHT']) ?: 'kg.',
        'printing_by'         => $printingBy,
    ];

    $items = [];

    // 2. ดึงรายการวัตถุดิบและผลการผลิตตาม PRODUCT_ID
    if (in_array($productIdRaw, ['SH', 'CC', 'WR', 'NC'], true)) {
        $sqlProd = "
            SELECT 
                A.PRODUCT_NO, A.COIL_NO, A.CRSH_STARTDATE, A.CRSH_STARTTIME, A.CRSH_ENDTIME,
                A.CRSH_PRODUCEWEIGHT, A.CRSH_BOTTOMWEIGHT, A.CRSH_TOPWEIGHT, A.CRSH_OPERATOR1,
                B.ALLOY, B.TEMPER, B.THICKNESS, B.WIDTH, B.GRADE,
                B.COIL_ACTUALWEIGHT, B.COIL_PRODUCEWEIGHT, B.COIL_SCRAPWEIGHT, B.COIL_BALANCEWEIGHT, B.TOTAL_PASS
            FROM CRSHPROD1 A
            LEFT JOIN COILPROD1 B ON A.COIL_NO = B.COIL_NO
            WHERE A.JOB_ORDER = :job_order
            ORDER BY A.PRODUCT_NO ASC
        ";
        $st2 = $conn->prepare($sqlProd);
        $st2->execute([':job_order' => $code]);
        $rows2 = $st2->fetchAll(PDO::FETCH_ASSOC);

        if ($rows2 && count($rows2) > 0) {
            foreach ($rows2 as $r) {
                $spec = $str($r['ALLOY']) . ' - ' . $str($r['TEMPER']) . ' '
                      . number_format((float)($r['THICKNESS'] ?? 0), 2, '.', '') . ' x '
                      . number_format((float)($r['WIDTH'] ?? 0), 3, '.', '') . ' '
                      . $str($r['GRADE']);
                $items[] = [
                    'coil_reference'     => $str($r['COIL_NO']),
                    'specification'      => $spec,
                    'coil_actual_weight' => (float)($r['COIL_ACTUALWEIGHT'] ?? 0),
                    'coil_produce_weight'=> (float)($r['COIL_PRODUCEWEIGHT'] ?? 0),
                    'coil_scrap_weight'  => (float)($r['COIL_SCRAPWEIGHT'] ?? 0),
                    'coil_balance_weight'=> (float)($r['COIL_BALANCEWEIGHT'] ?? 0),
                    'total_pass'         => (int)($r['TOTAL_PASS'] ?? 0),
                    'product_no'         => $str($r['PRODUCT_NO']),
                    'coil_no'            => $str($r['COIL_NO']),
                    'produce_date'       => $fmtDateShort($r['CRSH_STARTDATE']),
                    'start_time'         => $fmtTime($r['CRSH_STARTTIME']),
                    'end_time'           => $fmtTime($r['CRSH_ENDTIME']),
                    'produce_weight'     => (float)($r['CRSH_PRODUCEWEIGHT'] ?? 0),
                    'top_weight'         => (float)($r['CRSH_TOPWEIGHT'] ?? 0),
                    'bottom_weight'      => (float)($r['CRSH_BOTTOMWEIGHT'] ?? 0),
                    'operator'           => $str($r['CRSH_OPERATOR1']),
                ];
            }
        } else {
            // กรณีไม่พบใน CRSHPROD1 ให้ดึงจาก COILRSRV1
            $sqlRsrv = "
                SELECT 
                    A.COIL_NO, B.ALLOY, B.TEMPER, B.GRADE, B.THICKNESS, B.WIDTH,
                    B.COIL_ACTUALWEIGHT, B.COIL_PRODUCEWEIGHT, B.COIL_SCRAPWEIGHT, B.COIL_BALANCEWEIGHT
                FROM COILRSRV1 A
                INNER JOIN COILPROD1 B ON A.COIL_NO = B.COIL_NO
                WHERE A.JOB_ORDER = :job_order
                ORDER BY A.COIL_NO ASC
            ";
            $stR = $conn->prepare($sqlRsrv);
            $stR->execute([':job_order' => $code]);
            $rowsR = $stR->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rowsR as $r) {
                $spec = $str($r['ALLOY']) . ' - ' . $str($r['TEMPER']) . ' '
                      . number_format((float)($r['THICKNESS'] ?? 0), 3, '.', '') . ' x '
                      . number_format((float)($r['WIDTH'] ?? 0), 3, '.', '') . ' '
                      . $str($r['GRADE']);
                $items[] = [
                    'coil_reference'     => $str($r['COIL_NO']),
                    'specification'      => $spec,
                    'coil_actual_weight' => (float)($r['COIL_ACTUALWEIGHT'] ?? 0),
                    'coil_produce_weight'=> (float)($r['COIL_PRODUCEWEIGHT'] ?? 0),
                    'coil_scrap_weight'  => (float)($r['COIL_SCRAPWEIGHT'] ?? 0),
                    'coil_balance_weight'=> (float)($r['COIL_BALANCEWEIGHT'] ?? 0),
                    'total_pass'         => 0,
                    'product_no'         => '',
                    'coil_no'            => '',
                    'produce_date'       => '',
                    'start_time'         => '',
                    'end_time'           => '',
                    'produce_weight'     => 0,
                    'top_weight'         => 0,
                    'bottom_weight'      => 0,
                    'operator'           => '',
                ];
            }
        }
    } elseif ($productIdRaw === 'CO') {
        $wpPrefix = substr($workProcess, 0, 6);
        if ($wpPrefix === 'PK>ST' || strpos($wpPrefix, 'PK>ST') === 0) {
            $sqlCoil = "SELECT * FROM COILPROD1 WHERE JOB_ORDER = :job_order ORDER BY COIL_NO ASC";
            $stC = $conn->prepare($sqlCoil);
            $stC->execute([':job_order' => $code]);
            $rowsC = $stC->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rowsC as $r) {
                $spec = $str($r['ALLOY']) . ' - ' . $str($r['TEMPER']) . ' '
                      . number_format((float)($r['THICKNESS'] ?? 0), 3, '.', '') . ' x '
                      . number_format((float)($r['WIDTH'] ?? 0), 3, '.', '') . ' '
                      . $str($r['GRADE']);
                $items[] = [
                    'coil_reference'     => $str($r['COIL_NO']),
                    'specification'      => $spec,
                    'coil_actual_weight' => (float)($r['COIL_ACTUALWEIGHT'] ?? 0),
                    'coil_produce_weight'=> (float)($r['COIL_PRODUCEWEIGHT'] ?? 0),
                    'coil_scrap_weight'  => (float)($r['COIL_SCRAPWEIGHT'] ?? 0),
                    'coil_balance_weight'=> (float)($r['COIL_BALANCEWEIGHT'] ?? 0),
                    'total_pass'         => (int)($r['TOTAL_PASS'] ?? 0),
                    'product_no'         => $str($r['COIL_NO']),
                    'coil_no'            => '-',
                    'produce_date'       => $fmtDateShort($r['COIL_ENDDATE'] ?? ''),
                    'start_time'         => $fmtTime($r['COIL_STARTTIME'] ?? ''),
                    'end_time'           => $fmtTime($r['COIL_ENDTIME'] ?? ''),
                    'produce_weight'     => (float)($r['COIL_PRODUCEWEIGHT'] ?? 0),
                    'top_weight'         => (float)($r['COIL_TOPWEIGHT'] ?? 0),
                    'bottom_weight'      => (float)($r['COIL_BOTTOMWEIGHT'] ?? 0),
                    'operator'           => $str($r['COIL_OPERATOR1'] ?? ''),
                ];
            }
        } elseif ($wpPrefix === 'CS>IS>' || $wpPrefix === 'RC>IS>') {
            $sqlCoil = "SELECT * FROM COILPROD1 WHERE JOB_PROCESS = :job_order ORDER BY COIL_NO ASC";
            $stC = $conn->prepare($sqlCoil);
            $stC->execute([':job_order' => $code]);
            $rowsC = $stC->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rowsC as $r) {
                $coilRef = $str($r['COIL_NO']);
                $spec = $str($r['ALLOY']) . ' - ' . $str($r['TEMPER']) . ' '
                      . number_format((float)($r['THICKNESS'] ?? 0), 2, '.', '') . ' x '
                      . number_format((float)($r['WIDTH'] ?? 0), 3, '.', '') . ' '
                      . $str($r['GRADE']);

                $stCd = $conn->prepare("SELECT TOP 1 * FROM CDMLPROD1 WHERE COIL_NO = :coil_no");
                $stCd->execute([':coil_no' => $coilRef]);
                $cd = $stCd->fetch(PDO::FETCH_ASSOC);

                $items[] = [
                    'coil_reference'     => $coilRef,
                    'specification'      => $spec,
                    'coil_actual_weight' => (float)($r['COIL_ACTUALWEIGHT'] ?? 0),
                    'coil_produce_weight'=> (float)($r['COIL_PRODUCEWEIGHT'] ?? 0),
                    'coil_scrap_weight'  => (float)($r['COIL_SCRAPWEIGHT'] ?? 0),
                    'coil_balance_weight'=> (float)($r['COIL_BALANCEWEIGHT'] ?? 0),
                    'total_pass'         => (int)($r['TOTAL_PASS'] ?? 0),
                    'product_no'         => $cd ? $str($cd['COIL_NO']) : '',
                    'coil_no'            => $cd ? '-' : '',
                    'produce_date'       => $cd ? $fmtDateShort($cd['CDML_ENDDATE'] ?? '') : '',
                    'start_time'         => $cd ? $fmtTime($cd['CDML_STARTTIME'] ?? '') : '',
                    'end_time'           => $cd ? $fmtTime($cd['CDML_ENDTIME'] ?? '') : '',
                    'produce_weight'     => $cd ? (float)($cd['CDML_ACCEPTWEIGHT'] ?? 0) : 0,
                    'top_weight'         => (float)($r['COIL_TOPWEIGHT'] ?? 0),
                    'bottom_weight'      => (float)($r['COIL_BOTTOMWEIGHT'] ?? 0),
                    'operator'           => $cd ? $str($cd['CDML_OPERATOR1'] ?? '') : '',
                ];
            }
        }
    }

    echo json_encode([
        'status' => 'success',
        'header' => $header,
        'items'  => $items
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}
