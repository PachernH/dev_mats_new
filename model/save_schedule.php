<?php
ob_start(); // ดักจับ Warning/Notice ไม่ให้หลุดปนกับ JSON
@set_time_limit(120);
session_start();
header('Content-Type: application/json; charset=utf-8');

function sendJson($data, $httpCode = 200) {
    if (ob_get_length()) ob_clean();
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['ID'])) {
    sendJson(['status' => 'error', 'message' => 'Unauthorized: Please login first.'], 401);
}

$userFunc  = isset($_SESSION['FUNC'])  ? strtoupper(trim($_SESSION['FUNC']))  : '';
$userGroup = isset($_SESSION['GROUP']) ? strtoupper(trim($_SESSION['GROUP'])) : '';
$department_func = isset($_SESSION['DEPARTMENT']) ? strtoupper(trim($_SESSION['DEPARTMENT'])) : '';
$selection_func = isset($_SESSION['SECTION']) ? strtoupper(trim($_SESSION['SECTION'])) : '';

$allowedRoles = ['MK', 'PP', 'IT'];

if (!in_array($department_func, $allowedRoles) && !in_array($selection_func, $allowedRoles)) {
    sendJson(['status' => 'error', 'message' => 'Access Denied: View-Only mode.'], 403);
}

require_once '../dbcon_mats-new.php';

function toWin874($str) {
    if ($str === null || $str === '') return '';
    return @iconv('UTF-8', 'WINDOWS-874//IGNORE', trim($str));
}

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!$input) {
    sendJson(['status' => 'error', 'message' => 'Invalid JSON input received by server']);
}

$action       = isset($input['action']) ? $input['action'] : 'save_cell';
$jobOrder     = isset($input['job_order']) ? trim($input['job_order']) : '';
$scheduleDate = isset($input['schedule_date']) ? trim($input['schedule_date']) : '';
$weight       = isset($input['weight']) ? (float)$input['weight'] : 0;
$priority     = isset($input['priority']) ? max(1, min(40, (int)$input['priority'])) : 1;
$useAtProcess = isset($input['use_at_process']) ? strtoupper(trim($input['use_at_process'])) : '';
$customer     = isset($input['customer']) ? strtoupper(trim($input['customer'])) : '';
$remark       = isset($input['remark']) ? trim($input['remark']) : '';

function recalculateJobWeight($conn, $jo) {
    $sql = "
        UPDATE JOBORDER1 
        SET SCHEDULE_WEIGHT = (
            SELECT ISNULL(SUM(QUANTITY_WEIGHT), 0) 
            FROM PRODSCHD1 
            WHERE JOB_ORDER = :jo1 AND PROCESS_ID = 'CM'
        )
        WHERE JOB_ORDER = :jo2
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':jo1' => $jo, ':jo2' => $jo]);
}

function upsertScheduleDay($conn, $joRow, $targetDate, $qtyWeight, $prio, $useAt, $cust, $rem) {
    $jo = trim($joRow['JOB_ORDER']);
    $stmtChk = $conn->prepare("
        SELECT COUNT(*) AS CNT FROM PRODSCHD1 
        WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo 
          AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :dt
    ");
    $stmtChk->execute([':jo' => $jo, ':dt' => $targetDate]);
    $exists = (int)$stmtChk->fetch(PDO::FETCH_ASSOC)['CNT'] > 0;

    if ($qtyWeight <= 0) {
        if ($exists) {
            $stmtDel = $conn->prepare("
                DELETE FROM PRODSCHD1 
                WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo 
                  AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :dt
            ");
            $stmtDel->execute([':jo' => $jo, ':dt' => $targetDate]);
        }
        return;
    }

    if ($exists) {
        $stmtUpd = $conn->prepare("
            UPDATE PRODSCHD1 
            SET QUANTITY_WEIGHT = :w, QUANTITY_PIECE = 0, SCHEDULE_PRIORITY = :prio
            WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo 
              AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :dt
        ");
        $stmtUpd->execute([':w' => $qtyWeight, ':prio' => $prio, ':jo' => $jo, ':dt' => $targetDate]);
    } else {
        // ดึงข้อมูลประกอบจากแถวเดิมของ Job นี้ใน PRODSCHD1 (ถ้ามี)
        $stmtOld = $conn->prepare("
            SELECT TOP 1 USE_ATPROCESS, CSTMSPPL_ID, REMARK 
            FROM PRODSCHD1 WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
        ");
        $stmtOld->execute([':jo' => $jo]);
        $oldRow = $stmtOld->fetch(PDO::FETCH_ASSOC);

        if ($cust === '') {
            if ($oldRow && trim($oldRow['CSTMSPPL_ID']) !== '') {
                $cust = @iconv('WINDOWS-874', 'UTF-8//IGNORE', trim($oldRow['CSTMSPPL_ID']));
            } else {
                $stmtCust = $conn->prepare("SELECT CSTMSPPL_ID FROM CSTMORDR1 WHERE SALEORDER_NO = :so");
                $stmtCust->execute([':so' => trim($joRow['SALEORDER_NO'])]);
                $cRow = $stmtCust->fetch(PDO::FETCH_ASSOC);
                $cust = $cRow ? trim($cRow['CSTMSPPL_ID']) : '';
            }
        }
        if ($useAt === '' && $oldRow) {
            $useAt = @iconv('WINDOWS-874', 'UTF-8//IGNORE', trim($oldRow['USE_ATPROCESS']));
        }

        // เตรียม Remark เป็น WINDOWS-874
        if ($rem !== '') {
            $remWin874 = toWin874($rem);
        } elseif ($oldRow && trim($oldRow['REMARK']) !== '') {
            $remWin874 = trim($oldRow['REMARK']);
        } else {
            $remWin874 = trim($joRow['JOB_REMARK']);
        }

        $sqlIns = "
            INSERT INTO PRODSCHD1 (
                PROCESS_ID, LINE_PROCESS, JOB_ORDER, SCHEDULE_DATE, SCHEDULE_PRIORITY,
                USE_ATPROCESS, CSTMSPPL_ID, SALEORDER_NO, SALEORDER_ITEM, PRODUCT_ID,
                ALLOY, TEMPER, GRADE, PRODUCE_GRADE1, PRODUCE_GRADE2,
                THICKNESS, WIDTH, LENGTH, ETD_DATE,
                QUANTITY_WEIGHT, QUANTITY_PIECE, REMARK,
                JOB_RELEASEWEIGHT, JOB_RELEASEPIECE
            ) VALUES (
                'CM', 'M', :jo, :schDate, :prio,
                :useAt, :cust, :soNo, :soItem, :prodId,
                :alloy, :temper, :grade, :g1, :g2,
                :thick, :width, :len, :etd,
                :weight, 0, :remark,
                :relWeight, 0
            )
        ";
        $stmtIns = $conn->prepare($sqlIns);
        $stmtIns->execute([
            ':jo'        => $jo,
            ':schDate'   => $targetDate,
            ':prio'      => $prio,
            ':useAt'     => toWin874($useAt),
            ':cust'      => toWin874($cust),
            ':soNo'      => trim($joRow['SALEORDER_NO']),
            ':soItem'    => trim($joRow['SALEORDER_ITEM']),
            ':prodId'    => trim($joRow['PRODUCT_ID']),
            ':alloy'     => $joRow['ALLOY'],
            ':temper'    => $joRow['TEMPER'],
            ':grade'     => $joRow['GRADE'],
            ':g1'        => $joRow['PRODUCE_GRADE1'],
            ':g2'        => $joRow['PRODUCE_GRADE2'],
            ':thick'     => (float)$joRow['THICKNESS'],
            ':width'     => (float)$joRow['WIDTH'],
            ':len'       => (float)$joRow['LENGTH'],
            ':etd'       => $joRow['SCHEDULE_DATE'],
            ':weight'    => $qtyWeight,
            ':remark'    => $remWin874,
            ':relWeight' => (float)$joRow['JOB_RELEASEWEIGHT']
        ]);
    }
}

try {
    $conn->beginTransaction();

    // 1. ยืนยันบันทึกยอด Rollover เฉพาะรายการในหน้าจอ (From - To)
    if ($action === 'confirm_visible_rollover') {
        $items = isset($input['items']) ? $input['items'] : [];
        if (count($items) === 0) {
            throw new Exception("No rollover items to confirm.");
        }

        $touchedJobs = [];
        $joCache = [];

        foreach ($items as $item) {
            $jo     = trim($item['job_order']);
            $dt     = trim($item['schedule_date']);
            $newQty = (float)$item['weight'];
            $prio   = isset($item['priority']) ? (int)$item['priority'] : 1;
            $useAt  = isset($item['use_at_process']) ? trim($item['use_at_process']) : '';
            $cust   = isset($item['customer']) ? trim($item['customer']) : '';

            if (!isset($joCache[$jo])) {
                $stmtJo = $conn->prepare("SELECT * FROM JOBORDER1 WHERE JOB_ORDER = :jo");
                $stmtJo->execute([':jo' => $jo]);
                $joCache[$jo] = $stmtJo->fetch(PDO::FETCH_ASSOC);
            }
            if (!$joCache[$jo]) continue;

            upsertScheduleDay($conn, $joCache[$jo], $dt, $newQty, $prio, $useAt, $cust, '');
            $touchedJobs[$jo] = true;
        }

        foreach (array_keys($touchedJobs) as $jo) {
            recalculateJobWeight($conn, $jo);
        }

        $conn->commit();
        sendJson(['status' => 'success', 'updated_jobs' => count($touchedJobs)]);
    }

    // 2. เพิ่ม Job ใหม่แบบหารเฉลี่ยแยกเป็น N วัน (split_add)
    if ($action === 'split_add') {
        $startDate = trim($input['start_date']);
        $numDays   = max(1, min(30, (int)$input['num_days']));

        $stmtJo = $conn->prepare("SELECT * FROM JOBORDER1 WHERE JOB_ORDER = :jo");
        $stmtJo->execute([':jo' => $jobOrder]);
        $joRow = $stmtJo->fetch(PDO::FETCH_ASSOC);
        if (!$joRow) throw new Exception("Job Order not found: $jobOrder");

        $relW = (float)$joRow['JOB_RELEASEWEIGHT'];
        $actW = (float)$joRow['JOB_COLDMILLWEIGHT'];
        $targetW = max(0, round($relW - $actW));
        if ($targetW <= 0) $targetW = $relW;

        $baseQty   = floor($targetW / $numDays);
        $remainder = $targetW - ($baseQty * $numDays);

        for ($i = 0; $i < $numDays; $i++) {
            $dt = date('Y-m-d', strtotime("$startDate +$i days"));
            $dayQty = $baseQty + ($i === 0 ? $remainder : 0);
            upsertScheduleDay($conn, $joRow, $dt, $dayQty, $priority, $useAtProcess, $customer, $remark);
        }
        recalculateJobWeight($conn, $jobOrder);

        $conn->commit();
        sendJson(['status' => 'success', 'message' => "Added $jobOrder across $numDays day(s)"]);
    }

    // 3. อัปเดตข้อมูลส่วนหัวของ Job (update_meta)
    if ($action === 'update_meta') {
        $sqlMeta = "
            UPDATE PRODSCHD1 
            SET SCHEDULE_PRIORITY = :prio,
                USE_ATPROCESS = :useAt,
                CSTMSPPL_ID = :cust,
                REMARK = :remark
            WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
        ";
        $stmt = $conn->prepare($sqlMeta);
        $stmt->execute([
            ':prio'   => $priority,
            ':useAt'  => toWin874($useAtProcess),
            ':cust'   => toWin874($customer),
            ':remark' => toWin874($remark),
            ':jo'     => $jobOrder
        ]);

        $conn->commit();
        sendJson(['status' => 'success', 'message' => 'Updated job details']);
    }

    // 4. ขยับแผนทั้ง Job ไปข้างหน้าหรือถอยหลัง N วัน (shift_job)
    if ($action === 'shift_job') {
        $shiftDays = (int)$input['shift_days'];
        $fromDate  = trim($input['from_date']);
        if ($shiftDays === 0) throw new Exception("Shift days cannot be 0");

        $orderDir = ($shiftDays > 0) ? "DESC" : "ASC";
        $sqlGet = "
            SELECT CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) AS SCHD_DATE, QUANTITY_WEIGHT
            FROM PRODSCHD1
            WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M'
              AND JOB_ORDER = :jo
              AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) >= :fromDate
            ORDER BY SCHEDULE_DATE $orderDir
        ";
        $stmtGet = $conn->prepare($sqlGet);
        $stmtGet->execute([':jo' => $jobOrder, ':fromDate' => $fromDate]);
        $rows = $stmtGet->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) === 0) throw new Exception("No schedule records found from $fromDate to shift.");

        foreach ($rows as $r) {
            $oldDate = $r['SCHD_DATE'];
            $qty     = (float)$r['QUANTITY_WEIGHT'];
            $newDate = date('Y-m-d', strtotime("$oldDate " . ($shiftDays > 0 ? "+$shiftDays" : "$shiftDays") . " days"));

            $stmtChk = $conn->prepare("
                SELECT COUNT(*) AS CNT FROM PRODSCHD1 
                WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo 
                  AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :newDt
            ");
            $stmtChk->execute([':jo' => $jobOrder, ':newDt' => $newDate]);
            $targetExists = (int)$stmtChk->fetch(PDO::FETCH_ASSOC)['CNT'] > 0;

            if ($targetExists) {
                $stmtMerge = $conn->prepare("
                    UPDATE PRODSCHD1 SET QUANTITY_WEIGHT = QUANTITY_WEIGHT + :qty
                    WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
                      AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :newDt
                ");
                $stmtMerge->execute([':qty' => $qty, ':jo' => $jobOrder, ':newDt' => $newDate]);

                $stmtDelOld = $conn->prepare("
                    DELETE FROM PRODSCHD1 
                    WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
                      AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :oldDt
                ");
                $stmtDelOld->execute([':jo' => $jobOrder, ':oldDt' => $oldDate]);
            } else {
                $stmtMove = $conn->prepare("
                    UPDATE PRODSCHD1 SET SCHEDULE_DATE = :newDt
                    WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
                      AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :oldDt
                ");
                $stmtMove->execute([':newDt' => $newDate, ':jo' => $jobOrder, ':oldDt' => $oldDate]);
            }
        }

        $conn->commit();
        sendJson(['status' => 'success', 'message' => "Shifted $jobOrder by $shiftDays day(s)"]);
    }

    // 5. ยกยอดแผนทั้งวันไปวันถัดไป (postpone_day)
    if ($action === 'postpone_day') {
        $sourceDate = trim($input['source_date']);
        $targetDate = trim($input['target_date']);

        $stmtDay = $conn->prepare("
            SELECT JOB_ORDER, QUANTITY_WEIGHT FROM PRODSCHD1
            WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M'
              AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :srcDt
        ");
        $stmtDay->execute([':srcDt' => $sourceDate]);
        $dayRows = $stmtDay->fetchAll(PDO::FETCH_ASSOC);

        if (count($dayRows) === 0) throw new Exception("No schedule found on $sourceDate");

        foreach ($dayRows as $r) {
            $jo  = trim($r['JOB_ORDER']);
            $qty = (float)$r['QUANTITY_WEIGHT'];

            $stmtChk = $conn->prepare("
                SELECT COUNT(*) AS CNT FROM PRODSCHD1 
                WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo 
                  AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :tgtDt
            ");
            $stmtChk->execute([':jo' => $jo, ':tgtDt' => $targetDate]);
            $targetExists = (int)$stmtChk->fetch(PDO::FETCH_ASSOC)['CNT'] > 0;

            if ($targetExists) {
                $stmtMerge = $conn->prepare("
                    UPDATE PRODSCHD1 SET QUANTITY_WEIGHT = QUANTITY_WEIGHT + :qty
                    WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
                      AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :tgtDt
                ");
                $stmtMerge->execute([':qty' => $qty, ':jo' => $jo, ':tgtDt' => $targetDate]);

                $stmtDel = $conn->prepare("
                    DELETE FROM PRODSCHD1 
                    WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
                      AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :srcDt
                ");
                $stmtDel->execute([':jo' => $jo, ':srcDt' => $sourceDate]);
            } else {
                $stmtMove = $conn->prepare("
                    UPDATE PRODSCHD1 SET SCHEDULE_DATE = :tgtDt
                    WHERE PROCESS_ID = 'CM' AND LINE_PROCESS = 'M' AND JOB_ORDER = :jo
                      AND CONVERT(VARCHAR(10), SCHEDULE_DATE, 23) = :srcDt
                ");
                $stmtMove->execute([':tgtDt' => $targetDate, ':jo' => $jo, ':srcDt' => $sourceDate]);
            }
        }

        $conn->commit();
        sendJson(['status' => 'success', 'message' => "Moved all plans from $sourceDate to $targetDate"]);
    }

    // 6. บันทึก / แก้ไข / ลบ ยอดแผนรายวัน (save_cell)
    $stmtJo = $conn->prepare("SELECT * FROM JOBORDER1 WHERE JOB_ORDER = :jo");
    $stmtJo->execute([':jo' => $jobOrder]);
    $joRow = $stmtJo->fetch(PDO::FETCH_ASSOC);

    if (!$joRow) throw new Exception("Job Order not found: $jobOrder");
    if (strpos($joRow['JOB_WORKPROCESS'], 'CM') === false) throw new Exception("Job Order $jobOrder does not include CM process");

    upsertScheduleDay($conn, $joRow, $scheduleDate, $weight, $priority, $useAtProcess, $customer, $remark);
    recalculateJobWeight($conn, $jobOrder);

    $conn->commit();
    sendJson(['status' => 'success', 'message' => 'Saved successfully']);

} catch (Throwable $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    sendJson(['status' => 'error', 'message' => $e->getMessage()]);
}
?>