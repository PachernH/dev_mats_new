<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../dbcon_mats-new.php';

$code = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณากรอกเลขที่ Invoice No.']);
    exit();
}

try {
    // 1. ดึงข้อมูลหลักจาก INVCPRCS2 LEFT JOIN INVCPRCS1 พร้อมตาราง Master (แทน GetData)
    $sql = "
        SELECT 
            A.INVOICE_NO,
            A.INVOICE_ITEM,
            B.INVOICE_DATE,
            B.CSTMSPPL_ID,
            B.BOOK_NO,
            B.PAYMENT_ID,
            B.SHIPMENT_ID,
            B.INV1_PORTLOADING,
            B.INV1_PORTDISCHARGE,
            B.INV1_SHIPPEDBY,
            B.CURRENCY_ID,
            B.INV1_OVERSEAFREIGHT,
            B.INV1_INSURANCE,
            B.FOB_VALUE,
            B.INV1_TOTALAMOUNT,
            B.INV1_MTOTALAMOUNT,
            B.INV1_MGRANDTOTALAMOUNT,
            B.INV1_TAXPERCENT,
            A.INV2_SKIDNO,
            A.INV2_PONO,
            A.INV2_POITEM,
            A.INV2_ENDCUSTOMERNAME,
            A.INV2_ENDCUSTOMERPO,
            A.INV2_PLACEDESTINATION,
            A.INV2_DESCRIPTION,
            A.INV2_CUSTOMERPARTNO,
            A.INV2_PACKAGE,
            A.INV2_UOM,
            A.IN2U_UOMWEIGHT,
            A.IN2U_NETWEIGHT,
            A.INV2_INVOICEPRICE,
            C.CONSIGNEE_COMPANY,
            C.CONSIGNEE_ADDRESS1,
            C.CONSIGNEE_ADDRESS2,
            C.CONSIGNEE_ADDRESS3,
            C.NOTIFY_COMPANY,
            C.NOTIFY_ADDRESS1,
            C.NOTIFY_ADDRESS2,
            C.NOTIFY_ADDRESS3,
            P.DESCRIPTION AS PAYMENT_DESC,
            S.DESCRIPTION AS SHIPMENT_DESC,
            PL.DESCRIPTION AS PORT_LOADING_DESC,
            PD.DESCRIPTION AS PORT_DISCHARGE_DESC,
            BS.RETURN_YARD,
            BS.EXPECT_DELIVERY,
            BS.EXPECT_ARRIVAL
        FROM INVCPRCS2 A
        LEFT JOIN INVCPRCS1 B ON A.INVOICE_NO = B.INVOICE_NO
        LEFT JOIN CSSPMSTR1 C ON B.CSTMSPPL_ID = C.CSTMSPPL_ID
        LEFT JOIN PMTMMSTR1 P ON B.PAYMENT_ID = P.PAYMENT_ID
        LEFT JOIN SPTMMSTR1 S ON B.SHIPMENT_ID = S.SHIPMENT_ID
        LEFT JOIN PORTMSTR1 PL ON B.INV1_PORTLOADING = PL.PORT_ID
        LEFT JOIN PORTMSTR1 PD ON B.INV1_PORTDISCHARGE = PD.PORT_ID
        LEFT JOIN BOOKSHIP1 BS ON B.BOOK_NO = BS.BOOK_NO
        WHERE A.INVOICE_NO = :invoice_no
        ORDER BY A.INVOICE_ITEM ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':invoice_no' => $code]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows || count($rows) === 0) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูล Invoice No. : ' . $code]);
        exit();
    }

    $first = $rows[0];

    // ฟังก์ชันช่วยแปลงค่า null และตัดช่องว่าง
    $str = function($val) {
        return $val === null ? '' : trim((string)$val);
    };

    $header = [
        'invoice_no'            => $str($first['INVOICE_NO']),
        'invoice_date'          => $str($first['INVOICE_DATE']),
        'return_yard'           => $str($first['RETURN_YARD']),
        'expect_delivery'       => $str($first['EXPECT_DELIVERY']),
        'expect_arrival'        => $str($first['EXPECT_ARRIVAL']),
        'payment_term'          => $str($first['PAYMENT_DESC']),
        'shipment_term'         => $str($first['SHIPMENT_DESC']),
        'port_loading'          => $str($first['PORT_LOADING_DESC']),
        'port_discharge'        => $str($first['PORT_DISCHARGE_DESC']),
        'shipped_by'            => $str($first['INV1_SHIPPEDBY']),
        'currency'              => $str($first['CURRENCY_ID']),
        'oversea_freight'       => (float)($first['INV1_OVERSEAFREIGHT'] ?? 0),
        'insurance'             => (float)($first['INV1_INSURANCE'] ?? 0),
        'fob_value'             => $str($first['FOB_VALUE']),
        'tax_percent'           => (float)($first['INV1_TAXPERCENT'] ?? 0),
        'total_amount'          => (float)($first['INV1_TOTALAMOUNT'] ?? 0),
        'mtotal_amount'         => (float)($first['INV1_MTOTALAMOUNT'] ?? 0),
        'mgrand_total_amount'   => (float)($first['INV1_MGRANDTOTALAMOUNT'] ?? 0),
        'consignee_company'     => $str($first['CONSIGNEE_COMPANY']),
        'consignee_address1'    => $str($first['CONSIGNEE_ADDRESS1']),
        'consignee_address2'    => $str($first['CONSIGNEE_ADDRESS2']),
        'consignee_address3'    => $str($first['CONSIGNEE_ADDRESS3']),
        'notify_company'        => $str($first['NOTIFY_COMPANY']),
        'notify_address1'       => $str($first['NOTIFY_ADDRESS1']),
        'notify_address2'       => $str($first['NOTIFY_ADDRESS2']),
        'notify_address3'       => $str($first['NOTIFY_ADDRESS3']),
    ];

    $items = [];
    foreach ($rows as $r) {
        $netWeight = round((float)($r['IN2U_NETWEIGHT'] ?? 0), 2);
        $price     = round((float)($r['INV2_INVOICEPRICE'] ?? 0), 4);
        $amount    = round($netWeight * $price, 2);

        $items[] = [
            'invoice_item'       => $str($r['INVOICE_ITEM']),
            'place_destination'  => $str($r['INV2_PLACEDESTINATION']),
            'description'        => $str($r['INV2_DESCRIPTION']),
            'skid_no'            => $str($r['INV2_SKIDNO']),
            'po_no'              => $str($r['INV2_PONO']),
            'po_item'            => $str($r['INV2_POITEM']),
            'customer_part_no'   => $str($r['INV2_CUSTOMERPARTNO']),
            'end_customer_name'  => $str($r['INV2_ENDCUSTOMERNAME']),
            'end_customer_po'    => $str($r['INV2_ENDCUSTOMERPO']),
            'package'            => (float)($r['INV2_PACKAGE'] ?? 0),
            'uom'                => $str($r['INV2_UOM']),
            'uom_weight'         => $str($r['IN2U_UOMWEIGHT']),
            'net_weight'         => $netWeight,
            'invoice_price'      => $price,
            'amount'             => $amount,
        ];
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

