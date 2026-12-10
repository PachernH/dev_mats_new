<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php';

function toUtf8($str) {
    if ($str === null) return '';
    return @iconv('WINDOWS-874', 'UTF-8//IGNORE', trim($str));
}

$fromDate = isset($_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime('-4 days'));
$toDate   = isset($_GET['to'])   ? $_GET['to']   : date('Y-m-d', strtotime('+3 days'));
$today    = date('Y-m-d');

try {
    $dates = [];
    $current = strtotime($fromDate);
    $end = strtotime($toDate);
    while ($current <= $end) {
        $dates[] = date('Y-m-d', $current);
        $current = strtotime('+1 day', $current);
    }

    $sqlPlan = "
        SELECT 
            A.JOB_ORDER,
            CONVERT(VARCHAR(10), A.SCHEDULE_DATE, 23) AS SCHD_DATE,
            ISNULL(A.SCHEDULE_PRIORITY, 1) AS SCHEDULE_PRIORITY,
            ISNULL(A.QUANTITY_WEIGHT, 0) AS QUANTITY_WEIGHT,
            A.USE_ATPROCESS,
            A.CSTMSPPL_ID,
            A.REMARK,
            B.PRODUCT_ID,
            B.ALLOY,
            B.TEMPER,
            B.GRADE,
            ISNULL(B.THICKNESS, 0) AS THICKNESS,
            ISNULL(B.WIDTH, 0) AS WIDTH,
            ISNULL(B.LENGTH, 0) AS LENGTH,
            CONVERT(VARCHAR(10), B.SCHEDULE_DATE, 23) AS ETD_DATE,
            ISNULL(B.WEIGHT_PIECE, 0) AS WEIGHT_PIECE,
            ISNULL(B.JOB_RELEASEWEIGHT, 0) AS JOB_RELEASEWEIGHT,
            ISNULL(B.JOB_RELEASEPIECE, 0) AS JOB_RELEASEPIECE,
            ISNULL(B.JOB_COLDMILLWEIGHT, 0) AS JOB_COLDMILLWEIGHT,
            B.JOB_STATUS
        FROM PRODSCHD1 AS A
        INNER JOIN JOBORDER1 AS B ON A.JOB_ORDER = B.JOB_ORDER
        WHERE A.PROCESS_ID = 'CM' 
          AND A.LINE_PROCESS = 'M'
          AND CONVERT(VARCHAR(10), A.SCHEDULE_DATE, 23) BETWEEN :fromDate AND :toDate
        ORDER BY A.SCHEDULE_PRIORITY ASC, A.JOB_ORDER ASC, A.SCHEDULE_DATE ASC
    ";
    $stmt = $conn->prepare($sqlPlan);
    $stmt->execute([':fromDate' => $fromDate, ':toDate' => $toDate]);
    $planRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $jobOrders = [];
    foreach ($planRows as $r) {
        $jo = trim($r['JOB_ORDER']);
        if (!in_array($jo, $jobOrders)) {
            $jobOrders[] = $jo;
        }
    }

    // 1. ดึงยอดผลิตจริงรายวัน (น้ำหนัก + จำนวนลูกที่ THICKNESS_FINAL = THICKNESS) จาก COILPROD1
    $actualDailyMap = [];
    // 2. ดึงจำนวนลูกจริงสะสมรวมทั้ง Job (THICKNESS_FINAL = THICKNESS) จาก COILPROD1
    $totalActualCoilMap = [];

    if (count($jobOrders) > 0) {
        $placeholders = implode(',', array_fill(0, count($jobOrders), '?'));

        // ยอดรายวัน (น้ำหนักนับทุกลูกใน CM, จำนวนลูกนับเฉพาะลูกที่รีดได้ความหนาสุดท้าย THICKNESS_FINAL = THICKNESS)
        $sqlActualDaily = "
            SELECT 
                JOB_PROCESS AS JOB_ORDER,
                CONVERT(VARCHAR(10), COIL_ENDDATE, 23) AS ACTL_DATE,
                SUM(ISNULL(COIL_ACTUALWEIGHT, 0)) AS ACTUAL_WEIGHT,
                SUM(CASE WHEN ISNULL(THICKNESS_FINAL, 0) = ISNULL(THICKNESS, -1) THEN 1 ELSE 0 END) AS ACTUAL_COIL
            FROM COILPROD1
            WHERE JOB_PROCESS IN ($placeholders)
              AND LINE_PROCESS IN ('M', 'S')
              AND CONVERT(VARCHAR(10), COIL_ENDDATE, 23) BETWEEN ? AND ?
            GROUP BY JOB_PROCESS, CONVERT(VARCHAR(10), COIL_ENDDATE, 23)
        ";
        $paramsDaily = array_merge($jobOrders, [$fromDate, $toDate]);
        $stmtAct = $conn->prepare($sqlActualDaily);
        $stmtAct->execute($paramsDaily);
        while ($rowAct = $stmtAct->fetch(PDO::FETCH_ASSOC)) {
            $jo = trim($rowAct['JOB_ORDER']);
            $dt = $rowAct['ACTL_DATE'];
            $actualDailyMap[$jo][$dt] = [
                'weight' => (float)$rowAct['ACTUAL_WEIGHT'],
                'coil'   => (int)$rowAct['ACTUAL_COIL']
            ];
        }

        // ยอดจำนวนลูกสะสมรวมทั้ง Job
        $sqlTotalCoil = "
            SELECT 
                JOB_PROCESS AS JOB_ORDER,
                COUNT(*) AS TOTAL_COIL
            FROM COILPROD1
            WHERE JOB_PROCESS IN ($placeholders)
              AND LINE_PROCESS IN ('M', 'S')
              AND ISNULL(THICKNESS_FINAL, 0) = ISNULL(THICKNESS, -1)
            GROUP BY JOB_PROCESS
        ";
        $stmtTotCoil = $conn->prepare($sqlTotalCoil);
        $stmtTotCoil->execute($jobOrders);
        while ($rowTot = $stmtTotCoil->fetch(PDO::FETCH_ASSOC)) {
            $jo = trim($rowTot['JOB_ORDER']);
            $totalActualCoilMap[$jo] = (int)$rowTot['TOTAL_COIL'];
        }
    }

    $jobs = [];
    foreach ($planRows as $r) {
        $jo = trim($r['JOB_ORDER']);
        $dt = $r['SCHD_DATE'];
        $planKg = (float)$r['QUANTITY_WEIGHT'];

        if (!isset($jobs[$jo])) {
            $prodId = trim($r['PRODUCT_ID']);
            $thick  = (float)$r['THICKNESS'];
            $width  = (float)$r['WIDTH'];
            $length = (float)$r['LENGTH'];

            $searchProd = ($prodId === 'NC') ? 'CC' : $prodId;
            $searchW = ($prodId === 'NC' && $length > $width) ? $length : $width;
            $searchL = ($prodId === 'NC') ? 0 : $length;

            $sqlSpeed = "
                SELECT TOP 1 ISNULL(CM_SPEED, 0) AS CM_SPEED 
                FROM STNDMSTR4 
                WHERE (PRODUCT_ID = :prodId OR PRODUCT_ID = 'CO')
                  AND (THICKNESS_FROM <= :thick1 AND THICKNESS_TO >= :thick2)
                  AND (WIDTH_FROM <= :width1 AND WIDTH_TO >= :width2)
                  AND (LENGTH_FROM <= :len1 AND LENGTH_TO >= :len2)
                ORDER BY CASE WHEN PRODUCT_ID = :prodIdOrder THEN 0 ELSE 1 END, CM_SPEED DESC
            ";
            $stmtSpd = $conn->prepare($sqlSpeed);
            $stmtSpd->execute([
                ':prodId'      => $searchProd,
                ':prodIdOrder' => $searchProd,
                ':thick1'      => $thick,  ':thick2' => $thick,
                ':width1'      => $searchW, ':width2' => $searchW,
                ':len1'        => $searchL, ':len2'   => $searchL
            ]);
            $spdRow = $stmtSpd->fetch(PDO::FETCH_ASSOC);
            $cmSpeed = $spdRow ? (float)$spdRow['CM_SPEED'] : 0;

            $relW     = (float)$r['JOB_RELEASEWEIGHT'];
            $relPcs   = (int)$r['JOB_RELEASEPIECE'];
            $wtPerPcs = (float)$r['WEIGHT_PIECE'];
            $actW     = (float)$r['JOB_COLDMILLWEIGHT'];

            // คำนวณ Plan Coils: ใช้ JOB_RELEASEWEIGHT / WEIGHT_PIECE ก่อน ถ้า WEIGHT_PIECE = 0 ค่อยใช้ JOB_RELEASEPIECE
            $planCoil = ($wtPerPcs > 0) ? (int)round($relW / $wtPerPcs) : $relPcs;
            $actCoil  = isset($totalActualCoilMap[$jo]) ? $totalActualCoilMap[$jo] : 0;

            $jobs[$jo] = [
                'job_order'           => $jo,
                'priority'            => (int)$r['SCHEDULE_PRIORITY'],
                'alloy'               => toUtf8($r['ALLOY']),
                'temper'              => toUtf8($r['TEMPER']),
                'grade'               => toUtf8($r['GRADE']),
                'thickness'           => $thick,
                'width'               => $width,
                'etd_date'            => $r['ETD_DATE'],
                'customer'            => toUtf8($r['CSTMSPPL_ID']),
                'use_at_process'      => toUtf8($r['USE_ATPROCESS']),
                'remark'              => toUtf8($r['REMARK']),
                'release_weight'      => $relW,
                'total_actual_weight' => $actW,
                'remaining_weight'    => max(0, round($relW - $actW)),
                'plan_coil'           => $planCoil,
                'actual_coil'         => $actCoil,
                'job_status'          => trim($r['JOB_STATUS']),
                'cm_speed'            => $cmSpeed,
                'has_rollover'        => false,
                'schedule'            => []
            ];

            foreach ($dates as $d) {
                $actKg   = isset($actualDailyMap[$jo][$d]['weight']) ? $actualDailyMap[$jo][$d]['weight'] : 0;
                $actCoilDay = isset($actualDailyMap[$jo][$d]['coil']) ? $actualDailyMap[$jo][$d]['coil'] : 0;
                $jobs[$jo]['schedule'][$d] = [
                    'db_plan_kg'   => 0,
                    'disp_plan_kg' => 0,
                    'actual_kg'    => $actKg,
                    'actual_coil'  => $actCoilDay,
                    'is_rolled'    => false
                ];
            }
        }

        if (isset($jobs[$jo]['schedule'][$dt])) {
            $jobs[$jo]['schedule'][$dt]['db_plan_kg']   = $planKg;
            $jobs[$jo]['schedule'][$dt]['disp_plan_kg'] = $planKg;
        }
    }

    // คำนวณยอดยกมาและหารเฉลี่ยลงวันที่เหลือในหน้าจอ (>= Today และ <= To Date)
    $pendingRolloverJobs = 0;

    foreach ($jobs as &$job) {
        if ($job['job_status'] !== 'OP') continue;

        $remW = $job['remaining_weight'];
        $futureDates = [];
        foreach ($dates as $d) {
            if ($d >= $today && $job['schedule'][$d]['db_plan_kg'] > 0) {
                $futureDates[] = $d;
            }
        }

        if (count($futureDates) === 0 && $remW > 0 && in_array($today, $dates)) {
            $futureDates[] = $today;
        }

        if (count($futureDates) > 0) {
            $numDays   = count($futureDates);
            $baseQty   = ($remW > 0) ? floor($remW / $numDays) : 0;
            $remainder = ($remW > 0) ? ($remW - ($baseQty * $numDays)) : 0;

            foreach ($futureDates as $idx => $fDate) {
                $newQty = ($remW > 0) ? ($baseQty + ($idx === 0 ? $remainder : 0)) : 0;
                $oldQty = $job['schedule'][$fDate]['db_plan_kg'];

                $job['schedule'][$fDate]['disp_plan_kg'] = $newQty;
                if (round($newQty) != round($oldQty)) {
                    $job['schedule'][$fDate]['is_rolled'] = true;
                    $job['has_rollover'] = true;
                }
            }
        }

        if ($job['has_rollover']) {
            $pendingRolloverJobs++;
        }
    }
    unset($job);

    $dailySummary = [];
    foreach ($dates as $d) {
        $dailySummary[$d] = ['plan_kg' => 0, 'actual_kg' => 0, 'capacity_hours' => 0];
    }

    foreach ($jobs as $job) {
        foreach ($dates as $d) {
            $cell = $job['schedule'][$d];
            $dailySummary[$d]['plan_kg']        += $cell['disp_plan_kg'];
            $dailySummary[$d]['actual_kg']      += $cell['actual_kg'];
            $dailySummary[$d]['capacity_hours'] += ($cell['disp_plan_kg'] * $job['cm_speed']) / 60;
        }
    }

    foreach ($dates as $d) {
        $dailySummary[$d]['capacity_hours'] = round($dailySummary[$d]['capacity_hours'], 2);
    }

    echo json_encode([
        'status'                => 'success',
        'today'                 => $today,
        'dates'                 => $dates,
        'pending_rollover_jobs' => $pendingRolloverJobs,
        'daily_summary'         => $dailySummary,
        'jobs'                  => array_values($jobs)
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>