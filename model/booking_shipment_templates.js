function bsFormatShortDate(dateStr) {
    if (!dateStr) return '';
    const clean = dateStr.split(' ')[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[1]}/${parts[2]}/${parts[0]}`;
}

function bsTodayShortDate() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const yyyy = d.getFullYear();
    return `${mm}/${dd}/${yyyy}`;
}

function bsFmtNum(val, decimals = 2) {
    const num = Number(val || 0);
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function bsEsc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderBookingShipmentPages(data) {
    const h = data.header;
    const items = data.items || [];
    const shipMarks = data.ship_marks || [];

    const printDate = bsTodayShortDate();
    // ตรวจสอบหน่วยทั้งหมด: ถ้ามีทั้ง COIL และ PALLET (หรือมี PALLET ปนอยู่) ให้ใช้ PALLET
    const hasPallet = items.some(it => String(it.uom || '').trim().toUpperCase() === 'PALLET');
    const hasCoil = items.some(it => String(it.uom || '').trim().toUpperCase() === 'COIL');
    let pkgUom = items[0]?.uom || 'PALLET';
    if (hasPallet && hasCoil) {
        pkgUom = 'PALLET';
    } else if (hasPallet) {
        pkgUom = 'PALLET';
    }
    const weightUom = items[0]?.uom_weight || 'kg.';

    let totalGrossWeight = 0;
    let totalPkgSum = 0;
    items.forEach(it => {
        totalGrossWeight += Number(it.gross_weight || 0);
        totalPkgSum += Number(it.package || 0);
    });
    const displayTotalPkg = h.total_package || totalPkgSum;

    // แบ่งหน้า A4 แนวตั้ง (ประมาณ 18 ตู้ต่อหน้า)
    const ROWS_PER_PAGE = 18;
    const pages = [];
    for (let i = 0; i < items.length; i += ROWS_PER_PAGE) {
        pages.push(items.slice(i, i + ROWS_PER_PAGE));
    }
    if (pages.length === 0) pages.push([]);

    const totalPages = pages.length;

    // Shipping Mark ย่อย (จาก INVCPRCS2)
    let shipMarksHtml = '';
    if (shipMarks.length > 0) {
        shipMarksHtml = shipMarks.map(m => `
            <div style="margin-bottom:4px; line-height:1.25;">
                <div><b>${bsEsc(m.end_customer_name)}</b> ${m.end_customer_po ? `(${bsEsc(m.end_customer_po)})` : ''}</div>
                <div>${bsEsc(m.place_destination)} ${m.package ? `- ${m.package} ${bsEsc(pkgUom)}` : ''}</div>
            </div>
        `).join('');
    } else if (h.shipping_mark) {
        shipMarksHtml = `<div>${bsEsc(h.shipping_mark)}</div>`;
    }

    const shipperAddr = [h.shipper_address1, h.shipper_address2, h.shipper_address3].filter(Boolean).map(l => `<div>${bsEsc(l)}</div>`).join('');
    const consigneeAddr = [h.consignee_address1, h.consignee_address2, h.consignee_address3].filter(Boolean).map(l => `<div>${bsEsc(l)}</div>`).join('');
    const notifyAddr = [h.notify_address1, h.notify_address2, h.notify_address3].filter(Boolean).map(l => `<div>${bsEsc(l)}</div>`).join('');

    return pages.map((pageItems, pageIdx) => {
        const pageNo = pageIdx + 1;
        const isLastPage = pageNo === totalPages;
        const startItemNo = pageIdx * ROWS_PER_PAGE;

        let containerRowsHtml = '';
        pageItems.forEach((it, idx) => {
            const itemNo = startItemNo + idx + 1;
            const markText = (idx === 0 && pageIdx === 0) ? bsEsc(h.shipping_mark) : '';
            containerRowsHtml += `
                <tr class="bs-data-row">
                    <td class="bs-td-mark">${markText}</td>
                    <td style="text-align:center;">${itemNo}</td>
                    <td>${bsEsc(it.container_no)}</td>
                    <td>${bsEsc(it.seal_no)}</td>
                    <td style="text-align:center;">${bsFmtNum(it.package, 0)} ${bsEsc(it.uom)}</td>
                    <td style="text-align:right;">${bsFmtNum(it.gross_weight, 2)}</td>
                </tr>
            `;
        });

        const totalRowHtml = isLastPage ? `
            <tr class="bs-total-row">
                <td colspan="2" style="border-right:none;"><b>GRAND TOTAL</b></td>
                <td colspan="2" style="text-align:center; border-left:none;"><b>${items.length}</b> CONTAINER</td>
                <td style="text-align:center;"><b>${bsFmtNum(displayTotalPkg, 0)}</b> ${bsEsc(pkgUom)}</td>
                <td style="text-align:right;"><b>${bsFmtNum(totalGrossWeight, 2)}</b></td>
            </tr>
        ` : '';

        return `
            <div class="a4-portrait-sheet" style="page-break-after: ${isLastPage ? 'auto' : 'always'};">
                <div class="bs-doc">
                    <div class="bs-outer-box">
                        <!-- Row 1: Shipper & Booking Meta -->
                        <div class="bs-row">
                            <div class="bs-col-half bs-border-right" style="padding:5px 8px;">
                                <div class="bs-lbl-bold">SHIPPER'S NAME &amp; ADDRESS</div>
                                <div style="font-weight:700; margin-top:2px;">${bsEsc(h.shipper_company)}</div>
                                <div>${shipperAddr}</div>
                                <div style="margin-top:8px;"><b>TEL :</b> ${bsEsc(h.shipper_telephone)}</div>
                                <div><b>FAX :</b> ${bsEsc(h.shipper_fax)}</div>
                            </div>
                            <div class="bs-col-half" style="display:flex; flex-direction:column;">
                                <div style="padding:5px 8px; flex:1;" class="bs-border-bottom">
                                    <table class="bs-meta-tbl">
                                        <tr><td style="width:92px;"><b>BOOKING NO</b></td><td>: <b>${bsEsc(h.book_no)}</b></td></tr>
                                        <tr><td>PRINT DATE</td><td>: ${bsEsc(printDate)}</td></tr>
                                        <tr><td>PAGE NO.</td><td>: Page ${pageNo} of ${totalPages}</td></tr>
                                    </table>
                                </div>
                                <div style="padding:4px 8px;" class="bs-border-bottom">
                                    <table class="bs-meta-tbl">
                                        <tr><td style="width:92px;"><b>ATTN.</b></td><td>: ${bsEsc(h.attention)}</td></tr>
                                        <tr><td><b>FROM</b></td><td>: ${bsEsc(h.doc_from)}</td></tr>
                                    </table>
                                </div>
                                <div style="padding:4px 8px; text-align:center; font-weight:700; font-size:11px;">
                                    ${bsEsc(h.freight_term)}
                                </div>
                            </div>
                        </div>

                        <!-- Row 2: Consignee & Notify -->
                        <div class="bs-row bs-border-top">
                            <div class="bs-col-half bs-border-right" style="padding:5px 8px; min-height:92px;">
                                <div class="bs-lbl-bold">CONSIGNEE</div>
                                <div style="margin-top:2px;">${bsEsc(h.consignee_company)}</div>
                                <div style="margin-top:6px;">${consigneeAddr}</div>
                                <div style="margin-top:4px;">TEL : ${bsEsc(h.consignee_telephone)}</div>
                                <div>FAX : ${bsEsc(h.consignee_fax)}</div>
                            </div>
                            <div class="bs-col-half" style="padding:5px 8px; min-height:92px;">
                                <div class="bs-lbl-bold">NOTIFY'S PARTY</div>
                                <div style="margin-top:2px;">${bsEsc(h.notify_company)}</div>
                                <div style="margin-top:6px;">${notifyAddr}</div>
                                <div style="margin-top:4px;">TEL : ${bsEsc(h.notify_telephone)}</div>
                                <div>FAX : ${bsEsc(h.notify_fax)}</div>
                            </div>
                        </div>

                        <!-- Row 3: Feeder / Vessel / Dates / Port -->
                        <div class="bs-row bs-border-top bs-info-strip">
                            <div class="bs-col-half bs-border-right">
                                <div class="bs-strip-cell bs-border-bottom"><span class="bs-strip-lbl">FEEDER</span> : ${bsEsc(h.feeder)}</div>
                                <div class="bs-strip-cell bs-border-bottom"><span class="bs-strip-lbl">CY DATE</span> : ${bsEsc(bsFormatShortDate(h.from_yard))}</div>
                                <div class="bs-strip-cell bs-border-bottom"><span class="bs-strip-lbl">ETD LCH.</span> : ${bsEsc(bsFormatShortDate(h.expect_delivery))}</div>
                                <div class="bs-strip-cell"><span class="bs-strip-lbl">PORT OF LOADING</span> : ${bsEsc(h.port_loading)}</div>
                            </div>
                            <div class="bs-col-half">
                                <div class="bs-strip-cell bs-border-bottom"><span class="bs-strip-lbl">VESSEL</span> : ${bsEsc(h.vessel)}</div>
                                <div class="bs-strip-cell bs-border-bottom"><span class="bs-strip-lbl">RETURN DATE</span> : ${bsEsc(bsFormatShortDate(h.return_yard))}</div>
                                <div class="bs-strip-cell bs-border-bottom"><span class="bs-strip-lbl">ETA DEST.</span> : ${bsEsc(bsFormatShortDate(h.expect_arrival))}</div>
                                <div class="bs-strip-cell"><span class="bs-strip-lbl">PLACE OF DISCHARGE</span> : ${bsEsc(h.port_discharge)}</div>
                            </div>
                        </div>

                        <!-- Row 4: Summary Goods & Volume -->
                        <table class="bs-summary-tbl bs-border-top">
                            <thead>
                                <tr>
                                    <th style="width:12%;">NO.OF<br>PACKAGE</th>
                                    <th style="width:60%;">DESCRIPTION OF GOODS</th>
                                    <th style="width:28%;">VOLUME</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="text-align:center; vertical-align:top; padding:8px 4px;">
                                        <div style="font-size:12px;">${bsFmtNum(displayTotalPkg, 0)}</div>
                                        <div style="margin-top:4px;">${bsEsc(pkgUom)}</div>
                                    </td>
                                    <td style="vertical-align:top; padding:8px 8px;">
                                        ${h.description ? `<div style="margin-bottom:6px;">${bsEsc(h.description)}</div>` : ''}
                                        <div><b>INVOICE NO :</b> ${bsEsc(h.invoice_no)}</div>
                                    </td>
                                    <td style="text-align:center; vertical-align:top; padding:0;">
                                        <div style="padding:5px 4px; min-height:20px;" class="bs-border-bottom">${bsEsc(h.volume)}</div>
                                        <div style="padding:4px 4px;" class="bs-border-bottom">CUBIC METER</div>
                                        <div style="padding:4px 4px; font-weight:700;">${bsFmtNum(h.total_cubic_meter, 2)}</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Row 5: Containers Table -->
                        <div class="bs-container-wrap">
                            <table class="bs-container-tbl">
                                <thead>
                                    <tr>
                                        <th style="width:37%;">SHIPPING MARK</th>
                                        <th style="width:6%;">ITEM</th>
                                        <th style="width:14%;">CONTAINER NO.</th>
                                        <th style="width:16%;">SEAL NO.</th>
                                        <th style="width:13%;">QTY. PER<br>CONTAINER</th>
                                        <th style="width:14%;">GROSS<br>WEIGHT<br>( ${bsEsc(weightUom)} )</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${containerRowsHtml}
                                    ${totalRowHtml}
                                </tbody>
                            </table>
                        </div>

                        <!-- Row 6: Footer Shipping Mark -->
                        <div class="bs-footer-mark">
                            <div style="color:#555; margin-bottom:4px;">SHIPPING MARK :</div>
                            <div class="bs-mark-grid">${shipMarksHtml}</div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}