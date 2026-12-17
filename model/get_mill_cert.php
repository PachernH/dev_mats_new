<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../dbcon_mats-new.php';

// ฟังก์ชันช่วยแปลงข้อความกรณี SQL Server 2005 เก็บเป็น TIS-620/Windows-874
function cleanStr($val) {
    if ($val === null) return "";
    $str = trim((string)$val);
    if (!mb_check_encoding($str, 'UTF-8')) {
        $str = iconv('TIS-620', 'UTF-8//IGNORE', $str);
    }
    return $str;
}

// รับพารามิเตอร์จากหน้าเว็บ
$codeId         = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';
$specialInvoice = isset($_GET['special_invoice']) ? strtoupper(trim($_GET['special_invoice'])) : '';
$formTitle      = isset($_GET['form_title']) ? trim($_GET['form_title']) : 'MILL CERTIFICATE';
$showMaxMin     = isset($_GET['show_max_min']) ? (int)$_GET['show_max_min'] : 0;
$showStandard   = isset($_GET['show_standard']) ? (int)$_GET['show_standard'] : 1;
$standardName   = isset($_GET['standard_name']) ? trim($_GET['standard_name']) : 'ALUMINIUM ASSOCIATION';

if (empty($codeId)) {
    echo json_encode(["status" => "error", "message" => "กรุณาระบุเลขที่ Invoice, Pre-Pack No. หรือ Special Invoice"]);
    exit;
}

// ตรวจสอบเงื่อนไข Special Invoice ห้ามขึ้นต้นด้วยรหัสเอกสารภายใน
$invalidPrefixes = ["MAT-Z-", "MAT-E-", "MAT-C-", "MAT-S-", "MAT-H-", "MAT-N-", "MAT-T-", "MAT-PP"];
if ($specialInvoice !== "") {
    foreach ($invalidPrefixes as $prefix) {
        if (strpos($specialInvoice, $prefix) === 0) {
            echo json_encode(["status" => "error", "message" => "Special Invoice No. ไม่ถูกต้อง (ห้ามขึ้นต้นด้วย $prefix)"]);
            exit;
        }
    }
}

try {
    // ตรวจสอบว่าเป็นรหัสเอกสารภายใน (MAT-...) หรือเป็นเลข Special Invoice ของ HAITI
    $isInternalCode = false;
    foreach ($invalidPrefixes as $prefix) {
        if (strpos($codeId, $prefix) === 0) {
            $isInternalCode = true;
            break;
        }
    }

    // ถ้าไม่ได้ขึ้นต้นด้วย MAT-... ให้ถือว่าเป็น Special Invoice และลองค้นหา INVOICE_NO จริงใน INVCPRCS1
    if (!$isInternalCode) {
        $foundInternalInv = "";
        try {
            $stmtFindSpecial = $conn->prepare("SELECT TOP 1 INVOICE_NO FROM INVCPRCS1 WHERE INV1_SPECIALINVOICE = :sp");
            $stmtFindSpecial->execute([':sp' => $codeId]);
            $foundInv = $stmtFindSpecial->fetch();
            if ($foundInv && !empty($foundInv['INVOICE_NO'])) {
                $foundInternalInv = cleanStr($foundInv['INVOICE_NO']);
            }
        } catch (Exception $e) {
            // ข้ามหากไม่มีคอลัมน์ INV1_SPECIALINVOICE ในฐานข้อมูล
        }

        if ($foundInternalInv !== "") {
            $specialInvoice = $codeId;
            $codeId = $foundInternalInv;
        } else {
            // แจ้งให้หน้าเว็บถามเลข Invoice ภายใน (MAT-E-xxxxxx) เพื่อใช้อ้างอิงดึงข้อมูล
            echo json_encode([
                "status" => "require_internal_code",
                "special_invoice" => $codeId,
                "message" => "กรุณาระบุเลขที่ Invoice ภายใน (เช่น MAT-E-xxxxxx) สำหรับ Special Invoice: $codeId"
            ]);
            exit;
        }
    }

    $isPrePack = (substr($codeId, 0, 6) === "MAT-PP");

// 1. ดึงรายการสินค้าหลัก (เพิ่ม LEFT JOIN INVCPRCS2 เพื่อดึง INV2_ENDCUSTOMERPO)
    if ($isPrePack) {
        $sql = "SELECT A.PREPACK_NO, A.PRODUCT_NO, A.CSTMSPPL_ID, A.CTM2_PONO, A.CTM2_CUSTOMERPARTNO, A.NET_WEIGHT,
                       B.COIL_NO, B.LINE_PROCESS, B.PRODUCT_ID, B.ALLOY, B.TEMPER, B.THICKNESS, B.WIDTH, B.LENGTH,
                       B.CRSH_UOMDIMENSION, B.SALEORDER_NO, '' AS INV3_MATERIALIN, '' AS INV2_ENDCUSTOMERPO
                FROM PREPCKNG2 AS A
                INNER JOIN CRSHPROD1 AS B ON B.PRODUCT_NO = A.PRODUCT_NO
                WHERE A.PREPACK_NO = :code
                ORDER BY A.PRODUCT_NO ASC";
    } else {
        $sql = "SELECT A.INVOICE_NO, A.INVOICE_ITEM, A.SKID_NO, A.PRODUCT_NO, A.INV3_MATERIALIN, A.COIL_NO, A.CSTMSPPL_ID,
                       A.INV3_PONO, A.INV3_CUSTOMERPARTNO, A.IN3U_NETWEIGHT, A.PRODUCT_ID, A.ALLOY, A.TEMPER,
                       A.IN3U_THICKNESS, A.IN3U_WIDTH, A.IN3U_LENGTH, A.IN3U_UOMDIMENSION, A.THICKNESS, A.WIDTH,
                       A.LENGTH, B.LINE_PROCESS, B.SALEORDER_NO, D.INV2_ENDCUSTOMERPO
                FROM INVCPRCS3 AS A
                INNER JOIN PACKPROD1 AS B ON B.PRODUCT_NO = A.PRODUCT_NO
                LEFT JOIN INVCPRCS2 AS D ON A.INVOICE_NO = D.INVOICE_NO AND A.INVOICE_ITEM = D.INVOICE_ITEM
                WHERE A.INVOICE_NO = :code
                ORDER BY A.INVOICE_ITEM ASC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute([':code' => $codeId]);
    $rows = $stmt->fetchAll();

    if (count($rows) === 0) {
        echo json_encode(["status" => "error", "message" => "ไม่พบข้อมูลเอกสารเลขที่: $codeId"]);
        exit;
    }

    // 2. ดึงข้อมูลลูกค้า (Consignee / Notify) จาก CSSPMSTR1
    $customerId = cleanStr($rows[0]['CSTMSPPL_ID']);
    $stmtCust = $conn->prepare("SELECT * FROM CSSPMSTR1 WHERE CSTMSPPL_ID = :cid");
    $stmtCust->execute([':cid' => $customerId]);
    $custRow = $stmtCust->fetch();

    $certType = ($custRow && isset($custRow['MILL_CERTIFICATE'])) ? cleanStr($custRow['MILL_CERTIFICATE']) : 'C';
    if ($certType === 'N') {
        $certCompany = cleanStr($custRow['NOTIFY_COMPANY'] ?? '');
        $certAddress = trim(cleanStr($custRow['NOTIFY_ADDRESS1'] ?? '') . ' ' . cleanStr($custRow['NOTIFY_ADDRESS2'] ?? '') . ' ' . cleanStr($custRow['NOTIFY_ADDRESS3'] ?? ''));
    } else {
        $certCompany = cleanStr($custRow['CONSIGNEE_COMPANY'] ?? '');
        $certAddress = trim(cleanStr($custRow['CONSIGNEE_ADDRESS1'] ?? '') . ' ' . cleanStr($custRow['CONSIGNEE_ADDRESS2'] ?? '') . ' ' . cleanStr($custRow['CONSIGNEE_ADDRESS3'] ?? ''));
    }

    // 3. ดึงหมายเหตุท้ายเอกสาร (INV1_MCREMARK1 - 8) และ INV1_MAL_INVOICE
    $mcRemarks = [];
    $malInvoice = "";
    $stmtInv = $conn->prepare("SELECT * FROM INVCPRCS1 WHERE INVOICE_NO = :inv");
    $stmtInv->execute([':inv' => $codeId]);
    $invRow = $stmtInv->fetch();
    if ($invRow) {
        $malInvoice = cleanStr($invRow['INV1_MAL_INVOICE'] ?? '');
        for ($i = 1; $i <= 8; $i++) {
            $rem = cleanStr($invRow["INV1_MCREMARK$i"] ?? '');
            if ($rem !== '') $mcRemarks[] = $rem;
        }
    }

    // เตรียม Statement ที่ต้องใช้ซ้ำใน Loop
    $stmtOrder = $conn->prepare("SELECT CTM1_SCRAPWIRE FROM CSTMORDR1 WHERE SALEORDER_NO = :so");
    $stmtCoil  = $conn->prepare("
        SELECT A.*, B.PRODUCT_REFERENCE, B.CSTMSPPL_ID AS SUPPLIER_ID, B.PRIMARY_SMELT, B.SECONDARY_SMELT,
               B.COUNTRY_MELT, B.COUNTRY_ORIGIN, B.ALLOY AS COIL_ALLOY, B.ACTUAL_WIDTH,
               C.TI AS STND_TI, C.AL_MIN, C.AL_MAX, C.FE_MIN, C.FE_MAX, C.SI_MIN, C.SI_MAX,
               C.MN_MIN, C.MN_MAX, C.MG_MIN, C.MG_MAX, C.CR_MIN, C.CR_MAX, C.CU_MIN, C.CU_MAX,
               C.ZN_MIN, C.ZN_MAX, C.PB_MIN, C.PB_MAX
        FROM COILINSP1 AS A
        INNER JOIN COILPROD1 AS B ON A.COIL_NO = B.COIL_NO
        INNER JOIN CMPSMSTR1 AS C ON B.ALLOY = C.ALLOY AND B.CSTMSPPL_ID = C.CSTMSPPL_ID
        WHERE A.COIL_NO = :coil_no
    ");
    $stmtCrshInsp = $conn->prepare("SELECT * FROM CRSHINSP1 WHERE PRODUCT_NO = :pno");
    $stmtCrshStat = $conn->prepare("SELECT AVG(THICKNESS) AS AVG_THK, STDEV(THICKNESS) AS STD_THK FROM CRSHINSP2 WHERE PRODUCT_NO = :pno");
    $stmtStnd     = $conn->prepare("SELECT * FROM STNDMSTR1 WHERE ALLOY = :alloy AND TEMPER = :temper AND THICKNESS = :thk AND WIDTH = :wid AND LENGTH = :len");
    $stmtAstm     = $conn->prepare("SELECT * FROM [000-ASTM B209-14 Mill Certificate] WHERE PRODUCT_NO = :pno");

    $items = [];
    $autoRemark = "";
    $recCounter = 0;

    foreach ($rows as $r) {
        $recCounter++;
        $productNo   = cleanStr($r['PRODUCT_NO']);
        $productId   = cleanStr($r['PRODUCT_ID']);
        $lineProcess = cleanStr($r['LINE_PROCESS']);
        $alloy       = cleanStr($r['ALLOY']);
        $temper      = cleanStr($r['TEMPER']);
        $materialIn  = cleanStr($r['INV3_MATERIALIN'] ?? '');

        // เงื่อนไข Special Invoice สำหรับลูกค้า HAITI
        $displayInvoice = ($specialInvoice !== "" && $customerId === "HAITI") ? $specialInvoice : ($isPrePack ? cleanStr($r['PREPACK_NO']) : cleanStr($r['INVOICE_NO']));

        // เงื่อนไข Caster = DC สำหรับลูกค้า AEQUS + BOI-IMP1
        $caster = ($customerId === "AEQUS" && $materialIn === "BOI-IMP1") ? "DC" : "";

        // เช็ก Scrap Wire (เติม SW หน้า Alloy)
        $stmtOrder->execute([':so' => cleanStr($r['SALEORDER_NO'])]);
        $ordRow = $stmtOrder->fetch();
        if ($ordRow && (int)$ordRow['CTM1_SCRAPWIRE'] === 1) {
            $alloy = "SW" . $alloy;
        }

        // หาเลข Coil ที่ใช้อ้างอิง
        $targetCoil = ($productId === "CO" && $lineProcess !== "D") ? $productNo : cleanStr($r['COIL_NO']);
        $stmtCoil->execute([':coil_no' => $targetCoil]);
        $coilRow = $stmtCoil->fetch();

        $supplier = $coilRow ? cleanStr($coilRow['SUPPLIER_ID']) : "";
        $primarySmelt = $coilRow ? cleanStr($coilRow['PRIMARY_SMELT']) : "";
        $secondarySmelt = $coilRow ? cleanStr($coilRow['SECONDARY_SMELT']) : "";
        $countryMelt = $coilRow ? cleanStr($coilRow['COUNTRY_MELT']) : "";
        $countryOrigin = $coilRow ? cleanStr($coilRow['COUNTRY_ORIGIN']) : "";

        // สร้าง Remark อัตโนมัติสำหรับลูกค้ากลุ่ม MIL
        if ($autoRemark === "" && $coilRow) {
            if ($customerId === "MIL-AP" && $supplier === "MAT") {
                if (in_array($materialIn, ["BOI-MAT2", "BOI-GRS1", "BOI-GRS2"])) {
                    $autoRemark = "Remark: 98% post-consumer recycled content. The UTS value is O temper because these products were annealed in order to improve the cleanliness of product surface.";
                } else {
                    $autoRemark = "Remark: The UTS value is O temper because these products were annealed in order to improve the cleanliness of product surface.";
                }
            } elseif (in_array($customerId, ["MIL-CE", "MIL-SS", "MIL-HA"]) && in_array($materialIn, ["BOI-MAT2", "BOI-GRS1", "BOI-GRS2"])) {
                $autoRemark = "Remark: 98% post-consumer recycled content.";
            }
        }

        // ค่าเคมี (Actual และ Standard Min/Max)
        $chemAct = []; $chemMin = []; $chemMax = [];
        $elements = ['AL', 'FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'PB', 'TI', 'NI', 'SN', 'SB', 'BE', 'BI', 'CD', 'IN'];
        foreach ($elements as $el) {
            $chemAct[$el] = $coilRow ? (float)$coilRow["CHECK_$el"] : 0;
            $chemMin[$el] = ($coilRow && isset($coilRow["{$el}_MIN"])) ? (float)$coilRow["{$el}_MIN"] : 0;
            $chemMax[$el] = ($coilRow && isset($coilRow["{$el}_MAX"])) ? (float)$coilRow["{$el}_MAX"] : 0;
        }
        $chemMax['TI'] = $coilRow ? (float)$coilRow['STND_TI'] : 0;

        // กรองธาตุเฉพาะลูกค้า MAL + MIL
        if ($supplier === "MAL" && substr($customerId, 0, 3) === "MIL") {
            $allowed = ($coilRow['COIL_ALLOY'] === "3003") ? ['FE', 'SI', 'MN'] : ['FE', 'SI'];
            foreach ($elements as $el) {
                if (!in_array($el, $allowed)) {
                    $chemAct[$el] = null; $chemMin[$el] = null; $chemMax[$el] = null;
                }
            }
        }

        // ค่าทดสอบทางกล & ความหนา (แยกตาม CO vs CC/SH/WR/NC)
        $avgThk = 0; $stdThk = 0; $actualWidth = 0;
        if ($productId === "CO") {
            $refCoil = ($lineProcess === "D") ? cleanStr($r['COIL_NO']) : cleanStr($coilRow['PRODUCT_REFERENCE'] ?? '');
            $uts1 = (float)($coilRow['UTS'] ?? 0);
            $uts2 = (float)($coilRow['UTS1'] ?? 0);
            $ys1  = (float)($coilRow['YIELD_STRENGTH'] ?? 0);
            $ys2  = (float)($coilRow['YIELD_STRENGTH1'] ?? 0);
            $el1  = (float)($coilRow['ELONGATION'] ?? 0);
            $el2  = (float)($coilRow['ELONGATION1'] ?? 0);
            $ear1 = (float)($coilRow['EARING'] ?? 0);
            $ear2 = (float)($coilRow['EARING1'] ?? 0);
            $minThk = (float)($coilRow['MINIMUM_THICKNESS'] ?? 0);
            $maxThk = (float)($coilRow['MAXIMUM_THICKNESS'] ?? 0);
            $appearance = cleanStr($coilRow['OIN1_APPEARANCE'] ?? '');
            $dimensionRes = cleanStr($coilRow['OIN1_DIMENSION'] ?? '');
            if (in_array($customerId, ["CSNF", "TICC"])) {
                $actualWidth = (float)($coilRow['ACTUAL_WIDTH'] ?? 0);
            }
            $stndLen = 0;
        } else {
            $refCoil = cleanStr($r['COIL_NO']);
            $stmtCrshInsp->execute([':pno' => $productNo]);
            $crshRow = $stmtCrshInsp->fetch();

            $uts1 = (float)($crshRow['UTS'] ?? 0);
            $uts2 = (float)($crshRow['UTS1'] ?? 0);
            $ys1  = (float)($crshRow['YIELD_STRENGTH'] ?? 0);
            $ys2  = (float)($crshRow['YIELD_STRENGTH1'] ?? 0);
            $el1  = (float)($crshRow['ELONGATION'] ?? 0);
            $el2  = (float)($crshRow['ELONGATION1'] ?? 0);
            $ear1 = (float)($crshRow['EARING'] ?? 0);
            $ear2 = (float)($crshRow['EARING1'] ?? 0);
            $minThk = (float)($crshRow['MINIMUM_THICKNESS'] ?? 0);
            $maxThk = (float)($crshRow['MAXIMUM_THICKNESS'] ?? 0);
            $appearance = cleanStr($crshRow['CIN1_APPEARANCE'] ?? '');
            $dimensionRes = cleanStr($crshRow['CIN1_DIMENSION'] ?? '');

            $stmtCrshStat->execute([':pno' => $productNo]);
            $statRow = $stmtCrshStat->fetch();
            $avgThk = round((float)($statRow['AVG_THK'] ?? 0), 3);
            $stdThk = round((float)($statRow['STD_THK'] ?? 0), 3);
            $stndLen = (float)$r['LENGTH'];
        }

        if ($showMaxMin === 0) {
            $minThk = 0; $maxThk = 0;
        }

        // ค่ามาตรฐานจาก STNDMSTR1 (รองรับทั้งตรงเป๊ะและกรณี Length = 0)
        $stmtStnd->execute([
            ':alloy'  => cleanStr($r['ALLOY']),
            ':temper' => $temper,
            ':thk'    => round((float)$r['THICKNESS'], 3),
            ':wid'    => round((float)$r['WIDTH'], 3),
            ':len'    => round((float)$stndLen, 3)
        ]);
        $stndRow = $stmtStnd->fetch();

        // ถ้าไม่เจอ (เช่น ใน STNDMSTR1 บันทึก LENGTH = 0 หรือ WIDTH = 0) ให้ลองค้นหาแบบ LENGTH = 0
        if (!$stndRow && $stndLen > 0) {
            $stmtStnd->execute([
                ':alloy'  => cleanStr($r['ALLOY']),
                ':temper' => $temper,
                ':thk'    => round((float)$r['THICKNESS'], 3),
                ':wid'    => round((float)$r['WIDTH'], 3),
                ':len'    => 0
            ]);
            $stndRow = $stmtStnd->fetch();
        }

        // ข้อมูล ASTM B209 (MCTFFORM4)
        $stmtAstm->execute([':pno' => $productNo]);
        $astmRow = $stmtAstm->fetch();
        $recNoStr = (string)$recCounter;
        $batchNo = ""; $loc1 = ""; $loc2 = ""; $bend = ""; $iUnit = 0;
        $uts3 = 0; $ys3 = 0; $el3 = 0;

        if ($astmRow) {
            $jobRemark = cleanStr($astmRow['JOB_REMARK'] ?? '');
            $batchNo = cleanStr($astmRow['BATCH_PALLETE'] ?? '');
            if ($batchNo === '') $batchNo = cleanStr($astmRow['BATCH_COIL1'] ?? '');
            if ($batchNo === '') $batchNo = cleanStr($astmRow['BATCH_COIL2'] ?? '');
            if ($batchNo === '') $batchNo = cleanStr($astmRow['BATCH_COIL3'] ?? '');
            if ($batchNo === '') $batchNo = cleanStr($astmRow['BATCH_COIL4'] ?? '');

            if (stripos($jobRemark, "ASTM-B209") !== false || stripos($jobRemark, "ASTM B209") !== false) {
                $loc1 = "FRONT END";
                $loc2 = "BACK END";
                $bend = "NO CRACK";
                $uts3 = $uts2; $ys3 = $ys2; $el3 = $el2;
                $thkVal = $isPrePack ? (float)$r['THICKNESS'] : (float)$r['IN3U_THICKNESS'];
                $widVal = $isPrePack ? (float)$r['WIDTH'] : (float)$r['IN3U_WIDTH'];
                $lenVal = $isPrePack ? (float)$r['LENGTH'] : (float)$r['IN3U_LENGTH'];
                if ($thkVal > 0 && $widVal > 0 && $lenVal > 0) {
                    $iUnit = (float)($astmRow['I_UNIT'] ?? 0);
                }
            }
        }

        // จัดโครงสร้างข้อมูลแต่ละรายการส่งกลับเป็น JSON
        $items[] = [
            "rec_no"         => $recNoStr,
            "product_no"     => $productNo,
            "ref_coil_no"    => $refCoil,
            "customer_part"  => $isPrePack ? cleanStr($r['CTM2_CUSTOMERPARTNO']) : cleanStr($r['INV3_CUSTOMERPARTNO']),
            "po_no"          => $isPrePack ? cleanStr($r['CTM2_PONO']) : cleanStr($r['INV3_PONO']),
            "end_customer_po"=> cleanStr($r['INV2_ENDCUSTOMERPO'] ?? ''),
            "batch_no"       => $batchNo,
            "alloy"          => $alloy,
            "caster"         => $caster,
            "temper"         => $temper,
            "primary_smelt"  => $primarySmelt,
            "secondary_smelt"=> $secondarySmelt,
            "country_melt"   => $countryMelt,
            "country_origin" => $countryOrigin,
            "origin_remark"  => "Country of origin: $countryOrigin  Country of most recent cast: $countryMelt  Country of largest smelt: $primarySmelt  Country of second largest smelt: $secondarySmelt",
            "dimension" => [
                "thickness"     => $isPrePack ? round((float)$r['THICKNESS'], 3) : round((float)$r['IN3U_THICKNESS'], 3),
                "width"         => $isPrePack ? round((float)$r['WIDTH'], 3) : round((float)$r['IN3U_WIDTH'], 3),
                "length"        => $isPrePack ? round((float)$r['LENGTH'], 3) : round((float)$r['IN3U_LENGTH'], 3),
                "uom"           => $isPrePack ? cleanStr($r['CRSH_UOMDIMENSION']) : cleanStr($r['IN3U_UOMDIMENSION']),
                "actual_width"  => round($actualWidth, 2),
                "min_thickness" => round($minThk, 3),
                "max_thickness" => round($maxThk, 3),
                "avg_thickness" => $avgThk,
                "std_thickness" => $stdThk,
                "stnd_min_thk"  => $stndRow ? (float)$stndRow['STND_MINTHICKNESS'] : 0,
                "stnd_max_thk"  => $stndRow ? (float)$stndRow['STND_MAXTHICKNESS'] : 0,
            ],
            "net_weight"     => $isPrePack ? round((float)$r['NET_WEIGHT'], 0) : round((float)$r['IN3U_NETWEIGHT'], 0),
            "chemical" => [
                "actual" => $chemAct,
                "min"    => $chemMin,
                "max"    => $chemMax
            ],
            "mechanical" => [
                "uts_ksi"       => round($uts1, 2),
                "uts2_ksi"      => round($uts2, 2),
                "uts3_ksi"      => $uts3,
                "uts_mpa"       => round($uts1 * 6.89, 2),
                "uts2_mpa"      => round($uts2 * 6.89, 2),
                "ys_ksi"        => round($ys1, 2),
                "ys2_ksi"       => round($ys2, 2),
                "ys3_ksi"       => $ys3,
                "ys_mpa"        => round($ys1 * 6.89, 2),
                "ys2_mpa"       => round($ys2 * 6.89, 2),
                "elong"         => round($el1, 2),
                "elong2"        => round($el2, 2),
                "elong3"        => $el3,
                "elong"         => round($el1, 2),
                "elong2"        => round($el2, 2),
                "stnd_min_uts_ksi" => $stndRow ? (float)$stndRow['STND_MINUTS'] : 0,
                "stnd_max_uts_ksi" => $stndRow ? (float)$stndRow['STND_MAXUTS'] : 0,
                "stnd_min_uts_mpa" => $stndRow ? round((float)$stndRow['STND_MINUTS'] * 6.89, 2) : 0,
                "stnd_max_uts_mpa" => $stndRow ? round((float)$stndRow['STND_MAXUTS'] * 6.89, 2) : 0,
                "stnd_min_ys_ksi"  => $stndRow ? (float)$stndRow['STND_MINYIELDSTRENGTH'] : 0,
                "stnd_max_ys_ksi"  => $stndRow ? (float)$stndRow['STND_MAXYIELDSTRENGTH'] : 0,
                "stnd_min_ys_mpa"  => $stndRow ? round((float)$stndRow['STND_MINYIELDSTRENGTH'] * 6.89, 2) : 0,
                "stnd_max_ys_mpa"  => $stndRow ? round((float)$stndRow['STND_MAXYIELDSTRENGTH'] * 6.89, 2) : 0,
                "stnd_min_elong"   => $stndRow ? (float)$stndRow['STND_MINELONGATION'] : 0,
                "stnd_max_elong"   => $stndRow ? (float)$stndRow['STND_MAXELONGATION'] : 0,
                "stnd_min_earing"  => $stndRow ? (float)$stndRow['STND_MINEARING'] : 0,
                "stnd_max_earing"  => $stndRow ? (float)$stndRow['STND_MAXEARING'] : 0,
            ],
            "scd_force" => [
                "os" => $coilRow ? (float)$coilRow['SCD_OS'] : 0,
                "ds" => $coilRow ? (float)$coilRow['SCD_DS'] : 0,
            ],
            "medium_flow" => [
                "upper" => $coilRow ? cleanStr($coilRow['MDF_UPPER']) : "",
                "lower" => $coilRow ? cleanStr($coilRow['MDF_LOWER']) : "",
            ],
            "astm" => [
                "location1" => $loc1,
                "location2" => $loc2,
                "bend"      => $bend,
                "i_unit"    => $iUnit
            ],
            "result" => [
                "appearance" => $appearance,
                "dimension"  => $dimensionRes
            ]
        ];

        $originRemark = "Country of origin: $countryOrigin  Country of most recent cast: $countryMelt  Country of largest smelt: $primarySmelt  Country of second largest smelt: $secondarySmelt";
        if ($customerId === "MANC") {
            $originRemark = "COUNTRY OF ORIGIN - $countryOrigin COUNTRY OF ORIGIN MARKING – $countryOrigin  1. COUNTRY OF MELT  $countryMelt  2. LARGEST COUNTRY OF SMELT $primarySmelt 3. SECOND LARGEST COUNTRY OF SMELT  $secondarySmelt";
        }        
    }

    echo json_encode([
        "status" => "success",
        "header" => [
            "company_name"    => "MEYER ALUMINIUM (THAILAND) CO.,LTD.",
            "company_address" => "38/32 MOO 5, LAEM CHABANG INDUSTRIAL ESTATE, TUNGSUKLA, SRIRACHA, CHONBURI, 20230 THAILAND",
            "form_title"      => $formTitle,
            "invoice_no"      => $displayInvoice ?? $codeId,
            "mal_invoice"     => $malInvoice,
            "internal_code"   => $codeId,
            "special_invoice" => $specialInvoice,
            "print_date"      => date("d/m/Y"),
            "customer_id"     => $customerId,
            "issue_company"   => $certCompany,
            "issue_address"   => $certAddress,
            "show_standard"   => $showStandard,
            "standard_name"   => $standardName,
            "auto_remark"     => $autoRemark,
            "mc_remarks"      => $mcRemarks
        ],
        "items" => $items
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}