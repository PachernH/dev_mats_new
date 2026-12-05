<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['ID'])) {
    echo json_encode(['success' => false, 'message' => 'Session หมดอายุ กรุณาเข้าสู่ระบบใหม่']);
    exit();
}

require_once '../function_mats.php';
require_once '../dbcon_mats-new.php';

$db = isset($conn) ? $conn : (isset($pdo) ? $pdo : null);

function db_begin($db) {
    if ($db instanceof PDO) { $db->beginTransaction(); }
    elseif (function_exists('sqlsrv_begin_transaction')) { sqlsrv_begin_transaction($db); }
}
function db_commit($db) {
    if ($db instanceof PDO) { $db->commit(); }
    elseif (function_exists('sqlsrv_commit')) { sqlsrv_commit($db); }
}
function db_rollback($db) {
    if ($db instanceof PDO) { if ($db->inTransaction()) $db->rollBack(); }
    elseif (function_exists('sqlsrv_rollback')) { sqlsrv_rollback($db); }
}
function db_fetch_one($db, $sql, $params = []) {
    if ($db instanceof PDO) {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif (function_exists('sqlsrv_query')) {
        $stmt = sqlsrv_query($db, $sql, $params);
        if ($stmt === false) throw new Exception(print_r(sqlsrv_errors(), true));
        return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    }
    return null;
}
function db_fetch_all($db, $sql, $params = []) {
    if ($db instanceof PDO) {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif (function_exists('sqlsrv_query')) {
        $stmt = sqlsrv_query($db, $sql, $params);
        if ($stmt === false) throw new Exception(print_r(sqlsrv_errors(), true));
        $rows = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            if (isset($row['LME_DATE']) && $row['LME_DATE'] instanceof DateTime) {
                $row['LME_DATE'] = $row['LME_DATE']->format('Y-m-d');
            }
            $rows[] = $row;
        }
        return $rows;
    }
    return [];
}
function db_execute($db, $sql, $params = []) {
    if ($db instanceof PDO) {
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    } elseif (function_exists('sqlsrv_query')) {
        $stmt = sqlsrv_query($db, $sql, $params);
        if ($stmt === false) throw new Exception(print_r(sqlsrv_errors(), true));
        return true;
    }
    return false;
}

// ดาวน์โหลดไฟล์ตัวอย่างหัวคอลัมน์มาตรฐาน
if (isset($_GET['action']) && $_GET['action'] === 'template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="LME_Upload_Template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['LMEDate', 'LME(Daily)', 'LME(WBP LME)', 'LME(WBP)', 'LME(Monthly)', 'STDEV', 'Factor', 'STDxFact', 'mjp']);
    fputcsv($out, [date('Y-m-d'), '2577.00', '2555.47', '3029.00', '2573.05', '65.23', '7.25', '472.92', '228.00']);
    fclose($out);
    exit();
}

// ดูข้อมูลล่าสุดใน LME3MNTH1 (ครบทั้ง 17 คอลัมน์)
if (isset($_GET['action']) && $_GET['action'] === 'get_recent') {
    try {
        $recent = getRecentLmeRows($db);
        echo json_encode(['success' => true, 'recent_rows' => $recent]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// =========================================================================
// ฟังก์ชันอ่านไฟล์ Excel (.xlsx) โดยไม่พึ่ง ZipArchive และไม่พึ่ง Internet
// =========================================================================
function extractXlsxEntries($filePath) {
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($filePath) === true) {
            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $entries[$name] = $zip->getFromIndex($i);
            }
            $zip->close();
            return $entries;
        }
    }

    $data = file_get_contents($filePath);
    if ($data === false || strlen($data) < 22) {
        throw new Exception('ไม่สามารถอ่านไฟล์ Excel (.xlsx) ได้');
    }

    $eocdPos = strrpos($data, "\x50\x4b\x05\x06");
    if ($eocdPos === false) {
        throw new Exception('รูปแบบไฟล์ไม่ถูกต้อง (ไม่ใช่ไฟล์ .xlsx มาตรฐาน)');
    }

    $eocd = unpack('Vsignature/vdisk/vcdDisk/vcdEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($data, $eocdPos, 22));
    $pos = $eocd['cdOffset'];
    $entries = [];

    for ($i = 0; $i < $eocd['totalEntries']; $i++) {
        if (substr($data, $pos, 4) !== "\x50\x4b\x01\x02") break;
        $cd = unpack(
            'Vsig/vverMade/vverExt/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset',
            substr($data, $pos, 46)
        );
        $fileName = substr($data, $pos + 46, $cd['nameLen']);
        $pos += 46 + $cd['nameLen'] + $cd['extraLen'] + $cd['commentLen'];

        if ($fileName !== 'xl/sharedStrings.xml' && !preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $fileName)) {
            continue;
        }

        $lOffset = $cd['localOffset'];
        if (substr($data, $lOffset, 4) !== "\x50\x4b\x03\x04") continue;
        $lh = unpack('Vsig/vver/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($data, $lOffset, 30));
        $dataStart = $lOffset + 30 + $lh['nameLen'] + $lh['extraLen'];
        $compData = substr($data, $dataStart, $cd['compSize']);

        if ($cd['method'] === 0) {
            $entries[$fileName] = $compData;
        } elseif ($cd['method'] === 8) {
            if (!function_exists('gzinflate')) {
                throw new Exception('Server ยังไม่ได้เปิดใช้งาน PHP zlib Extension สำหรับแตกไฟล์ Excel');
            }
            $uncomp = @gzinflate($compData);
            if ($uncomp !== false) {
                $entries[$fileName] = $uncomp;
            }
        }
    }

    return $entries;
}

function colLettersToIndex($letters) {
    $letters = strtoupper($letters);
    $len = strlen($letters);
    $index = 0;
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - 64);
    }
    return $index - 1;
}

function readFirstSheetXlsx($filePath) {
    $entries = extractXlsxEntries($filePath);
    if (empty($entries)) {
        throw new Exception('ไม่พบข้อมูลภายในไฟล์ Excel (.xlsx)');
    }

    $sharedStrings = [];
    if (isset($entries['xl/sharedStrings.xml'])) {
        $xml = @simplexml_load_string($entries['xl/sharedStrings.xml']);
        if ($xml && isset($xml->si)) {
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } elseif (isset($si->r)) {
                    $text = '';
                    foreach ($si->r as $r) {
                        $text .= (string)$r->t;
                    }
                    $sharedStrings[] = $text;
                } else {
                    $sharedStrings[] = '';
                }
            }
        }
    }

    $sheetXml = $entries['xl/worksheets/sheet1.xml'] ?? null;
    if ($sheetXml === null) {
        ksort($entries);
        foreach ($entries as $name => $content) {
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                $sheetXml = $content;
                break;
            }
        }
    }

    if ($sheetXml === null) {
        throw new Exception('ไม่พบข้อมูล Worksheet ภายในไฟล์ Excel');
    }

    $sxml = @simplexml_load_string($sheetXml);
    $rows = [];
    if (!$sxml || !isset($sxml->sheetData->row)) {
        return $rows;
    }

    foreach ($sxml->sheetData->row as $row) {
        $rowNum = (int)$row['r'];
        $rowData = [];
        foreach ($row->c as $c) {
            $cellRef = (string)$c['r'];
            $colLetters = preg_replace('/[0-9]+/', '', $cellRef);
            $colIdx = colLettersToIndex($colLetters);
            $type = (string)$c['t'];
            $val = '';

            if ($type === 's') {
                $ssIdx = (int)$c->v;
                $val = $sharedStrings[$ssIdx] ?? '';
            } elseif ($type === 'inlineStr') {
                $val = isset($c->is->t) ? (string)$c->is->t : '';
            } elseif ($type === 'str') {
                $val = (string)$c->v;
            } else {
                $val = isset($c->v) ? (string)$c->v : '';
            }

            $rowData[$colIdx] = trim($val);
        }

        if (!empty($rowData)) {
            $maxCol = max(array_keys($rowData));
            $denseRow = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $denseRow[$i] = $rowData[$i] ?? '';
            }
            $rows[$rowNum] = $denseRow;
        }
    }

    return $rows;
}

function readCsvFile($filePath) {
    $handle = fopen($filePath, 'r');
    if (!$handle) {
        throw new Exception('ไม่สามารถเปิดอ่านไฟล์ CSV ได้');
    }
    $rows = [];
    $lineNum = 0;
    while (($cols = fgetcsv($handle, 4000, ',')) !== false) {
        $lineNum++;
        if ($lineNum === 1 && isset($cols[0])) {
            $cols[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cols[0]);
        }
        $rows[$lineNum] = array_map('trim', $cols);
    }
    fclose($handle);
    return $rows;
}

// =========================================================================
// จับคู่ชื่อหัวตาราง Excel -> ฟิลด์มาตรฐานกลาง (Case-Insensitive, ไม่สนตำแหน่ง)
// =========================================================================
function normalizeHeaderKey($text) {
    $s = strtolower(trim((string)$text));
    $s = preg_replace('/\s+/', ' ', $s);
    $s = str_replace(' (', '(', $s);
    return $s;
}

function mapHeadersFromRows($allRows) {
    $aliasMap = [
        // 1. LMEDate -> lme_date
        'lmedate'              => 'lme_date',
        'lme date'             => 'lme_date',
        'lme_date'             => 'lme_date',

        // 2. LME(Daily) -> daily
        'lme(daily)'           => 'daily',
        'lme cash(daily)'      => 'daily',
        'lme3m_daily'          => 'daily',
        'lmecash_daily'        => 'daily',

        // 3. LME(WBP LME) -> wbplme
        'lme(wbp lme)'         => 'wbplme',
        'lme(wbplme)'          => 'wbplme',
        'lme cash(wbp lme)'    => 'wbplme',
        'lme3m_wbplme'         => 'wbplme',
        'lmecash_wbplme'       => 'wbplme',

        // 4. LME(WBP) -> wbp
        'lme(wbp)'             => 'wbp',
        'lme cash(wbp)'        => 'wbp',
        'lme3m_wbp'            => 'wbp',
        'lmecash_wbp'          => 'wbp',

        // 5. LME(Monthly) -> monthly
        'lme(monthly)'         => 'monthly',
        'lme cash(monthly)'    => 'monthly',
        'lme3m_monthly'        => 'monthly',
        'lmecash_monthly'      => 'monthly',

        // 6. STDEV -> stdev
        'stdev'                => 'stdev',
        'lme3m_stdev'          => 'stdev',
        'lmecash_stdev'        => 'stdev',

        // 7. Factor -> factor
        'factor'               => 'factor',
        'lme3m_factor'         => 'factor',
        'lmecash_factor'       => 'factor',

        // 8. STDxFact -> stdxfactor
        'stdxfact'             => 'stdxfactor',
        'stdxfactor'           => 'stdxfactor',
        'std x fact'           => 'stdxfactor',
        'lme3m_stdxfactor'     => 'stdxfactor',
        'lmecash_stdxfactor'   => 'stdxfactor',

        // 9. mjp -> mjp
        'mjp'                  => 'mjp',
        'lme3m_mjp'            => 'mjp',
        'lmecash_mjp'          => 'mjp'
    ];

    $bestHeaderRowNum = null;
    $bestColMap = [];
    $bestHeaderLabels = [];

    $checked = 0;
    foreach ($allRows as $rNum => $cols) {
        $checked++;
        if ($checked > 15) break;

        $currentMap = [];
        $currentLabels = [];
        foreach ($cols as $colIdx => $cellVal) {
            $norm = normalizeHeaderKey($cellVal);
            if ($norm !== '' && isset($aliasMap[$norm])) {
                $targetField = $aliasMap[$norm];
                $currentMap[$targetField] = $colIdx;
                $currentLabels[$targetField] = $cellVal;
            }
        }

        if (isset($currentMap['lme_date']) && count($currentMap) > count($bestColMap)) {
            $bestHeaderRowNum = $rNum;
            $bestColMap = $currentMap;
            $bestHeaderLabels = $currentLabels;
        }
    }

    if ($bestHeaderRowNum === null || !isset($bestColMap['lme_date'])) {
        throw new Exception('ไม่พบแถวหัวตารางที่มีคอลัมน์ "LMEDate" ในไฟล์ กรุณาตรวจสอบชื่อหัวคอลัมน์ใน Sheet แรก');
    }

    return [
        'header_row' => $bestHeaderRowNum,
        'col_map'    => $bestColMap,
        'labels'     => $bestHeaderLabels
    ];
}

// ฟังก์ชันแปลงวันที่จาก Excel Serial Number หรือ String
function normalizeLmeDate($raw) {
    $raw = trim((string)$raw);
    if ($raw === '' || $raw === '00:00:00' || $raw === '01/01/2000') {
        return null;
    }

    if (is_numeric($raw)) {
        $serial = (float)$raw;
        if ($serial >= 25569 && $serial <= 109572) {
            $unixTs = (int)round(($serial - 25569) * 86400);
            return gmdate('Y-m-d', $unixTs);
        }
        return null;
    }

    if (preg_match('/^(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})\s+/', $raw, $tm)) {
        $raw = $tm[1];
    } elseif (preg_match('/^(\d{1,2}[-\/]\d{1,2}[-\/]\d{4})\s+/', $raw, $tm)) {
        $raw = $tm[1];
    }

    if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $raw, $m)) {
        if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        return null;
    }
    if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $raw, $m)) {
        $p1 = (int)$m[1];
        $p2 = (int)$m[2];
        $y  = (int)$m[3];
        if ($p1 > 12 && checkdate($p2, $p1, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $p2, $p1);
        }
        if (checkdate($p1, $p2, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $p1, $p2);
        }
        if (checkdate($p2, $p1, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $p2, $p1);
        }
        return null;
    }
    $ts = strtotime($raw);
    return ($ts !== false) ? date('Y-m-d', $ts) : null;
}

function parseLmeNumber($val, &$isValid) {
    $str = str_replace(',', '', trim((string)$val));
    if ($str === '' || $str === '-') {
        return 0.00;
    }
    if (!is_numeric($str)) {
        $isValid = false;
        return 0.00;
    }
    return round((float)$str, 2);
}

function validateLmeRows($db, $rawRows, $uploadType = 'LME3M', $missingColsWarning = '') {
    $validated = [];
    $seenDates = [];
    $summary = ['total' => 0, 'valid' => 0, 'duplicate' => 0, 'error' => 0];
    $prefix = ($uploadType === 'LMECASH') ? 'LMECASH' : 'LME3M';

    $numFields = [
        'daily'      => "{$prefix}_DAILY",
        'wbplme'     => "{$prefix}_WBPLME",
        'wbp'        => "{$prefix}_WBP",
        'monthly'    => "{$prefix}_MONTHLY",
        'stdev'      => "{$prefix}_STDEV",
        'factor'     => "{$prefix}_FACTOR",
        'stdxfactor' => "{$prefix}_STDXFACTOR",
        'mjp'        => "{$prefix}_MJP"
    ];

    $allDates = [];
    foreach ($rawRows as $item) {
        $nd = normalizeLmeDate($item['lme_date'] ?? '');
        if ($nd !== null) {
            $allDates[$nd] = true;
        }
    }

    $existingMap = [];
    $uniqueDates = array_keys($allDates);
    if (!empty($uniqueDates)) {
        foreach (array_chunk($uniqueDates, 200) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT CONVERT(varchar(10), LME_DATE, 120) AS LME_DATE_STR, 
                           {$prefix}_DAILY AS OLD_DAILY, {$prefix}_MJP AS OLD_MJP 
                    FROM LME3MNTH1 
                    WHERE CONVERT(varchar(10), LME_DATE, 120) IN ({$placeholders})";
            $foundRows = db_fetch_all($db, $sql, $chunk);
            foreach ($foundRows as $fr) {
                $dKey = trim((string)($fr['LME_DATE_STR'] ?? ''));
                if ($dKey !== '') {
                    $existingMap[$dKey] = $fr;
                }
            }
        }
    }

    foreach ($rawRows as $idx => $item) {
        $rowNum = isset($item['row_num']) ? (int)$item['row_num'] : ($idx + 1);
        $messages = [];
        $hasError = false;

        $normDate = normalizeLmeDate($item['lme_date'] ?? '');
        if ($normDate === null) {
            $hasError = true;
            $messages[] = 'รูปแบบวันที่ไม่ถูกต้อง (' . ($item['lme_date'] ?? 'ว่าง') . ')';
        }

        $cleanRow = [
            'row_num'  => $rowNum,
            'lme_date' => $normDate ?? ($item['lme_date'] ?? ''),
            'edited'   => !empty($item['edited'])
        ];

        foreach ($numFields as $key => $colLabel) {
            $fieldOk = true;
            $val = parseLmeNumber($item[$key] ?? '', $fieldOk);
            $cleanRow[$key] = number_format($val, 2, '.', '');
            if (!$fieldOk) {
                $hasError = true;
                $messages[] = "ค่า {$colLabel} ไม่ใช่ตัวเลข";
            }
        }

        if ($normDate !== null) {
            if (isset($seenDates[$normDate])) {
                $hasError = true;
                $messages[] = "วันที่ {$normDate} ซ้ำกับแถวที่ #{$seenDates[$normDate]} ในไฟล์เดียวกัน";
            } else {
                $seenDates[$normDate] = $rowNum;
            }
        }

        $isDuplicateDb = false;
        if (!$hasError && $normDate !== null && isset($existingMap[$normDate])) {
            $isDuplicateDb = true;
            $existing = $existingMap[$normDate];
            $oldDaily = number_format((float)($existing['OLD_DAILY'] ?? 0), 2);
            $oldMjp   = number_format((float)($existing['OLD_MJP'] ?? 0), 2);
            $messages[] = "มีวันที่เดิมในระบบ ({$prefix} Daily: {$oldDaily}, MJP: {$oldMjp})";
        }

        if ($missingColsWarning !== '') {
            $messages[] = $missingColsWarning;
        }

        if ($hasError) {
            $cleanRow['status'] = 'ERROR';
            $summary['error']++;
        } elseif ($isDuplicateDb) {
            $cleanRow['status'] = 'DUPLICATE';
            $summary['duplicate']++;
        } else {
            $cleanRow['status'] = 'VALID';
            $summary['valid']++;
        }

        $cleanRow['messages'] = $messages;
        $summary['total']++;
        $validated[] = $cleanRow;
    }

    return ['rows' => $validated, 'summary' => $summary];
}

function getRecentLmeRows($db) {
    return db_fetch_all(
        $db,
        "SELECT TOP 50 CONVERT(varchar(10), LME_DATE, 120) AS LME_DATE, 
                LME3M_DAILY, LME3M_WBPLME, LME3M_WBP, LME3M_MONTHLY, 
                LME3M_STDEV, LME3M_FACTOR, LME3M_STDXFACTOR, LME3M_MJP,
                LMECASH_DAILY, LMECASH_WBPLME, LMECASH_WBP, LMECASH_MONTHLY,
                LMECASH_STDEV, LMECASH_FACTOR, LMECASH_STDXFACTOR, LMECASH_MJP
         FROM LME3MNTH1 
         ORDER BY LME_DATE DESC"
    );
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$jsonInput = (stripos($contentType, 'application/json') !== false)
    ? json_decode(file_get_contents('php://input'), true)
    : null;

$action = $jsonInput['action'] ?? ($_POST['action'] ?? '');
$uploadType = strtoupper(trim($jsonInput['upload_type'] ?? ($_POST['upload_type'] ?? 'LME3M')));
if ($uploadType !== 'LMECASH') {
    $uploadType = 'LME3M';
}

try {
    // 1. อ่านไฟล์ Excel (.xlsx) หรือ CSV
    if ($action === 'validate') {
        $fileKey = isset($_FILES['excel_file']) ? 'excel_file' : 'csv_file';
        if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('ไม่พบไฟล์หรืออัปโหลดไฟล์ไม่สำเร็จ');
        }

        $tmpPath = $_FILES[$fileKey]['tmp_name'];
        $origName = strtolower($_FILES[$fileKey]['name']);

        if (substr($origName, -5) === '.xlsx') {
            $sheetRows = readFirstSheetXlsx($tmpPath);
        } elseif (substr($origName, -4) === '.csv') {
            $sheetRows = readCsvFile($tmpPath);
        } else {
            throw new Exception('รองรับเฉพาะไฟล์นามสกุล .xlsx หรือ .csv เท่านั้น');
        }

        if (empty($sheetRows)) {
            throw new Exception('ไม่พบข้อมูลในไฟล์ที่อัปโหลด');
        }

        $mapping = mapHeadersFromRows($sheetRows);
        $headerRowNum = $mapping['header_row'];
        $colMap = $mapping['col_map'];
        $labels = $mapping['labels'];

        $expectedFields = [
            'lme_date'   => 'LMEDate',
            'daily'      => 'LME(Daily)',
            'wbplme'     => 'LME(WBP LME)',
            'wbp'        => 'LME(WBP)',
            'monthly'    => 'LME(Monthly)',
            'stdev'      => 'STDEV',
            'factor'     => 'Factor',
            'stdxfactor' => 'STDxFact',
            'mjp'        => 'mjp'
        ];

        $missingCols = [];
        foreach ($expectedFields as $fKey => $fDisplay) {
            if (!isset($colMap[$fKey])) {
                $missingCols[] = $fDisplay;
            }
        }
        $missingWarning = !empty($missingCols)
            ? 'ไม่พบคอลัมน์ [' . implode(', ', $missingCols) . '] ในไฟล์ (ตั้งค่าเริ่มต้น 0.00)'
            : '';

        $rawRows = [];
        foreach ($sheetRows as $rNum => $cols) {
            if ($rNum <= $headerRowNum) continue;
            if (count($rawRows) >= 5000) break;

            if (implode('', $cols) === '') continue;

            $rawDate = isset($colMap['lme_date']) ? ($cols[$colMap['lme_date']] ?? '') : '';
            if (trim((string)$rawDate) === '') continue;

            $rawRows[] = [
                'row_num'    => $rNum,
                'lme_date'   => $rawDate,
                'daily'      => isset($colMap['daily'])      ? ($cols[$colMap['daily']]      ?? '0.00') : '0.00',
                'wbplme'     => isset($colMap['wbplme'])     ? ($cols[$colMap['wbplme']]     ?? '0.00') : '0.00',
                'wbp'        => isset($colMap['wbp'])        ? ($cols[$colMap['wbp']]        ?? '0.00') : '0.00',
                'monthly'    => isset($colMap['monthly'])    ? ($cols[$colMap['monthly']]    ?? '0.00') : '0.00',
                'stdev'      => isset($colMap['stdev'])      ? ($cols[$colMap['stdev']]      ?? '0.00') : '0.00',
                'factor'     => isset($colMap['factor'])     ? ($cols[$colMap['factor']]     ?? '0.00') : '0.00',
                'stdxfactor' => isset($colMap['stdxfactor']) ? ($cols[$colMap['stdxfactor']] ?? '0.00') : '0.00',
                'mjp'        => isset($colMap['mjp'])        ? ($cols[$colMap['mjp']]        ?? '0.00') : '0.00',
                'edited'     => false
            ];
        }

        if (empty($rawRows)) {
            throw new Exception('ไม่พบแถวข้อมูลใต้หัวตารางในไฟล์');
        }

        $result = validateLmeRows($db, $rawRows, $uploadType, $missingWarning);
        $fileTotalRows = $result['summary']['total'];
        $fileTotalDup  = $result['summary']['duplicate'];

        $errorRows = [];
        $validRows = [];
        $dupRows   = [];

        foreach ($result['rows'] as $r) {
            if ($r['status'] === 'ERROR') {
                $errorRows[] = $r;
            } elseif ($r['status'] === 'VALID') {
                $validRows[] = $r;
            } else {
                $dupRows[] = $r;
            }
        }

        usort($validRows, function ($a, $b) {
            return strcmp($b['lme_date'], $a['lme_date']);
        });

        usort($dupRows, function ($a, $b) {
            return strcmp($b['lme_date'], $a['lme_date']);
        });
        $latest50DupRows = array_slice($dupRows, 0, 50);

        $filteredRows = array_merge($errorRows, $validRows, $latest50DupRows);

        $filteredSummary = [
            'total'          => count($filteredRows),
            'valid'          => count($validRows),
            'duplicate'      => count($latest50DupRows),
            'error'          => count($errorRows),
            'file_total'     => $fileTotalRows,
            'file_dup_total' => $fileTotalDup
        ];

        $matchedList = [];
        foreach ($labels as $k => $lbl) {
            $matchedList[] = htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8');
        }
        $targetGroup = ($uploadType === 'LMECASH') ? 'LMECASH_*' : 'LME3M_*';
        $headerInfo = "✓ โหมดนำเข้า: <b>{$uploadType}</b> (ลงคอลัมน์กลุ่ม <b>{$targetGroup}</b>) | พบหัวตารางแถว Excel #{$headerRowNum} | จับคู่สำเร็จ (" . count($labels) . "/9): " . implode(', ', $matchedList);

        echo json_encode([
            'success'     => true,
            'header_info' => $headerInfo,
            'rows'        => $filteredRows,
            'summary'     => $filteredSummary
        ]);
        exit();
    }

    // 2. ตรวจสอบข้อมูลซ้ำหลังจาก User แก้ไขในตาราง
    if ($action === 'revalidate') {
        $rows = $jsonInput['rows'] ?? [];
        $result = validateLmeRows($db, $rows, $uploadType);
        echo json_encode([
            'success' => true,
            'rows'    => $result['rows'],
            'summary' => $result['summary']
        ]);
        exit();
    }

    // 3. บันทึกลงตาราง LME3MNTH1 แยกตามโหมด LME3M หรือ LMECASH (อ้างอิงวันที่ LME_DATE)
    if ($action === 'commit') {
        $rows = $jsonInput['rows'] ?? [];
        $overwriteDup = !empty($jsonInput['overwrite_dup']);

        if (empty($rows)) {
            throw new Exception('ไม่มีรายการข้อมูลสำหรับบันทึก');
        }

        $check = validateLmeRows($db, $rows, $uploadType);
        if ($check['summary']['error'] > 0) {
            throw new Exception('พบข้อมูลที่ไม่ถูกต้องจำนวน ' . $check['summary']['error'] . ' รายการ กรุณาแก้ไขก่อนบันทึก');
        }

        $prefix = ($uploadType === 'LMECASH') ? 'LMECASH' : 'LME3M';
        $inserted = 0;
        $updated  = 0;
        $skipped  = 0;

        db_begin($db);
        try {
            foreach ($check['rows'] as $r) {
                $lmeDate     = $r['lme_date'];
                $lmeDateTime = $lmeDate . ' 00:00:00';
                $vDaily      = round((float)$r['daily'], 2);
                $vWbplme     = round((float)$r['wbplme'], 2);
                $vWbp        = round((float)$r['wbp'], 2);
                $vMonthly    = round((float)$r['monthly'], 2);
                $vStdev      = round((float)$r['stdev'], 2);
                $vFactor     = round((float)$r['factor'], 2);
                $vStdxFactor = round((float)$r['stdxfactor'], 2);
                $vMjp        = round((float)$r['mjp'], 2);

                $existing = db_fetch_one(
                    $db,
                    "SELECT LME_DATE FROM LME3MNTH1 WHERE CONVERT(varchar(10), LME_DATE, 120) = ?",
                    [$lmeDate]
                );

                if ($existing) {
                    if ($overwriteDup) {
                        // อัปเดตเฉพาะกลุ่มคอลัมน์ที่เลือก (LME3M_* หรือ LMECASH_*) โดยไม่แตะข้อมูลอีกกลุ่ม
                        $sqlUpdate = "UPDATE LME3MNTH1 SET 
                                        {$prefix}_DAILY = ?, {$prefix}_WBPLME = ?, {$prefix}_WBP = ?, {$prefix}_MONTHLY = ?, 
                                        {$prefix}_STDEV = ?, {$prefix}_FACTOR = ?, {$prefix}_STDXFACTOR = ?, {$prefix}_MJP = ?
                                      WHERE CONVERT(varchar(10), LME_DATE, 120) = ?";
                        db_execute($db, $sqlUpdate, [
                            $vDaily, $vWbplme, $vWbp, $vMonthly,
                            $vStdev, $vFactor, $vStdxFactor, $vMjp,
                            $lmeDate
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    // วันที่ใหม่: บันทึกกลุ่มที่เลือก ส่วนอีกกลุ่มเป็น 0 ตาม Default ของตาราง
                    if ($uploadType === 'LMECASH') {
                        $sqlInsert = "INSERT INTO LME3MNTH1 (
                                        LME_DATE,
                                        LME3M_DAILY, LME3M_WBPLME, LME3M_WBP, LME3M_MONTHLY,
                                        LME3M_STDEV, LME3M_FACTOR, LME3M_STDXFACTOR, LME3M_MJP,
                                        LMECASH_DAILY, LMECASH_WBPLME, LMECASH_WBP, LMECASH_MONTHLY,
                                        LMECASH_STDEV, LMECASH_FACTOR, LMECASH_STDXFACTOR, LMECASH_MJP
                                      ) VALUES (?, 0, 0, 0, 0, 0, 0, 0, 0, ?, ?, ?, ?, ?, ?, ?, ?)";
                    } else {
                        $sqlInsert = "INSERT INTO LME3MNTH1 (
                                        LME_DATE,
                                        LME3M_DAILY, LME3M_WBPLME, LME3M_WBP, LME3M_MONTHLY,
                                        LME3M_STDEV, LME3M_FACTOR, LME3M_STDXFACTOR, LME3M_MJP,
                                        LMECASH_DAILY, LMECASH_WBPLME, LMECASH_WBP, LMECASH_MONTHLY,
                                        LMECASH_STDEV, LMECASH_FACTOR, LMECASH_STDXFACTOR, LMECASH_MJP
                                      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 0, 0, 0)";
                    }

                    db_execute($db, $sqlInsert, [
                        $lmeDateTime,
                        $vDaily, $vWbplme, $vWbp, $vMonthly,
                        $vStdev, $vFactor, $vStdxFactor, $vMjp
                    ]);
                    $inserted++;
                }
            }

            db_commit($db);
        } catch (Exception $txEx) {
            db_rollback($db);
            throw $txEx;
        }

        $recentRows = getRecentLmeRows($db);
        echo json_encode([
            'success'     => true,
            'message'     => "บันทึกข้อมูลโหมด [{$uploadType}] ลงตาราง LME3MNTH1 สำเร็จ!\n• เพิ่มวันที่ใหม่ (Insert): {$inserted} รายการ\n• อัปเดตกลุ่ม {$prefix}_* (Update): {$updated} รายการ\n• ข้ามรายการซ้ำ (Skip): {$skipped} รายการ",
            'recent_rows' => $recentRows
        ]);
        exit();
    }

    throw new Exception('Invalid Action');

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}