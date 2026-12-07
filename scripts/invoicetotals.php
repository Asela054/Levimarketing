<?php
session_start();
header('Content-Type: application/json');

$locationID = intval($_SESSION['location_id']);

require('config.php');
$mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
if ($mysqli->connect_errno) {
    echo json_encode(['error' => 'db']);
    exit;
}

// Same rules as scripts/invoiceviewlist.php
$where = "`u`.`status` IN (1, 2) AND `u`.`tbl_location_idtbl_location` = " . $locationID;

if (isset($_POST['filtersaletype']) && $_POST['filtersaletype'] !== '') {
    $where .= " AND `u`.`saletype` = " . intval($_POST['filtersaletype']);
}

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

// Net total by VAT type (same rule as the table):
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
$row = $res->fetch_assoc();
echo json_encode($row);