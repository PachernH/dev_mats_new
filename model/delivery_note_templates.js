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

function renderDeliveryNotePages(data, formCode) {
    const ROWS_PER_PAGE = 47;
    const items = data.items || [];
    const header = data.header;
    const cust = header.consignee;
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
    let htmlOutput = '';

    pages.forEach((pageItems, pageIndex) => {
        const currentPage = pageIndex + 1;
        const isLastPage = (currentPage === totalPages);

        // สร้างแถวรายการสินค้า
        let rowsHtml = '';
        pageItems.forEach(item => {
            const dimText = `${formatInt(item.dim_width)} X ${formatInt(item.dim_length)} X ${formatInt(item.dim_high)}`;
            rowsHtml += `
                <tr>
                    <td style="text-align:center;">${item.no}</td>
                    <td style="text-align:left;">${item.product_no}</td>
                    <td style="text-align:left;">${item.customer_part_no}</td>
                    <td style="text-align:left;">${item.po_no}</td>
                    <td style="text-align:center;">${item.alloy}</td>
                    <td style="text-align:center;">${item.temper}</td>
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

        // แถวสรุปยอด TOTAL (แสดงเฉพาะหน้าสุดท้าย)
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

        // ใช้ <colgroup> ล็อกความกว้างทุกคอลัมน์แยกกัน ป้องกันหัวตารางซ้อนทับหรือเบียดกัน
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

        htmlOutput += `
            <div class="a4-portrait-sheet">
                <div class="dn-doc">
                    <div class="dn-title">DELIVERY NOTE</div>

                    <div class="dn-meta-wrap">
                        <table class="dn-meta-table">
                            <tr>
                                <td class="dn-meta-label">INVOICE NO.</td>
                                <td class="dn-meta-inv">: ${header.invoice_no}</td>
                            </tr>
                            <tr>
                                <td class="dn-meta-label">INVOICE DATE</td>
                                <td>: ${header.invoice_date}</td>
                            </tr>
                            <tr>
                                <td class="dn-meta-label">PAGE NO.</td>
                                <td>: Page ${currentPage} of ${totalPages}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="dn-cust-box">
                        <div class="dn-cust-left">
                            <table class="dn-cust-table">
                                <tr>
                                    <td class="dn-cust-lbl">CUSTOMER</td>
                                    <td>: ${cust.company}</td>
                                </tr>
                                <tr>
                                    <td class="dn-cust-lbl">ADDRESS</td>
                                    <td>: ${cust.address1}</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>: ${cust.address2}</td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>: ${cust.address3}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="dn-cust-right">
                            <table class="dn-cust-table" style="margin-top: 14px;">
                                <tr>
                                    <td class="dn-cust-lbl">TELEPHONE</td>
                                    <td>: ${cust.telephone}</td>
                                </tr>
                                <tr>
                                    <td class="dn-cust-lbl">FAX</td>
                                    <td>: ${cust.fax}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="dn-grid-wrapper">
                        <table class="dn-table">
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
    });

    return htmlOutput;
}