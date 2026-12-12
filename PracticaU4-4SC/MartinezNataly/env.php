<?php
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if ($errno === E_DEPRECATED || $errno === E_USER_DEPRECATED || $errno === E_NOTICE || $errno === E_WARNING) {
        return true;
    }
    return false;
});

error_reporting(0);
ini_set('display_errors', '0');

include_once('/usr/share/php/adodb/adodb.inc.php'); 
require_once('/usr/share/php/Smarty/Smarty.class.php');

$dbdriver = 'postgres';    
$dbserver = '127.0.0.1';
$dbuser = 'grupo05sc';
$dbpassword = 'grup005grup005*';
$dbname = 'db_grupo05sc'; 

$path = 'https://www.tecnoweb.org.bo/inf513/grupo05sc/PracticaU4-4SC/MartinezNataly';

function crearSmarty() {
    $smarty = new Smarty;
    $smarty->template_dir = __DIR__ . '/templates/';
    $smarty->compile_dir  = __DIR__ . '/templates_c/';
    $smarty->compile_check = true;
    $smarty->force_compile = true;
    $smarty->debugging = false;
    $smarty->muteExpectedErrors();
    return $smarty;
}
?>