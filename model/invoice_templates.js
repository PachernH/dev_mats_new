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

    // 1. หัวเอกสาร (Title)
    const docTitle = (formCode === 'INVCFORM3') ? 'COMMERCIAL INVOICE' : 'INVOICE / TAX INVOICE';

    // 2. เงื่อนไขการแสดงผลตาม Form Code และ Doc Type
    const isCustoms     = (docType === 'CUSTOMS');
    const isLocal       = (formCode === 'INVCFORM4' || (formCode === 'INVCFORM1' && h.location === 'L'));
    const showNotifyBox = (formCode === 'INVCFORM8');
    const showOrigin    = isCustoms && (formCode === 'INVCFORM2' || formCode === 'INVCFORM9');
    const repeatMark    = (formCode === 'INVCFORM7' || formCode === 'INVCFORM9');
    const hideFooterBox = (formCode === 'INVCFORM8' || (formCode === 'INVCFORM6' && isCustoms));

    // กำหนดการแบ่งหน้า: INVCFORM5 บังคับ 12 แถวต่อหน้า
    const isForm5Paged = (formCode === 'INVCFORM5');
    const ITEMS_PER_PAGE = 12;
    let pages = [];

    if (isForm5Paged) {
        if (items.length === 0) {
            pages.push({ pageItems: [], startIndex: 0 });
        } else {
            for (let i = 0; i < items.length; i += ITEMS_PER_PAGE) {
                pages.push({
                    pageItems: items.slice(i, i + ITEMS_PER_PAGE),
                    startIndex: i
                });
            }
        }
    } else {
        pages.push({ pageItems: items, startIndex: 0 });
    }

    const totalPages = pages.length;

    // 3. สร้าง Header กล่องคู่ค้า & การขนส่ง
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
        const taxIdLeft  = (formCode === 'INVCFORM2') ? `<div class="inv-field-row"><span class="lbl-w">TAX ID.</span>: ${h.tax_id}</div>` : '';
        const taxIdRight = (formCode !== 'INVCFORM2') ? `<div class="inv-field-row"><span class="lbl-w">TAX ID.</span>: ${h.tax_id} ${h.branch ? '- ' + h.branch : ''}</div>` : '';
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
                    <div class="inv-field-row"><span class="lbl-w">INVOICE TO</span>: <b>${h.consignee.company}</b></div>
                    <div class="inv-field-row"><span class="lbl-w">ADDRESS</span>: ${h.consignee.address1}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address2}</div>
                    <div class="inv-field-row"><span class="lbl-w"></span>: ${h.consignee.address3}</div>
                    <div class="inv-field-row"><span class="lbl-w">TELEPHONE</span>: ${h.consignee.tel}</div>
                    <div class="inv-field-row"><span class="lbl-w">FAX</span>: ${h.consignee.fax}</div>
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

    // 4. สร้างหัวตารางรายการสินค้า (Table Header)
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
        <tr>
            <th style="width:8%;">Pcs.</th>
            <th style="width:10%;">kg.</th>
        </tr>`;
    } else if (formCode === 'INVCFORM5') {
        theadHtml = `
        <tr>
            <th style="width:5%;">NO.</th>
            <th style="width:13%;">PRODUCT NO.</th>
            <th style="width:32%;">DESCRIPTION</th>
            <th style="width:13%;">CONTAINER NO.</th>
            <th style="width:10%;">NO. OF<br>PACKAGE</th>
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
            <th style="width:10%;">GROSS<br>WEIGHT<br>(kg.)</th>
            <th style="width:10%;">NET<br>WEIGHT<br>(kg.)</th>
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
            <th style="width:10%;">QUANTITY<br>(kg.)</th>
            <th style="width:8%;">PRICE</th>
            <th style="width:10%;">AMOUNT</th>
        </tr>`;
    } else {
        theadHtml = `
        <tr>
            <th style="width:5%;">NO.</th>
            <th style="width:55%;">DESCRIPTION</th>
            <th style="width:11%;">NO. OF<br>PACKAGE</th>
            <th style="width:11%;">QUANTITY<br>(kg.)</th>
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

    // กล่องสรุปยอดด้านล่าง (Summary Block)
    let summaryBlockHtml = '';
    if (!hideFooterBox && formCode !== 'INVCFORM9') {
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
                <tr class="top-line"><td>SUBTOTAL AMOUNT</td><td>${s.currency}</td><td class="tr">${fmtNumZero(s.subtotal_amount)}</td></tr>
                <tr><td>SUBTOTAL AMOUNT &nbsp;&nbsp; ${h.fob_value || 'FOB ' + h.port_loading}</td><td>${s.currency}</td><td class="tr">${fmtNum(s.fob_subtotal)}</td></tr>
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

    const remarkSection = (!hideFooterBox && formCode !== 'INVCFORM9') ? `
        <div class="inv-remark-box">
            <div>REMARK &nbsp;:</div>
            ${h.remarks.map(r => `<div style="padding-left:55px;">${r}</div>`).join('')}
        </div>` : '';

    // 5. วนลูปสร้างแต่ละหน้า
    let allPagesHtml = '';
    pages.forEach((pageObj, pIdx) => {
        const isLastPage = (pIdx === totalPages - 1);
        const pageNoStr  = `Page ${pIdx + 1} of ${totalPages}`;
        let tbodyHtml    = '';

        // Shipping Mark บนหัวตาราง
        if (['INVCFORM2', 'INVCFORM5', 'INVCFORM6', 'INVCFORM8'].includes(formCode) && h.shipping_marks.length > 0) {
            const markLines = h.shipping_marks.map(m => `<div style="padding-left:80px; font-weight:bold;">${m}</div>`).join('');
            tbodyHtml += `<tr><td colspan="8" style="border-bottom:1px solid #000; padding:3px 4px;">SHIPPING MARK :${markLines}</td></tr>`;
        }

        // วาดรายการสินค้าของหน้านั้นๆ
        pageObj.pageItems.forEach((it, idx) => {
            const globalIdx = pageObj.startIndex + idx;
            const rowNo = String(globalIdx + 1).padStart(3, '0');

            if (repeatMark) {
                const subMark = (formCode === 'INVCFORM7' || formCode === 'INVCFORM9')
                    ? `<div style="padding-left:80px; font-weight:bold;">${it.customer_part_no || ''}<br>${h.place_destination || ''}</div>`
                    : '';
                const topBorder = (idx === 0) ? '' : 'border-top:1px solid #000;';
                tbodyHtml += `<tr><td colspan="8" style="${topBorder} border-bottom:1px solid #000; padding:3px 4px;">SHIPPING MARK :${subMark}</td></tr>`;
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
                tbodyHtml += `
                <tr class="f5-row">
                    <td class="tc">${rowNo}</td>
                    <td class="tc">${it.product_no}</td>
                    <td><b>${it.description}</b>${poLine ? ' (' + poLine + ')' : ''}</td>
                    <td class="tc">${it.container_no}</td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, priceDec)}</td>
                    <td class="tr">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM6') {
                const showAmt = isCustoms ? '' : fmtNumZero(it.amount, 2);
                tbodyHtml += `
                <tr>
                    <td class="tc">${rowNo}</td>
                    <td><b>${it.description}</b>${skidText}<br>${poLine} <span style="float:right;">${partLine}</span></td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.gross_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, 3)}</td>
                    <td class="tr">${fmtNum(it.fob_price, 3)}</td>
                    <td class="tr">${showAmt}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM7' || formCode === 'INVCFORM8') {
                tbodyHtml += `
                <tr>
                    <td class="tc">${rowNo}</td>
                    <td class="tc">${it.skid_no}</td>
                    <td class="tc">${it.po_no}${it.po_item ? ' / ' + it.po_item : ''}</td>
                    <td><b>${it.description}</b></td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, 4)}</td>
                    <td class="tr">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            } else {
                tbodyHtml += `
                <tr>
                    <td class="tc">${rowNo}</td>
                    <td><b>${it.description}</b>${skidText}<br>${poLine} <span style="float:right;">${partLine}</span></td>
                    <td class="tc">${fmtNum(it.package, 0)} ${it.uom}</td>
                    <td class="tr">${fmtNumZero(it.net_weight, 2)}</td>
                    <td class="tr">${fmtNumZero(it.invoice_price, priceDec)}</td>
                    <td class="tr">${fmtNumZero(it.amount, 2)}</td>
                </tr>`;
            }

            if (showOrigin && it.origin_remarks && it.origin_remarks.length > 0) {
                it.origin_remarks.forEach(txt => {
                    tbodyHtml += `<tr><td colspan="8" style="font-size:9px; padding:2px 6px; border-top:1px solid #000;">${txt}</td></tr>`;
                });
            }
        });

        // เติมแถวว่างสำหรับ INVCFORM5:
        // - หน้าปกติ (!isLastPage) เติมให้ครบ 12 แถว
        // - หน้าสุดท้าย (isLastPage) เติมให้ครบแค่ 5 แถว เพื่อเหลือพื้นที่พอดีสำหรับ TOTAL + Summary + REMARK + CERTIFICATION ในหน้าเดียว
        if (isForm5Paged) {
            const targetRows = isLastPage ? 5 : ITEMS_PER_PAGE;
            const emptyRowsCount = Math.max(0, targetRows - pageObj.pageItems.length);
            for (let e = 0; e < emptyRowsCount; e++) {
                tbodyHtml += `
                <tr class="f5-empty-row">
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>`;
            }
        }

        // แถว TOTAL (แสดงเฉพาะหน้าสุดท้าย)
        let totalRowHtml = '';
        if (isLastPage && !hideFooterBox) {
            if (formCode === 'INVCFORM4') {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="2">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalPcs, 0)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(s.total_amount, 2)}</td>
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
                    <td class="tr">${fmtNumZero(s.total_amount, 2)}</td>
                </tr>`;
            } else if (formCode === 'INVCFORM7' || formCode === 'INVCFORM5') {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="4">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(s.total_amount, 2)}</td>
                </tr>`;
            } else if (formCode !== 'INVCFORM9') {
                totalRowHtml = `
                <tr class="bold-row">
                    <td colspan="2">TOTAL</td>
                    <td class="tc">${fmtNumZero(totalPkg, 0)}</td>
                    <td class="tr">${fmtNumZero(totalNetWt, 2)}</td>
                    <td class="tc">-</td>
                    <td class="tr">${fmtNumZero(s.total_amount, 2)}</td>
                </tr>`;
            }
        }

        const needCertTopLine = (formCode === 'INVCFORM8' || formCode === 'INVCFORM9' || (isForm5Paged && !isLastPage));
        const certTopBorderClass = needCertTopLine ? 'inv-cert-top-line' : '';
        const pageBreakClass = (!isLastPage) ? 'inv-page-break' : '';

        allPagesHtml += `
        <div class="inv-doc ${pageBreakClass}">
            <div class="inv-title-block">
                <div class="inv-title-en">${docTitle}</div>
                <div class="inv-title-th">ใบแจ้งหนี้ / ใบกำกับภาษี</div>
            </div>

            <div class="inv-meta-wrap">
                <table class="inv-meta-table">
                    <tr><td style="width:110px;"><b>INVOICE NO.</b></td><td>: <b>${h.invoice_no}</b></td></tr>
                    <tr><td>INVOICE DATE</td><td>: ${h.invoice_date}</td></tr>
                    <tr><td>PAGE NO.</td><td>: ${pageNoStr}</td></tr>
                    <tr><td>MATERIAL IN</td><td>: ${h.material_in}</td></tr>
                </table>
            </div>

            ${partyAndLogisticHtml}

            <table class="inv-items-table">
                <thead>${theadHtml}</thead>
                <tbody>
                    ${tbodyHtml}
                    ${totalRowHtml}
                </tbody>
            </table>

            ${isLastPage ? summaryBlockHtml : ''}
            ${isLastPage ? remarkSection : ''}

            <div class="inv-cert-box ${certTopBorderClass}">
                <div class="inv-cert-inner">CERTIFICATION</div>
                <div class="inv-sig-grid">
                    <div class="inv-sig-col">
                        <div>DELIVERED BY ...........................................</div>
                        <div style="margin-top:8px;">DATE ......................................</div>
                    </div>
                    <div class="inv-sig-col">
                        <div>RECEIVED BY ............................................</div>
                        <div style="margin-top:8px;">DATE ......................................</div>
                    </div>
                    <div class="inv-sig-col">
                        <div>AUTHORIZED SIGNATURE ....................................</div>
                        <div style="margin-top:8px;">DATE ......................................</div>
                    </div>
                </div>
                <div class="inv-bottom-origin">${originFooterText}</div>
                <div class="inv-bottom-cert">WE HEREBY CERTIFY THAT THIS INVOICE IS TRUE AND CORRECT AND IS THE ONLY ONE ISSUED FOR MERCHANDISE LISTED ABOVE</div>
            </div>
        </div>`;
    });

    return `
    <style>
        .inv-doc { font-family: 'Tahoma', 'Arial', sans-serif; font-size: 10.5px; color: #000; line-height: 1.32; }
        .inv-page-break { page-break-after: always; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px dashed #cbd5e1; }
        @media print {
            .inv-page-break { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
        }
        .inv-title-block { text-align: center; margin-bottom: 4px; }
        .inv-title-en { font-size: 18px; font-weight: bold; letter-spacing: 0.5px; }
        .inv-title-th { font-size: 13px; font-weight: bold; }
        .inv-meta-wrap { display: flex; justify-content: flex-end; margin-bottom: 4px; }
        .inv-meta-table { width: 260px; font-size: 10.5px; }
        .inv-meta-table td { padding: 1px 2px; }
        
        .inv-box-table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        .inv-box-table td { border: 1px solid #000; padding: 3px 6px; }
        .inv-field-row { margin-bottom: 1.5px; }
        .lbl-w  { display: inline-block; width: 95px; }
        .lbl-w2 { display: inline-block; width: 130px; }
        
        .inv-items-table { width: 100%; border-collapse: collapse; margin-top: 0; }
        .inv-items-table th { border: 1px solid #000; padding: 3px 4px; text-align: center; font-weight: bold; background: #fff; }
        .inv-items-table td { border-left: 1px solid #000; border-right: 1px solid #000; padding: 3px 5px; vertical-align: top; }
        .inv-items-table tr.f5-row td { padding: 2.5px 5px; }
        .inv-items-table tr.f5-empty-row td { height: 18px; padding: 1px 5px; }
        .inv-items-table tr.bold-row td { border-top: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; }
        
        .inv-summary-table { width: 100%; border-collapse: collapse; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; }
        .inv-summary-table td { padding: 1.5px 6px; }
        .inv-summary-table tr.top-line td { border-top: 1px solid #000; border-bottom: 1px solid #000; }
        .inv-summary-table tr.bold-row td { font-weight: bold; }
        .double-underline { border-bottom: 3px double #000; }
        .inv-remark-box { border: 1px solid #000; border-top: none; min-height: 45px; padding: 4px 6px; }
        
        .inv-cert-box { border: 1px solid #000; border-top: none; padding: 4px 0 3px 0; page-break-inside: avoid; }
        .inv-cert-top-line { border-top: 1px solid #000 !important; }
        .inv-cert-inner { padding: 0 6px; }
        .inv-sig-grid { display: flex; justify-content: space-between; margin-top: 20px; text-align: center; padding: 0 6px; }
        .inv-sig-col { width: 31%; }
        .inv-bottom-origin { width: 100%; text-align: center; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 2.5px 0; margin-top: 5px; font-weight: bold; box-sizing: border-box; }
        .inv-bottom-cert { text-align: center; font-size: 9.5px; padding: 2.5px 6px 0 6px; }
        .tc { text-align: center; } .tr { text-align: right; }
    </style>

    ${allPagesHtml}`;
}