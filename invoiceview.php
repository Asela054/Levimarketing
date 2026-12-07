<?php 
include "include/header.php";  

$sql="SELECT `tbl_invoice`.`idtbl_invoice`, `tbl_invoice`.`date`, `tbl_invoice`.`total`, `tbl_invoice`.`paymentcomplete`, `tbl_customer`.`name`, `tbl_employee`.`name` AS `saleref`, `tbl_area`.`area` FROM `tbl_invoice` LEFT JOIN `tbl_customer` ON `tbl_customer`.`idtbl_customer`=`tbl_invoice`.`tbl_customer_idtbl_customer` LEFT JOIN `tbl_employee` ON `tbl_employee`.`idtbl_employee`=`tbl_invoice`.`ref_id` LEFT JOIN `tbl_area` ON `tbl_area`.`idtbl_area`=`tbl_invoice`.`tbl_area_idtbl_area` WHERE `tbl_invoice`.`status`=1";
$result =$conn-> query($sql); 

include "include/topnavbar.php"; 
?>
<style>
    .tableprint {
        table-layout: fixed;
    }

    /* ---------- Summary cards ---------- */
    .stat-card { border: 0; border-radius: .75rem; color: #fff; position: relative; overflow: hidden;
                 box-shadow: 0 4px 14px rgba(0,0,0,.12); transition: transform .15s ease; }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-card .card-body { padding: 1.1rem 1.25rem; }
    .stat-card .stat-label { font-size: .75rem; letter-spacing: .08em; text-transform: uppercase; opacity: .85; font-weight: 600; }
    .stat-card .stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.2; margin-top: .25rem; word-break: break-all; }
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
    .stat-card .stat-sub { font-size: .75rem; opacity: .9; margin-top: .15rem; }

    /* ---------- Full-width table ---------- */
    #dataTable,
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
                        <h1 class="page-header-title">
                            <div class="page-header-icon"><i data-feather="file"></i></div>
                            <span>Invoice View</span>
                        </h1>
                    </div>
                </div>
            </div>
            <div class="container-fluid mt-2 p-0 p-2">
                <div class="card">
                    <div class="card-body p-0 p-2">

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
                        <!-- END VAT cards -->
                        <!-- END Summary cards -->

                        <!-- Filter controls -->
                        <div class="row mb-2">
                            <div class="col-sm-6 col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-dark mb-1">Sale Type</label>
                                <select id="filtersaletype" class="form-control form-control-sm">
                                    <option value="">All Sale Types</option>
                                    <option value="1">Retail Sale</option>
                                    <option value="2">Whole Sale</option>
                                </select>
                            </div>
                            <div class="col-sm-6 col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-dark mb-1">Payment Method</label>
                                <select id="filterpaymentmethod" class="form-control form-control-sm">
                                    <option value="">All Payment Methods</option>
                                    <option value="1">Cash</option>
                                    <option value="2">Card</option>
                                    <option value="3">Cheque</option>
                                    <option value="4">Online Transfer</option>
                                </select>
                            </div>
                        </div>
                        <!-- END Filter controls -->
                        <div class="row">
                            <div class="col-12">
                                <div class="scrollbar pb-3" id="style-2">
                                    <table class="table table-bordered table-striped table-sm nowrap" id="dataTable">
                                        <thead>
                                            <tr>
                                                <th>Invoice</th>
                                                <th>Date</th>
                                                <th>Type</th>
                                                <th>Sale Type</th>
                                                <th>Customer</th>
                                                <th class="text-right">Total</th>
                                                <th class="text-right">Discount</th>
                                                <th class="text-right">Nettotal</th>
                                                <th>Payment</th>
                                                <th>Approve User</th>
                                                <th class="text-right">Actions</th>
                                            </tr>
                                        </thead>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="5" class="text-right">Page Totals:</th>
                                                    <th class="text-right"></th>
                                                    <th class="text-right"></th>
                                                    <th class="text-right"></th>
                                                    <th colspan="3"></th>
                                                </tr>
                                            </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <?php include "include/footerbar.php"; ?>
    </div>
</div>
<!-- Modal Invoice Receipt -->
<div class="modal fade" id="modalinvoicereceipt" data-backdrop="static" data-keyboard="false" tabindex="-1"
    aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="viewreceiptprint"></div>
                <input type="hidden" name="hideinvoiceid" id="hideinvoiceid" value="">
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger btn-sm fa-pull-right" id="btnreceiptprint"><i class="fas fa-print"></i>&nbsp;Print Receipt</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Invoice Pos Receipt -->
<div class="modal fade" id="modalinvoicereceiptpos" data-backdrop="static" data-keyboard="false" tabindex="-1"
    aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="viewreceiptprintpos"></div>
                <input type="hidden" name="hideposinvoiceid" id="hideposinvoiceid" value="">
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger btn-sm fa-pull-right" id="btnreceiptprintpos"><i class="fas fa-print"></i>&nbsp;Print Receipt</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Warning -->
<div class="modal fade" style="z-index: 2000; " id="warningModal" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-body bg-danger text-white text-center">
                Can't cancel this invoice, because firstly cancel payment receipt. Thank you.
            </div>
            <div class="modal-footer bg-danger rounded-0">
                <button type="button" class="btn btn-outline-light btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php include "include/footerscripts.php"; ?>
<script>
    $(document).ready(function() {
        var addcheck='<?php echo $addcheck; ?>';
        var editcheck='<?php echo $editcheck; ?>';
        var statuscheck='<?php echo $statuscheck; ?>';
        var deletecheck='<?php echo $deletecheck; ?>';

        // ---- "All" (load on scroll) state ----
        var CHUNK = 100;       // rows added each time the user scrolls to the bottom
        var loaded = CHUNK;    // how many rows are currently requested in "All" mode
        var allMode = false;
        var loading = false;

        // ---- Summary cards: totals over ALL matching invoices ----
        function loadTotals() {
            $('.stat-card').addClass('loading');
            $.ajax({
                type: "POST",
                url: "scripts/invoicetotals.php",
                dataType: "json",
                data: {
                    filtersaletype: $('#filtersaletype').val(),
                    filterpaymentmethod: $('#filterpaymentmethod').val()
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

        // capture the DataTable instance so filters can trigger ajax.reload()
        var dataTable = $('#dataTable').DataTable( {
            "destroy": true,
            "processing": true,
            "serverSide": true,
            "info": false,
            "scrollY": "60vh",          // fixed-height body so scrolling can trigger loading
            "scrollX": false,           // false = table stretches to full width
            "autoWidth": false,
            "scrollCollapse": true,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All (load on scroll)"]],
            ajax: {
                url: "scripts/invoiceviewlist.php",
                type: "POST",
                data: function(d){
                    d.filtersaletype = $('#filtersaletype').val();
                    d.filterpaymentmethod = $('#filterpaymentmethod').val();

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
            "order": [[ 0, "desc" ]],   // newest invoice first (column 0 is bound to idtbl_invoice)
            "columns": [
                {
                    // Bound to idtbl_invoice so sorting = newest first.
                    // The number shown is chosen below.
                    "data": "idtbl_invoice",
                    "className": "",
                    "render": function(data, type, full) {
                        if (type !== 'display') {
                            return data; // sort / search / type use the invoice id
                        }
                        if (full['invtype'] == 1) {
                            // Tax invoice: show the new column (26NOV_LV1_08220) when the
                            // invoice has one (saved from 2026/11/16), else the old number.
                            return (full['taxinvnum_new'] && full['taxinvnum_new'] !== '')
                                ? full['taxinvnum_new']
                                : full['taxinvoice_no'];
                        } else {
                            // Normal invoice: show the new number (8300+) when it has one,
                            // else the old INV-<manual no> format.
                            return (full['nontaxinvnum_new'] && full['nontaxinvnum_new'] !== '')
                                ? 'INV-' + full['nontaxinvnum_new']
                                : 'INV-' + full['id'];
                        }
                    }
                },
                {
                    "data": "date"
                },
                {
                    "targets": -1,
                    "className": '',
                    "data": null,
                    "render": function(data, type, full) {
                        if(full['invtype']==0){return 'Non Tax';}
                        else if(full['invtype']==1){return 'Tax';}
                        else{return '';}
                    }
                },
                {
                    "targets": -1,
                    "className": '',
                    "data": null,
                    "render": function(data, type, full) {
                        if(full['saletype']==1){return 'Retail Sale';}
                        else if(full['saletype']==2){return 'Whole Sale';}
                        else{return '';}
                    }
                },
                {
                    "data": "name"
                },
                {
                    "targets": -1,
                    "className": 'text-right',
                    "data": null,
                    // raw numeric total is returned for non-display types
                    "render": function(data, type, full) {
                        if(type === 'display'){
                            var payment=addCommas(parseFloat(full['total']).toFixed(2));
                            return payment;
                        }
                        return full['total']; // raw value for 'filter'/'sort'/'type'
                    }
                },
                {
                    "targets": -1,
                    "className": 'text-right',
                    "data": null,
                    "render": function(data, type, full) {
                        if(type === 'display'){
                            var discounttotal=addCommas(parseFloat(full['discounttotal']).toFixed(2));
                            return discounttotal;
                        }
                        return full['discounttotal'];
                    }
                },
                {
                    "targets": -1,
                    "className": 'text-right',
                    "data": null,
                    "render": function(data, type, full) {
                        // Net total follows the invoice VAT type (see invoiceNet below)
                        var nettotalValue = invoiceNet(full);
                        if(type === 'display'){
                            return addCommas(parseFloat(nettotalValue).toFixed(2));
                        }
                        return nettotalValue;
                    }
                },
                {
                    "targets": -1,
                    "className": '',
                    "data": null,
                    "render": function(data, type, full) {
                        if(full['paymentcomplete']==1){return 'Complete';}
                        else{return 'Pending';}
                    }
                },
                {
                    "data": "approveuser"
                },
                {
                    "targets": -1,
                    "className": 'text-right',
                    "data": null,
                    "render": function(data, type, full) {
                        var button='';
                        button+='<button class="btn btn-outline-dark btn-sm '; 
                        if(full['saletype']==1){
                            if(full['paymentmethod']==1){button+='btnposview';}else{button+='btncreditview';}
                        }
                        else{
                            button+='btncreditview';
                        }                        
                        button += ' mr-1 " id="'+full['idtbl_invoice']+'" data-invtype="'+full['invtype']+'"><i class="fas fa-eye"></i></button>';
                        if(full['paymentcomplete']==0){
                            button+='<a href="process/statusinvoice.php?record='+full['idtbl_invoice']+'&type=3" onclick="return delete_confirm()" target="_self" class="btn btn-outline-danger btn-sm ';if(deletecheck==0){button+='d-none';}button+='"><i class="far fa-trash-alt"></i></a>';
                        }else{
                            button+='<button class="btn btn-outline-danger btn-sm ';if(deletecheck==0){button+='d-none';}button+='" data-toggle="modal" data-target="#warningModal"><i class="far fa-trash-alt"></i></button>';
                        }
                        return button;
                    }
                }
            ],
            "createdRow": function( row, data, dataIndex){
                if ( data['pricechangestatus']  == 1) {
                    $(row).addClass('table-info');
                }
            },
            // sum Total, Discount, and Nettotal across the current page
            "footerCallback": function ( row, data, start, end, display ) {
                var api = this.api();

                var intVal = function ( i ) {
                    if (typeof i === 'string') {
                        i = i.replace(/[^0-9.-]/g, '');
                    }
                    return !isNaN(parseFloat(i)) ? parseFloat(i) : 0;
                };

                // pull the full row objects for the current page instead of column().data(),
                // since Total/Discount/Nettotal columns use "data": null with a render function —
                // api.column(n).data() would just return an array of nulls for those columns.
                var pageRows = api.rows( { page: 'current' } ).data();

                var totalSum = 0, discountSum = 0, nettotalSum = 0;

                for (var i = 0; i < pageRows.length; i++) {
                    totalSum     += intVal(pageRows[i]['total']);
                    discountSum  += intVal(pageRows[i]['discounttotal']);
                    // Match the column render
                    var rowNettotal = invoiceNet(pageRows[i]);
                    nettotalSum  += intVal(rowNettotal);
                }

                $( api.column(5).footer() ).html( addCommas(totalSum.toFixed(2)) );
                $( api.column(6).footer() ).html( addCommas(discountSum.toFixed(2)) );
                $( api.column(7).footer() ).html( addCommas(nettotalSum.toFixed(2)) );
            }
        } );

        // when the length dropdown changes, start again from the first chunk
        dataTable.on('length.dt', function () {
            loaded = CHUNK;
        });

        // a draw finished, allow the next scroll load
        dataTable.on('draw.dt', function () {
            loading = false;
            dataTable.columns.adjust();
        });

        // scroll to the bottom -> request the next chunk
        $(dataTable.table().container()).find('.dataTables_scrollBody').on('scroll', function () {
            if (!allMode || loading) return;
            if (this.scrollTop + this.clientHeight >= this.scrollHeight - 80) {
                var info = dataTable.page.info();
                if (loaded < info.recordsDisplay) {
                    loading = true;
                    loaded += CHUNK;
                    dataTable.ajax.reload(null, false);   // false = stay on same page/scroll position
                }
            }
        });

        // load cards once on start
        loadTotals();

        // reload the table and cards whenever either filter changes
        $('#filtersaletype, #filterpaymentmethod').change(function(){
            loaded = CHUNK;
            dataTable.ajax.reload();
            loadTotals();
        });

        $('#dataTable tbody').on('click', '.btncreditview, .btnposview', function() {

            var id = $(this).attr('id');
            var invtype = $(this).data('invtype');

            var url = '';

            if(invtype == 1){
                url = "printinvoice.php?id=" + id;
            } else {
                url = "getprocess/invoiceprintcredit.php?recordID=" + id;
            }

            window.open(url, "_blank");

            setTimeout(function(){
                location.reload();
            }, 3000);
        });
        $('#dataTable tbody').on('click', '.btnposview', function() {
            var id = $(this).attr('id');
            $('#hideposinvoiceid').val(id);

            $('#modalinvoicereceiptpos').modal('show');
            $('#viewreceiptprintpos').html('<div class="card border-0 shadow-none bg-transparent"><div class="card-body text-center"><img src="images/spinner.gif" alt="" srcset=""></div></div>');

            $.ajax({
                type: "POST",
                data: {
                    recordID: id
                },
                url: 'getprocess/getinvoiceview.php',
                success: function(result) { //alert(result);
                    $('#viewreceiptprintpos').html(result);
                }
            });
        });

        // $('#btnreceiptprint').click(function(){
        //     var invoiceid=$('#hidesinvoiceid').val();
        //     print(invoiceid);
        // });
        $('#btnreceiptprintpos').click(function(){
            var invoiceid=$('#hideposinvoiceid').val();
            posprintbill(invoiceid);
        });
        // document.getElementById('btnreceiptprintpos').addEventListener ("click", printpos);
    });

    // function print(invoiceid) {
        // window.open("getprocess/invoiceprintcredit.php?recordID="+invoiceid, "_blank");
        // setTimeout(location.reload(), 3000);
    //     // printJS({
    //     //     printable: 'viewreceiptprint',
    //     //     type: 'html',
    //     //     style: '@page { size: A5 portrait; margin:0.25cm; }',
    //     //     targetStyles: ['*']
    //     // })
    // }
    function posprintbill(invoiceid){
        window.open("getprocess/invoiceprintpos.php?recordID="+invoiceid, "_blank");
        setTimeout(location.reload(), 3000);
    }

    // Net total of one invoice row, by VAT type:
    //  - non-tax invoice (invtype 0)            -> nettotal
    //  - tax invoice, VAT exclusive (vattype 1) -> nettotal_with_vat (VAT added on top)
    //  - tax invoice, VAT inclusive (vattype 0) -> total - discount (VAT already inside the price)
    function invoiceNet(row) {
        if (row['invtype'] != 1) {
            return parseFloat(row['nettotal']) || 0;
        }
        if (row['vattype'] == 1) {
            return parseFloat(row['nettotal_with_vat']) || 0;
        }
        return (parseFloat(row['total']) || 0) - (parseFloat(row['discounttotal']) || 0);
    }

    function delete_confirm() {
        return confirm("Are you sure you want to remove this?");
    }

    function addCommas(nStr){
        nStr += '';
        x = nStr.split('.');
        x1 = x[0];
        x2 = x.length > 1 ? '.' + x[1] : '';
        var rgx = /(\d+)(\d{3})/;
        while (rgx.test(x1)) {
            x1 = x1.replace(rgx, '$1' + ',' + '$2');
        }
        return x1 + x2;
    }
</script>
<?php include "include/footer.php"; ?>