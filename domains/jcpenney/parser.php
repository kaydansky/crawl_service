<?php

/**
 * Parse page jcpenney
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
    private $XPathProduct = '//h1[@class="ProductTitle-productTitle"] | //div[@aria-label="productDeccription"]/section[@class="ProductDescription-productDescription"]/div/ul[@div="bulletedCopy"]/li | //img[@class="Image-imageClass"]/@src';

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
            $this->result[] = $this->getProductInfo($array['status'], $nodesProduct, $url, $array['html']);
        }
    }

    private function getProductInfo($statusCode, $nodes, $url, $html) {
        if (!is_object($nodes)) {
            $message = 'XPath error. Check the expression.';
            Log::appLog($message);
            die($message);
        }
        
        $split = explode('"price":', str_replace("\n", '', strip_tags($html)), 2);
        
        if (count($split) == 1) {
            $split = explode('priceCurrency', $html);
        }
        
        $price = explode(',', $split[1], 2);
        
        $placeholder = array(
            'h1' => array('div' => array('N/A')), 
            'li' => array('ul' => array('N/A')),
            'src' => array('img' => array('N/A'))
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
            'Product Name' => isset($array['h1']['div'][0]) ? $array['h1']['div'][0] : 'N/A',
            'Product Description' => isset($array['li']['ul'][0]) ? implode('. ', $array['li']['ul']) : 'N/A',
            'Has Image' => isset($array['src']['img'][0]) ? 'Y' : 'N',
            'Price' => isset($price[0]) ? $price[0] : 'N/A',
            'Status Code' => $statusCode
        );
    }
}
