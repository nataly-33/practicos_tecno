<?php
require_once(__DIR__ . '/env.php');    

class CLogin
{          
    var $db;         
    var $f_ini, $f_fin, $f_hoy;
    var $output_body = "";       
    
    function setOutputBody($body) {
        $this->output_body = $body;
    }
      
    function showMensaje($titulo, $msg, $hiper) {        
        $smarty = crearSmarty();
        $smarty->assign("titulo", $titulo);
        $menu = array();
        $link = 'ps_login.php?opcion=000';
        $subMenu = array(array('name' => 'Ingresar', 'param' => 'opcion=000', 'link' => $link));
        $menu[0] = array('name' => 'Sistema', 'file' => 'ps_login.php', 'subMenu' => $subMenu);
        
        $smarty->assign("menu", $menu);
        $smarty->assign("path", $GLOBALS['path']);
        $smarty->assign("foto", "default.jpg");
        $smarty->assign("user", "");
        $smarty->assign("email", "");
        $smarty->assign("titlemessages", $titulo);
        $smarty->assign("messages", $msg);
        $smarty->assign("linkback", $hiper != "" ? $hiper : "index.php");
        $smarty->assign("message", "Agenda Personal INF513-SC");
        $smarty->display('mensaje.html');
    }         

    function verificarUser($usuario, $contrasena) {     
        $db = ADONewConnection($GLOBALS['dbdriver']);
        $db->debug = false;
        $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
        $sql = "SELECT * FROM permiso WHERE per_cod='$usuario' AND perm_pass='$contrasena'";
        $rs = $db->Execute($sql);
        $perm = $rs ? $rs->GetRows() : array();
        $db->Close();
        
        if (count($perm) >= 1) {   
            $this->f_ini = $perm[0]['perm_fini'];
            $this->f_fin = $perm[0]['perm_ffin'];
            switch ($perm[0]['grup_cod']) {
                case 1: return 1;
                case 2: return 2;
                default: return -999;
            }       
        } else {
            return -1;
        }
    }         

    function generarOpciones($usuario, $contrasena) {                
        $tipo = $this->verificarUser($usuario, $contrasena);             
        switch($tipo) {                                           
            case -1: {
                $msg = "<div class='center-align'>";
                $msg .= "SUS DATOS SON INCORRECTOS.<br>Verifique su información.<br>"; 
                $msg .= "Usuario: $usuario";
                $msg .= "</div>";
                $titulo = "Error al Ingresar a la Agenda Personal";
                $this->showMensaje($titulo, $msg, "ps_login.php?opcion=000");
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_destroy();
                }
                exit;
            } break;
            default: {
                $this->MostrarMenu($usuario, $contrasena);
            }
        }            
    }

    function MostrarMenu($usuario, $contrasena) {
        $db = ADONewConnection($GLOBALS['dbdriver']);
        $db->debug = false;
        $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
        
        $sql = "SELECT p.grup_cod, g.grup_name FROM permiso AS p, grupo AS g WHERE per_cod='$usuario' AND perm_pass='$contrasena' AND p.grup_cod=g.grup_cod;";
        $rs = $db->Execute($sql);
        $grup = $rs ? $rs->GetRows() : array();
        $codGrupo = trim($grup[0]['grup_cod']);
        $nomGrupo = trim($grup[0]['grup_name']);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['nivel'] = $codGrupo;
        $_SESSION['ci'] = trim($usuario);
           
        $sql = "SELECT per_nom, per_appm, per_email, per_foto FROM persona WHERE per_cod='$usuario';";              
        $rs = $db->Execute($sql);
        $per = $rs ? $rs->GetRows() : array();
        $nomUser = trim($per[0]['per_appm']).' '.trim($per[0]['per_nom']);              
        $emailUser = trim($per[0]['per_email']);
        $fotoUser = (trim($per[0]['per_foto']) != '' && trim($per[0]['per_foto']) != 'default.png') ? trim($per[0]['per_foto']) : 'default.jpg';
           
        $sql = "SELECT mg.mod_cod, mod_name, mod_file FROM mod_grup AS mg, modulo AS m WHERE mg.grup_cod='$codGrupo' AND mg.mod_cod=m.mod_cod ORDER BY mg.mod_cod;";               
        $rs = $db->Execute($sql);          
        $mod = $rs ? $rs->GetRows() : array();
             
        $menu = array();
        for ($i = 0; $i < count($mod); $i++) {                 
            $codMod = $mod[$i]['mod_cod'];
            $sql = "SELECT acc_name, acc_param FROM accion AS a WHERE a.mod_cod='$codMod' ORDER BY acc_cod;";
            $rs = $db->Execute($sql);          
            $acc = $rs ? $rs->GetRows() : array();                  
               
            $subMenu = array();
            for ($j = 0; $j < count($acc); $j++) {   
                $link = trim($mod[$i]['mod_file']).'?'.trim($acc[$j]['acc_param']);
                $subMenu[$j] = array(
                    'name' => trim($acc[$j]['acc_name']),
                    'param' => trim($acc[$j]['acc_param']),
                    'link' => $link
                );
            }
            $menu[$i] = array(
                'name' => trim($mod[$i]['mod_name']),
                'file' => trim($mod[$i]['mod_file']),
                'subMenu' => $subMenu
            );   
        }
        $db->Close();
           
        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (Menu Dinamico)");
        $smarty->assign("foto", $fotoUser);
        $smarty->assign("menu", $menu);
        $smarty->assign("path", $GLOBALS['path']);              
        $smarty->assign("user", $nomUser." (".$nomGrupo.")");
        $smarty->assign("email", $emailUser);
        $smarty->assign("body", $this->output_body);
        $smarty->assign("message", "Bienvenido a la Agenda Personal INF513-SC");
        $smarty->display('pc_menu.html');
    }

    function Salir() {
        $msg = "<div class='center-align'><h5>AGRADECEMOS SU VISITA</h5></div>";
        $titulo = "Agenda Personal a su servicio";
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
        $this->showMensaje($titulo, $msg, "index.php");
    }

    function login() {   
        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (Menu Dinamico)");
        $menu = array();
        $link = 'ps_login.php?opcion=000';
        $subMenu = array(array('name' => 'Ingresar', 'param' => 'opcion=000', 'link' => $link));
        $menu[0] = array('name' => 'Sistema', 'file' => 'ps_login.php', 'subMenu' => $subMenu);
         
        $smarty->assign("menu", $menu);
        $smarty->assign("path", $GLOBALS['path']);
        $smarty->assign("foto", "default.jpg");
        $smarty->assign("user", "");
        $smarty->assign("email", "");
        $smarty->assign("ps", "ps_login.php");
        $smarty->assign("body", "<div class='center-align'><h4>Agenda Personal</h4></div>");
        $smarty->assign("message", "Bienvenido a la Agenda Personal INF513-SC");
        $smarty->display('pc_login.html');            
    }

    function ejecutar() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $op = isset($_REQUEST['opcion']) ? $_REQUEST['opcion'] : '';

        if ($op == '999') {                
            $this->Salir();
        } elseif ($op == '000') {               
            $this->login();
        } elseif (!isset($_SESSION['usuario'])) {                     
            $_SESSION['usuario'] = isset($_REQUEST['user']) ? trim($_REQUEST['user']) : '';
            $_SESSION['contrasena'] = isset($_REQUEST['pass']) ? trim($_REQUEST['pass']) : '';
            $html_out = "<div class='center-align'><h4>Bienvenido al Sistema</h4></div>";
            $this->setOutputBody($html_out);   
            $this->generarOpciones($_SESSION['usuario'], $_SESSION['contrasena']);                
        } else {
            if ($this->output_body != "") {
                $this->generarOpciones($_SESSION['usuario'], $_SESSION['contrasena']);
            } else {
                $this->setOutputBody("<div class='center-align'><h4>Panel Principal</h4></div>");
                $this->generarOpciones($_SESSION['usuario'], $_SESSION['contrasena']);
            }
        }
    }
}

if (basename($_SERVER['PHP_SELF']) == 'ps_login.php') {
    $Login = new CLogin();
    $Login->ejecutar();
}
?>