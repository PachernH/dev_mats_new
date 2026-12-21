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
        .pk-doc {
            font-family: 'Arial', 'Tahoma', sans-serif;
            font-size: 10.8px;
            color: #000;
            line-height: 1.3;
            letter-spacing: 0.1px;
        }
        .pk-page {
            box-sizing: border-box;
            position: relative;
            width: 210mm;
            height: 279.4mm;          /* 11 นิ้วพอดีกระดาษต่อเนื่อง */
            padding: 8mm 4mm 4mm 4mm; /* เว้นขอบบน 8mm กันเครื่อง Dot Matrix ตัดกรอบบน/PACKING LIST */
            overflow: hidden;
            background: #fff;
        }
        .pk-page-break {
            page-break-after: always;
            break-after: page;
        }

        /* กรอบสี่เหลี่ยมสีดำใหญ่ ครอบตั้งแต่หัวกระดาษลงไปถึงท้ายหน้า */
        .pk-body-frame {
            border: 1.5px solid #000;
            box-sizing: border-box;
            width: 100%;
            min-height: 260mm;        /* ปรับสมดุลกับ padding-top 8mm */
            display: flex;
            flex-direction: column;
        }

        /* โซน Pre-print ด้านบน (48mm + padding-top 8mm = 56mm) */
        .pk-preprint-header {
            position: relative;
            width: 100%;
            height: 48mm;
            box-sizing: border-box;
        }
        .pk-logo-guide {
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
        .pk-logo-guide strong { font-size: 20px; color: #475569; letter-spacing: 1px; }
        .pk-logo-guide span { font-size: 9px; line-height: 1.35; }

        .pk-title {
            position: absolute;
            top: 9mm;                 /* ดันลงมาไม่ให้ชิดเส้นกรอบบน */
            left: 0;
            right: 0;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1.2px;
        }
        .pk-original-guide {
            position: absolute;
            top: 10mm;
            right: 14mm;
            font-size: 10px;
            font-weight: bold;
            color: #94a3b8;
            border: 1px dashed #cbd5e1;
            padding: 1px 6px;
        }
        .pk-inv-meta {
            position: absolute;
            bottom: 3mm;
            right: 2mm;
            width: 76mm;
            border-collapse: collapse;
            font-size: 11px;
        }
        .pk-inv-meta td {
            padding: 1.5px 2px;
            vertical-align: top;
        }

        /* เส้นคั่นแนวนอนใต้โลโก้ MAT ก่อนเริ่ม SHIP TO / ADDRESS */
        .pk-box-top {
            border-top: 1px solid #000;
            padding: 5px 6px 8px 6px;
            margin-bottom: 0;
        }
        .pk-meta-table { width: 100%; border-collapse: collapse; }
        .pk-meta-table td { vertical-align: top; padding: 1.5px 3px; }

        .pk-grid {
            width: 100%;
            border-collapse: separate; /* ให้ Dot Matrix พิมพ์เส้นบนหัวตารางชัดเจนไม่โดนกิน */
            border-spacing: 0;
            table-layout: fixed;
            font-size: 9.6px;
            margin-top: 2mm;
        }
        .pk-grid th {
            border-top: 1.5px solid #000 !important;
            border-bottom: 1.5px solid #000 !important;
            padding: 5px 2px;
            font-weight: bold;
            text-align: center;
            vertical-align: bottom;
            line-height: 1.25;
            font-size: 9.2px;
            word-wrap: break-word;
        }
        .pk-grid td {
            padding: 3.5px 2px;
            vertical-align: top;
            overflow: hidden;
        }
        .pk-subhdr td { font-weight: bold; padding-top: 5px; padding-bottom: 2.5px; }
        .pk-group-header td {
            border-top: none !important; /* ใช้เส้นใต้ของยอดรวมย่อยกลุ่มก่อนหน้าแทน กันเส้นซ้อน */
            padding: 6px 3px 4px 3px;
            vertical-align: top;
        }
        .pk-origin-row td {
            padding: 0 2px 4px 8px;
            font-size: 8.6px;
            color: #000;
            white-space: nowrap;
        }
        .pk-subtotal td {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            padding: 4px 2px;
        }
        .pk-sub-line1 td { font-weight: bold; padding: 3px 2px; }
        .pk-sub-line2 td { font-weight: bold; padding: 3px 2px; }
        .pk-line-top { border-top: 1px solid #000; }
        .pk-line-bottom { border-bottom: 1px solid #000; }
        .pk-grandtotal td {
            border-top: 1px solid #000;
            border-bottom: 1.5px solid #000;
            font-weight: bold;
            padding: 5px 2px;
        }
        .pk-cert-box {
            margin-top: 10px;
            padding: 0 8px 10px 8px;
            font-size: 9.6px;
            line-height: 1.4;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }

        @media screen {
            .pk-page-break {
                margin-bottom: 28px;
                border-bottom: 2px dashed #cbd5e1;
            }
        }
        @media print {
            .pk-logo-guide, .pk-original-guide {
                display: none !important;
            }
            .pk-grid tr { break-inside: avoid; }
            .pk-body-frame {
                border: 1.5px solid #000;
                min-height: 260mm;
            }
            .pk-page {
                height: 279.4mm;
                margin-bottom: 0;
            }
            .pk-page-break {
                page-break-after: always;
                break-after: page;
                margin-bottom: 0;
                border-bottom: none;
            }
        }
    </style>
    `;
}

function paginateRows(rowObjects, maxWeightPerPage) {
    const pages = [];
    let currentPage = [];
    let currentWeight = 0;

    rowObjects.forEach(obj => {
        const w = obj.weight || 1;
        if (currentPage.length > 0 && currentWeight + w > maxWeightPerPage) {
            pages.push(currentPage);
            currentPage = [];
            currentWeight = 0;
        }
        currentPage.push(obj.html);
        currentWeight += w;
    });

    if (currentPage.length > 0) pages.push(currentPage);
    if (pages.length === 0) pages.push([]);
    return pages;
}

function buildPageHeader(hdr, pageNo, totalPages, partyLabel, showShippingMarkUnderLC, partyData, showPreprintGuide) {
    const party = partyData || hdr.consignee;
    const shippingMarkLeftHtml = showShippingMarkUnderLC
        ? `<tr><td class="bold">SHIPPING MARK :</td><td>${escapeHtml(hdr.shipping_marks.join(' '))}</td></tr>`
        : '';

    const guideHtml = showPreprintGuide ? `
        <div class="pk-logo-guide">
            <strong>MAT</strong>
            <span>MEYER ALUMINIUM (THAILAND) CO., LTD.</span>
            <span>(พื้นที่ Pre-print 5.4 cm — จะถูกซ่อนตอนสั่งพิมพ์จริง)</span>
        </div>
        <div class="pk-original-guide">ORIGINAL</div>
    ` : '';

    return `
        <div class="pk-body-frame">
            <div class="pk-preprint-header">
                ${guideHtml}
                <div class="pk-title">PACKING LIST</div>
                <table class="pk-inv-meta">
                    <tr>
                        <td style="width:42%;" class="bold">INVOICE NO. :</td>
                        <td style="width:58%;" class="bold">${escapeHtml(hdr.invoice_no)}</td>
                    </tr>
                    <tr>
                        <td class="bold">INVOICE DATE :</td>
                        <td>${escapeHtml(hdr.invoice_date)}</td>
                    </tr>
                    <tr>
                        <td class="bold">PAGE NO. :</td>
                        <td>Page ${pageNo} of ${totalPages}</td>
                    </tr>
                </table>
            </div>

	        <div class="pk-box-top">
                <table class="pk-meta-table">
                    <tr>
                        <td style="width:53%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:92px;" class="bold">${partyLabel}</td><td class="bold">${escapeHtml(party.company)}</td></tr>
                                <tr><td class="bold">ADDRESS :</td><td>${escapeHtml(party.address1)}</td></tr>
                                <tr><td></td><td>${escapeHtml(party.address2)}</td></tr>
                                <tr><td></td><td>${escapeHtml(party.address3)}</td></tr>
                                ${showShippingMarkUnderLC ? `<tr><td class="bold" style="white-space:nowrap;">LETTER OF CREDIT NO.:</td><td>${escapeHtml(hdr.lc_no)}</td></tr>` : ''}
                                ${shippingMarkLeftHtml}
                            </table>
                        </td>
                        <td style="width:47%;">
                            <table style="width:100%; border-collapse:collapse;">
                                <tr><td style="width:155px;" class="bold">TELEPHONE :</td><td>${escapeHtml(party.tel)}</td></tr>
                                <tr><td class="bold">FAX :</td><td>${escapeHtml(party.fax)}</td></tr>
                                ${!showShippingMarkUnderLC ? `<tr><td class="bold" style="white-space:nowrap;">LETTER OF CREDIT NO.:</td><td>${escapeHtml(hdr.lc_no)}</td></tr>` : ''}
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
    `;
}

function renderPackingListDocument(data, formCode, options = {}) {
    const showPreprintGuide = options.showPreprintGuide !== false;
    const showNetPiece = options.showNetPiece !== false;
    const hdr = data.header;
    const items = data.items || [];
    const contSummary = data.container_summary || [];

    if (['PKLTFORM1', 'PKLTFORM2', 'PKLTFORM7', 'PKLTFORM10'].includes(formCode)) {
        return renderGroupA_Standard(hdr, items, formCode, showPreprintGuide, showNetPiece);
    }

    if (formCode === 'PKLTFORM8') {
        return renderGroupC_Pomal(hdr, items, showPreprintGuide);
    }

    return renderGroupB_MabContainer(hdr, items, contSummary, formCode, showPreprintGuide);
}

function renderGroupA_Standard(hdr, items, formCode, showPreprintGuide, showNetPiece = true) {
    const uomDim = items[0]?.uom_dimension || 'mm.';
    const uomWt  = items[0]?.uom_weight || 'kg.';
    const showShippingMarkUnderLC = (formCode === 'PKLTFORM7');
    const isForm10 = (formCode === 'PKLTFORM10');
    const hideShippingMarkFooter = (formCode === 'PKLTFORM1' || formCode === 'PKLTFORM10' || showShippingMarkUnderLC);
    const totalCols = showNetPiece ? 15 : 14;

    const groups = [];
    const groupMap = {};
    items.forEach(it => {
        const key = it.invoice_item || '001';
        if (!groupMap[key]) {
            groupMap[key] = {
                invoice_item: key,
                po_no: it.po_no,
                po_item: it.po_item,
                customer_part_no: it.customer_part_no,
                product_type: it.product_type,
                package_uom: it.package_uom || 'PALLET',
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
        g.sub_cbm   += Number((Number(it.cubic_meter) || 0).toFixed(3));
    });

    let grandPkg = 0, grandGross = 0, grandNet = 0, grandCbm = 0;
    const rowObjects = [];

    groups.forEach(g => {
        grandPkg   += g.sub_pkg;
        grandGross += g.sub_gross;
        grandNet   += g.sub_net;
        grandCbm   += g.sub_cbm;

        const poDisplay = g.po_item ? `${g.po_no} - ${g.po_item}` : g.po_no;
        const rightHeaderText = isForm10 ? '' : escapeHtml(g.product_type);
        const lastColSpan = showNetPiece ? 4 : 3;

        rowObjects.push({
            weight: 1.1,
            html: `
                <tr class="pk-subhdr">
                    <td></td>
                    <td colspan="5">CUST. PO NO. : ${escapeHtml(poDisplay)}</td>
                    <td colspan="5">CUST. PART NO. : ${escapeHtml(g.customer_part_no)}</td>
                    <td colspan="${lastColSpan}" class="text-right">${rightHeaderText}</td>
                </tr>
            `
        });

        g.rows.forEach((r, idx) => {
            const dimText = (isForm10 && r.product_type)
                ? `${escapeHtml(r.product_type)} &nbsp; ${escapeHtml(r.package_dimension)}`
                : escapeHtml(r.package_dimension);

            rowObjects.push({
                weight: 1.0,
                html: `
                    <tr>
                        <td class="text-center">${escapeHtml(g.invoice_item)}</td>
                        <td class="text-center">${escapeHtml(r.skid_no || (idx + 1))}</td>
                        <td class="text-center">${escapeHtml(r.product_no)}</td>
                        <td class="text-center">${escapeHtml(r.alloy)}</td>
                        <td class="text-center">${escapeHtml(r.temper)}</td>
                        <td class="text-right">${fmtNum(r.thickness, 3)}</td>
                        <td class="text-right">${fmtNum(r.width, 3)}</td>
                        <td class="text-right">${r.length > 0 ? fmtNum(r.length, 3) : ''}</td>
                        <td class="text-center" style="white-space: nowrap;">${dimText}</td>
                        <td class="text-right">${fmtNum(r.cubic_meter, 4)}</td>
                        <td class="text-right" style="white-space: nowrap;">${fmtNum(r.packages, 0)} ${escapeHtml(r.package_uom)}</td>
                        <td class="text-right">${fmtNum(r.gross_weight, 2)}</td>
                        <td class="text-right">${fmtNum(r.net_weight, 2)}</td>
                        ${showNetPiece ? `<td class="text-right">${r.net_piece > 0 ? fmtNum(r.net_piece, isForm10 ? 0 : 2) : ''}</td>` : ''}
                        <td class="text-center">${escapeHtml(r.container_no)}</td>
                    </tr>
                `
            });
        });

        rowObjects.push({
            weight: 1.1,
            html: `
                <tr class="pk-subtotal">
                    <td colspan="9">SUBTOTAL INVOICE ITEM &nbsp; ${escapeHtml(g.invoice_item)}</td>
                    <td class="text-right">${fmtNum(g.sub_cbm, 4)}</td>
                    <td class="text-right" style="white-space: nowrap;">${fmtNum(g.sub_pkg, 0)} ${escapeHtml(g.package_uom)}</td>
                    <td class="text-right">${fmtNum(g.sub_gross, 2)}</td>
                    <td class="text-right">${fmtNum(g.sub_net, 2)}</td>
                    ${showNetPiece ? `<td></td>` : ''}
                    <td></td>
                </tr>
            `
        });
    });

    rowObjects.push({
        weight: 1.2,
        html: `
            <tr class="pk-grandtotal">
                <td colspan="9">GRAND TOTAL</td>
                <td class="text-right">${fmtNum(grandCbm, 4)}</td>
                <td class="text-right" style="white-space: nowrap;">${fmtNum(grandPkg, 0)} PACKAGE</td>
                <td class="text-right">${fmtNum(grandGross, 2)}</td>
                <td class="text-right">${fmtNum(grandNet, 2)}</td>
                ${showNetPiece ? `<td></td>` : ''}
                <td></td>
            </tr>
        `
    });

    // นำ SHIPPING MARK เข้า rowObjects เฉพาะฟอร์มที่ไม่ถูกสั่งให้ซ่อน (PKLTFORM1, PKLTFORM10, PKLTFORM7 จะไม่แสดงท้ายตาราง)
    if (!hideShippingMarkFooter && hdr.shipping_marks.length > 0) {
        rowObjects.push({
            weight: hdr.shipping_marks.length + 1.5,
            html: `
                <tr>
                    <td colspan="${totalCols}" style="padding: 10px 8px 4px 8px; border: none;">
                        <div class="pk-cert-box" style="margin:0; padding:0;">
                            <b>SHIPPING MARK :</b><br>${hdr.shipping_marks.map(m => escapeHtml(m)).join('<br>')}
                        </div>
                    </td>
                </tr>
            `
        });
    }

    // นำ REMARKS เข้ามาคำนวณแบ่งหน้าใน rowObjects ด้วย เพื่อไม่ให้ล้นตกกรอบหน้ากระดาษ
    if (hdr.remarks.length > 0) {
        rowObjects.push({
            weight: hdr.remarks.length + 1.5,
            html: `
                <tr>
                    <td colspan="${totalCols}" style="padding: 10px 8px 4px 8px; border: none;">
                        <div class="pk-cert-box" style="margin:0; padding:0;">
                            <b>REMARKS :</b><br>${hdr.remarks.map(m => escapeHtml(m)).join('<br>')}
                        </div>
                    </td>
                </tr>
            `
        });
    }

    // ปรับจำนวน record ต่อหน้าสำหรับ PKLTFORM7 โดยไม่แตะต้อง CSS/Size เดิม
    const maxWeightPerPage = (formCode === 'PKLTFORM7') ? 31 : 34;
    const pages = paginateRows(rowObjects, maxWeightPerPage);
    const totalPages = pages.length;

    const colDimWidth  = isForm10 ? '25%'  : (showNetPiece ? '13%' : '16.5%');
    const colLenWidth  = isForm10 ? '2%'   : '6%';
    const colThWidth   = isForm10 ? '4.8%' : '5.5%';
    const colWWidth    = isForm10 ? '5%'   : '6%';
    const colContWidth = isForm10 ? '7.5%' : (showNetPiece ? '7.5%' : '9.5%');
    const colGrossW    = isForm10 ? '7.2%' : '8%';
    const colNetW      = isForm10 ? '7%'   : '7.5%';

    const theadHtml = `
        <thead>
            <tr>
                <th style="width:4%;">INV.<br>ITEM</th>
                <th style="width:4%;">PKG.<br>ITEM</th>
                <th style="width:10.5%;">PRODUCT NO.</th>
                <th style="width:4.5%;">A</th>
                <th style="width:3%;">TP</th>
                <th style="width:${colThWidth};">TH</th>
                <th style="width:${colWWidth};">W</th>
                <th style="width:${colLenWidth};">L</th>
                <th style="width:${colDimWidth};">DIMENSION<br>(W x L x H - ${escapeHtml(uomDim)})</th>
                <th style="width:6.5%;">CUBIC<br>METER</th>
                <th style="width:8.5%;">NO. OF<br>PACKAGE</th>
                <th style="width:${colGrossW};">GROSS WT.<br>(${escapeHtml(uomWt)})</th>
                <th style="width:${colNetW};">NET WT.<br>(${escapeHtml(uomWt)})</th>
                ${showNetPiece ? `<th style="width:5.5%;">NET<br>PIECE</th>` : ''}
                <th style="width:${colContWidth};">CONTAINER</th>
            </tr>
        </thead>
    `;

    const pagesHtml = pages.map((pageRows, idx) => {
        const isLast = (idx === totalPages - 1);
        return `
            <div class="pk-page ${isLast ? '' : 'pk-page-break'}">
                ${buildPageHeader(hdr, idx + 1, totalPages, 'CUSTOMER :', showShippingMarkUnderLC, null, showPreprintGuide)}
                    <table class="pk-grid">
                        ${theadHtml}
                        <tbody>
                            ${pageRows.join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    }).join('');

    return `${getPackingListCss()}<div class="pk-doc">${pagesHtml}</div>`;
}

function renderGroupB_MabContainer(hdr, items, contSummary, formCode, showPreprintGuide) {
    const uomDim = items[0]?.uom_dimension || 'mm.';
    const uomWt  = items[0]?.uom_weight || 'kg.';
    const hasFlatnessCol = (formCode === 'PKLTFORM6');
    const partyLabel = (formCode === 'PKLTFORM9') ? 'SHIP TO :' : 'CUSTOMER :';
    const showOriginRemark = ['PKLTFORM4', 'PKLTFORM5', 'PKLTFORM9'].includes(formCode);
    const showNoRange = (formCode === 'PKLTFORM9');

    const partyObj = (formCode !== 'PKLTFORM9' && hdr.notify && hdr.notify.company)
        ? hdr.notify
        : hdr.consignee;

    const totalCols = hasFlatnessCol ? 13 : 12;
    const beforePkgCols = hasFlatnessCol ? 7 : 6;

    const groups = [];
    const groupMap = {};
    items.forEach(it => {
        const key = `${it.end_customer_po || ''}||${it.container_no || ''}`;
        if (!groupMap[key]) {
            groupMap[key] = {
                end_customer_name: it.end_customer_name || '',
                end_customer_po: it.end_customer_po || '',
                place_destination: it.place_destination || '',
                container_no: it.container_no || '',
                package_uom: it.package_uom || 'PALLET',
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
        g.sub_cbm   += Number((Number(it.cubic_meter) || 0).toFixed(3));
    });

    let grandPkg = 0, grandGross = 0, grandNet = 0, grandPiece = 0, grandCbm = 0;

    // ปรับลดจำนวนบรรทัดต่อหน้าให้พอดีกับกระดาษต่อเนื่อง 11 นิ้ว (ไม่ตัดขอบล่าง)
    // PKLTFORM3 ลดเหลือ 30 เพื่อให้ยกกลุ่มรายการท้ายๆ + Subtotal + GRAND TOTAL ไปหน้าใหม่ได้สวยงาม
    const maxWeight = (formCode === 'PKLTFORM3') ? 30
                    : (formCode === 'PKLTFORM6') ? 33
                    : (formCode === 'PKLTFORM9') ? 35
                    : 32;

    // เก็บแต่ละกลุ่มเป็นก้อน (groupBlock) เพื่อไม่ให้ SHIPPING MARK หรือ Subtotal หลุดแยกหน้า
    const pages = [];
    let currentPage = [];
    let currentWeight = 0;

    const pushGroupToPages = (blockRows, blockWeight) => {
        if (currentWeight + blockWeight <= maxWeight) {
            currentPage.push(...blockRows.map(x => x.html));
            currentWeight += blockWeight;
            return;
        }
        if (currentPage.length > 0 && blockWeight <= maxWeight) {
            pages.push(currentPage);
            currentPage = [];
            currentWeight = 0;
            currentPage.push(...blockRows.map(x => x.html));
            currentWeight += blockWeight;
            return;
        }
        blockRows.forEach(obj => {
            if (currentPage.length > 0 && currentWeight + obj.weight > maxWeight) {
                pages.push(currentPage);
                currentPage = [];
                currentWeight = 0;
            }
            currentPage.push(obj.html);
            currentWeight += obj.weight;
        });
    };

    groups.forEach((g) => {
        grandPkg   += g.sub_pkg;
        grandGross += g.sub_gross;
        grandNet   += g.sub_net;
        grandPiece += g.sub_piece;
        grandCbm   += g.sub_cbm;

        let noRangeHtml = '';
        if (showNoRange && g.rows.length > 0) {
            const firstSkid = g.rows[0].skid_no || '';
            const lastSkid  = g.rows[g.rows.length - 1].skid_no || '';
            if (firstSkid !== '' && lastSkid !== '') {
                const rangeText = (firstSkid === lastSkid) ? firstSkid : `${firstSkid}-${lastSkid}`;
                noRangeHtml = `NO. ${escapeHtml(rangeText)}`;
            }
        }

        const poText = g.end_customer_po
            ? (g.end_customer_po.toUpperCase().startsWith('PO')
                ? escapeHtml(g.end_customer_po)
                : `PO.NO.${escapeHtml(g.end_customer_po)}`)
            : '';

        const groupMarkLines = [
            ...hdr.shipping_marks.map(m => escapeHtml(m)),
            ...(g.end_customer_name ? [escapeHtml(g.end_customer_name)] : []),
            ...(poText ? [poText] : []),
            ...(g.place_destination ? [escapeHtml(g.place_destination)] : []),
            ...(noRangeHtml ? [noRangeHtml] : [])
        ].filter(Boolean);

        const groupBlock = [];
        let groupWeight = 0;

        const headerWt = Math.max(2.0, groupMarkLines.length * 0.9);
        groupBlock.push({
            weight: headerWt,
            html: `
                <tr class="pk-group-header">
                    <td colspan="${Math.floor(totalCols / 2)}">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="width:88px; padding:0;" class="bold">SHIPPING MARK :</td>
                                <td style="padding:0;">${groupMarkLines.join('<br>')}</td>
                            </tr>
                        </table>
                    </td>
                    <td colspan="${Math.ceil(totalCols / 2)}" style="padding-top:6px;">
                        <b>CONTAINER NO.:</b> &nbsp; ${escapeHtml(g.container_no)}
                    </td>
                </tr>
            `
        });
        groupWeight += headerWt;

        g.rows.forEach(r => {
            const hasOrigin = (showOriginRemark && r.origin_remark);
            const originHtml = hasOrigin
                ? `<tr class="pk-origin-row"><td colspan="${totalCols}">${escapeHtml(r.origin_remark)}</td></tr>`
                : '';

            const poDisplay = r.po_item ? `${r.po_no}-${r.po_item}` : r.po_no;
            const isDimWrap = (r.package_dimension && r.package_dimension.length >= 15);
            let rowWt = 1.0;
            if (isDimWrap) rowWt += 0.8;        // เผื่อ DIMENSION ตัดลง 2 บรรทัด
            if (hasOrigin) rowWt += 0.85;       // เผื่อบรรทัด Country of origin
            if (hasFlatnessCol) rowWt += 0.2;   // เผื่อคอลัมน์ FLT GD ของ PKLTFORM6

            groupBlock.push({
                weight: rowWt,
                html: `
                    <tr>
                        <td class="text-center">${escapeHtml(r.invoice_item)} &nbsp; ${escapeHtml(r.skid_no)}</td>
                        <td class="text-center">${escapeHtml(r.product_no)}</td>
                        <td>${escapeHtml(r.customer_part_no)}</td>
                        <td style="white-space: nowrap;">${escapeHtml(poDisplay)}</td>
                        <td class="text-center">${escapeHtml(r.alloy)}-${escapeHtml(r.temper)}</td>
                        <td class="text-center">${escapeHtml(r.product_size)}</td>
                        ${hasFlatnessCol ? `<td class="text-center">${escapeHtml(r.flatness_grade)}</td>` : ''}
                        <td class="text-right" style="white-space: nowrap;">${fmtNum(r.packages, 0)} &nbsp; ${escapeHtml(r.package_uom)}</td>
                        <td class="text-right">${fmtNum(r.gross_weight, 2)}</td>
                        <td class="text-right">${fmtNum(r.net_weight, 2)}</td>
                        <td class="text-right">${r.net_piece > 0 ? fmtNum(r.net_piece, 0) : ''}</td>
                        <td class="text-center">${escapeHtml(r.package_dimension)}</td>
                        <td class="text-right">${fmtNum(r.cubic_meter, 3)}</td>
                    </tr>
                    ${originHtml}
                `
            });
            groupWeight += rowWt;
        });

        const subWt = 1.9;
        groupBlock.push({
            weight: subWt,
            html: `
                <tr class="pk-sub-line1">
                    <td colspan="${beforePkgCols}"></td>
                    <td class="text-right pk-line-top" style="white-space: nowrap;">${fmtNum(g.sub_pkg, 0)} &nbsp; ${escapeHtml(g.package_uom)}</td>
                    <td class="text-right pk-line-top">${fmtNum(g.sub_gross, 2)}</td>
                    <td class="text-right pk-line-top">${fmtNum(g.sub_net, 2)}</td>
                    <td class="text-right pk-line-top">${g.sub_piece > 0 ? fmtNum(g.sub_piece, 0) : ''}</td>
                    <td colspan="2"></td>
                </tr>
                <tr class="pk-sub-line2">
                    <td colspan="${beforePkgCols}" class="pk-line-bottom"></td>
                    <td class="text-right pk-line-top pk-line-bottom" style="white-space: nowrap;">${fmtNum(g.sub_pkg, 0)} &nbsp; ${escapeHtml(g.package_uom)}</td>
                    <td class="text-right pk-line-top pk-line-bottom">${fmtNum(g.sub_gross, 2)}</td>
                    <td class="text-right pk-line-top pk-line-bottom">${fmtNum(g.sub_net, 2)}</td>
                    <td class="text-right pk-line-top pk-line-bottom">${g.sub_piece > 0 ? fmtNum(g.sub_piece, 0) : ''}</td>
                    <td class="pk-line-bottom"></td>
                    <td class="text-right pk-line-top pk-line-bottom">${fmtNum(g.sub_cbm, 3)}</td>
                </tr>
            `
        });
        groupWeight += subWt;

        pushGroupToPages(groupBlock, groupWeight);
    });

    const grandRow = {
        weight: 1.5,
        html: `
            <tr class="pk-grandtotal">
                <td colspan="${beforePkgCols}">GRAND TOTAL</td>
                <td class="text-right" style="white-space: nowrap;">${fmtNum(grandPkg, 0)} PACKAGE</td>
                <td class="text-right">${fmtNum(grandGross, 2)}</td>
                <td class="text-right">${fmtNum(grandNet, 2)}</td>
                <td class="text-right">${grandPiece > 0 ? fmtNum(grandPiece, 0) : ''}</td>
                <td></td>
                <td class="text-right">${fmtNum(grandCbm, 3)}</td>
            </tr>
        `
    };
    pushGroupToPages([grandRow], grandRow.weight);

    if (currentPage.length > 0) pages.push(currentPage);
    if (pages.length === 0) pages.push([]);
    const totalPages = pages.length;

    const theadHtml = `
        <thead>
            <tr>
                <th style="width:6.5%;">INV. SKID<br>ITEM NO.</th>
                <th style="width:10%;">PRODUCT<br>NO.</th>
                <th style="width:8.5%;">CUSTOMER<br>PART NO.</th>
                <th style="width:9.5%;">P.O. NO.</th>
                <th style="width:7%;">ALLOY<br>TEMPER</th>
                <th style="width:11%;">SIZE</th>
                ${hasFlatnessCol ? `<th style="width:4%;">FLT<br>GD</th>` : ''}
                <th style="width:8%;">NO. OF<br>PACKAGE</th>
                <th style="width:7%;">GROSS W.<br>(${escapeHtml(uomWt)})</th>
                <th style="width:7%;">NET W.<br>(${escapeHtml(uomWt)})</th>
                <th style="width:4.5%;">NET<br>PIECE</th>
                <th style="width:11%;">DIMENSION<br>(W x L x H - ${escapeHtml(uomDim)})</th>
                <th style="width:6%;">CUBIC<br>METER</th>
            </tr>
        </thead>
    `;

    const extraRemarksHtml = (hdr.remarks.length > 0)
        ? `<div class="pk-cert-box">${hdr.remarks.map(m => escapeHtml(m)).join('<br>')}</div>`
        : '';

    const pagesHtml = pages.map((pageRows, idx) => {
        const isLast = (idx === totalPages - 1);
        return `
            <div class="pk-page ${isLast ? '' : 'pk-page-break'}">
                ${buildPageHeader(hdr, idx + 1, totalPages, partyLabel, false, partyObj, showPreprintGuide)}
                    <table class="pk-grid">
                        ${theadHtml}
                        <tbody>
                            ${pageRows.join('')}
                        </tbody>
                    </table>
                    ${isLast ? extraRemarksHtml : ''}
                </div>
            </div>
        `;
    }).join('');

    return `${getPackingListCss()}<div class="pk-doc">${pagesHtml}</div>`;
}

function renderGroupC_Pomal(hdr, items, showPreprintGuide) {
    const uomDim = items[0]?.uom_dimension || 'mm.';
    const uomWt  = items[0]?.uom_weight || 'kg.';

    const groups = [];
    const groupMap = {};
    items.forEach(it => {
        const key = it.invoice_item || '001';
        if (!groupMap[key]) {
            groupMap[key] = {
                invoice_item: key,
                po_no: it.po_no || '',
                po_item: it.po_item || '',
                package_uom: it.package_uom || 'PALLET',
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
        const cbm3 = Number((Number(it.cubic_meter) || 0).toFixed(3));
        g.rows.push(it);
        g.sub_pkg   += Number(it.packages) || 0;
        g.sub_gross += Number(it.gross_weight) || 0;
        g.sub_net   += Number(it.net_weight) || 0;
        g.sub_piece += Number(it.net_piece) || 0;
        g.sub_cbm   += cbm3;
    });

    let grandPkg = 0, grandGross = 0, grandNet = 0, grandPiece = 0, grandCbm = 0;
    const rowObjects = [];

    const markLines = hdr.shipping_marks.length > 0
        ? hdr.shipping_marks.map(m => escapeHtml(m)).join('<br>')
        : '';
    const markWeight = hdr.shipping_marks.length > 0
        ? Math.max(2.0, hdr.shipping_marks.length * 0.85)
        : 3.5;

    rowObjects.push({
        weight: markWeight,
        html: `
            <tr class="pk-group-header">
                <td colspan="12" style="padding: 5px 3px 5px 6px; border-bottom: 1px solid #000;">
                    <div class="bold">SHIPPING MARK :</div>
                    ${markLines
                        ? `<div style="padding-left: 10px;">${markLines}</div>`
                        : `<div style="padding-left: 10px;"><br><br><br></div>`}
                </td>
            </tr>
        `
    });

    groups.forEach(g => {
        grandPkg   += g.sub_pkg;
        grandGross += g.sub_gross;
        grandNet   += g.sub_net;
        grandPiece += g.sub_piece;
        grandCbm   += g.sub_cbm;

        g.rows.forEach(r => {
            const isDimWrap = (r.package_dimension && r.package_dimension.length >= 15);
            rowObjects.push({
                weight: isDimWrap ? 1.85 : 1.0,
                html: `
                    <tr>
                        <td class="text-center">${escapeHtml(r.invoice_item)} &nbsp; ${escapeHtml(r.skid_no)}</td>
                        <td class="text-center">${escapeHtml(r.product_no)}</td>
                        <td class="text-center">${escapeHtml(r.alloy)}-${escapeHtml(r.temper)}</td>
                        <td class="text-center">${escapeHtml(r.product_size)}</td>
                        <td class="text-right" style="white-space: nowrap;">${fmtNum(r.packages, 0)} &nbsp; ${escapeHtml(r.package_uom)}</td>
                        <td class="text-right">${fmtNum(r.gross_weight, 2)}</td>
                        <td class="text-right">${fmtNum(r.net_weight, 2)}</td>
                        <td class="text-right">${r.net_piece > 0 ? fmtNum(r.net_piece, 0) : ''}</td>
                        <td class="text-center">${escapeHtml(r.package_dimension)}</td>
                        <td class="text-right">${fmtNum(r.cubic_meter, 3)}</td>
                        <td class="text-center">${escapeHtml(r.container_no)}</td>
                        <td class="text-center">${escapeHtml(r.seal_no)}</td>
                    </tr>
                `
            });
        });

        const poDisplay = g.po_item ? `${g.po_no} / ${g.po_item}` : g.po_no;
        rowObjects.push({
            weight: 1.1,
            html: `
                <tr class="pk-subtotal">
                    <td colspan="4" class="text-left"><b>PO NO.:</b> &nbsp;&nbsp;&nbsp;&nbsp; ${escapeHtml(poDisplay)}</td>
                    <td class="text-right" style="white-space: nowrap;">${fmtNum(g.sub_pkg, 0)} &nbsp; ${escapeHtml(g.package_uom)}</td>
                    <td class="text-right">${fmtNum(g.sub_gross, 2)}</td>
                    <td class="text-right">${fmtNum(g.sub_net, 2)}</td>
                    <td class="text-right">${g.sub_piece > 0 ? fmtNum(g.sub_piece, 0) : ''}</td>
                    <td colspan="4"></td>
                </tr>
            `
        });
    });

    rowObjects.push({
        weight: 1.2,
        html: `
            <tr class="pk-grandtotal">
                <td colspan="4">GRAND TOTAL</td>
                <td class="text-right" style="white-space: nowrap;">${fmtNum(grandPkg, 0)} PACKAGE</td>
                <td class="text-right">${fmtNum(grandGross, 2)}</td>
                <td class="text-right">${fmtNum(grandNet, 2)}</td>
                <td class="text-right">${grandPiece > 0 ? fmtNum(grandPiece, 0) : ''}</td>
                <td></td>
                <td class="text-right">${fmtNum(grandCbm, 3)}</td>
                <td colspan="2"></td>
            </tr>
        `
    });

    const pages = paginateRows(rowObjects, 30);
    const totalPages = pages.length;

    const theadHtml = `
        <thead>
            <tr>
                <th style="width:7%;">INV. SKID<br>ITEM NO.</th>
                <th style="width:11%;">PRODUCT<br>NO.</th>
                <th style="width:8%;">ALLOY<br>TEMPER</th>
                <th style="width:12.5%;">SIZE</th>
                <th style="width:8.5%;">NO. OF<br>PACKAGE</th>
                <th style="width:7.5%;">GROSS W.<br>(${escapeHtml(uomWt)})</th>
                <th style="width:7.5%;">NET W.<br>(${escapeHtml(uomWt)})</th>
                <th style="width:5.5%;">NET<br>PIECE</th>
                <th style="width:10.5%;">DIMENSION<br>(W x L x H - ${escapeHtml(uomDim)})</th>
                <th style="width:6%;">CUBIC<br>METER</th>
                <th style="width:9%;">CONTAINER<br>NO.</th>
                <th style="width:7%;">SEAL NO.</th>
            </tr>
        </thead>
    `;

    const extraRemarksHtml = (hdr.remarks.length > 0)
        ? `<div class="pk-cert-box">${hdr.remarks.map(m => escapeHtml(m)).join('<br>')}</div>`
        : '';

    const pagesHtml = pages.map((pageRows, idx) => {
        const isLast = (idx === totalPages - 1);
        return `
            <div class="pk-page ${isLast ? '' : 'pk-page-break'}">
                ${buildPageHeader(hdr, idx + 1, totalPages, 'SHIP TO :', false, null, showPreprintGuide)}
                    <table class="pk-grid">
                        ${theadHtml}
                        <tbody>
                            ${pageRows.join('')}
                        </tbody>
                    </table>
                    ${isLast ? extraRemarksHtml : ''}
                </div>
            </div>
        `;
    }).join('');

    return `${getPackingListCss()}<div class="pk-doc">${pagesHtml}</div>`;
}