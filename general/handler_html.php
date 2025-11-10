<?php

/**
 * Trait Html Nodes Extractor
 * 
 * o DOMXPath parser 
 * o Capture data from HTML page with XPath expression
 * 
 * @author Alex Kaydansky <kaydansky@gmail.com>
 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */

trait Html {
    
    function htmlExtract($html, $expression) {
        if (!$html) {
            throw new Exception('No HTML string supplied on Html::htmlExtract()');
        }
        
        $dom = new domDocument;
        libxml_use_internal_errors(true);
        $dom->substituteEntities = false;
        $dom->preserveWhiteSpace = false;
        $dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        
        return $xpath->evaluate($expression);
    }
}
