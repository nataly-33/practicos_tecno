<?php 
  include('env.php');
  $user = isset($_GET['user']) ? trim($_GET['user']) : '';
  $password = isset($_GET['password']) ? trim($_GET['password']) : '';
  
  $db = ADONewConnection($dbdriver); 
  $db->debug = false; 
  $db->Connect($dbserver, $dbuser, $dbpassword, $dbname); 
  $rs = $db->Execute("SELECT * FROM permiso WHERE per_cod='$user' AND perm_pass='$password';"); 
  $perm = $rs ? $rs->GetArray() : array(); 
  $db->Close();
  
  if (count($perm) != 0) {          
      $db = ADONewConnection($dbdriver);
      $db->debug = false;
      $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);
      
      $rs = $db->Execute("SELECT * FROM persona WHERE per_cod='$user';");
      $datauser = $rs->GetArray();
      
      $rs = $db->Execute("SELECT * FROM grupo WHERE grup_cod='".$perm[0]['grup_cod']."';");
      $datagrup = $rs->GetArray();
      $db->Close();            
      
      session_start();
      $_SESSION['nivel'] = $datagrup[0]['grup_cod'];
      $_SESSION['ci'] = trim($datauser[0]['per_cod']);
      $_SESSION['usuario'] = trim($datauser[0]['per_nom']).' '.trim($datauser[0]['per_appm']); 
      header("Location: pc_menu.php");
      exit;
  } else {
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
      $smarty->assign("body", "<h1>No tiene Acceso al Sistema</h1>");
      $smarty->display('bienvenido.html'); 
  }     
?><?php 
  include('env.php');
  $user = isset($_GET['user']) ? trim($_GET['user']) : '';
  $password = isset($_GET['password']) ? trim($_GET['password']) : '';
  
  $db = ADONewConnection($dbdriver); 
  $db->debug = false; 
  $db->Connect($dbserver, $dbuser, $dbpassword, $dbname); 
  $rs = $db->Execute("SELECT * FROM permiso WHERE per_cod='$user' AND perm_pass='$password';"); 
  $perm = $rs ? $rs->GetArray() : array(); 
  $db->Close();
  
  if (count($perm) != 0) {          
      $db = ADONewConnection($dbdriver);
      $db->debug = false;
      $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);
      
      $rs = $db->Execute("SELECT * FROM persona WHERE per_cod='$user';");
      $datauser = $rs->GetArray();
      
      $rs = $db->Execute("SELECT * FROM grupo WHERE grup_cod='".$perm[0]['grup_cod']."';");
      $datagrup = $rs->GetArray();
      $db->Close();            
      
      session_start();
      $_SESSION['nivel'] = $datagrup[0]['grup_cod'];
      $_SESSION['ci'] = trim($datauser[0]['per_cod']);
      $_SESSION['usuario'] = trim($datauser[0]['per_nom']).' '.trim($datauser[0]['per_appm']); 
      header("Location: pc_menu.php");
      exit;
  } else {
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
      $smarty->assign("body", "<h1>No tiene Acceso al Sistema</h1>");
      $smarty->display('bienvenido.html'); 
  }     
?>