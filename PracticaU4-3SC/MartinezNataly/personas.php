<?php
include('env.php');
include_once('/usr/share/php/adodb/adodb-errorpear.inc.php');
include_once('/usr/share/php/adodb/tohtml.inc.php');
include_once('/usr/share/php/adodb/adodb.inc.php');
require_once('/usr/share/php/Smarty/Smarty.class.php');

session_start();

function crearSmarty() {
    $smarty = new Smarty;
    $smarty->setTemplateDir(__DIR__ . '/templates/');
    $smarty->setCompileDir(__DIR__ . '/templates_c/');
    $smarty->compile_check = true;
    $smarty->force_compile = true; 
    $smarty->debugging = false;
    return $smarty;
}

function obtenerMenu($nivel) {
    if ($nivel == 2) {
        return array(
            array('name'=>'Personas','url'=>'/personas.php'),
            array('name'=>'Mensajes','url'=>'/mensajes.php'),
            array('name'=>'Aniversarios','url'=>'/aniversarios.php'),
            array('name'=>'Salir','url'=>'/ps_logout.php')
        );
    } else {
        return array(
            array('name'=>'Personas','url'=>'/personas.php'),
            array('name'=>'Mensajes','url'=>'/mensajes.php'),
            array('name'=>'Salir','url'=>'/ps_logout.php')
        );
    }
}

$opcion = isset($_REQUEST['opcion']) ? $_REQUEST['opcion'] : 0;

switch($opcion)
{
    case 1: {
        if ($_SESSION['nivel'] == 2) {
            $smarty = crearSmarty();
            $smarty->assign("titulo", "Agenda Personal (tres capas)");
            $smarty->assign("menu", obtenerMenu($_SESSION['nivel']));
            $smarty->assign("path", $path);
            $smarty->assign("user", $_SESSION['usuario']);
            $smarty->assign("ps", "personas.php");
            $smarty->display('personas-nuevo.html');
        }
    } break;

    case 10: {
        $cod = trim($_REQUEST['cod']);
        $nom = trim($_REQUEST['nom']);
        $appm = trim($_REQUEST['appm']);
        $prof = trim($_REQUEST['prof']);
        $tel = trim($_REQUEST['tel']);
        $cel = trim($_REQUEST['cel']);
        $email = trim($_REQUEST['email']);
        $dir = trim($_REQUEST['dir']);
        $fnac = trim($_REQUEST['fnac']);
        $lnac = trim($_REQUEST['lnac']);
        $pass = trim($_REQUEST['pass']);

        $db = ADONewConnection($dbdriver);
        $db->debug = false;
        $sqlper = "INSERT INTO persona VALUES ('$cod', '$nom', '$appm', '$prof', '$tel', '$cel', '$email', '$dir', '$fnac', '$lnac', 'default.jpg', true, now(), now());";
        $sqlperm = "INSERT INTO permiso VALUES ('$cod', 1, '$pass', '".date("Y-m-d")."', '".date("Y-m-d",strtotime(date("Y-m-d")."+ 365 days"))."', true, now(), now());";
        
        $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);
        $rs = $db->Execute($sqlper.' '.$sqlperm);
        $content = "<h1>La Operación se realizó con Éxito.</h1><p><a href='personas.php'>Volver a Personas</a></p>";
        $db->Close();

        if (!$rs) {
            $content = "<h1>No se pudo realizar la Operación.</h1>";
        }

        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (tres capas)");
        $smarty->assign("menu", obtenerMenu($_SESSION['nivel']));
        $smarty->assign("path", $path);
        $smarty->assign("user", $_SESSION['usuario']);
        $smarty->assign("body", $content);
        $smarty->display('bienvenido.html');
    } break;

    case 2: {
        $per_cod = trim($_REQUEST['per_cod']);
        $db = ADONewConnection($dbdriver);
        $db->debug = false;
        $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);
        $rs = $db->Execute("SELECT * FROM persona WHERE per_cod='$per_cod';");
        $datos = $rs->GetArray();
        $db->Close();

        $amigo = $datos[0];
        $foto = trim($amigo['per_foto']) != '' ? trim($amigo['per_foto']) : 'default.jpg';
        $content = "<h2>Datos del Contacto</h2>
                    <img src='fotos/$foto' width='120'><br><br>
                    <b>C.I.:</b> ".trim($amigo['per_cod'])."<br>
                    <b>Nombre:</b> ".trim($amigo['per_nom'])." ".trim($amigo['per_appm'])."<br>
                    <b>Profesión:</b> ".trim($amigo['per_prof'])."<br>
                    <b>Teléfono:</b> ".trim($amigo['per_telf'])."<br>
                    <b>Celular:</b> ".trim($amigo['per_cel'])."<br>
                    <b>Email:</b> ".trim($amigo['per_email'])."<br>
                    <b>Dirección:</b> ".trim($amigo['per_dir'])."<br><br>
                    <a href='personas.php'>Volver al listado</a>";

        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (tres capas)");
        $smarty->assign("menu", obtenerMenu($_SESSION['nivel']));
        $smarty->assign("path", $path);
        $smarty->assign("user", $_SESSION['usuario']);
        $smarty->assign("body", $content);
        $smarty->display('bienvenido.html');
    } break;

    case 3: {
        $per_cod = trim($_REQUEST['per_cod']);
        
        $db = ADONewConnection($dbdriver);
        $db->debug = false;
        $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);
        $result = $db->Execute("SELECT * FROM persona WHERE per_cod='$per_cod';");
        $datos = $result->GetArray();
        $db->Close();

        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (tres capas)");
        $smarty->assign("titulo2", "Modificar Datos de Amigo");
        $smarty->assign("menu", obtenerMenu($_SESSION['nivel']));
        $smarty->assign("path", $path);
        $smarty->assign("user", $_SESSION['usuario']);
        $smarty->assign("ps", "personas.php");
        $smarty->assign("amigo", $datos[0]);
        $smarty->display('personas-modificar.html');
    } break;

    case 30: {
        $cod = trim($_POST['cod']);
        $nom = trim($_POST['nom']);
        $appm = trim($_POST['appm']);
        $tel = trim($_POST['tel']);
        $cel = trim($_POST['cel']);
        $email = trim($_POST['email']);
        $nombreFoto = trim($_POST['foto_actual']) != '' ? trim($_POST['foto_actual']) : 'default.jpg';
        $errorFoto = false;
        $msgFoto = "";

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $archivoTmp = $_FILES['foto']['tmp_name'];
            $tipoArchivo = $_FILES['foto']['type'];
            $tamanoArchivo = $_FILES['foto']['size'];

            $formatosPermitidos = array('image/jpeg', 'image/jpg', 'image/png', 'image/webp');
            
            if (in_array($tipoArchivo, $formatosPermitidos) && $tamanoArchivo <= 5000000) {
                $extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                $nombreFoto = "foto_" . $cod . "_" . time() . "." . $extension;
                $rutaDestino = __DIR__ . "/fotos/" . $nombreFoto;

                if (!move_uploaded_file($archivoTmp, $rutaDestino)) {
                    $errorFoto = true;
                    $msgFoto = "No se pudo guardar la foto en el directorio destino.";
                }
            } else {
                $errorFoto = true;
                $msgFoto = "Formato inválido. Solo se aceptan fotos JPG, PNG o WEBP.";
            }
        }

        if ($errorFoto) {
            $content = "<h1>Error al Modificar</h1><h4>$msgFoto</h4><p><a href='personas.php'>Volver</a></p>";
        } else {
            $db = ADONewConnection($dbdriver);
            $db->debug = false;
            $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);
            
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

            if ($rs) {
                $content = "<h1>Datos actualizados con éxito.</h1><p><a href='personas.php'>Ver Listado de Contactos</a></p>";
            } else {
                $content = "<h1>Error al actualizar en la Base de Datos.</h1>";
            }
        }

        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (tres capas)");
        $smarty->assign("menu", obtenerMenu($_SESSION['nivel']));
        $smarty->assign("path", $path);
        $smarty->assign("user", $_SESSION['usuario']);
        $smarty->assign("body", $content);
        $smarty->display('bienvenido.html');
    } break;

    case 4: {
        echo "Eliminar - Cod: ".$_REQUEST['per_cod'];
    } break;

    default: {
        $db = ADONewConnection($dbdriver);
        $db->debug = false;
        $db->Connect($dbserver, $dbuser, $dbpassword, $dbname);

        if ($_SESSION['nivel'] == 2) {
            $result = $db->Execute("SELECT * FROM persona ORDER BY per_appm ASC;");
            $titulo2 = "Listado General de Contactos y Amigos";
        } else {
            $result = $db->Execute("SELECT * FROM persona WHERE per_cod='".$_SESSION['ci']."';");
            $titulo2 = "Listado de Contactos..";
        }
        
        $amigos = $result->GetArray();
        $db->Close();

        $smarty = crearSmarty();
        $smarty->assign("titulo", "Agenda Personal (tres capas)");
        $smarty->assign("menu", obtenerMenu($_SESSION['nivel']));
        $smarty->assign("path", $path);
        $smarty->assign("user", $_SESSION['usuario']);
        $smarty->assign("titulo2", $titulo2);
        $smarty->assign("amigos", $amigos);
        $smarty->display('personas-listar.html');
    }
}
?>