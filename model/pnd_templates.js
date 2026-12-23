const PND_COMPANY = {
    nameShort: 'บจก. ไมย์เออร์ อลูมิเนียม (ประเทศไทย)',
    nameFull: 'บริษัท ไมย์เออร์ อลูมิเนียม (ประเทศไทย) จำกัด',
    taxId: '0205540005684',
    houseNo: '38/32',
    moo: '5',
    road: 'สุขุมวิท',
    tumbon: 'ทุ่งสุขลา',
    aumper: 'ศรีราชา',
    province: 'ชลบุรี',
    postcode: '20230',
    phone: '(038) 400652 - 62',
    signerName: '( คุณสุริยะ นาคลิ้ม )',
    signerPosition: 'ผู้ช่วยผู้จัดการแผนกบัญชีและการเงิน'
};

function fmtNum(n) {
    const val = parseFloat(n) || 0;
    return val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function fmtTaxBoxes(taxStr, small = false) {
    const clean = (taxStr || '').replace(/\D/g, '').padEnd(13, ' ').slice(0, 13);
    const groups = [
        clean.slice(0, 1),
        clean.slice(1, 5),
        clean.slice(5, 10),
        clean.slice(10, 12),
        clean.slice(12, 13)
    ];
    const cls = small ? 'pnd-digit-sm' : 'pnd-digit';
    return groups.map(g =>
        g.split('').map(ch => `<span class="${cls}">${ch === ' ' ? '&nbsp;' : ch}</span>`).join('')
    ).join('<span class="pnd-dash">-</span>');
}

function renderEmptyTax10Boxes() {
    const groups = [1, 4, 4, 1];
    return groups.map(cnt =>
        Array(cnt).fill('<span class="pnd-digit-sm">&nbsp;</span>').join('')
    ).join('<span class="pnd-dash">-</span>');
}

function renderEmptyBranchBoxes() {
    return Array(5).fill('<span class="pnd-digit-sm">&nbsp;</span>').join('');
}

/**
 * แสดง Checkbox เดือน 4 คอลัมน์ x 3 แถว
 * ปรับขนาดฟอนต์อัตโนมัติไม่ให้ "(11) พฤศจิกายน" ตกกรอบใน ภ.ง.ด. 3
 */
function renderMonthCheckboxes(activeMonth, is53 = true) {
    const months = [
        ['01', 'มกราคม'], ['04', 'เมษายน'], ['07', 'กรกฎาคม'], ['10', 'ตุลาคม'],
        ['02', 'กุมภาพันธ์'], ['05', 'พฤษภาคม'], ['08', 'สิงหาคม'], ['11', 'พฤศจิกายน'],
        ['03', 'มีนาคม'], ['06', 'มิถุนายน'], ['09', 'กันยายน'], ['12', 'ธันวาคม']
    ];
    const fontSize = is53 ? '9.8px' : '7.8px';
    const gap = is53 ? '5px 4px' : '4px 2px';
    const chkStyle = is53 ? '' : 'width:10px; height:10px; line-height:10px; font-size:8px;';

    let html = `<div style="display:grid; grid-template-columns:repeat(4, auto); justify-content:space-between; gap:${gap}; font-size:${fontSize};">`;
    months.forEach(([mm, name]) => {
        const mark = (mm === activeMonth) ? '/' : '&nbsp;';
        html += `<div style="white-space:nowrap; display:flex; align-items:center; gap:2px;"><span class="pnd-chk" style="${chkStyle}">${mark}</span>(${parseInt(mm, 10)}) ${name}</div>`;
    });
    html += '</div>';
    return html;
}

/**
 * 1) ใบปะหน้า ภ.ง.ด. 3 และ ภ.ง.ด. 53 (ไม่มีกรอบนอก เน้นข้อความตัวหนาตามต้นฉบับ)
 */
function renderPndCover(data) {
    const m = data.meta;
    const is53 = (m.tax_category === '53');
    const formTitle = is53 ? 'ภ.ง.ด. 53' : 'ภ.ง.ด. 3';
    const lawSubtitle = is53
        ? 'ตามมาตรา 3 เตรส และมาตรา 69 ทวิ<br>และการเสียภาษีตามมาตรา 65 จัตวา แห่งประมวลรัษฎากร'
        : 'ตามมาตรา 59 แห่งประมวลรัษฎากร<br><small>สำหรับการหักภาษี ณ ที่จ่ายตามมาตรา 3 เตรส และ มาตรา 50 (3) (4) (5)<br>กรณีการจ่ายเงินได้พึงประเมินตามมาตรา 40 (5) (6) (7) (8) และการเสียภาษีตามมาตรา 48 ทวิ แห่งประมวลรัษฎากร</small>';

    const rdCallCenter = is53
        ? 'สอบถามข้อมูลเพิ่มเติมได้ที่ศูนย์บริการข้อมูลสรรพากร RD Call Center โทร. 0 - 2272 - 8000, 0 - 2272 - 9000'
        : 'สอบถามข้อมูลเพิ่มเติมได้ที่ศูนย์บริการข้อมูลสรรพากร RD Call Center โทร. 1161';

    const companyAddressHtml = `
        <table class="pnd-addr-table" style="font-size:10.5px; line-height:1.5; width:100%;">
            <tr>
                <td colspan="4"><b>ที่อยู่ :</b> อาคาร <span class="pnd-line" style="width:95px; text-align:center;"><b>-</b></span> ห้องเลขที่ <span class="pnd-line" style="width:45px; text-align:center;"><b>-</b></span> ชั้นที่ <span class="pnd-line" style="width:35px; text-align:center;"><b>-</b></span> หมู่บ้าน <span class="pnd-line" style="width:75px; text-align:center;"><b>-</b></span></td>
            </tr>
            <tr>
                <td colspan="4">เลขที่ <span class="pnd-line" style="width:80px; text-align:center;"><b>${PND_COMPANY.houseNo}</b></span> หมู่ที่ <span class="pnd-line" style="width:40px; text-align:center;"><b>${PND_COMPANY.moo}</b></span> ตรอก/ซอย <span class="pnd-line" style="width:140px; text-align:center;"><b>-</b></span></td>
            </tr>
            <tr>
                <td colspan="2">ถนน <span class="pnd-line" style="width:135px; text-align:center;"><b>${PND_COMPANY.road}</b></span></td>
                <td colspan="2">ตำบล/แขวง <span class="pnd-line" style="width:120px; text-align:center;"><b>${PND_COMPANY.tumbon}</b></span></td>
            </tr>
            <tr>
                <td colspan="2">อำเภอ/เขต <span class="pnd-line" style="width:105px; text-align:center;"><b>${PND_COMPANY.aumper}</b></span></td>
                <td colspan="2">จังหวัด <span class="pnd-line" style="width:135px; text-align:center;"><b>${PND_COMPANY.province}</b></span></td>
            </tr>
            <tr>
                <td colspan="4">รหัสไปรษณีย์ ${PND_COMPANY.postcode.split('').map(d => `<span class="pnd-digit-sm"><b>${d}</b></span>`).join('')} &nbsp;&nbsp; <b>โทรศัพท์ :</b> <span class="pnd-line" style="width:135px; text-align:center;"><b>${PND_COMPANY.phone}</b></span></td>
            </tr>
        </table>
    `;

    const companyTaxInner = `
        <div style="margin-bottom:2px;"><b>เลขประจำตัวผู้เสียภาษีอากร (13 หลัก)</b> ${fmtTaxBoxes(PND_COMPANY.taxId)}</div>
        <div style="font-size:8.5px; margin-bottom:4px;">(ของผู้มีหน้าที่หักภาษี ณ ที่จ่าย)</div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
            <div style="font-size:8.5px; line-height:1.25;"><b>เลขประจำตัวผู้เสียภาษีอากร</b><br><small>(ของผู้มีหน้าที่หักภาษี ณ ที่จ่าย<br>ที่เป็นผู้ไม่มีเลขประจำตัวผู้เสียภาษีอากร (13 หลัก)*)</small></div>
            <div>${renderEmptyTax10Boxes()}<div style="text-align:right; margin-top:3px; font-size:9.5px;"><b>สาขาที่</b> ${renderEmptyBranchBoxes()}</div></div>
        </div>
        <div style="margin-bottom:2px; font-size:10.5px;"><b>ชื่อผู้มีหน้าที่หักภาษี ณ ที่จ่าย (หน่วยงาน) :</b></div>
        <div style="text-align:center; font-weight:700; font-size:13.5px; border-bottom:1px dotted #000; padding-bottom:2px; margin-bottom:5px;">${PND_COMPANY.nameShort}</div>
        ${companyAddressHtml}
    `;

    const receiptInner = `
        <div style="padding:10px 10px 6px; font-size:10.5px; flex:1; display:flex; flex-direction:column; justify-content:space-between;">
            <div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <span><b>ใบเสร็จเล่มที่</b> <span class="pnd-line" style="width:60px;"></span></span>
                    <span><b>เลขที่</b> <span class="pnd-line" style="width:60px;"></span></span>
                </div>
                <div style="margin-bottom:16px;"><b>จำนวนเงิน</b> <span class="pnd-line" style="width:130px;"></span> <b>บาท</b></div>
            </div>
            <div style="text-align:center;">
                <div style="margin-bottom:8px;"><b>ลงชื่อ</b> <span class="pnd-line" style="width:130px;"></span> <b>ผู้รับเงิน</b></div>
                <div><b>วันที่</b> <span class="pnd-line" style="width:125px;"></span></div>
            </div>
        </div>
    `;

    const mainTopGrid = is53
        ? `
            <!-- ไม่มีกรอบนอก มีเฉพาะเส้นคั่นกลางและเส้นคั่นแนวนอนตามต้นฉบับ -->
            <div style="display:flex; width:100%; box-sizing:border-box; margin-top:2px;">
                <div style="display:flex; width:100%; box-sizing:border-box; margin-top:2px; border-bottom:1.2px solid #000;">
                <!-- คอลัมน์ซ้าย -->
                <div style="width:62%; border-right:1.2px solid #000; display:flex; flex-direction:column; box-sizing:border-box;">
                    <div style="padding:6px 10px 8px 2px; border-bottom:1px solid #000;">
                        ${companyTaxInner}
                    </div>
                    <div style="padding:6px 10px 6px 2px;">
                        <div style="margin-bottom:5px; font-size:10.5px;"><b>เดือนที่จ่ายเงินได้พึงประเมิน</b> <span style="font-size:8.5px;">(ให้ทำเครื่องหมาย "/" ลงใน "☐" หน้าชื่อเดือน) พ.ศ.</span> <span class="pnd-line" style="width:42px; text-align:center;"><b>${m.period_year_be}</b></span></div>
                        ${renderMonthCheckboxes(m.period_month)}
                    </div>
                </div>
                
                <!-- คอลัมน์ขวา -->
                <div style="width:38%; display:flex; flex-direction:column; box-sizing:border-box;">
                    <div style="padding:4px 8px 8px 10px; border-bottom:1px solid #000; font-size:10.5px; line-height:2;">
                        <div style="font-weight:700; text-align:center; border:1.2px solid #000; border-radius:6px; padding:2px 0; margin-bottom:6px; font-size:11px;">นำส่งภาษีตาม</div>
                        <div><span class="pnd-chk">/</span> <b>(1) มาตรา 3 เตรส แห่งประมวลรัษฎากร</b></div>
                        <div><span class="pnd-chk">&nbsp;</span> <b>(2) มาตรา 65 จัตวา แห่งประมวลรัษฎากร</b></div>
                        <div><span class="pnd-chk">&nbsp;</span> <b>(3) มาตรา 69 ทวิ แห่งประมวลรัษฎากร</b></div>
                    </div>
                    <div style="padding:8px 8px; border-bottom:1px solid #000; display:flex; justify-content:space-around; font-size:10.5px;">
                        <div><span class="pnd-chk">/</span> <b>(1) ยื่นปกติ</b></div>
                        <div><span class="pnd-chk">&nbsp;</span> <b>(2) ยื่นเพิ่มเติมครั้งที่</b> <span class="pnd-chk">&nbsp;</span></div>
                    </div>
                    ${receiptInner}
                </div>
                </div>
            </div>
        `
        : `
            <!-- เพิ่ม border-bottom:1.2px solid #000; เพื่อตีเส้นปิดด้านล่าง -->
            <div style="display:flex; width:100%; box-sizing:border-box; margin-top:2px; border-bottom:1.2px solid #000;">
                <div style="width:62%; border-right:1.2px solid #000; display:flex; flex-direction:column; box-sizing:border-box;">
                    <div style="padding:6px 10px 8px 2px; border-bottom:1px solid #000;">
                        ${companyTaxInner}
                    </div>
                    <div style="padding:8px 10px; display:flex; justify-content:space-around; font-size:10.5px;">
                        <div><span class="pnd-chk">/</span> <b>(1) ยื่นปกติ</b></div>
                        <div><span class="pnd-chk">&nbsp;</span> <b>(2) ยื่นเพิ่มเติมครั้งที่</b> <span class="pnd-chk">&nbsp;</span></div>
                    </div>
                </div>
                <div style="width:38%; display:flex; flex-direction:column; box-sizing:border-box;">
                    <div style="padding:6px 6px 8px 8px; border-bottom:1px solid #000;">
                        <div style="margin-bottom:4px; font-size:10.2px;"><b>เดือนที่จ่ายเงินได้พึงประเมิน</b></div>
                        <div style="font-size:8px; margin-bottom:5px;">(ให้ทำเครื่องหมาย "/" ลงใน "☐" หน้าชื่อเดือน) พ.ศ. <b>${m.period_year_be}</b></div>
                        ${renderMonthCheckboxes(m.period_month, false)}
                    </div>
                    ${receiptInner}
                </div>
            </div>
            <!-- แถบ นำส่งภาษีตาม (ไม่มีเส้นขอบบน/ล่าง) -->
            <div style="margin-top:6px; padding:6px 10px; font-size:11px;">
                <b>นำส่งภาษีตาม</b> &nbsp;&nbsp;
                <span class="pnd-chk">/</span> <b>(1) มาตรา 3 เตรส</b> &nbsp;&nbsp;
                <span class="pnd-chk">&nbsp;</span> <b>(2) มาตรา 48 ทวิ</b> &nbsp;&nbsp;
                <span class="pnd-chk">&nbsp;</span> <b>(3) มาตรา 50 (3) (4) (5)</b>
            </div>
        `;

    return `
        <div class="a4-portrait-sheet pnd-cover-doc" style="padding:8mm 9mm;">
        <!-- หัวรายงาน 2 กล่องขอบมน -->
        <div style="display:flex; gap:8px; align-items:stretch; margin-bottom:6px;">
            <!-- เพิ่ม overflow:hidden; และ padding-left:14px; เพื่อไม่ให้รูปทับเส้นขอบซ้าย -->
            <div style="flex:1; border:1.2px solid #000; border-radius:10px; padding:4px 12px 4px 14px; display:flex; align-items:center; gap:10px; overflow:hidden; box-sizing:border-box;">
                <div style="width:82px; height:82px; flex-shrink:0; display:flex; align-items:center; justify-content:center; margin-left:2px;">
                    <img src="Img/revenue.jpg" alt="กรมสรรพากร" style="width:120px; height:120px; object-fit:contain; border-radius:50%;">
                </div>
                <div style="flex:1; text-align:center;">
                    <div style="font-size:18px; font-weight:700; line-height:1.3;">แบบยื่นรายการภาษีเงินได้หัก ณ ที่จ่าย</div>
                    <div style="font-size:11.5px; line-height:1.35;">${lawSubtitle}</div>
                </div>
            </div>
            <div style="width:140px; border:1.2px solid #000; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:700;">
                ${formTitle}
            </div>
        </div>

            ${mainTopGrid}

            <!-- รายละเอียดการแนบ (รูปแบบตามต้นฉบับ) -->
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-top:14px; font-size:11.5px; padding:0 4px;">
                <!-- ฝั่งซ้าย -->
                <div style="width:41%; padding-top:14px; line-height:1.55;">
                    มีรายละเอียดการหักเป็นรายผู้มีเงินได้ ปรากฏตาม<br>รายการที่แนบอย่างใดอย่างหนึ่ง ดังนี้
                </div>

                <!-- ฝั่งขวา -->
                <div style="width:59%; line-height:1.6;">
                    <!-- ตัวเลือกที่ 1: ใบแนบ -->
                    <div style="display:flex; align-items:flex-start; gap:8px; margin-bottom:2px;">
                        <span style="display:inline-block; width:18px; height:18px; border:1px solid #000; flex-shrink:0; margin-top:2px;"></span>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span>ใบแนบ ${formTitle} ที่แนบมาพร้อมนี้ :</span>
                                <span style="white-space:nowrap;">จำนวน <span style="display:inline-block; width:52px; border-bottom:1px dotted #000; text-align:center;">${m.total_records}</span> ราย</span>
                            </div>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:2px;">
                                <span>หรือ</span>
                                <span style="white-space:nowrap;">จำนวน <span style="display:inline-block; width:52px; border-bottom:1px dotted #000; text-align:center;">${m.total_pages}</span> แผ่น</span>
                            </div>
                        </div>
                    </div>

                    <!-- ตัวเลือกที่ 2: สื่อบันทึกในระบบคอมพิวเตอร์ -->
                    <div style="display:flex; align-items:flex-start; gap:8px;">
                        <span style="display:inline-block; width:18px; height:18px; border:1px solid #000; flex-shrink:0; margin-top:2px;"></span>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span>สื่อบันทึกในระบบคอมพิวเตอร์ ที่แนบมาพร้อมนี้ :</span>
                                <span style="white-space:nowrap;">จำนวน <span style="display:inline-block; width:52px; border-bottom:1px dotted #000; text-align:center;"></span> ราย</span>
                            </div>
                            <div style="display:flex; justify-content:flex-end; align-items:center; margin-top:2px;">
                                <span style="white-space:nowrap;">จำนวน <span style="display:inline-block; width:52px; border-bottom:1px dotted #000; text-align:center;"></span> แผ่น</span>
                            </div>
                            <div style="font-size:10px; margin-top:2px; display:flex; align-items:center; gap:4px;">
                                <span style="white-space:nowrap;">(ตามหนังสือแสดงความประสงค์ฯ ทะเบียนรับเลขที่</span>
                                <span style="flex:1; border-bottom:1px dotted #000; min-height:12px;"></span>
                                <span>)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- สรุปรายการผู้ที่นำส่ง (รูปแบบตามต้นฉบับ) -->
            <div style="width:76%; margin:16px auto 0; font-size:12.5px;">
                <!-- แถวหัวข้อ: กล่องขอบมนแยก 2 กล่อง -->
                <div style="display:flex; gap:10px; margin-bottom:5px;">
                    <div style="width:72%; border:1.2px solid #000; border-radius:6px; text-align:center; font-weight:700; padding:4px 0;">
                        สรุปรายการผู้ที่นำส่ง
                    </div>
                    <div style="width:28%; border:1.2px solid #000; border-radius:6px; text-align:center; font-weight:700; padding:4px 0;">
                        จำนวนเงิน
                    </div>
                </div>

                <!-- รายการที่ 1 -->
                <div style="display:flex; gap:10px; align-items:center; margin-bottom:4px;">
                    <div style="width:72%; padding:4px 2px;">1. รวมยอดเงินได้ทั้งสิ้น</div>
                    <div style="width:28%; border:1px solid #000; text-align:right; padding:4px 8px; box-sizing:border-box;">
                        ${fmtNum(m.grand_total_excludevat)}
                    </div>
                </div>

                <!-- รายการที่ 2 -->
                <div style="display:flex; gap:10px; align-items:center; margin-bottom:4px;">
                    <div style="width:72%; padding:4px 2px;">2. รวมยอดภาษีที่นำส่งทั้งสิ้น</div>
                    <div style="width:28%; border:1px solid #000; text-align:right; padding:4px 8px; box-sizing:border-box;">
                        ${fmtNum(m.grand_total_taxamount)}
                    </div>
                </div>

                <!-- รายการที่ 3 -->
                <div style="display:flex; gap:10px; align-items:center; margin-bottom:4px;">
                    <div style="width:72%; padding:4px 2px;">3. เงินเพิ่ม (ถ้ามี)</div>
                    <div style="width:28%; border:1px solid #000; text-align:center; padding:4px 8px; box-sizing:border-box;">
                        —
                    </div>
                </div>

                <!-- รายการที่ 4 -->
                <div style="display:flex; gap:10px; align-items:center;">
                    <div style="width:72%; padding:4px 2px;"><b>4. รวมยอดภาษีที่นำส่งทั้งสิ้น และเงินเพิ่ม (2. + 3.)</b></div>
                    <div style="width:28%; border:1px solid #000; text-align:right; padding:4px 8px; box-sizing:border-box;">
                        <b>${fmtNum(m.grand_total_taxamount)}</b>
                    </div>
                </div>
            </div>

            <!-- เส้นคั่นแนวนอนด้านล่าง -->
            <div style="border-bottom:1px solid #000; width:100%; margin:14px 0 6px;"></div>

            <div style="margin-top:26px; text-align:center; font-size:12px;">
                <div style="margin-bottom:24px;">ข้าพเจ้าขอรับรองว่า รายการที่แจ้งไว้ข้างต้นนี้ เป็นรายการที่ถูกต้องและครบถ้วนทุกประการ</div>
                <div style="display:flex; justify-content:center; align-items:center; gap:34px;">
                    <div style="width:290px; line-height:1.9;">
                        <div>ลงชื่อ <span class="pnd-line" style="width:165px;"></span> ผู้จ่ายเงิน</div>
                        <div style="font-weight:700; font-size:13px;">${PND_COMPANY.signerName}</div>
                        <div>ตำแหน่ง <b>${PND_COMPANY.signerPosition}</b></div>
                        <div>ยื่นวันที่ <b>${m.print_day}</b> เดือน <b>${m.print_month_name}</b> พ.ศ. <b>${m.print_year_be}</b></div>
                    </div>
                    <div style="width:58px; height:58px; border:1px solid #000; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:9px; line-height:1.2;">ประทับตรา<br>(ถ้ามี)<br>นิติบุคคล</div>
                </div>
            </div>

            <div style="margin-top:auto; font-size:9.8px; border-top:1px solid #000; padding-top:8px; line-height:1.5;">
                <b>หมายเหตุ</b> เลขประจำตัวผู้เสียภาษีอากร (13 หลัก)* หมายถึง<br>
                1. กรณีบุคคลธรรมดาไทย ให้ใช้เลขประจำตัวประชาชนของกรมการปกครอง<br>
                2. กรณีนิติบุคคล ให้ใช้เลขทะเบียนนิติบุคคลของกรมพัฒนาธุรกิจการค้า<br>
                3. กรณีอื่นๆ นอกเหนือจาก 1. และ 2. ให้ใช้เลขประจำตัวผู้เสียภาษีอากร (13 หลัก) ของกรมสรรพากร
                <div style="text-align:center; margin-top:14px; font-weight:700; font-size:10.5px;">${rdCallCenter}</div>
            </div>
        </div>
    `;
}

/**
 * 2) ใบแนบ ภ.ง.ด. 3 / 53 (PMNTTAXS2) - หน้าละ 8 รายการ ขยายเต็ม A4 พร้อมกรอบตารางครบทุกจุด
 */
function renderPndAttachments(data) {
    const m = data.meta;
    const is53 = (m.tax_category === '53');
    const title = is53 ? 'ใบแนบ ภ.ง.ด. 53' : 'ใบแนบ ภ.ง.ด. 3';
    const formName = is53 ? 'ภ.ง.ด. 53' : 'ภ.ง.ด. 3';

    return data.pages.map((page, pIdx) => {
        const baseSeq = pIdx * 8;
        let rowsHtml = '';

        for (let i = 0; i < 8; i++) {
            const rec = page.records[i];
            if (!rec) {
                rowsHtml += `
                    <tr style="height:76px;">
                        <td class="text-center" style="font-size:10.5px;">${baseSeq + i + 1}</td>
                        <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                    </tr>`;
                continue;
            }

            const detailLines = rec.items.map(it => ({
                cat: it.expense_category,
                pct: it.tax_percent,
                amt: fmtNum(it.excludevat_amount),
                tax: fmtNum(it.tax_amount)
            }));

            rowsHtml += `
                <tr style="height:80px;">
                    <td class="text-center" style="vertical-align:top;padding-top:6px;font-size:10.5px;">${baseSeq + i + 1}</td>
                    <td style="padding:3px 6px; vertical-align:top;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1px;">
                            <div>${fmtTaxBoxes(rec.tax_registration, true)}</div>
                            <div>${renderEmptyBranchBoxes()}</div>
                        </div>
                        <div style="margin-bottom:1px;">
                            ${renderEmptyTax10Boxes()}
                        </div>
                        <div style="font-size:8.2px; line-height:1.5;">
                            <div style="display:flex;gap:4px;">
                                <span style="min-width:24px;"><b>ชื่อ</b></span>
                                <span class="pnd-dotted-full" style="flex:1;">${rec.th_company}</span>
                            </div>
                            <div style="display:flex;gap:4px;margin-top:2px;">
                                <span style="min-width:24px;"><b>ที่อยู่</b></span>
                                <div style="flex:1;">
                                    <div class="pnd-dotted-full" style="width:100%;">${rec.th_address1 || '&nbsp;'}</div>
                                    <div class="pnd-dotted-full" style="width:100%;margin-top:2px;">${rec.th_address2 || '&nbsp;'}</div>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="text-center" style="vertical-align:top;padding-top:6px;font-size:10.2px;">${rec.due_date}</td>
                    <td style="vertical-align:top;padding-top:6px;font-size:10px;">${detailLines.map(d => `<div>${d.cat}</div>`).join('')}</td>
                    <td class="text-center" style="vertical-align:top;padding-top:6px;font-size:10.2px;">${detailLines.map(d => `<div>${d.pct}</div>`).join('')}</td>
                    <td class="text-right" style="vertical-align:top;padding-top:6px;font-size:10.2px;">${detailLines.map(d => `<div>${d.amt}</div>`).join('')}</td>
                    <td class="text-right" style="vertical-align:top;padding-top:6px;font-size:10.2px;">${detailLines.map(d => `<div>${d.tax}</div>`).join('')}</td>
                    <td class="text-center" style="vertical-align:top;padding-top:6px;font-size:10.2px;">${rec.pay_condition}</td>
                </tr>`;
        }

        return `
            <div class="a4-portrait-sheet pnd-attach-doc" style="padding:5mm 6mm;justify-content:space-between;">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:4px;">
                        <div style="font-size:17px;font-weight:700;padding-top:2px;">${title}</div>
                        <div style="text-align:right;font-size:10px;line-height:1.25;">
                            <div><b>เลขประจำตัวผู้เสียภาษีอากร (13หลัก)</b> ${fmtTaxBoxes(PND_COMPANY.taxId, true)}</div>
                            <div style="font-size:8.5px;">(ของผู้มีหน้าที่หักภาษี ณ ที่จ่าย)</div>
                            <div style="margin-top:2px;">แผ่นที่ <b>${page.page_no}</b> ในจำนวน <b>${page.total_pages}</b> แผ่น</div>
                        </div>
                    </div>

                    <table class="pnd-attach-table" style="table-layout:fixed;">
                        <thead>
                            <tr>
                                <th rowspan="3" style="width:3.5%;text-align:center;vertical-align:middle;font-size:8.5px;">ลำ<br>ดับ<br>ที่</th>
                                <th style="width:45.5%;padding:0;font-size:8px;font-weight:400;line-height:1.25;">
                                    <div style="display:flex;align-items:stretch;">
                                        <div style="flex:1;text-align:left;padding:3px 4px;">
                                            <b>เลขประจำตัวผู้เสียภาษีอากร (13 หลัก)*</b> (ของผู้มีเงินได้)<br>
                                            <b>เลขประจำตัวผู้เสียภาษีอากร</b> (ผู้ไม่มีเลขประจำตัวประชาชน)
                                        </div>
                                        <div style="width:66px;border-left:1px solid #000;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:8.5px;">
                                            สาขาที่
                                        </div>
                                    </div>
                                </th>
                                <th colspan="4" style="width:36.5%;text-align:center;vertical-align:middle;font-size:9px;padding:3px 2px;">รายละเอียดเกี่ยวกับการจ่ายเงิน</th>
                                <th rowspan="2" style="width:10.5%;text-align:center;vertical-align:middle;font-size:8.2px;line-height:1.2;">จำนวนเงินภาษีที่หัก<br>และนำส่งในครั้งนี้</th>
                                <th rowspan="3" style="width:4%;text-align:center;vertical-align:middle;writing-mode:vertical-rl;transform:rotate(180deg);font-size:8px;padding:2px 1px;">เงื่อนไข (2)</th>
                            </tr>
                            <tr>
                                <th style="text-align:left;padding:2px 4px;font-size:8px;font-weight:400;line-height:1.25;">
                                    <b>ชื่อผู้มีเงินได้</b> (ให้ระบุว่าเป็นบริษัทจำกัด ห้างหุ้นส่วนจำกัด หรือห้างหุ้นส่วนนิติบุคคล ให้ระบุให้ชัดเจนว่าเป็น นาย นาง นางสาว หรือยศ)
                                </th>
                                <th rowspan="2" style="width:8.5%;text-align:center;vertical-align:middle;font-size:8.2px;">วัน เดือน ปี<br>ที่จ่าย</th>
                                <th rowspan="2" style="width:11.5%;text-align:center;vertical-align:middle;font-size:8.2px;">ประเภทเงินได้<br>พึงประเมินที่จ่าย<br>①</th>
                                <th rowspan="2" style="width:5%;text-align:center;vertical-align:middle;font-size:8px;">อัตรา<br>ภาษี<br>ร้อยละ</th>
                                <th rowspan="2" style="width:11.5%;text-align:center;vertical-align:middle;font-size:8.2px;">จำนวนเงินที่จ่าย<br>ในครั้งนี้<br>บาท</th>
                            </tr>
                            <tr>
                                <th style="text-align:left;padding:2px 4px;font-size:8px;font-weight:400;">
                                    <b>ที่อยู่ของผู้มีเงินได้</b> (ให้ระบุเลขที่ ตรอก/ซอย ถนน ตำบล/แขวง อำเภอ/เขต จังหวัด)
                                </th>
                                <th style="text-align:center;vertical-align:middle;font-size:8.2px;">บาท</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rowsHtml}
                            <tr class="pnd-attach-total">
                                <td colspan="5" style="font-size:9px;padding:4px 6px;">
                                    <div style="display:flex;justify-content:space-between;">
                                        <span>(ให้กรอกลำดับที่ต่อเนื่องกันไปทุกแผ่น)</span>
                                        <span><b>รวมยอดเงินได้และภาษีที่นำส่ง</b> (นำไปรวมกับใบต่อ ${formName} ฉบับอื่นๆ (ถ้ามี))</span>
                                    </div>
                                </td>
                                <td class="text-right" style="font-size:10px;"><b>${fmtNum(page.page_excludevat)}</b></td>
                                <td class="text-right" style="font-size:10px;"><b>${fmtNum(page.page_taxamount)}</b></td>
                                <td></td>
                            </tr>
                            <tr class="pnd-attach-total">
                                <td colspan="5" class="text-right" style="font-size:9px;padding:3px 6px;">
                                    <b>รวมยอดสะสมยกไป (ถึงแผ่นที่ ${page.page_no})</b>
                                </td>
                                <td class="text-right" style="font-size:10px;"><b>${fmtNum(page.accu_excludevat)}</b></td>
                                <td class="text-right" style="font-size:10px;"><b>${fmtNum(page.accu_taxamount)}</b></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- ส่วนท้ายต่อจากตาราง -->
                    <div style="border:1px solid #000; border-top:none; width:100%; box-sizing:border-box;">
                        <div style="display:flex; width:100%; align-items:stretch; font-size:8.6px; line-height:1.38;">
                            <!-- คอลัมน์ซ้าย -->
                            <div style="width:62%; padding:6px 8px; border-right:1px solid #000; box-sizing:border-box;">
                                <div style="display:flex; gap:4px; margin-bottom:3px;">
                                    <div style="font-weight:700; font-size:10px;">①</div>
                                    <div>
                                        (ภ.ง.ด.3) ให้ระบุว่าจ่ายเป็นค่าอะไร เช่น ค่าเช่าอาคาร ค่าสอบบัญชี ค่าทนายความ ค่าวิชาชีพแพทย์ ค่าก่อสร้าง รางวัล ส่วนลด หรือประโยชน์ใดๆ เนื่องจากการส่งเสริมการขาย รางวัลในการประกวด การแข่งขัน การชิงโชค ค่าจ้างแสดงภาพยนตร์ ร้องเพลง ดนตรี ค่าจ้างทำของ ค่าจ้างโฆษณา ค่าขนส่งสินค้า<br>
                                        (ภ.ง.ด.53) ให้ระบุว่าจ่ายเป็นค่าอะไร เช่น ค่านายหน้า ค่าแห่งกู๊ดวิลล์ ดอกเบี้ยเงินฝาก ดอกเบี้ยตั๋วเงิน เงินปันผล เงินส่วนแบ่งของกำไร ค่าเช่าอาคาร ค่าสอบบัญชี ค่าออกแบบ ค่าก่อสร้างโรงเรียน ค่าซื้อเครื่องพิมพ์ดีด ค่าซื้อพืชผลทางการเกษตร (ยางพารา มันสำปะหลัง ปอ ข้าว ฯลฯ) ค่าจ้างทำของ ค่าจ้างโฆษณา รางวัล ส่วนลดหรือประโยชน์ใดๆ เนื่องจากการส่งเสริมการขาย รางวัลในการประกวด การแข่งขัน การชิงโชค ค่าขนส่งสินค้า ค่าเบี้ยประกันวินาศภัย ฯลฯ
                                    </div>
                                </div>
                                <div style="display:flex; gap:4px;">
                                    <div style="font-weight:700; font-size:10px;">②</div>
                                    <div>
                                        <b>เงื่อนไขการหักภาษี</b> ให้กรอกดังนี้<br>
                                        หัก ณ ที่จ่าย กรอก 1 &nbsp; ออกภาษีให้ตลอดไป กรอก 2 &nbsp; ออกภาษีให้ครั้งเดียว กรอก 3<br>
                                        <b>เลขประจำตัวผู้เสียภาษีอากร (13 หลัก)*</b> หมายถึง<br>
                                        1. กรณีบุคคลธรรมดาไทย ให้ใช้เลขประจำตัวประชาชนของกรมการปกครอง<br>
                                        2. กรณีนิติบุคคล ให้ใช้เลขทะเบียนนิติบุคคลของกรมพัฒนาธุรกิจการค้า<br>
                                        3. กรณีอื่นๆ นอกเหนือจาก 1 และ 2 ให้ใช้เลขประจำตัวผู้เสียภาษีอากร (13 หลัก) ของกรมสรรพากร
                                    </div>
                                </div>
                            </div>

                            <!-- คอลัมน์ขวา -->
                            <div style="width:38%; padding:6px 8px; display:flex; align-items:center; justify-content:center; gap:10px; font-size:10.5px; box-sizing:border-box;">
                                <div style="width:52px; height:52px; border:1px solid #000; border-radius:50%; display:flex; align-items:center; justify-content:center; text-align:center; font-size:8.5px; line-height:1.15; flex-shrink:0;">
                                    ประทับตรา<br>นิติบุคคล<br>(ถ้ามี)
                                </div>
                                <div style="text-align:center; line-height:1.6;">
                                    <div>ลงชื่อ <span class="pnd-line" style="width:110px;"></span> ผู้จ่ายเงิน</div>
                                    <div>ตำแหน่ง <b>${PND_COMPANY.signerPosition}</b></div>
                                    <div>ยื่นวันที่ <b>${m.print_day}</b> เดือน <b>${m.print_month_name}</b> พ.ศ. <b>${m.print_year_be}</b></div>
                                </div>
                            </div>
                        </div>

                        <!-- แถวล่างเต็มความกว้าง: RD Call Center -->
                        <div style="border-top:1px solid #000; text-align:center; font-size:9.8px; font-weight:700; padding:6px 6px;">
                            สอบถามข้อมูลเพิ่มเติมได้ที่ศูนย์บริการข้อมูลสรรพากร RD Call Center โทร. 1161
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

/**
 * 3) รายงานสรุปรายชื่อ (PMNTTAXS1)
 * - แบ่งหน้าอัตโนมัติ (หน้าละ 40 รายการ) พร้อมหัวรายงาน + หัวตารางครบทุกหน้า
 * - แสดงบรรทัด "รวมทั้งสิ้น" เฉพาะหน้าสุดท้าย
 */
function renderPndSummaryReport(data) {
    const m = data.meta;
    const records = data.records || [];
    const pageSize = 40; // ปรับจำนวนรายการต่อหน้าได้ตามต้องการ (เช่น 40 หรือ 45)
    const totalPages = Math.max(1, Math.ceil(records.length / pageSize));

    let pagesHtml = '';

    for (let p = 0; p < totalPages; p++) {
        const startIdx = p * pageSize;
        const slice = records.slice(startIdx, startIdx + pageSize);
        const isLastPage = (p === totalPages - 1);

        // ใน loop สร้าง rowsHtml
        const rowsHtml = slice.map((rec, idx) => `
            <tr>
                <td class="text-center" style="padding:2px 4px;">${startIdx + idx + 1}</td>
                <td class="text-center" style="padding:2px 4px;">${rec.taxdeduct_no}</td>
                <td style="padding:2px 6px;">${rec.th_company}</td>
                <td class="text-right" style="padding:2px 6px;">${fmtNum(rec.total_excludevat)}</td>
                <td class="text-right" style="padding:2px 6px;">${fmtNum(rec.total_taxamount)}</td>
            </tr>
        `).join('');

        const totalRowHtml = isLastPage
            ? `
                <tr>
                    <td colspan="3" class="text-right" style="padding:5px 6px;"><b>รวมทั้งสิ้น</b></td>
                    <td class="text-right" style="padding:5px 6px;"><b>${fmtNum(m.grand_total_excludevat)}</b></td>
                    <td class="text-right" style="padding:5px 6px;"><b>${fmtNum(m.grand_total_taxamount)}</b></td>
                </tr>
            `
            : '';

        pagesHtml += `
            <div class="a4-portrait-sheet pnd-summary-doc" style="padding:7mm 10mm; justify-content:flex-start;">
                <div style="text-align:center; font-size:12px; font-weight:700; line-height:1.5; margin-bottom:10px; position:relative;">
                    <div style="position:absolute; right:0; top:0; font-size:10px; font-weight:400;">
                        แผ่นที่ ${p + 1} / ${totalPages}
                    </div>
                    ชื่อผู้ประกอบการ ${PND_COMPANY.nameFull}<br>
                    สถานประกอบการ ${PND_COMPANY.nameFull}<br>
                    เลขประจำตัวผู้เสียภาษีอากร ${PND_COMPANY.taxId}<br>
                    รายงาน ภ.ง.ด. ${m.tax_category}<br>
                    ประจำเดือน ${m.period_month_name} พ.ศ. ${m.period_year_be}
                </div>

                <table class="pnd-report-table" style="width:100%; border-collapse:collapse; font-size:10px;">
                    <thead>
                        <tr>
                            <th style="width:7%; text-align:center; padding:5px 4px;">ลำดับที่</th>
                            <th style="width:15%; text-align:center; padding:5px 4px;">เลขที่</th>
                            <th style="width:48%; text-align:center; padding:5px 6px;">บริษัท</th>
                            <th style="width:15%; text-align:center; padding:5px 6px;">จำนวนเงินที่จ่าย</th>
                            <th style="width:15%; text-align:center; padding:5px 6px;">จำนวนเงินภาษีที่หัก</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                        ${totalRowHtml}
                    </tbody>
                </table>
            </div>
        `;
    }

    return pagesHtml;
}