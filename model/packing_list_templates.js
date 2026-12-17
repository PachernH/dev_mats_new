function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function fmtNum(val, decimals = 2) {
    const num = parseFloat(val) || 0;
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function getPackingListCss() {
    return `
    <style>
        .pk-doc { font-family: 'Arial', 'Tahoma', sans-serif; font-size: 10.5px; color: #000; line-height: 1.3; }
        .pk-title { text-align: center; font-size: 18px; font-weight: bold; letter-spacing: 1px; margin-bottom: 14px; }
        .pk-meta-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .pk-meta-table td { vertical-align: top; padding: 1px 4px; }
        .pk-box-top { border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 0; margin-bottom: 4px; }
        .pk-grid { width: 100%; border-collapse: collapse; font-size: 9.8px; }
        .pk-grid th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 5px 3px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }
        .pk-grid td { padding: 3px 3px; vertical-align: top; }
        .pk-subhdr td { font-weight: bold; padding-top: 5px; padding-bottom: 2px; }
        .pk-subtotal td {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            padding: 4px 3px;
        }
        .pk-grandtotal td {
            border-top: 1px solid #000;
            border-bottom: 2px solid #000;
            font-weight: bold;
            padding: 5px 3px;
        }
        .pk-cont-sum-line {
            border-top: 1px solid #000;
            border-bottom: 2px solid #000;
            font-weight: bold;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        @media print {
            .pk-grid thead { display: table-header-group; }
            .pk-grid tr { break-inside: avoid; }
        }
    </style>
    `;
}

function renderPackingListDocument(data, formCode) {
    const hdr = data.header;
    const items = data.items || [];
    const contSummary = data.container_summary || [];

    // กลุ่มที่ 1: pkltform1 (PKLTFORM1, PKLTFORM2, PKLTFORM10), pkltform5 (PKLTFORM7)
    if (['PKLTFORM1', 'PKLTFORM2', 'PKLTFORM7', 'PKLTFORM10'].includes(formCode)) {
        return renderGroupA_Standard(hdr, items, formCode);
    }

    // กลุ่มที่ 3: pkltform6 (PKLTFORM8 - POMAL)
    if (formCode === 'PKLTFORM8') {
        return renderGroupC_Pomal(hdr, items);
    }

    // กลุ่มที่ 2: pkltform2, 3, 4, 7 (PKLTFORM3, PKLTFORM4, PKLTFORM5, PKLTFORM6, PKLTFORM9)
    return renderGroupB_MabContainer(hdr, items, contSummary, formCode);
}

/**
 * กลุ่ม A: PKLTFORM1, PKLTFORM2, PKLTFORM7 (Shipping Mark ใต้ L/C), PKLTFORM10
 * แยกคอลัมน์ A | TP | TH | W | L และมี SUBTOTAL INVOICE ITEM
 */
function renderGroupA_Standard(hdr, items, formCode) {
    const uomDim = items[0]?.uom_dimension || 'mm.';
    const uomWt  = items[0]?.uom_weight || 'kg.';
    const pkgUom = items[0]?.package_uom || 'PKGS';

    // จัดกลุ่มรายการตาม INVOICE_ITEM เพื่อทำ Subtotal
    const groups = [];
    const groupMap = {};
    items.forEach(it => {
        const key = it.invoice_item || '001';
        if (!groupMap[key]) {
            groupMap[key] = {
                invoice_item: key,
                po_no: it.po_no,
                customer_part_no: it.customer_part_no,
                product_type: it.product_type,
                rows: [],
                sub_pkg: 0,
                sub_gross: 0,
                sub_net: 0,
                sub_piece: 0,
                sub_cbm: 0
            };
            groups.push(groupMap[key]);
        }
        const g = groupMap[key];
        g.rows.push(it);
        g.sub_pkg   += Number(it.packages) || 0;
        g.sub_gross += Number(it.gross_weight) || 0;
        g.sub_net   += Number(it.net_weight) || 0;
        g.sub_piece += Number(it.net_piece) || 0;
        g.sub_cbm   += Number(it.cubic_meter) || 0;
    });

    let grandPkg = 0, grandGross = 0, grandNet = 0, grandPiece = 0, grandCbm = 0;
    let bodyHtml = '';

    groups.forEach(g => {
        grandPkg   += g.sub_pkg;
        grandGross += g.sub_gross;
        grandNet   += g.sub_net;
        grandPiece += g.sub_piece;
        grandCbm   += g.sub_cbm;

        // แถวหัวกลุ่มแสดง CUST. PO NO. และ CUST. PART NO.
        bodyHtml += `
            <tr class="pk-subhdr">
                <td></td>
                <td colspan="5">CUST. PO NO. : ${escapeHtml(g.po_no)}</td>
                <td colspan="5">CUST. PART NO. : ${escapeHtml(g.customer_part_no)}</td>
                <td colspan="4" class="text-right">${escapeHtml(g.product_type)}</td>
            </tr>
        `;

        g.rows.forEach((r, idx) => {
            bodyHtml += `
                <tr>
                    <td class="text-center">${idx === 0 ? escapeHtml(g.invoice_item) : ''}</td>
                    <td class="text-center">${escapeHtml(r.skid_no || (idx + 1))}</td>
                    <td class="text-center">${escapeHtml(r.product_no)}</td>
                    <td class="text-center">${escapeHtml(r.alloy)}</td>
                    <td class="text-center">${escapeHtml(r.temper)}</td>
                    <td class="text-right">${fmtNum(r.thickness, 3)}</td>
                    <td class="text-right">${fmtNum(r.width, 2)}</td>
                    <td class="text-right">${r.length > 0 ? fmtNum(r.length, 2) : '-'}</td>
                    <td class="text-center">${escapeHtml(r.package_dimension)}</td>
                    <td class="text-right">${fmtNum(r.cubic_meter, 3)}</td>
                    <td class="text-right">${fmtNum(r.packages, 0)}</td>
                    <td class="text-right">${fmtNum(r.gross_weight, 2)}</td>
                    <td class="text-right">${fmtNum(r.net_weight, 2)}</td>
                    <td class="text-right">${r.net_piece > 0 ? fmtNum(r.net_piece, 0) : ''}</td>
                    <td class="text-center">${escapeHtml(r.container_no)}</td>
                </tr>
            `;
        });

        bodyHtml += `
            <tr class="pk-subtotal">
                <td colspan="9">SUBTOTAL INVOICE ITEM</td>
                <td class="text-right">${fmtNum(g.sub_cbm, 3)}</td>
                <td class="text-right">${fmtNum(g.sub_pkg, 0)}</td>
                <td class="text-right">${fmtNum(g.sub_gross, 2)}</td>
                <td class="text-right">${fmtNum(g.sub_net, 2)}</td>
                <td class="text-right">${g.sub_piece > 0 ? fmtNum(g.sub_piece, 0) : ''}</td>
                <td></td>
            </tr>
        `;
    });

    // กรณี PKLTFORM7 (ภาพ pkltform5) มีบรรทัด SHIPPING MARK ต่อท้าย L/C
    const showShippingMarkUnderLC = (formCode === 'PKLTFORM7');
    const shippingMarkHtml = showShippingMarkUnderLC
        ? `<tr><td colspan="2" style="padding-top:4px;"><b>SHIPPING MARK :</b> ${escapeHtml(hdr.shipping_marks.join(' | '))}</td></tr>`
        : '';

    const footerRemarksHtml = (!showShippingMarkUnderLC && hdr.shipping_marks.length > 0)
        ? `<div style="margin-top:10px;"><b>SHIPPING MARK :</b><br>${hdr.shipping_marks.map(m => escapeHtml(m)).join('<br>')}</div>`
        : '';

    const extraRemarksHtml = (hdr.remarks.length > 0)
        ? `<div style="margin-top:8px;"><b>REMARKS :</b><br>${hdr.remarks.map(m => escapeHtml(m)).join('<br>')}</div>`
        : '';

    return `
        ${getPackingListCss()}
        <div class="pk-doc">
            <div class="pk-title">PACKING LIST</div>

            <table class="pk-meta-table">
                <tr>
                    <td style="width:62%;"></td>
                    <td style="width:16%;" class="bold">INVOICE NO. :</td>
                    <td style="width:22%;" class="bold">${escapeHtml(hdr.invoice_no)}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">INVOICE DATE :</td>
                    <td>${escapeHtml(hdr.invoice_date)}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">PAGE NO. :</td>
                    <td>Page 1 of 1</td>
                </tr>
            </table>

            <div class="pk-box-top">
                <table class="pk-meta-table" style="margin-bottom:0;">
                    <tr>
                        <td style="width:52%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:72px;" class="bold">CUSTOMER :</td><td class="bold">${escapeHtml(hdr.consignee.company)}</td></tr>
                                <tr><td class="bold">ADDRESS :</td><td>${escapeHtml(hdr.consignee.address1)}</td></tr>
                                <tr><td></td><td>${escapeHtml(hdr.consignee.address2)}</td></tr>
                                <tr><td></td><td>${escapeHtml(hdr.consignee.address3)}</td></tr>
                            </table>
                        </td>
                        <td style="width:48%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:135px;" class="bold">TELEPHONE :</td><td>${escapeHtml(hdr.consignee.tel)}</td></tr>
                                <tr><td class="bold">FAX :</td><td>${escapeHtml(hdr.consignee.fax)}</td></tr>
                                <tr><td class="bold">LETTER OF CREDIT NO. :</td><td>${escapeHtml(hdr.lc_no)}</td></tr>
                            </table>
                        </td>
                    </tr>
                    ${shippingMarkHtml}
                </table>
            </div>

            <table class="pk-grid">
                <thead>
                    <tr>
                        <th style="width:4%;">INV.<br>ITEM</th>
                        <th style="width:4%;">PKG.<br>ITEM</th>
                        <th style="width:11%;">PRODUCT NO.</th>
                        <th style="width:5%;">A</th>
                        <th style="width:4%;">TP</th>
                        <th style="width:6%;">TH<br>(${escapeHtml(uomDim)})</th>
                        <th style="width:7%;">W<br>(${escapeHtml(uomDim)})</th>
                        <th style="width:7%;">L<br>(${escapeHtml(uomDim)})</th>
                        <th style="width:12%;">DIMENSION<br>(W x L x H)</th>
                        <th style="width:7%;">CUBIC<br>METER</th>
                        <th style="width:7%;">NO. OF<br>PACKAGE</th>
                        <th style="width:8%;">GROSS WT.<br>(${escapeHtml(uomWt)})</th>
                        <th style="width:8%;">NET WT.<br>(${escapeHtml(uomWt)})</th>
                        <th style="width:5%;">NET<br>PIECE</th>
                        <th style="width:5%;">CONTAINER</th>
                    </tr>
                </thead>
                <tbody>
                    ${bodyHtml}
                    <tr class="pk-grandtotal">
                        <td colspan="9">GRAND TOTAL</td>
                        <td class="text-right">${fmtNum(grandCbm, 3)}</td>
                        <td class="text-right">${fmtNum(grandPkg, 0)} ${escapeHtml(pkgUom)}</td>
                        <td class="text-right">${fmtNum(grandGross, 2)}</td>
                        <td class="text-right">${fmtNum(grandNet, 2)}</td>
                        <td class="text-right">${grandPiece > 0 ? fmtNum(grandPiece, 0) : ''}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>

            ${footerRemarksHtml}
            ${extraRemarksHtml}
        </div>
    `;
}

/**
 * กลุ่ม B: PKLTFORM3 (pkltform2), PKLTFORM4 (pkltform3), PKLTFORM5, PKLTFORM6 (pkltform4 - FLT GD), PKLTFORM9 (pkltform7 - SHIP TO)
 * รวมคอลัมน์ ALLOY/TEMPER และ SIZE + มีตารางสรุป CONTAINER NO. ด้านล่าง
 */
function renderGroupB_MabContainer(hdr, items, contSummary, formCode) {
    const uomDim = items[0]?.uom_dimension || 'mm.';
    const uomWt  = items[0]?.uom_weight || 'kg.';
    const pkgUom = items[0]?.package_uom || 'PKGS';
    const hasFlatnessCol = (formCode === 'PKLTFORM6'); // pkltform4.jpg มีคอลัมน์ FLT GD
    const partyLabel = (formCode === 'PKLTFORM9') ? 'SHIP TO :' : 'CUSTOMER :'; // pkltform7.jpg ใช้ SHIP TO

    let grandPkg = 0, grandGross = 0, grandNet = 0, grandPiece = 0, grandCbm = 0;

    const rowsHtml = items.map(r => {
        grandPkg   += Number(r.packages) || 0;
        grandGross += Number(r.gross_weight) || 0;
        grandNet   += Number(r.net_weight) || 0;
        grandPiece += Number(r.net_piece) || 0;
        grandCbm   += Number(r.cubic_meter) || 0;

        return `
            <tr>
                <td class="text-center">${escapeHtml(r.invoice_item)} / ${escapeHtml(r.skid_no)}</td>
                <td class="text-center">${escapeHtml(r.product_no)}</td>
                <td>${escapeHtml(r.customer_part_no)}</td>
                <td>${escapeHtml(r.po_no)}</td>
                <td class="text-center">${escapeHtml(r.alloy)} / ${escapeHtml(r.temper)}</td>
                <td class="text-center">${escapeHtml(r.product_size)}</td>
                ${hasFlatnessCol ? `<td class="text-center">${escapeHtml(r.flatness_grade)}</td>` : ''}
                <td class="text-right">${fmtNum(r.packages, 0)}</td>
                <td class="text-right">${fmtNum(r.gross_weight, 2)}</td>
                <td class="text-right">${fmtNum(r.net_weight, 2)}</td>
                <td class="text-right">${r.net_piece > 0 ? fmtNum(r.net_piece, 0) : ''}</td>
                <td class="text-center">${escapeHtml(r.package_dimension)}</td>
                <td class="text-right">${fmtNum(r.cubic_meter, 3)}</td>
            </tr>
        `;
    }).join('');

    // ตารางสรุปรายตู้ Container ด้านล่างขวาคู่กับ Shipping Mark
    const contRowsHtml = contSummary.map(c => `
        <tr>
            <td style="padding:2px 4px;">${escapeHtml(c.container_no || '-')}</td>
            <td class="text-right" style="padding:2px 4px;">${fmtNum(c.packages, 0)}</td>
            <td class="text-right" style="padding:2px 4px;">${fmtNum(c.gross_weight, 2)}</td>
            <td class="text-right" style="padding:2px 4px;">${fmtNum(c.net_weight, 2)}</td>
            <td class="text-right" style="padding:2px 4px;">${fmtNum(c.cubic_meter, 3)}</td>
        </tr>
    `).join('');

    const totalBeforeCols = hasFlatnessCol ? 7 : 6;

    return `
        ${getPackingListCss()}
        <div class="pk-doc">
            <div class="pk-title">PACKING LIST</div>

            <table class="pk-meta-table">
                <tr>
                    <td style="width:62%;"></td>
                    <td style="width:16%;" class="bold">INVOICE NO. :</td>
                    <td style="width:22%;" class="bold">${escapeHtml(hdr.invoice_no)}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">INVOICE DATE :</td>
                    <td>${escapeHtml(hdr.invoice_date)}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">PAGE NO. :</td>
                    <td>Page 1 of 1</td>
                </tr>
            </table>

            <div class="pk-box-top">
                <table class="pk-meta-table" style="margin-bottom:0;">
                    <tr>
                        <td style="width:52%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:72px;" class="bold">${partyLabel}</td><td class="bold">${escapeHtml(hdr.consignee.company)}</td></tr>
                                <tr><td class="bold">ADDRESS :</td><td>${escapeHtml(hdr.consignee.address1)}</td></tr>
                                <tr><td></td><td>${escapeHtml(hdr.consignee.address2)}</td></tr>
                                <tr><td></td><td>${escapeHtml(hdr.consignee.address3)}</td></tr>
                            </table>
                        </td>
                        <td style="width:48%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:135px;" class="bold">TELEPHONE :</td><td>${escapeHtml(hdr.consignee.tel)}</td></tr>
                                <tr><td class="bold">FAX :</td><td>${escapeHtml(hdr.consignee.fax)}</td></tr>
                                <tr><td class="bold">LETTER OF CREDIT NO. :</td><td>${escapeHtml(hdr.lc_no)}</td></tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <table class="pk-grid">
                <thead>
                    <tr>
                        <th style="width:7%;">INV. / SKID<br>ITEM NO.</th>
                        <th style="width:11%;">PRODUCT<br>NO.</th>
                        <th style="width:11%;">CUSTOMER<br>PART NO.</th>
                        <th style="width:10%;">P.O. NO.</th>
                        <th style="width:9%;">ALLOY<br>TEMPER</th>
                        <th style="width:12%;">SIZE<br>(${escapeHtml(uomDim)})</th>
                        ${hasFlatnessCol ? `<th style="width:4%;">FLT<br>GD</th>` : ''}
                        <th style="width:6%;">NO. OF<br>PACKAGE</th>
                        <th style="width:8%;">GROSS W.<br>(${escapeHtml(uomWt)})</th>
                        <th style="width:8%;">NET W.<br>(${escapeHtml(uomWt)})</th>
                        <th style="width:5%;">NET<br>PIECE</th>
                        <th style="width:10%;">DIMENSION</th>
                        <th style="width:6%;">CUBIC<br>METER</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml}
                </tbody>
            </table>

            <!-- ส่วนแสดง SHIPPING MARK คู่กับสรุปรายตู้ CONTAINER NO. -->
            <table style="width:100%; border-collapse:collapse; margin-top:10px; border-top:1px solid #000; padding-top:6px;">
                <tr>
                    <td style="width:45%; vertical-align:top; padding:6px 4px;">
                        <div class="bold" style="margin-bottom:3px;">SHIPPING MARK :</div>
                        <div>${hdr.shipping_marks.map(m => escapeHtml(m)).join('<br>')}</div>
                    </td>
                    <td style="width:55%; vertical-align:top; padding:6px 4px;">
                        <div class="bold" style="margin-bottom:4px;">CONTAINER NO. :</div>
                        <table style="width:100%; border-collapse:collapse; font-size:9.5px;">
                            <thead>
                                <tr style="border-bottom:1px solid #000;">
                                    <th class="text-left" style="padding:2px 4px;">CONTAINER</th>
                                    <th class="text-right" style="padding:2px 4px;">PKG</th>
                                    <th class="text-right" style="padding:2px 4px;">GROSS W.</th>
                                    <th class="text-right" style="padding:2px 4px;">NET W.</th>
                                    <th class="text-right" style="padding:2px 4px;">CBM</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${contRowsHtml}
                                <tr class="pk-cont-sum-line">
                                    <td style="padding:3px 4px;">TOTAL CONTAINER</td>
                                    <td class="text-right" style="padding:3px 4px;">${fmtNum(grandPkg, 0)}</td>
                                    <td class="text-right" style="padding:3px 4px;">${fmtNum(grandGross, 2)}</td>
                                    <td class="text-right" style="padding:3px 4px;">${fmtNum(grandNet, 2)}</td>
                                    <td class="text-right" style="padding:3px 4px;">${fmtNum(grandCbm, 3)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </table>

            <table class="pk-grid" style="margin-top:6px;">
                <tr class="pk-grandtotal">
                    <td colspan="${totalBeforeCols}">GRAND TOTAL</td>
                    <td class="text-right">${fmtNum(grandPkg, 0)} ${escapeHtml(pkgUom)}</td>
                    <td class="text-right">${fmtNum(grandGross, 2)}</td>
                    <td class="text-right">${fmtNum(grandNet, 2)}</td>
                    <td class="text-right">${grandPiece > 0 ? fmtNum(grandPiece, 0) : ''}</td>
                    <td></td>
                    <td class="text-right">${fmtNum(grandCbm, 3)}</td>
                </tr>
            </table>
        </div>
    `;
}

/**
 * กลุ่ม C: PKLTFORM8 (pkltform6.jpg - POMAL)
 * ใช้ SHIP TO, แสดง CONTAINER NO. และ SEAL NO. ในตาราง และสรุป PO NO. ด้านล่าง
 */
function renderGroupC_Pomal(hdr, items) {
    const uomDim = items[0]?.uom_dimension || 'mm.';
    const uomWt  = items[0]?.uom_weight || 'kg.';
    const pkgUom = items[0]?.package_uom || 'PKGS';

    let grandPkg = 0, grandGross = 0, grandNet = 0, grandPiece = 0, grandCbm = 0;

    const rowsHtml = items.map(r => {
        grandPkg   += Number(r.packages) || 0;
        grandGross += Number(r.gross_weight) || 0;
        grandNet   += Number(r.net_weight) || 0;
        grandPiece += Number(r.net_piece) || 0;
        grandCbm   += Number(r.cubic_meter) || 0;

        return `
            <tr>
                <td class="text-center">${escapeHtml(r.invoice_item)} / ${escapeHtml(r.skid_no)}</td>
                <td class="text-center">${escapeHtml(r.product_no)}</td>
                <td class="text-center">${escapeHtml(r.alloy)} / ${escapeHtml(r.temper)}</td>
                <td class="text-center">${escapeHtml(r.product_size)}</td>
                <td class="text-right">${fmtNum(r.packages, 0)}</td>
                <td class="text-right">${fmtNum(r.gross_weight, 2)}</td>
                <td class="text-right">${fmtNum(r.net_weight, 2)}</td>
                <td class="text-right">${r.net_piece > 0 ? fmtNum(r.net_piece, 0) : ''}</td>
                <td class="text-center">${escapeHtml(r.package_dimension)}</td>
                <td class="text-right">${fmtNum(r.cubic_meter, 3)}</td>
                <td class="text-center">${escapeHtml(r.container_no)}</td>
                <td class="text-center">${escapeHtml(r.seal_no)}</td>
            </tr>
        `;
    }).join('');

    const poSummaryText = (hdr.po_list || []).join(' / ');

    return `
        ${getPackingListCss()}
        <div class="pk-doc">
            <div class="pk-title">PACKING LIST</div>

            <table class="pk-meta-table">
                <tr>
                    <td style="width:62%;"></td>
                    <td style="width:16%;" class="bold">INVOICE NO. :</td>
                    <td style="width:22%;" class="bold">${escapeHtml(hdr.invoice_no)}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">INVOICE DATE :</td>
                    <td>${escapeHtml(hdr.invoice_date)}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="bold">PAGE NO. :</td>
                    <td>Page 1 of 1</td>
                </tr>
            </table>

            <div class="pk-box-top">
                <table class="pk-meta-table" style="margin-bottom:0;">
                    <tr>
                        <td style="width:52%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:72px;" class="bold">SHIP TO :</td><td class="bold">${escapeHtml(hdr.consignee.company)}</td></tr>
                                <tr><td class="bold">ADDRESS :</td><td>${escapeHtml(hdr.consignee.address1)}</td></tr>
                                <tr><td></td><td>${escapeHtml(hdr.consignee.address2)}</td></tr>
                                <tr><td></td><td>${escapeHtml(hdr.consignee.address3)}</td></tr>
                            </table>
                        </td>
                        <td style="width:48%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:135px;" class="bold">TELEPHONE :</td><td>${escapeHtml(hdr.consignee.tel)}</td></tr>
                                <tr><td class="bold">FAX :</td><td>${escapeHtml(hdr.consignee.fax)}</td></tr>
                                <tr><td class="bold">LETTER OF CREDIT NO. :</td><td>${escapeHtml(hdr.lc_no)}</td></tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <table class="pk-grid">
                <thead>
                    <tr>
                        <th style="width:7%;">INV. / SKID<br>ITEM NO.</th>
                        <th style="width:11%;">PRODUCT<br>NO.</th>
                        <th style="width:9%;">ALLOY<br>TEMPER</th>
                        <th style="width:13%;">SIZE<br>(${escapeHtml(uomDim)})</th>
                        <th style="width:6%;">NO. OF<br>PACKAGE</th>
                        <th style="width:8%;">GROSS W.<br>(${escapeHtml(uomWt)})</th>
                        <th style="width:8%;">NET W.<br>(${escapeHtml(uomWt)})</th>
                        <th style="width:6%;">NET<br>PIECE</th>
                        <th style="width:10%;">DIMENSION</th>
                        <th style="width:6%;">CUBIC<br>METER</th>
                        <th style="width:9%;">CONTAINER<br>NO.</th>
                        <th style="width:7%;">SEAL NO.</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml}
                </tbody>
            </table>

            <div style="border-top:1px solid #000; padding:8px 4px; margin-top:8px;">
                <div class="bold" style="margin-bottom:3px;">SHIPPING MARK :</div>
                <div>${hdr.shipping_marks.map(m => escapeHtml(m)).join('<br>')}</div>
            </div>

            <div style="border-top:1px solid #000; padding:5px 4px; font-weight:bold;">
                PO NO. : &nbsp;&nbsp; ${escapeHtml(poSummaryText)}
            </div>

            <table class="pk-grid">
                <tr class="pk-grandtotal">
                    <td colspan="4">GRAND TOTAL</td>
                    <td class="text-right">${fmtNum(grandPkg, 0)} ${escapeHtml(pkgUom)}</td>
                    <td class="text-right">${fmtNum(grandGross, 2)}</td>
                    <td class="text-right">${fmtNum(grandNet, 2)}</td>
                    <td class="text-right">${grandPiece > 0 ? fmtNum(grandPiece, 0) : ''}</td>
                    <td></td>
                    <td class="text-right">${fmtNum(grandCbm, 3)}</td>
                    <td colspan="2"></td>
                </tr>
            </table>
        </div>
    `;
}