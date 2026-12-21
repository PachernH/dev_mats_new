function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatNum(val, decimals = 2) {
    const num = parseFloat(val);
    if (isNaN(num) || num === 0) return '';
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function formatInt(val) {
    const num = parseFloat(val);
    if (isNaN(num) || num === 0) return '';
    return Math.round(num).toLocaleString('en-US');
}

function getDeliveryNoteCss() {
    return `
    <style>
        .dn-doc {
            font-family: 'Arial', 'Tahoma', sans-serif;
            font-size: 10.5px;
            color: #000;
            line-height: 1.25;
            letter-spacing: 0.1px;
        }
        .dn-page {
            box-sizing: border-box;
            position: relative;
            width: 210mm;
            height: 279.4mm;          /* 11 นิ้วพอดีกระดาษต่อเนื่อง */
            padding: 8mm 4mm 4mm 4mm; /* เว้นขอบบน 8mm กันเครื่อง Dot Matrix ตัดกรอบบน */
            overflow: hidden;
            background: #fff;
            margin: 0 auto;
        }
        .dn-page-break {
            page-break-after: always;
            break-after: page;
        }

        /* กรอบสี่เหลี่ยมสีดำใหญ่ ครอบตั้งแต่หัวกระดาษลงไปถึงท้ายหน้า */
        .dn-body-frame {
            border: 1.5px solid #000;
            box-sizing: border-box;
            width: 100%;
            height: 266mm;            /* พอดี 279.4mm - padding(8mm + 4mm) */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* โซน Pre-print ด้านบน (48mm + padding-top 8mm = 56mm รองรับโลโก้ 5.4 cm) */
        .dn-preprint-header {
            position: relative;
            width: 100%;
            height: 48mm;
            flex-shrink: 0;
            box-sizing: border-box;
        }
        .dn-logo-guide {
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
        .dn-logo-guide strong { font-size: 20px; color: #475569; letter-spacing: 1px; }
        .dn-logo-guide span { font-size: 9px; line-height: 1.35; }

        .dn-title {
            position: absolute;
            top: 9mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1.2px;
        }
        .dn-original-guide {
            position: absolute;
            top: 10mm;
            right: 14mm;
            font-size: 10px;
            font-weight: bold;
            color: #94a3b8;
            border: 1px dashed #cbd5e1;
            padding: 1px 6px;
        }
        .dn-inv-meta {
            position: absolute;
            bottom: 3mm;
            right: 2mm;
            width: 76mm;
            border-collapse: collapse;
            font-size: 11px;
        }
        .dn-inv-meta td {
            padding: 1.5px 2px;
            vertical-align: top;
        }

        /* กล่อง CUSTOMER / ADDRESS (ใช้เส้นคั่นแนวนอนใต้โลโก้เหมือน Packing List) */
        .dn-box-top {
            border-top: 1px solid #000;
            padding: 4px 6px 5px 6px;
            margin-bottom: 0;
            flex-shrink: 0;
        }
        .dn-meta-table { width: 100%; border-collapse: collapse; font-size: 10px; }
        .dn-meta-table td { vertical-align: top; padding: 1px 2px; }

        /* พื้นที่ตารางรายการสินค้า (ขยายเต็มพื้นที่ที่เหลือจนถึงกล่องลายเซ็น) */
        .dn-grid-wrapper {
            flex: 1;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .dn-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            font-size: 8.6px;
        }
        .dn-grid th {
            padding: 3px 2px;
            font-weight: bold;
            text-align: center;
            vertical-align: bottom;
            line-height: 1.2;
            font-size: 8.3px;
            white-space: nowrap;
            overflow: hidden;
        }
        .dn-grid thead tr:first-child th {
            border-top: 1.5px solid #000 !important;
        }
        .dn-grid thead tr:last-child th {
            border-bottom: 1.5px solid #000 !important;
        }
        .dn-grid thead tr:first-child th[rowspan="2"] {
            border-bottom: 1.5px solid #000 !important;
        }
        .dn-grid td {
            padding: 1px 2.5px;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
            line-height: 1.12;
        }
        .dn-total-row td {
            border-top: 1px solid #000;
            border-bottom: 1.5px solid #000;
            font-weight: bold;
            padding: 3px 2.5px;
            font-size: 8.8px;
        }

        /* กล่องลายเซ็น 3 ช่องด้านล่างสุด */
        .dn-sign-box {
            border-top: 1.5px solid #000;
            height: 54px;
            flex-shrink: 0;
            display: flex;
            width: 100%;
        }
        .dn-sign-grid {
            display: flex;
            width: 100%;
            height: 100%;
        }
        .dn-sign-col {
            flex: 1;
            border-right: 1px solid #000;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            padding: 0 12px 5px 12px;
            font-size: 9.5px;
            font-weight: bold;
        }
        .dn-sign-col:last-child {
            border-right: none;
        }
        .dn-sign-line {
            width: 100%;
            border-bottom: 1px solid #000;
            margin-bottom: 3px;
        }

        @media screen {
            .dn-page-break {
                margin-bottom: 28px;
                border-bottom: 2px dashed #cbd5e1;
            }
        }
        @media print {
            @page {
                size: 210mm 279.4mm;
                margin: 0;
            }
            .dn-logo-guide, .dn-original-guide {
                display: none !important;
            }
            .dn-grid tr { break-inside: avoid; }
            .dn-body-frame {
                border: 1.5px solid #000;
                height: 266mm;
            }
            .dn-page {
                width: 210mm;
                height: 279.4mm;
                margin-bottom: 0;
                box-shadow: none;
            }
            .dn-page-break {
                page-break-after: always;
                break-after: page;
                margin-bottom: 0;
                border-bottom: none;
            }
        }
    </style>
    `;
}

function renderDeliveryNotePages(data, formCode, options = {}) {
    const showPreprintGuide = options.showPreprintGuide !== false;
    const ROWS_PER_PAGE = 47;
    const items = data.items || [];
    const header = data.header;
    const cust = header.consignee || {};
    const isForm2 = (formCode === 'DLVNFORM2');

    // คำนวณยอดรวมทั้งหมด (สำหรับแสดงหน้าสุดท้าย)
    let totalPieces = 0;
    let totalNetWeight = 0;
    let totalGrossWeight = 0;

    items.forEach(item => {
        totalPieces += parseFloat(item.net_piece || 0);
        totalNetWeight += parseFloat(item.net_weight || 0);
        totalGrossWeight += parseFloat(item.gross_weight || 0);
    });

    // แบ่งข้อมูลเป็นชุดละ 47 บรรทัด
    const pages = [];
    if (items.length === 0) {
        pages.push([]);
    } else {
        for (let i = 0; i < items.length; i += ROWS_PER_PAGE) {
            pages.push(items.slice(i, i + ROWS_PER_PAGE));
        }
    }

    const totalPages = pages.length;

    const guideHtml = showPreprintGuide ? `
        <div class="dn-logo-guide">
            <strong>MAT</strong>
            <span>MEYER ALUMINIUM (THAILAND) CO., LTD.</span>
            <span>(พื้นที่ Pre-print 5.4 cm — จะถูกซ่อนตอนสั่งพิมพ์จริง)</span>
        </div>
        <div class="dn-original-guide">ORIGINAL</div>
    ` : '';

    const tableStructureHtml = isForm2 ? `
        <colgroup>
            <col style="width: 3.5%;">  <!-- NO. -->
            <col style="width: 11.5%;"> <!-- PRODUCT NO. -->
            <col style="width: 15.5%;"> <!-- CUSTOMER PART NO. -->
            <col style="width: 11.5%;"> <!-- P.O. NO. -->
            <col style="width: 4.5%;">  <!-- A -->
            <col style="width: 3.5%;">  <!-- TP -->
            <col style="width: 4.5%;">  <!-- TH -->
            <col style="width: 5.5%;">  <!-- W -->
            <col style="width: 5.5%;">  <!-- L -->
            <col style="width: 14.5%;"> <!-- DIMENSION (mm.) -->
            <col style="width: 5.5%;">  <!-- NET pcs. -->
            <col style="width: 7.25%;"> <!-- NET kg. -->
            <col style="width: 7.25%;"> <!-- GROSS WT. kg. -->
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2">NO.</th>
                <th rowspan="2" style="text-align:left;">PRODUCT NO.</th>
                <th rowspan="2" style="text-align:left;">CUSTOMER PART NO.</th>
                <th rowspan="2" style="text-align:left;">P.O. NO.</th>
                <th rowspan="2">A</th>
                <th rowspan="2">TP</th>
                <th rowspan="2" style="text-align:right;">TH</th>
                <th rowspan="2" style="text-align:right;">W</th>
                <th rowspan="2" style="text-align:right;">L</th>
                <th>DIMENSION (mm.)</th>
                <th colspan="2">NET</th>
                <th style="text-align:right;">GROSS WT.</th>
            </tr>
            <tr>
                <th style="padding-top:0;">W &nbsp;&nbsp; L &nbsp;&nbsp; H</th>
                <th style="text-align:right; padding-top:0;">pcs.</th>
                <th style="text-align:right; padding-top:0;">kg.</th>
                <th style="text-align:right; padding-top:0;">kg.</th>
            </tr>
        </thead>
    ` : `
        <colgroup>
            <col style="width: 3.8%;">  <!-- NO. -->
            <col style="width: 12.2%;"> <!-- PRODUCT NO. -->
            <col style="width: 16.5%;"> <!-- CUSTOMER PART NO. -->
            <col style="width: 12.5%;"> <!-- P.O. NO. -->
            <col style="width: 4.8%;">  <!-- A -->
            <col style="width: 3.7%;">  <!-- TP -->
            <col style="width: 4.8%;">  <!-- TH -->
            <col style="width: 5.8%;">  <!-- W -->
            <col style="width: 5.8%;">  <!-- L -->
            <col style="width: 15.1%;"> <!-- DIMENSION (mm.) -->
            <col style="width: 7.5%;">  <!-- NET WT. -->
            <col style="width: 7.5%;">  <!-- GROSS WT. -->
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2">NO.</th>
                <th rowspan="2" style="text-align:left;">PRODUCT NO.</th>
                <th rowspan="2" style="text-align:left;">CUSTOMER PART NO.</th>
                <th rowspan="2" style="text-align:left;">P.O. NO.</th>
                <th rowspan="2">A</th>
                <th rowspan="2">TP</th>
                <th rowspan="2" style="text-align:right;">TH</th>
                <th rowspan="2" style="text-align:right;">W</th>
                <th rowspan="2" style="text-align:right;">L</th>
                <th>DIMENSION (mm.)</th>
                <th style="text-align:right;">NET WT.</th>
                <th style="text-align:right;">GROSS WT.</th>
            </tr>
            <tr>
                <th style="padding-top:0;">W &nbsp;&nbsp;&nbsp; L &nbsp;&nbsp;&nbsp; H</th>
                <th style="text-align:right; padding-top:0;">( kg. )</th>
                <th style="text-align:right; padding-top:0;">( kg. )</th>
            </tr>
        </thead>
    `;

    const pagesHtml = pages.map((pageItems, pageIndex) => {
        const currentPage = pageIndex + 1;
        const isLastPage = (currentPage === totalPages);

        let rowsHtml = '';
        pageItems.forEach(item => {
            const dimText = `${formatInt(item.dim_width)} X ${formatInt(item.dim_length)} X ${formatInt(item.dim_high)}`;
            rowsHtml += `
                <tr>
                    <td style="text-align:center;">${item.no}</td>
                    <td style="text-align:left;">${escapeHtml(item.product_no)}</td>
                    <td style="text-align:left;">${escapeHtml(item.customer_part_no)}</td>
                    <td style="text-align:left;">${escapeHtml(item.po_no)}</td>
                    <td style="text-align:center;">${escapeHtml(item.alloy)}</td>
                    <td style="text-align:center;">${escapeHtml(item.temper)}</td>
                    <td style="text-align:right;">${formatNum(item.thickness, 2)}</td>
                    <td style="text-align:right;">${formatNum(item.width, 2)}</td>
                    <td style="text-align:right;">${formatNum(item.length, 2)}</td>
                    <td style="text-align:center;">${dimText}</td>
                    ${isForm2 ? `<td style="text-align:right;">${formatInt(item.net_piece)}</td>` : ''}
                    <td style="text-align:right;">${formatNum(item.net_weight, 2)}</td>
                    <td style="text-align:right;">${formatNum(item.gross_weight, 2)}</td>
                </tr>
            `;
        });

        let totalRowHtml = '';
        if (isLastPage) {
            totalRowHtml = `
                <tr class="dn-total-row">
                    <td colspan="9" style="text-align:left;">TOTAL</td>
                    <td style="text-align:center;">${items.length} PACKAGE</td>
                    ${isForm2 ? `<td style="text-align:right;">${formatInt(totalPieces)}</td>` : ''}
                    <td style="text-align:right;">${formatNum(totalNetWeight, 2)}</td>
                    <td style="text-align:right;">${formatNum(totalGrossWeight, 2)}</td>
                </tr>
            `;
        }

        return `
            <div class="dn-page ${isLastPage ? '' : 'dn-page-break'}">
                <div class="dn-body-frame">
                    <div class="dn-preprint-header">
                        ${guideHtml}
                        <div class="dn-title">DELIVERY NOTE</div>
                        <table class="dn-inv-meta">
                            <tr>
                                <td style="width:42%; font-weight:bold;">INVOICE NO. :</td>
                                <td style="width:58%; font-weight:bold;">${escapeHtml(header.invoice_no)}</td>
                            </tr>
                            <tr>
                                <td style="font-weight:bold;">INVOICE DATE :</td>
                                <td>${escapeHtml(header.invoice_date)}</td>
                            </tr>
                            <tr>
                                <td style="font-weight:bold;">PAGE NO. :</td>
                                <td>Page ${currentPage} of ${totalPages}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="dn-box-top">
                        <table class="dn-meta-table">
                            <tr>
                                <td style="width:62%;">
                                    <table style="width:100%; border-collapse:collapse;">
                                        <tr><td style="width:76px; font-weight:bold;">CUSTOMER :</td><td style="font-weight:bold;">${escapeHtml(cust.company)}</td></tr>
                                        <tr><td style="font-weight:bold;">ADDRESS :</td><td>${escapeHtml(cust.address1)}</td></tr>
                                        <tr><td></td><td>${escapeHtml(cust.address2)}</td></tr>
                                        <tr><td></td><td>${escapeHtml(cust.address3)}</td></tr>
                                    </table>
                                </td>
                                <td style="width:38%;">
                                    <table style="width:100%; border-collapse:collapse; margin-top:12px;">
                                        <tr><td style="width:82px; font-weight:bold;">TELEPHONE :</td><td>${escapeHtml(cust.telephone)}</td></tr>
                                        <tr><td style="font-weight:bold;">FAX :</td><td>${escapeHtml(cust.fax)}</td></tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="dn-grid-wrapper">
                        <table class="dn-grid">
                            ${tableStructureHtml}
                            <tbody>
                                ${rowsHtml}
                                ${totalRowHtml}
                            </tbody>
                        </table>
                    </div>

                    <div class="dn-sign-box">
                        <div class="dn-sign-grid">
                            <div class="dn-sign-col">
                                <div class="dn-sign-line"></div>
                                <span>DELIVERED BY</span>
                            </div>
                            <div class="dn-sign-col">
                                <div class="dn-sign-line"></div>
                                <span>RECEIVED BY</span>
                            </div>
                            <div class="dn-sign-col">
                                <div class="dn-sign-line"></div>
                                <span>AUTHORIZED SIGNATURE</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');

    return `${getDeliveryNoteCss()}<div class="dn-doc">${pagesHtml}</div>`;
}