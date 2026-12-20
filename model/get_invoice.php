<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php'; // ใช้ตัวแปร $conn (PDO dblib)

$code       = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';
$formCode   = isset($_GET['form_code']) ? strtoupper(trim($_GET['form_code'])) : 'INVCFORM1';
$specialInv = isset($_GET['special_invoice']) ? strtoupper(trim($_GET['special_invoice'])) : '';

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุเลขที่ Invoice']);
    exit;
}

// ฟังก์ชันแปลงตัวเลขเป็นคำอ่านภาษาอังกฤษ (จำลอง ConvertLetter ใน VB6)
function convertNumberToEnglishWords($amount, $currency = 'USD', $subCurrency = 'CENTS', $subType = '1') {
    $amount = round((float)$amount, 2);
    $whole = (int)floor($amount);
    $cents = (int)round(($amount - $whole) * 100);

    $ones = [
        0 => '', 1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR', 5 => 'FIVE',
        6 => 'SIX', 7 => 'SEVEN', 8 => 'EIGHT', 9 => 'NINE', 10 => 'TEN',
        11 => 'ELEVEN', 12 => 'TWELVE', 13 => 'THIRTEEN', 14 => 'FOURTEEN', 15 => 'FIFTEEN',
        16 => 'SIXTEEN', 17 => 'SEVENTEEN', 18 => 'EIGHTEEN', 19 => 'NINETEEN'
    ];
    $tens = [
        2 => 'TWENTY', 3 => 'THIRTY', 4 => 'FORTY', 5 => 'FIFTY',
        6 => 'SIXTY', 7 => 'SEVENTY', 8 => 'EIGHTY', 9 => 'NINETY'
    ];
    $scales = ['', 'THOUSAND', 'MILLION', 'BILLION'];

    $convertChunk = function($num) use ($ones, $tens) {
        $str = '';
        if ($num >= 100) {
            $str .= $ones[(int)floor($num / 100)] . ' HUNDRED ';
            $num %= 100;
        }
        if ($num >= 20) {
            $str .= $tens[(int)floor($num / 10)] . ' ';
            $num %= 10;
        }
        if ($num > 0) {
            $str .= $ones[$num] . ' ';
        }
        return trim($str);
    };

    if ($whole === 0) {
        $words = 'ZERO';
    } else {
        $chunks = [];
        $scaleIdx = 0;
        while ($whole > 0) {
            $chunk = $whole % 1000;
            if ($chunk > 0) {
                $chunkWords = $convertChunk($chunk);
                $chunks[] = trim($chunkWords . ' ' . $scales[$scaleIdx]);
            }
            $whole = (int)floor($whole / 1000);
            $scaleIdx++;
        }
        $words = implode(' ', array_reverse($chunks));
    }

    // รูปแบบเดียวกับตัวอย่างในภาพ: USD TWENTY SIX THOUSAND ... AND 38/100 ONLY
    $centStr = str_pad((string)$cents, 2, '0', STR_PAD_LEFT) . '/100';
    return trim("{$currency} {$words} AND {$centStr} ONLY");
}

try {
    // 1. ดึง Header + Master Data ทั้งหมดใน Query เดียว (ทดแทน GetData)
    $sqlHeader = "
        SELECT 
            H.*,
            C.CSTMSPPL_LOCATION, C.CSTMSPPL_BRANCH, C.CSTMSPPL_TAXID,
            C.CONSIGNEE_COMPANY, C.CONSIGNEE_ADDRESS1, C.CONSIGNEE_ADDRESS2, C.CONSIGNEE_ADDRESS3,
            C.CONSIGNEE_TELEPHONE, C.CONSIGNEE_FAX,
            C.NOTIFY_COMPANY, C.NOTIFY_ADDRESS1, C.NOTIFY_ADDRESS2, C.NOTIFY_ADDRESS3,
            C.NOTIFY_TELEPHONE, C.NOTIFY_FAX,
            C.ALSONOTIFY_COMPANY, C.ALSONOTIFY_ADDRESS1, C.ALSONOTIFY_ADDRESS2, C.ALSONOTIFY_ADDRESS3,
            C.ALSONOTIFY_TELEPHONE, C.ALSONOTIFY_FAX,
            PM.DESCRIPTION AS PAYMENT_DESC,
            SP.DESCRIPTION AS SHIPMENT_DESC,
            PL.DESCRIPTION AS PORT_LOADING_DESC,
            PD.DESCRIPTION AS PORT_DISCHARGE_DESC,
            DST.DESCRIPTION AS PLACE_DESTINATION_DESC,
            CR.SUBCURRENCY, CR.SUBCURRENCY_TYPE,
            BK.DESCRIPTION AS BANK_DESC,
            BS.BSH1_SHIPPINGMARK, BS.BSH1_SHIPPINGMARK1, BS.BSH1_SHIPPINGMARK2, BS.BSH1_SHIPPINGMARK3,
            BS.BSH1_SHIPPINGMARK4, BS.BSH1_SHIPPINGMARK5, BS.BSH1_SHIPPINGMARK6, BS.BSH1_SHIPPINGMARK7
        FROM INVCPRCS1 AS H
        LEFT JOIN CSSPMSTR1 AS C   ON H.CSTMSPPL_ID = C.CSTMSPPL_ID
        LEFT JOIN PMTMMSTR1 AS PM  ON H.PAYMENT_ID = PM.PAYMENT_ID
        LEFT JOIN SPTMMSTR1 AS SP  ON H.SHIPMENT_ID = SP.SHIPMENT_ID
        LEFT JOIN PORTMSTR1 AS PL  ON H.INV1_PORTLOADING = PL.PORT_ID
        LEFT JOIN PORTMSTR1 AS PD  ON H.INV1_PORTDISCHARGE = PD.PORT_ID
        LEFT JOIN PLCEMSTR1 AS DST ON H.INV1_PLACEDESTINATION = DST.PLACE_ID
        LEFT JOIN CRNCMSTR1 AS CR  ON H.CURRENCY_ID = CR.CURRENCY_ID
        LEFT JOIN BANKMSTR1 AS BK  ON H.BANK_ID = BK.BANK_ID
        LEFT JOIN BOOKSHIP1 AS BS  ON H.BOOK_NO = BS.BOOK_NO
        WHERE H.INVOICE_NO = :code
    ";
    $stmtH = $conn->prepare($sqlHeader);
    $stmtH->execute([':code' => $code]);
    $hdr = $stmtH->fetch(PDO::FETCH_ASSOC);

    if (!$hdr) {
        echo json_encode(['status' => 'error', 'message' => "ไม่พบข้อมูล Invoice เลขที่ {$code}"]);
        exit;
    }

    // จัดการเลขที่ Invoice กรณีลูกค้า HAITI
    $displayInvoiceNo = $hdr['INVOICE_NO'];
    if (trim($hdr['CSTMSPPL_ID']) === 'HAITI' && $specialInv !== '') {
        $displayInvoiceNo = $specialInv;
    }

    // จัดรูปแบบวันที่
    $invDate = !empty($hdr['INVOICE_DATE']) ? date('F d, Y', strtotime($hdr['INVOICE_DATE'])) : '';
    $shpDate = !empty($hdr['SHIPMENT_DATE']) ? date('F d, Y', strtotime($hdr['SHIPMENT_DATE'])) : '';

    // รวบรวม Shipping Mark 8 บรรทัด
    $shippingMarks = array_filter([
        trim($hdr['BSH1_SHIPPINGMARK'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK1'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK2'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK3'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK4'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK5'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK6'] ?? ''),
        trim($hdr['BSH1_SHIPPINGMARK7'] ?? '')
    ], fn($v) => $v !== '');

    // 2. ดึงรายการสินค้า (แยกระหว่าง INVCFORM5 กับฟอร์มอื่นๆ)
    $items = [];
    if ($formCode === 'INVCFORM5') {
        // Logic ของ Function INVCFORM2 (Join INVCPRCS3 ระดับ Product/Coil)
        $sqlItems = "
            SELECT 
                A.PRODUCT_NO, A.INVOICE_NO, A.INVOICE_ITEM, A.SKID_NO, A.CONTAINER_NO,
                A.INV3_PONO AS PO_NO, A.INV3_POITEM AS PO_ITEM, A.INV3_INVOICEPRICE AS ITEM_PRICE,
                A.IN3U_NETWEIGHT AS ITEM_NETWEIGHT,
                B.INV2_CUSTOMERPARTNO, B.INV2_DESCRIPTION, B.CUTOFF_SCRAP,
                B.INV2_PACKAGE, B.INV2_UOM, B.IN2U_UOMWEIGHT, B.IN2U_NETPIECE
            FROM INVCPRCS3 AS A
            INNER JOIN INVCPRCS2 AS B ON A.INVOICE_NO = B.INVOICE_NO AND A.INVOICE_ITEM = B.INVOICE_ITEM
            WHERE A.INVOICE_NO = :code
            ORDER BY A.INVOICE_ITEM ASC, A.SKID_NO ASC
        ";
        $stmtI = $conn->prepare($sqlItems);
        $stmtI->execute([':code' => $code]);
        $rawItems = $stmtI->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rawItems as $row) {
            $desc = trim($row['INV2_DESCRIPTION'] ?? '');
            if (($row['CUTOFF_SCRAP'] ?? '') === 'Y') $desc .= ' (LA)';

            $netWt = round((float)($row['ITEM_NETWEIGHT'] ?? 0), 2);
            $price = round((float)($row['ITEM_PRICE'] ?? 0), 4);
            $amt   = round($netWt * $price, 2);

            $items[] = [
                'invoice_item'     => trim($row['INVOICE_ITEM'] ?? ''),
                'product_no'       => trim($row['PRODUCT_NO'] ?? ''),
                'container_no'     => trim($row['CONTAINER_NO'] ?? ''),
                'skid_no'          => trim($row['SKID_NO'] ?? ''),
                'description'      => $desc,
                'po_no'            => trim($row['PO_NO'] ?? ''),
                'po_item'          => trim($row['PO_ITEM'] ?? ''),
                'customer_part_no' => trim($row['INV2_CUSTOMERPARTNO'] ?? ''),
                'package'          => (float)($row['INV2_PACKAGE'] ?? 0),
                'uom'              => trim($row['INV2_UOM'] ?? ''),
                'gross_weight'     => $netWt,
                'net_weight'       => $netWt,
                'net_piece'        => (float)($row['IN2U_NETPIECE'] ?? 0),
                'invoice_price'    => $price,
                'fob_price'        => 0,
                'amount'           => $amt,
                'origin_remarks'   => []
            ];
        }
    } else {
        // Logic ของ Function INVCFORM1 (ดึงจาก INVCPRCS2)
        $orderBy = ($formCode === 'INVCFORM9')
            ? "ORDER BY INV2_ENDCUSTOMERNAME ASC, INV2_ENDCUSTOMERPO ASC, INVOICE_ITEM ASC"
            : "ORDER BY INVOICE_ITEM ASC";

        $sqlItems = "SELECT * FROM INVCPRCS2 WHERE INVOICE_NO = :code {$orderBy}";
        $stmtI = $conn->prepare($sqlItems);
        $stmtI->execute([':code' => $code]);
        $rawItems = $stmtI->fetchAll(PDO::FETCH_ASSOC);

        // เตรียม Statement สำหรับหา Origin / Melt / Smelt จาก INVCPRCS3 + COILPROD1
        $stmtOrigin = $conn->prepare("
            SELECT DISTINCT
                C.COUNTRY_ORIGIN, C.COUNTRY_MELT, C.PRIMARY_SMELT, C.SECONDARY_SMELT
            FROM INVCPRCS3 AS P
            INNER JOIN COILPROD1 AS C 
                ON C.COIL_NO = (CASE WHEN P.PRODUCT_ID = 'CO' THEN P.PRODUCT_NO ELSE P.COIL_NO END)
            WHERE P.INVOICE_NO = :code AND P.INVOICE_ITEM = :item
        ");

        $prevEndCustPO = null;
        $currentSkidNo = '';

        foreach ($rawItems as $row) {
            $desc = trim($row['INV2_DESCRIPTION'] ?? '');
            if (($row['CUTOFF_SCRAP'] ?? '') === 'Y') $desc .= ' (LA)';

            // Logic Skid No. กรณี POMAL-MAB (Form 9)
            $endCustPO = trim($row['INV2_ENDCUSTOMERPO'] ?? '');
            if ($formCode === 'INVCFORM9') {
                if ($prevEndCustPO !== $endCustPO) {
                    $prevEndCustPO = $endCustPO;
                    $currentSkidNo = trim($row['INV2_SKIDNO'] ?? '');
                }
                $skidNo = $currentSkidNo;
            } else {
                $skidNo = trim($row['INV2_SKIDNO'] ?? '');
            }

            $netWt    = round((float)($row['IN2U_NETWEIGHT'] ?? 0), 2);
            $grossWt  = round((float)($row['IN2U_GROSSWEIGHT'] ?? 0), 2);
            $price    = round((float)($row['INV2_INVOICEPRICE'] ?? 0), 4);
            $fobPrice = round((float)($row['INV2_FOBPRICE'] ?? 0), 5);
            $amt      = round($netWt * $price, 2);

// ดึง Origin Remark (ยึด Logic strOriginRemark1 ตัวแรกที่ไม่ซ้ำตาม VB6)
            $stmtOrigin->execute([':code' => $code, ':item' => $row['INVOICE_ITEM']]);
            $origins = $stmtOrigin->fetchAll(PDO::FETCH_ASSOC);
            $originTexts = [];
            foreach ($origins as $o) {
                $oOrigin = trim($o['COUNTRY_ORIGIN'] ?? '');
                $oMelt   = trim($o['COUNTRY_MELT'] ?? '');
                $oPri    = trim($o['PRIMARY_SMELT'] ?? '');
                $oSec    = trim($o['SECONDARY_SMELT'] ?? '');
                if ($oOrigin !== '' || $oMelt !== '' || $oPri !== '' || $oSec !== '') {
                    $originTexts[] = "Country of origin: {$oOrigin}  Country of most recent cast: {$oMelt}  Country of largest smelt: {$oPri}  Country of second largest smelt: {$oSec}";
                    break; // เอาเฉพาะชุดแรกตาม Logic strOriginRemark1 ใน VB6
                }
            }

            $items[] = [
                'invoice_item'      => trim($row['INVOICE_ITEM'] ?? ''),
                'product_no'        => '',
                'container_no'      => '',
                'skid_no'           => $skidNo,
                'description'       => $desc,
                'po_no'             => trim($row['INV2_PONO'] ?? ''),
                'po_item'           => trim($row['INV2_POITEM'] ?? ''),
                'po_ref'            => $endCustPO, // จากคอลัมน์ INV2_ENDCUSTOMERPO
                'customs_code'      => trim($row['CUSTOMS_CODE'] ?? ''), // จากคอลัมน์ CUSTOMS_CODE                
                'end_customer_name' => trim($row['INV2_ENDCUSTOMERNAME'] ?? ''),
                'end_customer_po'   => $endCustPO,
                'place_destination' => trim($row['INV2_PLACEDESTINATION'] ?? ''),
                'customer_part_no'  => trim($row['INV2_CUSTOMERPARTNO'] ?? ''),
                'package'           => (float)($row['INV2_PACKAGE'] ?? 0),
                'uom'               => trim($row['INV2_UOM'] ?? ''),
                'uom_weight'        => trim($row['IN2U_UOMWEIGHT'] ?? 'kg.'), // เพิ่มหน่วยน้ำหนัก (lbs. / kg.)
                'gross_weight'      => $grossWt,
                'net_weight'        => $netWt,
                'net_piece'         => (float)($row['IN2U_NETPIECE'] ?? 0),
                'invoice_price'     => $price,
                'fob_price'         => $fobPrice,
                'amount'            => $amt,
                'origin_remarks'    => $originTexts
            ];
        }
    }

    // 3. คำนวณยอดเงินสรุปท้ายบิล
    $location      = trim($hdr['CSTMSPPL_LOCATION'] ?? 'O'); // L = Local, O = Overseas
    $currency      = trim($hdr['CURRENCY_ID'] ?? 'USD');
    $totalAmount   = (float)($hdr['INV1_TOTALAMOUNT'] ?? 0);
    $mTotalAmount  = (float)($hdr['INV1_MTOTALAMOUNT'] ?? 0);
    $mGrandTotal   = (float)($hdr['INV1_MGRANDTOTALAMOUNT'] ?? 0);
    $insurance     = (float)($hdr['INV1_INSURANCE'] ?? 0);
    $overseaFreight= (float)($hdr['INV1_OVERSEAFREIGHT'] ?? 0);
    $transportation= (float)($hdr['INV1_TRANSPORTATION'] ?? 0);
    $certificate   = (float)($hdr['INV1_CERTIFICATE'] ?? 0);
    $discount      = (float)($hdr['INV1_DISCOUNT'] ?? 0);
    $taxPercent    = (float)($hdr['INV1_TAXPERCENT'] ?? 0);
    $taxAmount     = ($location === 'L') ? round(round($mTotalAmount, 2) * $taxPercent / 100, 2) : 0;

    // ยอด FOB Subtotal (กรณีมี Insurance/Freight หักออก)
    $fobSubtotal   = round($mGrandTotal - $insurance - $overseaFreight - $certificate, 2);

    $remarks = array_filter([
        trim($hdr['INV1_REMARK1'] ?? ''),
        trim($hdr['INV1_REMARK2'] ?? ''),
        trim($hdr['INV1_REMARK3'] ?? ''),
        trim($hdr['INV1_REMARK4'] ?? ''),
        trim($hdr['INV1_REMARK5'] ?? ''),
        trim($hdr['INV1_REMARK6'] ?? ''),
        trim($hdr['INV1_REMARK7'] ?? '')
    ], fn($v) => $v !== '');

    echo json_encode([
        'status' => 'success',
        'header' => [
            'invoice_no'        => $displayInvoiceNo,
            'internal_no'       => trim($hdr['INVOICE_NO']),
            'special_invoice'   => $specialInv,
            'invoice_date'      => $invDate,
            'shipment_date'     => $shpDate,
            'material_in'       => trim($hdr['INV1_MATERIALINPRN'] ?? ''),
            'customer_id'       => trim($hdr['CSTMSPPL_ID'] ?? ''),
            'location'          => $location, // 'L' หรือ 'O'
            'branch'            => trim($hdr['CSTMSPPL_BRANCH'] ?? ''),
            'tax_id'            => trim($hdr['CSTMSPPL_TAXID'] ?? ''),
            'consignee' => [
                'company'  => trim($hdr['CONSIGNEE_COMPANY'] ?? ''),
                'address1' => trim($hdr['CONSIGNEE_ADDRESS1'] ?? ''),
                'address2' => trim($hdr['CONSIGNEE_ADDRESS2'] ?? ''),
                'address3' => trim($hdr['CONSIGNEE_ADDRESS3'] ?? ''),
                'tel'      => trim($hdr['CONSIGNEE_TELEPHONE'] ?? ''),
                'fax'      => trim($hdr['CONSIGNEE_FAX'] ?? '')
            ],
            'notify' => [
                'company'  => trim($hdr['NOTIFY_COMPANY'] ?? ''),
                'address1' => trim($hdr['NOTIFY_ADDRESS1'] ?? ''),
                'address2' => trim($hdr['NOTIFY_ADDRESS2'] ?? ''),
                'address3' => trim($hdr['NOTIFY_ADDRESS3'] ?? ''),
                'tel'      => trim($hdr['NOTIFY_TELEPHONE'] ?? ''),
                'fax'      => trim($hdr['NOTIFY_FAX'] ?? '')
            ],
            'bank'              => trim($hdr['BANK_DESC'] ?? ''),
            'lc_no'             => trim($hdr['LETTER_CREDIT'] ?? ''),
            'shipped_by'        => trim($hdr['INV1_SHIPPEDBY'] ?? ''),
            'shipment_term'     => trim($hdr['SHIPMENT_DESC'] ?? ''),
            'payment_term'      => trim($hdr['PAYMENT_DESC'] ?? ''),
            'port_loading'      => trim($hdr['PORT_LOADING_DESC'] ?? ''),
            'port_discharge'    => trim($hdr['PORT_DISCHARGE_DESC'] ?? ''),
            'place_destination' => trim($hdr['PLACE_DESTINATION_DESC'] ?? ''),
            'fob_value'         => trim($hdr['FOB_VALUE'] ?? ''),
            'shipping_marks'    => array_values($shippingMarks),
            'remarks'           => array_values($remarks)
        ],
        'items' => $items,
        'summary' => [
            'currency'        => $currency,
            'total_amount'    => $totalAmount,
            'transportation'  => $transportation,
            'discount'        => $discount,
            'subtotal_amount' => $mTotalAmount,
            'fob_subtotal'    => $fobSubtotal,
            'oversea_freight' => $overseaFreight,
            'insurance'       => $insurance,
            'certificate'     => $certificate,
            'tax_percent'     => $taxPercent,
            'tax_amount'      => $taxAmount,
            'grand_total'     => $mGrandTotal,
            'amount_in_words' => convertNumberToEnglishWords($mGrandTotal, $currency, $hdr['SUBCURRENCY'] ?? '', $hdr['SUBCURRENCY_TYPE'] ?? '')
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>