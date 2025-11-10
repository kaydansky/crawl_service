<?php

/**
 * Domain Configuraton
 * 
 * o Setup domain name
 * o Setup Start path
 * o Setup # of product pages
 * 
 * @author Alex Kaydansky <kaydansky@gmail.com>
 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */

define('NUM_PRODUCT_PAGES', 10);

define('SLICE_PAGES', 30);

define('DOMAIN_NAME', 'https://www.athome.com');

define('START_PATH', 'https://www.athome.com/furniture/?sz=' . NUM_PRODUCT_PAGES);

define('USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/59.0.3071.115 Safari/537.36');
