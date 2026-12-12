<?php  
   include('env.php');
   require_once('/usr/share/php/Smarty/Smarty.class.php');
   
   $smarty = new Smarty; 
   $smarty->compile_check = true;
   $smarty->debugging = false;
   $smarty->assign("titulo","Agenda Personal (tres capas)");  
   
   $menu = array(
       array('name'=>'Ingreso','url'=>'/pc_login.php')
   );
   $smarty->assign("menu", $menu);
   $smarty->assign("path", $path);
   $smarty->assign("body", "<h1>Agenda Personal<br>INF513-SC</h1>");
   $smarty->display('bienvenido.html');
?>