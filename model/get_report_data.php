<?php
// model/get_report_data.php
ob_start(); 
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', 0); 

require_once '../dbcon_mats-new.php';

try {
    $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
    $targetParam = isset($_GET['target']) ? $_GET['target'] : '10000';
    $excludeSunday = isset($_GET['exclude_sunday']) && $_GET['exclude_sunday'] == '1' ? true : false;

    if (!$conn) throw new Exception("ไม่สามารถเชื่อมต่อฐานข้อมูลได้");

    // ==========================================
    // 1. ดึง Master Target
    // ==========================================
    $tableYear = $excludeSunday ? 'TRGTMSTR4' : 'TRGTMSTR2';
    $tableMonth = $excludeSunday ? 'TRGTMSTR5' : 'TRGTMSTR3';

    $stmt = $conn->prepare("SELECT * FROM $tableYear WHERE TARGET_YEAR = ?");
    $stmt->execute([(string)$year]);
    $masterYear = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$masterYear) throw new Exception("ไม่พบข้อมูลเป้าหมายสำหรับปี $year");

    $baseAmount = (float)trim($masterYear['AMOUNT_YEAR']); 
    $intAmountYear = $baseAmount;
    
    if ($targetParam == '10000') {
        $intAmountYear = $baseAmount;
    } elseif ($targetParam == '12000') {
        $intAmountYear = $baseAmount + 2000;
    } elseif ($targetParam == '14000') {
        $intAmountYear = $baseAmount + 4000;
    } elseif ($targetParam == '14300') {
        $intAmountYear = $baseAmount + 4300;
    } elseif ($targetParam == '14600') {
        $intAmountYear = $baseAmount + 4600;
    } elseif ($targetParam == '14900') {
        $intAmountYear = $baseAmount + 4900;
    } elseif ($targetParam == '15200') {
        $intAmountYear = $baseAmount + 5200;
    } elseif ($targetParam == '15500') {
        $intAmountYear = $baseAmount + 5500;
    } elseif ($targetParam == '15800') {
        $intAmountYear = $baseAmount + 5800;
    } elseif ($targetParam == '16100') {
        $intAmountYear = $baseAmount + 6100;
    } elseif (is_numeric($targetParam)) {
        $intAmountYear = (float)$targetParam;
    }

    // กำหนดขอบเขตวันที่ตาม VB6 (หากเป็นปีปัจจุบัน ให้จบที่สิ้นเดือนปัจจุบัน)
    $currentYear = (int)date('Y');
    if ($currentYear > $year) {
        $dateToday = "$year-12-31";
    } else {
        $dateToday = date('Y-m-d');
    }
    $intEndMonth = (int)date('m', strtotime($dateToday));
    $dateTodayPlus1 = date('Y-m-d', strtotime($dateToday . ' +1 day'));

    // ดึง Master รายเดือน
    $stmt = $conn->prepare("SELECT * FROM $tableMonth WHERE TARGET_YEAR = ?");
    $stmt->execute([(string)$year]);
    $masterMonths = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $staticTargets = []; 
    $monthlyWorkDays = array_fill(1, 12, 0); 
    $totalWorkDaysYear = (int)$masterYear['WORKDAY_YEAR'];

    // ดึง Workday รายเดือนจาก Master Year เหมือน VB6
    $monthCols = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
    for ($m = 1; $m <= 12; $m++) {
        $colName = 'WORKDAY_' . $monthCols[$m - 1];
        $monthlyWorkDays[$m] = isset($masterYear[$colName]) ? (int)$masterYear[$colName] : 0;
    }

    foreach ($masterMonths as $m) {
        $month = (int)trim($m['TARGET_MONTH']);
        for ($d = 1; $d <= 31; $d++) {
            $col = sprintf("AMOUNT_%02d", $d);
            if (isset($m[$col]) && (float)$m[$col] > 0) {
                $staticTargets[$month][$d] = true;
            }
        }
    }

    // ==========================================
    // 2. ดึงข้อมูลผลิต (Production Data ตาม VB6 Logic)
    // ==========================================
    $data = [];
    $startDate = "$year-01-01 00:00:00";
    $endDate = "$year-12-31 23:59:59";
    $dateFormat = "CONVERT(VARCHAR(10), %s, 120)";

    $getEmptyProduction = function() {
        return [
            'coil_mat' => 0, 'coil_vrpk' => 0, 'reroll' => 0, 
            'circle_db' => 0, 'o1a' => 0, 'o1b' => 0, 'o2a' => 0, 'o2b' => 0, 
            'sheet' => 0, 'reanneal' => 0, 'srv_sheet' => 0, 
            'reject' => 0, 'forward' => 0
        ];
    };

    // 2.1 Normal Coil output + Tolling Service output / Coil Reroll output (Join COILPROD1 ตาม VB6)
    $sql = "SELECT " . sprintf($dateFormat, 'A.PACK_DATE') . " as p_date, 
            SUM(CASE 
                WHEN B.ORDER_CATEGORY = 'ORSV' AND C.CSTMSPPL_ID = 'MAT' AND B.CSTMSPPL_ID <> 'VRPK' THEN A.PACK_NETWEIGHT
                WHEN B.ORDER_CATEGORY <> 'ORSV' AND ISNULL(C.LINE_PROCESS, '') <> 'R' THEN A.PACK_NETWEIGHT
                ELSE 0 
            END) as coil_mat,
            SUM(CASE 
                WHEN B.ORDER_CATEGORY = 'ORSV' AND C.CSTMSPPL_ID = 'MAT' AND B.CSTMSPPL_ID = 'VRPK' THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as coil_vrpk,
            SUM(CASE 
                WHEN B.ORDER_CATEGORY = 'ORSV' AND ISNULL(C.CSTMSPPL_ID, '') <> 'MAT' THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as reroll
            FROM PACKPROD1 A 
            INNER JOIN CSTMORDR1 B ON A.SALEORDER_NO = B.SALEORDER_NO
            INNER JOIN COILPROD1 C ON A.PRODUCT_NO = C.COIL_NO
            WHERE A.PACK_DATE BETWEEN ? AND ? AND A.PRODUCT_ID = 'CO' AND A.LINE_PROCESS <> 'D'
            GROUP BY " . sprintf($dateFormat, 'A.PACK_DATE');
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $d = trim($row['p_date']);
        if (!isset($data[$d])) $data[$d] = $getEmptyProduction();
        $data[$d]['coil_mat'] += (float)$row['coil_mat'];
        $data[$d]['coil_vrpk'] += (float)$row['coil_vrpk'];
        $data[$d]['reroll'] += (float)$row['reroll'];
    }

    // 2.2 Circle, Sheet, Non-Circular (Join CRSHPROD1, CSTMORDR1, COILPROD1 ตาม VB6)
    $sql = "SELECT " . sprintf($dateFormat, 'A.PACK_DATE') . " as p_date,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY <> 'ORSV' AND D.CSTMSPPL_ID = 'MAT' THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as circle_db,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY <> 'ORSV' AND ISNULL(D.CSTMSPPL_ID, '') <> 'MAT' 
                     AND A.PRODUCT_ID IN ('CC', 'NC') AND ISNULL(B.ALLOY, '') <> '1100' 
                     AND SUBSTRING(B.COIL_NO, 8, 3) IN ('-M-', '-S-', '-T-') THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as o1a,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY <> 'ORSV' AND ISNULL(D.CSTMSPPL_ID, '') <> 'MAT' 
                     AND A.PRODUCT_ID IN ('CC', 'NC') AND B.ALLOY = '1100' 
                     AND SUBSTRING(B.COIL_NO, 8, 3) IN ('-M-', '-S-', '-T-') THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as o1b,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY <> 'ORSV' AND ISNULL(D.CSTMSPPL_ID, '') <> 'MAT' 
                     AND A.PRODUCT_ID IN ('CC', 'NC') AND ISNULL(B.ALLOY, '') <> '1100' 
                     AND SUBSTRING(B.COIL_NO, 8, 3) = '-R-' THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as o2a,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY <> 'ORSV' AND ISNULL(D.CSTMSPPL_ID, '') <> 'MAT' 
                     AND A.PRODUCT_ID IN ('CC', 'NC') AND B.ALLOY = '1100' 
                     AND SUBSTRING(B.COIL_NO, 8, 3) = '-R-' THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as o2b,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY <> 'ORSV' AND ISNULL(D.CSTMSPPL_ID, '') <> 'MAT' 
                     AND A.PRODUCT_ID = 'SH' 
                     AND SUBSTRING(B.COIL_NO, 8, 3) IN ('-M-', '-S-', '-T-', '-R-') THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as sheet,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY = 'ORSV' 
                     AND SUBSTRING(B.CRSH_WORKPROCESS, 1, 6) IN ('RC>AN>', 'RC>BA>') THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as reanneal,
            SUM(CASE 
                WHEN C.ORDER_CATEGORY = 'ORSV' 
                     AND SUBSTRING(B.CRSH_WORKPROCESS, 1, 3) = 'CL>' THEN A.PACK_NETWEIGHT 
                ELSE 0 
            END) as srv_sheet
            FROM PACKPROD1 A 
            INNER JOIN CRSHPROD1 B ON A.PRODUCT_NO = B.PRODUCT_NO
            INNER JOIN CSTMORDR1 C ON A.SALEORDER_NO = C.SALEORDER_NO
            INNER JOIN COILPROD1 D ON B.COIL_NO = D.COIL_NO
            WHERE A.PACK_DATE BETWEEN ? AND ? 
              AND A.PRODUCT_ID IN ('CC', 'SH', 'NC') 
              AND A.LINE_PROCESS <> 'D'
            GROUP BY " . sprintf($dateFormat, 'A.PACK_DATE');
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $d = trim($row['p_date']);
        if (!isset($data[$d])) $data[$d] = $getEmptyProduction();
        $data[$d]['circle_db'] += (float)$row['circle_db'];
        $data[$d]['o1a'] += (float)$row['o1a'];
        $data[$d]['o1b'] += (float)$row['o1b'];
        $data[$d]['o2a'] += (float)$row['o2a'];
        $data[$d]['o2b'] += (float)$row['o2b'];
        $data[$d]['sheet'] += (float)$row['sheet'];
        $data[$d]['reanneal'] += (float)$row['reanneal'];
        $data[$d]['srv_sheet'] += (float)$row['srv_sheet'];
    }

    // 2.3 Customer Reject Product (Join RECVPROD1 ตาม VB6)
    $sql = "SELECT " . sprintf($dateFormat, 'A.RECEIVE_DATE') . " as p_date, SUM(A.REC2_NETWEIGHT) as reject
            FROM RECVPROD2 A INNER JOIN RECVPROD1 B ON A.INVOICE_NO = B.INVOICE_NO
            WHERE A.RECEIVE_TYPE = 'RT' AND A.RECEIVE_DATE BETWEEN ? AND ?
            GROUP BY " . sprintf($dateFormat, 'A.RECEIVE_DATE');
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $d = trim($row['p_date']);
        if (!isset($data[$d])) $data[$d] = $getEmptyProduction();
        $data[$d]['reject'] += (float)$row['reject'];
    }

    // 2.4 Forward Loading (รวม 'ORSV' ตาม VB6)
    $sql = "SELECT " . sprintf($dateFormat, 'REQUEST_DATE') . " as p_date, SUM(CTM2_ORDERWEIGHT) as forward
            FROM CSTMORDR2 
            WHERE REQUEST_DATE BETWEEN ? AND ? 
              AND CSTMSPPL_ID <> 'MAT' 
              AND ORDER_CATEGORY IN ('ORDR','ORD1','ORD2','ORSP','ORSV')
            GROUP BY " . sprintf($dateFormat, 'REQUEST_DATE');
    $stmt = $conn->prepare($sql);
    $stmt->execute([$startDate, $endDate]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $d = trim($row['p_date']);
        if (!isset($data[$d])) $data[$d] = $getEmptyProduction();
        $data[$d]['forward'] += (float)$row['forward'];
    }

    // ==========================================
    // 3. คำนวณและประกอบข้อมูล (Dynamic Target ตาม VB6)
    // ==========================================
    $multipliers = [
        'coil_vrpk' => 0.44,
        'reroll' => 0.1014, 'circle_o1a' => 0.56, 'circle_o1b' => 0.36,
        'circle_o2a' => 0.51, 'circle_o2b' => 0.30, 'sheet' => 0.45,
        'reanneal' => 0.29, 'srv_sheet' => 1.00
    ];

    $dailyResults = [];
    $accuBalance = 0;
    $totalTargetYTD = 0; 
    $daysInYear = (date("L", mktime(0, 0, 0, 1, 1, $year)) == 1) ? 366 : 365;
    
    $intWorkCount = 0;
    $lastTargetDay = 0;
    $monthlyTargets = array_fill(1, 12, 0);

    for ($i = 1; $i <= $daysInYear; $i++) {
        $dateStr = date('Y-m-d', strtotime("$year-01-01 +" . ($i - 1) . " days"));
        $month = (int)date('m', strtotime($dateStr));
        $day = (int)date('d', strtotime($dateStr));

        // หยุดคำนวณเมื่อเกินเดือนปัจจุบัน (ตามเงื่อนไข VB6)
        if ($dateStr > $dateToday && $month > $intEndMonth) {
            $dailyResults[] = [
                'date' => $dateStr, 'day' => $day, 'month' => $month,
                'target' => 0, 'balance' => 0, 'variance' => 0,
                'coil' => 0, 'reroll' => 0, 'circle' => 0,
                'o1a' => 0, 'o1b' => 0, 'o2a' => 0, 'o2b' => 0,
                'sheet' => 0, 'reanneal' => 0, 'srv_sheet' => 0, 
                'reject' => 0, 'forward_order' => 0
            ];
            continue;
        }

        $raw = $data[$dateStr] ?? $getEmptyProduction();

        // คำนวณผลผลิต (แปลง KG เป็น Ton และปัด 2 ตำแหน่ง)
        $coil_mat = round((float)($raw['coil_mat'] ?? 0) / 1000, 2);
        $coil_vrpk = round(((float)($raw['coil_vrpk'] ?? 0) / 1000) * $multipliers['coil_vrpk'], 2);
        
        // รวม Coil (MAT) + Coil (VRPK * 0.44) เข้าด้วยกันตามที่ระบุ
        $coil_total = round($coil_mat + $coil_vrpk, 2); 
        
        $reroll = round(((float)($raw['reroll'] ?? 0) / 1000) * $multipliers['reroll'], 2);
        $circle_output = round((float)($raw['circle_db'] ?? 0) / 1000, 2);
        $o1a = round(((float)($raw['o1a'] ?? 0) / 1000) * $multipliers['circle_o1a'], 2);
        $o1b = round(((float)($raw['o1b'] ?? 0) / 1000) * $multipliers['circle_o1b'], 2);
        $o2a = round(((float)($raw['o2a'] ?? 0) / 1000) * $multipliers['circle_o2a'], 2);
        $o2b = round(((float)($raw['o2b'] ?? 0) / 1000) * $multipliers['circle_o2b'], 2);
        $sheet = round(((float)($raw['sheet'] ?? 0) / 1000) * $multipliers['sheet'], 2);
        $reanneal = round(((float)($raw['reanneal'] ?? 0) / 1000) * $multipliers['reanneal'], 2);
        $srvSheet = round(((float)($raw['srv_sheet'] ?? 0) / 1000) * $multipliers['srv_sheet'], 2);
        $reject = round((float)($raw['reject'] ?? 0) / 1000, 2);
        $forward = round((float)($raw['forward'] ?? 0), 2);

        // คำนวณ Balance รวม
        $sum_all_actual = $coil_total + $reroll + $circle_output + $o1a + $o1b + $o2a + $o2b + $sheet + $reanneal + $srvSheet;
        $balance = round($sum_all_actual - $reject, 2);

        // คำนวณ Dynamic Target รายวัน
        $isWorkDay = isset($staticTargets[$month][$day]);
        if ($isWorkDay) {
            $intWorkCount++;
        }

        if ($i == 1) {
            $intRemainWorkDay = $totalWorkDaysYear;
        } else {
            if ($isWorkDay) {
                $intRemainWorkDay = $totalWorkDaysYear - ($intWorkCount - 1);
            } else {
                $intRemainWorkDay = $totalWorkDaysYear - $intWorkCount;
            }
        }

        $targetDay = 0;
        if ($isWorkDay) {
            if ($intRemainWorkDay != 0) {
                $targetDay = round(($intAmountYear - $accuBalance) / $intRemainWorkDay, 2);
            }
            if ($targetDay >= 0) {
                $lastTargetDay = $targetDay;
            } else {
                $lastTargetDay = 0;
                $targetDay = 0;
            }
            if ($dateStr > $dateTodayPlus1) {
                $targetDay = $lastTargetDay;
            }
        }

        $totalTargetYTD = round($totalTargetYTD + $targetDay, 2);
        $accuBalance = round($accuBalance + $balance, 2);
        $monthlyTargets[$month] = round($monthlyTargets[$month] + $targetDay, 2);

        $dailyResults[] = [
            'date' => $dateStr, 'day' => $day, 'month' => $month,
            'target' => $targetDay, 
            'balance' => $balance, 
            'variance' => round($balance - $targetDay, 2),
            'coil' => $coil_total, 'reroll' => $reroll, 'circle' => $circle_output,
            'o1a' => $o1a, 'o1b' => $o1b, 'o2a' => $o2a, 'o2b' => $o2b,
            'sheet' => $sheet, 'reanneal' => $reanneal, 'srv_sheet' => $srvSheet, 
            'reject' => $reject, 
            'forward_order' => $forward
        ];
    }

    // คำนวณ Onhand Dead Stock (ดึงถึงแค่เดือนปัจจุบันตาม VB6)
    $onhandDS = array_fill(1, 12, 0);
    for ($m = 1; $m <= $intEndMonth; $m++) {
        $lastDay = date('t', strtotime("$year-$m-01"));
        $strPackDate = "$year-" . sprintf("%02d", $m) . "-$lastDay";
        
        $stmt = $conn->prepare("SELECT SUM(PACK_NETWEIGHT) as total FROM ONHANDDEADSTOCK WHERE PACK_DATE <= ?");
        $stmt->execute([$strPackDate . " 23:59:00"]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $onhandDS[$m] = round((float)($row['total'] ?? 0) / 1000, 0);
    }

    $monthlyResults = [];
    $monthsName = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
    $sumBalanceMonth1To11 = 0;

    for ($m = 1; $m <= 12; $m++) {
        $bal = 0; $fwd = 0;
        $m_coil = 0; $m_reroll = 0; $m_circle = 0; 
        $m_o1 = 0; $m_o2 = 0; $m_sheet = 0; $m_reanneal = 0; $m_srv_sheet = 0; $m_reject = 0;

        foreach ($dailyResults as $d) {
            if ($d['month'] == $m) {
                $bal += $d['balance']; $fwd += $d['forward_order'];
                $m_coil += $d['coil']; $m_reroll += $d['reroll']; $m_circle += $d['circle'];
                $m_o1 += ($d['o1a'] + $d['o1b']); 
                $m_o2 += ($d['o2a'] + $d['o2b']); 
                $m_sheet += $d['sheet']; $m_reanneal += $d['reanneal']; $m_srv_sheet += $d['srv_sheet'];
                $m_reject += $d['reject'];
            }
        }
        
        $roundedBal = round($bal, 0);
        if ($m <= 11) {
            $sumBalanceMonth1To11 += $roundedBal;
        }

        // สูตรปรับยอด Target เดือนธันวาคมให้ครบเป้าปีตาม VB6
        if ($m == 12 && $intEndMonth == 12) {
            $tgtMonth = round($intAmountYear - $sumBalanceMonth1To11, 0);
        } else {
            $tgtMonth = round($monthlyTargets[$m], 0);
        }

        $monthlyResults[] = [
            'month_num' => $m, 'month_name' => $monthsName[$m-1],
            'workday' => $monthlyWorkDays[$m],
            'target' => $tgtMonth, 
            'balance' => $roundedBal, 
            'forward_order' => round($fwd / 1000, 0), // หาร 1000 แปลงเป็น Ton เหมือน VB6
            'coil' => round($m_coil, 0), 'reroll' => round($m_reroll, 0), 'circle' => round($m_circle, 0),
            'o1' => round($m_o1, 0), 'o2' => round($m_o2, 0), 'sheet' => round($m_sheet, 0), 
            'reanneal' => round($m_reanneal, 0), 'srv_sheet' => round($m_srv_sheet, 0), 
            'reject' => round($m_reject, 0),
            'variance' => round($roundedBal - $tgtMonth, 0),
            'onhand_ds' => $onhandDS[$m]
        ];
    }

    ob_clean(); 
    echo json_encode([
        "status" => "success", 
        "data" => [
            'summary' => [
                'target_year' => round($intAmountYear, 0),
                //'target_ytd' => round($totalTargetYTD, 2), // เพิ่มบรรทัดนี้
                'workday_year' => $totalWorkDaysYear,
                'actual_ytd' => round($accuBalance, 2),
                //'variance_ytd' => round($accuBalance - $totalTargetYTD, 2) 
                'variance_ytd' => round($accuBalance - $intAmountYear, 2) // แก้จาก $totalTargetYTD เป็น $intAmountYear
            ],
            'daily' => $dailyResults, 
            'monthly' => $monthlyResults
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) { 
    ob_clean();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "API Error: " . $e->getMessage() . " (Line: " . $e->getLine() . ")"], JSON_UNESCAPED_UNICODE);
}
ob_end_flush();
?>