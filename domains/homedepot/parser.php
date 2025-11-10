<?php

/**
 * Parse page homedepot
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
    private $XPathProduct = '//meta[@itemprop="name"]/@content | //span[@id="ajaxPrice" or @itemprop="price"]/@content | //div[@id="product_description"] | //img[@id="mainImage"]/@src';

    public $result = array();

    public function __construct() {
        parent::__construct();
    }
    
    public function setCurrentRows($param) {
        $this->currentRows = $param;
    }
    
    public function fireParser() {
        $fileName = CURRENT_DOMAIN . '/' . URLS_FILENAME;
        $linksProductFiltered = $this->getFilteredLinks($this->currentRows, $fileName);
        $linksProduct = $this->sliceProductLinks($linksProductFiltered, $fileName);
        $pagesProducts = $this->getProductPages($linksProduct);
        $this->rotateProductPages($pagesProducts);
    }
    
    private function rotateProductPages($pagesProducts) {
        foreach ($pagesProducts as $url => $array) {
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
        
        $placeholder = array(
            'content' => array('meta' => array('N/A')), 
            'div' => array('div' => array('N/A')),
            'src' => array('img' => array('N/A')),
            'content' => array('span' => array('0'))
        );
        
        if ($nodes->length && $statusCode == 200) {
            for ($i = 0; $i < $nodes->length; $i++) {
                $array[$nodes->item($i)->nodeName][$nodes->item($i)->parentNode->nodeName][] = ($nodes->item($i)->nodeValue ? trim(preg_replace('/[\n\t\r\s]+/', ' ', $nodes->item($i)->nodeValue)) : 'N/A');
            }
        }
        else {
            $array = $placeholder;
        }

        return array(
            'URL' => $url,
            'Product Name' => isset($array['content']['meta'][0]) ? $array['content']['meta'][0] : 'N/A',
            'Product Description' => isset($array['div']['div']) ? implode(' ', $array['div']['div']) : 'N/A',
            'Has Image' => isset($array['src']['img'][0]) ? 'Y' : 'N',
            'Price' => isset($array['content']['span'][0]) ? preg_replace('/[^0-9.,]/', '', $array['content']['span'][0]) : 'N/A',
            'Status Code' => $statusCode
        );
    }
}
