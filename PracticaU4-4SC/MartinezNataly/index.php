<?php
require_once(__DIR__ . '/env.php');

$smarty = crearSmarty();
$smarty->assign("titulo", "Agenda Personal (Menu Dinamico)");

$menu = array();
$link = 'ps_login.php?opcion=000';
$subMenu = array();
$subMenu[0] = array('name' => 'Ingresar', 'param' => 'opcion=000', 'link' => $link);
$menu[0] = array('name' => 'Sistema', 'file' => 'ps_login.php', 'subMenu' => $subMenu);

$smarty->assign("menu", $menu);
$smarty->assign("path", $path);
$smarty->assign("foto", "default.jpg");
$smarty->assign("user", "");
$smarty->assign("email", "");

$body = "<div class='center-align' style='margin-top: 40px;'>
            <h4 style='font-size: 2rem; font-weight: 500; margin-bottom: 5px;'>Agenda Personal</h4>
            <span style='font-size: 1.2rem; color: #777;'>INF513-SC</span>
         </div>";

$smarty->assign("body", $body);
$smarty->assign("message", "Bienvenido a la Agenda Personal INF513-SC | Nataly Martinez");
$smarty->display('bienvenido.html');
?>