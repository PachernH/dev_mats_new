/**
 * แปลงตัวเลขเป็นตัวอักษรภาษาอังกฤษ (ถอด Logic จาก ConvertLetter.txt ของ VB6 เดิม)
 */
function convertLetter(convertAmount, convertCurrency = "SATANG", flagCurrency = "L") {
    const letterNumber = [
        "", " ONE", " TWO", " THREE", " FOUR", " FIVE", " SIX", " SEVEN", " EIGHT", " NINE",
        " TEN", " ELEVEN", " TWELVE", " THIRTEEN", " FOURTEEN", " FIFTEEN", " SIXTEEN", " SEVENTEEN", " EIGHTEEN", " NINETEEN",
        "", "", " TWENTY", " THIRTY", " FORTY", " FIFTY", " SIXTY", " SEVENTY", " EIGHTY", " NINETY"
    ];
    const letterBase = ["", " HUNDRED", " THOUSAND", " MILLION", " BILLION"];

    const num = parseFloat(convertAmount);
    if (isNaN(num) || num <= 0) return "";

    const formatted = num.toFixed(2);
    const parts = formatted.split(".");
    const intStr = parts[0];
    const decStr = parts[1];
    const valueLen = intStr.length;

    let wordItems = new Array(25).fill("");
    let i = 0;

    while (i < valueLen) {
        let j = (valueLen - i) % 3;
        if (j === 0) {
            let groupNo = parseInt(intStr.substr(i, 1), 10);
            if (parseInt(intStr.substr(i, 3), 10) === 0) {
                i += 3;
                continue;
            }
            if (groupNo === 0) {
                i += 1;
                continue;
            } else {
                wordItems[i] = letterNumber[groupNo] + letterBase[1];
                j = 2;
                i += 1;
            }
        } else if (j === 1) {
            let groupNo = parseInt(intStr.substr(i, 1), 10);
            if (groupNo !== 0) wordItems[i] = letterNumber[groupNo];
        } else if (j === 2) {
            let groupNo = parseInt(intStr.substr(i, 2), 10);
            if (groupNo !== 0) {
                if (groupNo < 20) {
                    wordItems[i] = letterNumber[groupNo];
                } else {
                    let tens = Math.floor(groupNo / 10);
                    wordItems[i] = letterNumber[20 + tens];
                    let ones = parseInt(intStr.substr(i + 1, 1), 10);
                    if (ones !== 0) wordItems[i] += letterNumber[ones];
                }
            }
            j = 1;
            i += 1;
        }

        let rem = valueLen - i;
        if (rem === 1) wordItems[i] += " ";
        else if (rem === 4) wordItems[i] += letterBase[2];
        else if (rem === 7) wordItems[i] += letterBase[3];
        else if (rem === 10) wordItems[i] += letterBase[4];

        if (j === 1) i += 1;
    }

    let decVal = parseInt(decStr, 10);
    let result = wordItems.join("");

    if (decVal === 0) {
        result += " BAHT ONLY";
    } else {
        let satangWords = "";
        if (flagCurrency === "L") {
            satangWords = convertCurrency;
            if (decVal < 20) {
                satangWords += letterNumber[decVal];
            } else {
                let tens = Math.floor(decVal / 10);
                satangWords += letterNumber[20 + tens];
                let ones = parseInt(decStr.substr(1, 1), 10);
                if (ones !== 0) satangWords += letterNumber[ones];
            }
        } else {
            satangWords = decStr + convertCurrency;
        }

        if (Math.floor(num) === 0) {
            result += satangWords;
        } else {
            result += " BAHT AND " + satangWords;
        }
    }

    return result.replace(/\s+/g, " ").trim();
}

/**
 * ตัดข้อความยอดเงินเป็น 2 บรรทัด (ถอด Logic จาก SplitString ใน CHQ.txt)
 */
function splitAmountString(amount, maxChars) {
    const fullText = convertLetter(amount, "SATANG", "L");
    const limit = parseInt(maxChars, 10) || 85;
    if (!fullText) return { line1: "", line2: "" };

    const posSatang = fullText.indexOf("AND SATANG");
    if (fullText.length > limit) {
        if (posSatang > 0 && posSatang <= limit) {
            return {
                line1: fullText.substring(0, posSatang).trim(),
                line2: fullText.substring(posSatang).trim()
            };
        }
        return {
            line1: fullText.substring(0, limit).trim(),
            line2: fullText.substring(limit).trim()
        };
    }
    return { line1: fullText, line2: "" };
}

/**
 * ตัดคำหน้า ": " ออกจากชื่อ Supplier
 */
function cleanSupplierName(rawName) {
    if (!rawName) return "";
    const idx = rawName.indexOf(": ");
    return idx >= 0 ? rawName.substring(idx + 2).trim() : rawName.trim();
}

/**
 * สร้าง HTML แสดงเช็คขนาดมาตรฐาน 178mm x 89mm
 */
function renderChequeHTML(state) {
    const {
        bank, dueDate, supplierName, amount, maxChars,
        showDetail, showAmount, showACPayee, showBearer,
        offsetX, offsetY
    } = state;

    // จัดรูปแบบวันที่เป็น DDMMYYYY
    let dArr = ["", "", "", "", "", "", "", ""];
    if (dueDate && dueDate.includes("-")) {
        const [yyyy, mm, dd] = dueDate.split("-");
        dArr = [dd[0], dd[1], mm[0], mm[1], yyyy[0], yyyy[1], yyyy[2], yyyy[3]];
    }

    const payName = showDetail ? cleanSupplierName(supplierName) : "";
    const acPayee = (showDetail && showACPayee) ? "A/C PAYEE ONLY" : "";
    const bearer  = (showDetail && showBearer) ? "XXXXXXX" : "";

    let amountNum = "";
    let amtLine1 = "";
    let amtLine2 = "";
    if (showAmount && parseFloat(amount) > 0) {
        amountNum = `*** ${parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ***`;
        const split = splitAmountString(amount, maxChars);
        amtLine1 = split.line1;
        amtLine2 = split.line2;
    }

    // ยุบรวมฟอร์ม Kasikorn Bank ให้ใช้ตัวเดียว โดยปรับขนาดฟอนต์อัตโนมัติถ้าชื่อยาวเกิน 102 ตัวอักษร
    const nameFontSize = (bank === "KASIKORN BANK" && payName.length > 102) ? "10px" : "12.5px";

    // พิกัดเริ่มต้นอ้างอิงจากภาพ .rpt ทั้ง 3 ธนาคาร (หน่วยเป็น mm)
    const layouts = {
        "KASIKORN BANK": {
            acPayee: { top: 10, left: 18 },
            dateBox: { top: 10, left: 118, gap: 6.2 },
            payName: { top: 28, left: 28, width: 115 },
            bearer:  { top: 28, left: 152 },
            amtStr1: { top: 38, left: 28, width: 135 },
            amtStr2: { top: 47, left: 14, width: 95 },
            amtNum:  { top: 47, left: 114, width: 55 }
        },
        "BANK OF ASIA": {
            acPayee: { top: 10, left: 52 },
            dateBox: { top: 10, left: 118, gap: 6.2 },
            payName: { top: 27, left: 20, width: 120 },
            bearer:  { top: 27, left: 152 },
            amtStr1: { top: 37, left: 36, width: 130 },
            amtStr2: { top: 47, left: 16, width: 95 },
            amtNum:  { top: 47, left: 116, width: 55 }
        },
        "BNP PARIBAS": {
            acPayee: { top: 12, left: 46 },
            dateBox: { top: 10, left: 118, gap: 6.2 },
            payName: { top: 28, left: 24, width: 118 },
            bearer:  { top: 28, left: 152 },
            amtStr1: { top: 39, left: 18, width: 135 },
            amtStr2: { top: 49, left: 18, width: 95 },
            amtNum:  { top: 47, left: 116, width: 55 }
        }
    };

    const pos = layouts[bank] || layouts["KASIKORN BANK"];
    const ox = parseFloat(offsetX) || 0;
    const oy = parseFloat(offsetY) || 0;

    let dateDigitsHtml = "";
    if (showDetail) {
        for (let i = 0; i < 8; i++) {
            dateDigitsHtml += `<span class="chq-field" style="top:${pos.dateBox.top + oy}mm; left:${pos.dateBox.left + (i * pos.dateBox.gap) + ox}mm; font-weight:700; font-size:13px;">${dArr[i] || ""}</span>`;
        }
    }

    return `
    <div class="cheque-sheet">
        ${acPayee ? `<div class="chq-field chq-ac-payee" style="top:${pos.acPayee.top + oy}mm; left:${pos.acPayee.left + ox}mm;">${acPayee}</div>` : ""}
        ${dateDigitsHtml}
        ${payName ? `<div class="chq-field" style="top:${pos.payName.top + oy}mm; left:${pos.payName.left + ox}mm; width:${pos.payName.width}mm; font-size:${nameFontSize}; line-height:1.15;">${payName}</div>` : ""}
        ${bearer ? `<div class="chq-field" style="top:${pos.bearer.top + oy}mm; left:${pos.bearer.left + ox}mm; font-weight:700; font-size:13px;">${bearer}</div>` : ""}
        ${amtLine1 ? `<div class="chq-field" style="top:${pos.amtStr1.top + oy}mm; left:${pos.amtStr1.left + ox}mm; width:${pos.amtStr1.width}mm; font-size:11.5px;">${amtLine1}</div>` : ""}
        ${amtLine2 ? `<div class="chq-field" style="top:${pos.amtStr2.top + oy}mm; left:${pos.amtStr2.left + ox}mm; width:${pos.amtStr2.width}mm; font-size:11.5px;">${amtLine2}</div>` : ""}
        ${amountNum ? `<div class="chq-field" style="top:${pos.amtNum.top + oy}mm; left:${pos.amtNum.left + ox}mm; width:${pos.amtNum.width}mm; font-weight:700; font-size:14px; text-align:right;">${amountNum}</div>` : ""}
    </div>`;
}