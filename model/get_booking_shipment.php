<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../dbcon_mats-new.php';

$code = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'กรุณากรอกเลขที่ Booking No.']);
    exit();
}

try {
    // 1. ดึงข้อมูลหลักจาก BOOKSHIP2 INNER JOIN BOOKSHIP1 พร้อม Master Data (แทน GetData)
    $sql = "
        SELECT 
            A.BOOK_NO,
            A.CONTAINER_NO,
            A.BOOK_TYPE,
            A.TICKET_NO,
            A.SEAL_NO,
            A.BSH2_UOM,
            A.BSH2_PACKAGE,
            A.BSH2_NETWEIGHT,
            A.BSH2_GROSSWEIGHT,
            A.BSH2_CUBICMETER,
            A.BS2U_NETWEIGHT,
            A.BS2U_GROSSWEIGHT,
            A.BS2U_UOMWEIGHT,
            B.BOOK_DATE,
            B.INVOICE_NO,
            B.ATTENTION,
            B.DOC_FROM,
            B.COMPANY_ID,
            B.CSTMSPPL_ID,
            B.FROM_YARD,
            B.RETURN_YARD,
            B.EXPECT_DELIVERY,
            B.EXPECT_ARRIVAL,
            B.BSH1_PORTLOADING,
            B.BSH1_PORTDISCHARGE,
            B.BSH1_PLACEDESTINATION,
            B.BSH1_COUNTRYDESTINATION,
            B.FREIGHT_ID,
            B.FEEDER,
            B.VESSEL,
            B.VOLUME,
            B.BSH1_DESCRIPTION,
            B.BSH1_TOTALPACKAGE,
            B.BSH1_TOTALWEIGHT,
            B.BS1U_TOTALWEIGHT,
            B.BSH1_TOTALCUBICMETER,
            B.BSH1_SHIPPINGMARK,
            SH.COMPANY AS SHIPPER_COMPANY,
            SH.ADDRESS1 AS SHIPPER_ADDRESS1,
            SH.ADDRESS2 AS SHIPPER_ADDRESS2,
            SH.ADDRESS3 AS SHIPPER_ADDRESS3,
            SH.TELEPHONE AS SHIPPER_TELEPHONE,
            SH.FAX AS SHIPPER_FAX,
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
            PL.DESCRIPTION AS PORT_LOADING_DESC,
            PD.DESCRIPTION AS PORT_DISCHARGE_DESC,
            FR.DESCRIPTION AS FREIGHT_DESC
        FROM BOOKSHIP2 AS A
        INNER JOIN BOOKSHIP1 AS B ON B.BOOK_NO = A.BOOK_NO
        LEFT JOIN CMPNMSTR1 AS SH ON B.COMPANY_ID = SH.COMPANY_ID
        LEFT JOIN CSSPMSTR1 AS CS ON B.CSTMSPPL_ID = CS.CSTMSPPL_ID
        LEFT JOIN PORTMSTR1 AS PL ON B.BSH1_PORTLOADING = PL.PORT_ID
        LEFT JOIN PORTMSTR1 AS PD ON B.BSH1_PORTDISCHARGE = PD.PORT_ID
        LEFT JOIN FRGTMSTR1 AS FR ON B.FREIGHT_ID = FR.FREIGHT_ID
        WHERE A.BOOK_NO = :book_no AND A.BOOK_TYPE = 'O'
        ORDER BY A.CONTAINER_NO ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':book_no' => $code]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows || count($rows) === 0) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูล Booking No. : ' . $code]);
        exit();
    }

    $first = $rows[0];
    $str = function($val) {
        return $val === null ? '' : trim((string)$val);
    };

    // 2. ดึง Shipping Mark ย่อยจาก INVCPRCS2 (ตาม Logic ใน SHPTFORM1.txt สูงสุด 10 กลุ่ม)
    $shipMarks = [];
    $invoiceNo = $str($first['INVOICE_NO']);
    if ($invoiceNo !== '') {
        $sqlMark = "
            SELECT 
                INV2_ENDCUSTOMERNAME,
                INV2_ENDCUSTOMERPO,
                INV2_PLACEDESTINATION,
                SUM(INV2_PACKAGE) AS TOTAL_PKG
            FROM INVCPRCS2
            WHERE INVOICE_NO = :invoice_no AND INV2_ENDCUSTOMERPO <> ''
            GROUP BY INV2_ENDCUSTOMERNAME, INV2_ENDCUSTOMERPO, INV2_PLACEDESTINATION
        ";
        $stmtMark = $conn->prepare($sqlMark);
        $stmtMark->execute([':invoice_no' => $invoiceNo]);
        $markRows = $stmtMark->fetchAll(PDO::FETCH_ASSOC);

        foreach ($markRows as $m) {
            if (count($shipMarks) >= 10) break;
            $shipMarks[] = [
                'end_customer_name' => $str($m['INV2_ENDCUSTOMERNAME']),
                'end_customer_po'   => $str($m['INV2_ENDCUSTOMERPO']),
                'place_destination' => $str($m['INV2_PLACEDESTINATION']),
                'package'           => (int)round((float)($m['TOTAL_PKG'] ?? 0)),
            ];
        }
    }

    $header = [
        'book_no'              => $str($first['BOOK_NO']),
        'book_date'            => $str($first['BOOK_DATE']),
        'invoice_no'           => $invoiceNo,
        'attention'            => $str($first['ATTENTION']),
        'doc_from'             => $str($first['DOC_FROM']),
        'shipper_company'      => $str($first['SHIPPER_COMPANY']),
        'shipper_address1'     => $str($first['SHIPPER_ADDRESS1']),
        'shipper_address2'     => $str($first['SHIPPER_ADDRESS2']),
        'shipper_address3'     => $str($first['SHIPPER_ADDRESS3']),
        'shipper_telephone'    => $str($first['SHIPPER_TELEPHONE']),
        'shipper_fax'          => $str($first['SHIPPER_FAX']),
        'consignee_company'    => $str($first['CONSIGNEE_COMPANY']),
        'consignee_address1'   => $str($first['CONSIGNEE_ADDRESS1']),
        'consignee_address2'   => $str($first['CONSIGNEE_ADDRESS2']),
        'consignee_address3'   => $str($first['CONSIGNEE_ADDRESS3']),
        'consignee_telephone'  => $str($first['CONSIGNEE_TELEPHONE']),
        'consignee_fax'        => $str($first['CONSIGNEE_FAX']),
        'notify_company'       => $str($first['NOTIFY_COMPANY']),
        'notify_address1'      => $str($first['NOTIFY_ADDRESS1']),
        'notify_address2'      => $str($first['NOTIFY_ADDRESS2']),
        'notify_address3'      => $str($first['NOTIFY_ADDRESS3']),
        'notify_telephone'     => $str($first['NOTIFY_TELEPHONE']),
        'notify_fax'           => $str($first['NOTIFY_FAX']),
        'from_yard'            => $str($first['FROM_YARD']),
        'return_yard'          => $str($first['RETURN_YARD']),
        'expect_delivery'      => $str($first['EXPECT_DELIVERY']),
        'expect_arrival'       => $str($first['EXPECT_ARRIVAL']),
        'port_loading'         => $str($first['PORT_LOADING_DESC']),
        'port_discharge'       => $str($first['PORT_DISCHARGE_DESC']),
        'freight_term'         => $str($first['FREIGHT_DESC']),
        'feeder'               => $str($first['FEEDER']),
        'vessel'               => $str($first['VESSEL']),
        'volume'               => $str($first['VOLUME']),
        'description'          => $str($first['BSH1_DESCRIPTION']),
        'total_package'        => (int)round((float)($first['BSH1_TOTALPACKAGE'] ?? 0)),
        'total_cubic_meter'    => (float)($first['BSH1_TOTALCUBICMETER'] ?? 0),
        'shipping_mark'        => $str($first['BSH1_SHIPPINGMARK']),
    ];

    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'container_no' => $str($r['CONTAINER_NO']),
            'seal_no'      => $str($r['SEAL_NO']),
            'uom'          => $str($r['BSH2_UOM']),
            'package'      => (int)round((float)($r['BSH2_PACKAGE'] ?? 0)),
            'gross_weight' => (float)($r['BS2U_GROSSWEIGHT'] ?? 0),
            'uom_weight'   => $str($r['BS2U_UOMWEIGHT']),
        ];
    }

    echo json_encode([
        'status'     => 'success',
        'header'     => $header,
        'items'      => $items,
        'ship_marks' => $shipMarks
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Database Error: ' . $e->getMessage()
    ]);
}