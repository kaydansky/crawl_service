<?php

/**
 * @author Alex Kaydansky <kaydansky@gmail.com>
 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */

session_start();
set_time_limit(0);

if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    ini_set('auto_detect_line_endings', '1');
}

require_once 'general/handler_log.php';
require_once 'general/handler_html.php';
require_once 'general/handler_file.php';
require_once 'general/handler_curl.php';
require_once 'general/handler_parser.php';
require_once 'configuration/config.php';

if (isset($_FILES['UrlsFile'])) {
    File::uploadedFile($_FILES['UrlsFile']);
}

$currentDomain = file('upload/current_domain.txt', FILE_IGNORE_NEW_LINES);

if ($currentDomain) {
    define('DOMAIN', $currentDomain[0]);
    define('NUM_PRODUCT_PAGES', $currentDomain[1]);
}
elseif (!defined('DOMAIN') && GENERIC_DOMAIN != '') {
    define('DOMAIN', GENERIC_DOMAIN);
    define('NUM_PRODUCT_PAGES', 0);
}
else {
    die('Domain to process is not defined');
}

define('CURRENT_DOMAIN', DIR_DOMAINS . '/' . DOMAIN);
require_once CURRENT_DOMAIN . '/config.php';
require_once CURRENT_DOMAIN . '/parser.php';

$header = array('URL', 'Product name/title', 'Product description', 'Has image', 'Price', 'Status code');
$parser = new Parser();
$resultFile = CURRENT_DOMAIN . '/' . DIR_OUTPUT . '/' . DOMAIN . '.csv';
$handle = File::fileHandler(CURRENT_DOMAIN . '/' . DIR_OUTPUT, DOMAIN . '.csv');
$rows = array();
$numRows = 0;

if (filesize($resultFile)) {
    $handleRead = File::fileHandler(CURRENT_DOMAIN . '/' . DIR_OUTPUT, DOMAIN . '.csv', 'r');

    while (($row = fgetcsv($handleRead, 4096, ',')) !== false) {
        $rows[] = $row[0];
    }

    fclose($handleRead);
    $numRows = count($rows) - 1;

    if ($numRows >= NUM_PRODUCT_PAGES) {
        File::deleteFile('upload/current_domain.txt');
        die(NUM_PRODUCT_PAGES . ' product pages limit reached for ' . DOMAIN . '<br><a href="' . $resultFile . '">Download</a>.');
    }
}
else {
    fputcsv($handle, $header);
}

$parser->setCurrentRows($rows);
$parser->fireParser();
$numProducts = count($parser->result);

if ($numProducts) {
    foreach ($parser->result as $row) {
        fputcsv($handle, $row);
    }
}

fclose($handle);

die(DOMAIN . '<br>' . $numProducts . ' products recorded.<br>' . ($numRows + $numProducts) . ' total. <a href="' . $resultFile . '">Download</a>.');
