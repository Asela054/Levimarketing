<?php

session_start();

$type =  $_SESSION['privatetype'];
$locationID=$_SESSION['location_id'];

$table = 'tbl_invoice';
$primaryKey = 'idtbl_invoice';

$columns = array(
    array( 'db' => '`u`.`manuelinvno`', 'dt' => 'id', 'field' => 'manuelinvno' ),
    array( 'db' => '`u`.`idtbl_invoice`', 'dt' => 'idtbl_invoice', 'field' => 'idtbl_invoice' ),
    array( 'db' => '`u`.`taxinvoice_no`', 'dt' => 'taxinvoice_no', 'field' => 'taxinvoice_no' ),
    // NEW: new prefixed tax invoice number (e.g. 26NOV_LV1_08220)
    array( 'db' => '`u`.`taxinvnum_new`', 'dt' => 'taxinvnum_new', 'field' => 'taxinvnum_new' ),
    // NEW: new normal invoice number (starts at 8300)
    array( 'db' => '`u`.`nontaxinvnum_new`', 'dt' => 'nontaxinvnum_new', 'field' => 'nontaxinvnum_new' ),
    array( 'db' => '`u`.`date`', 'dt' => 'date', 'field' => 'date' ),
    array( 'db' => '`u`.`total`', 'dt' => 'total', 'field' => 'total' ),
    array( 'db' => '`u`.`discounttotal`', 'dt' => 'discounttotal', 'field' => 'discounttotal' ),
    array( 'db' => '`u`.`nettotal`', 'dt' => 'nettotal', 'field' => 'nettotal' ),
    // needed so tax invoices can display the net total including VAT
    array( 'db' => '`u`.`nettotal_with_vat`', 'dt' => 'nettotal_with_vat', 'field' => 'nettotal_with_vat' ),
    // NEW: VAT type of the invoice (0 = inclusive, 1 = exclusive) - decides the net total shown
    array( 'db' => '`u`.`vattype`', 'dt' => 'vattype', 'field' => 'vattype' ),
    array( 'db' => '`u`.`paymentcomplete`', 'dt' => 'paymentcomplete', 'field' => 'paymentcomplete' ),
    array( 'db' => '`u`.`invtype`', 'dt' => 'invtype', 'field' => 'invtype' ),
    array( 'db' => '`u`.`saletype`', 'dt' => 'saletype', 'field' => 'saletype' ),
    array( 'db' => '`ua`.`name`',   'dt' => 'name', 'field' => 'name' ),
    array( 'db' => '`ub`.`name`', 'dt' => 'approveuser', 'field' => 'approveuser', 'as' => 'approveuser' ),
    array( 'db' => '`u`.`pricechangestatus`',   'dt' => 'pricechangestatus', 'field' => 'pricechangestatus' ),
    array( 'db' => '`u`.`tbl_location_idtbl_location`',   'dt' => 'tbl_location_idtbl_location', 'field' => 'tbl_location_idtbl_location' ),
    array( 'db' => '`u`.`status`',   'dt' => 'status', 'field' => 'status' )
);

require('config.php');
$sql_details = array(
    'user' => $db_username,
    'pass' => $db_password,
    'db'   => $db_name,
    'host' => $db_host
);

require('ssp.customized.class.php' );

$joinQuery = "FROM `tbl_invoice` AS `u` LEFT JOIN `tbl_customer` AS `ua` ON (`ua`.`idtbl_customer` = `u`.`customerid`) LEFT JOIN `tbl_user` AS `ub` ON (`ub`.`idtbl_user` = `u`.`changeapproveuser`)";

$extraWhere = "`u`.`status` IN (1, 2) AND `u`.`tbl_location_idtbl_location` = " . $locationID;

// Sale Type filter (1 = Retail, 2 = Whole Sale) — direct column on tbl_invoice
if(isset($_POST['filtersaletype']) && $_POST['filtersaletype'] !== ''){
    $filtersaletype = intval($_POST['filtersaletype']);
    $extraWhere .= " AND `u`.`saletype` = " . $filtersaletype;
}

// Payment Method filter (1 = Cash, 2 = Card, 3 = Cheque, 4 = Online) — lives on
// tbl_invoice_payment_detail, reached via tbl_invoice_payment_has_tbl_invoice.
// An invoice can have more than one payment line, so we check existence rather
// than joining (which would duplicate rows).
if(isset($_POST['filterpaymentmethod']) && $_POST['filterpaymentmethod'] !== ''){
    $filterpaymentmethod = intval($_POST['filterpaymentmethod']);
    $extraWhere .= " AND EXISTS (
        SELECT 1
        FROM `tbl_invoice_payment_has_tbl_invoice` AS `iphi`
        INNER JOIN `tbl_invoice_payment_detail` AS `ipd`
            ON `ipd`.`tbl_invoice_payment_idtbl_invoice_payment` = `iphi`.`tbl_invoice_payment_idtbl_invoice_payment`
        WHERE `iphi`.`tbl_invoice_idtbl_invoice` = `u`.`idtbl_invoice`
          AND `ipd`.`method` = " . $filterpaymentmethod . "
    )";
}

// ---------------------------------------------------------------------------
// GLOBAL SEARCH (DataTables search box) — searches ALL invoices.
// The table columns use "data": null + render(), so the SSP class cannot map
// them to database columns. We therefore take over the search here, add it to
// $extraWhere (so the filtered count is correct too) and blank the search value
// so SSP does not apply its own broken search on top.
// ---------------------------------------------------------------------------
$searchValue = (isset($_POST['search']['value'])) ? trim($_POST['search']['value']) : '';
if(isset($_POST['search'])){
    $_POST['search']['value'] = '';
}

if($searchValue !== ''){
    $searchConn = new mysqli($db_host, $db_username, $db_password, $db_name);
    $searchConn->set_charset('utf8');

    // escape for use inside LIKE '%...%'
    $makeLike = function($v) use ($searchConn){
        $v = $searchConn->real_escape_string($v);
        $v = addcslashes($v, '%_');
        return "'%" . $v . "%'";
    };

    // search terms: as typed, without the "INV-" prefix, and without thousand commas
    $terms = array($searchValue);
    $noPrefix = preg_replace('/^\s*INV[-\s]*/i', '', $searchValue);
    if($noPrefix !== '' && $noPrefix !== $searchValue){ $terms[] = $noPrefix; }
    $noComma = str_replace(',', '', $searchValue);
    if($noComma !== '' && $noComma !== $searchValue){ $terms[] = $noComma; }
    $terms = array_unique($terms);

    $searchFields = array(
        "`u`.`idtbl_invoice`",
        "`u`.`manuelinvno`",
        "`u`.`taxinvoice_no`",
        "`u`.`taxinvnum_new`",
        "`u`.`nontaxinvnum_new`",
        "`u`.`date`",
        "`u`.`total`",
        "`u`.`discounttotal`",
        "`u`.`nettotal`",
        "`u`.`nettotal_with_vat`",
        "(`u`.`total` - `u`.`discounttotal`)",
        "`ua`.`name`",
        "`ub`.`name`",
        "(CASE `u`.`invtype` WHEN 1 THEN 'Tax' ELSE 'Non Tax' END)",
        "(CASE `u`.`saletype` WHEN 1 THEN 'Retail Sale' WHEN 2 THEN 'Whole Sale' ELSE '' END)",
        "(CASE `u`.`paymentcomplete` WHEN 1 THEN 'Complete' ELSE 'Pending' END)"
    );

    $searchParts = array();
    foreach($terms as $term){
        $likeValue = $makeLike($term);
        foreach($searchFields as $field){
            $searchParts[] = $field . " LIKE " . $likeValue;
        }
    }

    $extraWhere .= " AND (" . implode(' OR ', $searchParts) . ")";
    $searchConn->close();
}

// ALWAYS newest invoice first. Column 0 of the page is bound to idtbl_invoice,
// so sorting on request column 0 sorts by invoice id.
$_POST['order'] = array(
    array( 'column' => 0, 'dir' => 'desc' )
);

echo json_encode(
    SSP::simple( $_POST, $sql_details, $table, $primaryKey, $columns, $joinQuery, $extraWhere)
);