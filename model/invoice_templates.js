function fmtNum(val, dec = 2) {
    const n = parseFloat(val);
    if (isNaN(n) || n === 0) return '';
    return n.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
}

function fmtNumZero(val, dec = 2) {
    const n = parseFloat(val) || 0;
    return n.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
}

function renderInvoiceDocument(data, opts) {
    const { header: h, items, summary: s } = data;
    const { formCode, docType, withoutInsurance } = opts;
    const showPreprintGuide = opts.showPreprintGuide !== false;

    // 1. หัวเอกสาร (Title)
    const docTitle = (formCode === 'INVCFORM3') ? 'COMMERCIAL INVOICE' : 'INVOICE / TAX INVOICE';

    // 2. เงื่อนไขการแสดงผลตาม Form Code และ Doc Type
    const isCustoms     = (docType === 'CUSTOMS');
    const isLocal       = (formCode === 'INVCFORM4' || (formCode === 'INVCFORM1' && h.location === 'L'));
    const showNotifyBox = (formCode === 'INVCFORM8');
    const showOrigin    = isCustoms && (formCode === 'INVCFORM2' || formCode === 'INVCFORM9');
    const hideFooterBox = (formCode === 'INVCFORM6' && isCustoms);

    const weightUnit = (items.length > 0 && items[0].uom_weight) ? items[0].uom_weight : 'kg.';

    let colWidths = ['5%', '55%', '11%', '11%', '8%', '10%'];
    if (formCode === 'INVCFORM4') {
        colWidths = ['5%', '45%', '12%', '8%', '10%', '9%', '11%'];
    } else if (formCode === 'INVCFORM5') {
        colWidths = ['5%', '12%', '34%', '13%', '9%', '10%', '7%', '10%'];
    } else if (formCode === 'INVCFORM6') {
        colWidths = ['5%', '41%', '10%', '10%', '10%', '7%', '7%', '10%'];
    } else if (formCode === 'INVCFORM7' || formCode === 'INVCFORM8') {
        colWidths = ['5%', '7%', '16%', '34%', '10%', '10%', '8%', '10%'];
    }
    const colCount = colWidths.length;

    const fillerCellsHtml = colWidths.map(w => `<td style="width:${w};">&nbsp;</td>`).join('');

    // 3. จำนวนบรรทัดต่อหน้า (ปรับลด INVCFORM7 และ INVCFORM8 ไม่ให้ล้นทับ CERTIFICATION)
    const PAGE_CONFIG = {
        'INVCFORM1': { normalPage: 10, lastPageWithSummary: 6 },
        'INVCFORM2': { normalPage: showOrigin ? 8 : 12, lastPageWithSummary: showOrigin ? 5 : 7 },
        'INVCFORM3': { normalPage: 14, lastPageWithSummary: 8 },
        'INVCFORM4': { normalPage: 14, lastPageWithSummary: 9 },
        'INVCFORM5': { normalPage: 11, lastPageWithSummary: 7 },
        'INVCFORM6': { normalPage: 9, lastPageWithSummary: 6 },
        'INVCFORM7': { normalPage: 14, lastPageWithSummary: 8 },
        'INVCFORM8': { normalPage: 12, lastPageWithSummary: 7 },
        'INVCFORM9': { normalPage: showOrigin ? 4 : 5, lastPageWithSummary: showOrigin ? 2 : 3 }
    };

    const cfg = PAGE_CONFIG[formCode] || { normalPage: 14, lastPageWithSummary: 8 };
    const maxNormal = cfg.normalPage;
    const maxLast   = hideFooterBox ? cfg.normalPage : cfg.lastPageWithSummary;

    // 4. จัดแบ่งหน้าอัจฉริยะ (Smart Pagination)
    let pages = [];
    if (items.length === 0) {
        pages.push({ pageItems: [], startIndex: 0, showSummary: true });
    } else {
        let idx = 0;
        while (idx < items.length) {
            const remaining = items.length - idx;
            if (remaining <= maxLast) {
                pages.push({
                    pageItems: items.slice(idx, idx + remaining),
                    startIndex: idx,
                    showSummary: true
                });
                idx += remaining;
            } else {
                const take = Math.min(remaining, maxNormal);
                pages.push({
                    pageItems: items.slice(idx, idx + take),
                    startIndex: idx,
                    showSummary: false
                });
                idx += take;

                if (idx >= items.length && !hideFooterBox) {
                    pages.push({
                        pageItems: [],
                        startIndex: idx,
                        showSummary: true
                    });
                }
            }
        }
    }

    const totalPages = pages.length;

    // 5. สร้าง Header กล่องคู่ค้า & การขนส่ง
    let partyAndLogisticHtml = '';
    if (showNotifyBox) {
        partyAndLogisticHtml = `
        <table class="inv-box-table">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">SHIP TO</span>: <b>${h.consignee.company}</b></div>
                    <div class="inv-field-row"><span class="lbl-w">ADDRESS</span>: ${h.consignee.address1}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address2}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address3}</div>
                    <div class="inv-field-row"><span class="lbl-w">TELEPHONE</span>: ${h.consignee.tel}</div>
                    <div class="inv-field-row"><span class="lbl-w">FAX</span>: ${h.consignee.fax}</div>
                    <div class="inv-field-row"><span class="lbl-w">TAX ID.</span>: ${h.tax_id}</div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">INVOICE TO</span>: <b>${h.consignee.company}</b></div>
                    <div class="inv-field-row"><span class="lbl-w">ADDRESS</span>: ${h.consignee.address1}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address2}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address3}</div>
                    <div class="inv-field-row"><span class="lbl-w">TELEPHONE</span>: ${h.consignee.tel}</div>
                    <div class="inv-field-row"><span class="lbl-w">FAX</span>: ${h.consignee.fax}</div>
                </td>
            </tr>
            <tr>
                <td style="vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">NOTIFY PARTY</span>: <b>${h.notify.company}</b></div>
                    <div class="inv-field-row"><span class="lbl-w">ADDRESS</span>: ${h.notify.address1}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.notify.address2}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.notify.address3}</div>
                    <div class="inv-field-row"><span class="lbl-w">TELEPHONE</span>: ${h.notify.tel}</div>
                    <div class="inv-field-row"><span class="lbl-w">FAX</span>: ${h.notify.fax}</div>
                </td>
                <td style="vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">BANK</span>: ${h.bank}</div>
                    <div class="inv-field-row"><span class="lbl-w">L / C NO.</span>: ${h.lc_no}</div>
                    <div class="inv-field-row"><span class="lbl-w">SHIPPED BY</span>: ${h.shipped_by}</div>
                    <div class="inv-field-row"><span class="lbl-w">SHIPMENT TERM</span>: ${h.shipment_term}</div>
                    <div class="inv-field-row"><span class="lbl-w">PAYMENT TERM</span>: ${h.payment_term}</div>
                </td>
            </tr>
            <tr>
                <td style="vertical-align:top; border-bottom:none;">
                    <div class="inv-field-row"><span class="lbl-w2">DEPARTURE DATE</span>: ${h.shipment_date}</div>
                    <div class="inv-field-row"><span class="lbl-w2">PORT OF LOADING</span>: ${h.port_loading}</div>
                </td>
                <td style="vertical-align:top; border-bottom:none;">
                    <div class="inv-field-row"><span class="lbl-w2">PORT OF DISCHARGE</span>: ${h.port_discharge}</div>
                    <div class="inv-field-row"><span class="lbl-w2">PLACE OF DESTINATION</span>: ${h.place_destination}</div>
                </td>
            </tr>
        </table>`;
    } else {
        const invTo = (formCode === 'INVCFORM9' && h.notify && h.notify.company) ? h.notify : h.consignee;
        const taxIdLeft  = (formCode === 'INVCFORM2' || formCode === 'INVCFORM7' || formCode === 'INVCFORM9') ? `<div class="inv-field-row"><span class="lbl-w">TAX ID.</span>: ${h.tax_id}</div>` : '';
        const taxIdRight = (formCode !== 'INVCFORM2' && formCode !== 'INVCFORM7' && formCode !== 'INVCFORM9') ? `<div class="inv-field-row"><span class="lbl-w">TAX ID.</span>: ${h.tax_id} ${h.branch ? '- ' + h.branch : ''}</div>` : '';

        partyAndLogisticHtml = `
        <table class="inv-box-table">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">SHIP TO</span>: <b>${h.consignee.company}</b></div>
                    <div class="inv-field-row"><span class="lbl-w">ADDRESS</span>: ${h.consignee.address1}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address2}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address3}</div>
                    <div class="inv-field-row"><span class="lbl-w">TELEPHONE</span>: ${h.consignee.tel}</div>
                    <div class="inv-field-row"><span class="lbl-w">FAX</span>: ${h.consignee.fax}</div>
                    ${taxIdLeft}
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">INVOICE TO</span>: <b>${invTo.company}</b></div>
                    <div class="inv-field-row"><span class="lbl-w">ADDRESS</span>: ${invTo.address1}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${invTo.address2}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${invTo.address3}</div>
                    <div class="inv-field-row"><span class="lbl-w">TELEPHONE</span>: ${invTo.tel}</div>
                    <div class="inv-field-row"><span class="lbl-w">FAX</span>: ${invTo.fax}</div>
                    ${taxIdRight}
                </td>
            </tr>
            <tr>
                <td style="vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w">BANK</span>: ${h.bank}</div>
                    <div class="inv-field-row"><span class="lbl-w">L / C NO.</span>: ${h.lc_no}</div>
                    <div class="inv-field-row"><span class="lbl-w">SHIPPED BY</span>: ${h.shipped_by}</div>
                    <div class="inv-field-row"><span class="lbl-w">SHIPMENT TERM</span>: ${h.shipment_term}</div>
                </td>
                <td style="vertical-align:top;">
                    <div class="inv-field-row"><span class="lbl-w2">DEPARTURE DATE</span>: ${h.shipment_date}</div>
                    <div class="inv-field-row"><span class="lbl-w2">PORT OF LOADING</span>: ${h.port_loading}</div>
                    <div class="inv-field-row"><span class="lbl-w2">PORT OF DISCHARGE</span>: ${h.port_discharge}</div>
                    <div class="inv-field-row"><span class="lbl-w2">PLACE OF DESTINATION</span>: ${h.place_destination}</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="border-bottom:none;">
                    <div class="inv-field-row"><span class="lbl-w">PAYMENT TERM</span>: ${h.payment_term}</div>
                    ${(formCode === 'INVCFORM1' || formCode === 'INVCFORM3' || formCode === 'INVCFORM4') ? 
                        `<div class="inv-field-row"><span class="lbl-w">SHIPPING MARK</span>: ${h.shipping_marks.join(' ')}</div>` : ''}
                </td>
            </tr>
        </table>`;
    }

    // 6. สร้างหัวตารางรายการสินค้า (Table Header)
    let theadHtml = '';
    if (formCode === 'INVCFORM4') {
        theadHtml = `
        <tr>
            <th rowspan="2" style="width:5%;">NO.</th>
            <th rowspan="2" style="width:45%;">DESCRIPTION</th>
            <th rowspan="2" style="width:12%;">NO. OF<br>PACKAGE</th>
            <th colspan="2" style="width:18%;">QUANTITY</th>
            <th rowspan="2" style="width:9%;">PRICE</th>
            <th rowspan="2" style="width:11%;">AMOUNT</th>
        </tr>
        <tr class="inv-th-sub">
            <th style="width:8%;">Pcs.</th>
            <th style="width:10%;">${weightUnit}</th>
        </tr>`;
    } else if (formCode === 'INVCFORM5') {
        theadHtml = `
        <tr>
            <th style="width:5%;">NO.</th>
            <th style="width:12%;">PRODUCT NO.</th>
            <th style="width:34%;">DESCRIPTION</th>
            <th style="width:13%;">CONTAINER NO.</th>
            <th style="width:9%;">NO. OF<br>PACKAGE</th>
            <th style="width:10%;">QUANTITY</th>
            <th style="width:7%;">PRICE</th>
            <th style="width:10%;">AMOUNT</th>
        </tr>`;
    } else if (formCode === 'INVCFORM6') {
        theadHtml = `
        <tr>
            <th style="width:5%;">NO.</th>
            <th style="width:41%;">DESCRIPTION</th>
            <th style="width:10%;">NO. OF<br>PACKAGE</th>
            <th style="width:10%;">GROSS<br>WEIGHT<br>(${weightUnit})</th>
            <th style="width:10%;">NET<br>WEIGHT<br>(${weightUnit})</th>
            <th style="width:7%;">CIF/CFR<br>PRICE<br>${s.currency}</th>
            <th style="width:7%;">FOB<br>PRICE<br>${s.currency}</th>
            <th style="width:10%;">AMOUNT<br>${s.currency}</th>
        </tr>`;
    } else if (formCode === 'INVCFORM7' || formCode === 'INVCFORM8') {
        theadHtml = `
        <tr>
            <th style="width:5%;">NO.</th>
            <th style="width:7%;">SKID<br>NO.</th>
            <th style="width:16%;">PO NO.<br>ITEM</th>
            <th style="width:34%;">DESCRIPTION</th>
            <th style="width:10%;">NO. OF<br>PACKAGE</th>
            <th style="width:10%;">QUANTITY<br>(${weightUnit})</th>
            <th style="width:8%;">PRICE</th>
            <th style="width:10%;">AMOUNT</th>
        </tr>`;
    } else {
        theadHtml = `
        <tr>
            <th style="width:5%;">NO.</th>
            <th style="width:55%;">DESCRIPTION</th>
            <th style="width:11%;">NO. OF<br>PACKAGE</th>
            <th style="width:11%;">QUANTITY<br>(${weightUnit})</th>
            <th style="width:8%;">PRICE</th>
            <th style="width:10%;">AMOUNT</th>
        </tr>`;
    }

    // คำนวณยอดรวมทั้งหมดของเอกสาร
    let totalPkg = 0, totalPcs = 0, totalNetWt = 0, totalGrossWt = 0;
    items.forEach(it => {
        totalPkg     += it.package;
        totalPcs     += it.net_piece;
        totalNetWt   += it.net_weight;
        totalGrossWt += it.gross_weight;
    });

    const tableTotalAmt = isLocal ? s.subtotal_amount : s.grand_total;

    // กล่องสรุปยอดด้านล่าง (Summary Block)
    let summaryBlockHtml = '';
    if (!hideFooterBox) {
        if (isLocal) {
            summaryBlockHtml = `
            <table class="inv-summary-table">
                <tr><td style="width:82%;">TRANSPORTATION CHARGE</td><td style="width:6%;">${s.currency}</td><td class="tr" style="width:12%;">${fmtNum(s.transportation)}</td></tr>
                <tr><td>DISCOUNT</td><td>${s.currency}</td><td class="tr">${fmtNum(s.discount)}</td></tr>
                <tr class="top-line"><td>SUBTOTAL AMOUNT</td><td>${s.currency}</td><td class="tr">${fmtNumZero(s.subtotal_amount)}</td></tr>
                <tr><td>VALUE ADD TAX &nbsp;&nbsp;&nbsp; ${fmtNumZero(s.tax_percent, 0)} %</td><td>${s.currency}</td><td class="tr">${fmtNum(s.tax_amount)}</td></tr>
                <tr class="bold-row"><td>GRAND TOTAL AMOUNT</td><td>${s.currency}</td><td class="tr double-underline">${fmtNumZero(s.grand_total)}</td></tr>
                <tr><td colspan="3" class="tc" style="padding-top:4px;"><b>${s.amount_in_words}</b></td></tr>
            </table>`;
        } else if (formCode === 'INVCFORM6') {
            const insVal = withoutInsurance ? '' : fmtNum(s.insurance);
            summaryBlockHtml = `
            <table class="inv-summary-table">
                <tr><td style="width:88%;">FREIGHT CHARGE</td><td class="tr" style="width:12%;">${fmtNum(s.oversea_freight)}</td></tr>
                <tr><td>INSURANCE PREMIUM</td><td class="tr">${insVal}</td></tr>
                <tr class="bold-row"><td>GRAND TOTAL AMOUNT &nbsp;&nbsp;&nbsp;&nbsp; ${h.shipment_term}</td><td class="tr double-underline">${fmtNumZero(s.grand_total)}</td></tr>
                <tr><td colspan="2" class="tc" style="padding-top:4px;"><b>${s.amount_in_words}</b></td></tr>
            </table>`;
        } else {
            const cfrText = (formCode === 'INVCFORM3') ? '<span style="float:right; margin-right:60px;">CFR BREAKDOWN</span>' : '';
            const insVal  = withoutInsurance ? '' : fmtNum(s.insurance);
            const soncapRow = (formCode === 'INVCFORM1' || formCode === 'INVCFORM3')
                ? `<tr><td>SONCAP CERTIFICATE CHARGE</td><td>${s.currency}</td><td class="tr">${fmtNum(s.certificate)}</td></tr>` : '';

            summaryBlockHtml = `
            <table class="inv-summary-table">
                <tr><td style="width:82%;">TRANSPORTATION CHARGE ${cfrText}</td><td style="width:6%;">${s.currency}</td><td class="tr" style="width:12%;">${fmtNum(s.transportation)}</td></tr>
                <tr><td>DISCOUNT</td><td>${s.currency}</td><td class="tr">${fmtNum(s.discount)}</td></tr>
                <tr class="top-line"><td>SUBTOTAL AMOUNT</td><td>${s.currency}</td><td class="tr">${fmtNumZero(s.grand_total)}</td></tr>
                <tr><td>SUBTOTAL AMOUNT &nbsp;&nbsp; ${h.fob_value || 'FOB ' + h.port_loading}</td><td>${s.currency}</td><td class="tr">${fmtNumZero(s.subtotal_amount)}</td></tr>
                <tr><td>FREIGHT CHARGE</td><td>${s.currency}</td><td class="tr">${fmtNum(s.oversea_freight)}</td></tr>
                <tr><td>INSURANCE PREMIUM</td><td>${s.currency}</td><td class="tr">${insVal}</td></tr>
                ${soncapRow}
                <tr class="bold-row"><td>GRAND TOTAL AMOUNT &nbsp;&nbsp;&nbsp;&nbsp; ${h.shipment_term}</td><td>${s.currency}</td><td class="tr double-underline">${fmtNumZero(s.grand_total)}</td></tr>
                <tr><td colspan="3" class="tc" style="padding-top:4px;"><b>${s.amount_in_words}</b></td></tr>
            </table>`;
        }
    }

    const originFooterText = (formCode === 'INVCFORM6')
        ? 'COUNTRY OF ORIGIN, ACQUISITION AND SHIPMENT : THAILAND'
        : 'COUNTRY OF ORIGIN THAILAND';

    const remarkSection = (!hideFooterBox) ? `
        <div class="inv-remark-box">
            <div>REMARK &nbsp;:</div>
            ${h.remarks.map(r => `<div style="padding-left:55px;">${r}</div>`).join('')}
        </div>` : '';

    const guideHtml = showPreprintGuide ? `
        <div class="inv-logo-guide">
            <strong>MAT</strong>
            <span>MEYER ALUMINIUM (THAILAND) CO., LTD.</span>
            <span>(พื้นที่ Pre-print 5.4 cm — จะถูกซ่อนตอนสั่งพิมพ์จริง)</span>
        </div>
        <div class="inv-original-guide">ORIGINAL</div>
    ` : '';

    // 7. วนลูปสร้างแต่ละหน้า
    let allPagesHtml = '';
    let lastEndCustomerPO = null;

    pages.forEach((pageObj, pIdx) => {
        const isLastPage  = (pIdx === totalPages - 1);
        const showSummary = pageObj.showSummary;
        const pageNoStr   = `Page ${pIdx + 1} of ${totalPages}`;
        let tbodyHtml     = '';

        if (['INVCFORM2', 'INVCFORM5', 'INVCFORM6', 'INVCFORM7', 'INVCFORM8'].includes(formCode) && h.shipping_marks.length > 0) {
            if (formCode === 'INVCFORM7' || formCode === 'INVCFORM8') {
                tbodyHtml += `<tr><td colspan="${colCount}" style="padding:3px 4px;">SHIPPING MARK : ${h.shipping_marks.join(' ')}</td></tr>`;
            } else {
                const markLines = h.shipping_marks.map(m => `<div style="padding-left:80px; font-weight:bold;">${m}</div>`).join('');
                tbodyHtml += `<tr><td colspan="${colCount}" style="border-bottom:1px solid #000; padding:3px 4px;">SHIPPING MARK :${markLines}</td></tr>`;
            }
        }

        pageObj.pageItems.forEach((it, idx) => {
            const globalIdx = pageObj.startIndex + idx;
            const rowNo = String(globalIdx + 1).padStart(3, '0');

            if (formCode === 'INVCFORM9') {
                const groupKey = it.end_customer_po || it.customer_part_no || String(globalIdx);
                if (lastEndCustomerPO !== groupKey) {
                    lastEndCustomerPO = groupKey;
                    const rawPO   = (it.end_customer_po || '').trim();
                    const rawSkid = (it.skid_no || '').trim();
                    const poText   = rawPO ? (/^PO/i.test(rawPO) ? rawPO : `PO.NO.${rawPO}`) : '';
                    const skidText = rawSkid ? (/^NO/i.test(rawSkid) ? rawSkid : `NO. ${rawSkid}`) : '';

                    const line1 = it.end_customer_name ? `<div>${it.end_customer_name}</div>` : '';
                    const line2 = poText ? `<div>${poText}</div>` : '';
                    const line3 = (it.place_destination || h.place_destination) ? `<div>${it.place_destination || h.place_destination}</div>` : '';
                    const line4 = skidText ? `<div>${skidText}</div>` : '';
                    const topBorder = (idx === 0) ? '' : 'border-top:1px solid #000;';
                    tbodyHtml += `<tr><td colspan="${colCount}" style="${topBorder} border-bottom:1px solid #000; padding:2px 4px;">SHIPPING MARK :<div style="padding-left:85px; font-weight:bold; line-height:1.15;">${line1}${line2}${line3}${line4}</div></td></tr>`;
                }
            }

            const priceDec = (formCode === 'INVCFORM1' || formCode === 'INVCFORM3' || formCode === 'INVCFORM4' || formCode === 'INVCFORM6') ? 3 : 4;
            const poLine = it.po_no ? `P.O. NO.: ${it.po_no}${it.po_item ? ' - ' + it.po_item : ''}` : '';
            const partLine = it.customer_part_no ? `CUST. PART NO.: ${it.customer_part_no}` : '';
            const skidText = (formCode === 'INVCFORM2' || formCode === 'INVCFORM6') ? `<span style="float:right; margin-right:30px;">SKID NO.: ${it.skid_no}</span>` : '';

            if (formCode === 'INVCFORM4') {
                tbodyHtml += `
                <tr>
                    <td class="tc">${rowNo}</td>
                    <td><b>${it.description}</b>${skidText}<br>${poLine} <span style="float:right;">${partLine}</span></td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNum(it.net_piece, 0)}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, priceDec)}</td>
                    <td class="tr">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM5') {
                // เอา P.O. NO ออกตามที่ต้องการ
                tbodyHtml += `
                <tr class="f5-row">
                    <td class="tc">${rowNo}</td>
                    <td class="tc">${it.product_no}</td>
                    <td style="font-size:9.5px; line-height:1.2;"><b>${it.description}</b></td>
                    <td class="tc">${it.container_no}</td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, priceDec)}</td>
                    <td class="tr">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM6') {
                // เอา CUST. PART NO: ใส่ใต้ SKID NO: ด้านขวา
                const showAmt = isCustoms ? '' : fmtNumZero(it.amount, 2);
                const f6SkidText = `SKID NO.: ${it.skid_no || ''}`;
                const f6PartText = it.customer_part_no ? `CUST. PART NO.: ${it.customer_part_no}` : '';
                tbodyHtml += `
                <tr>
                    <td class="tc">${rowNo}</td>
                    <td>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div style="width:62%;"><b>${it.description}</b></div>
                            <div style="width:38%; text-align:left; white-space:nowrap;">${f6SkidText}</div>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-top:1px;">
                            <div style="width:62%;">${poLine}</div>
                            <div style="width:38%; text-align:left; white-space:nowrap;">${f6PartText}</div>
                        </div>
                    </td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.gross_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, 3)}</td>
                    <td class="tr">${fmtNum(it.fob_price, 3)}</td>
                    <td class="tr">${showAmt}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM7' || formCode === 'INVCFORM8') {
                const f7TopBorder = (idx === 0) ? 'border-top:1px solid #000;' : '';
                const f7BottomBorder = 'border-bottom:1px solid #000;';
                tbodyHtml += `
                <tr>
                    <td class="tc" style="${f7TopBorder} ${f7BottomBorder}">${rowNo}</td>
                    <td class="tc" style="${f7TopBorder} ${f7BottomBorder}">${it.skid_no}</td>
                    <td class="tc" style="${f7TopBorder} ${f7BottomBorder}">${it.po_no}${it.po_item ? ' / ' + it.po_item : ''}</td>
                    <td style="${f7TopBorder} ${f7BottomBorder}"><b>${it.description}</b></td>
                    <td class="tc" style="${f7TopBorder} ${f7BottomBorder}">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr" style="${f7TopBorder} ${f7BottomBorder}">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr" style="${f7TopBorder} ${f7BottomBorder}">${fmtNumZero(it.invoice_price, 4)}</td>
                    <td class="tr" style="${f7TopBorder} ${f7BottomBorder}">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM1') {
                const customsCodeVal = (it.customs_code || it.hs_code || '').trim();
                const customsCodeHtml = customsCodeVal
                    ? `CUSTOMS CODE : ${customsCodeVal}`
                    : '';

                const poRef = (it.po_ref || it.end_customer_po || '').trim();
                const poRefText = poRef ? `(${poRef}) ` : '';
                const poNumText = it.po_no
                    ? `P.O. NO. ${poRefText}${it.po_no}${it.po_item ? ' - ' + it.po_item : ''}`
                    : (poRef ? `P.O. NO. (${poRef})` : '');

                const partText = it.customer_part_no
                    ? `CUST. PART NO. ${it.customer_part_no}`
                    : '';

                const leftWidth  = customsCodeVal ? '66%' : '100%';
                const rightWidth = customsCodeVal ? '34%' : '0%';

                tbodyHtml += `
                <tr>
                    <td class="tc">${rowNo}</td>
                    <td>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div style="width:${leftWidth};"><b>${it.description}</b></div>
                            ${customsCodeVal ? `<div style="width:${rightWidth}; text-align:left; white-space:nowrap;">${customsCodeHtml}</div>` : ''}
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-top:1px;">
                            <div style="width:66%;">${poNumText}</div>
                            <div style="width:34%; text-align:left; white-space:nowrap;">${partText}</div>
                        </div>
                    </td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, priceDec)}</td>
                    <td class="tr">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            } else {
                const hasRowLine = (formCode === 'INVCFORM2' || formCode === 'INVCFORM9');
                const itemBottomBorder = hasRowLine ? 'border-bottom:1px solid #000;' : '';
                const cellPad = hasRowLine ? 'padding:2px 5px;' : '';
                tbodyHtml += `
                <tr>
                    <td class="tc" style="${itemBottomBorder} ${cellPad}">${rowNo}</td>
                    <td style="${itemBottomBorder} ${cellPad}"><b>${it.description}</b>${skidText}<br>${poLine} <span style="float:right;">${partLine}</span></td>
                    <td class="tc" style="${itemBottomBorder} ${cellPad}">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr" style="${itemBottomBorder} ${cellPad}">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr" style="${itemBottomBorder} ${cellPad}">${fmtNumZero(it.invoice_price, priceDec)}</td>
                    <td class="tr" style="${itemBottomBorder} ${cellPad}">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            }

            if (showOrigin && it.origin_remarks && it.origin_remarks.length > 0) {
                it.origin_remarks.forEach(txt => {
                    const origBottomBorder = (formCode === 'INVCFORM2' || formCode === 'INVCFORM9') ? 'border-bottom:1px solid #000;' : '';
                    tbodyHtml += `<tr><td colspan="${colCount}" style="font-size:8.2px; padding:1.5px 5px; white-space:normal; line-height:1.15; ${origBottomBorder}">${txt}</td></tr>`;
                });
            }
        });

        let totalRowHtml = '';
        if (showSummary && !hideFooterBox) {
            if (formCode === 'INVCFORM4') {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="2">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalPcs, 0)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(tableTotalAmt, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM6') {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="2">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalGrossWt, 2)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(tableTotalAmt, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM7' || formCode === 'INVCFORM8' || formCode === 'INVCFORM5') {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="4">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(tableTotalAmt, 2)}</td>
                </tr>`;
            } else {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="2">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(tableTotalAmt, 2)}</td>
                </tr>`;
            }
        }

        const expandItemsTable = (!showSummary || hideFooterBox);
        const pageBreakClass   = (!isLastPage) ? 'inv-page-break' : '';

        const verticalFillerTable = expandItemsTable ? `
            <table class="inv-filler-table">
                <tr>${fillerCellsHtml}</tr>
            </table>` : '';

        allPagesHtml += `
        <div class="inv-page ${pageBreakClass}">
            <div class="inv-body-frame">
                <div class="inv-preprint-header">
                    ${guideHtml}
                    <div class="inv-title-block">
                        <div class="inv-title-en">${docTitle}</div>
                        <div class="inv-title-th">ใบแจ้งหนี้ / ใบกำกับภาษี</div>
                    </div>
                    <table class="inv-meta-table">
                        <tr><td style="width:98px;"><b>INVOICE NO.</b></td><td>: <b>${h.invoice_no}</b></td></tr>
                        <tr><td>INVOICE DATE</td><td>: ${h.invoice_date}</td></tr>
                        <tr><td>PAGE NO.</td><td>: ${pageNoStr}</td></tr>
                        <tr><td>MATERIAL IN</td><td>: ${h.material_in}</td></tr>
                    </table>
                </div>

                <div class="inv-top-section">
                    ${partyAndLogisticHtml}
                </div>

                <div class="${expandItemsTable ? 'inv-middle-expand' : 'inv-middle-compact'}">
                    <table class="inv-items-table">
                        <thead>${theadHtml}</thead>
                        <tbody>
                            ${tbodyHtml}
                            ${totalRowHtml}
                        </tbody>
                    </table>
                    ${verticalFillerTable}
                </div>

                ${(showSummary && !hideFooterBox) ? `
                <div class="inv-summary-remark-wrap">
                    ${summaryBlockHtml}
                    ${remarkSection}
                </div>` : ''}

                <div class="inv-bottom-section">
                    <div class="inv-cert-box">
                        <div class="inv-cert-inner">CERTIFICATION</div>
                        <div class="inv-sig-grid">
                            <div class="inv-sig-col">
                                <div>DELIVERED BY ..................................</div>
                                <div style="margin-top:8px;">DATE ..................................</div>
                            </div>
                            <div class="inv-sig-col">
                                <div>RECEIVED BY ...................................</div>
                                <div style="margin-top:8px;">DATE ..................................</div>
                            </div>
                            <div class="inv-sig-col">
                                <div>AUTHORIZED SIGNATURE .......................</div>
                                <div style="margin-top:8px;">DATE ..................................</div>
                            </div>
                        </div>
                        <div class="inv-bottom-origin">${originFooterText}</div>
                        <div class="inv-bottom-cert">WE HEREBY CERTIFY THAT THIS INVOICE IS TRUE AND CORRECT AND IS THE ONLY ONE ISSUED FOR MERCHANDISE LISTED ABOVE</div>
                    </div>
                </div>
            </div>
        </div>`;
    });

    return `
    <style>
        .inv-page {
            box-sizing: border-box;
            position: relative;
            width: 210mm;
            height: 279.4mm;          /* 11 นิ้วพอดีกระดาษต่อเนื่อง เหมือน Packing List */
            padding: 8mm 4mm 4mm 4mm; /* เว้นขอบบน 8mm กันเครื่อง Dot Matrix ตัดกรอบบน */
            overflow: hidden;
            background: #fff;
            font-family: 'Arial', 'Tahoma', sans-serif;
            font-size: 10.2px;
            color: #000;
            line-height: 1.25;
        }
        .inv-page-break {
            page-break-after: always;
            break-after: page;
        }

        /* กรอบสี่เหลี่ยมสีดำใหญ่ ครอบตั้งแต่หัวกระดาษลงไปถึงท้ายหน้า */
        .inv-body-frame {
            border: 1.5px solid #000;
            box-sizing: border-box;
            width: 100%;
            height: 260mm;
            display: flex;
            flex-direction: column;
        }

        /* โซน Pre-print ด้านบน (48mm + padding-top 8mm = 56mm) */
        .inv-preprint-header {
            position: relative;
            width: 100%;
            height: 48mm;
            flex: 0 0 auto;
            box-sizing: border-box;
        }
        .inv-logo-guide {
            position: absolute;
            top: 2mm;
            left: 2mm;
            width: 95mm;
            height: 44mm;
            border: 1px dashed #94a3b8;
            background: rgba(241, 245, 249, 0.55);
            color: #64748b;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding-left: 8mm;
            box-sizing: border-box;
            pointer-events: none;
        }
        .inv-logo-guide strong { font-size: 20px; color: #475569; letter-spacing: 1px; }
        .inv-logo-guide span { font-size: 9px; line-height: 1.35; }

        .inv-original-guide {
            position: absolute;
            top: 10mm;
            right: 14mm;
            font-size: 10px;
            font-weight: bold;
            color: #94a3b8;
            border: 1px dashed #cbd5e1;
            padding: 1px 6px;
        }

        .inv-title-block {
            position: absolute;
            top: 7mm;
            left: 0;
            right: 0;
            text-align: center;
        }
        .inv-title-en { font-size: 17px; font-weight: bold; letter-spacing: 0.6px; }
        .inv-title-th { font-size: 12.5px; font-weight: bold; margin-top: 2px; }

        .inv-meta-table {
            position: absolute;
            bottom: 3mm;
            right: 2mm;
            width: 76mm;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .inv-meta-table td { padding: 1px 2px; vertical-align: top; }

        .inv-top-section { flex: 0 0 auto; }
        .inv-middle-expand { flex: 1 1 auto; display: flex; flex-direction: column; min-height: 0; }
        .inv-middle-compact { flex: 0 0 auto; }
        .inv-summary-remark-wrap { flex: 1 1 auto; display: flex; flex-direction: column; min-height: 0; }
        .inv-bottom-section { flex: 0 0 auto; }

        .inv-box-table { width: 100%; table-layout: fixed; border-collapse: collapse; margin-bottom: 0; }
        .inv-box-table td { border: 1px solid #000; border-left: none; border-right: none; padding: 3px 6px; word-wrap: break-word; }
        .inv-box-table td + td { border-left: 1px solid #000; }
        .inv-field-row { margin-bottom: 1.5px; }
        .lbl-w  { display: inline-block; width: 92px; }
        .lbl-w2 { display: inline-block; width: 128px; }

        .inv-items-table { flex: 0 0 auto; width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 0; margin-top: 0; }
        .inv-items-table th {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            border-right: 1px solid #000;
            padding: 4px 3px;
            text-align: center;
            font-weight: bold;
            background: #fff;
            font-size: 9.2px;
        }
        /* เอาเฉพาะเส้นขอบขวาของคอลัมน์สุดท้ายในแถวแรกออก (ไม่ไปโดนคอลัมน์ lbs. ในแถวที่ 2 ของ INVCFORM4) */
        .inv-items-table thead tr:first-child th:last-child {
            border-right: none;
        }
        /* แถวที่ 2 ของหัวตาราง INVCFORM4 (Pcs. / lbs.) ไม่ต้องมี border-top ซ้ำกับเส้นใต้ QUANTITY */
        .inv-items-table thead tr.inv-th-sub th {
            border-top: none !important;
            border-bottom: 1.5px solid #000;
            border-right: 1px solid #000;
        }

        .inv-items-table td {
            border-right: 1px solid #000;
            padding: 2.5px 4px;
            vertical-align: top;
            word-wrap: break-word;
            font-size: 9.6px;
        }
        .inv-items-table td:last-child { border-right: none; }
        .inv-items-table tr.f5-row td { padding: 2px 3px; }
        .inv-items-table tr.bold-row td { border-top: 1.5px solid #000; border-bottom: 1.5px solid #000; font-weight: bold; }

        .inv-filler-table { flex: 1 1 auto; width: 100%; height: 100%; table-layout: fixed; border-collapse: collapse; margin-top: 0; border-bottom: 1px solid #000; }
        .inv-filler-table td { border-right: 1px solid #000; padding: 0; }
        .inv-filler-table td:last-child { border-right: none; }

        .inv-summary-table { flex: 0 0 auto; width: 100%; table-layout: fixed; border-collapse: collapse; border-bottom: 1px solid #000; border-top: 1px solid #000; }
        .inv-summary-table td { padding: 1.5px 6px; font-size: 9.8px; }
        .inv-summary-table tr.top-line td { border-top: 1px solid #000; border-bottom: 1px solid #000; }
        .inv-summary-table tr.bold-row td { font-weight: bold; }
        .double-underline { border-bottom: 3px double #000; }

        .inv-remark-box { flex: 1 1 auto; width: 100%; box-sizing: border-box; min-height: 36px; padding: 4px 6px; font-size: 9.5px; }

        .inv-cert-box { width: 100%; box-sizing: border-box; border-top: 1px solid #000; padding: 4px 0 3px 0; page-break-inside: avoid; }
        .inv-cert-inner { padding: 0 6px; font-size: 9.5px; }
        .inv-sig-grid { display: flex; justify-content: space-between; margin-top: 18px; text-align: center; padding: 0 6px; font-size: 9.2px; }
        .inv-sig-col { width: 32%; white-space: nowrap; }
        .inv-bottom-origin { width: 100%; text-align: center; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 2.5px 0; margin-top: 5px; font-weight: bold; font-size: 9.6px; box-sizing: border-box; }
        .inv-bottom-cert { text-align: center; font-size: 8.8px; padding: 2.5px 6px 0 6px; }
        .tc { text-align: center; } .tr { text-align: right; }

        @media screen {
            .inv-page-break {
                margin-bottom: 28px;
                border-bottom: 2px dashed #cbd5e1;
            }
        }
        @media print {
            .inv-logo-guide, .inv-original-guide {
                display: none !important;
            }
            .inv-page {
                height: 279.4mm;
                margin-bottom: 0;
            }
            .inv-body-frame {
                border: 1.5px solid #000;
                height: 260mm;
            }
            .inv-page-break {
                page-break-after: always;
                break-after: page;
                margin-bottom: 0;
                border-bottom: none;
            }
        }
    </style>

    ${allPagesHtml}`;
}