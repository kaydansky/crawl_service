<?php

/**
 * Class File Handler
 * 
 * o Write into file
 * o Create file handler instance
 * o Delete file
 * 
 * @author Alex Kaydansky <kaydansky@gmail.com>

 * @package Crawl Service for eCommerce Product Pages
 * @version 1.0
 * @since 09/17/2017
 */

class File {
    
    static function writeFile($filePath, $content, $mode = 'w') {
        $f = fopen($filePath, $mode);
        fwrite($f, $content);
        fclose($f);
    }
    
    static function fileHandler($dir, $file, $mode = 'a') {
        
        if (!is_dir($dir)) {
            mkdir($dir);
        }
       
        return fopen($dir . '/' . $file, $mode);
    }
    
    static function uploadedFile($fileData) {
        if ($_FILES['UrlsFile']['error'] != 0) {
            die('Upload file error: ' . $_FILES['UrlsFile']['error']);
        }
        
        $arrFileSource = array_unique(file($fileData['tmp_name'], FILE_IGNORE_NEW_LINES));
        
        if (!is_array($arrFileSource)) {
            $message = 'Wrong file format uploaded';
            Log::appLog($message);
            die($message);
        }
        
        // array_shift($arrFileSource);
        
        if (!count($arrFileSource)) {
            $message = 'Empty file uploaded';
            Log::appLog($message);
            die($message);
        }

        // foreach ($arrFileSource as $row) {
        //     $arrRow = explode(',', $row);
        //     $sourceUrls[] = $arrRow[3];
        // }
        
        $sourceUrls = $arrFileSource;
        $arrUrl = parse_url($sourceUrls[0]);
        $dirDomains = array_diff(scandir(DIR_DOMAINS), array('..', '.'));
        
        foreach ($dirDomains as $domain) {
            if (strpos($arrUrl['host'], $domain) !== false) {
                self::writeFile(DIR_DOMAINS . '/' . $domain . '/' . URLS_FILENAME, implode("\n", array_unique($sourceUrls)));
                self::writeFile('upload/current_domain.txt', $domain . "\n" . count($sourceUrls));
                return;
            }
        }
        
        die('Domain ' . $arrUrl['host'] . ' is not supported');
    }
    
    /**
     * Move uploaded source file to server directory
     * 
     * @access public
     * @param array $fileData User uploaded file
     * @return string File path
     * @throws Exception
     */
    static function moveFile($fileData, $path) {
        if (!is_uploaded_file($fileData['tmp_name'])) {
            throw new Exception('File ' . $fileData['tmp_name'] . ' has not been uploaded.');
        }
        
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
        else {
            chmod($path, 0777);
        }

        $uploadfile = $path . '/' . str_replace(' ', '', basename($fileData['name']));

        if (move_uploaded_file($fileData['tmp_name'], $uploadfile)) {
            
            return $uploadfile;
        }
        else {
            chmod($path, 0755);
            throw new Exception('File has not been recorded.');
        }
        
        return false;
    }
    
    /**
     * Delete file from server
     * 
     * @access public
     * @param string $file
     * @return void
     * @throws Exception
     */
    static function deleteFile($file) {
        @unlink($file);
    }
}