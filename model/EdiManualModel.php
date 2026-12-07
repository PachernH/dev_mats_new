<?php
require_once __DIR__ . '/SimpleXlsxReader.php';

class EdiManualModel {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    private function formatItem3Digits($item): string {
        $clean = trim((string)$item);
        if ($clean === '') return '';
        if (is_numeric($clean)) {
            $clean = (string)(int)$clean;
        }
        return str_pad($clean, 3, '0', STR_PAD_LEFT);
    }

    /**
     * สูตรคำนวณน้ำหนักต่อชิ้น (WeightPerPiece)
     */
    public function calculateWeightPerPiece(string $productId, float $width, float $length, float $thickness, float $areaSize = 0.0): float {
        $productId = strtoupper(trim($productId));
        if ($width == 0.0 || $thickness == 0.0) return 0.0;

        switch ($productId) {
            case 'CC':
            case 'CR':
                $val = (((((22.0 / 7.0) * ($width * $width)) / 4.0) * $thickness) / 1000000.0) * 2.71;
                return round($val, 4);
            case 'SH':
                if ($length == 0.0) return 0.0;
                $val = (($width * $length * $thickness) / 1000000.0) * 2.71;
                return round($val, 4);
            case 'NC':
                if ($areaSize != 0.0) {
                    $val = (($areaSize * $thickness) / 1000000.0) * 2.71;
                    return round($val, 4);
                }
                return 0.0;
            case 'CO':
                return 3500.0;
            default:
                return 0.0;
        }
    }

    /**
     * ดึงข้อมูลราคา LME, MJP และค่าสถิติจากตาราง LME3MNTH1 ตัวใหม่ (แยกกลุ่ม 3M / CASH)
     */
    private function lookupLmeFromMaster(string $lmeType, string $lmeDate, string $mjpDate = ''): array {
        $type = strtoupper(trim($lmeType));
        if ($type === 'D-DIALY') $type = 'D-DAILY';

        $isCash = (strpos($type, 'CASH') !== false);
        $prefix = $isCash ? 'LMECASH_' : 'LME3M_';

        $colMap = [
            'D-DAILY'        => 'LME3M_DAILY',
            'B-WBP LME'      => 'LME3M_WBPLME',
            'W-WBP'          => 'LME3M_WBP',
            'M-MONTHLY'      => 'LME3M_MONTHLY',
            'D-DAILY CASH'   => 'LMECASH_DAILY',
            'B-WBP LME CASH' => 'LMECASH_WBPLME',
            'B-WBP CASH'     => 'LMECASH_WBPLME',
            'W-WBP CASH'     => 'LMECASH_WBP',
            'M-MONTHLY CASH' => 'LMECASH_MONTHLY',
        ];

        $res = [
            'found_lme'   => false,
            'lme_col'     => $colMap[$type] ?? '',
            'lme_price'   => 0.0,
            'mjp_price'   => 0.0,
            'stdev'       => 0.0,
            'factor'      => 0.0,
            'stdx_factor' => 0.0,
            'is_manual'   => ($type === 'O-MANUALLY'),
            'error'       => ''
        ];

        if ($lmeDate !== '' && $lmeDate > '2000-01-01') {
            $stmt = $this->pdo->prepare("SELECT * FROM LME3MNTH1 WHERE LME_DATE = ?");
            $stmt->execute([$lmeDate]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $res['found_lme']   = true;
                $res['stdev']       = (float)($row[$prefix . 'STDEV'] ?? 0);
                $res['factor']      = (float)($row[$prefix . 'FACTOR'] ?? 0);
                $res['stdx_factor'] = (float)($row[$prefix . 'STDXFACTOR'] ?? 0);

                if ($res['lme_col'] !== '' && isset($row[$res['lme_col']])) {
                    $res['lme_price'] = round((float)$row[$res['lme_col']], 2);
                }
                if ($mjpDate === '' || $mjpDate <= '2000-01-01') {
                    $res['mjp_price'] = round((float)($row[$prefix . 'MJP'] ?? 0), 2);
                }
            } elseif ($res['lme_col'] !== '') {
                $res['error'] = "ไม่พบวันที่ $lmeDate ในตาราง LME3MNTH1";
            }
        }

        if ($mjpDate !== '' && $mjpDate > '2000-01-01') {
            $stmtM = $this->pdo->prepare("SELECT {$prefix}MJP AS mjp_val FROM LME3MNTH1 WHERE LME_DATE = ?");
            $stmtM->execute([$mjpDate]);
            if ($mRow = $stmtM->fetch(PDO::FETCH_ASSOC)) {
                $res['mjp_price'] = round((float)($mRow['mjp_val'] ?? 0), 2);
            }
        }

        return $res;
    }

    /**
     * อ่านไฟล์ Manual (.xlsx หรือ .csv) พร้อม Strict Format Guard ป้องกันไฟล์ผิดประเภท
     */
    public function parseAndValidateFile(string $filePath, string $originalName, string $uploadDate): array {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $rawRows = [];

        if ($ext === 'csv') {
            $handle = fopen($filePath, 'r');
            if (!$handle) throw new Exception('ไม่สามารถเปิดไฟล์ CSV ได้');

            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") rewind($handle);

            $firstLine = fgets($handle);
            if ($firstLine === false || trim($firstLine) === '') {
                fclose($handle);
                throw new Exception('ไม่พบข้อมูลภายในไฟล์ CSV');
            }

            $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
            rewind($handle);
            if ($bom === "\xEF\xBB\xBF") fread($handle, 3);

            $lineNo = 0;
            while (($col = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNo++;
                $col = array_map(function($val) {
                    $v = (string)$val;
                    return !mb_check_encoding($v, 'UTF-8') ? mb_convert_encoding($v, 'UTF-8', 'Windows-874') : $v;
                }, $col);
                $rawRows[$lineNo] = $col;
            }
            fclose($handle);
        } elseif ($ext === 'xlsx') {
            $rawRows = SimpleXlsxReader::parse($filePath, 'master');
        } else {
            throw new Exception('รองรับเฉพาะไฟล์ .xlsx หรือ .csv เท่านั้น');
        }

        if (empty($rawRows)) {
            throw new Exception('ไม่พบข้อมูลในไฟล์ที่อัปโหลด');
        }

        // Strict Format Guard: ตรวจสอบแถว Header แถวที่ 1
        $headerRow = reset($rawRows);
        $colMap = [];
        foreach ($headerRow as $idx => $colName) {
            $key = strtoupper(trim((string)$colName));
            if ($key !== '') {
                $colMap[$key] = $idx;
            }
        }

        // 1) ถ้าไม่มีคำว่า CSTMSPPL_ID ในแถวแรก แปลว่าเป็นไฟล์ MILO (ไม่มี Header)
        if (!isset($colMap['CSTMSPPL_ID'])) {
            throw new Exception('รูปแบบไฟล์ไม่ถูกต้อง! ไม่พบหัวตาราง (CSTMSPPL_ID) ในแถวที่ 1 — หากเป็นไฟล์ของลูกค้า MILO กรุณาไปอัปโหลดที่เมนู "Auto EDI Upload (MILO)" ครับ');
        }

        // 2) ถ้ามี BUYER_ID หรือ SCRAP_WIRE แปลว่าเป็น Template ของสาย Auto EDI
        if (isset($colMap['BUYER_ID']) || isset($colMap['SCRAP_WIRE'])) {
            throw new Exception('ไฟล์นี้เป็น Template ของระบบ Auto EDI (MILO) กรุณาไปอัปโหลดที่เมนู "Auto EDI Upload (MILO)" ครับ');
        }

        // 3) ตรวจสอบว่ามีคอลัมน์เฉพาะของงาน Manual อย่างน้อย 1 คอลัมน์
        $hasManualCols = isset($colMap['MATERIAL_IN']) || isset($colMap['MATERIAL IN']) || isset($colMap['LMETYPE']) || isset($colMap['CTM2_LMETPE']) || isset($colMap['CTM2_LMETYPE']);
        if (!$hasManualCols) {
            throw new Exception('ไม่พบคอลัมน์เฉพาะของงาน Manual (MATERIAL_IN หรือ LMETYPE) กรุณาดาวน์โหลดไฟล์ต้นแบบ Manual ใหม่ครับ');
        }

        $getVal = function(array $row, array $possibleNames) use ($colMap): string {
            foreach ($possibleNames as $name) {
                $k = strtoupper($name);
                if (isset($colMap[$k])) {
                    return trim((string)($row[$colMap[$k]] ?? ''));
                }
            }
            return '';
        };

        $validatedRows = [];
        $summary = ['total' => 0, 'valid' => 0, 'duplicate' => 0, 'error' => 0];
        $isFirst = true;

        foreach ($rawRows as $rowNum => $r) {
            if ($isFirst) {
                $isFirst = false;
                continue; // ข้ามแถว Header
            }

            $customer = $getVal($r, ['CSTMSPPL_ID']);
            $poNo     = $getVal($r, ['CTM2_PONO', 'PO_NO']);
            $prodId   = $getVal($r, ['PRODUCT_ID']);

            if ($customer === '' && $poNo === '' && $prodId === '') {
                continue; // ข้ามแถวว่างคั่นกลาง
            }

            $lmeTypeRaw = strtoupper($getVal($r, ['LMETYPE', 'CTM2_LMETPE', 'CTM2_LMETYPE']));
            if ($lmeTypeRaw === 'D-DIALY') $lmeTypeRaw = 'D-DAILY';

            $mapped = [
                'row_num'            => $rowNum,
                'edited'             => false,
                'customer'           => $customer,
                'po_no'              => $poNo,
                'po_item'            => $this->formatItem3Digits($getVal($r, ['CTM2_POITEM', 'PO_ITEM'])),
                'order_category'     => strtoupper($getVal($r, ['ORDER_CATEGORY'])),
                'material_in'        => strtoupper($getVal($r, ['MATERIAL_IN', 'Material in'])),
                'schedule_date'      => SimpleXlsxReader::parseExcelDate($getVal($r, ['SCHEDULE_DATE', 'ETD_DATE'])),
                'request_date'       => SimpleXlsxReader::parseExcelDate($getVal($r, ['REQUEST_DATE'])),
                'customer_order'     => $getVal($r, ['CUSTOMER_ORDER']),
                'customer_saleorder' => $getVal($r, ['CUSTOMER_SALEORDER']),
                'end_customer_name'  => $getVal($r, ['CTM2_ENDCUSTOMERNAME', 'END_CUSTOMER_NAME']),
                'end_customer_po'    => $getVal($r, ['CTM2_ENDCUSTOMERPO', 'END_CUSTOMER_PO']),
                'customer_partno'    => $getVal($r, ['CTM2_CUSTOMERPARTNO', 'CUSTOMER_PARTNO']),
                'product'            => strtoupper($prodId),
                'alloy'              => $getVal($r, ['ALLOY']),
                'temper'             => $getVal($r, ['TEMPER']),
                'produce_temper1'    => $getVal($r, ['PRODUCE_TEMPER1']),
                'produce_temper2'    => $getVal($r, ['PRODUCE_TEMPER2']),
                'grade'              => $getVal($r, ['GRADE']),
                'produce_grade1'     => $getVal($r, ['PRODUCE_GRADE1']),
                'produce_grade2'     => $getVal($r, ['PRODUCE_GRADE2']),
                'sg'                 => $getVal($r, ['SURFACE_GRADE']),
                'mg'                 => $getVal($r, ['METALLURGICAL_GRADE']),
                't5_temp'            => $getVal($r, ['T5_TEMPERATURE']),
                'flatness_grade'     => $getVal($r, ['FLATNESS_GRADE']),
                'thickness'          => round((float)$getVal($r, ['THICKNESS']), 3),
                'width'              => round((float)$getVal($r, ['WIDTH']), 3),
                'length'             => round((float)$getVal($r, ['LENGTH']), 3),
                'uom_dim'            => strtolower($getVal($r, ['CT2U_UOMDIMENSION', 'UOM_DIMENSION'])),
                'work_process'       => strtoupper($getVal($r, ['WORK_PROCESS'])),
                'order_weight'       => round((float)$getVal($r, ['CTM2_ORDERWEIGHT', 'ORDER_QTY', 'ORDER_WEIGHT']), 0),
                'uom_weight'         => strtolower($getVal($r, ['CT2U_UOMWEIGHT', 'UOM_WEIGHT'])),
                'coil_max_weight'    => round((float)$getVal($r, ['COIL_WEIGHTMAXPRICE', 'COIL_WEIGHTMAXPIECE', 'COIL_MAX_WEIGHT']), 0),
                'max_tol'            => (int)round((float)$getVal($r, ['JOB_MAXTOLERANCE', 'MAX_TOLERANCE']), 0),
                'min_tol'            => (int)round((float)$getVal($r, ['JOB_MINTOLERANCE', 'MIN_TOLERANCE']), 0),
                'job_remark'         => $getVal($r, ['JOB_REMARK']),
                'exchange_rate'      => (float)$getVal($r, ['EXCHANGE_RATE']),
                'unit_price'         => round((float)$getVal($r, ['CTM2_ACTUALPRICE', 'UNIT_PRICE']), 4),
                'currency'           => strtoupper($getVal($r, ['CURRENCY_ID'])),
                'lme_type'           => $lmeTypeRaw,
                'lme_date'           => SimpleXlsxReader::parseExcelDate($getVal($r, ['CTM2_LMEDATE', 'LME_DATE'])),
                'lme'                => round((float)$getVal($r, ['CTM2_ORDERLME', 'LME']), 2),
                'mjp_date'           => SimpleXlsxReader::parseExcelDate($getVal($r, ['CTM2_MJPDATE', 'MJPDATE'])),
                'coil_from'          => strtoupper($getVal($r, ['UseCoilForm', 'COIL_FROM']))
            ];

            $res = $this->validateRow($mapped, $uploadDate);
            $summary['total']++;
            if ($res['status'] === 'ERROR') $summary['error']++;
            elseif ($res['status'] === 'DUPLICATE') $summary['duplicate']++;
            else $summary['valid']++;

            $validatedRows[] = $res;
        }

        if ($summary['total'] === 0) {
            throw new Exception('ไม่พบรายการข้อมูลในไฟล์');
        }

        return ['summary' => $summary, 'rows' => $validatedRows];
    }

    /**
     * ตรวจสอบความถูกต้องของข้อมูล Manual 1 แถว
     */
    public function validateRow(array $data, string $uploadDate): array {
        $messages    = [];
        $remarks     = [];
        $hasError    = false;
        $isDuplicate = false;

        $rowNum        = (int)($data['row_num'] ?? 0);
        $isEdited      = !empty($data['edited']);
        $customer      = trim($data['customer'] ?? '');
        $poNo          = trim($data['po_no'] ?? '');
        $poItem        = $this->formatItem3Digits($data['po_item'] ?? '');
        $orderCategory = strtoupper(trim($data['order_category'] ?? ''));
        if ($orderCategory === '') $orderCategory = 'ORDR';

        $materialIn    = strtoupper(trim($data['material_in'] ?? ''));
        $scheduleDate  = trim($data['schedule_date'] ?? '');
        $requestDate   = trim($data['request_date'] ?? '');
        if ($requestDate === '') $requestDate = $scheduleDate;

        $custPartNo    = trim($data['customer_partno'] ?? '');
        $product       = strtoupper(trim($data['product'] ?? ''));
        $alloy         = trim($data['alloy'] ?? '');
        $temper        = trim($data['temper'] ?? '');
        $prodTemper1   = trim($data['produce_temper1'] ?? '');
        $prodTemper2   = trim($data['produce_temper2'] ?? '');
        $grade         = trim($data['grade'] ?? '');
        $prodGrade1    = trim($data['produce_grade1'] ?? '');
        $prodGrade2    = trim($data['produce_grade2'] ?? '');
        $sg            = trim($data['sg'] ?? '');
        $mg            = trim($data['mg'] ?? '');
        $t5Temp        = trim($data['t5_temp'] ?? '');
        $flatnessGrade = trim($data['flatness_grade'] ?? '');

        $thickness     = round((float)($data['thickness'] ?? 0), 3);
        $width         = round((float)($data['width'] ?? 0), 3);
        $length        = round((float)($data['length'] ?? 0), 3);
        $uomDim        = strtolower(trim($data['uom_dim'] ?? ''));
        $workProcess   = strtoupper(trim($data['work_process'] ?? ''));
        $orderWeight   = round((float)($data['order_weight'] ?? 0), 0);
        $uomWeight     = strtolower(trim($data['uom_weight'] ?? ''));
        $coilMaxWeight = round((float)($data['coil_max_weight'] ?? 0), 0);
        $maxTol        = (int)round((float)($data['max_tol'] ?? 0), 0);
        $minTol        = (int)round((float)($data['min_tol'] ?? 0), 0);
        $jobRemark     = trim($data['job_remark'] ?? '');
        $exchangeRate  = (float)($data['exchange_rate'] ?? 0);
        $unitPrice     = round((float)($data['unit_price'] ?? 0), 4);
        $currency      = strtoupper(trim($data['currency'] ?? ''));
        $lmeType       = strtoupper(trim($data['lme_type'] ?? ''));
        if ($lmeType === 'D-DIALY') $lmeType = 'D-DAILY';
        $lmeDate       = trim($data['lme_date'] ?? '');
        $lme           = round((float)($data['lme'] ?? 0), 2);
        $mjpDate       = trim($data['mjp_date'] ?? '');
        if ($mjpDate === '' && $lmeDate !== '') $mjpDate = $lmeDate;
        $coilFrom      = strtoupper(trim($data['coil_from'] ?? ''));

        // 1. ตรวจสอบลูกค้าใน CSSPMSTR1 และดึงค่า Default กรณีเว้นว่าง
        $stmtC = $this->pdo->prepare("SELECT * FROM CSSPMSTR1 WHERE CSTMSPPL_ID = ?");
        $stmtC->execute([$customer]);
        $custRow = $stmtC->fetch(PDO::FETCH_ASSOC);

        if (!$custRow) {
            $hasError = true;
            $messages[] = "ไม่พบรหัสลูกค้า ($customer) ใน CSSPMSTR1";
        } else {
            if ($currency === '')  $currency  = strtoupper(trim($custRow['CURRENCY_ID'] ?? 'USD'));
            if ($uomDim === '')    $uomDim    = strtolower(trim($custRow['UOM_DIMENSION'] ?? 'mm.'));
            if ($uomWeight === '') $uomWeight = strtolower(trim($custRow['UOM_WEIGHT'] ?? 'kg.'));
        }

        if ($uomDim === 'mm') $uomDim = 'mm.';
        elseif ($uomDim === 'inch.') $uomDim = 'inch';
        if ($uomWeight === 'kg') $uomWeight = 'kg.';
        elseif ($uomWeight === 'lbs') $uomWeight = 'lbs.';

        // 2. ตรวจสอบอัตราแลกเปลี่ยน
        if ($exchangeRate <= 0) {
            if ($currency === 'USD') {
                $exchangeRate = 1.00000;
            } elseif ($currency === 'BAHT') {
                $hasError = true;
                $messages[] = "สกุลเงิน BAHT กรุณาระบุ Exchange Rate (20 - 60)";
            }
        } elseif ($currency === 'BAHT' && ($exchangeRate < 20 || $exchangeRate > 60)) {
            $hasError = true;
            $messages[] = "Exchange Rate ($exchangeRate) ต้องอยู่ระหว่าง 20 ถึง 60";
        }

        // 3. ตรวจสอบ PO / Item และวันที่
        if ($poNo === '' || $poItem === '') {
            $hasError = true;
            $messages[] = "กรุณาระบุ PO No และ PO Item";
        }
        if ($scheduleDate === '') {
            $hasError = true;
            $messages[] = "กรุณาระบุ Schedule Date ให้ถูกต้อง";
        }

        // 4. ตรวจสอบ Product & Part No (PRODMSTR1)
        $productModel = '';
        $areaSize = 0.0;
        if ($product === 'CO') {
            $productModel = 'COIL';
            if ($coilMaxWeight <= 0) {
                $hasError = true;
                $messages[] = "สินค้า COIL ต้องระบุน้ำหนักสูงสุดต่อลูก (COIL_WEIGHTMAXPRICE > 0)";
            }
        } elseif ($product === 'CC') {
            $productModel = 'CIRCLE';
        } elseif ($product === 'WR') {
            $productModel = 'WRAP';
        } elseif ($product === 'SH' || $product === 'NC') {
            $stmtP = $this->pdo->prepare("SELECT PRODUCT_MODEL, AREA_SIZE FROM PRODMSTR1 WHERE CUSTOMER_PARTNO = ?");
            $stmtP->execute([$custPartNo]);
            if ($prodRow = $stmtP->fetch(PDO::FETCH_ASSOC)) {
                $product = 'NC';
                $productModel = $prodRow['PRODUCT_MODEL'] ?? '';
                $areaSize = (float)($prodRow['AREA_SIZE'] ?? 0);
            } else {
                if ($product === 'SH') {
                    $productModel = 'SHEET';
                } else {
                    $hasError = true;
                    $messages[] = "ไม่พบ Customer Part No ($custPartNo) ใน PRODMSTR1 สำหรับสินค้า NC";
                }
            }
        } else {
            $hasError = true;
            $messages[] = "รหัส Product ($product) ไม่ถูกต้อง";
        }

        // 5. กำหนด Coil From และตรวจสอบความสอดคล้องกับ Order Category + Material In
        if (!in_array($coilFrom, ['MAL', 'MAT'])) {
            $malAlloys = ['1050', '1070', '3003', '3004', '3105', '4006', '5052', '6061'];
            $coilFrom  = in_array($alloy, $malAlloys) ? 'MAL' : 'MAT';
        }

        $validMatIn = ['NONE-BOI', 'BOI-IMP1', 'BOI-IMP2', 'BOI-GRS1', 'BOI-MAT1', 'BOI-MAT2'];
        if (!in_array($materialIn, $validMatIn)) {
            $hasError = true;
            $messages[] = "Material In ($materialIn) ไม่ถูกต้อง";
        } else {
            if (in_array($orderCategory, ['ORDR', 'ORD1', 'ORD2'])) {
                if (in_array($materialIn, ['NONE-BOI', 'BOI-IMP1', 'BOI-IMP2']) && $coilFrom === 'MAT') {
                    $hasError = true;
                    $messages[] = "Order Category ($orderCategory), Material In ($materialIn) และ Coil From ($coilFrom) ไม่สอดคล้องกัน";
                } elseif (in_array($materialIn, ['BOI-MAT1', 'BOI-MAT2', 'BOI-GRS1']) && $coilFrom !== 'MAT') {
                    $hasError = true;
                    $messages[] = "Order Category ($orderCategory), Material In ($materialIn) และ Coil From ($coilFrom) ไม่สอดคล้องกัน";
                }
            } elseif ($orderCategory === 'OVMI') {
                if (in_array($materialIn, ['NONE-BOI', 'BOI-IMP1', 'BOI-IMP2'])) {
                    $hasError = true;
                    $messages[] = "OVMI ต้องใช้ Material In กลุ่ม BOI-MAT1/2 หรือ BOI-GRS1 เท่านั้น";
                }
            }
        }

        if ($workProcess === '') {
            $hasError = true;
            $messages[] = "กรุณาระบุ WORK_PROCESS";
        }

        // 6. ดึง LME และ MJP จากตาราง LME3MNTH1 ตัวใหม่ (แยกกลุ่ม 3M / CASH ตาม LMETYPE)
        $mjpPrice = 0.0;
        if ($lmeType !== '') {
            $lmeInfo = $this->lookupLmeFromMaster($lmeType, $lmeDate, $mjpDate);
            if ($lmeInfo['is_manual']) {
                $mjpPrice = $lmeInfo['mjp_price'];
            } elseif ($lmeInfo['lme_col'] === '') {
                $hasError = true;
                $messages[] = "LMETYPE ($lmeType) ไม่ถูกต้อง";
            } elseif ($lmeDate === '' || $lmeDate <= '2000-01-01') {
                $hasError = true;
                $messages[] = "กรุณาระบุ LME_DATE เพื่อดึงราคา $lmeType จาก LME3MNTH1";
            } elseif ($lmeInfo['found_lme']) {
                if ($lmeInfo['lme_price'] > 0) {
                    $lme = $lmeInfo['lme_price'];
                } else {
                    $messages[] = "คำเตือน: {$lmeInfo['lme_col']} วันที่ $lmeDate ใน LME3MNTH1 มีค่าเป็น 0";
                }
                $mjpPrice = $lmeInfo['mjp_price'];
            } else {
                $hasError = true;
                $messages[] = $lmeInfo['error'];
            }
        }

        // 7. สร้าง JOB_REMARK อัตโนมัติจาก STNDMSTR6 หากเว้นว่าง
        if ($jobRemark === '' && $customer !== '' && $product !== '' && $alloy !== '') {
            $stmtS6 = $this->pdo->prepare("SELECT TOP 1 * FROM STNDMSTR6 WHERE CSTMSPPL_ID = ? AND PRODUCT_ID >= ? AND ALLOY = ? AND TEMPER = ? AND THICKNESS = ? AND WIDTH = ? AND LENGTH = ?");
            $stmtS6->execute([$customer, $product, $alloy, $temper, $thickness, $width, $length]);
            if ($s6 = $stmtS6->fetch(PDO::FETCH_ASSOC)) {
                $pth  = number_format((float)($s6['THICKNESS_PTOLERANCE'] ?? 0), 2);
                $mth  = number_format((float)($s6['THICKNESS_MTOLERANCE'] ?? 0), 2);
                $pw   = number_format((float)($s6['WIDTH_PTOLERANCE'] ?? 0), 2);
                $mw   = number_format((float)($s6['WIDTH_MTOLERANCE'] ?? 0), 2);
                $pl   = number_format((float)($s6['LENGTH_PTOLERANCE'] ?? 0), 2);
                $ml   = number_format((float)($s6['LENGTH_MTOLERANCE'] ?? 0), 2);
                $flt  = number_format((float)($s6['FLATNESS'] ?? 0), 2);
                $et   = trim((string)($s6['EARING_TYPE'] ?? ''));
                $ep   = (int)($s6['EARING_PERCENT'] ?? 0);

                $r1 = "Export Order and use pallet HT/Thickness Tolerance +$pth -$mth mm.";
                if ($ml === '0.00' && $pl === '0.00') {
                    $r2 = "Diameter Tolerance +$pw -$mw mm./Flatness Tolerance <=$flt mm.";
                    $r3 = ($et === '' && $ep == 0) ? '' : "Earing $et=$ep%";
                } else {
                    $r2 = "Diameter Tolerance +$pw -$mw mm./Length Tolerance +$pl -$ml mm.";
                    $r3 = ($et === '' && $ep == 0) ? "Flatness Tolerance <=$flt mm." : "Flatness Tolerance <=$flt mm./Earing $et=$ep%";
                }
                $jobRemark = trim($r1 . ' ' . $r2 . ' ' . $r3);
            }
        }

        // 8. ตรวจสอบข้อมูลซ้ำในตารางจริงและตารางพัก
        $stmtReal = $this->pdo->prepare("SELECT A.SALEORDER_NO, A.SALEORDER_ITEM, B.JOB_ORDER FROM CSTMORDR2 AS A LEFT JOIN JOBORDER1 AS B ON A.SALEORDER_NO = B.SALEORDER_NO AND A.SALEORDER_ITEM = B.SALEORDER_ITEM WHERE A.CTM2_PONO = ? AND A.CTM2_POITEM = ?");
        $stmtReal->execute([$poNo, $poItem]);
        if ($realRow = $stmtReal->fetch(PDO::FETCH_ASSOC)) {
            $hasError = true;
            $messages[] = "สร้างในระบบแล้ว: SO {$realRow['SALEORDER_NO']}-{$realRow['SALEORDER_ITEM']} / Job {$realRow['JOB_ORDER']}";
        } else {
            $stmtEdi = $this->pdo->prepare("SELECT SALEORDER_NO, JOB_ORDER FROM EDIORDER1 WHERE CSTMSPPL_ID = ? AND PO_NO = ? AND PO_ITEM = ?");
            $stmtEdi->execute([$customer, $poNo, $poItem]);
            if ($ediRow = $stmtEdi->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($ediRow['SALEORDER_NO']) || !empty($ediRow['JOB_ORDER'])) {
                    $hasError = true;
                    $messages[] = "ซ้ำใน EDI: ออก SO ({$ediRow['SALEORDER_NO']}) / Job ({$ediRow['JOB_ORDER']}) ไปแล้ว";
                } else {
                    $isDuplicate = true;
                    $messages[] = "พบ PO-Item ($poNo-$poItem) ซ้ำใน EDIORDER1 (สถานะ OP)";
                    $remarks[] = "Duplicate data";
                }
            }
        }

        if ($isEdited) $remarks[] = "Edited on Web";
        $status = $hasError ? 'ERROR' : ($isDuplicate ? 'DUPLICATE' : 'VALID');

        return [
            'row_num'            => $rowNum,
            'edited'             => $isEdited,
            'status'             => $status,
            'messages'           => $messages,
            'remark_str'         => substr(implode(' + ', $remarks), 0, 200),
            'customer'           => $customer,
            'po_no'              => $poNo,
            'po_item'            => $poItem,
            'order_category'     => $orderCategory,
            'material_in'        => $materialIn,
            'schedule_date'      => $scheduleDate,
            'request_date'       => $requestDate,
            'customer_order'     => trim($data['customer_order'] ?? ''),
            'customer_saleorder' => trim($data['customer_saleorder'] ?? ''),
            'end_customer_name'  => trim($data['end_customer_name'] ?? ''),
            'end_customer_po'    => trim($data['end_customer_po'] ?? ''),
            'customer_partno'    => $custPartNo,
            'product'            => $product,
            'product_model'      => $productModel,
            'area_size'          => $areaSize,
            'alloy'              => $alloy,
            'temper'             => $temper,
            'produce_temper1'    => $prodTemper1,
            'produce_temper2'    => $prodTemper2,
            'grade'              => $grade,
            'produce_grade1'     => $prodGrade1,
            'produce_grade2'     => $prodGrade2,
            'sg'                 => $sg,
            'mg'                 => $mg,
            't5_temp'            => $t5Temp,
            'flatness_grade'     => $flatnessGrade,
            'thickness'          => $thickness,
            'width'              => $width,
            'length'             => $length,
            'uom_dim'            => $uomDim,
            'work_process'       => $workProcess,
            'order_weight'       => $orderWeight,
            'uom_weight'         => $uomWeight,
            'coil_max_weight'    => $coilMaxWeight,
            'max_tol'            => $maxTol,
            'min_tol'            => $minTol,
            'job_remark'         => substr($jobRemark, 0, 255),
            'exchange_rate'      => $exchangeRate,
            'unit_price'         => $unitPrice,
            'currency'           => $currency,
            'lme_type'           => $lmeType,
            'lme_date'           => $lmeDate !== '' ? $lmeDate : '1900-01-01',
            'lme'                => $lme,
            'mjp_date'           => $mjpDate !== '' ? $mjpDate : '1900-01-01',
            'mjp_price'          => $mjpPrice,
            'coil_from'          => $coilFrom
        ];
    }

    /**
     * บันทึกข้อมูล Manual ลง EDIORDER1 (UPLOAD_SOURCE = 'MANUAL_EXCEL')
     */
    public function saveBatchOrders(array $rows, string $uploadDate, bool $overwriteDup, string $userOperate): array {
        try {
            $this->pdo->beginTransaction();

            $sqlInsert = "INSERT INTO EDIORDER1 (
                CSTMSPPL_ID, PO_NO, PO_ITEM, SALEORDER_NO, SALEORDER_ITEM, JOB_ORDER, ORDER_CATEGORY,
                BUYER_ID, CTM2_ENDCUSTOMERNAME, CTM2_ENDCUSTOMERPO, CUSTOMER_PARTNO, PRODUCT_ID,
                PRODUCT_MODEL, AREA_SIZE, ALLOY, TEMPER, GRACE, SURFACE_GRADE, METALLURGICAL_GRADE,
                T5_TEMPERATURE, THICKNESS, WIDTH, LENGTH, UOM_DIMENSION, PAPER_INTERLEAVE, UPLOAD_DATE,
                ETD_DATE, CURRENCY_ID, UNIT_PRICE, EXCHANGE_RATE, ORDER_BY, ORDER_WEIGHT, ORDER_PIECE,
                UOM_WEIGHT, MAX_TOLERANCE, MIN_TOLERANCE, SCRAP_WIRE, COIL_FROM, LME, LME_DATE,
                WORK_PROCESS, ORDER_REMARK, REMARK, ORDER_STARTDATE, EDI_OPERATOR, EDI_OPERATEDATE, EDI_STATUS,
                UPLOAD_SOURCE, MATERIAL_IN, CUSTOMER_ORDER, CUSTOMER_SALEORDER, REQUEST_DATE,
                PRODUCE_TEMPER1, PRODUCE_TEMPER2, PRODUCE_GRADE1, PRODUCE_GRADE2, FLATNESS_GRADE,
                COIL_MAX_WEIGHT, LMETYPE, MJPDATE, MJPPRICE, JOB_REMARK
            ) VALUES (
                ?, ?, ?, '', '', '', ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'N', ?, ?, ?, ?, ?, 'W', ?, 0, ?, ?, ?, 'N', ?, ?, ?, ?, '', ?, ?, ?, GETDATE(), 'OP',
                'MANUAL_EXCEL', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )";

            $sqlUpdate = "UPDATE EDIORDER1 SET
                ORDER_CATEGORY = ?, CTM2_ENDCUSTOMERNAME = ?, CTM2_ENDCUSTOMERPO = ?, CUSTOMER_PARTNO = ?,
                PRODUCT_ID = ?, PRODUCT_MODEL = ?, AREA_SIZE = ?, ALLOY = ?, TEMPER = ?, GRACE = ?,
                SURFACE_GRADE = ?, METALLURGICAL_GRADE = ?, T5_TEMPERATURE = ?, THICKNESS = ?, WIDTH = ?, LENGTH = ?,
                UOM_DIMENSION = ?, UPLOAD_DATE = ?, ETD_DATE = ?, CURRENCY_ID = ?, UNIT_PRICE = ?, EXCHANGE_RATE = ?,
                ORDER_WEIGHT = ?, UOM_WEIGHT = ?, MAX_TOLERANCE = ?, MIN_TOLERANCE = ?, COIL_FROM = ?, LME = ?, LME_DATE = ?,
                WORK_PROCESS = ?, REMARK = ?, ORDER_STARTDATE = ?, UPLOAD_SOURCE = 'MANUAL_EXCEL',
                MATERIAL_IN = ?, CUSTOMER_ORDER = ?, CUSTOMER_SALEORDER = ?, REQUEST_DATE = ?,
                PRODUCE_TEMPER1 = ?, PRODUCE_TEMPER2 = ?, PRODUCE_GRADE1 = ?, PRODUCE_GRADE2 = ?, FLATNESS_GRADE = ?,
                COIL_MAX_WEIGHT = ?, LMETYPE = ?, MJPDATE = ?, MJPPRICE = ?, JOB_REMARK = ?
                WHERE CSTMSPPL_ID = ? AND PO_NO = ? AND PO_ITEM = ?";

            $stmtInsert = $this->pdo->prepare($sqlInsert);
            $stmtUpdate = $this->pdo->prepare($sqlUpdate);
            $inserted = 0; $updated = 0;

            foreach ($rows as $r) {
                if ($r['status'] === 'ERROR') {
                    throw new Exception("พบข้อมูลที่ไม่ผ่านการตรวจสอบในแถวที่ {$r['row_num']}");
                }
                $poItem3 = $this->formatItem3Digits($r['po_item']);

                $stmtChk = $this->pdo->prepare("SELECT 1 FROM EDIORDER1 WHERE CSTMSPPL_ID = ? AND PO_NO = ? AND PO_ITEM = ?");
                $stmtChk->execute([$r['customer'], $r['po_no'], $poItem3]);
                if ($stmtChk->fetchColumn()) {
                    if (!$overwriteDup) continue;

                    $stmtUpdate->execute([
                        $r['order_category'], $r['end_customer_name'], $r['end_customer_po'], $r['customer_partno'],
                        $r['product'], $r['product_model'], $r['area_size'], $r['alloy'], $r['temper'], $r['grade'],
                        $r['sg'], $r['mg'], $r['t5_temp'], $r['thickness'], $r['width'], $r['length'],
                        $r['uom_dim'], $uploadDate, $r['schedule_date'], $r['currency'], $r['unit_price'], $r['exchange_rate'],
                        $r['order_weight'], $r['uom_weight'], $r['max_tol'], $r['min_tol'], $r['coil_from'], $r['lme'], $r['lme_date'],
                        $r['work_process'], $r['remark_str'], $r['schedule_date'],
                        $r['material_in'], $r['customer_order'], $r['customer_saleorder'], $r['request_date'],
                        $r['produce_temper1'], $r['produce_temper2'], $r['produce_grade1'], $r['produce_grade2'], $r['flatness_grade'],
                        $r['coil_max_weight'], $r['lme_type'], $r['mjp_date'], $r['mjp_price'], $r['job_remark'],
                        $r['customer'], $r['po_no'], $poItem3
                    ]);
                    $updated++;
                } else {
                    $stmtInsert->execute([
                        $r['customer'], $r['po_no'], $poItem3, $r['order_category'],
                        $r['end_customer_name'], $r['end_customer_po'], $r['customer_partno'], $r['product'],
                        $r['product_model'], $r['area_size'], $r['alloy'], $r['temper'], $r['grade'],
                        $r['sg'], $r['mg'], $r['t5_temp'], $r['thickness'], $r['width'], $r['length'],
                        $r['uom_dim'], $uploadDate, $r['schedule_date'], $r['currency'], $r['unit_price'], $r['exchange_rate'],
                        $r['order_weight'], $r['uom_weight'], $r['max_tol'], $r['min_tol'], $r['coil_from'], $r['lme'], $r['lme_date'],
                        $r['work_process'], $r['remark_str'], $r['schedule_date'], $userOperate,
                        $r['material_in'], $r['customer_order'], $r['customer_saleorder'], $r['request_date'],
                        $r['produce_temper1'], $r['produce_temper2'], $r['produce_grade1'], $r['produce_grade2'], $r['flatness_grade'],
                        $r['coil_max_weight'], $r['lme_type'], $r['mjp_date'], $r['mjp_price'], $r['job_remark']
                    ]);
                    $inserted++;
                }
            }

            $this->pdo->commit();
            return ['inserted' => $inserted, 'updated' => $updated];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * ดึงรายการ Manual สถานะ OP ที่ค้างสร้าง SO / Job
     */
    public function getPendingOrders(string $uploadDate): array {
        $sql = "SELECT * FROM EDIORDER1 
                WHERE UPLOAD_DATE = ? AND UPLOAD_SOURCE = 'MANUAL_EXCEL'
                  AND (SALEORDER_NO = '' OR SALEORDER_NO IS NULL) 
                  AND (JOB_ORDER = '' OR JOB_ORDER IS NULL) AND EDI_STATUS = 'OP'
                ORDER BY CSTMSPPL_ID, PO_NO, PO_ITEM";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$uploadDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getNextSaleOrderNo(string $typePrefix): string {
        $yy          = date('y');
        $prefix      = $typePrefix . $yy . '-';
        $likePattern = $prefix . '[0-9][0-9][0-9][0-9]%';

        $sql = "SELECT MAX(CAST(SUBSTRING(SALEORDER_NO, 7, 10) AS INT)) AS max_no
                FROM CSTMORDR1 WITH (UPDLOCK, HOLDLOCK)
                WHERE SALEORDER_NO LIKE ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$likePattern]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $nextNo = ((int)($row['max_no'] ?? 0)) + 1;
        $runStr = ($nextNo < 10000) ? str_pad((string)$nextNo, 4, '0', STR_PAD_LEFT) : (string)$nextNo;
        return $prefix . $runStr;
    }

    private function getNextJobOrderNo(string $typePrefix = 'JB-'): string {
        $yy          = date('y');
        $prefix      = $typePrefix . $yy . '-';
        $likePattern = $prefix . '[0-9][0-9][0-9][0-9]%';

        $sql = "SELECT MAX(CAST(SUBSTRING(JOB_ORDER, 7, 10) AS INT)) AS max_no
                FROM JOBORDER1 WITH (UPDLOCK, HOLDLOCK)
                WHERE JOB_ORDER LIKE ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$likePattern]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $nextNo = ((int)($row['max_no'] ?? 0)) + 1;
        $runStr = ($nextNo < 10000) ? str_pad((string)$nextNo, 4, '0', STR_PAD_LEFT) : (string)$nextNo;
        return $prefix . $runStr;
    }

    private function ensureDimensionMasters(float $thickness, float $width, float $length): void {
        if ($thickness > 0 && !$this->existsInMaster("SELECT 1 FROM THCKMSTR1 WHERE THICKNESS = ?", [$thickness])) {
            $this->pdo->prepare("INSERT INTO THCKMSTR1 (THICKNESS) VALUES (?)")->execute([$thickness]);
        }
        if ($width > 0 && !$this->existsInMaster("SELECT 1 FROM DMWDMSTR1 WHERE WIDTH = ?", [$width])) {
            $this->pdo->prepare("INSERT INTO DMWDMSTR1 (WIDTH) VALUES (?)")->execute([$width]);
        }
        if ($length > 0 && !$this->existsInMaster("SELECT 1 FROM LNGTMSTR1 WHERE LENGTH = ?", [$length])) {
            $this->pdo->prepare("INSERT INTO LNGTMSTR1 (LENGTH) VALUES (?)")->execute([$length]);
        }
    }

    /**
     * สร้าง Sale Order และ Job Order สำหรับรายการ Manual ทั้งหมดของวันที่เลือก
     */
    public function generateSoAndJob(string $uploadDate, string $userOperate): array {
        $pendingRows = $this->getPendingOrders($uploadDate);
        if (empty($pendingRows)) {
            throw new Exception("ไม่พบรายการ Manual สถานะ OP ที่รอสร้าง Sale Order / Job Order สำหรับวันที่ $uploadDate");
        }

        try {
            $this->pdo->beginTransaction();

            $generatedList    = [];
            $totalPONo        = '';
            $totalSaleOrderNo = '';
            $saleOrderNo      = '';
            $totalAmount      = 0.0;

            foreach ($pendingRows as $row) {
                $customer       = trim($row['CSTMSPPL_ID'] ?? '');
                $poNo           = trim($row['PO_NO'] ?? '');
                $poItem         = $this->formatItem3Digits($row['PO_ITEM'] ?? '');
                $saleOrderItem  = $poItem;
                $orderCategory  = trim($row['ORDER_CATEGORY'] ?? 'ORDR');
                $materialIn     = trim($row['MATERIAL_IN'] ?? 'BOI-MAT1');
                $scheduleDate   = substr((string)$row['ETD_DATE'], 0, 10);
                $requestDate    = !empty($row['REQUEST_DATE']) ? substr((string)$row['REQUEST_DATE'], 0, 10) : $scheduleDate;
                $custOrder      = trim($row['CUSTOMER_ORDER'] ?? '');
                $custSaleOrder  = trim($row['CUSTOMER_SALEORDER'] ?? '');
                $endCustName    = trim($row['CTM2_ENDCUSTOMERNAME'] ?? '');
                $endCustPo      = trim($row['CTM2_ENDCUSTOMERPO'] ?? '');
                $custPartNo     = trim($row['CUSTOMER_PARTNO'] ?? '');
                $product        = strtoupper(trim($row['PRODUCT_ID'] ?? ''));
                $productModel   = trim($row['PRODUCT_MODEL'] ?? '');
                $areaSize       = (float)($row['AREA_SIZE'] ?? 0);
                $alloy          = trim($row['ALLOY'] ?? '');
                $temper         = trim($row['TEMPER'] ?? '');
                $prodTemper1    = trim($row['PRODUCE_TEMPER1'] ?? '');
                $prodTemper2    = trim($row['PRODUCE_TEMPER2'] ?? '');
                $grade          = trim($row['GRACE'] ?? '');
                $prodGrade1     = trim($row['PRODUCE_GRADE1'] ?? '');
                $prodGrade2     = trim($row['PRODUCE_GRADE2'] ?? '');
                $sg             = trim($row['SURFACE_GRADE'] ?? '');
                $mg             = trim($row['METALLURGICAL_GRADE'] ?? '');
                $t5Temp         = trim($row['T5_TEMPERATURE'] ?? '');
                $flatnessGrade  = trim($row['FLATNESS_GRADE'] ?? '');
                $thickness      = round((float)($row['THICKNESS'] ?? 0), 3);
                $width          = round((float)($row['WIDTH'] ?? 0), 3);
                $length         = round((float)($row['LENGTH'] ?? 0), 3);
                $ct2uUomDim     = trim($row['UOM_DIMENSION'] ?? 'mm.');
                $workProcess    = trim($row['WORK_PROCESS'] ?? '');
                $rawOrderWeight = (float)($row['ORDER_WEIGHT'] ?? 0);
                $ct2uUomWeight  = trim($row['UOM_WEIGHT'] ?? 'kg.');
                $coilMaxWeight  = (float)($row['COIL_MAX_WEIGHT'] ?? 0);
                $jobMaxTol      = (int)($row['MAX_TOLERANCE'] ?? 0);
                $jobMinTol      = (int)($row['MIN_TOLERANCE'] ?? 0);
                $jobRemarkRaw   = trim($row['JOB_REMARK'] ?? '');
                $exchangeRate   = (float)($row['EXCHANGE_RATE'] ?? 1);
                $actualPrice    = round((float)($row['UNIT_PRICE'] ?? 0), 4);
                $currency       = trim($row['CURRENCY_ID'] ?? 'USD');
                $lmeType        = trim($row['LMETYPE'] ?? '');
                $lmeDate        = !empty($row['LME_DATE']) ? substr((string)$row['LME_DATE'], 0, 10) : '1900-01-01';
                $orderLme       = (float)($row['LME'] ?? 0);
                $mjpDate        = !empty($row['MJPDATE']) ? substr((string)$row['MJPDATE'], 0, 10) : '1900-01-01';
                $orderMjp       = (float)($row['MJPPRICE'] ?? 0);
                $coilFrom       = trim($row['COIL_FROM'] ?? 'MAT');
                $todayStr       = date('Y-m-d');

                // 1. ออกเลข Job Order และ Sale Order
                $jobOrderNo = $this->getNextJobOrderNo('JB-');
                if ($totalPONo !== $poNo) {
                    $soPrefix = ($orderCategory === 'ORSP') ? 'TT-' : 'SO-';
                    $saleOrderNo = $this->getNextSaleOrderNo($soPrefix);
                }

                // 2. ข้อมูลลูกค้าจาก CSSPMSTR1
                $stmtC = $this->pdo->prepare("SELECT * FROM CSSPMSTR1 WHERE CSTMSPPL_ID = ?");
                $stmtC->execute([$customer]);
                $custRow = $stmtC->fetch(PDO::FETCH_ASSOC) ?: [];

                $supplierMatCode    = trim($custRow['SUPPLIER_MATCODE'] ?? '');
                $paymentId          = trim($custRow['PAYMENT_ID'] ?? '');
                $shipmentId         = trim($custRow['SHIPMENT_ID'] ?? '');
                $taxPercent         = (float)($custRow['CSSP_TAXPERCENT'] ?? 0);
                $portLoading        = trim($custRow['CSSP_PORTLOADING'] ?? '');
                $portDischarge      = trim($custRow['CSSP_PORTDISCHARGE'] ?? '');
                $placeDestination   = trim($custRow['CSSP_PLACEDESTINATION'] ?? '');
                $countryDestination = trim($custRow['CSSP_COUNTRYDESTINATION'] ?? '');
                $orderBy            = trim($custRow['ORDER_BY'] ?? 'W');
                $showScrapWire      = (int)($custRow['SHOW_SCRAPWIRE'] ?? 0);

                // 3. แปลงหน่วย CT2U
                if (strtolower($ct2uUomDim) === 'inch') {
                    $ct2uThickness = round($thickness / 25.4, 3);
                    $ct2uWidth     = round($width / 25.4, 3);
                    $ct2uLength    = round($length / 25.4, 3);
                } else {
                    $ct2uThickness = $thickness;
                    $ct2uWidth     = $width;
                    $ct2uLength    = $length;
                }

                if (strtolower($ct2uUomWeight) === 'lbs.') {
                    $orderWeight     = round($rawOrderWeight, 0);
                    $ct2uOrderWeight = round($rawOrderWeight * 2.2, 0);
                } else {
                    $orderWeight     = round($rawOrderWeight, 0);
                    $ct2uOrderWeight = round($rawOrderWeight, 0);
                }

                // 4. เพิ่มขนาดใหม่เข้า Master
                $this->ensureDimensionMasters($thickness, $width, $length);
                $this->ensureDimensionMasters($ct2uThickness, $ct2uWidth, $ct2uLength);

                // 5. คำนวณน้ำหนักต่อชิ้นและจำนวนชิ้น
                $weightPiece = 0.0; $orderPiece = 0.0; $ct2uOrderPiece = 0.0;
                $jobReleaseWeight = $orderWeight; $jobReleasePiece = 0.0;

                if ($product === 'CO') {
                    $jobMaxTol = 0; $jobMinTol = 0;
                    $jobReleaseWeight = $rawOrderWeight;
                    $jobReleasePiece  = ($coilMaxWeight > 0) ? ceil($jobReleaseWeight / $coilMaxWeight) : 1;
                    $weightPiece      = ceil($jobReleaseWeight / $jobReleasePiece);
                    $orderWeight      = $jobReleaseWeight;
                    $orderPiece       = $jobReleasePiece;
                    $ct2uOrderPiece   = $jobReleasePiece;
                } elseif ($product === 'CC') {
                    $weightPiece = ($thickness > 0 && $width > 0) ? $this->calculateWeightPerPiece('CC', $width, 0, $thickness, $areaSize) : 0.0;
                    $orderPiece  = ($weightPiece > 0) ? round($orderWeight / $weightPiece, 0) : 0;
                    $ct2uOrderPiece = $orderPiece;
                    $jobReleasePiece = $orderPiece;
                } elseif ($product === 'SH') {
                    $weightPiece = ($thickness > 0 && $width > 0 && $length > 0) ? $this->calculateWeightPerPiece('SH', $width, $length, $thickness, $areaSize) : 0.0;
                    $orderPiece  = ($weightPiece > 0) ? round($orderWeight / $weightPiece, 0) : 0;
                    $ct2uOrderPiece = $orderPiece;
                    $jobReleasePiece = $orderPiece;
                } elseif ($product === 'NC') {
                    $weightPiece = ($thickness > 0 && $width > 0 && $length > 0 && $areaSize > 0) ? $this->calculateWeightPerPiece('NC', $width, $length, $thickness, $areaSize) : 0.0;
                    $orderPiece  = ($weightPiece > 0) ? round($orderWeight / $weightPiece, 0) : 0;
                    $ct2uOrderPiece = $orderPiece;
                    $jobReleasePiece = $orderPiece;
                } elseif ($product === 'WR') {
                    $orderPiece = ($orderWeight > 0) ? 1 : 0;
                    $ct2uOrderPiece = $orderPiece;
                    $jobReleasePiece = $orderPiece;
                }

                // 6. คำนวณขนาดเผื่อตัด (Cut Width / Cut Length)
                $checkProcess = '';
                foreach (['SH', 'SC', 'CT', 'CL', 'XC', 'AP', 'KP'] as $st) {
                    if (strpos($workProcess, $st) !== false) {
                        $checkProcess = $st;
                        break;
                    }
                }

                $cutWidth = 0.0; $cutLength = 0.0; $cutWeightPiece = 0.0;
                $wpPrefix = substr($workProcess, 0, 3);
                if ($wpPrefix === 'CL>' && $checkProcess !== '') {
                    if ($checkProcess === 'SH') {
                        $cutWidth = round($width + 20, 0);
                        $cutLength = round($width + 20, 0);
                        $cutWeightPiece = $this->calculateWeightPerPiece('SH', $cutWidth, $cutLength, $thickness, $areaSize);
                    } elseif ($checkProcess === 'SC') {
                        $cutWidth = round($width + 3, 0);
                        $cutLength = round($length + 250, 0);
                        $cutWeightPiece = $this->calculateWeightPerPiece('SH', $cutWidth, $cutLength, $thickness, $areaSize);
                    } elseif ($checkProcess === 'CT' || $checkProcess === 'CL') {
                        $cutWidth = round($width, 0);
                        $cutLength = round($length, 0);
                        $cutWeightPiece = $this->calculateWeightPerPiece('SH', $cutWidth, $cutLength, $thickness, $areaSize);
                    }
                    if ($product === 'SH' && $checkProcess === 'XC') {
                        $cutWidth = round($width + 20, 0);
                        $cutLength = round($length + 20, 0);
                        $cutWeightPiece = $this->calculateWeightPerPiece('SH', $cutWidth, $cutLength, $thickness, $areaSize);
                    }
                } elseif (in_array($wpPrefix, ['BK>', 'AP>', 'KP>', 'XC>']) && $checkProcess === 'SH') {
                    $cutWidth = 505.0;
                    $cutLength = 0.0;
                    $cutWeightPiece = $this->calculateWeightPerPiece('CC', $cutWidth, $cutLength, $thickness, $areaSize);
                }

                // 7. สร้าง Description
                $sw = ($showScrapWire == 1) ? 'SW' : '';
                $dc = ($materialIn === 'BOI-IMP1') ? 'DC ALLOY ' : '';
                $tStr = number_format($ct2uThickness, 3, '.', '');
                $wStr = number_format($ct2uWidth, 3, '.', '');
                $lStr = number_format($ct2uLength, 3, '.', '');

                if ($product === 'CC') $description = "ALUMINIUM CIRCLES {$dc}{$sw}{$alloy}-{$temper} {$tStr} x {$wStr} {$ct2uUomDim}";
                elseif ($product === 'SH' || $product === 'NC') $description = "ALUMINIUM SHEETS {$dc}{$sw}{$alloy}-{$temper} {$tStr} x {$wStr} x {$lStr} {$ct2uUomDim}";
                elseif ($product === 'CO') $description = "ALUMINIUM COILS {$dc}{$sw}{$alloy}-{$temper} {$tStr} x {$wStr} {$ct2uUomDim}";
                else $description = "ALUMINIUM SHEETS {$dc}{$sw}{$alloy}";

                // 8. ดึง STDEV / FACTOR / STDXFACTOR และ MJP จาก LME3MNTH1 ตัวใหม่ (แยกกลุ่ม 3M / CASH)
                $lmeInfo    = $this->lookupLmeFromMaster($lmeType, $lmeDate, $mjpDate);
                $stdev      = $lmeInfo['stdev'];
                $factor     = $lmeInfo['factor'];
                $stdxFactor = $lmeInfo['stdx_factor'];
                if ($orderMjp == 0 && $lmeInfo['mjp_price'] > 0) {
                    $orderMjp = $lmeInfo['mjp_price'];
                }

                // 9. จัดรูปแบบ Job Remark (3 ท่อน ท่อนละ 65 ตัวอักษร)
                $parts = array_map('trim', explode(',', $jobRemarkRaw));
                $r1 = str_pad(mb_substr($parts[0] ?? '', 0, 65), 65);
                $r2 = str_pad(mb_substr($parts[1] ?? '', 0, 65), 65);
                $r3 = str_pad(mb_substr($parts[2] ?? '', 0, 65), 65);
                $formattedJobRemark = substr($r1 . $r2 . $r3, 0, 255);

                // 10. สะสมยอดเงินรวมต่อ PO
                $ctm2Amount = round($ct2uOrderWeight * $actualPrice, 2);
                if ($totalPONo !== $poNo) {
                    if ($totalPONo !== '') {
                        $this->pdo->prepare("UPDATE CSTMORDR1 SET CTM1_TOTALAMOUNT = ? WHERE SALEORDER_NO = ?")
                                  ->execute([round($totalAmount, 2), $totalSaleOrderNo]);
                    }
                    $totalSaleOrderNo = $saleOrderNo;
                    $totalPONo = $poNo;
                    $totalAmount = $ctm2Amount;
                } else {
                    $totalAmount += $ctm2Amount;
                }

                // 11. INSERT JOBORDER1
                $insJob = $this->pdo->prepare("INSERT INTO JOBORDER1 (
                    JOB_ORDER, SALEORDER_NO, SALEORDER_ITEM, MATERIAL_IN, JOBORDER_DATE, SCHEDULE_DATE,
                    JOB_PRIORITY, OTHER_COILWIDTH, SUGGEST_WIDTH, RECOVERY, PRODUCT_ID, PRODUCT_MODEL, AREA_SIZE,
                    ALLOY, TEMPER, PRODUCE_TEMPER1, PRODUCE_TEMPER2, GRADE, PRODUCE_GRADE1, PRODUCE_GRADE2,
                    SURFACE_GRADE, METALLURGICAL_GRADE, T5_TEMPERATURE, FLATNESS_GRADE, THICKNESS, WIDTH,
                    LENGTH, JOB_UOMDIMENSION, WEIGHT_PIECE, CUT_WIDTH, CUT_LENGTH, CUT_WEIGHTPIECE, ORDER_BY,
                    ORDER_STARTDATE, CUST_MAXTOLERANCE, CUST_MINTOLERANCE, JOB_WORKPROCESS, FIXED_PROCESS,
                    JOB_MAXTOLERANCE, JOB_MINTOLERANCE, JOB_RELEASEWEIGHT, JOB_RELEASEPIECE, JOB_UOMWEIGHT,
                    JOB_REMARK, JOB_LABEL, JOB_OPERATOR, JOB_OPERATEDATE, JOB_STATUS
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, 1, 'N', 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'mm.',
                    ?, ?, ?, ?, ?, ?, 0, 0, ?, 'NO', ?, ?, ?, ?, 'kg.', ?, 0, ?, GETDATE(), 'OP'
                )");
                $insJob->execute([
                    $jobOrderNo, $saleOrderNo, $saleOrderItem, $materialIn, $todayStr, $scheduleDate,
                    $product, $productModel, round($areaSize, 2), $alloy, $temper, $prodTemper1, $prodTemper2,
                    $grade, $prodGrade1, $prodGrade2, $sg, $mg, $t5Temp, $flatnessGrade,
                    $thickness, $width, $length, $weightPiece, $cutWidth, $cutLength, $cutWeightPiece,
                    $orderBy, $scheduleDate, $workProcess, $jobMaxTol, $jobMinTol,
                    round($jobReleaseWeight, 2), round($jobReleasePiece, 0), $formattedJobRemark, $userOperate
                ]);

                // 12. INSERT CSTMORDR2
                $insSo2 = $this->pdo->prepare("INSERT INTO CSTMORDR2 (
                    SALEORDER_NO, SALEORDER_ITEM, CSTMSPPL_ID, ORDER_CATEGORY, MATERIAL_IN, CTM2_PONO,
                    CTM2_POITEM, CTM2_PODATE, CTM2_CUSTOMERORDER, CTM2_CUSTOMERSALEORDER, CTM2_ENDCUSTOMERNAME, CTM2_ENDCUSTOMERPO, PRICE_PERIOD,
                    COIL_FROM, FULL_COIL, SUGGEST_WIDTH, RECOVERY, PRODUCT_ID, PRODUCT_MODEL, AREA_SIZE, SUBCONTACT,
                    ALLOY, TEMPER, SURFACE_GRADE, METALLURGICAL_GRADE, T5_TEMPERATURE, THICKNESS, WIDTH, LENGTH,
                    CTM2_UOMDIMENSION, CT2U_THICKNESS, CT2U_WIDTH, CT2U_LENGTH, CT2U_UOMDIMENSION, WEIGHT_PIECE,
                    REQUEST_DATE, CONFIRM_DATE, CTM2_CUSTOMERPARTNO, CTM2_DESCRIPTION, CTM2_PROVISIONALPRICE,
                    CTM2_ACTUALPRICE, CTM2_LMETYPE, CTM2_ORDERLME, CTM2_LMEDATE, CTM2_MJPDATE, CTM2_MJPPRICE, CTM2_ORDERSTDV, CTM2_ORDERFACTOR, CTM2_ORDERSTDXFACTOR,
                    ORDER_BY, ORDER_STARTDATE, CTM2_MAXTOLERANCE, CTM2_MINTOLERANCE, CTM2_ORDERWEIGHT, CTM2_ORDERPIECE,
                    CTM2_REJECTWEIGHT, CTM2_REJECTPIECE, CTM2_REPLACEWEIGHT, CTM2_REPLACEPIECE, CTM2_UOMWEIGHT,
                    CT2U_ORDERWEIGHT, CT2U_ORDERPIECE, CT2U_UOMWEIGHT, CTM2_WHOLEWEIGHT, CTM2_MARKSKID, CTM2_SERIALCODE,
                    CTM2_SCRAPWIRE, CTM2_SPECIALLABEL1, CTM2_SPECIALLABEL2, CTM2_SPECIALLABEL3, CTM2_SPECIALLABEL4,
                    CTM2_REMARK, CTM2_OPERATOR, CTM2_OPERATEDATE, CTM2_STATUS
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?, 'F', 0, 0, ?, ?, ?, 'N',
                    ?, ?, ?, ?, ?, ?, ?, ?, 'mm.', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 'kg.',
                    ?, ?, ?, 0, 0, 0, 0, '', '', '', '', '', ?, GETDATE(), 'OP'
                )");
                $insSo2->execute([
                    $saleOrderNo, $saleOrderItem, $customer, $orderCategory, $materialIn, $poNo,
                    $poItem, $todayStr, $custOrder, $custSaleOrder, $endCustName, $endCustPo,
                    $coilFrom, $product, $productModel, $areaSize, $alloy, $temper, $sg, $mg, $t5Temp,
                    $thickness, $width, $length, $ct2uThickness, $ct2uWidth, $ct2uLength, $ct2uUomDim, $weightPiece,
                    $requestDate, $scheduleDate, $custPartNo, $description, $actualPrice,
                    $actualPrice, $lmeType, $orderLme, $lmeDate, $mjpDate, $orderMjp, $stdev, $factor, $stdxFactor,
                    $orderBy, $scheduleDate, $jobMaxTol, $jobMinTol, $orderWeight, $orderPiece,
                    $ct2uOrderWeight, $ct2uOrderPiece, $ct2uUomWeight, $userOperate
                ]);

                // 13. INSERT CSTMORDR1 (เฉพาะแถวแรกของ PO_NO)
                $chkSo1 = $this->pdo->prepare("SELECT 1 FROM CSTMORDR1 WHERE SALEORDER_NO = ?");
                $chkSo1->execute([$saleOrderNo]);
                if (!$chkSo1->fetchColumn()) {
                    $insSo1 = $this->pdo->prepare("INSERT INTO CSTMORDR1 (
                        SALEORDER_NO, CSTMSPPL_ID, ORDER_CATEGORY, SALEORDER_DATE, INTENDSHIP_DATE, CTM1_PONO, SUPPLIER_MATCODE, CUSTOMS_CODE, CTM1_CUSTOMERORDER, CTM1_CUSTOMERSALEORDER,
                        CURRENCY_ID, EXCHANGE_RATE, PAYMENT_ID, SHIPMENT_ID, CTM1_PACKING, CTM1_SHIPPEDBY, CTM1_PORTLOADING, CTM1_PORTDISCHARGE, CTM1_PLACEDESTINATION, CTM1_COUNTRYDESTINATION,
                        CTM1_TOLERANCE, CTM1_TAXPERCENT, CTM1_TRANSPORTATION, CTM1_OVERSEAFREIGHT, CTM1_INSURANCE, CTM1_TOTALAMOUNT, CTM1_FOBTOTALAMOUNT, CTM1_GRANDTOTALAMOUNT, CTM1_WHOLEWEIGHT,
                        CTM1_MARKSKID, CTM1_SERIALCODE, CTM1_SCRAPWIRE, CTM1_LMETYPE, CTM1_LMEDATE, CTM1_ORDERLME, CTM1_MJPDATE, CTM1_MJPPRICE, CTM1_ORDERSTDV, CTM1_ORDERFACTOR, CTM1_ORDERSTDXFACTOR,
                        CTM1_REMARK1, CTM1_REMARK2, CTM1_REMARK3, CTM1_OPERATOR1, CTM1_OPERATEDATE
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '', ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, 0, 0, 0, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '', '', ?, GETDATE()
                    )");
                    $insSo1->execute([
                        $saleOrderNo, $customer, $orderCategory, $todayStr, $requestDate, $poNo, $supplierMatCode, $custPartNo, $custOrder, $custSaleOrder,
                        $currency, $exchangeRate, $paymentId, $shipmentId, $portLoading, $portDischarge, $placeDestination, $countryDestination,
                        (string)$jobMaxTol, $taxPercent, $totalAmount, $showScrapWire,
                        $lmeType, $lmeDate, $orderLme, $mjpDate, $orderMjp, $stdev, $factor, $stdxFactor, $userOperate
                    ]);
                }

                // 14. ปิดสถานะ EDIORDER1 -> CL
                $this->pdo->prepare("UPDATE EDIORDER1 SET PO_ITEM = ?, SALEORDER_NO = ?, SALEORDER_ITEM = ?, JOB_ORDER = ?, EDI_STATUS = 'CL' WHERE CSTMSPPL_ID = ? AND PO_NO = ? AND PO_ITEM = ?")
                          ->execute([$poItem, $saleOrderNo, $saleOrderItem, $jobOrderNo, $customer, $poNo, $row['PO_ITEM']]);

                $generatedList[] = [
                    'customer'       => $customer,
                    'po_no'          => $poNo,
                    'po_item'        => $poItem,
                    'saleorder_no'   => $saleOrderNo,
                    'saleorder_item' => $saleOrderItem,
                    'job_order'      => $jobOrderNo,
                    'product'        => $product,
                    'alloy'          => $alloy,
                    'order_weight'   => $orderWeight,
                    'order_piece'    => $orderPiece,
                    'work_process'   => $workProcess
                ];
            }

            if ($totalPONo !== '') {
                $updTot = $this->pdo->prepare("UPDATE CSTMORDR1 SET CTM1_TOTALAMOUNT = ? WHERE SALEORDER_NO = ?");
                $updTot->execute([round($totalAmount, 2), $totalSaleOrderNo]);
            }

            $this->pdo->commit();
            return $generatedList;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function existsInMaster(string $sql, array $params): bool {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }
}