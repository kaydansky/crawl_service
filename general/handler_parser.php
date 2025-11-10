<?php

/**
 * Trait Parser Handler
 * 
 * @author Alex Kaydansky <kaydansky@gmail.com>
 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */

trait HandlerParser {
    
    function getFilteredLinks($currentRows, $fileName) {
        $linksProductAll = file_exists($fileName) && filesize($fileName) ? file($fileName, FILE_IGNORE_NEW_LINES) : $this->startPath();
        $linksProductFiltered = array_diff($linksProductAll, $currentRows);
        
        if (!count($linksProductFiltered)) {
            $message = 'All URLs from source csv were already processed';
            Log::appLog($message);
            die($message);
        }
        
        return $linksProductFiltered;
    }
    
    function startPath() {
        die('The URLs source is empty');
    }
    
    function sliceProductLinks($linksProductFiltered, $fileName) {
        $linksProduct = array_slice($linksProductFiltered, 0, SLICE_PAGES);
        $newContent = array_diff($linksProductFiltered, $linksProduct);
        File::writeFile($fileName, implode("\n", $newContent));
        
        return $linksProduct;
    }
    
    function getProductPages($linksProduct) {
        if (USE_PROXY == 'Y') {
            $this->setProxyIp(PROXY_IP);
            $this->setProxyPort(PROXY_PORT);
            $this->setProxyUserPass(PROXY_USER_PASS);
        }
        
        try {
            return $this->curlMulti($linksProduct);
        }
        catch (Exception $ex) {
            Log::appLog($ex->getMessage());
            die($ex->getMessage() . ' on ' . ' HandlerParser::getProductPages');
        }
    }
    
    function parsePage($page, $XPathExpression) {
//        echo $page; exit;
        if (!$page) {
            $message = 'No page to parse on ' . ' HandlerParser::parsePage';
            Log::appLog($message);
            die($message);
        }
        
        try {
            $nodes = $this->htmlExtract(preg_replace('/[\n\t]+/', '', str_replace('&ndash;', '-', $page)), $XPathExpression);
        }
        catch (Exception $ex) {
            Log::appLog($ex->getMessage());
            die($ex->getMessage() . ' on ' . ' HandlerParser::parsePage');
        }
        
        return $nodes;
    }
}

