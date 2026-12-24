<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../dbcon_mats-new.php';

$code = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณากรอกเลขที่ Sale Confirmation / Sale Order No.']);
    exit();
}

// ฟังก์ชันแปลงจำนวนเงินเป็นตัวอักษรภาษาอังกฤษ (แทน ConvertLetter ใน VB)
function numberToWordsEn($number) {
    $words = [
        0 => '', 1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR', 5 => 'FIVE',
        6 => 'SIX', 7 => 'SEVEN', 8 => 'EIGHT', 9 => 'NINE', 10 => 'TEN',
        11 => 'ELEVEN', 12 => 'TWELVE', 13 => 'THIRTEEN', 14 => 'FOURTEEN', 15 => 'FIFTEEN',
        16 => 'SIXTEEN', 17 => 'SEVENTEEN', 18 => 'EIGHTEEN', 19 => 'NINETEEN',
        20 => 'TWENTY', 30 => 'THIRTY', 40 => 'FORTY', 50 => 'FIFTY',
        60 => 'SIXTY', 70 => 'SEVENTY', 80 => 'EIGHTY', 90 => 'NINETY'
    ];
    $units = ['', 'THOUSAND', 'MILLION', 'BILLION'];

    $number = (int)$number;
    if ($number === 0) return 'ZERO';

    $parts = [];
    $unitIdx = 0;
    while ($number > 0) {
        $chunk = $number % 1000;
        if ($chunk > 0) {
            $chunkWords = [];
            if ($chunk >= 100) {
                $chunkWords[] = $words[(int)($chunk / 100)] . ' HUNDRED';
                $chunk %= 100;
            }
            if ($chunk >= 20) {
                $ten = (int)($chunk / 10) * 10;
                $one = $chunk % 10;
                $chunkWords[] = $words[$ten] . ($one > 0 ? ' ' . $words[$one] : '');
            } elseif ($chunk > 0) {
                $chunkWords[] = $words[$chunk];
            }
            $text = implode(' ', $chunkWords);
            if ($units[$unitIdx] !== '') {
                $text .= ' ' . $units[$unitIdx];
            }
            array_unshift($parts, $text);
        }
        $number = (int)($number / 1000);
        $unitIdx++;
    }
    return implode(' ', $parts);
}

function convertAmountToWords($amount, $currency, $subCurrency, $subCurrencyType) {
    $amount = round((float)$amount, 2);
    if ($amount <= 0) {
        return trim($currency);
    }
    $intPart = (int)floor($amount);
    $decPart = (int)round(($amount - $intPart) * 100);
    if ($decPart === 100) {
        $intPart++;
        $decPart = 0;
    }

    $result = trim($currency . ' ' . numberToWordsEn($intPart));
    if ($decPart > 0) {
        $subName = trim($subCurrency !== '' ? $subCurrency : 'CENTS');
        $result .= ' AND ' . numberToWordsEn($decPart) . ' ' . $subName;
    }
    $result .= ' ONLY';
    return $result;
}

try {
    $sql = "
        SELECT 
            A.SALEORDER_NO,
            A.SALEORDER_ITEM,
            B.SALEORDER_DATE,
            B.INTENDSHIP_DATE,
            B.CSTMSPPL_ID,
            B.CURRENCY_ID,
            B.CTM1_PONO,
            B.PAYMENT_ID,
            B.SHIPMENT_ID,
            B.CTM1_PACKING,
            B.CTM1_SHIPPEDBY,
            B.CTM1_PORTLOADING,
            B.CTM1_PORTDISCHARGE,
            B.CTM1_PLACEDESTINATION,
            B.CTM1_COUNTRYDESTINATION,
            B.CTM1_TOLERANCE,
            B.CTM1_TRANSPORTATION,
            B.CTM1_OVERSEAFREIGHT,
            B.CTM1_INSURANCE,
            B.CTM1_FOBTOTALAMOUNT,
            B.CTM1_GRANDTOTALAMOUNT,
            B.CTM1_REMARK1,
            B.CTM1_REMARK2,
            B.CTM1_REMARK3,
            A.CTM2_DESCRIPTION,
            A.CTM2_UOMWEIGHT,
            A.CTM2_ORDERWEIGHT,
            A.CTM2_PROVISIONALPRICE,
            CS.CONSIGNEE_COMPANY,
            CS.CONSIGNEE_ADDRESS1,
            CS.CONSIGNEE_ADDRESS2,
            CS.CONSIGNEE_ADDRESS3,
            CS.CONSIGNEE_TELEPHONE,
            CS.CONSIGNEE_FAX,
            CS.NOTIFY_COMPANY,
            CS.NOTIFY_ADDRESS1,
            CS.NOTIFY_ADDRESS2,
            CS.NOTIFY_ADDRESS3,
            CS.NOTIFY_TELEPHONE,
            CS.NOTIFY_FAX,
            PM.DESCRIPTION AS PAYMENT_DESC,
            SP.DESCRIPTION AS SHIPMENT_DESC,
            PL.DESCRIPTION AS PORT_LOADING_DESC,
            PD.DESCRIPTION AS PORT_DISCHARGE_DESC,
            PLC.DESCRIPTION AS PLACE_DEST_DESC,
            CNT.DESCRIPTION AS COUNTRY_DEST_DESC,
            CR.SUBCURRENCY,
            CR.SUBCURRENCY_TYPE
        FROM CSTMORDR2 AS A
        LEFT JOIN CSTMORDR1 AS B ON A.SALEORDER_NO = B.SALEORDER_NO
        LEFT JOIN CSSPMSTR1 AS CS ON B.CSTMSPPL_ID = CS.CSTMSPPL_ID
        LEFT JOIN PMTMMSTR1 AS PM ON B.PAYMENT_ID = PM.PAYMENT_ID
        LEFT JOIN SPTMMSTR1 AS SP ON B.SHIPMENT_ID = SP.SHIPMENT_ID
        LEFT JOIN PORTMSTR1 AS PL ON B.CTM1_PORTLOADING = PL.PORT_ID
        LEFT JOIN PORTMSTR1 AS PD ON B.CTM1_PORTDISCHARGE = PD.PORT_ID
        LEFT JOIN PLCEMSTR1 AS PLC ON B.CTM1_PLACEDESTINATION = PLC.PLACE_ID
        LEFT JOIN PLCEMSTR1 AS CNT ON B.CTM1_COUNTRYDESTINATION = CNT.PLACE_ID
        LEFT JOIN CRNCMSTR1 AS CR ON B.CURRENCY_ID = CR.CURRENCY_ID
        WHERE A.SALEORDER_NO = :saleorder_no
        ORDER BY A.SALEORDER_NO ASC, A.SALEORDER_ITEM ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':saleorder_no' => $code]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows || count($rows) === 0) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูล Sale Confirmation No. : ' . $code]);
        exit();
    }

    $first = $rows[0];
    $str = function($val) {
        return $val === null ? '' : trim((string)$val);
    };

    $currency = $str($first['CURRENCY_ID']);
    $subCurrency = $str($first['SUBCURRENCY']);
    $subCurrencyType = $str($first['SUBCURRENCY_TYPE']);
    $grandTotal = (float)($first['CTM1_GRANDTOTALAMOUNT'] ?? 0);

    $header = [
        'saleorder_no'        => $str($first['SALEORDER_NO']),
        'saleorder_date'      => $str($first['SALEORDER_DATE']),
        'intendship_date'     => $str($first['INTENDSHIP_DATE']),
        'po_no'               => $str($first['CTM1_PONO']),
        'tolerance'           => $str($first['CTM1_TOLERANCE']),
        'packing'             => $str($first['CTM1_PACKING']),
        'shipped_by'          => $str($first['CTM1_SHIPPEDBY']),
        'payment_term'        => $str($first['PAYMENT_DESC']),
        'shipment_term'       => $str($first['SHIPMENT_DESC']),
        'port_loading'        => $str($first['PORT_LOADING_DESC']),
        'port_discharge'      => $str($first['PORT_DISCHARGE_DESC']),
        'place_destination'   => $str($first['PLACE_DEST_DESC']),
        'country_destination' => $str($first['COUNTRY_DEST_DESC']),
        'country_origin'      => 'THAILAND',
        'currency'            => $currency,
        'transportation'      => (float)($first['CTM1_TRANSPORTATION'] ?? 0),
        'oversea_freight'     => (float)($first['CTM1_OVERSEAFREIGHT'] ?? 0),
        'insurance'           => (float)($first['CTM1_INSURANCE'] ?? 0),
        'fob_total_amount'    => (float)($first['CTM1_FOBTOTALAMOUNT'] ?? 0),
        'grand_total_amount'  => $grandTotal,
        'amount_in_words'     => convertAmountToWords($grandTotal, $currency, $subCurrency, $subCurrencyType),
        // ตาม Logic เดิมใน SCFMFORM1.txt: ดึง CTM1_REMARK2 และ CTM1_REMARK3
        'remark1'             => $str($first['CTM1_REMARK2']),
        'remark2'             => $str($first['CTM1_REMARK3']),
        'consignee_company'   => $str($first['CONSIGNEE_COMPANY']),
        'consignee_address1'  => $str($first['CONSIGNEE_ADDRESS1']),
        'consignee_address2'  => $str($first['CONSIGNEE_ADDRESS2']),
        'consignee_address3'  => $str($first['CONSIGNEE_ADDRESS3']),
        'consignee_telephone' => $str($first['CONSIGNEE_TELEPHONE']),
        'consignee_fax'       => $str($first['CONSIGNEE_FAX']),
        'notify_company'      => $str($first['NOTIFY_COMPANY']),
        'notify_address1'     => $str($first['NOTIFY_ADDRESS1']),
        'notify_address2'     => $str($first['NOTIFY_ADDRESS2']),
        'notify_address3'     => $str($first['NOTIFY_ADDRESS3']),
        'notify_telephone'    => $str($first['NOTIFY_TELEPHONE']),
        'notify_fax'          => $str($first['NOTIFY_FAX']),
    ];

    $items = [];
    $totalAmount = 0;
    foreach ($rows as $r) {
        $orderWeight = round((float)($r['CTM2_ORDERWEIGHT'] ?? 0), 2);
        $provPrice   = round((float)($r['CTM2_PROVISIONALPRICE'] ?? 0), 4);
        $amount      = round($orderWeight * $provPrice, 2);
        $totalAmount = round($totalAmount + $amount, 2);

        $items[] = [
            'saleorder_item'    => $str($r['SALEORDER_ITEM']),
            'description'       => $str($r['CTM2_DESCRIPTION']),
            'uom_weight'        => $str($r['CTM2_UOMWEIGHT']),
            'order_weight'      => $orderWeight,
            'provisional_price' => $provPrice,
            'amount'            => $amount,
        ];
    }
    $header['total_amount'] = $totalAmount;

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