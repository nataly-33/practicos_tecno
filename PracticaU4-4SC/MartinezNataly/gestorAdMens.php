<?php 
   include_once('ps_login.php');
   
   class CAdmMens
   {          
       function showMensaje($titulo, $msg, $hiper) {
           $smarty_msg = crearSmarty();
           $smarty_msg->assign("titlemessages", $titulo);
           $smarty_msg->assign("messages", $msg);
           $smarty_msg->assign("linkbacks", $hiper != "" ? $hiper : "gestorAdmPer.php?opcion=1104");
           return $smarty_msg->fetch('menu_msg.html');
       }   	
       
       function ejecutar($op) {   
           switch($op) {
               case 1201: return $this->showMensaje("Registrar Mensaje", "Módulo para REGISTRAR MENSAJES", "");
               case 1202: return $this->showMensaje("Modificar Mensaje", "Módulo para MODIFICAR MENSAJES", "");
               case 1203: return $this->showMensaje("Eliminar Mensaje", "Módulo para ELIMINAR MENSAJES", "");
               case 1204: return $this->showMensaje("Listar Mensajes", "Módulo para LISTAR MENSAJES", "");
               default:   return $this->showMensaje("Error", "Fallo en la petición: ".$op, "");
           }
       }
   }
			
   $Mess = new CAdmMens();
   $html_out = $Mess->ejecutar($_REQUEST['opcion']);
	
   $Login = new CLogin();
   $Login->setOutputBody($html_out);      
   $Login->ejecutar();
?>