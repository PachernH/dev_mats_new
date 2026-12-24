function joTodayShortDate() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const yyyy = d.getFullYear();
    return `${mm}/${dd}/${yyyy}`;
}

function joFmtNum(val, decimals = 2, blankIfZero = false) {
    const num = Number(val || 0);
    if (blankIfZero && num === 0) return '';
    return num.toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function joEsc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderJobOrderPages(data) {
    const h = data.header;
    const items = data.items || [];
    const printDate = joTodayShortDate();

    const ROWS_PER_PAGE = 17;
    const pages = [];
    for (let i = 0; i < items.length; i += ROWS_PER_PAGE) {
        pages.push(items.slice(i, i + ROWS_PER_PAGE));
    }
    if (pages.length === 0) pages.push([]);

    const totalPages = pages.length;

    const html = pages.map((pageItems, pageIdx) => {
        const pageNo = pageIdx + 1;
        const isLastPage = pageNo === totalPages;

        let rowsHtml = '';
        for (let i = 0; i < ROWS_PER_PAGE; i++) {
            const it = pageItems[i];
            if (it) {
                rowsHtml += `
                    <tr class="jo-grid-row">
                        <td class="jo-c">${joEsc(it.coil_reference)}</td>
                        <td class="jo-l">${joEsc(it.specification)}</td>
                        <td class="jo-r">${joFmtNum(it.coil_actual_weight, 2, true)}</td>
                        <td class="jo-r">${joFmtNum(it.coil_produce_weight, 2, true)}</td>
                        <td class="jo-r">${joFmtNum(it.coil_scrap_weight, 2, true)}</td>
                        <td class="jo-r">${joFmtNum(it.coil_balance_weight, 2, true)}</td>
                        <td class="jo-c">${it.total_pass > 0 ? it.total_pass : ''}</td>
                        <td class="jo-c">${joEsc(it.product_no)}</td>
                        <td class="jo-c">${joEsc(it.coil_no)}</td>
                        <td class="jo-c">${joEsc(it.produce_date)}</td>
                        <td class="jo-c">${joEsc(it.start_time)}</td>
                        <td class="jo-c">${joEsc(it.end_time)}</td>
                        <td class="jo-r">${joFmtNum(it.produce_weight, 2, true)}</td>
                        <td class="jo-r">${joFmtNum(it.top_weight, 2, true)}</td>
                        <td class="jo-r">${joFmtNum(it.bottom_weight, 2, true)}</td>
                        <td class="jo-l">${joEsc(it.operator)}</td>
                    </tr>
                `;
            } else {
                rowsHtml += `
                    <tr class="jo-grid-row">
                        <td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td>
                        <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                    </tr>
                `;
            }
        }

        const barcodeId = `jo-barcode-${pageIdx}`;

        return `
            <div class="a4-landscape-sheet" style="page-break-after: ${isLastPage ? 'auto' : 'always'};">
                <div class="jo-doc">
                    <div class="jo-outer-box">
                        <!-- Top Header -->
                        <div class="jo-top-header">
                            <div>
                                <div class="jo-comp-name">MEYER ALUMINIUM (THAILAND) CO.,LTD.</div>
                                <div class="jo-doc-title">JOB ORDER</div>
                            </div>
                            <div class="jo-meta-right">
                                <div><span class="jo-mlbl">PRINT DATE</span> : ${joEsc(printDate)} &nbsp;&nbsp;&nbsp;&nbsp; Page ${pageNo} of ${totalPages}</div>
                                <div><span class="jo-mlbl">PRINTING BY</span> : ${joEsc(h.printing_by)} &nbsp;&nbsp;&nbsp;&nbsp; TIME : ${h.job_label}</div>
                            </div>
                        </div>

                        <!-- Upper Info Table + Barcode -->
                        <div class="jo-upper-wrap">
                            <div class="jo-upper-left">
                                <table class="jo-info-tbl">
                                    <tr>
                                        <th style="width:12%;">JOB ORDER</th>
                                        <th style="width:12%;">SCHEDULE</th>
                                        <th style="width:11%;">PRODUCT</th>
                                        <th style="width:27%;">WORK PROCESS</th>
                                        <th style="width:16%;">JOB WEIGHT</th>
                                        <th style="width:9%;">PIECE</th>
                                        <th style="width:6.5%;">MAX</th>
                                        <th style="width:6.5%;">MIN</th>
                                    </tr>
                                    <tr>
                                        <td class="jo-c jo-b" style="font-size:11px;">${joEsc(h.job_order)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.schedule_date)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.product_id)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.work_process)}</td>
                                        <td class="jo-c jo-b">${joFmtNum(h.job_release_weight, 2)} ${joEsc(h.job_uom_weight)}</td>
                                        <td class="jo-r">${joFmtNum(h.job_release_piece, 0)}</td>
                                        <td class="jo-c">${h.job_max_tolerance}</td>
                                        <td class="jo-c">${h.job_min_tolerance}</td>
                                    </tr>
                                </table>

                                <table class="jo-spec-tbl">
                                    <tr>
                                        <td rowspan="3" style="width:12%; text-align:center; vertical-align:middle;">PRODUCE<br>SPECIFICATION</td>
                                        <th style="width:8%;">ALLOY</th>
                                        <th colspan="3" style="width:18%;">TEMPER</th>
                                        <th colspan="3" style="width:19%;">GRADE</th>
                                        <th style="width:5%;">SG</th>
                                        <th style="width:6%;">MG</th>
                                        <th style="width:8%;">TH.</th>
                                        <th style="width:8%;">WIDTH</th>
                                        <th style="width:8%;">LENGTH</th>
                                        <th style="width:8%;">WEIGHT/PIECE</th>
                                    </tr>
                                    <tr>
                                        <td class="jo-c jo-b">${joEsc(h.job_alloy)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.job_temper)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.job_produce_temper1)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.job_produce_temper2)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.job_grade)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.job_produce_grade1)}</td>
                                        <td class="jo-c jo-b">${joEsc(h.job_produce_grade2)}</td>
                                        <td class="jo-c">${joEsc(h.job_surface_grade)}</td>
                                        <td class="jo-c">${joEsc(h.job_metal_grade)}</td>
                                        <td class="jo-c jo-b">${joFmtNum(h.job_thickness, 3)}</td>
                                        <td class="jo-c jo-b">${joFmtNum(h.job_width, 3)}</td>
                                        <td class="jo-c jo-b">${joFmtNum(h.job_length, 3)}</td>
                                        <td class="jo-c jo-b">${joFmtNum(h.weight_piece, 4)}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="6" class="jo-c" style="font-size:8px;">SHEET SIZE FOR CIRCLE SHEAR OR STRETCHER</td>
                                        <td colspan="3" class="jo-c" style="font-size:8px;">ESTIMATE CUT SHEET WT.</td>
                                        <td colspan="4" class="jo-c">${joFmtNum(h.cut_weight_piece, 2)}</td>
                                    </tr>
                                </table>

                                <table class="jo-info-tbl" style="margin-top:4px;">
                                    <tr>
                                        <th style="width:16%;">SALE ORDER NO.</th>
                                        <th style="width:12%;">DELIVERY</th>
                                        <th style="width:28%;">P.O. NO.</th>
                                        <th style="width:6%;">FULL</th>
                                        <th style="width:16%;">ORDER WEIGHT</th>
                                        <th style="width:9%;">PIECE</th>
                                        <th style="width:6.5%;">MAX</th>
                                        <th style="width:6.5%;">MIN</th>
                                    </tr>
                                    <tr>
                                        <td class="jo-c jo-b">${joEsc(h.saleorder_no)} : ${joEsc(h.saleorder_item)}</td>
                                        <td class="jo-c">${joEsc(h.confirm_date)}</td>
                                        <td class="jo-c">${joEsc(h.po_no)}</td>
                                        <td class="jo-c">${joEsc(h.full_coil)}</td>
                                        <td class="jo-c">${joFmtNum(h.ctm2_order_weight, 2)} ${joEsc(h.ctm2_uom_weight)}</td>
                                        <td class="jo-r">${joFmtNum(h.ctm2_order_piece, 0)}</td>
                                        <td class="jo-c">${h.ctm2_max_tolerance}</td>
                                        <td class="jo-c">${h.ctm2_min_tolerance}</td>
                                    </tr>
                                </table>

                                <table class="jo-info-tbl">
                                    <tr>
                                        <td class="jo-c" style="width:12%;">CUSTOMER</td>
                                        <td class="jo-l" style="width:56%;"><b>${joEsc(h.customer_id)}</b> : ${joEsc(h.customer_name)}</td>
                                        <td class="jo-c" style="width:14%;">MATERIAL IN</td>
                                        <td class="jo-c jo-b" style="width:18%;">${joEsc(h.material_in)}</td>
                                    </tr>
                                </table>

                                <table class="jo-spec-tbl">
                                    <tr>
                                        <td rowspan="2" style="width:12%; text-align:center; vertical-align:middle;">CUSTOMER<br>SPECIFICATION</td>
                                        <th style="width:8%;">ALLOY</th>
                                        <th style="width:18%;">TEMPER</th>
                                        <th style="width:19%;">GRADE</th>
                                        <th style="width:5%;">SG</th>
                                        <th style="width:6%;">MG</th>
                                        <th style="width:8%;">TH.</th>
                                        <th style="width:8%;">WIDTH</th>
                                        <th style="width:8%;">LENGTH</th>
                                        <th rowspan="2" style="width:8%; text-align:center; vertical-align:middle;">${joEsc(h.ctm2_uom_dimension)}</th>
                                    </tr>
                                    <tr>
                                        <td class="jo-c">${joEsc(h.job_alloy)}</td>
                                        <td class="jo-c">${joEsc(h.job_temper)}</td>
                                        <td class="jo-c">-</td>
                                        <td class="jo-c">${joEsc(h.job_surface_grade)}</td>
                                        <td class="jo-c">${joEsc(h.job_metal_grade)}</td>
                                        <td class="jo-c">${joFmtNum(h.job_thickness, 3)}</td>
                                        <td class="jo-c">${joFmtNum(h.job_width, 3)}</td>
                                        <td class="jo-c">${joFmtNum(h.job_length, 3)}</td>
                                    </tr>
                                </table>

                                <table class="jo-info-tbl">
                                    <tr>
                                        <td class="jo-c" style="width:12%;">JOB REMARK</td>
                                        <td class="jo-l" style="width:88%; padding-left:6px;">${joEsc(h.job_remark)}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="jo-barcode-box">
                                <svg id="${barcodeId}" class="jo-barcode-svg" data-code="${joEsc(h.job_order)}"></svg>
                            </div>
                        </div>

                        <!-- Production Grid Table -->
                        <table class="jo-grid-tbl">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="width:7.2%;">COIL NO.</th>
                                    <th rowspan="2" style="width:14.5%;">SPECIFICATION</th>
                                    <th rowspan="2" style="width:5.5%;">WEIGHT</th>
                                    <th rowspan="2" style="width:5.5%;">PRODUCE</th>
                                    <th rowspan="2" style="width:5.2%;">SCRAP</th>
                                    <th rowspan="2" style="width:5.5%;">BALANCE</th>
                                    <th rowspan="2" style="width:3.8%;">TOTAL<br>PASS</th>
                                    <th colspan="2" style="width:14.5%;">OUTPUT PRODUCT</th>
                                    <th rowspan="2" style="width:6.2%;">DATE<br>MM/DD/YY</th>
                                    <th colspan="2" style="width:9.2%;">TIME</th>
                                    <th rowspan="2" style="width:5.5%;">PRODUCE<br>kg.</th>
                                    <th colspan="2" style="width:8.6%;">PALLET WEIGHT</th>
                                    <th rowspan="2" style="width:8.8%;">OPERATOR</th>
                                </tr>
                                <tr>
                                    <th>PRODUCT NO.</th>
                                    <th>COIL NO.</th>
                                    <th>START</th>
                                    <th>END</th>
                                    <th>TOP</th>
                                    <th>BOTTOM</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rowsHtml}
                            </tbody>
                        </table>
                    </div>
                       
                        <!-- Footer Form No -->
                        <div class="jo-footer">
                            <span>FM-07-009</span>
                            <span>REV.0 / 5 MAR. 12</span>
                        </div>
                        
                </div>
            </div>
        `;
    }).join('');

    // คืนค่า HTML และให้หน้าหลักเรียก JsBarcode หลังแทรก DOM
    return html;
}

function renderJobOrderBarcodes() {
    document.querySelectorAll('.jo-barcode-svg').forEach(svg => {
        const code = svg.getAttribute('data-code');
        if (code && typeof JsBarcode !== 'undefined') {
            JsBarcode(svg, code, {
                format: 'CODE128',
                displayValue: false,
                width: 1.5,
                height: 44,
                margin: 0
            });
        }
    });
}