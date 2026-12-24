function formatLongDate(dateStr) {
    if (!dateStr) return '';
    const clean = dateStr.split(' ')[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    if (isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
}

function formatShortDate(dateStr) {
    if (!dateStr) return '';
    const clean = dateStr.split(' ')[0];
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[1]}/${parts[2]}/${parts[0]}`;
}

function getTodayLongDate() {
    const d = new Date();
    return d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
}

function fmtNum(val, decimals = 2) {
    const num = Number(val || 0);
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function fmtPrice(val) {
    const num = Number(val || 0);
    return num.toLocaleString('en-US', {
        minimumFractionDigits: 3,
        maximumFractionDigits: 3
    });
}

function escHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderShipmentAdvicePages(data, revisionNo) {
    const h = data.header;
    const items = data.items || [];

    const invDateText = formatLongDate(h.invoice_date);
    const todayText = getTodayLongDate();
    const cyEtdEta = [
        formatShortDate(h.return_yard),
        formatShortDate(h.expect_delivery),
        formatShortDate(h.expect_arrival)
    ].join(' - ');

    let totalPkg = 0;
    let totalWeight = 0;
    let pkgUom = '';
    let weightUom = 'kg.';
    items.forEach(it => {
        totalPkg += Number(it.package || 0);
        totalWeight += Number(it.net_weight || 0);
        if (!pkgUom && it.uom) pkgUom = it.uom;
        if (it.uom_weight) weightUom = it.uom_weight;
    });

    // จัดกลุ่มรายการตาม End Customer Name + End Customer PO + Place Destination
    const groups = [];
    let lastKey = null;
    items.forEach(it => {
        const key = `${it.end_customer_name}|${it.end_customer_po}|${it.place_destination}`;
        if (key !== lastKey) {
            groups.push({
                end_customer_name: it.end_customer_name || '',
                end_customer_po: it.end_customer_po || '',
                place_destination: it.place_destination || '',
                items: []
            });
            lastKey = key;
        }
        groups[groups.length - 1].items.push(it);
    });

    // คำนวณแบ่งหน้า A4 แนวตั้ง (Header กลุ่ม = 1.4, Item = 1.0, สูงสุดต่อหน้า = 17.5 หน่วย)
    const pages = [];
    let currentPageGroups = [];
    let currentUnits = 0;
    const MAX_UNITS_PER_PAGE = 22.5;

    groups.forEach(g => {
        const groupWeight = 1.4 + g.items.length;
        if (currentUnits > 0 && currentUnits + groupWeight > MAX_UNITS_PER_PAGE) {
            pages.push(currentPageGroups);
            currentPageGroups = [];
            currentUnits = 0;
        }
        currentPageGroups.push(g);
        currentUnits += groupWeight;
    });
    if (currentPageGroups.length > 0) {
        pages.push(currentPageGroups);
    }

    const shipmentRoute = `${h.port_loading || ''} TO ${h.port_discharge || ''}`;
    const consigneeLines = [h.consignee_company, h.consignee_address1, h.consignee_address2, h.consignee_address3]
        .filter(Boolean).map(l => `<div>${escHtml(l)}</div>`).join('');
    const notifyLines = [h.notify_company, h.notify_address1, h.notify_address2, h.notify_address3]
        .filter(Boolean).map(l => `<div>${escHtml(l)}</div>`).join('');

    const headerHtml = `
        <div class="sa-title">SHIPMENT ADVICE</div>
        <div class="sa-header-grid">
            <div class="sa-header-left">
                <div class="sa-inv-line">
                    <span class="sa-inv-label">INVOICE NO.</span>
                    <span class="sa-inv-no">${escHtml(h.invoice_no)}</span>
                </div>
                <div class="sa-inv-date">
                    <span style="display:inline-block; width:96px;">INVOICE DATE</span>
                    <span>: ${escHtml(invDateText)}</span>
                </div>
                ${h.shipped_by ? `<div style="margin-top:2px;">${escHtml(h.shipped_by)}</div>` : ''}
            </div>
            <div class="sa-header-right">
                <div style="font-weight:700; margin-bottom:2px;">
                    <span style="display:inline-block; width:92px;">REVISION NO.</span>
                    <span>${escHtml(revisionNo)}</span>
                </div>
                <div>
                    <span style="display:inline-block; width:38px;">DATE</span>
                    <span>${escHtml(todayText)}</span>
                </div>
            </div>
        </div>
        <div class="sa-cy-line">
            CY / ETD / ETA : ${escHtml(cyEtdEta)}
        </div>
    `;

    const footerHtml = `
        <div class="sa-totals-wrap">
            <table class="sa-totals-table">
                <tr>
                    <td style="text-align:left; font-weight:400;">TOTAL</td>
                    <td style="width:78px; text-align:right; white-space:nowrap;">${fmtNum(totalPkg, 0)} ${escHtml(pkgUom)}</td>
                    <td style="width:78px; text-align:right; white-space:nowrap;">${fmtNum(totalWeight, 2)}</td>
                    <td style="width:60px;"></td>
                    <td style="width:86px; text-align:right; white-space:nowrap;">${fmtNum(h.mgrand_total_amount, 2)}</td>
                </tr>
                <tr>
                    <td colspan="3" style="text-align:left; padding-top:4px;">
                        GRAND TOTAL ${h.shipment_term ? `<span style="margin-left:14px;">${escHtml(h.shipment_term)}</span>` : ''}
                    </td>
                    <td style="text-align:right; padding-top:4px; padding-right:8px;">${escHtml(h.currency)}</td>
                    <td class="sa-grand-amount" style="text-align:right; padding-top:4px;">${fmtNum(h.mgrand_total_amount, 2)}</td>
                </tr>
            </table>
        </div>
        <div class="sa-footer-info">
            <div class="sa-info-row">
                <div class="sa-info-label">PAYMENT</div>
                <div class="sa-info-colon">:</div>
                <div class="sa-info-val">${escHtml(h.payment_term)}</div>
            </div>
            <div class="sa-info-row">
                <div class="sa-info-label">SHIPMENT</div>
                <div class="sa-info-colon">:</div>
                <div class="sa-info-val">${escHtml(shipmentRoute)}</div>
            </div>
            <div class="sa-info-row" style="margin-top:8px;">
                <div class="sa-info-label">CONSIGNEE</div>
                <div class="sa-info-colon">:</div>
                <div class="sa-info-val">${consigneeLines}</div>
            </div>
            <div class="sa-info-row" style="margin-top:10px;">
                <div class="sa-info-label">1 NOTIFY</div>
                <div class="sa-info-colon">:</div>
                <div class="sa-info-val">${notifyLines}</div>
            </div>
        </div>
    `;

    return pages.map((pageGroups, pageIdx) => {
        const isLastPage = pageIdx === pages.length - 1;
        let bodyHtml = '';

        pageGroups.forEach(g => {
            const gUomWeight = g.items[0]?.uom_weight || weightUom;
            const endCustPoText = g.end_customer_po
                ? (g.end_customer_po.toUpperCase().startsWith('PO') ? g.end_customer_po : 'PO.NO.' + g.end_customer_po)
                : '';

            bodyHtml += `
                <table class="sa-table" style="margin-top:6px;">
                    <thead>
                        <tr>
                            <th style="width:28px;"></th>
                            <th style="text-align:left; font-weight:700; line-height:1.3;">
                                ${g.end_customer_name ? `<div>${escHtml(g.end_customer_name)}</div>` : ''}
                                ${endCustPoText ? `<div>${escHtml(endCustPoText)}</div>` : ''}
                                ${g.place_destination ? `<div>${escHtml(g.place_destination)}</div>` : ''}
                            </th>
                            <th style="width:78px; text-align:right; font-weight:400;">NO. OF<br>PACKAGE</th>
                            <th style="width:78px; text-align:right; font-weight:400;">QUANTITY<br>( ${escHtml(gUomWeight)} )</th>
                            <th style="width:60px; text-align:right; font-weight:400;">PRICE</th>
                            <th style="width:86px; text-align:right; font-weight:400;">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            g.items.forEach(it => {
                const poText = it.po_no + (it.po_item ? ` - ${it.po_item}` : '');
                const pkgText = `${fmtNum(it.package, 0)} ${escHtml(it.uom)}`;
                bodyHtml += `
                    <tr class="sa-item-row">
                        <td style="width:28px; vertical-align:top;">${escHtml(it.invoice_item)}</td>
                        <td style="vertical-align:top; padding-right:8px;">
                            <div style="display:flex; justify-content:space-between; gap:8px; white-space:nowrap;">
                                <span>${escHtml(it.description)}</span>
                                <span>SKID NO.: ${escHtml(it.skid_no)}</span>
                            </div>
                            <div style="display:flex; justify-content:space-between; gap:8px; margin-top:2px; white-space:nowrap;">
                                <span>P.O. NO.: ${escHtml(poText)}</span>
                                <span>CUST. PART NO.: ${escHtml(it.customer_part_no)}</span>
                            </div>
                        </td>
                        <td style="width:78px; text-align:right; vertical-align:top; white-space:nowrap;">${pkgText}</td>
                        <td style="width:78px; text-align:right; vertical-align:top; white-space:nowrap;">${fmtNum(it.net_weight, 2)}</td>
                        <td style="width:60px; text-align:right; vertical-align:top; white-space:nowrap;">${fmtPrice(it.invoice_price)}</td>
                        <td style="width:86px; text-align:right; vertical-align:top; white-space:nowrap;">${fmtNum(it.amount, 2)}</td>
                    </tr>
                `;
            });

            bodyHtml += `</tbody></table>`;
        });

        return `
            <div class="a4-portrait-sheet" style="page-break-after: ${isLastPage ? 'auto' : 'always'};">
                <div class="sa-doc">
                    ${headerHtml}
                    ${bodyHtml}
                    ${isLastPage ? footerHtml : ''}
                </div>
            </div>
        `;
    }).join('');
}