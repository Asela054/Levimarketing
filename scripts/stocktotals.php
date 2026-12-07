<?php
session_start();
header('Content-Type: application/json');

/*
 * Totals for the Stock Info cards and the per-category headers (scripts/stocktotals.php).
 * Uses the same rules as scripts/stocklist.php: status IN (0,1), qty > 0,
 * category / product / keyword filters and the logged-in user's location.
 * The figures cover ALL matching stock rows, not just the rows loaded in the tables.
 * Only active categories are counted (the same ones that get a table on the page),
 * so the cards always equal the sum of the category blocks.
 */

$locationId = isset($_SESSION['location_id']) ? intval($_SESSION['location_id']) : 0;

require('config.php');
$mysqli = new mysqli($db_host, $db_username, $db_password, $db_name);
if ($mysqli->connect_errno) {
    echo json_encode(['error' => 'db']);
    exit;
}

$where = "`u`.`status` IN (0,1) AND `u`.`qty` > 0";

// Category filter
if (!empty($_POST['search_category'])) {
    $where .= " AND `ud`.`tbl_product_category_idtbl_product_category` = " . intval($_POST['search_category']);
}

// Product filter
if (!empty($_POST['search_product'])) {
    $where .= " AND `u`.`tbl_product_idtbl_product` = " . intval($_POST['search_product']);
}

// Keyword search on product name
if (!empty($_POST['search_keyword'])) {
    $keyword = trim($_POST['search_keyword']);
    if ($keyword !== '') {
        $where .= " AND `ud`.`product_name` LIKE '%" . $mysqli->real_escape_string($keyword) . "%'";
    }
}

// Location filter
if (!empty($locationId)) {
    $where .= " AND `u`.`tbl_location_idtbl_location` = " . $locationId;
}

$sql = "SELECT `ud`.`tbl_product_category_idtbl_product_category` AS `cat`,
               COUNT(*) AS `records`,
               COUNT(DISTINCT `u`.`tbl_product_idtbl_product`) AS `products`,
               COALESCE(SUM(`u`.`qty`), 0) AS `qty`,
               COALESCE(SUM(`u`.`qty` * `ud`.`unitprice`), 0) AS `value`
        FROM `tbl_stock` AS `u`
        LEFT JOIN `tbl_product` AS `ud` ON (`ud`.`idtbl_product` = `u`.`tbl_product_idtbl_product`)
        INNER JOIN `tbl_product_category` AS `pc`
               ON (`pc`.`idtbl_product_category` = `ud`.`tbl_product_category_idtbl_product_category` AND `pc`.`status` = 1)
        WHERE " . $where . "
        GROUP BY `ud`.`tbl_product_category_idtbl_product_category`";

$res = $mysqli->query($sql);
if (!$res) {
    echo json_encode(['error' => 'query']);
    exit;
}

$out = ['records' => 0, 'products' => 0, 'qty' => 0.0, 'value' => 0.0, 'categories' => new stdClass()];
$cats = [];
while ($r = $res->fetch_assoc()) {
    $out['records']  += intval($r['records']);
    $out['products'] += intval($r['products']);   // a product belongs to one category, so this adds up
    $out['qty']      += floatval($r['qty']);
    $out['value']    += floatval($r['value']);
    $cats[$r['cat']] = [
        'records' => intval($r['records']),
        'qty'     => floatval($r['qty']),
        'value'   => floatval($r['value'])
    ];
}
if (!empty($cats)) { $out['categories'] = $cats; }

echo json_encode($out);