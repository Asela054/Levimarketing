<?php 
include "include/header.php"; 

// Category list — used for both the filter dropdown and the per-category tables
$categories = array();
$sqlcategory = "SELECT `idtbl_product_category`, `category` FROM `tbl_product_category` WHERE `status` = 1 ORDER BY `category` ASC";
$resultcategory = $conn->query($sqlcategory);
if ($resultcategory && $resultcategory->num_rows > 0) {
    while ($rowcategory = $resultcategory->fetch_assoc()) {
        $categories[] = $rowcategory;
    }
}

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
    .bg-grad-green  { background: linear-gradient(135deg, #1cc88a, #0e8f63); }
    .bg-grad-slate  { background: linear-gradient(135deg, #5a6a85, #343f56); }
    .bg-grad-purple { background: linear-gradient(135deg, #8e5be8, #5a2fb8); }

    /* ---------- Category header with its own totals ---------- */
    .category-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; margin-bottom: .5rem; }
    .category-head .cat-badges .badge { font-size: .8rem; font-weight: 600; padding: .4rem .6rem; margin-left: .35rem; }

    /* Each category block sits on its own row, one under the other, at full width.
       (The theme's .scrollbar class floats left, which pushed the next category
       headers to the right of the first table - this wrapper has no float.) */
    .category-block { clear: both; display: flow-root; width: 100%; }
    .category-table-wrap { width: 100%; }

    /* ---------- Full-width tables ---------- */
    .stock-category-table,
    .category-block .dataTables_wrapper,
    .category-block .dataTables_scrollHead,
    .category-block .dataTables_scrollHeadInner,
    .category-block .dataTables_scrollHeadInner table,
    .category-block .dataTables_scrollBody table,
    .category-block .dataTables_scrollFoot,
    .category-block .dataTables_scrollFootInner,
    .category-block .dataTables_scrollFootInner table { width: 100% !important; }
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
                                    <span><i class="fas fa-file"></i>&nbsp; Stock Info</span>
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
                                        <div class="stat-label">Stock Records</div>
                                        <div class="stat-value" id="sumrecords">0</div>
                                        <div class="stat-sub">Active stock lines</div>
                                        <i class="fas fa-layer-group stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                                <div class="card stat-card bg-grad-purple">
                                    <div class="card-body">
                                        <div class="stat-label">Products</div>
                                        <div class="stat-value" id="sumproducts">0</div>
                                        <div class="stat-sub">Different products in stock</div>
                                        <i class="fas fa-boxes stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6 mb-3 mb-md-0">
                                <div class="card stat-card bg-grad-blue">
                                    <div class="card-body">
                                        <div class="stat-label">Total Quantity</div>
                                        <div class="stat-value" id="sumqty">0</div>
                                        <div class="stat-sub">Units on hand</div>
                                        <i class="fas fa-cubes stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="card stat-card bg-grad-green">
                                    <div class="card-body">
                                        <div class="stat-label">Stock Valuation</div>
                                        <div class="stat-value" id="sumvalue">Rs 0.00</div>
                                        <div class="stat-sub">Quantity &times; unit price</div>
                                        <i class="fas fa-coins stat-icon"></i>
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
                                            <label class="small font-weight-bold text-dark mb-1">Category</label>
                                            <select class="form-control form-control-sm" id="filtercategory" style="width:100%;">
                                                <option value="">All Categories</option>
                                                <?php foreach ($categories as $rowcategory): ?>
                                                <option value="<?php echo $rowcategory['idtbl_product_category']; ?>"><?php echo htmlspecialchars($rowcategory['category']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-auto" style="min-width: 260px;">
                                            <label class="small font-weight-bold text-dark mb-1">Product</label>
                                            <select class="form-control form-control-sm" id="filterproduct" style="width:100%;">
                                                <option value="">All Products</option>
                                            </select>
                                        </div>

                                        <div class="col-auto" style="min-width: 240px;">
                                            <label class="small font-weight-bold text-dark mb-1">Search Product Name</label>
                                            <input type="text" class="form-control form-control-sm" id="filterkeyword" placeholder="Type any keyword...">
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

                        <!-- One table per category. All render/load on page load; #filtercategory just shows/hides + re-filters them -->
                        <?php foreach ($categories as $cat): 
                            $catId   = (int)$cat['idtbl_product_category'];
                            $catName = htmlspecialchars($cat['category']);
                        ?>
                        <div class="category-block mb-4" data-category-id="<?php echo $catId; ?>">
                            <div class="category-head">
                                <h5 class="font-weight-bold text-primary mb-0">
                                    <i class="fas fa-tag"></i>&nbsp; <?php echo $catName; ?>
                                </h5>
                                <div class="cat-badges">
                                    <span class="badge badge-light border">Qty: <span class="cat-qty">0</span></span>
                                    <span class="badge badge-success">Value: Rs <span class="cat-value">0.00</span></span>
                                </div>
                            </div>
                            <div class="category-table-wrap pb-3">
                                <table class="table table-striped table-bordered table-sm nowrap stock-category-table"
                                       id="stockDetailTable_<?php echo $catId; ?>"
                                       data-category-id="<?php echo $catId; ?>"
                                       data-category-name="<?php echo $catName; ?>"
                                       style="width:100%">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Product Name</th>
                                            <th>Location</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Unit Price</th>
                                            <th class="text-right">Total</th>
                                            <th>Last Updated</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-right">Page Qty:</th>
                                            <th class="text-right"></th>
                                            <th class="text-right">Page Value:</th>
                                            <th class="text-right"></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if (empty($categories)): ?>
                            <p class="text-muted">No categories found.</p>
                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </main>
        <?php include "include/footerbar.php"; ?>
    </div>
</div>
<?php include "include/footerscripts.php"; ?>

<script>

let today = new Date().toISOString().slice(0, 10);
var stockTables = {};      // catId (string) => DataTable instance
var tableInitialized = {}; // catId (string) => bool, so we don't double-init

// ---- "All" (load on scroll) state, one per category table ----
var CHUNK = 100;           // rows added each time the user scrolls to the bottom
var scrollState = {};      // catId (string) => { loaded, allMode, loading }

function getState(catId) {
    if (!scrollState[catId]) {
        scrollState[catId] = { loaded: CHUNK, allMode: false, loading: false };
    }
    return scrollState[catId];
}

function resetScrollChunks() {
    $.each(scrollState, function (catId, st) { st.loaded = CHUNK; });
}

// ---- Cards + per-category headers: totals over ALL matching stock rows ----
function loadTotals() {
    $('.stat-card').addClass('loading');
    $.ajax({
        type: "POST",
        url: "scripts/stocktotals.php",
        dataType: "json",
        data: {
            search_category: $('#filtercategory').val(),
            search_product:  $('#filterproduct').val(),
            search_keyword:  $('#filterkeyword').val()
        },
        success: function (r) {
            if (r.error) { return; }
            $('#sumrecords').text(addCommas(parseInt(r.records || 0)));
            $('#sumproducts').text(addCommas(parseInt(r.products || 0)));
            $('#sumqty').text(addCommas(parseFloat(r.qty || 0)));
            $('#sumvalue').text('Rs ' + addCommas(parseFloat(r.value || 0).toFixed(2)));

            // header badge of every category block (0 when the category has no matching stock)
            $('.category-block').each(function () {
                var id = String($(this).data('category-id'));
                var c = (r.categories && r.categories[id]) ? r.categories[id] : { qty: 0, value: 0 };
                $(this).find('.cat-qty').text(addCommas(parseFloat(c.qty || 0)));
                $(this).find('.cat-value').text(addCommas(parseFloat(c.value || 0).toFixed(2)));
            });
        },
        complete: function () {
            $('.stat-card').removeClass('loading');
        }
    });
}

function initStockTable(catId, catName) {
    if (tableInitialized[catId]) return; // guard against double init
    tableInitialized[catId] = true;
    var st = getState(catId);

    stockTables[catId] = $('#stockDetailTable_' + catId).DataTable({
        "destroy": true,
        "processing": true,
        "serverSide": true,
        "scrollY": "50vh",          // fixed-height body so scrolling can trigger loading
        "scrollX": false,           // false = table stretches to full width
        "autoWidth": false,
        "scrollCollapse": true,
        // Optional but cheap win: avoids a duplicate COUNT(*) query on every draw
        "deferLoading": null,
        ajax: {
            url: "scripts/stocklist.php",
            type: "POST",
            "data": function (d) {
                d.search_category = catId;
                d.search_product  = $('#filterproduct').val();
                d.search_keyword  = $('#filterkeyword').val();

                // "All" selected: never ask the server for everything, only the first `loaded` rows
                if (d.length == -1) {
                    st.allMode = true;
                    d.start = 0;
                    d.length = st.loaded;
                } else {
                    st.allMode = false;
                }
            }
        },
        "order": [[0, "desc"]],
        "columns": [
            { "data": "idtbl_stock" },
            { "data": "product_name", "render": function (data) { return data ? data : '-'; } },
            { "data": "location", "render": function (data) { return data ? data : '-'; } },
            { "data": "qty", "className": 'text-right' },
            {
                "className": 'text-right',
                "data": "unitprice",
                "render": function (data) {
                    var price = parseFloat(data) || 0;
                    return addCommas(price.toFixed(2));
                }
            },
            {
                "className": 'text-right',
                "data": null,
                "render": function (data, type, full) {
                    var qty   = parseFloat(full['qty']) || 0;
                    var price = parseFloat(full['unitprice']) || 0;
                    return addCommas((qty * price).toFixed(2));
                }
            },
            { "data": "update" }
        ],
        dom: "<'row'<'col-sm-4'B><'col-sm-3'l><'col-sm-5'f>>" + "<'row'<'col-sm-12'tr>>" + "<'row'<'col-sm-5'i><'col-sm-7'p>>",
        responsive: true,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All (load on scroll)']],
        buttons: [
            {
                extend: 'pdf',
                className: 'btn btn-primary btn-sm',
                text: '<i class="fas fa-file-pdf mr-2"></i>PDF',
                title: 'Levi Marketing Pvt Ltd',
                filename: 'Stock Information Report - ' + catName + ' ' + today,
                footer: true,
                messageTop: { text: 'Stock Information Report - ' + catName, fontSize: 15, bold: true, alignment: 'center' },
                customize: function (doc) {
                    doc.styles.title = { color: 'black', fontSize: '30', alignment: 'center' };
                }
            },
            {
                extend: 'excel',
                className: 'btn btn-success btn-sm',
                filename: 'Stock Information Report - ' + catName + ' ' + today,
                text: '<i class="fas fa-file-excel mr-2"></i> EXCEL',
                footer: true
            },
            {
                extend: 'csv',
                className: 'btn btn-info btn-sm',
                filename: 'Stock Information Report - ' + catName + ' ' + today,
                text: '<i class="fas fa-file-csv mr-2"></i> CSV',
                footer: true
            },
            {
                extend: 'print',
                className: 'btn btn-warning btn-sm',
                text: '<i class="fas fa-print mr-2"></i> PRINT',
                title: 'Levi Marketing Pvt Ltd',
                footer: true,
                messageTop: { text: 'Stock Information Report - ' + catName, fontSize: 15, bold: true, alignment: 'center' },
                customize: function (doc) {
                    doc.styles.title = { color: 'black', fontSize: '30', alignment: 'center' };
                }
            }
        ],
        footerCallback: function (row, data, start, end, display) {
            var api = this.api();

            // The Total column has "data": null, so api.column(5).data() has nothing
            // numeric to add up. Sum qty and qty x unitprice from the row objects instead.
            var qtyTotal = 0;
            var valueTotal = 0;
            api.rows({ page: 'current' }).data().each(function (r) {
                var qty   = parseFloat(r.qty) || 0;
                var price = parseFloat(r.unitprice) || 0;
                qtyTotal   += qty;
                valueTotal += qty * price;
            });

            $(api.column(3).footer()).html(addCommas(qtyTotal));
            $(api.column(5).footer()).html(addCommas(valueTotal.toFixed(2)));
        },
        drawCallback: function () {
            $('[data-toggle="tooltip"]').tooltip();
        }
    });

    var table = stockTables[catId];

    // length dropdown changed: start again from the first chunk
    table.on('length.dt', function () { st.loaded = CHUNK; });

    // a draw finished: allow the next scroll load and re-align the header
    table.on('draw.dt', function () {
        st.loading = false;
        table.columns.adjust();
    });

    // scroll to the bottom -> request the next chunk of this category
    $(table.table().container()).find('.dataTables_scrollBody').on('scroll', function () {
        if (!st.allMode || st.loading) return;
        if (this.scrollTop + this.clientHeight >= this.scrollHeight - 80) {
            var info = table.page.info();
            if (st.loaded < info.recordsDisplay) {
                st.loading = true;
                st.loaded += CHUNK;
                table.ajax.reload(null, false);   // false = keep scroll position
            }
        }
    });
}

function applyFilters() {
    var selectedCat = $('#filtercategory').val(); // '' = all

    resetScrollChunks();
    loadTotals();

    $('.category-block').each(function () {
        var $block   = $(this);
        var blockCat = String($block.data('category-id'));

        if (!selectedCat || selectedCat === blockCat) {
            $block.show();
            if (tableInitialized[blockCat]) {
                stockTables[blockCat].ajax.reload();
            } else if (!selectedCat || selectedCat === blockCat) {
                var $tbl = $block.find('.stock-category-table');
                initStockTable(String($tbl.data('category-id')), $tbl.data('category-name'));
            }
        } else {
            $block.hide();
        }
    });
}

$(document).ready(function () {

    $('#filtercategory').select2({ width: '100%' });

    $('#filterproduct').select2({
        width: '100%',
        placeholder: 'All Products',
        allowClear: true,
        ajax: {
            url: 'getprocess/getproductselect2.php',
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) { return { searchTerm: params.term }; },
            processResults: function (data) { return { results: data }; },
            cache: true
        }
    });

    // cards + category headers on page load
    loadTotals();

    // --- Lazy load: only init a table once its block scrolls into view ---
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var $block = $(entry.target);
                    var $tbl   = $block.find('.stock-category-table');
                    var catId   = String($tbl.data('category-id'));
                    var catName = $tbl.data('category-name');
                    initStockTable(catId, catName);
                    observer.unobserve(entry.target); // only need to trigger once
                }
            });
        }, { rootMargin: '200px 0px' }); // start loading a bit before it's fully visible

        $('.category-block').each(function () {
            observer.observe(this);
        });
    } else {
        // Fallback for old browsers: init everything up front (old behavior)
        $('.stock-category-table').each(function () {
            initStockTable(String($(this).data('category-id')), $(this).data('category-name'));
        });
    }

    $('#btnSearch').click(function () {
        applyFilters();
    });

    $('#filterkeyword').on('keyup', function (e) {
        if (e.key === 'Enter') applyFilters();
    });

    $('#btnResetFilter').click(function () {
        $('#filterForm')[0].reset();
        $('#filtercategory').val(null).trigger('change');
        $('#filterproduct').val(null).trigger('change');
        $('#filterkeyword').val('');

        resetScrollChunks();
        loadTotals();

        $('.category-block').show();
        $.each(stockTables, function (catId, table) {
            table.ajax.reload();
        });
        // any block not yet initialized will pick it up via the observer
    });
});

function addCommas(nStr) {
    nStr += '';
    var x = nStr.split('.');
    var x1 = x[0];
    var x2 = x.length > 1 ? '.' + x[1] : '';
    var rgx = /(\d+)(\d{3})/;
    while (rgx.test(x1)) x1 = x1.replace(rgx, '$1' + ',' + '$2');
    return x1 + x2;
}
</script>

<?php include "include/footer.php"; ?>