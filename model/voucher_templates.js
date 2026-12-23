function fmtMoney(val, useParenIfNegative = false) {
    const num = Number(val || 0);
    const absStr = Math.abs(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (num < 0 && useParenIfNegative) return `(${absStr})`;
    if (num < 0) return `-${absStr}`;
    return absStr;
}

function escapeHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderTaxDigits(taxId) {
    const clean = String(taxId || '').replace(/[^0-9]/g, '').padEnd(13, ' ');
    const d = clean.split('');
    const box = (ch) => `<span class="wht-digit">${ch === ' ' ? '&nbsp;' : ch}</span>`;
    return `
        <span class="wht-tax-boxes">
            ${box(d[0])}<span class="wht-dash">-</span>
            ${box(d[1])}${box(d[2])}${box(d[3])}${box(d[4])}<span class="wht-dash">-</span>
            ${box(d[5])}${box(d[6])}${box(d[7])}${box(d[8])}${box(d[9])}<span class="wht-dash">-</span>
            ${box(d[10])}${box(d[11])}<span class="wht-dash">-</span>
            ${box(d[12])}
        </span>
    `;
}

// =========================================================================
// PMNTFORM1 : PAYMENT VOUCHER (PV)
// =========================================================================
function renderPaymentVoucher(data) {
    const h = data.header;
    const cb = data.cash_bank || {};
    const items = data.voucher_items || [];

    const rowsHtml = items.map(item => {
        const isWhtOrCredit = item.debit_credit === 'C';
        let accDesc = escapeHtml(item.account_name);
        if (item.excludevat_amount > 0 && item.tax_percent > 0) {
            accDesc += ` (${fmtMoney(item.excludevat_amount)} x ${fmtMoney(item.tax_percent)})`;
        }
        const amtStr = isWhtOrCredit ? `(${fmtMoney(Math.abs(item.amount))})` : fmtMoney(item.amount);
        return `
            <tr>
                <td>${escapeHtml(item.invoice_no)}</td>
                <td style="text-align:center;">${escapeHtml(item.account_code)}</td>
                <td style="text-align:center;">${escapeHtml(item.cost_center)}</td>
                <td>${accDesc}</td>
                <td style="text-align:right;">${amtStr}</td>
            </tr>
        `;
    }).join('');

    return `
        <div class="a4-portrait-sheet">
            <div class="vch-doc">
                <div class="vch-company">MEYER ALUMINIUM (THAILAND) CO., LTD.</div>
                <div class="vch-title">PAYMENT VOUCHER</div>

                <div class="vch-meta-wrap">
                    <table class="vch-meta-table">
                        <tr>
                            <td style="font-weight:700;">NO.</td>
                            <td>: ${escapeHtml(h.journal_no)}</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;">DATE</td>
                            <td>: ${escapeHtml(h.transaction_date)}</td>
                        </tr>
                    </table>
                </div>

                <table class="vch-table">
                    <tr>
                        <td colspan="3" style="width:28%;">DEPARTMENT : ${escapeHtml(h.department)}</td>
                        <td colspan="2" rowspan="2" style="width:72%;">
                            <div><b>PAY TO</b> &nbsp;&nbsp;&nbsp;&nbsp;: ${escapeHtml(h.en_company)}</div>
                            <div><b>AMOUNT</b> &nbsp;: ${fmtMoney(cb.net_amount)}</div>
                            <div style="margin-top:2px;">${escapeHtml(cb.str_amount1)} ${escapeHtml(cb.str_amount2)}</div>
                            <div style="display:flex; justify-content:space-between; margin-top:6px;">
                                <span><b>CHEQUE NO.</b> : ${escapeHtml(h.cheque_no)}</span>
                                <span><b>DUE DATE</b> : ${escapeHtml(h.due_date)}</span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3">CASH FLOW TYPE : ${escapeHtml(h.cash_flow)}</td>
                    </tr>
                    <tr>
                        <th style="width:16%;">INVOICE# OR<br>REFERENCE</th>
                        <th style="width:11%;">ACCOUNT<br>CODE</th>
                        <th style="width:9%;">COST<br>CENTER</th>
                        <th style="width:48%;">ACCOUNT NAME</th>
                        <th style="width:16%;">AMOUNT</th>
                    </tr>
                    ${rowsHtml}
                    <tr>
                        <td colspan="2"><b>NET PAY (CR.BANK A/C)</b></td>
                        <td style="text-align:center;">${escapeHtml(cb.code)}</td>
                        <td>${escapeHtml(cb.name)}</td>
                        <td style="text-align:right; font-weight:700;">${fmtMoney(cb.net_amount)}</td>
                    </tr>
                    <tr>
                        <td colspan="5" style="height:56px;">
                            <b>PAYMENT FOR :</b> ${escapeHtml(h.remark)}
                        </td>
                    </tr>
                </table>

                <table class="vch-sign-table">
                    <tr>
                        <td style="width:20%;">PREPARED BY</td>
                        <td style="width:20%;">CHECKED BY</td>
                        <td style="width:20%;">APPROVED BY</td>
                        <td style="width:20%;">PAID BY</td>
                        <td style="width:20%;">RECEIVED BY</td>
                    </tr>
                    <tr>
                        <td class="vch-sign-space"></td>
                        <td class="vch-sign-space"></td>
                        <td class="vch-sign-space"></td>
                        <td class="vch-sign-space"></td>
                        <td class="vch-sign-space"></td>
                    </tr>
                </table>
            </div>
        </div>
    `;
}

// =========================================================================
// PMNTFORM3 : JOURNAL VOUCHER (JV)
// =========================================================================
function renderJournalVoucher(data) {
    const h = data.header;
    const items = data.voucher_items || [];
    let totalDr = 0;
    let totalCr = 0;

    const rowsHtml = items.map(item => {
        totalDr += Number(item.debit_amount || 0);
        totalCr += Number(item.credit_amount || 0);
        let accDesc = escapeHtml(item.account_name);
        if (item.excludevat_amount > 0 && item.tax_percent > 0) {
            accDesc += ` (${fmtMoney(item.excludevat_amount)} x ${fmtMoney(item.tax_percent)})`;
        }
        return `
            <tr>
                <td style="text-align:center;">${escapeHtml(item.account_code)}</td>
                <td style="text-align:center;">${escapeHtml(h.cash_flow)}</td>
                <td>${accDesc}</td>
                <td style="text-align:right;">${item.debit_amount > 0 ? fmtMoney(item.debit_amount) : ''}</td>
                <td style="text-align:right;">${item.credit_amount > 0 ? fmtMoney(item.credit_amount) : ''}</td>
            </tr>
        `;
    }).join('');

    return `
        <div class="a4-portrait-sheet">
            <div class="vch-doc">
                <div class="vch-company">MEYER ALUMINIUM (THAILAND) CO., LTD.</div>
                <div class="vch-title">JOURNAL VOUCHER</div>

                <div class="vch-meta-wrap">
                    <table class="vch-meta-table">
                        <tr>
                            <td style="font-weight:700;">NO.</td>
                            <td>: ${escapeHtml(h.journal_no)}</td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;">DATE</td>
                            <td>: ${escapeHtml(h.transaction_date)}</td>
                        </tr>
                    </table>
                </div>

                <table class="vch-table">
                    <tr>
                        <th style="width:12%;">ACCOUNT<br>CODE</th>
                        <th style="width:10%;">COST<br>GROUP</th>
                        <th style="width:50%;">ACCOUNT NAME</th>
                        <th style="width:14%;">DEBIT</th>
                        <th style="width:14%;">CREDIT</th>
                    </tr>
                    ${rowsHtml}
                    <tr>
                        <td colspan="3" style="text-align:right; font-weight:700;">TOTAL DEBIT/CREDIT</td>
                        <td style="text-align:right; font-weight:700;">${fmtMoney(totalDr)}</td>
                        <td style="text-align:right; font-weight:700;">${fmtMoney(totalCr)}</td>
                    </tr>
                    <tr>
                        <td colspan="5" style="height:56px;">
                            <b>REMARK :</b> ${escapeHtml(h.remark)}
                        </td>
                    </tr>
                </table>

                <table class="vch-sign-table">
                    <tr>
                        <td style="width:33.33%;">PREPARED BY</td>
                        <td style="width:33.33%;">CHECKED BY</td>
                        <td style="width:33.34%;">APPROVED BY</td>
                    </tr>
                    <tr>
                        <td class="vch-sign-space"></td>
                        <td class="vch-sign-space"></td>
                        <td class="vch-sign-space"></td>
                    </tr>
                </table>
            </div>
        </div>
    `;
}

// =========================================================================
// PMNTFORM2 : หนังสือรับรองการหักภาษี ณ ที่จ่าย (50 ทวิ)
// =========================================================================
function renderWHTPage(data, copyLabel) {
    const w = data.wht;
    const h = data.header;
    const items = w.items || [];

    const checkCat = (code) => (String(w.tax_category) === String(code)) ? 'X' : '&nbsp;';
    const checkPay = (code) => (Number(w.pay_condition) === Number(code)) ? 'X' : '&nbsp;';

    const activeItems = items.filter(it => it.label || it.base > 0 || it.tax > 0);
    const labelLines = activeItems.map(it => `<div>&nbsp;&nbsp;&nbsp;&nbsp;<u>${escapeHtml(it.label)}</u></div>`).join('');
    const dateLines  = activeItems.map(it => `<div>${escapeHtml(it.date)}</div>`).join('');
    const baseLines  = activeItems.map(it => `<div>${fmtMoney(it.base)}</div>`).join('');
    const taxLines   = activeItems.map(it => `<div>${fmtMoney(it.tax)}</div>`).join('');

    return `
        <div class="a4-portrait-sheet">
            <div class="wht-doc">
                <div class="wht-top-note">${escapeHtml(copyLabel)}</div>

                <div class="wht-header-row">
                    <div class="wht-title">หนังสือรับรองการหักภาษี ณ ที่จ่าย <small>ตามมาตรา 50 ทวิ แห่งประมวลรัษฎากร</small></div>
                    <div class="wht-no">เลขที่ &nbsp;${escapeHtml(w.tax_deduct_no)}</div>
                </div>

                <!-- ผู้มีหน้าที่หักภาษี ณ ที่จ่าย (Meyer Aluminium) -->
                <div class="wht-box">
                    <div class="wht-row">
                        <div><b>ผู้มีหน้าที่หักภาษี ณ ที่จ่าย :-</b></div>
                        <div>เลขที่ประจำตัวผู้เสียภาษีอากร (13หลัก) &nbsp;${renderTaxDigits('0205540005684')}</div>
                    </div>
                    <div class="wht-row">
                        <div>ชื่อ &nbsp;&nbsp;<u>บริษัท ไมย์เออร์ อลูมิเนียม (ประเทศไทย) จำกัด</u><br><small style="margin-left:22px;"><i>(ให้ระบุว่าเป็น บุคคล นิติบุคคล บริษัท สมาคม หรือคณะบุคคล)</i></small></div>
                        <div>เลขที่ประจำตัวผู้เสียภาษีอากร &nbsp;${renderTaxDigits('')}</div>
                    </div>
                    <div>ที่อยู่ &nbsp;<u>38/32 หมู่ 5 ต.ทุ่งสุขลา อ.ศรีราชา จ.ชลบุรี 20230</u><br><small style="margin-left:24px;"><i>(ให้ระบุ ชื่ออาคาร / หมู่บ้าน ห้องเลขที่ ชั้นที่ เลขที่ ตรอก / ซอย ถนน ตำบล / แขวง อำเภอ / เขต จังหวัด )</i></small></div>
                </div>

                <!-- ผู้ถูกหักภาษี ณ ที่จ่าย (Vendor) -->
                <div class="wht-box">
                    <div class="wht-row">
                        <div><b>ผู้ถูกหักภาษี ณ ที่จ่าย :-</b></div>
                        <div>เลขที่ประจำตัวผู้เสียภาษีอากร (13หลัก) &nbsp;${renderTaxDigits(w.tax_registration)}</div>
                    </div>
                    <div class="wht-row">
                        <div>ชื่อ &nbsp;&nbsp;<u>${escapeHtml(w.th_company)}</u><br><small style="margin-left:22px;"><i>(ให้ระบุว่าเป็น บุคคล นิติบุคคล บริษัท สมาคม หรือคณะบุคคล)</i></small></div>
                        <div>เลขที่ประจำตัวผู้เสียภาษีอากร &nbsp;${renderTaxDigits('')}</div>
                    </div>
                    <div>ที่อยู่ &nbsp;<u>${escapeHtml(w.th_address)}</u><br><small style="margin-left:24px;"><i>(ให้ระบุ ชื่ออาคาร / หมู่บ้าน ห้องเลขที่ ชั้นที่ เลขที่ ตรอก / ซอย ถนน ตำบล / แขวง อำเภอ / เขต จังหวัด )</i></small></div>
                </div>

                <!-- ประเภทแบบ ภ.ง.ด. -->
                <div class="wht-box" style="display:flex; gap:12px; align-items:center;">
                    <div style="width:28%; font-size:9.5px;">
                        ลำดับที่ <span class="wht-dotted" style="min-width:46px;">&nbsp;</span> ในแบบ<br>
                        <small><i>(ให้สามารถอ้างอิงหรือสอบยันกันได้ระหว่างลำดับที่ตามหนังสือรับรองฯ กับแบบยื่นรายการภาษีหักที่จ่าย)</i></small>
                    </div>
                    <div style="width:72%; display:grid; grid-template-columns: repeat(4, 1fr); row-gap:5px; font-size:10.5px;">
                        <div><span class="wht-chk">${checkCat('01')}</span>(1) ภ.ง.ด. 1ก</div>
                        <div><span class="wht-chk">${checkCat('02')}</span>(2) ภ.ง.ด. 1ก พิเศษ</div>
                        <div><span class="wht-chk">${checkCat('03')}</span>(3) ภ.ง.ด. 2</div>
                        <div><span class="wht-chk">${checkCat('04')}</span>(4) ภ.ง.ด. 3</div>
                        <div><span class="wht-chk">${checkCat('05')}</span>(5) ภ.ง.ด. 2ก</div>
                        <div><span class="wht-chk">${checkCat('06')}</span>(6) ภ.ง.ด. 3ก</div>
                        <div><span class="wht-chk">${checkCat('07') === 'X' || String(w.tax_category) === '53' ? 'X' : '&nbsp;'}</span>(7) ภ.ง.ด. 53</div>
                        <div></div>
                    </div>
                </div>

                <!-- ตารางประเภทเงินได้พึงประเมินที่จ่าย -->
                <table class="wht-income-table">
                    <thead>
                        <tr>
                            <th style="width:62%;">ประเภทเงินได้พึงประเมินที่จ่าย</th>
                            <th style="width:14%;">วัน เดือน หรือ<br>ปีภาษี ที่จ่าย</th>
                            <th style="width:13%;">จำนวนเงินที่จ่าย</th>
                            <th style="width:11%;">ภาษีที่หัก<br>และนำส่งไว้</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="line-height:1.68; padding-bottom:10px;">
                                1. เงินเดือน ค่าจ้าง เบี้ยเลี้ยง โบนัส ฯลฯ ตามมาตรา 40 (1)<br>
                                2. ค่าธรรมเนียม ค่านายหน้า ฯลฯ ตามมาตรา 40 (2)<br>
                                3. ค่าแห่งลิขสิทธิ์ ฯลฯ ตามมาตรา 40 (3)<br>
                                4. (ก) ค่าดอกเบี้ย ฯลฯ ตามมาตรา 40 (4) (ก)<br>
                                &nbsp;&nbsp;&nbsp;(ข) เงินปันผล เงินส่วนแบ่งกำไร ฯลฯ ตามมาตรา 40 (4) (ข)<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;(1) กรณีผู้ได้รับเงินปันผลได้รับเครดิตภาษี โดยจ่ายจากกำไรสุทธิของกิจการที่ต้องเสีย<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ภาษีเงินได้นิติบุคคลในอัตราดังนี้<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(1.1) อัตราร้อยละ 30 ของกำไรสุทธิ<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(1.2) อัตราร้อยละ 25 ของกำไรสุทธิ<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(1.3) อัตราร้อยละ 20 ของกำไรสุทธิ<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(1.4) อัตราอื่นๆ ระบุ..........................................ของกำไรสุทธิ<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;(2) กรณีผู้ได้รับเงินปันผลไม่ได้รับเครดิตภาษี เนื่องจากจ่ายจาก<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(2.1) กำไรสุทธิของกิจการที่ได้รับยกเว้นภาษีเงินได้นิติบุคคล<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(2.2) เงินปันผลหรือเงินส่วนแบ่งของกำไรที่ได้รับยกเว้นไม่ต้องนำมารวมคำนวณเป็น<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;รายได้เพื่อเสียภาษีเงินได้นิติบุคคล<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(2.3) กำไรสุทธิส่วนที่ได้หักผลขาดทุนสุทธิยกมาไม่เกิน 5 ปี ก่อนรอบระยะเวลาบัญชีปีปัจจุบัน<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(2.4) กำไรที่รับรู้ทางบัญชีโดยวิธีส่วนได้เสีย (equity method)<br>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(2.5) อื่นๆ (ระบุ) ................................................<br>
                                5. การจ่ายเงินได้ที่ต้องหักภาษี ณ ที่จ่าย ตามคำสั่งกรมสรรพากรที่ออกตาม มาตรา 3 เตรส<br>
                                &nbsp;&nbsp;&nbsp;เช่น รางวัล ส่วนลดหรือประโยชน์ใดๆ เนื่องจากการส่งเสริมการขาย รางวัลในการประกวด<br>
                                &nbsp;&nbsp;&nbsp;การแข่งขัน การชิงโชค ค่าแสดงของนักแสดงสาธารณะ ฯลฯ ระบุ<br>
                                ${labelLines}
                                6. อื่นๆ
                            </td>
                            <td style="text-align:center; vertical-align:bottom; padding-bottom:24px;">${dateLines}</td>
                            <td style="text-align:right; vertical-align:bottom; padding-bottom:24px;">${baseLines}</td>
                            <td style="text-align:right; vertical-align:bottom; padding-bottom:24px;">${taxLines}</td>
                        </tr>
                        <tr style="font-weight:700;">
                            <td colspan="2" style="text-align:right; padding:6px;">รวมเงินที่จ่ายและภาษีที่หักนำส่ง</td>
                            <td style="text-align:right; padding:6px;">${fmtMoney(w.total_exclude_vat)}</td>
                            <td style="text-align:right; padding:6px;">${fmtMoney(w.total_tax_amount)}</td>
                        </tr>
                        <tr>
                            <td colspan="4" style="padding:6px 8px;">
                                <b>รวมเงินภาษีที่หักนำส่ง (ตัวอักษร)</b> &nbsp;&nbsp;<u>${escapeHtml(w.total_tax_thai_text)}</u>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="wht-box" style="margin-top:6px; font-size:10px;">
                    เงินที่จ่ายเข้า กบข./กสจ./กองทุนสงเคราะห์ครูเอกชน ................. บาท &nbsp; กองทุนประกันสังคม ................. บาท &nbsp; กองทุนสำรองเลี้ยงชีพ ................. บาท
                </div>

                <div class="wht-box" style="display:flex; justify-content:space-between; align-items:center; font-size:10.5px;">
                    <b>ผู้จ่ายเงิน</b>
                    <div><span class="wht-chk">${checkPay(1)}</span>(1) หักภาษี ณ ที่จ่าย</div>
                    <div><span class="wht-chk">${checkPay(2)}</span>(2) ออกให้ตลอดไป</div>
                    <div><span class="wht-chk">${checkPay(3)}</span>(3) ออกให้ครั้งเดียว</div>
                    <div><span class="wht-chk">${checkPay(4)}</span>(4) อื่นๆ ให้ระบุ <span class="wht-dotted" style="min-width:60px;">&nbsp;</span></div>
                </div>

                <div class="wht-footer-grid">
                    <div class="wht-footer-left">
                        <b>คำเตือน</b> ผู้มีหน้าที่ออกหนังสือรับรองการหักภาษี ณ ที่จ่าย ฝ่าฝืนไม่ปฏิบัติตามมาตรา 50 ทวิ แห่งประมวลรัษฎากร ต้องรับโทษทางอาญาตามมาตรา 35 แห่งประมวลรัษฎากร
                    </div>
                    <div class="wht-footer-right">
                        <div style="text-align:center;">ขอรับรองว่า ข้อความและตัวเลขดังกล่าวข้างต้นถูกต้องตรงกับความจริงทุกประการ</div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-top:12px;">
                            <div style="flex:1; text-align:center;">
                                (ลงชื่อ) <span class="wht-dotted" style="min-width:150px;">&nbsp;</span> ผู้จ่ายเงิน<br>
                                <div style="margin-top:4px;"><u>${escapeHtml(h.issue_date)}</u></div>
                                <div style="font-size:9.5px;">วัน เดือน ปี ที่ออกหนังสือรับรอง</div>
                            </div>
                            <div class="wht-stamp">ประทับตรา<br>นิติบุคคล<br>(ถ้ามี)</div>
                        </div>
                    </div>
                </div>

                <div class="wht-remark-bottom">
                    หมายเหตุ เลขประจำตัวผู้เสียภาษีอากร (13 หลัก)* หมายถึง &nbsp;
                    1. กรณีบุคคลธรรมดาไทย ให้ใช้เลขประจำตัวประชาชนของกรมการปกครอง<br>
                    <span style="margin-left:220px;">2. กรณีนิติบุคคล ให้ใช้เลขทะเบียนนิติบุคคลของกรมพัฒนาธุรกิจการค้า</span><br>
                    <span style="margin-left:220px;">3. กรณีอื่นๆ นอกเหนือจาก 1. และ 2. ให้ใช้เลขประจำตัวผู้เสียภาษีอากร (13 หลัก) ของกรมสรรพากร</span>
                </div>
            </div>
        </div>
    `;
}

// =========================================================================
// MAIN RENDERER : ต่อ Voucher + 50 ทวิ ลงใน Preview เดียว
// =========================================================================
function renderVoucherPages(data, options = { showWHT: true, allCopies: true }) {
    let html = '';

    if (data.header.journal_type === 'PV') {
        html += renderPaymentVoucher(data);
    } else {
        html += renderJournalVoucher(data);
    }

    if (options.showWHT && data.wht) {
        const copies = options.allCopies
            ? [
                'ฉบับที่ 1 (สำหรับผู้ถูกหักภาษี ณ ที่จ่าย ใช้แนบพร้อมกับแบบแสดงรายการภาษี)',
                'ฉบับที่ 2 (สำหรับผู้ถูกหักภาษี ณ ที่จ่าย เก็บไว้เป็นหลักฐาน)',
                'ฉบับที่ 3 (สำเนา)',
                'ฉบับที่ 4 (สำเนา)'
              ]
            : ['ฉบับที่ 1 (สำหรับผู้ถูกหักภาษี ณ ที่จ่าย ใช้แนบพร้อมกับแบบแสดงรายการภาษี)'];

        copies.forEach(label => {
            html += renderWHTPage(data, label);
        });
    }

    return html;
}