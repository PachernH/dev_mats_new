<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php';

$journalType = isset($_GET['type']) ? strtoupper(trim($_GET['type'])) : '';
$period      = isset($_GET['period']) ? trim($_GET['period']) : '';
$journalNo   = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

if ($journalType === '' || $period === '' || $journalNo === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุ Journal Type, Period และ Journal No. ให้ครบถ้วน'], JSON_UNESCAPED_UNICODE);
    exit();
}

// ฟังก์ชันแปลงตัวเลขเป็นตัวอักษรภาษาอังกฤษ (เทียบเท่า ConvertLetter ใน VB)
function numberToEnglishWords($number) {
    $number = round((float)$number, 2);
    $parts = explode('.', number_format($number, 2, '.', ''));
    $baht = (int)$parts[0];
    $satang = (int)$parts[1];

    $words = [
        0 => '', 1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR', 5 => 'FIVE',
        6 => 'SIX', 7 => 'SEVEN', 8 => 'EIGHT', 9 => 'NINE', 10 => 'TEN',
        11 => 'ELEVEN', 12 => 'TWELVE', 13 => 'THIRTEEN', 14 => 'FOURTEEN',
        15 => 'FIFTEEN', 16 => 'SIXTEEN', 17 => 'SEVENTEEN', 18 => 'EIGHTEEN', 19 => 'NINETEEN'
    ];
    $tens = [2 => 'TWENTY', 3 => 'THIRTY', 4 => 'FORTY', 5 => 'FIFTY', 6 => 'SIXTY', 7 => 'SEVENTY', 8 => 'EIGHTY', 9 => 'NINETY'];

    $convertChunk = function($n) use (&$convertChunk, $words, $tens) {
        $str = '';
        if ($n >= 100) {
            $str .= $words[(int)($n / 100)] . ' HUNDRED ';
            $n %= 100;
        }
        if ($n >= 20) {
            $str .= $tens[(int)($n / 10)] . ' ';
            $n %= 10;
        }
        if ($n > 0) {
            $str .= $words[$n] . ' ';
        }
        return trim($str);
    };

    $scales = ['', 'THOUSAND', 'MILLION', 'BILLION'];
    $result = '';
    if ($baht === 0) {
        $result = 'ZERO';
    } else {
        $scaleIdx = 0;
        while ($baht > 0) {
            $chunk = $baht % 1000;
            if ($chunk > 0) {
                $chunkWord = $convertChunk($chunk);
                $result = trim($chunkWord . ' ' . $scales[$scaleIdx] . ' ' . $result);
            }
            $baht = (int)($baht / 1000);
            $scaleIdx++;
        }
    }

    if ($satang > 0) {
        $satangWord = $convertChunk($satang);
        return trim($result . ' AND SATANG ' . $satangWord . ' ONLY');
    }
    return trim($result . ' ONLY');
}

// ฟังก์ชันแปลงตัวเลขเป็นตัวอักษรภาษาไทย (เทียบเท่า CnvThai ใน VB)
function numberToThaiBaht($number) {
    $number = number_format((float)$number, 2, '.', '');
    [$integer, $fraction] = explode('.', $number);
    $txtNum = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
    $txtDigit = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน'];

    $convert = function($strNum) use ($txtNum, $txtDigit) {
        $len = strlen($strNum);
        $res = '';
        for ($i = 0; $i < $len; $i++) {
            $n = (int)$strNum[$i];
            $pos = $len - $i - 1;
            if ($n !== 0) {
                if ($pos === 0 && $n === 1 && $len > 1) $res .= 'เอ็ด';
                elseif ($pos === 1 && $n === 2) $res .= 'ยี่';
                elseif ($pos === 1 && $n === 1) $res .= '';
                else $res .= $txtNum[$n];
                $res .= $txtDigit[$pos];
            }
        }
        return $res;
    };

    $bahtText = ((int)$integer === 0) ? 'ศูนย์บาท' : $convert($integer) . 'บาท';
    if ((int)$fraction === 0) {
        return $bahtText . 'ถ้วน';
    }
    return $bahtText . $convert($fraction) . 'สตางค์';
}

function fmtDateEn($val) {
    if (!$val) return '';
    if ($val instanceof DateTime) return $val->format('d-F-Y');
    $ts = strtotime($val);
    return $ts ? date('d-F-Y', $ts) : (string)$val;
}

try {
    if (!isset($conn) || !($conn instanceof PDO)) {
        throw new Exception('ไม่พบตัวแปรการเชื่อมต่อฐานข้อมูล $conn (PDO) กรุณาตรวจสอบไฟล์ dbcon_mats-new.php');
    }

    // =========================================================================
    // 1. ดึงข้อมูล Voucher (PV = PMNTFORM1, JV = PMNTFORM3)
    // =========================================================================
    $header = null;
    $voucherItems = [];
    $cashBank = ['code' => '', 'name' => '', 'net_amount' => 0, 'str_amount1' => '', 'str_amount2' => ''];

    if ($journalType === 'PV') {
        $sql = "SELECT A.JOURNAL_TYPE, A.JOURNAL_PERIOD, A.JOURNAL_NO, A.JOURNAL_ITEM, A.ACCOUNT_CODE, A.ACCOUNT_NAME,
                       A.INVOICE_NO, A.COST_CENTER, A.EXPENSE_CATEGORY, A.DEBIT_CREDIT, A.EXCLUDEVAT_AMOUNT,
                       A.TAX_PERCENT, A.AMOUNT, A.CHECK_ITEM,
                       B.CSTMSPPL_ID, B.DEPARTMENT, B.CASH_FLOW, B.CHEQUE_NO, B.TRANSACTION_DATE, B.DUE_DATE, B.REMARK,
                       C.EN_COMPANY
                FROM JRNLVCHR20 A
                INNER JOIN JRNLVCHR10 B ON A.JOURNAL_TYPE = B.JOURNAL_TYPE AND A.JOURNAL_PERIOD = B.JOURNAL_PERIOD AND A.JOURNAL_NO = B.JOURNAL_NO
                INNER JOIN CSSPMSTR22 C ON B.CSTMSPPL_ID = C.CSTMSPPL_ID
                WHERE A.JOURNAL_TYPE = ? AND A.JOURNAL_PERIOD = ? AND A.JOURNAL_NO = ?
                ORDER BY A.JOURNAL_ITEM ASC";
    } else {
        $sql = "SELECT A.JOURNAL_TYPE, A.JOURNAL_PERIOD, A.JOURNAL_NO, A.JOURNAL_ITEM, A.ACCOUNT_CODE, A.ACCOUNT_NAME,
                       A.DEBIT_CREDIT, A.EXCLUDEVAT_AMOUNT, A.TAX_PERCENT, A.AMOUNT,
                       B.CASH_FLOW, B.TRANSACTION_DATE, B.REMARK
                FROM JRNLVCHR20 A
                INNER JOIN JRNLVCHR10 B ON A.JOURNAL_TYPE = B.JOURNAL_TYPE AND A.JOURNAL_PERIOD = B.JOURNAL_PERIOD AND A.JOURNAL_NO = B.JOURNAL_NO
                WHERE A.JOURNAL_TYPE = ? AND A.JOURNAL_PERIOD = ? AND A.JOURNAL_NO = ?
                ORDER BY A.JOURNAL_ITEM ASC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute([$journalType, $period, $journalNo]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        if ($header === null) {
            $header = [
                'journal_type'     => $journalType,
                'journal_period'   => $period,
                'journal_no'       => $row['JOURNAL_NO'],
                'transaction_date' => fmtDateEn($row['TRANSACTION_DATE'] ?? null),
                'due_date'         => fmtDateEn($row['DUE_DATE'] ?? null),
                'en_company'       => trim($row['EN_COMPANY'] ?? ''),
                'department'       => trim($row['DEPARTMENT'] ?? ''),
                'cash_flow'        => trim($row['CASH_FLOW'] ?? ''),
                'cheque_no'        => trim($row['CHEQUE_NO'] ?? ''),
                'remark'           => trim($row['REMARK'] ?? ''),
                'issue_date'       => date('d-F-Y')
            ];
        }

        if ($journalType === 'PV') {
            $checkItem = trim($row['CHECK_ITEM'] ?? '');
            if ($checkItem === 'C') {
                $netAmt = (float)($row['AMOUNT'] ?? 0);
                $fullWords = numberToEnglishWords($netAmt);
                $pos1 = strpos($fullWords, 'AND SATANG');
                $pos2 = strpos($fullWords, 'ONLY');
                $s1 = $fullWords;
                $s2 = '';
                if ($pos2 !== false && $pos2 > 67) {
                    if ($pos1 !== false && $pos1 > 70) {
                        $s1 = substr($fullWords, 0, 70);
                        $s2 = substr($fullWords, 69);
                    } elseif ($pos1 !== false && $pos1 > 0) {
                        $s1 = substr($fullWords, 0, $pos1);
                        $s2 = substr($fullWords, $pos1);
                    }
                }
                $cashBank = [
                    'code'        => trim($row['ACCOUNT_CODE'] ?? ''),
                    'name'        => trim($row['ACCOUNT_NAME'] ?? ''),
                    'net_amount'  => $netAmt,
                    'str_amount1' => trim($s1),
                    'str_amount2' => trim($s2)
                ];
            } else {
                $voucherItems[] = [
                    'journal_item'      => trim($row['JOURNAL_ITEM'] ?? ''),
                    'invoice_no'        => trim($row['INVOICE_NO'] ?? ''),
                    'account_code'      => trim($row['ACCOUNT_CODE'] ?? ''),
                    'cost_center'       => trim($row['COST_CENTER'] ?? ''),
                    'account_name'      => trim($row['ACCOUNT_NAME'] ?? ''),
                    'debit_credit'      => trim($row['DEBIT_CREDIT'] ?? ''),
                    'excludevat_amount' => (float)($row['EXCLUDEVAT_AMOUNT'] ?? 0),
                    'tax_percent'       => (float)($row['TAX_PERCENT'] ?? 0),
                    'amount'            => (float)($row['AMOUNT'] ?? 0),
                ];
            }
        } else {
            $dc = trim($row['DEBIT_CREDIT'] ?? '');
            $amt = (float)($row['AMOUNT'] ?? 0);
            $voucherItems[] = [
                'journal_item'      => trim($row['JOURNAL_ITEM'] ?? ''),
                'account_code'      => trim($row['ACCOUNT_CODE'] ?? ''),
                'account_name'      => trim($row['ACCOUNT_NAME'] ?? ''),
                'excludevat_amount' => (float)($row['EXCLUDEVAT_AMOUNT'] ?? 0),
                'tax_percent'       => (float)($row['TAX_PERCENT'] ?? 0),
                'debit_amount'      => ($dc === 'D') ? $amt : 0,
                'credit_amount'     => ($dc === 'D') ? 0 : $amt,
            ];
        }
    }

    if ($header === null) {
        echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูลเอกสาร {$journalNo} ในงวด {$period}"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    // =========================================================================
    // 2. ดึงข้อมูล 50 ทวิ (PMNTFORM2) เฉพาะเมื่อ EXPENSE_CATEGORY <> ''
    // =========================================================================
    $wht = null;
    $sqlWht = "SELECT A.JOURNAL_ITEM, A.TAXDEDUCT_NO, A.TAX_CATEGORY, A.EXPENSE_CATEGORY, A.DEBIT_CREDIT,
                      A.EXCLUDEVAT_AMOUNT, A.TAX_PERCENT, A.AMOUNT,
                      B.DUE_DATE, B.TOTAL_EXCLUDEVATAMOUNT, B.TOTAL_TAXAMOUNT, B.PAY_CONDITION,
                      C.TAX_REGISTRATION, C.TH_COMPANY, C.TH_ADDRESS1, C.TH_ADDRESS2
               FROM JRNLVCHR20 A
               INNER JOIN JRNLVCHR10 B ON A.JOURNAL_TYPE = B.JOURNAL_TYPE AND A.JOURNAL_PERIOD = B.JOURNAL_PERIOD AND A.JOURNAL_NO = B.JOURNAL_NO
               INNER JOIN CSSPMSTR22 C ON B.CSTMSPPL_ID = C.CSTMSPPL_ID
               WHERE A.JOURNAL_TYPE = ? AND A.JOURNAL_PERIOD = ? AND A.JOURNAL_NO = ? AND A.EXPENSE_CATEGORY <> ''
               ORDER BY A.JOURNAL_ITEM ASC";

    $stmtWht = $conn->prepare($sqlWht);
    $stmtWht->execute([$journalType, $period, $journalNo]);
    $whtRows = $stmtWht->fetchAll(PDO::FETCH_ASSOC);

    if (count($whtRows) > 0) {
        $first = $whtRows[0];
        $taxReg = trim($first['TAX_REGISTRATION'] ?? '');
        $taxType = (strlen($taxReg) === 10) ? '02' : '01';

        $slots = [
            0 => ['label' => '', 'date' => '', 'base' => 0, 'tax' => 0],
            1 => ['label' => '', 'date' => '', 'base' => 0, 'tax' => 0],
            2 => ['label' => '', 'date' => '', 'base' => 0, 'tax' => 0],
            3 => ['label' => '', 'date' => '', 'base' => 0, 'tax' => 0],
        ];
        $n = 2;
        foreach ($whtRows as $r) {
            $cat = trim($r['EXPENSE_CATEGORY'] ?? '');
            if ($cat === '') continue;
            $pct = (float)($r['TAX_PERCENT'] ?? 0);
            $entry = [
                'label' => $cat . ' ' . $pct . ' %',
                'date'  => fmtDateEn($r['DUE_DATE'] ?? null),
                'base'  => (float)($r['EXCLUDEVAT_AMOUNT'] ?? 0),
                'tax'   => (float)($r['AMOUNT'] ?? 0),
            ];
            if ($cat === 'ค่าระวางสินค้า') {
                $slots[3] = $entry;
            } elseif ($n >= 0) {
                $slots[$n] = $entry;
                $n--;
            }
        }

        $totalTaxAmt = (float)($first['TOTAL_TAXAMOUNT'] ?? 0);
        $wht = [
            'tax_deduct_no'       => trim($first['TAXDEDUCT_NO'] ?? ''),
            'tax_type'            => $taxType,
            'tax_category'        => trim($first['TAX_CATEGORY'] ?? ''),
            'tax_registration'    => $taxReg,
            'th_company'          => trim($first['TH_COMPANY'] ?? ''),
            'th_address'          => trim(($first['TH_ADDRESS1'] ?? '') . ' ' . ($first['TH_ADDRESS2'] ?? '')),
            'pay_condition'       => (int)($first['PAY_CONDITION'] ?? 1),
            'total_exclude_vat'   => (float)($first['TOTAL_EXCLUDEVATAMOUNT'] ?? 0),
            'total_tax_amount'    => $totalTaxAmt,
            'total_tax_thai_text' => numberToThaiBaht($totalTaxAmt),
            'items'               => $slots
        ];
    }

    echo json_encode([
        'status'        => 'success',
        'header'        => $header,
        'cash_bank'     => $cashBank,
        'voucher_items' => $voucherItems,
        'wht'           => $wht
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database Error: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}