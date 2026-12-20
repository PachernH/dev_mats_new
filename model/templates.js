// ฟังก์ชันช่วยจัดรูปแบบตัวเลข (ถ้าเป็น 0 หรือ null ให้แสดงตามเงื่อนไข)
function fmt(val, dec = 2, hideZero = false) {
    if (val === null || val === undefined || val === '') return '';
    const num = parseFloat(val);
    if (isNaN(num)) return val;
    if (hideZero && num === 0) return '';
    return num.toFixed(dec);
}

// เช็กว่า Standard ที่เลือกเป็นกลุ่ม ASTM B209 หรือไม่
function isAstmStandardName(stdName) {
    return /^ASTM\s*B209/i.test((stdName || '').trim());
}

// สร้างส่วนหัวที่ใช้ร่วมกัน (รองรับเลขหน้า pageNo / totalPages และจัดแนว ISSUE TO ให้ตรงกัน)
function renderCommonHeader(h, showFactoryAddress = false, showStandardRight = false, pageNo = 1, totalPages = 1) {
    return `
        <div class="cert-header">
            <div>
                <div class="cert-company">${h.company_name}</div>
                ${showFactoryAddress ? `<div class="cert-sub-address">ADDRESS : ${h.company_address}</div>` : ''}
                <div class="cert-title">${h.form_title}</div>
            </div>
            <table class="cert-meta-table">
                <tr><td class="meta-label">INVOICE NO.</td><td>: <b>${h.invoice_no}</b></td></tr>
                <tr><td class="meta-label">PRINT DATE</td><td>: ${h.print_date}</td></tr>
                <tr><td class="meta-label">PAGE NO.</td><td>: Page ${pageNo} of ${totalPages}</td></tr>
                ${(showStandardRight && h.show_standard == 1) ? `<tr><td class="meta-label">STANDARD</td><td>: ${h.standard_name}</td></tr>` : ''}
            </table>
        </div>
        <div class="customer-box">
            <table style="border-collapse: collapse; font-size: inherit;">
                <tr>
                    <td style="font-weight: bold; padding-right: 18px; vertical-align: top;">ISSUE TO</td>
                    <td style="font-weight: bold; padding-right: 4px; vertical-align: top;">COMPANY :</td>
                    <td>${h.issue_company}</td>
                </tr>
                <tr>
                    <td></td>
                    <td style="font-weight: bold; padding-right: 4px; vertical-align: top;">ADDRESS :</td>
                    <td>${h.issue_address}</td>
                </tr>
            </table>
        </div>
    `;
}

// สร้างส่วนท้ายตารางแบบครบชุด
function renderTableFullFooter(colspan, h, isTechnicalManager = true) {
    let remarksHtml = '';
    if (h.auto_remark) remarksHtml += `<div>${h.auto_remark}</div>`;
    if (h.mc_remarks && h.mc_remarks.length > 0) {
        h.mc_remarks.forEach(r => { remarksHtml += `<div>${r}</div>`; });
    }

    return `
        <tfoot>
            <tr class="table-cert-row-unified">
                <td colspan="${colspan}">
                    WE HAVE CERTIFY THAT MATERIAL DESCRIBED HERE IN HAS BEEN MANUFACTURED AND TESTED WITH SATISFACTORY RESULTS IN ACCORDANCE WITH THE REQUIREMENT OF THE ABOVE MATERIAL SPECIFICATION
                </td>
            </tr>
            <tr class="table-sign-row-unified">
                <td colspan="${colspan}">
                    ${remarksHtml ? `<div class="cert-remarks" style="text-align: left; margin-bottom: 8px; font-size: 9.5px;">${remarksHtml}</div>` : ''}
                    <table class="sign-table">
                        <tr>
                            <td class="sign-label">ISSUED BY :</td>
                            <td class="sign-line-cell"><div class="sign-underline"></div></td>
                            <td class="sign-label" style="padding-left: 10px;">DATE :</td>
                            <td class="sign-date-cell"><div class="sign-underline"></div></td>
                            <td class="sign-spacer"></td>
                            <td class="sign-label">APPROVED BY :</td>
                            <td class="sign-line-cell"><div class="sign-underline"></div></td>
                            <td class="sign-label" style="padding-left: 10px;">DATE :</td>
                            <td class="sign-date-cell"><div class="sign-underline"></div></td>
                        </tr>
                        ${isTechnicalManager ? `
                        <tr>
                            <td colspan="6"></td>
                            <td class="sign-role-text">TECHNICAL MANAGER</td>
                            <td colspan="2"></td>
                        </tr>` : ''}
                    </table>
                </td>
            </tr>
        </tfoot>
    `;
}

// =========================================================================
// TEMPLATE 1: MCTFFORM1 (1 รายการ = 1 บรรทัด, แสดง/ซ่อนคอลัมน์ PRIMARY SMELT & COUNTRY MELT)
// =========================================================================
function renderTemplateForm1(data, useKSI = true, showCountrySmelt = true) {
    const h = data.header;
    const ROWS_PER_PAGE = 27;
    const items = data.items || [];
    const totalPages = Math.max(1, Math.ceil(items.length / ROWS_PER_PAGE));
    const unitLabel = useKSI ? '(KSI)' : '(MPa)';
    const totalCols = showCountrySmelt ? 30 : 28;

    let pagesHtml = '';

    for (let p = 0; p < totalPages; p++) {
        const pageItems = items.slice(p * ROWS_PER_PAGE, (p + 1) * ROWS_PER_PAGE);

        let rowsHtml = pageItems.map(item => `
            <tr>
                <td>${item.rec_no}</td>
                <td>${item.product_no}</td>
                <td>${item.ref_coil_no}</td>
                <td>${item.customer_part}</td>
                <td>${item.po_no}</td>
                ${showCountrySmelt ? `<td>${item.primary_smelt}</td><td>${item.country_melt}</td>` : ''}
                <td>${item.alloy} ${item.caster}</td>
                <td>${item.temper}</td>
                <td>${fmt(item.dimension.thickness, 3)}</td>
                <td>${fmt(item.dimension.min_thickness, 3, true)}</td>
                <td>${fmt(item.dimension.max_thickness, 3, true)}</td>
                <td>${fmt(item.dimension.avg_thickness, 3, true)}</td>
                <td>${fmt(item.dimension.std_thickness, 3, true)}</td>
                <td>${fmt(item.dimension.width, 2)}</td>
                <td>${fmt(item.dimension.actual_width, 2, true)}</td>
                <td>${fmt(item.dimension.length, 2)}</td>
                <td>${fmt(item.chemical.actual.FE, 4)}</td>
                <td>${fmt(item.chemical.actual.SI, 4)}</td>
                <td>${fmt(item.chemical.actual.MN, 4)}</td>
                <td>${fmt(item.chemical.actual.MG, 4)}</td>
                <td>${fmt(item.chemical.actual.CU, 4)}</td>
                <td>${fmt(item.chemical.actual.TI, 4)}</td>
                <td>${useKSI ? fmt(item.mechanical.uts_ksi, 2) : fmt(item.mechanical.uts_mpa, 2)}</td>
                <td>${fmt(item.mechanical.elong, 2)}</td>
                <td>${fmt(item.mechanical.earing, 2)}</td>
                <td>${fmt(item.scd_force.os, 2)}</td>
                <td>${fmt(item.scd_force.ds, 2)}</td>
                <td>${item.medium_flow.upper}</td>
                <td>${item.medium_flow.lower}</td>
            </tr>
        `).join('');

        const emptyRowsCount = ROWS_PER_PAGE - pageItems.length;
        if (emptyRowsCount > 0) {
            for (let e = 0; e < emptyRowsCount; e++) {
                rowsHtml += `<tr class="blank-space-row"><td colspan="${totalCols}">&nbsp;</td></tr>`;
            }
        }

        pagesHtml += `
            <div class="sheet-page">
                ${renderCommonHeader(h, false, false, p + 1, totalPages)}
                <table class="mc-table">
                    <thead>
                        <tr>
                            <th rowspan="2">ITEM</th>
                            <th rowspan="2">PRODUCT NO.</th>
                            <th rowspan="2">REFERENCE<br>COIL NO.</th>
                            <th rowspan="2">CUSTOMER<br>PART NO.</th>
                            <th rowspan="2">P.O. NO.</th>
                            ${showCountrySmelt ? `<th rowspan="2">PRIMARY<br>SMELT</th><th rowspan="2">COUNTRY<br>MELT</th>` : ''}
                            <th rowspan="2">ALLOY</th>
                            <th rowspan="2">TP</th>
                            <th colspan="5">THICKNESS</th>
                            <th rowspan="2">WIDTH</th>
                            <th rowspan="2">ACTUAL<br>WIDTH</th>
                            <th rowspan="2">LENGTH</th>
                            <th colspan="6">CHEMICAL COMPOSITION ( WEIGHT % )</th>
                            <th colspan="3">MECHANICAL PROPERTIES</th>
                            <th colspan="2">SCD FORCE</th>
                            <th colspan="2">MEDIUM FLOW</th>
                        </tr>
                        <tr>
                            <th>SPEC</th><th>MIN.</th><th>MAX.</th><th>AVG.</th><th>STDEV</th>
                            <th>Fe</th><th>Si</th><th>Mn</th><th>Mg</th><th>Cu</th><th>Ti</th>
                            <th>UTS<br>${unitLabel}</th><th>ELONG<br>%</th><th>EARING<br>(%)</th>
                            <th>OPS.<br>TON</th><th>DRS.<br>TON</th>
                            <th>UPPER</th><th>LOWER</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                    ${renderTableFullFooter(totalCols, h, true)}
                </table>
            </div>
        `;
    }

    return pagesHtml;
}

// =========================================================================
// TEMPLATE 2: MCTFFORM2 & MCTFFORM2A (3 แถว, แทรกแถว Country Smelt เหมือน FORM4A)
// =========================================================================
function renderTemplateForm2(data, includePb = false, useKSI = false, showCountrySmelt = false) {
    const h = data.header;
    const RECORDS_PER_PAGE = showCountrySmelt ? 7 : 10;
    const rowsPerRecord = showCountrySmelt ? 4 : 3;
    const unitLabel = useKSI ? '(KSI)' : '(MPa)';
    const items = data.items || [];
    const totalPages = Math.max(1, Math.ceil(items.length / RECORDS_PER_PAGE));

    const elems = includePb
        ? ['AL', 'FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'PB', 'TI']
        : ['AL', 'FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'TI'];

    const totalCols = 13 + elems.length;
    let pagesHtml = '';

    for (let p = 0; p < totalPages; p++) {
        const pageItems = items.slice(p * RECORDS_PER_PAGE, (p + 1) * RECORDS_PER_PAGE);

        let bodyHtml = pageItems.map(item => {
            const maxCells = elems.map(el => `<td>${fmt(item.chemical.max[el], 4, true)}</td>`).join('');
            const minCells = elems.map(el => `<td>${fmt(item.chemical.min[el], 4, true)}</td>`).join('');
            const actCells = elems.map(el => `<td>${fmt(item.chemical.actual[el], 4)}</td>`).join('');

            const maxUts = useKSI ? fmt(item.mechanical.stnd_max_uts_ksi, 2, true) : fmt(item.mechanical.stnd_max_uts_mpa, 2, true);
            const minUts = useKSI ? fmt(item.mechanical.stnd_min_uts_ksi, 2, true) : fmt(item.mechanical.stnd_min_uts_mpa, 2, true);
            const actUts = useKSI ? fmt(item.mechanical.uts_ksi, 2) : fmt(item.mechanical.uts_mpa, 2);

            const maxYs  = useKSI ? fmt(item.mechanical.stnd_max_ys_ksi, 2, true)  : fmt(item.mechanical.stnd_max_ys_mpa, 2, true);
            const minYs  = useKSI ? fmt(item.mechanical.stnd_min_ys_ksi, 2, true)  : fmt(item.mechanical.stnd_min_ys_mpa, 2, true);
            const actYs  = useKSI ? fmt(item.mechanical.ys_ksi, 2)  : fmt(item.mechanical.ys_mpa, 2);

            return `
            <tbody class="item-group">
                <tr class="row-max-no-bottom">
                    <td rowspan="3">${item.rec_no}</td>
                    <td rowspan="3">${item.product_no}<br>${item.ref_coil_no}</td>
                    <td rowspan="3">${item.customer_part}<br>${item.po_no}</td>
                    <td rowspan="3">${item.alloy} ${item.caster}</td>
                    <td rowspan="3">${item.temper}</td>
                    <td rowspan="3">${fmt(item.dimension.thickness, 3)}</td>
                    <td rowspan="3">${fmt(item.dimension.width, 3)}</td>
                    <td rowspan="3">${fmt(item.dimension.length, 3, true)}</td>
                    <td><b>MAX.</b></td>
                    ${maxCells}
                    <td>${maxUts}</td>
                    <td>${maxYs}</td>
                    <td>${fmt(item.mechanical.stnd_max_elong, 2, true)}</td>
                    <td>${item.result.appearance}</td>
                </tr>
                <tr class="row-min-no-top">
                    <td><b>MIN.</b></td>
                    ${minCells}
                    <td>${minUts}</td>
                    <td>${minYs}</td>
                    <td>${fmt(item.mechanical.stnd_min_elong, 2, true)}</td>
                    <td></td>
                </tr>
                <tr>
                    <td><b>ACTUAL</b></td>
                    ${actCells}
                    <td>${actUts}</td>
                    <td>${actYs}</td>
                    <td>${fmt(item.mechanical.elong, 2)}</td>
                    <td>${item.result.dimension}</td>
                </tr>
                ${showCountrySmelt ? `<tr class="origin-row-4a"><td colspan="${totalCols}">${item.origin_remark}</td></tr>` : ''}
            </tbody>`;
        }).join('');

        const emptyRecordsCount = RECORDS_PER_PAGE - pageItems.length;
        if (emptyRecordsCount > 0) {
            let blankSubRows = '';
            for (let e = 0; e < emptyRecordsCount * rowsPerRecord; e++) {
                blankSubRows += `<tr class="blank-space-row"><td colspan="${totalCols}">&nbsp;</td></tr>`;
            }
            bodyHtml += `<tbody>${blankSubRows}</tbody>`;
        }

        pagesHtml += `
            <div class="sheet-page">
                ${renderCommonHeader(h, true, false, p + 1, totalPages)}
                <table class="mc-table">
                    <thead>
                        <tr>
                            <th rowspan="2">ITEM</th>
                            <th rowspan="2">PRODUCT NO.<br>REFERENCE COIL NO.</th>
                            <th rowspan="2">CUSTOMER PART NO.<br>P.O. NO.</th>
                            <th rowspan="2">ALLOY</th>
                            <th rowspan="2">TEMPER</th>
                            <th colspan="3">DIMENSION ( ${data.items[0]?.dimension.uom || 'inch'} )</th>
                            <th rowspan="2">SPEC.</th>
                            <th colspan="${elems.length}">CHEMICAL COMPOSITION ( WEIGHT % )</th>
                            <th colspan="3">MECHANICAL PROPERTIES</th>
                            <th rowspan="2">APPEARANCE<br>DIMENSION</th>
                        </tr>
                        <tr>
                            <th>THICKNESS</th><th>WIDTH</th><th>LENGTH</th>
                            ${elems.map(el => `<th>${el === 'AL' ? 'Al' : el.charAt(0) + el.slice(1).toLowerCase()}</th>`).join('')}
                            <th>UTS<br>${unitLabel}</th><th>YIELD<br>STRENGTH<br>${unitLabel}</th><th>ELONG<br>%</th>
                        </tr>
                    </thead>
                    ${bodyHtml}
                    ${renderTableFullFooter(totalCols, h, true)}
                </table>
            </div>
        `;
    }

    return pagesHtml;
}

// =========================================================================
// TEMPLATE 3: MCTFFORM3 (4 แถว + ธาตุรอง 2 ชั้น, แทรกแถว Country Smelt เหมือน FORM4A)
// =========================================================================
function renderTemplateForm3(data, useKSI = false, showCountrySmelt = false) {
    const h = data.header;
    const RECORDS_PER_PAGE = showCountrySmelt ? 5 : 7;
    const rowsPerRecord = showCountrySmelt ? 5 : 4; // ปรับตัวคูณบรรทัดว่างให้พอดี
    const unitLabel = useKSI ? '(KSI)' : '(MPa)';
    const items = data.items || [];
    const totalPages = Math.max(1, Math.ceil(items.length / RECORDS_PER_PAGE));

    let pagesHtml = '';

    for (let p = 0; p < totalPages; p++) {
        const pageItems = items.slice(p * RECORDS_PER_PAGE, (p + 1) * RECORDS_PER_PAGE);

        let bodyHtml = pageItems.map(item => `
            <tbody class="item-group">
                <tr class="row-max-no-bottom">
                    <td rowspan="4">${item.rec_no}</td>
                    <td rowspan="4">${item.product_no}<br>${item.ref_coil_no}</td>
                    <td rowspan="4">${item.customer_part}<br>${item.po_no}</td>
                    <td rowspan="4">${item.alloy}</td>
                    <td rowspan="4">${item.temper}</td>
                    <td rowspan="4">${fmt(item.dimension.thickness, 3)}</td>
                    <td rowspan="4">${fmt(item.dimension.width, 3)}</td>
                    <td rowspan="4">${fmt(item.dimension.length, 3, true)}</td>
                    <td><b>MAX.</b></td>
                    <td></td>
                    <td>${fmt(item.chemical.max.FE, 4, true)}</td>
                    <td>${fmt(item.chemical.max.SI, 4, true)}</td>
                    <td>${fmt(item.chemical.max.MN, 4, true)}</td>
                    <td>${fmt(item.chemical.max.MG, 4, true)}</td>
                    <td>${fmt(item.chemical.max.CR, 4, true)}</td>
                    <td>${fmt(item.chemical.max.CU, 4, true)}</td>
                    <td>${fmt(item.chemical.max.ZN, 4, true)}</td>
                    <td>${fmt(item.chemical.max.TI, 4, true)}</td>
                    <td></td><td></td><td></td>
                    <td rowspan="2">${item.result.appearance}</td>
                </tr>
                <tr class="row-min-no-top">
                    <td><b>MIN.</b></td>
                    <td>${fmt(item.chemical.min.AL, 4, true)}</td>
                    <td></td>
                    <td>${fmt(item.chemical.min.SI, 4, true)}</td>
                    <td>${fmt(item.chemical.min.MN, 4, true)}</td>
                    <td></td><td></td><td></td><td></td><td></td>
                    <td></td><td></td><td>${fmt(item.mechanical.stnd_min_elong, 2)}</td>
                </tr>
                <tr>
                    <td><b>MAX.</b></td>
                    <td></td><td></td>
                    <td>0.0030</td><td>0.0050</td><td>0.0050</td><td>0.0050</td><td>0.0050</td><td>0.0050</td><td>0.0050</td>
                    <td rowspan="2">${useKSI ? fmt(item.mechanical.uts_ksi, 2) : fmt(item.mechanical.uts_mpa, 2)}</td>
                    <td rowspan="2">${useKSI ? fmt(item.mechanical.ys_ksi, 2) : fmt(item.mechanical.ys_mpa, 2)}</td>
                    <td rowspan="2">${fmt(item.mechanical.elong, 2)}</td>
                    <td rowspan="2">${item.result.dimension}</td>
                </tr>
                <tr>
                    <td><b>ACTUAL</b></td>
                    <td>${fmt(item.chemical.actual.AL, 4)}</td>
                    <td>${fmt(item.chemical.actual.FE, 4)}</td>
                    <td>${fmt(item.chemical.actual.SI, 4)}<br>&lt;${fmt(item.chemical.actual.PB, 4)}</td>
                    <td>${fmt(item.chemical.actual.MN, 4)}<br>&lt;${fmt(item.chemical.actual.SN, 4)}</td>
                    <td>${fmt(item.chemical.actual.MG, 4)}<br>&lt;${fmt(item.chemical.actual.SB, 4)}</td>
                    <td>${fmt(item.chemical.actual.CR, 4)}<br>${fmt(item.chemical.actual.BE, 4)}</td>
                    <td>${fmt(item.chemical.actual.CU, 4)}<br>${fmt(item.chemical.actual.BI, 4)}</td>
                    <td>${fmt(item.chemical.actual.ZN, 4)}<br>&lt;${fmt(item.chemical.actual.CD, 4)}</td>
                    <td>${fmt(item.chemical.actual.TI, 4)}<br>&lt;${fmt(item.chemical.actual.IN, 4)}</td>
                </tr>
                ${showCountrySmelt ? `<tr class="origin-row-4a"><td colspan="22">${item.origin_remark}</td></tr>` : ''}
            </tbody>
        `).join('');

        const emptyRecordsCount = RECORDS_PER_PAGE - pageItems.length;
        if (emptyRecordsCount > 0) {
            let blankSubRows = '';
            for (let e = 0; e < emptyRecordsCount * rowsPerRecord; e++) {
                blankSubRows += `<tr class="blank-space-row"><td colspan="22">&nbsp;</td></tr>`;
            }
            bodyHtml += `<tbody>${blankSubRows}</tbody>`;
        }

        pagesHtml += `
            <div class="sheet-page">
                ${renderCommonHeader(h, false, true, p + 1, totalPages)}
                <table class="mc-table">
                    <thead>
                        <tr>
                            <th rowspan="3">ITEM</th>
                            <th rowspan="3">PRODUCT NO.<br>REFERENCE COIL NO.</th>
                            <th rowspan="3">CUSTOMER PART NO.<br>P.O. NO.</th>
                            <th rowspan="3">ALLOY</th>
                            <th rowspan="3">TEMPER</th>
                            <th colspan="3" rowspan="2">DIMENSION ( mm. )</th>
                            <th rowspan="3">SPEC.</th>
                            <th colspan="9">CHEMICAL COMPOSITION ( WEIGHT % )</th>
                            <th colspan="3" rowspan="2">MECHANICAL PROPERTIES</th>
                            <th rowspan="3">APPEARANCE<br>DIMENSION</th>
                        </tr>
                        <tr>
                            <th rowspan="2">Al</th><th rowspan="2">Fe</th>
                            <th>Si</th><th>Mn</th><th>Mg</th><th>Cr</th><th>Cu</th><th>Zn</th><th>Ti</th>
                        </tr>
                        <tr>
                            <th>THICKNESS</th><th>WIDTH</th><th>LENGTH</th>
                            <th>Pb</th><th>Sn</th><th>Sb</th><th>Be</th><th>Bi</th><th>Cd</th><th>In</th>
                            <th>UTS<br>${unitLabel}</th><th>YIELD<br>STRENGTH<br>${unitLabel}</th><th>ELONG<br>%</th>
                        </tr>
                    </thead>
                    ${bodyHtml}
                    ${renderTableFullFooter(22, h, true)}
                </table>
            </div>
        `;
    }

    return pagesHtml;
}

// =========================================================================
// TEMPLATE 4: MCTFFORM4 (แยก hasBackEnd / * ตาม Standard ASTM B209 / B209-14)
// =========================================================================
function renderTemplateForm4(data, useKSI = false, showOriginRow = false) {
    const h = data.header;
    const unitLabel = useKSI ? '(KSI)' : '(MPa)';
    const dimUom = data.items[0]?.dimension.uom || 'inch';
    const isAstmStd = (h.show_standard == 1) && isAstmStandardName(h.standard_name);

    const TARGET_VISUAL_ROWS = 20; // ความสูงเต็มหน้า A4 Landscape พอดี 20 แถว
    const items = data.items || [];

    // แบ่งหน้าอัตโนมัติตามจำนวน "บรรทัดจริง" ที่แต่ละรายการใช้
    const pages = [];
    let currentPage = [];
    let currentRows = 0;

    items.forEach(item => {
        const hasAstm = (item.astm && item.astm.location1 && item.astm.location1.trim() !== '');
        const hasBackEnd = isAstmStd && hasAstm && (parseFloat(item.mechanical.uts2_ksi || 0) > 0);
        const itemRows = 1 + (hasBackEnd ? 1 : 0) + (showOriginRow ? 1 : 0);

        if (currentRows + itemRows > TARGET_VISUAL_ROWS && currentPage.length > 0) {
            pages.push({ items: currentPage, usedRows: currentRows });
            currentPage = [];
            currentRows = 0;
        }
        currentPage.push({ item, hasAstm, hasBackEnd });
        currentRows += itemRows;
    });
    if (currentPage.length > 0 || pages.length === 0) {
        pages.push({ items: currentPage, usedRows: currentRows });
    }

    const totalPages = pages.length;
    let pagesHtml = '';

    pages.forEach((pageData, p) => {
        let bodyHtml = pageData.items.map(({ item, hasAstm, hasBackEnd }) => {
            const uts1 = useKSI ? fmt(item.mechanical.uts_ksi, 2)  : fmt(item.mechanical.uts_mpa, 2);
            const ys1  = useKSI ? fmt(item.mechanical.ys_ksi, 2)   : fmt(item.mechanical.ys_mpa, 2);
            const el1  = fmt(item.mechanical.elong, 2);

            const uts2 = useKSI ? fmt(item.mechanical.uts2_ksi, 2) : fmt(item.mechanical.uts2_mpa, 2);
            const ys2  = useKSI ? fmt(item.mechanical.ys2_ksi, 2)  : fmt(item.mechanical.ys2_mpa, 2);
            const el2  = fmt(item.mechanical.elong2, 2);

            const displayRecNo = (isAstmStd && !hasAstm) ? `*${item.rec_no}` : item.rec_no;
            const span = hasBackEnd ? 2 : 1;

            let html = `
                <tr class="${hasBackEnd ? 'row-max-no-bottom' : ''}">
                    <td rowspan="${span}">${displayRecNo}</td>
                    <td rowspan="${span}">${item.product_no}</td>
                    <td rowspan="${span}">${item.ref_coil_no}</td>
                    <td rowspan="${span}">${item.customer_part}</td>
                    <td rowspan="${span}">${item.batch_no}</td>
                    <td rowspan="${span}">${item.po_no}</td>
                    <td rowspan="${span}">${item.alloy}-${item.temper}</td>
                    <td rowspan="${span}">${fmt(item.dimension.thickness, 3)}</td>
                    <td rowspan="${span}">${fmt(item.dimension.width, 2)}</td>
                    <td rowspan="${span}">${fmt(item.dimension.length, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.FE, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.SI, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.MN, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.MG, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.ZN, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.CR, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.CU, 2)}</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.TI, 2)}</td>
                    <td rowspan="${span}">&lt;0.05</td>
                    <td rowspan="${span}">&lt;0.15</td>
                    <td rowspan="${span}">${fmt(item.chemical.actual.AL, 2)}</td>
                    <td>${item.astm.location1 || ''}</td>
                    <td>${uts1}</td>
                    <td>${ys1}</td>
                    <td>${el1}</td>
                    <td>${item.astm.bend || ''}</td>
                    <td rowspan="${span}">${fmt(item.astm.i_unit, 2, true)}</td>
                </tr>
            `;

            if (hasBackEnd) {
                html += `
                    <tr class="row-min-no-top">
                        <td>${item.astm.location2 || 'BACK END'}</td>
                        <td>${uts2}</td>
                        <td>${ys2}</td>
                        <td>${el2}</td>
                        <td>${item.astm.bend || ''}</td>
                    </tr>
                `;
            }

            if (showOriginRow) {
                html += `
                    <tr class="origin-row-4a">
                        <td style="border-right: none !important;">&nbsp;</td>
                        <td colspan="26" style="text-align: left !important; border-left: none !important; padding-left: 4px !important;">${item.origin_remark}</td>
                    </tr>
                `;
            }

            return html;
        }).join('');

        const emptyRowsCount = Math.max(0, TARGET_VISUAL_ROWS - pageData.usedRows);
        if (emptyRowsCount > 0) {
            for (let e = 0; e < emptyRowsCount; e++) {
                const isLastBlank = (e === emptyRowsCount - 1);
                bodyHtml += `<tr class="blank-space-row ${isLastBlank ? 'last-blank-row' : ''}"><td colspan="27">&nbsp;</td></tr>`;
            }
        }

        pagesHtml += `
            <div class="sheet-page">
                <div class="cert-header">
                    <div>
                        <div class="cert-company">${h.company_name}</div>
                        <div class="cert-title">${h.form_title}</div>
                        <div class="cert-sub-address">38/32 MOO5 LEAM CHABANG INDUSTRIAL ESTATE SRIRACHA, CHONBURI 20230<br>COUNTRY OF ORIGIN - THAILAND</div>
                    </div>
                    <table class="cert-meta-table">
                        <tr><td class="meta-label">INVOICE NO.</td><td>: <b>${h.invoice_no}</b></td></tr>
                        <tr><td class="meta-label">PRINT DATE</td><td>: ${h.print_date}</td></tr>
                        <tr><td class="meta-label">PAGE NO.</td><td>: Page ${p + 1} of ${totalPages}</td></tr>
                    </table>
                </div>

                <table class="mc-table">
                    <thead>
                        <tr class="customer-header-row">
                            <td colspan="10" style="text-align: left !important; padding: 5px 8px !important; font-size: 10.5px; line-height: 1.4; vertical-align: top !important;">
                                <b>CUSTOMER NAME &amp; ADDRESS</b><br>
                                ISSUE TO COMPANY : ${h.issue_company}<br>
                                ADDRESS : ${h.issue_address}
                            </td>
                            <td colspan="17" style="text-align: left !important; padding: 5px 8px !important; font-size: 10.5px; line-height: 1.4; vertical-align: top !important;">
                                <b>MATERIAL &amp; SPECIFICATION</b><br>
                                MATERIAL : ALUMINIUM COIL CIRCLE AND SHEET<br>
                                ${h.show_standard == 1 ? `CERTIFIED TO ${h.standard_name}` : ''}
                            </td>
                        </tr>
                        <tr>
                            <th rowspan="2">ITEM</th>
                            <th rowspan="2">PRODUCT NO</th>
                            <th rowspan="2">REFERENCE<br>COIL NO</th>
                            <th rowspan="2">CUSTOMER<br>PART NO</th>
                            <th rowspan="2">INSPECTION<br>BATCH NO.</th>
                            <th rowspan="2">P.O. NO.</th>
                            <th rowspan="2">ALLOY<br>&amp;<br>TEMPER</th>
                            <th colspan="3">DIMENSION ( ${dimUom} )</th>
                            <th colspan="11">CHEMICAL COMPOSITION ( WEIGHT % )<br>ASTM E1251-17a</th>
                            <th colspan="4">MECHANICAL PROPERTIES<br>ASTM B557-15</th>
                            <th>BEND<br>PROPERTIES</th>
                            <th>FLATNESS</th>
                        </tr>
                        <tr>
                            <th>THICKNESS</th><th>WIDTH</th><th>LENGTH</th>
                            <th>Fe</th><th>Si</th><th>Mn</th><th>Mg</th><th>Zn</th><th>Cr</th><th>Cu</th><th>Ti</th>
                            <th>Other<br>(Each)</th><th>Other<br>(Total)</th><th>Al</th>
                            <th>LOCATION</th><th>UTS<br>${unitLabel}</th><th>YIELD<br>STRENGTH<br>${unitLabel}</th><th>ELONG<br>%</th>
                            <th>ASTM<br>E290-14</th><th>I UNIT</th>
                        </tr>
                    </thead>
                    <tbody>${bodyHtml}</tbody>
                </table>

                <div class="cert-footer" style="margin-top: 8px;">
                    <div class="cert-remarks" style="text-align: left; font-size: 9.5px; line-height: 1.45; margin-bottom: 12px;">
                        WE HAVE CERTIFY THAT MATERIAL DESCRIBED HERE IN HAS BEEN MANUFACTURED AND TESTED WITH SATISFACTORY RESULTS IN ACCORDANCE WITH THE REQUIREMENT OF THE ABOVE MATERIAL SPECIFICATION<br>
                        REMARK : THE TEST RESULT SHOW ABOVE ARE OBTAINED FROM TESTS PERFORMED BY THE MEYER THAILAND'S IN-HOUSE LABORATORY<br>
                        ${isAstmStd ? '* THIS IS NOT ASTM B209' : ''}
                    </div>
                    <table class="sign-table">
                        <tr>
                            <td class="sign-label">ISSUED BY :</td>
                            <td class="sign-line-cell"><div class="sign-underline"></div></td>
                            <td class="sign-label" style="padding-left: 10px;">DATE :</td>
                            <td class="sign-date-cell"><div class="sign-underline"></div></td>
                            <td class="sign-spacer"></td>
                            <td class="sign-label">APPROVED BY :</td>
                            <td class="sign-line-cell"><div class="sign-underline"></div></td>
                            <td class="sign-label" style="padding-left: 10px;">DATE :</td>
                            <td class="sign-date-cell"><div class="sign-underline"></div></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="sign-role-text">WISAL NARONGRIT<br>TECHNICAL ENGINEER (LABORATORY)</td>
                            <td colspan="4"></td>
                            <td class="sign-role-text">KITTICHAI KRAICHIT<br>LABORATORY MANAGER</td>
                            <td colspan="2"></td>
                        </tr>
                    </table>
                </div>
            </div>
        `;
    });

    return pagesHtml;
}

// =========================================================================
// TEMPLATE 4A: MCTFFORM4A (รองรับเปิด/ปิดแถว Country Smelt)
// =========================================================================
function renderTemplateForm4A(data, useKSI = false, showCountrySmelt = true) {
    const h = data.header;
    const RECORDS_PER_PAGE = showCountrySmelt ? 7 : 9;
    const rowsPerRecord = showCountrySmelt ? 4 : 3;
    const items = data.items || [];
    const totalPages = Math.max(1, Math.ceil(items.length / RECORDS_PER_PAGE));

    const unitLabel = useKSI ? '(KSI)' : '(MPa)';
    const dimUom = items[0]?.dimension.uom || 'inch';
    const elems = ['AL', 'FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'TI'];
    const totalCols = 23;

    let pagesHtml = '';

    for (let p = 0; p < totalPages; p++) {
        const pageItems = items.slice(p * RECORDS_PER_PAGE, (p + 1) * RECORDS_PER_PAGE);

        let bodyHtml = pageItems.map(item => {
            const maxUts = useKSI ? fmt(item.mechanical.stnd_max_uts_ksi, 2, true) : fmt(item.mechanical.stnd_max_uts_mpa, 2, true);
            const minUts = useKSI ? fmt(item.mechanical.stnd_min_uts_ksi, 2, true) : fmt(item.mechanical.stnd_min_uts_mpa, 2, true);
            const actUts = useKSI ? fmt(item.mechanical.uts_ksi, 2) : fmt(item.mechanical.uts_mpa, 2);

            const maxYs  = useKSI ? fmt(item.mechanical.stnd_max_ys_ksi, 2, true)  : fmt(item.mechanical.stnd_max_ys_mpa, 2, true);
            const minYs  = useKSI ? fmt(item.mechanical.stnd_min_ys_ksi, 2, true)  : fmt(item.mechanical.stnd_min_ys_mpa, 2, true);
            const actYs  = useKSI ? fmt(item.mechanical.ys_ksi, 2)  : fmt(item.mechanical.ys_mpa, 2);

            const maxCells = elems.map(el => `<td>${fmt(item.chemical.max[el], 4, true)}</td>`).join('');
            const minCells = elems.map(el => `<td>${fmt(item.chemical.min[el], 4, true)}</td>`).join('');
            const actCells = elems.map(el => `<td>${fmt(item.chemical.actual[el], 4)}</td>`).join('');

            return `
            <tbody class="item-group">
                <tr class="row-max-no-bottom">
                    <td rowspan="3">${item.rec_no}</td>
                    <td rowspan="3">${item.product_no}<br>${item.ref_coil_no}</td>
                    <td rowspan="3">${item.customer_part}</td>
                    <td rowspan="3">${item.end_customer_po}</td>
                    <td rowspan="3">${item.alloy} ${item.caster}</td>
                    <td rowspan="3">${item.temper}</td>
                    <td rowspan="3">${fmt(item.dimension.thickness, 3)}</td>
                    <td rowspan="3">${fmt(item.dimension.width, 3)}</td>
                    <td rowspan="3">${fmt(item.dimension.length, 3, true)}</td>
                    <td>MAX.</td>
                    ${maxCells}
                    <td>${maxUts}</td>
                    <td>${maxYs}</td>
                    <td>${fmt(item.mechanical.stnd_max_elong, 2, true)}</td>
                    <td>${item.result.appearance}</td>
                </tr>
                <tr class="row-min-no-top">
                    <td>MIN.</td>
                    ${minCells}
                    <td>${minUts}</td>
                    <td>${minYs}</td>
                    <td>${fmt(item.mechanical.stnd_min_elong, 2, true)}</td>
                    <td></td>
                </tr>
                <tr>
                    <td>ACTUAL</td>
                    ${actCells}
                    <td>${actUts}</td>
                    <td>${actYs}</td>
                    <td>${fmt(item.mechanical.elong, 2)}</td>
                    <td>${item.result.dimension}</td>
                </tr>
                ${showCountrySmelt ? `<tr class="origin-row-4a"><td colspan="${totalCols}">${item.origin_remark}</td></tr>` : ''}
            </tbody>`;
        }).join('');

        const emptyRecordsCount = RECORDS_PER_PAGE - pageItems.length;
        if (emptyRecordsCount > 0) {
            let blankRows = '';
            for (let e = 0; e < emptyRecordsCount * rowsPerRecord; e++) {
                blankRows += `<tr class="blank-space-row"><td colspan="${totalCols}">&nbsp;</td></tr>`;
            }
            bodyHtml += `<tbody>${blankRows}</tbody>`;
        }

        pagesHtml += `
            <div class="sheet-page">
                <div style="text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 2px;">
                    ${h.form_title}
                </div>

                <div class="cert-header" style="margin-bottom: 4px;">
                    <div>
                        <div class="cert-company" style="font-size: 13px;">${h.company_name}</div>
                        <div class="cert-sub-address" style="font-size: 10px; margin-bottom: 3px;"><b>ADDRESS</b> &nbsp;&nbsp;: ${h.company_address}</div>
                        <div class="customer-box" style="margin-bottom: 0; font-size: 10.5px;">
                            <table style="border-collapse: collapse; font-size: inherit;">
                                <tr>
                                    <td style="font-weight: bold; padding-right: 12px; vertical-align: top;">ISSUE TO</td>
                                    <td style="padding-right: 4px; vertical-align: top;">COMPANY</td>
                                    <td>: ${h.issue_company}</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td style="padding-right: 4px; vertical-align: top;">ADDRESS</td>
                                    <td>: ${h.issue_address}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <table class="cert-meta-table" style="font-size: 10.5px;">
                        <tr><td class="meta-label" style="font-size: 11.5px;">MAL INVOICE</td><td>: <b style="font-size: 11.5px;">${h.mal_invoice || ''}</b></td></tr>
                        <tr><td class="meta-label" style="font-size: 11.5px;">INVOICE NO.</td><td>: <b style="font-size: 11.5px;">${h.invoice_no}</b></td></tr>
                        <tr><td class="meta-label">PRINT DATE</td><td>: ${h.print_date}</td></tr>
                        <tr><td class="meta-label">PAGE NO.</td><td>: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;${p + 1}</td></tr>
                        ${(h.show_standard == 1) ? `<tr><td class="meta-label">STANDARD</td><td>: ${h.standard_name}</td></tr>` : ''}
                    </table>
                </div>

                <table class="mc-table">
                    <thead>
                        <tr>
                            <th rowspan="2">ITEM</th>
                            <th rowspan="2">PRODUCT NO.<br>REFERENCE<br>COIL NO.</th>
                            <th rowspan="2">CUSTOMER<br>PART NO.</th>
                            <th rowspan="2">P.O. NO.<br>FROM<br>MAB</th>
                            <th rowspan="2">ALLOY</th>
                            <th rowspan="2">TEMPER</th>
                            <th colspan="3">DIMENSION ( ${dimUom} )</th>
                            <th rowspan="2">SPEC.</th>
                            <th colspan="9">CHEMICAL COMPOSITION ( WEIGHT % )</th>
                            <th colspan="3">MECHANICAL PROPERTIES</th>
                            <th rowspan="2">APPEARANCE<br>DIMENSION</th>
                        </tr>
                        <tr>
                            <th>THICKNESS</th><th>WIDTH</th><th>LENGTH</th>
                            <th>Al</th><th>Fe</th><th>Si</th><th>Mn</th><th>Mg</th><th>Cr</th><th>Cu</th><th>Zn</th><th>Ti</th>
                            <th>UTS<br>${unitLabel}</th><th>YIELD<br>STRENGTH<br>${unitLabel}</th><th>ELONG<br>%</th>
                        </tr>
                    </thead>
                    ${bodyHtml}
                    <tfoot>
                        <tr class="table-cert-row-unified">
                            <td colspan="${totalCols}">
                                WE HAVE CERTIFY THAT MATERIAL DESCRIBED HERE IN HAS BEEN MANUFACTURED AND TESTED WITH SATISFACTORY RESULTS IN ACCORDANCE WITH THE REQUIREMENT OF THE ABOVE MATERIAL SPECIFICATION
                            </td>
                        </tr>
                        <tr class="table-sign-row-unified">
                            <td colspan="${totalCols}">
                                <table class="sign-table-3col">
                                    <tr>
                                        <td class="s3-label">ISSUED BY</td>
                                        <td class="s3-line"><div class="sign-underline"></div></td>
                                        <td class="s3-label" style="padding-left: 6px;">DATE :</td>
                                        <td class="s3-date"><div class="sign-underline"></div></td>
                                        <td class="s3-gap"></td>
                                        <td class="s3-label">APPROVED BY</td>
                                        <td class="s3-line"><div class="sign-underline"></div></td>
                                        <td class="s3-label" style="padding-left: 6px;">DATE :</td>
                                        <td class="s3-date"><div class="sign-underline"></div></td>
                                        <td class="s3-gap"></td>
                                        <td class="s3-label" style="line-height: 1.1; text-align: center;">AUTHORIZED<br>REPRESENTATIVE</td>
                                        <td class="s3-line"><div class="sign-underline"></div></td>
                                        <td class="s3-label" style="padding-left: 6px;">DATE :</td>
                                        <td class="s3-date"><div class="sign-underline"></div></td>
                                    </tr>
                                    <tr>
                                        <td></td>
                                        <td class="sign-role-text">WISAL NARONGRIT<br>TECHNICAL ENGINEER (LABORATORY)</td>
                                        <td colspan="4"></td>
                                        <td class="sign-role-text">KITTICHAI KRAICHIT<br>LABORATORY MANAGER</td>
                                        <td colspan="4"></td>
                                        <td class="sign-role-text">Mr.OFMAN<br>PLANT DIRECTOR</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        `;
    }

    return pagesHtml;
}