<?php
    function createSlug($string) {
        return strtolower(preg_replace('/[^A-Za-z0-9-]+/', '-', trim($string)));
    }

    function cleanText($text) {
        $text = preg_replace("/[\r\n\t]+/", " ", $text);
        $text = preg_replace("/\s+/", " ", $text);
        $text = trim($text);

        return $text;
    }

    function cleanUrl($url) {
        if (!isset($url) || $url === null) return null;
        $url = trim($url);
        $url = filter_var($url, FILTER_SANITIZE_URL);

        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
 
        return null;
    }

    function cleanId($id) {
        $id = filter_var($id, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($id) || intval($id) <= 0) {
            return 0;
        }

        return intval($id);
    }


?>