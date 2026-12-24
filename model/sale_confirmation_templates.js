function scFormatShortDate(dateStr) {
    if (!dateStr) return '';
    const clean = dateStr.split(' ')[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[1]}/${parts[2]}/${parts[0]}`;
}

function scFmtNum(val, decimals = 2) {
    const num = Number(val || 0);
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function scEsc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderSaleConfirmationPages(data) {
    const h = data.header;
    const items = data.items || [];

    const scDateText = scFormatShortDate(h.saleorder_date);
    const intendDateText = scFormatShortDate(h.intendship_date);
    const weightUom = items[0]?.uom_weight || 'kg.';

    // แบ่งหน้า A4 แนวตั้ง (ประมาณ 18 รายการต่อหน้า)
    const ROWS_PER_PAGE = 18;
    const pages = [];
    for (let i = 0; i < items.length; i += ROWS_PER_PAGE) {
        pages.push(items.slice(i, i + ROWS_PER_PAGE));
    }
    if (pages.length === 0) pages.push([]);

    const totalPages = pages.length;

    return pages.map((pageItems, pageIdx) => {
        const pageNo = pageIdx + 1;
        const isLastPage = pageNo === totalPages;
        const startItemNo = pageIdx * ROWS_PER_PAGE;

        let itemRowsHtml = '';
        pageItems.forEach((it, idx) => {
            const itemNo = startItemNo + idx + 1;
            itemRowsHtml += `
                <tr class="sc-data-row">
                    <td style="text-align:center;">${itemNo}</td>
                    <td>${scEsc(it.description)}</td>
                    <td style="text-align:right;">${scFmtNum(it.order_weight, 2)}</td>
                    <td style="text-align:right;">${scFmtNum(it.provisional_price, 2)}</td>
                    <td style="text-align:right;">${scFmtNum(it.amount, 2)}</td>
                </tr>
            `;
        });

        const summaryHtml = isLastPage ? `
            <tr class="sc-total-row">
                <td colspan="4">TOTAL</td>
                <td style="text-align:right;">${scFmtNum(h.total_amount, 2)}</td>
            </tr>
            <tr class="sc-charge-row">
                <td colspan="3">TRANSPORTATION CHARGE</td>
                <td style="text-align:right;">${scEsc(h.currency)}</td>
                <td style="text-align:right;">${scFmtNum(h.transportation, 2)}</td>
            </tr>
            <tr class="sc-charge-row">
                <td colspan="3">SUBTOTAL AMOUNT</td>
                <td style="text-align:right;">${scEsc(h.currency)}</td>
                <td style="text-align:right;">${scFmtNum(h.fob_total_amount, 2)}</td>
            </tr>
            <tr class="sc-charge-row">
                <td colspan="3">FREIGHT CHARGE</td>
                <td style="text-align:right;">${scEsc(h.currency)}</td>
                <td style="text-align:right;">${scFmtNum(h.oversea_freight, 2)}</td>
            </tr>
            <tr class="sc-charge-row">
                <td colspan="3">INSURANCE PREMIUM</td>
                <td style="text-align:right;">${scEsc(h.currency)}</td>
                <td style="text-align:right;">${scFmtNum(h.insurance, 2)}</td>
            </tr>
            <tr class="sc-charge-row">
                <td colspan="3">GRAND TOTAL AMOUNT</td>
                <td style="text-align:right;">${scEsc(h.currency)}</td>
                <td class="sc-grand-amount" style="text-align:right;">${scFmtNum(h.grand_total_amount, 2)}</td>
            </tr>
            <tr class="sc-words-row">
                <td colspan="5" style="text-align:center;">
                    ${scEsc(h.amount_in_words)}
                </td>
            </tr>
        ` : '';

        return `
            <div class="a4-portrait-sheet" style="page-break-after: ${isLastPage ? 'auto' : 'always'};">
                <div class="sc-doc">
                    <div class="sc-outer-box">
                        <!-- ส่วนหัว SALES CONFIRMATION และข้อมูลบริษัท (Hardcode) -->
                        <div class="sc-header-box">
                            <div class="sc-title">SALES CONFIRMATION</div>
                            <div class="sc-header-grid">
                                <div class="sc-company-info">
                                    <div class="sc-company-name">MEYER ALUMINIUM (THAILAND) CO.,LTD.</div>
                                    <div>38/32 MOO.5 LAEM CHABANG INDUSTRIAL ESTATE, SRIRACHA, CHONOBURI, 23230, THAILAND</div>
                                    <div>TELEPHONE : 66 38 400652-62 FACSIMILE : 66 38 400663</div>
                                    <div>TAX REGISTRATION NO. / เลขประจำตัวผู้เสียภาษี 3201059228</div>
                                </div>
                                <div class="sc-meta-wrap">
                                    <table class="sc-meta-tbl">
                                        <tr>
                                            <td style="width:142px; font-weight:700; font-size:10.5px;">SALE CONFIRMATION NO.</td>
                                            <td style="font-weight:700; font-size:12px;">: ${scEsc(h.saleorder_no)}</td>
                                        </tr>
                                        <tr>
                                            <td>SALE CONFIRMATION DATE</td>
                                            <td>: ${scEsc(scDateText)}</td>
                                        </tr>
                                        <tr>
                                            <td>PAGE NO.</td>
                                            <td>: Page ${pageNo} of ${totalPages}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Row 1: Ship To & Invoice To -->
                        <div class="sc-row sc-border-top">
                            <div class="sc-col-half sc-border-right" style="padding:4px 8px; min-height:92px;">
                                <table class="sc-info-tbl">
                                    <tr><td class="sc-lbl">SHIP TO</td><td>: ${scEsc(h.consignee_company)}</td></tr>
                                    <tr><td class="sc-lbl" style="padding-top:6px;">ADDRESS</td><td style="padding-top:6px;">: ${scEsc(h.consignee_address1)}</td></tr>
                                    ${h.consignee_address2 ? `<tr><td class="sc-lbl"></td><td>: ${scEsc(h.consignee_address2)}</td></tr>` : ''}
                                    ${h.consignee_address3 ? `<tr><td class="sc-lbl"></td><td>: ${scEsc(h.consignee_address3)}</td></tr>` : ''}
                                    <tr><td class="sc-lbl">TELEPHONE</td><td>: ${scEsc(h.consignee_telephone)}</td></tr>
                                    <tr><td class="sc-lbl">FAX</td><td>: ${scEsc(h.consignee_fax)}</td></tr>
                                </table>
                            </div>
                            <div class="sc-col-half" style="padding:4px 8px; min-height:92px;">
                                <table class="sc-info-tbl">
                                    <tr><td class="sc-lbl">INVOICE TO</td><td>: ${scEsc(h.notify_company)}</td></tr>
                                    <tr><td class="sc-lbl" style="padding-top:6px;">ADDRESS</td><td style="padding-top:6px;">: ${scEsc(h.notify_address1)}</td></tr>
                                    ${h.notify_address2 ? `<tr><td class="sc-lbl"></td><td>: ${scEsc(h.notify_address2)}</td></tr>` : ''}
                                    ${h.notify_address3 ? `<tr><td class="sc-lbl"></td><td>: ${scEsc(h.notify_address3)}</td></tr>` : ''}
                                    <tr><td class="sc-lbl">TELEPHONE</td><td>: ${scEsc(h.notify_telephone)}</td></tr>
                                    <tr><td class="sc-lbl">FAX</td><td>: ${scEsc(h.notify_fax)}</td></tr>
                                </table>
                            </div>
                        </div>

                        <!-- Row 2: Intend Ship / PO / Ports -->
                        <div class="sc-row sc-border-top">
                            <div class="sc-col-half sc-border-right" style="padding:4px 8px;">
                                <table class="sc-info-tbl">
                                    <tr><td class="sc-lbl-wide">INTEND TO SHIP</td><td>: ${scEsc(intendDateText)}</td></tr>
                                    <tr><td class="sc-lbl-wide">CUSTOMER P.O.</td><td>: ${scEsc(h.po_no)}</td></tr>
                                    <tr><td class="sc-lbl-wide">QTY. TOLERANCE</td><td>: ${scEsc(h.tolerance)}</td></tr>
                                    <tr><td class="sc-lbl-wide">PACKING</td><td>: ${scEsc(h.packing)}</td></tr>
                                    <tr><td class="sc-lbl-wide">SHIPPED BY</td><td>: ${scEsc(h.shipped_by)}</td></tr>
                                </table>
                            </div>
                            <div class="sc-col-half" style="padding:4px 8px;">
                                <table class="sc-info-tbl">
                                    <tr><td class="sc-lbl-port">PORT OF LOADING</td><td>: ${scEsc(h.port_loading)}</td></tr>
                                    <tr><td class="sc-lbl-port">PORT OF DISCHARGE</td><td>: ${scEsc(h.port_discharge)}</td></tr>
                                    <tr><td class="sc-lbl-port">PLACE OF DESTINATION</td><td>: ${scEsc(h.place_destination)}</td></tr>
                                    <tr><td class="sc-lbl-port">COUNTRY OF DESTINATION</td><td>: ${scEsc(h.country_destination)}</td></tr>
                                    <tr><td class="sc-lbl-port">COUNTRY OF ORIGIN</td><td>: ${scEsc(h.country_origin)}</td></tr>
                                </table>
                            </div>
                        </div>

                        <!-- Row 3: Payment & Shipment Term (สลับ Payment ขึ้นก่อน) -->
                        <div class="sc-border-top" style="padding:4px 8px;">
                            <table class="sc-info-tbl">
                                <tr><td class="sc-lbl-wide">PAYMENT TERM</td><td>: ${scEsc(h.payment_term)}</td></tr>
                                <tr><td class="sc-lbl-wide">SHIPMENT TERM</td><td>: ${scEsc(h.shipment_term)}</td></tr>
                            </table>
                        </div>

                        <!-- Row 4: Items Table -->
                        <table class="sc-items-tbl sc-border-top">
                            <thead>
                                <tr>
                                    <th style="width:5%;">NO.</th>
                                    <th style="width:61%;">DESCRIPTION</th>
                                    <th style="width:12%;">QUANTITY<br>( ${scEsc(weightUom)} )</th>
                                    <th style="width:10%;">PRICE</th>
                                    <th style="width:12%;">AMOUNT</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemRowsHtml}
                                ${summaryHtml}
                            </tbody>
                        </table>

                        <!-- Row 5: Remark -->
                        <div class="sc-remark-box">
                            <div style="margin-bottom:4px;"><b>REMARK :</b></div>
                            ${h.remark1 ? `<div>${scEsc(h.remark1)}</div>` : ''}
                            ${h.remark2 ? `<div>${scEsc(h.remark2)}</div>` : ''}
                        </div>

                        <!-- Row 6: Certification & Signature -->
                        <div class="sc-cert-box sc-border-top">
                            <div style="width:58%;">CERTIFICATION</div>
                            <div style="width:42%; text-align:right; padding-top:16px;">
                                <div>AUTHORIZED SIGNATURE...........................................</div>
                                <div style="margin-top:8px;">DATE........................................</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}