<?php

/**
 * Parse page wayfair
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
    private $XPathProduct = '//h1[@class="PageTitle-header"] | //h3[contains(concat(" ",@class," "), " ProductPricing-amount ")] | //p[@itemprop="description"] | //p[@itemprop="description"]/following::p[1] | //p[@itemprop="description"]/following::ul[1]/li | //div[@class="QuickFacts"]/dl[dt and dd] | //img[@id="mainImage"]/@src';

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
            echo $array['html']; exit;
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
            'h1' => array('li' => array('N/A')), 
            'p' => array('div' => array('N/A')),
            'li' => array('ul' => array('N/A')),
            'dl' => array('div' => array('N/A')),
            'src' => array('img' => array('N/A')),
            'dd' => array('dl' => array('0'))
        );
        
        if ($nodes->length && $statusCode == 200) {
            for ($i = 0; $i < $nodes->length; $i++) {
                $array[$nodes->item($i)->nodeName][$nodes->item($i)->parentNode->nodeName][] = ($nodes->item($i)->nodeValue ? trim(preg_replace('/[\n\t\r\s]+/', ' ', $nodes->item($i)->nodeValue)) : 'N/A');
            }
        }
        else {
            $array = $placeholder;
        }
        
        var_dump($url);
        var_dump($array);
        exit;
        
        if (isset($array['p']['div'][0])) {
            $desc[] = implode(' ', $array['p']['div']);
        }
        
        if (isset($array['li']['ul'][0])) {
            $desc[] = implode(' ', $array['li']['ul']);
        }
        
        if (isset($array['dl']['div'][0])) {
            $desc[] = implode(' ', $array['dl']['div']);
        }
        
        return array(
            'URL' => $url,
            'Product Name' => isset($array['h1']['li'][0]) ? $array['h1']['li'][0] : 'N/A',
            'Product Description' => isset($desc[0]) ? implode(' ', $desc) : 'N/A',
            'Has Image' => isset($array['src']['img'][0]) ? 'Y' : 'N',
            'Price' => isset($array['dd']['dl'][0]) ? preg_replace('/[^0-9., -]/', '', $array['dd']['dl'][0]) : 'N/A',
            'Status Code' => $statusCode
        );
    }
}
