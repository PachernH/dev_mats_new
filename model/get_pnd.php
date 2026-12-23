<?php
session_start();
if (!isset($_SESSION['ID'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Session expired. กรุณาเข้าสู่ระบบใหม่']);
    exit();
}

include '../dbcon_mats-new.php';

/**
 * แปลงข้อความภาษาไทยจาก Windows-874 / TIS-620 เป็น UTF-8
 */
function toUtf8($val) {
    if ($val === null) return '';
    $str = (string)$val;
    if (mb_check_encoding($str, 'UTF-8')) {
        return trim($str);
    }
    $converted = @iconv('Windows-874', 'UTF-8//IGNORE', $str);
    if ($converted === false) {
        $converted = @iconv('TIS-620', 'UTF-8//IGNORE', $str);
    }
    return trim($converted !== false ? $converted : $str);
}

$period = isset($_GET['period']) ? trim($_GET['period']) : '';
$taxCategory = isset($_GET['tax_category']) ? trim($_GET['tax_category']) : '53';
$action = isset($_GET['action']) ? trim($_GET['action']) : 'json';

if ($period === '' || !in_array($taxCategory, ['3', '53'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'พารามิเตอร์ไม่ถูกต้อง']);
    exit();
}

try {
    // -------------------------------------------------------------
    // โหมด Export Text File (.txt) สำหรับอัปโหลดกรมสรรพากร (RD Prep)
    // -------------------------------------------------------------
    if ($action === 'export_txt') {
        $sqlTxt = "
            SELECT
                A.JOURNAL_TYPE, A.JOURNAL_PERIOD, A.JOURNAL_NO, A.JOURNAL_ITEM, A.TAXDEDUCT_NO,
                A.TAX_CATEGORY, A.EXPENSE_CATEGORY, A.DEBIT_CREDIT, A.EXCLUDEVAT_AMOUNT,
                A.TAX_PERCENT, A.AMOUNT,
                B.CSTMSPPL_ID, B.DUE_DATE, B.TOTAL_EXCLUDEVATAMOUNT, B.TOTAL_TAXAMOUNT,
                C.TAX_REGISTRATION, C.BRANCH, C.TH_TITLE_COMPANY, C.TH_COMPANY_NAME,
                C.TH_NAME_ADDRESS, C.TH_ROOM_ADDRESS, C.TH_CLASS_ADDRESS, C.TH_NUM_ADDRESS,
                C.TH_MOO, C.TH_SOI, C.TH_ROAD, C.TH_TUMBON, C.TH_AUMPER, C.TH_CITY, C.TH_POSTCODE
            FROM JRNLVCHR20 A
            INNER JOIN JRNLVCHR10 B
                ON A.JOURNAL_TYPE = B.JOURNAL_TYPE
                AND A.JOURNAL_PERIOD = B.JOURNAL_PERIOD
                AND A.JOURNAL_NO = B.JOURNAL_NO
            INNER JOIN CSSPMSTR22 C
                ON B.CSTMSPPL_ID = C.CSTMSPPL_ID
            WHERE A.JOURNAL_PERIOD = :period
              AND A.TAX_CATEGORY = :tax_category
              AND A.EXPENSE_CATEGORY <> ''
            ORDER BY A.TAXDEDUCT_NO ASC, A.JOURNAL_NO ASC, A.JOURNAL_ITEM ASC
        ";

        $stmt = $conn->prepare($sqlTxt);
        $stmt->execute([
            ':period' => $period,
            ':tax_category' => $taxCategory
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            header('Content-Type: text/plain; charset=utf-8');
            echo "ไม่พบข้อมูลสำหรับงวด {$period} ภ.ง.ด. {$taxCategory}";
            exit();
        }

        $filename = "{$period}PND{$taxCategory}.txt";
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $intItem = 1;
        foreach ($rows as $r) {
            $dueDate = '01/01/1900';
            if (!empty($r['DUE_DATE'])) {
                $ts = strtotime($r['DUE_DATE']);
                if ($ts !== false) {
                    $dueDate = date('d/m/Y', $ts);
                }
            }

            $fields = [
                $intItem,
                toUtf8($r['TAX_REGISTRATION']),
                toUtf8($r['BRANCH']),
                toUtf8($r['TH_TITLE_COMPANY']),
                toUtf8($r['TH_COMPANY_NAME']),
                toUtf8($r['TH_NAME_ADDRESS']),
                toUtf8($r['TH_ROOM_ADDRESS']),
                toUtf8($r['TH_CLASS_ADDRESS']),
                toUtf8($r['TH_NUM_ADDRESS']),
                toUtf8($r['TH_MOO']),
                toUtf8($r['TH_SOI']),
                toUtf8($r['TH_ROAD']),
                toUtf8($r['TH_TUMBON']),
                toUtf8($r['TH_AUMPER']),
                toUtf8($r['TH_CITY']),
                toUtf8($r['TH_POSTCODE']),
                $dueDate,
                toUtf8($r['EXPENSE_CATEGORY']),
                number_format((float)($r['TAX_PERCENT'] ?? 0), 2, '.', ''),
                number_format((float)($r['EXCLUDEVAT_AMOUNT'] ?? 0), 2, '.', ''),
                number_format((float)($r['AMOUNT'] ?? 0), 2, '.', ''),
                '1'
            ];

            echo implode('|', $fields) . "\r\n";
            $intItem++;
        }
        exit();
    }

    // -------------------------------------------------------------
    // โหมด JSON สำหรับแสดง Preview รายงานและ Export Excel
    // -------------------------------------------------------------
    header('Content-Type: application/json; charset=utf-8');

    $sql = "
        SELECT
            A.JOURNAL_TYPE, A.JOURNAL_PERIOD, A.JOURNAL_NO, A.JOURNAL_ITEM, A.TAXDEDUCT_NO,
            A.TAX_CATEGORY, A.EXPENSE_CATEGORY, A.DEBIT_CREDIT, A.EXCLUDEVAT_AMOUNT,
            A.TAX_PERCENT, A.AMOUNT,
            B.CSTMSPPL_ID, B.DUE_DATE, B.TOTAL_EXCLUDEVATAMOUNT, B.TOTAL_TAXAMOUNT, B.PAY_CONDITION,
            C.TAX_REGISTRATION, C.TH_COMPANY, C.TH_ADDRESS1, C.TH_ADDRESS2
        FROM JRNLVCHR20 A
        INNER JOIN JRNLVCHR10 B
            ON A.JOURNAL_TYPE = B.JOURNAL_TYPE
            AND A.JOURNAL_PERIOD = B.JOURNAL_PERIOD
            AND A.JOURNAL_NO = B.JOURNAL_NO
        INNER JOIN CSSPMSTR22 C
            ON B.CSTMSPPL_ID = C.CSTMSPPL_ID
        WHERE A.JOURNAL_PERIOD = :period
          AND A.TAX_CATEGORY = :tax_category
          AND A.EXPENSE_CATEGORY <> ''
        ORDER BY A.TAXDEDUCT_NO ASC, A.JOURNAL_NO ASC, A.JOURNAL_ITEM ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':period' => $period,
        ':tax_category' => $taxCategory
    ]);
    $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rawRows)) {
        echo json_encode([
            'status' => 'error',
            'message' => "ไม่พบข้อมูล ภ.ง.ด. {$taxCategory} สำหรับงวด {$period}"
        ]);
        exit();
    }

    // จัดกลุ่มตาม JOURNAL_NO (แก้ไขบั๊ก PAY_CONDITION ให้ดึงจากเอกสารตัวเอง)
    $grouped = [];
    foreach ($rawRows as $r) {
        $jNo = toUtf8($r['JOURNAL_NO']);
        $dueDateFormatted = '';
        if (!empty($r['DUE_DATE'])) {
            $ts = strtotime($r['DUE_DATE']);
            if ($ts !== false) {
                $dueDateFormatted = date('d/m/Y', $ts);
            }
        }

        if (!isset($grouped[$jNo])) {
            $taxReg = preg_replace('/\D/', '', toUtf8($r['TAX_REGISTRATION']));
            $grouped[$jNo] = [
                'journal_no' => $jNo,
                'taxdeduct_no' => toUtf8($r['TAXDEDUCT_NO']),
                'tax_registration' => toUtf8($r['TAX_REGISTRATION']),
                'tax_reg_digits' => str_split(substr(str_pad($taxReg, 13, ' '), 0, 13)),
                'tax_reg_type' => (strlen(toUtf8($r['TAX_REGISTRATION'])) === 10) ? '02' : '01',
                'th_company' => toUtf8($r['TH_COMPANY']),
                'th_address1' => toUtf8($r['TH_ADDRESS1']),
                'th_address2' => toUtf8($r['TH_ADDRESS2']),
                'due_date' => $dueDateFormatted,
                'pay_condition' => ($r['PAY_CONDITION'] !== null && $r['PAY_CONDITION'] !== '') ? (string)$r['PAY_CONDITION'] : '1',
                'total_excludevat' => (float)($r['TOTAL_EXCLUDEVATAMOUNT'] ?? 0),
                'total_taxamount' => (float)($r['TOTAL_TAXAMOUNT'] ?? 0),
                'items' => []
            ];
        }

        $grouped[$jNo]['items'][] = [
            'expense_category' => toUtf8($r['EXPENSE_CATEGORY']),
            'tax_percent' => (float)($r['TAX_PERCENT'] ?? 0),
            'excludevat_amount' => (float)($r['EXCLUDEVAT_AMOUNT'] ?? 0),
            'tax_amount' => (float)($r['AMOUNT'] ?? 0)
        ];
    }

    $records = array_values($grouped);

    // แบ่งหน้าใบแนบ หน้าละ 8 รายการ พร้อมคำนวณยอดรวมประจำหน้า และยอดสะสม
    $pageSize = 8;
    $pages = [];
    $grandTotalExcludeVat = 0;
    $grandTotalTaxAmount = 0;

    $totalRecords = count($records);
    $totalPages = (int)ceil($totalRecords / $pageSize);

    for ($p = 0; $p < $totalPages; $p++) {
        $slice = array_slice($records, $p * $pageSize, $pageSize);
        $pageExcludeVat = 0;
        $pageTaxAmount = 0;

        foreach ($slice as $rec) {
            foreach ($rec['items'] as $it) {
                $pageExcludeVat += $it['excludevat_amount'];
                $pageTaxAmount += $it['tax_amount'];
            }
        }

        $grandTotalExcludeVat += $pageExcludeVat;
        $grandTotalTaxAmount += $pageTaxAmount;

        $pages[] = [
            'page_no' => $p + 1,
            'total_pages' => $totalPages,
            'records' => $slice,
            'page_excludevat' => round($pageExcludeVat, 2),
            'page_taxamount' => round($pageTaxAmount, 2),
            'accu_excludevat' => round($grandTotalExcludeVat, 2),
            'accu_taxamount' => round($grandTotalTaxAmount, 2)
        ];
    }

    // แปลงเดือน/ปี พ.ศ.
    $thaiMonths = [
        '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม', '04' => 'เมษายน',
        '05' => 'พฤษภาคม', '06' => 'มิถุนายน', '07' => 'กรกฎาคม', '08' => 'สิงหาคม',
        '09' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
    ];
    $yy = (int)substr($period, 0, 2);
    $mm = substr($period, 2, 2);
    $beYear = ($yy < 40) ? (2000 + $yy + 543) : (2500 + $yy);

    echo json_encode([
        'status' => 'success',
        'meta' => [
            'period' => $period,
            'period_month' => $mm,
            'period_month_name' => $thaiMonths[$mm] ?? '',
            'period_year_be' => $beYear,
            'tax_category' => $taxCategory,
            'print_day' => date('d'),
            'print_month_name' => $thaiMonths[date('m')] ?? '',
            'print_year_be' => (int)date('Y') + 543,
            'total_records' => $totalRecords,
            'total_pages' => $totalPages,
            'grand_total_excludevat' => round($grandTotalExcludeVat, 2),
            'grand_total_taxamount' => round($grandTotalTaxAmount, 2)
        ],
        'pages' => $pages,
        'records' => $records
    ]);

} catch (PDOException $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
}