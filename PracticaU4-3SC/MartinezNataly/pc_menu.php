<?php 
include('env.php');
require_once('/usr/share/php/Smarty/Smarty.class.php');
session_start();

if ($_SESSION['nivel'] == 2) { // Es el Propietario
   $smarty = new Smarty;  
   $smarty->compile_check = true;
   $smarty->debugging = false;
   $smarty->assign("titulo","Agenda Personal (tres capas)");
   $menu = array(
       array('name'=>'Personas','url'=>'/personas.php'),
       array('name'=>'Mensajes','url'=>'/mensajes.php'),
       array('name'=>'Aniversarios','url'=>'/aniversarios.php'),
       array('name'=>'Salir','url'=>'/ps_logout.php')
   );
   $smarty->assign("menu", $menu);
   $smarty->assign("path", $path);
   $smarty->assign("user", $_SESSION['usuario']);
   $smarty->assign("body", "<h1>Bienvenido Propietario</h1>");
   $smarty->display("pc_menu.html");
} else if ($_SESSION['nivel'] == 1) { // Es el Amigo
   $smarty = new Smarty;
   $smarty->compile_check = true;
   $smarty->debugging = false;
   $smarty->assign("titulo","Agenda Personal (tres capas)");
   $menu = array( 
       array('name'=>'Personas','url'=>'/personas.php'),
       array('name'=>'Mensajes','url'=>'/mensajes.php'),
       array('name'=>'Salir','url'=>'/ps_logout.php')
   );    
   $smarty->assign("menu", $menu);
   $smarty->assign("path", $path);
   $smarty->assign("user", $_SESSION['usuario']);
   $smarty->assign("body", "<h1>Bienvenido Amigo</h1>");
   $smarty->display("pc_menu.html");
}
?>