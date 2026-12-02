<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../dbcon_mp2_mats.php';

/**
 * ตรวจสอบว่าผู้ใช้งานปัจจุบันมีสิทธิ์ สร้าง / Update / Edit / Del หรือไม่
 * เงื่อนไข: Department = AD และ ส่วนงาน (FUNC หรือ SECTION) = PR หรือ ST
 */
function canManageSupplierPerformance(): bool
{
    $dept = strtoupper(trim((string)($_SESSION['DEPARTMENT'] ?? '')));
    $func = strtoupper(trim((string)($_SESSION['SECTION'] ?? '')));
    //$func = strtoupper(trim((string)($_SESSION['FUNC'] ?? ($_SESSION['SECTION'] ?? ''))));

    return in_array($dept, ['AD','IT'], true) && in_array($func, ['PR', 'ST','IT'], true);
}

/**
 * คืนค่ารายการตัวเลือก Remark ที่จัดระเบียบแล้ว (ตัดตัวซ้ำและช่องว่างปลายคำ)
 */
function getRemarkOptions(): array
{
    return [
        '',
        'CANCELLED BY',
        'HOLD BY',
        'RETURN TO',
        'SEND PR TO',
        'CASH',
        'DELIVERY NOTE ONLY',
        'FREE OF CHARGE',
        'NOT HAVE PRICE',
        'PASS DUE',
    ];
}

/**
 * ตรวจสอบว่ารหัสสินค้า/บริการเข้าเงื่อนไขค้นหาด้วย SERVICECODE ตาม Logic เดิมของ hr.txt หรือไม่
 */
function isServiceCodePrefix(string $code): bool
{
    $prefix = strtoupper(substr(trim($code), 0, 3));
    $servicePrefixes = [
        'A-I', 'B-I',
        'X-A', 'X-B', 'X-C', 'X-D', 'X-E', 'X-G', 'X-K', 'X-L', 'X-M',
        'X-P', 'X-R', 'X-S', 'X-T', 'X-V', 'X-W',
        'W-C', 'W-H', 'W-L', 'W-M', 'W-N', 'W-P',
    ];

    return in_array($prefix, $servicePrefixes, true);
}

/**
 * แปลงค่าวันที่ให้เป็นรูปแบบ YYYY-MM-DD สำหรับ input type="date" หรือ SQL
 */
function formatDateForInput($value, string $default = ''): string
{
    if (empty($value)) {
        return $default;
    }
    $ts = strtotime((string)$value);
    if ($ts === false) {
        return $default;
    }
    $ymd = date('Y-m-d', $ts);
    if ($ymd === '1900-01-01' && $default !== '1900-01-01') {
        return $default;
    }
    return $ymd;
}

/**
 * แปลงค่าวันที่สำหรับบันทึกลงฐานข้อมูล (หากว่างให้ใช้ 1900-01-01 ตามค่าเริ่มต้นของ VB)
 */
function normalizeDateForDb($value, string $fallback = '1900-01-01'): string
{
    $trimmed = trim((string)$value);
    if ($trimmed === '') {
        return $fallback;
    }
    $ts = strtotime($trimmed);
    if ($ts === false) {
        return $fallback;
    }
    return date('Y-m-d', $ts);
}

/**
 * ดึงข้อมูลรายการที่ทำแล้วจาก PRFMRCRD1
 * Default: TOP 200 ORDER BY REQUISITIONNUM DESC
 */
function getCompletedRecords(PDO $conn, array $filters = []): array
{
    $search   = strtoupper(trim((string)($filters['search'] ?? '')));
    $dateFrom = trim((string)($filters['date_from'] ?? ''));
    $dateTo   = trim((string)($filters['date_to'] ?? ''));

    $hasFilter = ($search !== '' || $dateFrom !== '' || $dateTo !== '');
    $topClause = $hasFilter ? '' : 'TOP 200';

    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[] = '(UPPER(REQUISITIONNUM) LIKE :kw1 OR UPPER(PONUM) LIKE :kw2 OR UPPER(ITEMNUM) LIKE :kw3)';
        $kw = '%' . $search . '%';
        $params[':kw1'] = $kw;
        $params[':kw2'] = $kw;
        $params[':kw3'] = $kw;
    }

    if ($dateFrom !== '') {
        $where[] = 'CAST(DATEPOGENERATED AS DATE) >= :date_from';
        $params[':date_from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $where[] = 'CAST(DATEPOGENERATED AS DATE) <= :date_to';
        $params[':date_to'] = $dateTo;
    }

    $sql = "SELECT {$topClause}
                REQUISITIONNUM,
                SEQNUM,
                ITEMNUM,
                PONUM,
                DATEGENERATED,
                DATEPRRECEIVED,
                DATEPOGENERATED,
                DATEPOAPPROVED,
                DUEDATE,
                ITEM_STATUS,
                REMARK
            FROM PRFMRCRD1
            WHERE " . implode(' AND ', $where) . "
            ORDER BY REQUISITIONNUM DESC, SEQNUM ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * ดึงข้อมูลรายการที่ยังไม่ได้ทำจาก PURREQ
 * Default: TOP 200 ORDER BY REQUISITIONNUM DESC
 */
function getPendingRecords(PDO $conn, array $filters = []): array
{
    $search   = strtoupper(trim((string)($filters['search'] ?? '')));
    $dateFrom = trim((string)($filters['date_from'] ?? ''));
    $dateTo   = trim((string)($filters['date_to'] ?? ''));

    $hasFilter = ($search !== '' || $dateFrom !== '' || $dateTo !== '');
    $topClause = $hasFilter ? '' : 'TOP 200';

    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[] = '(UPPER(REQUISITIONNUM) LIKE :kw1 OR UPPER(PONUM) LIKE :kw2 OR UPPER(ITEMNUM) LIKE :kw3 OR UPPER(SERVICECODE) LIKE :kw4)';
        $kw = '%' . $search . '%';
        $params[':kw1'] = $kw;
        $params[':kw2'] = $kw;
        $params[':kw3'] = $kw;
        $params[':kw4'] = $kw;
    }

    if ($dateFrom !== '') {
        $where[] = 'CAST(DATEGENERATED AS DATE) >= :date_from';
        $params[':date_from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $where[] = 'CAST(DATEGENERATED AS DATE) <= :date_to';
        $params[':date_to'] = $dateTo;
    }

    $sql = "SELECT {$topClause}
                REQUISITIONNUM,
                SEQNUM,
                ITEMNUM,
                SERVICECODE,
                PONUM,
                QTYREQUESTED,
                QTYRECEIVED,
                UOP,
                DUEDATE,
                VENDORID,
                VENDORNAME,
                DATEGENERATED,
                DESCRIPTIONONPO,
                CATALOGNUM
            FROM PURREQ
            WHERE " . implode(' AND ', $where) . "
            ORDER BY REQUISITIONNUM DESC, SEQNUM ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * ดึงข้อมูลรายละเอียด PR/PO และข้อมูลที่บันทึกใน PRFMRCRD1 โดย Query จาก Table แทน VIEW_PRFMRCRD1
 */
function getSupplierPerformanceDetail(
    PDO $conn,
    string $reqNo = '',
    string $seqNum = '',
    string $itemNum = '',
    string $poNum = ''
): array {
    $reqNo   = strtoupper(trim($reqNo));
    $seqNum  = trim($seqNum);
    $itemNum = strtoupper(trim($itemNum));
    $poNum   = strtoupper(trim($poNum));

    $record = [
        'exists_in_prfmrcrd1' => false,
        'record_status'       => 'New Record',
        'REQUISITIONNUM'      => $reqNo,
        'SEQNUM'              => $seqNum,
        'ITEMNUM'             => $itemNum,
        'SERVICECODE'         => '',
        'PONUM'               => $poNum,
        'CATALOGNUM'          => '',
        'DESCRIPTIONONPO'     => '',
        'DEPT'                => '',
        'QTYREQUESTED'        => '0.00',
        'QTYRECEIVED'         => '0.00',
        'UOP'                 => '',
        'VENDORID'            => '',
        'VENDORNAME'          => '',
        'FREIGHTTERMS'        => '',
        'DATERECEIVED'        => '',
        'DATEGENERATED'       => '1900-01-01',
        'DATEPRRECEIVED'      => date('Y-m-d'),
        'DATEPOGENERATED'     => '1900-01-01',
        'DATEPOAPPROVED'      => '1900-01-01',
        'DUEDATE'             => '1900-01-01',
        'ITEM_STATUS'         => '',
        'REMARK'              => '',
    ];

    // 1. ตรวจสอบข้อมูลเดิมใน PRFMRCRD1 ตาม Logic ของ hr.txt
    if ($reqNo !== '' && $seqNum !== '' && $itemNum !== '') {
        $stmt = $conn->prepare(
            "SELECT TOP 1 *
             FROM PRFMRCRD1
             WHERE REQUISITIONNUM = :req_no
               AND SEQNUM = :seq_num
               AND ITEMNUM = :item_num"
        );
        $stmt->execute([
            ':req_no'   => $reqNo,
            ':seq_num'  => (float)$seqNum,
            ':item_num' => $itemNum,
        ]);
        $rowPrf = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($itemNum !== '' && $poNum !== '') {
        $stmt = $conn->prepare(
            "SELECT TOP 1 *
             FROM PRFMRCRD1
             WHERE ITEMNUM = :item_num
               AND PONUM = :po_num"
        );
        $stmt->execute([
            ':item_num' => $itemNum,
            ':po_num'   => $poNum,
        ]);
        $rowPrf = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $rowPrf = false;
    }

    if ($rowPrf) {
        $record['exists_in_prfmrcrd1'] = true;
        $record['record_status']       = 'Old Record';
        $record['REQUISITIONNUM']      = trim((string)($rowPrf['REQUISITIONNUM'] ?? $reqNo));
        $record['SEQNUM']              = (string)($rowPrf['SEQNUM'] ?? $seqNum);
        $record['ITEMNUM']             = trim((string)($rowPrf['ITEMNUM'] ?? $itemNum));
        $record['PONUM']               = trim((string)($rowPrf['PONUM'] ?? $poNum));
        $record['DATEGENERATED']       = formatDateForInput($rowPrf['DATEGENERATED'] ?? null, '1900-01-01');
        $record['DATEPRRECEIVED']      = formatDateForInput($rowPrf['DATEPRRECEIVED'] ?? null, date('Y-m-d'));
        $record['DATEPOGENERATED']     = formatDateForInput($rowPrf['DATEPOGENERATED'] ?? null, '1900-01-01');
        $record['DATEPOAPPROVED']      = formatDateForInput($rowPrf['DATEPOAPPROVED'] ?? null, '1900-01-01');
        $record['DUEDATE']             = formatDateForInput($rowPrf['DUEDATE'] ?? null, '1900-01-01');
        $record['ITEM_STATUS']         = trim((string)($rowPrf['ITEM_STATUS'] ?? '')) !== '' ? 'URGENT' : '';
        $record['REMARK']              = trim((string)($rowPrf['REMARK'] ?? ''));
    }

    // 2. ดึงรายละเอียด PR/PO จาก PURREQ + REQSTION แทน VIEW_PRFMRCRD1
    $targetItem = $record['ITEMNUM'] !== '' ? $record['ITEMNUM'] : $itemNum;
    $targetReq  = $record['REQUISITIONNUM'] !== '' ? $record['REQUISITIONNUM'] : $reqNo;
    $targetSeq  = $record['SEQNUM'] !== '' ? $record['SEQNUM'] : $seqNum;
    $targetPo   = $record['PONUM'] !== '' ? $record['PONUM'] : $poNum;

    $wherePur = [];
    $paramsPur = [];

    if ($targetReq !== '') {
        $wherePur[] = 'p.REQUISITIONNUM = :req_no';
        $paramsPur[':req_no'] = $targetReq;
    }
    if ($targetSeq !== '') {
        $wherePur[] = 'p.SEQNUM = :seq_num';
        $paramsPur[':seq_num'] = (float)$targetSeq;
    }
    if ($targetItem !== '') {
        if (isServiceCodePrefix($targetItem)) {
            $wherePur[] = '(p.SERVICECODE = :code_val OR p.ITEMNUM = :item_val)';
            $paramsPur[':code_val'] = $targetItem;
            $paramsPur[':item_val'] = $targetItem;
        } else {
            $wherePur[] = 'p.ITEMNUM = :item_val';
            $paramsPur[':item_val'] = $targetItem;
        }
    }
    if ($targetPo !== '') {
        $wherePur[] = 'p.PONUM = :po_num';
        $paramsPur[':po_num'] = $targetPo;
    }

    $rowPur = false;
    if (!empty($wherePur)) {
        $sqlPur = "SELECT TOP 1
                       p.REQUISITIONNUM,
                       p.SEQNUM,
                       p.ITEMNUM,
                       p.SERVICECODE,
                       p.PONUM,
                       p.DESCRIPTIONONPO,
                       p.QTYREQUESTED,
                       p.QTYRECEIVED,
                       p.UOP,
                       p.DUEDATE,
                       p.VENDORID,
                       p.VENDORNAME,
                       p.DATEGENERATED,
                       p.CATALOGNUM,
                       r.DEPT
                   FROM PURREQ p
                   LEFT JOIN REQSTION r ON p.REQUISITIONNUM = r.REQUISITIONNUM
                   WHERE " . implode(' AND ', $wherePur);
        $stmtPur = $conn->prepare($sqlPur);
        $stmtPur->execute($paramsPur);
        $rowPur = $stmtPur->fetch(PDO::FETCH_ASSOC);
    }

    if ($rowPur) {
        $record['REQUISITIONNUM']  = trim((string)($rowPur['REQUISITIONNUM'] ?? $record['REQUISITIONNUM']));
        $record['SEQNUM']          = (string)($rowPur['SEQNUM'] ?? $record['SEQNUM']);
        $record['ITEMNUM']         = trim((string)($rowPur['ITEMNUM'] ?? $record['ITEMNUM']));
        $record['SERVICECODE']     = trim((string)($rowPur['SERVICECODE'] ?? ''));
        $record['PONUM']           = trim((string)($rowPur['PONUM'] ?? $record['PONUM']));
        $record['CATALOGNUM']      = trim((string)($rowPur['CATALOGNUM'] ?? ''));
        $record['DESCRIPTIONONPO'] = trim((string)($rowPur['DESCRIPTIONONPO'] ?? ''));
        $record['DEPT']            = trim((string)($rowPur['DEPT'] ?? ''));
        $record['QTYREQUESTED']    = number_format((float)($rowPur['QTYREQUESTED'] ?? 0), 2, '.', '');
        $record['QTYRECEIVED']     = number_format((float)($rowPur['QTYRECEIVED'] ?? 0), 2, '.', '');
        $record['UOP']             = trim((string)($rowPur['UOP'] ?? ''));
        $record['VENDORID']        = trim((string)($rowPur['VENDORID'] ?? ''));
        $record['VENDORNAME']      = trim((string)($rowPur['VENDORNAME'] ?? ''));

        if (!empty($rowPur['DATEGENERATED'])) {
            $record['DATEGENERATED'] = formatDateForInput($rowPur['DATEGENERATED'], $record['DATEGENERATED']);
        }
        if (!$record['exists_in_prfmrcrd1'] && !empty($rowPur['DUEDATE'])) {
            $record['DUEDATE'] = formatDateForInput($rowPur['DUEDATE'], '1900-01-01');
        }
    }

    // 3. ดึง ORDERDATE จาก POHEADER
    if ($record['PONUM'] !== '') {
        $stmtPo = $conn->prepare("SELECT TOP 1 ORDERDATE FROM POHEADER WHERE PONUM = :po_num");
        $stmtPo->execute([':po_num' => $record['PONUM']]);
        $rowPo = $stmtPo->fetch(PDO::FETCH_ASSOC);
        if ($rowPo && !empty($rowPo['ORDERDATE']) && !$record['exists_in_prfmrcrd1']) {
            $record['DATEPOGENERATED'] = formatDateForInput($rowPo['ORDERDATE'], '1900-01-01');
        }
    }

    // 4. ดึง FREIGHTTERMS จาก VENDOR
    if ($record['VENDORID'] !== '') {
        $stmtVend = $conn->prepare("SELECT TOP 1 FREIGHTTERMS FROM VENDOR WHERE VENDORID = :vendor_id");
        $stmtVend->execute([':vendor_id' => $record['VENDORID']]);
        $rowVend = $stmtVend->fetch(PDO::FETCH_ASSOC);
        if ($rowVend) {
            $record['FREIGHTTERMS'] = trim((string)($rowVend['FREIGHTTERMS'] ?? ''));
        }
    }

    // 5. ดึง DATERECEIVED จาก PORECEIV
    if ($record['PONUM'] !== '' && $record['ITEMNUM'] !== '') {
        $stmtRcv = $conn->prepare(
            "SELECT TOP 1 DATERECEIVED
             FROM PORECEIV
             WHERE PONUM = :po_num
               AND ITEMNUM = :item_num"
        );
        $stmtRcv->execute([
            ':po_num'   => $record['PONUM'],
            ':item_num' => $record['ITEMNUM'],
        ]);
        $rowRcv = $stmtRcv->fetch(PDO::FETCH_ASSOC);
        if ($rowRcv && !empty($rowRcv['DATERECEIVED'])) {
            $record['DATERECEIVED'] = formatDateForInput($rowRcv['DATERECEIVED'], '');
        }
    }

    return $record;
}

/**
 * บันทึกข้อมูล (INSERT หรือ UPDATE) ลงตาราง PRFMRCRD1
 */
function saveSupplierPerformanceRecord(PDO $conn, array $input): array
{
    if (!canManageSupplierPerformance()) {
        return [
            'ok'      => false,
            'message' => 'คุณไม่มีสิทธิ์บันทึกหรือแก้ไขข้อมูล (ต้องเป็น Department AD และส่วนงาน PR หรือ ST)',
        ];
    }

    $reqNo       = strtoupper(trim((string)($input['REQUISITIONNUM'] ?? '')));
    $seqNumRaw   = trim((string)($input['SEQNUM'] ?? ''));
    $itemNum     = strtoupper(trim((string)($input['ITEMNUM'] ?? '')));
    $poNum       = strtoupper(trim((string)($input['PONUM'] ?? '')));
    $itemStatus  = strtoupper(trim((string)($input['ITEM_STATUS'] ?? ''))) === 'URGENT' ? 'URGENT' : '';
    $remark      = trim((string)($input['REMARK'] ?? ''));

    if ($reqNo === '' || $seqNumRaw === '' || !is_numeric($seqNumRaw) || $itemNum === '') {
        return [
            'ok'      => false,
            'message' => 'กรุณาระบุ Requisition No, Seq No และ Item No ให้ครบถ้วน',
        ];
    }

    $seqNum          = (float)$seqNumRaw;
    $dateGenerated   = normalizeDateForDb($input['DATEGENERATED'] ?? '', '1900-01-01');
    $datePrReceived  = normalizeDateForDb($input['DATEPRRECEIVED'] ?? '', date('Y-m-d'));
    $datePoGenerated = normalizeDateForDb($input['DATEPOGENERATED'] ?? '', '1900-01-01');
    $datePoApproved  = normalizeDateForDb($input['DATEPOAPPROVED'] ?? '', '1900-01-01');
    $dueDate         = normalizeDateForDb($input['DUEDATE'] ?? '', '1900-01-01');

    $conn->beginTransaction();
    try {
        $stmtCheck = $conn->prepare(
            "SELECT COUNT(*) AS cnt
             FROM PRFMRCRD1
             WHERE REQUISITIONNUM = :req_no
               AND SEQNUM = :seq_num
               AND ITEMNUM = :item_num"
        );
        $stmtCheck->execute([
            ':req_no'   => $reqNo,
            ':seq_num'  => $seqNum,
            ':item_num' => $itemNum,
        ]);
        $exists = ((int)($stmtCheck->fetchColumn() ?? 0)) > 0;

        if (!$exists) {
            $sql = "INSERT INTO PRFMRCRD1 (
                        REQUISITIONNUM,
                        SEQNUM,
                        ITEMNUM,
                        PONUM,
                        DATEGENERATED,
                        DATEPRRECEIVED,
                        DATEPOGENERATED,
                        DATEPOAPPROVED,
                        DUEDATE,
                        ITEM_STATUS,
                        REMARK
                    ) VALUES (
                        :req_no,
                        :seq_num,
                        :item_num,
                        :po_num,
                        :date_gen,
                        :date_pr_rcv,
                        :date_po_gen,
                        :date_po_app,
                        :due_date,
                        :item_status,
                        :remark
                    )";
        } else {
            $sql = "UPDATE PRFMRCRD1
                    SET PONUM = :po_num,
                        DATEGENERATED = :date_gen,
                        DATEPRRECEIVED = :date_pr_rcv,
                        DATEPOGENERATED = :date_po_gen,
                        DATEPOAPPROVED = :date_po_app,
                        DUEDATE = :due_date,
                        ITEM_STATUS = :item_status,
                        REMARK = :remark
                    WHERE REQUISITIONNUM = :req_no
                      AND SEQNUM = :seq_num
                      AND ITEMNUM = :item_num";
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':req_no'      => $reqNo,
            ':seq_num'     => $seqNum,
            ':item_num'    => $itemNum,
            ':po_num'      => $poNum,
            ':date_gen'    => $dateGenerated,
            ':date_pr_rcv' => $datePrReceived,
            ':date_po_gen' => $datePoGenerated,
            ':date_po_app' => $datePoApproved,
            ':due_date'    => $dueDate,
            ':item_status' => $itemStatus,
            ':remark'      => $remark,
        ]);

        $conn->commit();
        return [
            'ok'      => true,
            'mode'    => $exists ? 'updated' : 'inserted',
            'message' => $exists ? 'อัปเดตข้อมูลเรียบร้อยแล้ว' : 'บันทึกข้อมูลใหม่เรียบร้อยแล้ว',
        ];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        return [
            'ok'      => false,
            'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage(),
        ];
    }
}

/**
 * ลบข้อมูลออกจาก PRFMRCRD1
 */
function deleteSupplierPerformanceRecord(PDO $conn, array $input): array
{
    if (!canManageSupplierPerformance()) {
        return [
            'ok'      => false,
            'message' => 'คุณไม่มีสิทธิ์ลบข้อมูล (ต้องเป็น Department AD และส่วนงาน PR หรือ ST)',
        ];
    }

    $reqNo     = strtoupper(trim((string)($input['REQUISITIONNUM'] ?? '')));
    $seqNumRaw = trim((string)($input['SEQNUM'] ?? ''));
    $itemNum   = strtoupper(trim((string)($input['ITEMNUM'] ?? '')));

    if ($reqNo === '' || $seqNumRaw === '' || !is_numeric($seqNumRaw) || $itemNum === '') {
        return [
            'ok'      => false,
            'message' => 'ข้อมูลคีย์หลักไม่ครบถ้วนสำหรับการลบ',
        ];
    }

    try {
        $stmt = $conn->prepare(
            "DELETE FROM PRFMRCRD1
             WHERE REQUISITIONNUM = :req_no
               AND SEQNUM = :seq_num
               AND ITEMNUM = :item_num"
        );
        $stmt->execute([
            ':req_no'   => $reqNo,
            ':seq_num'  => (float)$seqNumRaw,
            ':item_num' => $itemNum,
        ]);

        return [
            'ok'      => true,
            'message' => 'ลบข้อมูลเรียบร้อยแล้ว',
        ];
    } catch (Throwable $e) {
        return [
            'ok'      => false,
            'message' => 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $e->getMessage(),
        ];
    }
}

// รองรับการเรียกใช้งานผ่าน AJAX / JSON โดยตรงจากหน้าบ้าน
if (isset($_GET['action']) || (isset($_POST['action']) && basename($_SERVER['SCRIPT_FILENAME']) === 'supplier_preformance_model.php')) {
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION['ID'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Session expired']);
        exit;
    }

    if (!isset($conn) || !($conn instanceof PDO)) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Database connection failed']);
        exit;
    }

    $action = trim((string)($_POST['action'] ?? $_GET['action'] ?? ''));

    switch ($action) {
        case 'detail':
            $data = getSupplierPerformanceDetail(
                $conn,
                (string)($_GET['req_no'] ?? $_POST['req_no'] ?? ''),
                (string)($_GET['seq_num'] ?? $_POST['seq_num'] ?? ''),
                (string)($_GET['item_num'] ?? $_POST['item_num'] ?? ''),
                (string)($_GET['po_num'] ?? $_POST['po_num'] ?? '')
            );
            echo json_encode(['ok' => true, 'data' => $data]);
            break;

        case 'save':
            echo json_encode(saveSupplierPerformanceRecord($conn, $_POST));
            break;

        case 'delete':
            echo json_encode(deleteSupplierPerformanceRecord($conn, $_POST));
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Invalid action']);
            break;
    }
    exit;
}