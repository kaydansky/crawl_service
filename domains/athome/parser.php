<?php

/**
 * Parse page
 * 
 * @author Alex Kaydansky <kaydansky@gmail.com>
 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */

class Parser extends Curl {
    
    use Html;
    
    private $currentRows = array();
    private $XPathCategory = '//div[@class="product-tile"]/a[@class="thumb-link"]/@href';
    private $XPathProduct = '//img[@itemprop="image"]/@src | //h1[@itemprop="name"] | //span[@itemprop="url"] | //div[@itemprop="description"] | //span[@class="clearancelabel"]';

    public $result = array();

    public function __construct() {
        parent::__construct();
    }
    
    public function setCurrentRows($param) {
        $this->currentRows = $param;
    }
    
    public function fireParser() {
        $fileName = CURRENT_DOMAIN . '/' . URLS_FILENAME;
        $linksProductAll = file_exists($fileName) && filesize($fileName) ? file($fileName, FILE_IGNORE_NEW_LINES) : $this->startPath();
        $linksProductFiltered = array_diff($linksProductAll, $this->currentRows);
        $linksProduct = $this->sliceProductLinks($linksProductFiltered, $fileName);
        $this->rotateProductLinks($linksProduct);
    }
    
    private function sliceProductLinks($linksProductAll, $fileName) {
        $linksProduct = array_slice($linksProductAll, 0, SLICE_PAGES);
        $newContent = array_diff($linksProductAll, $linksProduct);
        File::writeFile($fileName, implode("\n", $newContent));
        
        return $linksProduct;
    }
    
    private function startPath() {
        $pageCategory = $this->getPage(START_PATH);
        $nodesLinksProduct = $this->parsePage($pageCategory, $this->XPathCategory);
        $linksProductAll = $this->getProductLinks($nodesLinksProduct);
        
        if (!count($linksProductAll)) {
            $message = START_PATH . ' is unable to output ' . NUM_PRODUCT_PAGES . ' products';
            Log::appLog($message);
            die($message);
        }
        
        return $linksProductAll;
    }
    
    private function rotateProductLinks($linksProduct) {
        $this->setUserAgent(USER_AGENT);
        $pagesProducts = $this->curlMulti($linksProduct);
        
        foreach ($pagesProducts as $url => $array) {
            $nodesProduct = $this->parsePage($array['html'], $this->XPathProduct);
            $this->result[] = $this->getProductInfo($array['status'], $nodesProduct, $url);
        }
    }
    
    private function getPage($url) {
        try {
            $this->setUserAgent(USER_AGENT);
            $page = $this->fireGet($url);
        }
        catch (Exception $ex) {
             Log::appLog($ex->getMessage());
             die('cUrl error occurred: ' . $ex->getMessage() . ' Check logs/log_app.txt file.');
        }

        $this->curlStop();
        
        return $page;
    }
    
    private function parsePage($page, $XPathExpression) {
        if (!$page) {
            $message = 'No page to parse on ' . CURRENT_DOMAIN . ' Parser::parsePage';
            Log::appLog($message);
            die($message);
        }
        
        try {
            $nodes = $this->htmlExtract(preg_replace('/[\n\t]+/', '', str_replace('&ndash;', '-', $page)), $XPathExpression);
        }
        catch (Exception $ex) {
            Log::appLog($ex->getMessage());
            die($ex->getMessage() . ' on ' . CURRENT_DOMAIN . ' Parser::parsePage');
        }
        
        return $nodes;
    }
    
    private function getProductLinks($nodes) {
        $array = array();
        
        for ($i = 0; $i < $nodes->length; $i++) {
            $url = DOMAIN_NAME . $nodes->item($i)->nodeValue;
            
            if (!in_array($url, $this->currentRows)) {
                $array[] = $url;
            }
        }
        
        return $array;
    }

    private function getProductInfo($statusCode, $nodes, $url) {
        if ($nodes->length) {
            for ($i = 0; $i < $nodes->length; $i++) {
                $array[] = $nodes->item($i)->nodeValue ? preg_replace('/[\n\t\r]+/', '', $nodes->item($i)->nodeValue) : 'N/A';
            }
        }
        else {
            $array = array(false, 'N/A', $url, false, 'N/A');
        }
        
        return array(
            'URL' => $array[2],
            'Product Name' => $array[1],
            'Product Description' => $array[4],
            'Has Image' => $array[0] ? 'Y' : 'N',
            'Price' => $array[3] ? preg_replace('/[^0-9.,]/', '', $array[3]) : 'N/A',
            'Status Code' => $statusCode
        );
    }
}
