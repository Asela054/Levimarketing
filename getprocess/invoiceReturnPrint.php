<?php
session_start();
require_once('../connection/db.php');

$locationID = (int)$_SESSION['location_id'];
$recordID   = (int)$_GET['recordID'];

$query = mysqli_query($conn, "
    SELECT companyname, address, contact1, contact2, contact3, email
    FROM tbl_location
    WHERE idtbl_location = $locationID
");
$company = mysqli_fetch_assoc($query);

$companyAddress = $company['address'] ?? '';
$companyTel = implode(' / ', array_filter([
    $company['contact1'] ?? '',
    $company['contact2'] ?? '',
    $company['contact3'] ?? ''
]));
$companyEmail = $company['email'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Return Note INVRET-<?php echo $recordID; ?></title>
    <style>
        @page { size: 220mm 140mm; margin: 5mm; }
        body { font-family: Arial, sans-serif; line-height: 1.5; text-align: left; margin: 0; }
        header { position: fixed; top: 0; left: 0; right: 0; height: 160px; }
        footer { position: fixed; bottom: 0; left: 0; right: 0; height: 100px; }
        table, tr, th, td { font-family: Arial, sans-serif; font-size: 13px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; break-inside: avoid; }
        main { display: block; padding-top: 160px; padding-bottom: 100px; }
        .header-images { display: flex; flex-direction: column; gap: 4px; }
        .header-images img { width: 60px; height: 40px; object-fit: contain; display: block; }
        p { margin: 0; }
        .items { table-layout: fixed; width: 100%; border-collapse: collapse; }
        .items th { border: 1px solid #000; text-align: center; }
        .items tbody td { border-left: 1px solid #000; border-right: 1px solid #000; padding: 0 10px; word-wrap: break-word; }
        .items tbody tr.last td { border-bottom: 1px solid #000; }
        .items tfoot td { border-left: 1px solid #000; border-right: 1px solid #000; }
        .items tfoot td.blank { border: 0; border-top: 1px solid #000; }
        .items tfoot tr + tr td.blank { border-top: 0; }
        .items tfoot tr:last-child td:not(.blank) { border-bottom: 1px solid #000; font-weight: bold; }
        .c { text-align: center; }
        .r { text-align: right; }
    </style>
</head>
<body>
    <header>
        <table style="width:100%;border-collapse:collapse;">
            <tr>
                <td width="18%" style="vertical-align:top;padding:0;">
                    <div class="header-images">
                        <img src="../images/invoice_logo.png" alt="">
                        <img src="../images/invoice_logo2.png" alt="">
                        <img src="../images/invoice_logo3.png" alt="">
                    </div>
                </td>
                <td width="37%" style="vertical-align:top;padding:0;">
                    <p style="font-size:16px;font-weight:bold;">RETURN NOTE</p>
                    <p style="font-weight:bold;">Return No: INVRET-<?php echo $recordID; ?></p>
                    <p>Return Date: <span id="rDate"></span></p>
                    <p>Location: <span id="rLocation"></span></p>
                    <p>Status: <span id="rStatus"></span></p>
                    <p>Remarks: <span id="rRemarks"></span></p>
                </td>
                <td width="45%" style="vertical-align:top;padding:0;">
                    <img src="../images/levilogobw.png" alt="Levi Marketing Logo" style="width:250px;height:auto;display:block;margin-bottom:6px;">
                    <p style="text-transform:uppercase;"><?php echo htmlspecialchars($companyAddress); ?></p>
                    <p><?php echo htmlspecialchars($companyTel); ?></p>
                    <p><u>E-Mail: <?php echo htmlspecialchars($companyEmail); ?></u></p>
                </td>
            </tr>
        </table>
    </header>

    <footer>
        <table style="width:100%;">
            <tr>
                <td style="vertical-align:top;padding-top:15px;">
                    Prepared by : ...................................<br><br>
                    Checked by : ...................................
                </td>
                <td style="vertical-align:top;padding-top:15px;">Contact Person<br><br>Contact No</td>
                <td class="c" style="vertical-align:top;">
                    <p style="font-weight:bold;text-transform:uppercase;">Levi Marketing Pvt Ltd</p>
                    <p style="margin-top:25px;">..........................................................</p>
                    <p>Authorise Officer</p>
                </td>
                <td class="c" style="vertical-align:top;">
                    <p style="font-weight:bold;text-transform:uppercase;">Customer</p>
                    <p style="margin-top:25px;">..........................................................</p>
                    <p>Customer Signature</p>
                </td>
            </tr>
        </table>
    </footer>

    <div id="pages"></div>

    <script>
    const recordID = <?php echo $recordID; ?>;
    const UNITS_PER_PAGE = 6, UNITS_ON_TOTALS_PAGE = 3, CHARS_PER_LINE = 40;

    const esc = v => String(v ?? '').replace(/[&<>"']/g, ch => '&#' + ch.charCodeAt(0) + ';');
    const money = v => Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const units = row => Math.max(1, Math.ceil(String(row.product_name ?? '').trim().length / CHARS_PER_LINE));
    const sumUnits = rows => rows.reduce((s, r) => s + units(r), 0);

    function paginate(rows) {
        const pages = [];
        let cur = [];
        rows.forEach(r => {
            if (cur.length && sumUnits(cur) + units(r) > UNITS_PER_PAGE) {
                pages.push(cur);
                cur = [];
            }
            cur.push(r);
        });
        pages.push(cur);

        // the last page also has to fit the totals block
        const last = pages[pages.length - 1];
        if (sumUnits(last) > UNITS_ON_TOTALS_PAGE) {
            const totalsPage = [];
            for (let i = last.length - 1; i >= 0; i--) {
                if (totalsPage.length && sumUnits(totalsPage) + units(last[i]) > UNITS_ON_TOTALS_PAGE) break;
                totalsPage.unshift(last[i]);
            }
            const rest = last.slice(0, last.length - totalsPage.length);
            if (rest.length) pages.splice(pages.length - 1, 1, rest, totalsPage);
        }
        return pages;
    }

    function render(header, rows) {
        document.getElementById('rDate').textContent = header.date;
        document.getElementById('rLocation').textContent = header.location_name || '-';
        document.getElementById('rStatus').textContent = header.approvestatus == 1 ? 'Approved' : 'Pending Approval';
        document.getElementById('rRemarks').textContent = header.remarks || '-';

        const totalQty = rows.reduce((s, r) => s + Number(r.qty), 0);
        const pages = paginate(rows);

        document.getElementById('pages').innerHTML = pages.map((page, p) => {
            const isLast = p === pages.length - 1;
            const body = page.map((r, i) => `
                <tr class="${!isLast && i === page.length - 1 ? 'last' : ''}">
                    <td>${esc(r.product_name)}</td>
                    <td class="c">${esc(r.qty)}</td>
                    <td class="r">${money(r.unitprice)}</td>
                    <td class="r">${money(r.nettotal)}</td>
                    <td>${esc(r.comment)}</td>
                </tr>`).join('');

            const totals = isLast ? `
                <tfoot>
                    <tr>
                        <td class="blank"></td>
                        <td colspan="2" style="border-top:1px solid #000;padding-left:35px;">Total Qty</td>
                        <td colspan="2" class="r" style="border-top:1px solid #000;padding-right:10px;">${totalQty}</td>
                    </tr>
                    <tr>
                        <td class="blank"></td>
                        <td colspan="2" style="padding-left:35px;">Return Total</td>
                        <td colspan="2" class="r" style="padding-right:10px;">${money(header.total)}</td>
                    </tr>
                </tfoot>` : '';

            return `
                ${p > 0 ? '<div style="page-break-before:always;"></div>' : ''}
                <main>
                    <table class="items">
                        <thead>
                            <tr>
                                <th style="width:40%;">Item Description</th>
                                <th style="width:10%;">Quantity</th>
                                <th style="width:15%;">Unit Price</th>
                                <th style="width:15%;">Total</th>
                                <th style="width:20%;">Comment</th>
                            </tr>
                        </thead>
                        <tbody>${body}</tbody>
                        ${totals}
                    </table>
                </main>`;
        }).join('');
    }

    Promise.all([
        fetch('getInvoiceReturnList.php').then(res => res.json()),
        fetch('getInvoiceReturnDetail.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'recordID=' + recordID
        }).then(res => res.json())
    ]).then(([list, rows]) => {
        const header = list.find(r => r.idtbl_invoice_return == recordID);
        if (!header) {
            alert('Return not found.');
            return;
        }
        render(header, rows);

        // print only after the logos have loaded
        Promise.all(Array.from(document.images).map(img => img.decode().catch(() => {}))).then(() => {
            window.onafterprint = () => window.close();
            window.print();
        });
    }).catch(() => alert('Could not load the return details.'));
    </script>
</body>
</html>