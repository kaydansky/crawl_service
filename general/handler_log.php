<?php

/**
 * Class Log
 * 
 * o Log exceptions
 * 
 * @author Alex Kaydansky <kaydansky@gmail.com>

 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */
class Log {

    static function appLog($message) {
        $f = fopen(DIR_LOG . '/log_app.txt', 'a');
        fwrite($f, date('M d, Y H:i:s', time()) . ': ' . $message . "\r\n");
        fclose($f);
    }
}
