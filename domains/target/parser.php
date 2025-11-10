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
    
    use HandlerParser;
    use Html;
    
    private $currentRows = array();
    private $XPathProduct = '//h1[@class="prod-ProductTitle"][@itemprop="name"]';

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
        
        if (!count($linksProductFiltered)) {
            $message = 'All URLs from source csv were already processed';
            Log::appLog($message);
            die($message);
        }
        
        $linksProduct = $this->sliceProductLinks($linksProductFiltered, $fileName);
        $pagesProducts = $this->getProductPages($linksProduct);
        $this->rotateProductPages($pagesProducts);
    }
   
    private function startPath() {
        die('The URLs source is empty');
    }
    
    private function rotateProductPages($pagesProducts) {
        foreach ($pagesProducts as $url => $array) {
            if ($array['status'] == 200) {
                echo $array['html']; exit;
            }

            $nodesProduct = $this->parsePage($array['html'], $this->XPathProduct);
            $this->result[] = $this->getProductInfo($array['status'], $nodesProduct, $url);
        }
    }

    private function getProductInfo($statusCode, $nodes, $url) {
        if (!is_object($nodes)) {
            $message = 'XPath error. Check the expression.';
            Log::appLog($message);
            die($message);
        }

        
        if ($nodes->length && $statusCode == 200) {
            for ($i = 0; $i < $nodes->length; $i++) {
                $array[$nodes->item($i)->nodeName][$nodes->item($i)->parentNode->nodeName][] = ($nodes->item($i)->nodeValue ? trim(preg_replace('/[\n\t\r\s]+/', ' ', $nodes->item($i)->nodeValue)) : 'N/A');
            }
        }

        return array(
            'URL' => $url,
            'Product Name' => isset($array['span']['h1'][0]) ? $array['span']['h1'][0] : 'N/A',
            'Product Description' => isset($array['li']['ul']) ? implode(' ', $array['li']['ul']) : 'N/A',
            'Has Image' => isset($array['data-old-hires']['img'][0]) ? 'Y' : 'N',
            'Price' => isset($array['span']['td'][0]) ? preg_replace('/[^0-9.,]/', '', $array['span']['td'][0]) : 'N/A',
            'Status Code' => $statusCode
        );
    }
}
