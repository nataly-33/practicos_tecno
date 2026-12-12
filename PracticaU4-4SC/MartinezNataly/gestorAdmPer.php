<?php 
require_once(__DIR__ . '/ps_login.php');

class CAdmPer
{          
    function showMensaje($titulo, $msg, $hiper) {
        $smarty_msg = crearSmarty();
        $smarty_msg->assign("titlemessages", $titulo);			
        $smarty_msg->assign("messages", $msg);
        $smarty_msg->assign("linkbacks", $hiper != "" ? $hiper : "gestorAdmPer.php?opcion=1104");
        return $smarty_msg->fetch('menu_msg.html');
    }   	
    
    function ejecutar($op) {   
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        switch($op) 
        {
            case 1101: {   
                $smarty = crearSmarty();
                $smarty->assign("titulo", "Registrar Amigo");
                $smarty->assign("ps", "gestorAdmPer.php");
                $smarty->assign("opcion", "11011");
                return $smarty->fetch('pc_per-new.html');   			          
            } break;

            case 11011: {
                $cod = trim($_REQUEST['cod']);
                $nom = trim($_REQUEST['nom']);
                $appm = trim($_REQUEST['appm']);
                $prof = trim($_REQUEST['prof']);
                $tel = trim($_REQUEST['telf']);
                $cel = trim($_REQUEST['cel']);
                $email = trim($_REQUEST['email']);
                $dir = trim($_REQUEST['dir']);
                $fnac = trim($_REQUEST['fnac']);
                $lnac = trim($_REQUEST['lnac']);
                $pass = trim($_REQUEST['pass']);
         			    
                $db = ADONewConnection($GLOBALS['dbdriver']);
                $db->debug = false;
                $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
                
                $sqlper = "INSERT INTO persona VALUES ('$cod', '$nom', '$appm', '$prof', '$tel', '$cel', '$email', '$dir', '$fnac', '$lnac', 'default.jpg', true, now(), now());";
                $sqlperm = "INSERT INTO permiso VALUES ('$cod', 1, '$pass', '".date("Y-m-d")."', '".date("Y-m-d",strtotime(date("Y-m-d")."+ 365 days"))."', true, now(), now());";
                
                $rs = $db->Execute($sqlper.' '.$sqlperm);
                $db->Close();
 		               	   
                $usuario = $nom." ".$appm;
                if ($rs === false) {
                    return $this->showMensaje("Registrar Amigo", "Ocurrió un error al registrar a: ".$usuario, "gestorAdmPer.php?opcion=1104");
                } else {
                    return $this->showMensaje("Registrar Amigo", "Se registró exitosamente a: <b>".$usuario."</b>", "gestorAdmPer.php?opcion=1104");
                }		               	   
            } break;

            case 1102: { 
                if (!isset($_REQUEST['per_cod'])) {
                    return $this->ejecutar(1104);
                }

                $per_cod = trim($_REQUEST['per_cod']);
                $db = ADONewConnection($GLOBALS['dbdriver']);
                $db->debug = false;
                $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
                $rs = $db->Execute("SELECT * FROM persona WHERE per_cod='$per_cod';");
                $datos = $rs ? $rs->GetArray() : array();
                $db->Close();

                $smarty = crearSmarty();
                $smarty->assign("titulo", "Modificar Datos de Amigo");
                $smarty->assign("ps", "gestorAdmPer.php");
                $smarty->assign("opcion", "11021");
                $smarty->assign("amigo", $datos[0]);
                return $smarty->fetch('pc_per-modificar.html');
            } break;

            case 11021: {
                $cod = trim($_POST['cod']);
                $nom = trim($_POST['nom']);
                $appm = trim($_POST['appm']);
                $tel = trim($_POST['telf']);
                $cel = trim($_POST['cel']);
                $email = trim($_POST['email']);
                $nombreFoto = trim($_POST['foto_actual']) != '' ? trim($_POST['foto_actual']) : 'default.jpg';

                if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
                    $archivoTmp = $_FILES['foto']['tmp_name'];
                    $tipoArchivo = $_FILES['foto']['type'];
                    $tamanoArchivo = $_FILES['foto']['size'];

                    $formatosPermitidos = array('image/jpeg', 'image/jpg', 'image/png', 'image/webp');
                    if (in_array($tipoArchivo, $formatosPermitidos) && $tamanoArchivo <= 5000000) {
                        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                        $nombreFoto = "foto_" . $cod . "_" . time() . "." . $ext;
                        $rutaDestino = __DIR__ . "/fotos/" . $nombreFoto;

                        if (!move_uploaded_file($archivoTmp, $rutaDestino)) {
                            return $this->showMensaje("Error de Archivo", "No se pudo guardar la fotografía en fotos/. Verifique permisos 777.", "gestorAdmPer.php?opcion=1104");
                        }
                    } else {
                        return $this->showMensaje("Archivo Inválido", "Solo se permiten fotos JPG, PNG o WEBP menores a 5 MB.", "gestorAdmPer.php?opcion=1102&per_cod=$cod");
                    }
                }

                $db = ADONewConnection($GLOBALS['dbdriver']);
                $db->debug = false;
                $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
                
                $sqlUpdate = "UPDATE persona SET 
                                per_nom='$nom', 
                                per_appm='$appm', 
                                per_telf='$tel', 
                                per_cel='$cel', 
                                per_email='$email', 
                                per_foto='$nombreFoto', 
                                per_update=now() 
                              WHERE per_cod='$cod';";
                
                $rs = $db->Execute($sqlUpdate);
                $db->Close();

                if ($rs === false) {
                    return $this->showMensaje("Modificar Amigo", "Error al actualizar los datos de $nom $appm.", "gestorAdmPer.php?opcion=1104");
                } else {
                    return $this->showMensaje("Modificar Amigo", "Datos actualizados exitosamente para: <b>$nom $appm</b>", "gestorAdmPer.php?opcion=1104");
                }
            } break;

            case 1103: {
                if (!isset($_REQUEST['per_cod'])) {
                    return $this->ejecutar(1104);
                }
                $per_cod = trim($_REQUEST['per_cod']);
                $db = ADONewConnection($GLOBALS['dbdriver']);
                $db->debug = false;
                $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
                $db->Execute("DELETE FROM permiso WHERE per_cod='$per_cod';");
                $rs = $db->Execute("DELETE FROM persona WHERE per_cod='$per_cod';");
                $db->Close();

                if ($rs) {
                    return $this->showMensaje("Eliminar Usuario", "El contacto con C.I. $per_cod fue eliminado.", "gestorAdmPer.php?opcion=1104");
                } else {
                    return $this->showMensaje("Eliminar Usuario", "No se pudo eliminar el registro.", "gestorAdmPer.php?opcion=1104");
                }
            } break;       	  

            case 1104: {
                $db = ADONewConnection($GLOBALS['dbdriver']);
                $db->debug = false;
                $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
                
                if (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2) {
                    $sql = "SELECT * FROM persona ORDER BY per_appm ASC;";
                } else {
                    $ci = isset($_SESSION['ci']) ? $_SESSION['ci'] : $_SESSION['usuario'];
                    $sql = "SELECT * FROM persona WHERE per_cod='$ci';";
                }
                
                $rs = $db->Execute($sql);
                $amigos = $rs ? $rs->GetArray() : array();
                $db->Close();
     		            
                if ($rs === false) {
                    return $this->showMensaje("Listar Amigos", "Ocurrió un error al listar los contactos.", "index.php");
                } else {
                    $smarty = crearSmarty();
                    $smarty->assign("titulo", "Listado de Contactos y Amigos");
                    $smarty->assign("amigos", $amigos);
                    $smarty->assign("gestor", "gestorAdmPer.php");
                    $smarty->assign("nuevo", "1101");
                    $smarty->assign("modificar", "1102");
                    $smarty->assign("eliminar", "1103");
                    $smarty->assign("mostrar", "1105");        		                
                    return $smarty->fetch('pc_per-listar.html');     		         
                }
            } break;

            case 1105: {
                $per_cod = trim($_REQUEST['per_cod']);
                $db = ADONewConnection($GLOBALS['dbdriver']);
                $db->debug = false;
                $db->Connect($GLOBALS['dbserver'], $GLOBALS['dbuser'], $GLOBALS['dbpassword'], $GLOBALS['dbname']);
                $rs = $db->Execute("SELECT * FROM persona WHERE per_cod='$per_cod';");
                $datos = $rs ? $rs->GetArray() : array();
                $db->Close();

                $a = $datos[0];
                $foto = (trim($a['per_foto']) != '' && trim($a['per_foto']) != 'default.png') ? trim($a['per_foto']) : 'default.jpg';
                $detalle = "<img src='fotos/$foto' width='110' style='border-radius:50%; object-fit:cover; margin-bottom:10px;'><br>
                            <b>C.I.:</b> ".trim($a['per_cod'])."<br>
                            <b>Nombre:</b> ".trim($a['per_nom'])." ".trim($a['per_appm'])."<br>
                            <b>Profesión:</b> ".trim($a['per_prof'])."<br>
                            <b>Teléfono:</b> ".trim($a['per_telf'])." | <b>Celular:</b> ".trim($a['per_cel'])."<br>
                            <b>Correo:</b> ".trim($a['per_email'])."<br>
                            <b>Dirección:</b> ".trim($a['per_dir']);
                return $this->showMensaje("Detalle del Contacto", $detalle, "gestorAdmPer.php?opcion=1104");
            } break;
 			
            default: {
                return $this->showMensaje("Petición Inválida", "Opción no reconocida: ".$op, "gestorAdmPer.php?opcion=1104");
            }                       
        }
    }
}
		
$User = new CAdmPer();
$op = isset($_REQUEST['opcion']) ? $_REQUEST['opcion'] : 1104;
$html_out = $User->ejecutar($op);

$Login = new CLogin();
$Login->setOutputBody($html_out);      
$Login->ejecutar();
?>