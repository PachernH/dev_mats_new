// ฟังก์ชันช่วยจัดรูปแบบตัวเลข (ถ้าเป็น 0 หรือ null ให้แสดงตามเงื่อนไข)
function fmt(val, dec = 2, hideZero = false) {
    if (val === null || val === undefined || val === '') return '';
    const num = parseFloat(val);
    if (isNaN(num)) return val;
    if (hideZero && num === 0) return '';
    return num.toFixed(dec);
}

// สร้างส่วนหัวและท้ายที่ใช้ร่วมกัน
function renderCommonHeader(h, showFactoryAddress = false, showStandardRight = false) {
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
                <tr><td class="meta-label">PAGE NO.</td><td>: Page 1 of 1</td></tr>
                ${(showStandardRight && h.show_standard == 1) ? `<tr><td class="meta-label">STANDARD</td><td>: ${h.standard_name}</td></tr>` : ''}
            </table>
        </div>
        <div class="customer-box">
            <div><b>ISSUE TO COMPANY :</b> ${h.issue_company}</div>
            <div style="padding-left: 48px;"><b>ADDRESS :</b> ${h.issue_address}</div>
        </div>
    `;
}

function renderCommonFooter(h, isTechnicalManager = false) {
    let remarksHtml = '';
    if (h.auto_remark) remarksHtml += `<div>${h.auto_remark}</div>`;
    if (h.mc_remarks && h.mc_remarks.length > 0) {
        h.mc_remarks.forEach(r => { remarksHtml += `<div>${r}</div>`; });
    }
    return `
        <div class="cert-footer">
            ${remarksHtml ? `<div class="cert-remarks">${remarksHtml}</div>` : ''}
            <div class="cert-statement">
                WE HAVE CERTIFY THAT MATERIAL DESCRIBED HERE IN HAS BEEN MANUFACTURED AND TESTED WITH SATISFACTORY RESULTS IN ACCORDANCE WITH THE REQUIREMENT OF THE ABOVE MATERIAL SPECIFICATION
            </div>
            <div class="sign-grid">
                <div class="sign-box">
                    <div class="sign-line"><span>ISSUED BY : ___________________________</span><span>DATE : _______________</span></div>
                </div>
                <div class="sign-box">
                    <div class="sign-line"><span>APPROVED BY : _________________________</span><span>DATE : _______________</span></div>
                    ${isTechnicalManager ? `<div class="sign-title">TECHNICAL MANAGER</div>` : ''}
                </div>
            </div>
        </div>
    `;
}

// =========================================================================
// TEMPLATE 1: MCTFFORM1 / PPMCFORM1 (1 รายการ = 1 บรรทัด)
// =========================================================================
function renderTemplateForm1(data) {
    const h = data.header;
    let rowsHtml = data.items.map(item => `
        <tr>
            <td>${item.rec_no}</td>
            <td>${item.product_no}</td>
            <td>${item.ref_coil_no}</td>
            <td>${item.customer_part}</td>
            <td>${item.po_no}</td>
            <td>${item.primary_smelt}</td>
            <td>${item.country_melt}</td>
            <td>${item.alloy} ${item.caster}</td>
            <td>${item.temper}</td>
            <td>${fmt(item.dimension.thickness, 3)}</td>
            <td>${fmt(item.dimension.min_thickness, 3, true)}</td>
            <td>${fmt(item.dimension.max_thickness, 3, true)}</td>
            <td>${fmt(item.dimension.avg_thickness, 3, true)}</td>
            <td>${fmt(item.dimension.std_thickness, 3, true)}</td>
            <td>${fmt(item.dimension.width, 2)}</td>
            <td>${fmt(item.dimension.actual_width, 2)}</td>
            <td>${fmt(item.dimension.length, 2)}</td>
            <td>${fmt(item.chemical.actual.FE, 4)}</td>
            <td>${fmt(item.chemical.actual.SI, 4)}</td>
            <td>${fmt(item.chemical.actual.MN, 4)}</td>
            <td>${fmt(item.chemical.actual.MG, 4)}</td>
            <td>${fmt(item.chemical.actual.CU, 4)}</td>
            <td>${fmt(item.chemical.actual.TI, 4)}</td>
            <td>${fmt(item.mechanical.uts_ksi, 2)}</td>
            <td>${fmt(item.mechanical.elong, 2)}</td>
            <td>${fmt(item.mechanical.earing, 2)}</td>
            <td>${fmt(item.scd_force.os, 2)}</td>
            <td>${fmt(item.scd_force.ds, 2)}</td>
            <td>${item.medium_flow.upper}</td>
            <td>${item.medium_flow.lower}</td>
        </tr>
    `).join('');

    return `
        ${renderCommonHeader(h, false, false)}
        <table class="mc-table">
            <thead>
                <tr>
                    <th rowspan="2">ITEM</th>
                    <th rowspan="2">PRODUCT NO.</th>
                    <th rowspan="2">REFERENCE<br>COIL NO.</th>
                    <th rowspan="2">CUSTOMER<br>PART NO.</th>
                    <th rowspan="2">P.O. NO.</th>
                    <th rowspan="2">PRIMARY<br>SMELT</th>
                    <th rowspan="2">COUNTRY<br>MELT</th>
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
                    <th>UTS<br>(KSI)</th><th>ELONG<br>%</th><th>EARING<br>(%)</th>
                    <th>OPS.<br>TON</th><th>DRS.<br>TON</th>
                    <th>UPPER</th><th>LOWER</th>
                </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
        </table>
        ${renderCommonFooter(h, true)}
    `;
}

// =========================================================================
// TEMPLATE 2: MCTFFORM2 & MCTFFORM21 (1 รายการ = 3 บรรทัด MAX/MIN/ACTUAL)
// =========================================================================
function renderTemplateForm2(data, includePb = false) {
    const h = data.header;
    const elems = includePb
        ? ['AL', 'FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'PB', 'TI']
        : ['AL', 'FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'TI'];

    let bodyHtml = data.items.map(item => {
        const maxCells = elems.map(el => `<td>${fmt(item.chemical.max[el], 4, true)}</td>`).join('');
        const minCells = elems.map(el => `<td>${fmt(item.chemical.min[el], 4, true)}</td>`).join('');
        const actCells = elems.map(el => `<td>${fmt(item.chemical.actual[el], 4)}</td>`).join('');

        return `
        <tbody class="item-group">
            <tr>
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
                <td>${fmt(item.mechanical.stnd_max_uts_mpa, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_max_ys_mpa, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_max_elong, 2, true)}</td>
                <td>${item.result.appearance}</td>
            </tr>
            <tr>
                <td><b>MIN.</b></td>
                ${minCells}
                <td>${fmt(item.mechanical.stnd_min_uts_mpa, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_min_ys_mpa, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_min_elong, 2, true)}</td>
                <td></td>
            </tr>
            <tr>
                <td><b>ACTUAL</b></td>
                ${actCells}
                <td>${fmt(item.mechanical.uts_mpa, 2)}</td>
                <td>${fmt(item.mechanical.ys_mpa, 2)}</td>
                <td>${fmt(item.mechanical.elong, 2)}</td>
                <td>${item.result.dimension}</td>
            </tr>
        </tbody>`;
    }).join('');

    return `
        ${renderCommonHeader(h, true, false)}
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
                    <th>UTS<br>(MPa)</th><th>YIELD<br>STRENGTH<br>(MPa)</th><th>ELONG<br>%</th>
                </tr>
            </thead>
            ${bodyHtml}
        </table>
        ${renderCommonFooter(h, true)}
    `;
}

// =========================================================================
// TEMPLATE 3: MCTFFORM3 (1 รายการ = 4 บรรทัด ธาตุรอง 2 ชั้น)
// =========================================================================
function renderTemplateForm3(data) {
    const h = data.header;
    let bodyHtml = data.items.map(item => `
        <tbody class="item-group">
            <tr>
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
            <tr>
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
                <td rowspan="2">${fmt(item.mechanical.uts_mpa, 2)}</td>
                <td rowspan="2">${fmt(item.mechanical.ys_mpa, 2)}</td>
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
        </tbody>
    `).join('');

    return `
        ${renderCommonHeader(h, false, true)}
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
                    <th>UTS<br>(MPa)</th><th>YIELD<br>STRENGTH<br>(MPa)</th><th>ELONG<br>%</th>
                </tr>
            </thead>
            ${bodyHtml}
        </table>
        ${renderCommonFooter(h, true)}
    `;
}

// =========================================================================
// TEMPLATE 4: MCTFFORM4 / 4-1 / 4A / 4A-1 (ASTM B209)
// =========================================================================
function renderTemplateForm4(data, useKSI = false, showOriginRow = false) {
    const h = data.header;
    const unitLabel = useKSI ? '(KSI)' : '(MPa)';

    let bodyHtml = data.items.map(item => {
        const utsVal = useKSI ? fmt(item.mechanical.uts_ksi, 2) : fmt(item.mechanical.uts_mpa, 2);
        const ysVal  = useKSI ? fmt(item.mechanical.ys_ksi, 2)  : fmt(item.mechanical.ys_mpa, 2);

        let html = `
            <tr>
                <td>${item.rec_no}</td>
                <td>${item.product_no}</td>
                <td>${item.ref_coil_no}</td>
                <td>${item.customer_part}</td>
                <td>${item.batch_no}</td>
                <td>${item.po_no}</td>
                <td>${item.alloy}-${item.temper}</td>
                <td>${fmt(item.dimension.thickness, 3)}</td>
                <td>${fmt(item.dimension.width, 2)}</td>
                <td>${fmt(item.dimension.length, 2)}</td>
                <td>${fmt(item.chemical.actual.FE, 2)}</td>
                <td>${fmt(item.chemical.actual.SI, 2)}</td>
                <td>${fmt(item.chemical.actual.MN, 2)}</td>
                <td>${fmt(item.chemical.actual.MG, 2)}</td>
                <td>${fmt(item.chemical.actual.ZN, 2)}</td>
                <td>${fmt(item.chemical.actual.CR, 2)}</td>
                <td>${fmt(item.chemical.actual.CU, 2)}</td>
                <td>${fmt(item.chemical.actual.TI, 2)}</td>
                <td>&lt;0.05</td>
                <td>&lt;0.15</td>
                <td>${fmt(item.chemical.actual.AL, 2)}</td>
                <td>${item.astm.location1}</td>
                <td>${utsVal}</td>
                <td>${ysVal}</td>
                <td>${fmt(item.mechanical.elong, 2)}</td>
                <td>${item.astm.bend}</td>
                <td>${fmt(item.astm.i_unit, 2, true)}</td>
            </tr>
        `;
        if (showOriginRow) {
            html += `<tr class="origin-row"><td colspan="27">${item.origin_remark}</td></tr>`;
        }
        return html;
    }).join('');

    return `
        <div class="cert-header">
            <div>
                <div class="cert-company">${h.company_name}</div>
                <div class="cert-title">${h.form_title}</div>
                <div class="cert-sub-address">38/32 MOO5 LEAM CHABANG INDUSTRIAL ESTATE SRIRACHA, CHONBURI 20230<br>COUNTRY OF ORIGIN - THAILAND</div>
            </div>
            <table class="cert-meta-table">
                <tr><td class="meta-label">INVOICE NO.</td><td>: <b>${h.invoice_no}</b></td></tr>
                <tr><td class="meta-label">PRINT DATE</td><td>: ${h.print_date}</td></tr>
                <tr><td class="meta-label">PAGE NO.</td><td>: Page 1 of 1</td></tr>
            </table>
        </div>
        <div class="customer-grid-2col">
            <div>
                <b>CUSTOMER NAME &amp; ADDRESS</b><br>
                ISSUE TO COMPANY : ${h.issue_company}<br>
                ADDRESS : ${h.issue_address}
            </div>
            <div>
                <b>MATERIAL &amp; SPECIFICATION</b><br>
                MATERIAL : ALUMINIUM CIRCLE AND SHEET<br>
                CERTIFIED TO ${h.standard_name || 'ASTM B209-14'}
            </div>
        </div>
        <table class="mc-table">
            <thead>
                <tr>
                    <th rowspan="2">ITEM</th>
                    <th rowspan="2">PRODUCT NO</th>
                    <th rowspan="2">REFERENCE<br>COIL NO</th>
                    <th rowspan="2">CUSTOMER<br>PART NO</th>
                    <th rowspan="2">INSPECTION<br>BATCH NO.</th>
                    <th rowspan="2">P.O. NO.</th>
                    <th rowspan="2">ALLOY<br>&amp;<br>TEMPER</th>
                    <th colspan="3">DIMENSION ( mm. )</th>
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
        <div class="cert-footer">
            <div class="cert-statement">
                WE HAVE CERTIFY THAT MATERIAL DESCRIBED HERE IN HAS BEEN MANUFACTURED AND TESTED WITH SATISFACTORY RESULTS IN ACCORDANCE WITH THE REQUIREMENT OF THE ABOVE MATERIAL SPECIFICATION
            </div>
            <div class="cert-remarks">
                REMARK : THE TEST RESULT SHOW ABOVE ARE OBTAINED FROM TESTS PERFORMED BY THE MEYER THAILAND'S IN-HOUSE LABORATORY<br>
                * THIS IS NOT ASTM B209
            </div>
            <div class="sign-grid">
                <div class="sign-box">
                    <div class="sign-line"><span>ISSUED BY : ___________________________</span><span>DATE : _______________</span></div>
                    <div class="sign-title">WISAL NARONGRIT<br>TECHNICAL ENGINEER (LABORATORY)</div>
                </div>
                <div class="sign-box">
                    <div class="sign-line"><span>APPROVED BY : _________________________</span><span>DATE : _______________</span></div>
                    <div class="sign-title">KITTICHAI KRAICHIT<br>LABORATORY MANAGER</div>
                </div>
            </div>
        </div>
    `;
}

// =========================================================================
// TEMPLATE 5: MCTFFORM5 (3 บรรทัด + KSI + SCD FORCE / MD FLOW)
// =========================================================================
function renderTemplateForm5(data) {
    const h = data.header;
    const elems = ['FE', 'SI', 'MN', 'MG', 'CR', 'CU', 'ZN', 'TI'];

    let bodyHtml = data.items.map(item => `
        <tbody class="item-group">
            <tr>
                <td rowspan="3">${item.rec_no}</td>
                <td rowspan="3">${item.product_no}<br>${item.ref_coil_no}</td>
                <td rowspan="3">${item.customer_part}<br>${item.po_no}</td>
                <td rowspan="3">${item.alloy}<br>${item.temper}</td>
                <td><b>MAX.</b></td>
                <td>${fmt(item.dimension.stnd_max_thk, 3, true)}</td>
                <td rowspan="3">${fmt(item.dimension.width, 2)}</td>
                <td rowspan="3">${fmt(item.dimension.length, 2, true)}</td>
                ${elems.map(el => `<td>${fmt(item.chemical.max[el], 4, true)}</td>`).join('')}
                <td>${fmt(item.mechanical.stnd_max_uts_ksi, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_max_ys_ksi, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_max_elong, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_max_earing, 2, true)}</td>
                <td>${fmt(item.scd_force.os, 2)}</td>
                <td>${item.medium_flow.upper}</td>
            </tr>
            <tr>
                <td><b>MIN.</b></td>
                <td>${fmt(item.dimension.stnd_min_thk, 3, true)}</td>
                ${elems.map(el => `<td>${fmt(item.chemical.min[el], 4, true)}</td>`).join('')}
                <td>${fmt(item.mechanical.stnd_min_uts_ksi, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_min_ys_ksi, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_min_elong, 2, true)}</td>
                <td>${fmt(item.mechanical.stnd_min_earing, 2, true)}</td>
                <td>${fmt(item.scd_force.ds, 2)}</td>
                <td>${item.medium_flow.lower}</td>
            </tr>
            <tr>
                <td><b>ACTUAL</b></td>
                <td>${fmt(item.dimension.thickness, 2)}</td>
                ${elems.map(el => `<td>${fmt(item.chemical.actual[el], 4)}</td>`).join('')}
                <td>${fmt(item.mechanical.uts_ksi, 2)}</td>
                <td>${fmt(item.mechanical.ys_ksi, 2)}</td>
                <td>${fmt(item.mechanical.elong, 2)}</td>
                <td>${fmt(item.mechanical.earing, 2)}</td>
                <td></td><td></td>
            </tr>
        </tbody>
    `).join('');

    return `
        ${renderCommonHeader(h, false, true)}
        <table class="mc-table">
            <thead>
                <tr>
                    <th rowspan="2">ITEM</th>
                    <th rowspan="2">PRODUCT NO.<br>REFERENCE COIL NO.</th>
                    <th rowspan="2">CUSTOMER PART NO.<br>P.O. NO.</th>
                    <th rowspan="2">ALLOY<br>TEMPER</th>
                    <th rowspan="2">SPEC.</th>
                    <th colspan="3">DIMENSION</th>
                    <th colspan="8">CHEMICAL COMPOSITION ( WT% )</th>
                    <th colspan="4">MECHANICAL PROPERTIES</th>
                    <th>SCD FORCE</th>
                    <th>MD.FLOW</th>
                </tr>
                <tr>
                    <th>THICKNESS<br>MAX. MIN.</th><th>WIDTH</th><th>LENGTH</th>
                    <th>FE</th><th>SI</th><th>MN</th><th>MG</th><th>CR</th><th>CU</th><th>ZN</th><th>TI</th>
                    <th>UTS<br>(KSI)</th><th>YIELD<br>STRENGTH</th><th>ELONG<br>%</th><th>EARING<br>(%)</th>
                    <th>OP. SIDE<br>DR. SIDE</th><th>UPPER<br>LOWER</th>
                </tr>
            </thead>
            ${bodyHtml}
        </table>
        ${renderCommonFooter(h, true)}
    `;
}