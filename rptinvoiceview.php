<?php 
include "include/header.php"; 

// Customer list for the filter dropdown
$sqlcustomer = "SELECT `idtbl_customer`, `type`, `name`, `nic`, `phone`, `email`, `address`, `vat_num`, `s_vat`, `creditlimit`, `credittype`, `creditperiod`, `emergencydate`, `status`, `updatedatetime`, `tbl_user_idtbl_user`, `tbl_area_idtbl_area` FROM `tbl_customer` WHERE `status` = 1 ORDER BY `name` ASC";
$resultcustomer = $conn->query($sqlcustomer);

include "include/topnavbar.php"; 
?>
<style>
    /* ---------- Summary cards ---------- */
    .stat-card { border: 0; border-radius: .75rem; color: #fff; position: relative; overflow: hidden;
                 box-shadow: 0 4px 14px rgba(0,0,0,.12); transition: transform .15s ease; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card .card-body { padding: 1.1rem 1.25rem; }
    .stat-card .stat-label { font-size: .75rem; letter-spacing: .08em; text-transform: uppercase; opacity: .85; font-weight: 600; }
    .stat-card .stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.2; margin-top: .25rem; word-break: break-all; }
    .stat-card .stat-sub { font-size: .75rem; opacity: .9; margin-top: .15rem; }
    .stat-card .stat-icon { position: absolute; right: 1rem; top: 50%; transform: translateY(-50%);
                            font-size: 2.6rem; opacity: .2; }
    .stat-card.loading .stat-value { opacity: .5; }
    .bg-grad-blue   { background: linear-gradient(135deg, #4e73df, #224abe); }
    .bg-grad-orange { background: linear-gradient(135deg, #f6a30a, #dd7a00); }
    .bg-grad-green  { background: linear-gradient(135deg, #1cc88a, #0e8f63); }
    .bg-grad-slate  { background: linear-gradient(135deg, #5a6a85, #343f56); }
    .bg-grad-purple { background: linear-gradient(135deg, #8e5be8, #5a2fb8); }
    .bg-grad-teal   { background: linear-gradient(135deg, #20b2c4, #0e7c8a); }
    .bg-grad-rose   { background: linear-gradient(135deg, #ec5f86, #c02458); }
    .bg-grad-indigo { background: linear-gradient(135deg, #3f51b5, #263488); }

    /* ---------- Full-width table ---------- */
    #invoiceDetailTable,
    .dataTables_wrapper,
    .dataTables_scrollHead,
    .dataTables_scrollHeadInner,
    .dataTables_scrollHeadInner table,
    .dataTables_scrollBody table { width: 100% !important; }
</style>

<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        <?php include "include/menubar.php"; ?>
    </div>
    <div id="layoutSidenav_content">
        <main>
            <div class="page-header page-header-light bg-white shadow">
                <div class="container-fluid">
                    <div class="page-header-content py-3">
                        <div class="row">
                            <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12">
                                <h1 class="page-header-title">
                                    <span> <i class="fas fa-file"></i>&nbsp; Invoice Report</span>
                                </h1>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="container-fluid mt-2 p-0 p-2">
                <div class="card">
                    <div class="card-body">

                        <!-- Summary cards -->
                        <div class="row mb-3">
                            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                                <div class="card stat-card bg-grad-slate">
                                    <div class="card-body">
                                        <div class="stat-label">Invoices</div>
                                        <div class="stat-value" id="sumcount">0</div>
                                        <i class="fas fa-file-invoice stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                                <div class="card stat-card bg-grad-blue">
                                    <div class="card-body">
                                        <div class="stat-label">Total</div>
                                        <div class="stat-value" id="sumtotal">0.00</div>
                                        <i class="fas fa-coins stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-3 mb-md-0">
                                <div class="card stat-card bg-grad-orange">
                                    <div class="card-body">
                                        <div class="stat-label">Discount Given</div>
                                        <div class="stat-value" id="sumdiscount">0.00</div>
                                        <i class="fas fa-percentage stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="card stat-card bg-grad-green">
                                    <div class="card-body">
                                        <div class="stat-label">Net Total</div>
                                        <div class="stat-value" id="sumnettotal">0.00</div>
                                        <i class="fas fa-wallet stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- VAT cards (tax invoices only) -->
                        <div class="row mb-3">
                            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                                <div class="card stat-card bg-grad-indigo">
                                    <div class="card-body">
                                        <div class="stat-label">Tax Invoices</div>
                                        <div class="stat-value" id="sumtaxcount">0</div>
                                        <i class="fas fa-receipt stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                                <div class="card stat-card bg-grad-teal">
                                    <div class="card-body">
                                        <div class="stat-label">VAT Inclusive</div>
                                        <div class="stat-value" id="sumvatinc">0.00</div>
                                        <div class="stat-sub">VAT already inside the prices</div>
                                        <i class="fas fa-file-invoice-dollar stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-3 mb-md-0">
                                <div class="card stat-card bg-grad-purple">
                                    <div class="card-body">
                                        <div class="stat-label">VAT Exclusive</div>
                                        <div class="stat-value" id="sumvatexc">0.00</div>
                                        <div class="stat-sub">VAT added on top</div>
                                        <i class="fas fa-plus-circle stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="card stat-card bg-grad-rose">
                                    <div class="card-body">
                                        <div class="stat-label">Total VAT</div>
                                        <div class="stat-value" id="sumvattotal">0.00</div>
                                        <div class="stat-sub">Inclusive + Exclusive</div>
                                        <i class="fas fa-landmark stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- END Summary cards -->

                        <!-- Filters -->
                        <div class="row mb-2">
                            <div class="col-12">
                                <form action="#" method="post" autocomplete="off" id="filterForm">
                                    <div class="form-row align-items-end">

                                        <div class="col-auto" style="min-width: 220px;">
                                            <label class="small font-weight-bold text-dark mb-1">Customer</label>
                                            <select class="form-control form-control-sm selecter2 px-0" id="filtercustomer">
                                                <option value="">All Customers</option>
                                                <?php if ($resultcustomer->num_rows > 0) { while ($rowcustomer = $resultcustomer->fetch_assoc()) { ?>
                                                <option value="<?php echo $rowcustomer['idtbl_customer']; ?>"><?php echo $rowcustomer['name']; ?></option>
                                                <?php }} ?>
                                            </select>
                                        </div>

                                        <div class="col-auto">
                                            <label class="small font-weight-bold text-dark mb-1">Payment Method</label>
                                            <select id="filterpaymentmethod" class="form-control form-control-sm">
                                                <option value="">All Payment Methods</option>
                                                <option value="1">Cash</option>
                                                <option value="3">Card</option>
                                                <option value="2">Cheque</option>
                                                <option value="4">Online Transfer</option>
                                            </select>
                                        </div>

                                        <div class="col-auto">
                                            <label class="small font-weight-bold text-dark mb-1">Invoice Type</label>
                                            <select id="filterinvtype" class="form-control form-control-sm">
                                                <option value="">All Invoices</option>
                                                <option value="0">Non-Tax Invoice</option>
                                                <option value="1">Tax Invoice</option>
                                            </select>
                                        </div>

                                        <div class="col-auto">
                                            <button type="button" class="btn btn-primary btn-sm" id="btnSearch"><i class="fas fa-search"></i>&nbsp;Search</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetFilter"><i class="fas fa-redo"></i>&nbsp;Reset</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <hr class="border-dark">

                        <div class="scrollbar pb-3" id="style-2">
                            <table class="table table-striped table-bordered table-sm nowrap" id="invoiceDetailTable" style="width:100%">
                                <thead class="thead-light">
                                <tr>
                                    <th>INVOICE NO</th>       
                                    <th>CUSTOMER</th>                    
                                    <th>DATE</th> 
                                    <th>SALE TYPE</th>     
                                    <th class="text-right">TOTAL PAYMENT</th>
                                </tr>
                                </thead>
                                <tbody>
                                </tbody>
                                <tfoot>
                                    <tr>
                                    <td colspan="3"></td>
                                    <td style="text-align:right"><strong>Page Total:</strong></td>
                                    <td class="text-right"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <?php include "include/footerbar.php"; ?>
    </div>
</div>
<?php include "include/footerscripts.php"; ?>

<script>

let today = new Date().toISOString().slice(0, 10)
var invoiceDetailTable;

// ---- "All" (load on scroll) state ----
var CHUNK = 100;       // rows added each time the user scrolls to the bottom
var loaded = CHUNK;    // how many rows are currently requested in "All" mode
var allMode = false;
var loading = false;

function addCommas(nStr){
    nStr += '';
    var x = nStr.split('.');
    var x1 = x[0];
    var x2 = x.length > 1 ? '.' + x[1] : '';
    var rgx = /(\d+)(\d{3})/;
    while (rgx.test(x1)) {
        x1 = x1.replace(rgx, '$1' + ',' + '$2');
    }
    return x1 + x2;
}

// ---- Summary cards: totals over ALL invoices matching the filters ----
function loadTotals() {
    $('.stat-card').addClass('loading');
    $.ajax({
        type: "POST",
        url: "scripts/rptinvoicetotals.php",
        dataType: "json",
        data: {
            search_customer: $('#filtercustomer').val(),
            filterpaymentmethod: $('#filterpaymentmethod').val(),
            filterinvtype: $('#filterinvtype').val()
        },
        success: function(r) {
            $('#sumcount').text(addCommas(parseInt(r.cnt || 0)));
            $('#sumtotal').text(addCommas(parseFloat(r.total || 0).toFixed(2)));
            $('#sumdiscount').text(addCommas(parseFloat(r.discount || 0).toFixed(2)));
            $('#sumnettotal').text(addCommas(parseFloat(r.nettotal || 0).toFixed(2)));

            var vinc = parseFloat(r.vat_inc || 0), vexc = parseFloat(r.vat_exc || 0);
            $('#sumtaxcount').text(addCommas(parseInt(r.taxcnt || 0)));
            $('#sumvatinc').text(addCommas(vinc.toFixed(2)));
            $('#sumvatexc').text(addCommas(vexc.toFixed(2)));
            $('#sumvattotal').text(addCommas((vinc + vexc).toFixed(2)));
        },
        complete: function() {
            $('.stat-card').removeClass('loading');
        }
    });
}

$(document).ready(function () {

    $('#filtercustomer').select2({
        width: '100%',
        placeholder: 'All Customers',
        allowClear: true
    });

    invoiceDetailTable = $('#invoiceDetailTable').DataTable( {
        "destroy": true,
        "processing": true,
        "serverSide": true,
        "scrollY": "60vh",          // fixed-height body so scrolling can trigger loading
        "scrollX": false,           // false = table stretches to full width
        "autoWidth": false,
        "scrollCollapse": true,
        ajax: {
            url: "scripts/rptinvoiceviewlist.php",
            type: "POST",
            "data": function ( d ) {
                d.search_customer = $('#filtercustomer').val();
                d.filterpaymentmethod = $('#filterpaymentmethod').val();
                d.filterinvtype = $('#filterinvtype').val();

                // "All" selected: never ask the server for everything, only the first `loaded` rows
                if (d.length == -1) {
                    allMode = true;
                    d.start = 0;
                    d.length = loaded;
                } else {
                    allMode = false;
                }
            }
        },
        // newest invoices first (the invoice number column is text, so sort by date)
        "order": [
            [2, "desc"]
        ],
        "columns": [
            {
                // Already built on the server as "INV-<invoice no> / <tax invoice no>"
                // (old numbers before 16 Nov 2026, new numbers from 16 Nov 2026)
                "data": "id",
                "defaultContent": '-'
            },
            { "data": "name" },
            { "data": "date" },
            {
                "targets": -1,
                "className": 'text-left',
                "data": "saletype ",
                "render": function(data, type,full){
                    var label='';
                    if(full['saletype']==1){
                        label+='<label >Retail Sale</label>';
                    }else {
                        label+='<label >Whole Sale</label>';
                    }
                    return label;
                }
            },
            {
                "data": "total",
                "className": 'text-right',
                    render: $.fn.dataTable.render.number(',', '.', 2, '')
            }
        ],
        dom: "<'row'<'col-sm-4'B><'col-sm-3'l><'col-sm-5'f>>" + "<'row'<'col-sm-12'tr>>" + "<'row'<'col-sm-5'i><'col-sm-7'p>>",
        responsive: true,
        lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, 'All (load on scroll)'],
                ],
                buttons: [
    {
        extend: 'pdf',
        className: 'btn btn-primary btn-sm',
        text: '<i class="fas fa-file-pdf mr-2"></i> PDF',
        footer: true,
        title: 'Levi Marketing Pvt Ltd',
        filename: 'Invoice Report'+today,
        messageTop: { text: 'Invoice Report', 
            fontSize: 15, 
             bold: true, 
             alignment: 'center' },
        customize: function (doc) {
            doc.styles.title = {
                color: 'black',
                fontSize: '30',
                alignment: 'center',
            }
        }
    },
    {
        extend: 'excel',
        className: 'btn btn-success btn-sm',
        text: '<i class="fas fa-file-excel mr-2"></i> EXCEL',
        filename: 'Invoice Report'+today,
        footer: true
    },
    {
        extend: 'csv',
        className: 'btn btn-info btn-sm',
        filename: 'Invoice Report'+today,
        text: '<i class="fas fa-file-csv mr-2"></i> CSV'
    },
    {
        extend: 'print',
        className: 'btn btn-warning btn-sm',
        text: '<i class="fas fa-print mr-2"></i> PRINT',
        filename: 'Invoice Report'+today,
        title: 'Levi Marketing Pvt Ltd',
        footer: true,
        messageTop:'Invoice Report', 
        customize: function (doc) {
            doc.styles.title = {
                color: 'black',
                fontSize: '30',
                alignment: 'center',
            }
        }
    }
],
footerCallback: function (row, data, start, end, display) {
    var api = this.api();
    var intVal = function (i) {
        return typeof i === 'string' ? i.replace(/[\$,]/g, '') * 1 : typeof i === 'number' ? i : 0;
    };
    var pageTotal = api.column(4, { page: 'current' }).data()
        .reduce(function (a, b) { return intVal(a) + intVal(b); }, 0);

    $(api.column(4).footer()).html(
        '<strong>Rs ' + pageTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</strong>'
    );
},
    drawCallback: function (settings) {
                $('[data-toggle="tooltip"]').tooltip();
            }
        } );

    // when the length dropdown changes, start again from the first chunk
    invoiceDetailTable.on('length.dt', function () {
        loaded = CHUNK;
    });

    // a draw finished: allow the next scroll load and re-align the header
    invoiceDetailTable.on('draw.dt', function () {
        loading = false;
        invoiceDetailTable.columns.adjust();
    });

    // scroll to the bottom -> request the next chunk
    $(invoiceDetailTable.table().container()).find('.dataTables_scrollBody').on('scroll', function () {
        if (!allMode || loading) return;
        if (this.scrollTop + this.clientHeight >= this.scrollHeight - 80) {
            var info = invoiceDetailTable.page.info();
            if (loaded < info.recordsDisplay) {
                loading = true;
                loaded += CHUNK;
                invoiceDetailTable.ajax.reload(null, false);   // false = keep scroll position
            }
        }
    });

    // load cards once on start
    loadTotals();

    $('#btnSearch').click(function() {
        loaded = CHUNK;
        invoiceDetailTable.ajax.reload();
        loadTotals();
    });

    $('#btnResetFilter').click(function() {
        $('#filterForm')[0].reset();
        $('#filtercustomer').val(null).trigger('change');
        $('#filterpaymentmethod').val('');
        $('#filterinvtype').val('');
        loaded = CHUNK;
        invoiceDetailTable.ajax.reload();
        loadTotals();
    });
});
</script>

<?php include "include/footer.php"; ?>