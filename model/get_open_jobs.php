<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php';

function toUtf8($str) {
    if ($str === null) return '';
    return @iconv('WINDOWS-874', 'UTF-8//IGNORE', trim($str));
}

function toWin874($str) {
    if ($str === null || $str === '') return '';
    return @iconv('UTF-8', 'WINDOWS-874//IGNORE', trim($str));
}

$search = isset($_GET['q']) ? trim($_GET['q']) : '';

try {
    $params = [];

    if ($search !== '') {
        // กรณีค้นหา: ค้นจากฐานข้อมูลทั้งหมด (ไม่จำกัด 200 รายการ และไม่ติดเงื่อนไข > 500)
        $sql = "
            SELECT TOP 200
                A.JOB_ORDER,
                A.SALEORDER_NO,
                A.ALLOY,
                A.TEMPER,
                A.GRADE,
                ISNULL(A.THICKNESS, 0) AS THICKNESS,
                ISNULL(A.WIDTH, 0) AS WIDTH,
                CONVERT(VARCHAR(10), A.SCHEDULE_DATE, 23) AS ETD_DATE,
                ISNULL(A.JOB_RELEASEWEIGHT, 0) AS JOB_RELEASEWEIGHT,
                ISNULL(A.SCHEDULE_WEIGHT, 0) AS SCHEDULE_WEIGHT,
                ISNULL(A.JOB_COLDMILLWEIGHT, 0) AS JOB_COLDMILLWEIGHT,
                A.JOB_REMARK,
                C.CSTMSPPL_ID
            FROM JOBORDER1 AS A
            LEFT JOIN CSTMORDR1 AS C ON RTRIM(LTRIM(A.SALEORDER_NO)) = RTRIM(LTRIM(C.SALEORDER_NO))
            WHERE A.JOB_STATUS = 'OP'
              AND A.JOB_WORKPROCESS LIKE '%CM%'
              AND (
                  A.JOB_ORDER LIKE :q1
                  OR A.ALLOY LIKE :q2
                  OR A.GRADE LIKE :q3
                  OR C.CSTMSPPL_ID LIKE :q4
              )
            ORDER BY A.JOB_ORDER DESC, A.SCHEDULE_DATE DESC
        ";
        $kw = '%' . toWin874($search) . '%';
        $params = [':q1' => $kw, ':q2' => $kw, ':q3' => $kw, ':q4' => $kw];
    } else {
        // กรณีเปิดหน้าแรก: แสดง 200 รายการล่าสุด โดย (JOB_RELEASEWEIGHT - JOB_COLDMILLWEIGHT) > 500
        $sql = "
            SELECT TOP 200
                A.JOB_ORDER,
                A.SALEORDER_NO,
                A.ALLOY,
                A.TEMPER,
                A.GRADE,
                ISNULL(A.THICKNESS, 0) AS THICKNESS,
                ISNULL(A.WIDTH, 0) AS WIDTH,
                CONVERT(VARCHAR(10), A.SCHEDULE_DATE, 23) AS ETD_DATE,
                ISNULL(A.JOB_RELEASEWEIGHT, 0) AS JOB_RELEASEWEIGHT,
                ISNULL(A.SCHEDULE_WEIGHT, 0) AS SCHEDULE_WEIGHT,
                ISNULL(A.JOB_COLDMILLWEIGHT, 0) AS JOB_COLDMILLWEIGHT,
                A.JOB_REMARK,
                C.CSTMSPPL_ID
            FROM JOBORDER1 AS A
            LEFT JOIN CSTMORDR1 AS C ON RTRIM(LTRIM(A.SALEORDER_NO)) = RTRIM(LTRIM(C.SALEORDER_NO))
            WHERE A.JOB_STATUS = 'OP'
              AND A.JOB_WORKPROCESS LIKE '%CM%'
              AND ISNULL((A.JOB_RELEASEWEIGHT - A.JOB_COLDMILLWEIGHT), 0) > 500
            ORDER BY A.JOB_ORDER DESC, A.SCHEDULE_DATE DESC
        ";
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $list = [];

    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rel = (float)$r['JOB_RELEASEWEIGHT'];
        $sch = (float)$r['SCHEDULE_WEIGHT'];
        $act = (float)$r['JOB_COLDMILLWEIGHT'];

        $list[] = [
            'job_order'      => trim($r['JOB_ORDER']),
            'alloy'          => toUtf8($r['ALLOY']),
            'temper'         => toUtf8($r['TEMPER']),
            'grade'          => toUtf8($r['GRADE']),
            'thickness'      => (float)$r['THICKNESS'],
            'width'          => (float)$r['WIDTH'],
            'etd_date'       => $r['ETD_DATE'],
            'customer'       => toUtf8($r['CSTMSPPL_ID']),
            'release_weight' => $rel,
            'planned_weight' => $sch,
            'actual_weight'  => $act,
            'remain_weight'  => max(0, $rel - $act),
            'remark'         => toUtf8($r['JOB_REMARK'])
        ];
    }

    echo json_encode(['status' => 'success', 'data' => $list]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>