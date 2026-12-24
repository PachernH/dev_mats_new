function piFormatLongDate(dateStr) {
    if (!dateStr) return '';
    const clean = dateStr.split(' ')[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    if (isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
}

function piFormatShortDate(dateStr) {
    if (!dateStr) return '';
    const clean = dateStr.split(' ')[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[1]}/${parts[2]}/${parts[0]}`;
}

function piFmtNum(val, decimals = 2) {
    const num = Number(val || 0);
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function piFmtOpt(val, decimals = 2) {
    const num = Number(val || 0);
    if (num === 0) return '';
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function piEsc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderProformaInvoicePages(data) {
    const h = data.header;
    const items = data.items || [];

    const soDateText = piFormatLongDate(h.saleorder_date);
    const intendDateText = piFormatShortDate(h.intendship_date);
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
                <tr class="pi-data-row">
                    <td style="text-align:center;">${itemNo}</td>
                    <td>${piEsc(it.description)}</td>
                    <td style="text-align:right;">${piFmtNum(it.order_weight, 2)}</td>
                    <td style="text-align:right;">${piFmtNum(it.provisional_price, 3)}</td>
                    <td style="text-align:right;">${piFmtNum(it.amount, 2)}</td>
                </tr>
            `;
        });

        const summaryHtml = isLastPage ? `
            <tr class="pi-total-row">
                <td colspan="4">TOTAL</td>
                <td style="text-align:right;">${piFmtNum(h.total_amount, 2)}</td>
            </tr>
            <tr class="pi-charge-row">
                <td colspan="3">TRANSPORTATION CHARGE</td>
                <td style="text-align:right;">${piEsc(h.currency)}</td>
                <td style="text-align:right;">${piFmtOpt(h.transportation, 2)}</td>
            </tr>
            <tr class="pi-charge-row">
                <td colspan="3">SUBTOTAL AMOUNT</td>
                <td style="text-align:right;">${piEsc(h.currency)}</td>
                <td style="text-align:right;">${piFmtNum(h.fob_total_amount, 2)}</td>
            </tr>
            <tr class="pi-charge-row">
                <td colspan="3">FREIGHT CHARGE</td>
                <td style="text-align:right;">${piEsc(h.currency)}</td>
                <td style="text-align:right;">${piFmtOpt(h.oversea_freight, 2)}</td>
            </tr>
            <tr class="pi-charge-row">
                <td colspan="3">INSURANCE PREMIUM</td>
                <td style="text-align:right;">${piEsc(h.currency)}</td>
                <td style="text-align:right;">${piFmtOpt(h.insurance, 2)}</td>
            </tr>
            <tr class="pi-charge-row">
                <td colspan="3">GRAND TOTAL AMOUNT</td>
                <td style="text-align:right;">${piEsc(h.currency)}</td>
                <td style="text-align:right;">${piFmtOpt(h.grand_total_amount, 2)}</td>
            </tr>
            <tr class="pi-words-row">
                <td colspan="5" style="text-align:center;">
                    ${piEsc(h.amount_in_words)}
                </td>
            </tr>
        ` : '';

        return `
            <div class="a4-portrait-sheet" style="page-break-after: ${isLastPage ? 'auto' : 'always'};">
                <div class="pi-doc">
                    <div class="pi-outer-box">
                        <!-- ส่วนหัว PROFORMA INVOICE อยู่ในกรอบเดียวกัน -->
                        <div class="pi-header-box">
                            <div class="pi-title">PROFORMA INVOICE</div>
                            <div class="pi-meta-wrap">
                                <table class="pi-meta-tbl">
                                    <tr>
                                        <td style="width:155px; font-weight:700; font-size:11px;">PROFORMA INVOICE NO.</td>
                                        <td style="font-weight:700; font-size:12px;">: ${piEsc(h.saleorder_no)}</td>
                                    </tr>
                                    <tr>
                                        <td>PROFORMA INVOICE DATE</td>
                                        <td>: ${piEsc(soDateText)}</td>
                                    </tr>
                                    <tr>
                                        <td>PAGE NO.</td>
                                        <td>: Page ${pageNo} of ${totalPages}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Row 1: Ship To & Invoice To -->
                        <div class="pi-row pi-border-top">
                            <div class="pi-col-half pi-border-right" style="padding:4px 8px; min-height:92px;">
                                <table class="pi-info-tbl">
                                    <tr><td class="pi-lbl">SHIP TO</td><td>: ${piEsc(h.consignee_company)}</td></tr>
                                    <tr><td class="pi-lbl" style="padding-top:6px;">ADDRESS</td><td style="padding-top:6px;">: ${piEsc(h.consignee_address1)}</td></tr>
                                    ${h.consignee_address2 ? `<tr><td class="pi-lbl"></td><td>: ${piEsc(h.consignee_address2)}</td></tr>` : ''}
                                    ${h.consignee_address3 ? `<tr><td class="pi-lbl"></td><td>: ${piEsc(h.consignee_address3)}</td></tr>` : ''}
                                    <tr><td class="pi-lbl">TELEPHONE</td><td>: ${piEsc(h.consignee_telephone)}</td></tr>
                                    <tr><td class="pi-lbl">FAX</td><td>: ${piEsc(h.consignee_fax)}</td></tr>
                                </table>
                            </div>
                            <div class="pi-col-half" style="padding:4px 8px; min-height:92px;">
                                <table class="pi-info-tbl">
                                    <tr><td class="pi-lbl">INVOICE TO</td><td>: ${piEsc(h.notify_company)}</td></tr>
                                    <tr><td class="pi-lbl" style="padding-top:6px;">ADDRESS</td><td style="padding-top:6px;">: ${piEsc(h.notify_address1)}</td></tr>
                                    ${h.notify_address2 ? `<tr><td class="pi-lbl"></td><td>: ${piEsc(h.notify_address2)}</td></tr>` : ''}
                                    ${h.notify_address3 ? `<tr><td class="pi-lbl"></td><td>: ${piEsc(h.notify_address3)}</td></tr>` : ''}
                                    <tr><td class="pi-lbl">TELEPHONE</td><td>: ${piEsc(h.notify_telephone)}</td></tr>
                                    <tr><td class="pi-lbl">FAX</td><td>: ${piEsc(h.notify_fax)}</td></tr>
                                </table>
                            </div>
                        </div>

                        <!-- Row 2: Intend Ship / PO / Ports -->
                        <div class="pi-row pi-border-top">
                            <div class="pi-col-half pi-border-right" style="padding:4px 8px;">
                                <table class="pi-info-tbl">
                                    <tr><td class="pi-lbl-wide">INTEND TO SHIP</td><td>: ${piEsc(intendDateText)}</td></tr>
                                    <tr><td class="pi-lbl-wide">CUSTOMER P.O.</td><td>: ${piEsc(h.po_no)}</td></tr>
                                    <tr><td class="pi-lbl-wide">QTY. TOLERANCE</td><td>: ${piEsc(h.tolerance)}</td></tr>
                                    <tr><td class="pi-lbl-wide">PACKING</td><td>: ${piEsc(h.packing)}</td></tr>
                                    <tr><td class="pi-lbl-wide">SHIPPED BY</td><td>: ${piEsc(h.shipped_by)}</td></tr>
                                </table>
                            </div>
                            <div class="pi-col-half" style="padding:4px 8px;">
                                <table class="pi-info-tbl">
                                    <tr><td class="pi-lbl-port">PORT OF LOADING</td><td>: ${piEsc(h.port_loading)}</td></tr>
                                    <tr><td class="pi-lbl-port">PORT OF DISCHARGE</td><td>: ${piEsc(h.port_discharge)}</td></tr>
                                    <tr><td class="pi-lbl-port">PLACE OF DESTINATION</td><td>: ${piEsc(h.place_destination)}</td></tr>
                                    <tr><td class="pi-lbl-port">COUNTRY OF DESTINATION</td><td>: ${piEsc(h.country_destination)}</td></tr>
                                    <tr><td class="pi-lbl-port">COUNTRY OF ORIGIN</td><td>: ${piEsc(h.country_origin)}</td></tr>
                                </table>
                            </div>
                        </div>

                        <!-- Row 3: Shipment & Payment Term -->
                        <div class="pi-border-top" style="padding:4px 8px;">
                            <table class="pi-info-tbl">
                                <tr><td class="pi-lbl-wide">SHIPMENT TERM</td><td>: ${piEsc(h.shipment_term)}</td></tr>
                                <tr><td class="pi-lbl-wide">PAYMENT TERM</td><td>: ${piEsc(h.payment_term)}</td></tr>
                            </table>
                        </div>

                        <!-- Row 4: Items Table -->
                        <table class="pi-items-tbl pi-border-top">
                            <thead>
                                <tr>
                                    <th style="width:5%;">NO.</th>
                                    <th style="width:61%;">DESCRIPTION</th>
                                    <th style="width:12%;">QUANTITY<br>( ${piEsc(weightUom)} )</th>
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
                        <div class="pi-remark-box">
                            <div style="margin-bottom:4px;"><b>REMARK :</b></div>
                            ${h.remark1 ? `<div>${piEsc(h.remark1)}</div>` : ''}
                            ${h.remark2 ? `<div>${piEsc(h.remark2)}</div>` : ''}
                        </div>

                        <!-- Row 6: Certification & Signature -->
                        <div class="pi-cert-box pi-border-top">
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