<?php
session_start();
header('Content-Type: application/json');

/*
 * Totals for the Invoice Report cards (scripts/rptinvoicetotals.php).
 * Uses exactly the same rules as scripts/rptinvoiceviewlist.php:
 * status IN (0,1), customer / payment method / invoice type filters,
 * the privatetype = 1 invoice-number restriction, and the user's location.
 * The totals cover ALL matching invoices, not just the rows loaded in the table.
 */

$type       = $_SESSION['privatetype'];
$locationId = $_SESSION['location_id'];

require('config.php');
$mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
if ($mysqli->connect_errno) {
    echo json_encode(['error' => 'db']);
    exit;
}

// New number if present, otherwise the old one (same rule as scripts/rptinvoiceviewlist.php)
$nonTaxExpr = "COALESCE(NULLIF(`u`.`nontaxinvnum_new`, ''), `u`.`manuelinvno`)";
$taxExpr    = "COALESCE(NULLIF(`u`.`taxinvnum_new`, ''), NULLIF(`u`.`taxinvoice_no`, ''))";

if ($type == 1) {
    $where = "`u`.`status` IN (0,1) AND ($nonTaxExpr IS NOT NULL OR $taxExpr IS NOT NULL)";
} else {
    $where = "`u`.`status` IN (0,1)";
}

// Customer filter
if (!empty($_POST['search_customer'])) {
    $where .= " AND `u`.`customerid` = " . intval($_POST['search_customer']);
}

// Payment Method filter (EXISTS, so invoices with several payment lines are not counted twice)
if (isset($_POST['filterpaymentmethod']) && $_POST['filterpaymentmethod'] !== '') {
    $where .= " AND EXISTS (
        SELECT 1
        FROM `tbl_invoice_payment_has_tbl_invoice` AS `iphi`
        INNER JOIN `tbl_invoice_payment_detail` AS `ipd`
            ON `ipd`.`tbl_invoice_payment_idtbl_invoice_payment` = `iphi`.`tbl_invoice_payment_idtbl_invoice_payment`
        WHERE `iphi`.`tbl_invoice_idtbl_invoice` = `u`.`idtbl_invoice`
          AND `ipd`.`method` = " . intval($_POST['filterpaymentmethod']) . "
    )";
}

// Invoice Type filter (0 = Non-Tax, 1 = Tax)
if (isset($_POST['filterinvtype']) && $_POST['filterinvtype'] !== '') {
    $where .= " AND `u`.`invtype` = " . intval($_POST['filterinvtype']);
}

// Location filter
if (!empty($locationId)) {
    $where .= " AND `u`.`tbl_location_idtbl_location` = " . intval($locationId);
}

// Net total by VAT type:
//  - non-tax invoice (invtype 0)            -> nettotal
//  - tax invoice, VAT exclusive (vattype 1) -> nettotal_with_vat (VAT added on top)
//  - tax invoice, VAT inclusive (vattype 0) -> total - discounttotal (VAT already inside)
$sql = "SELECT
            COUNT(*) AS cnt,
            COALESCE(SUM(`u`.`total`), 0) AS total,
            COALESCE(SUM(`u`.`discounttotal`), 0) AS discount,
            COALESCE(SUM(
                CASE
                    WHEN `u`.`invtype` <> 1 THEN `u`.`nettotal`
                    WHEN `u`.`vattype` = 1 THEN `u`.`nettotal_with_vat`
                    ELSE `u`.`total` - `u`.`discounttotal`
                END
            ), 0) AS nettotal,
            COALESCE(SUM(CASE WHEN `u`.`invtype` = 1 THEN 1 ELSE 0 END), 0) AS taxcnt,
            COALESCE(SUM(CASE WHEN `u`.`invtype` = 1 AND `u`.`vattype` = 0 THEN `u`.`vatamount` ELSE 0 END), 0) AS vat_inc,
            COALESCE(SUM(CASE WHEN `u`.`invtype` = 1 AND `u`.`vattype` = 1 THEN `u`.`vatamount` ELSE 0 END), 0) AS vat_exc
        FROM `tbl_invoice` AS `u`
        WHERE " . $where;

$res = $mysqli->query($sql);
if (!$res) {
    echo json_encode(['error' => 'query']);
    exit;
}
echo json_encode($res->fetch_assoc());