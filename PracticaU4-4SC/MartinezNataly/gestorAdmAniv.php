<?php 
   include_once('ps_login.php');
   
   class CAdmAniv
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
               case 1301: return $this->showMensaje("Registrar Aniversario", "Módulo para REGISTRAR ANIVERSARIO", "");
               case 1302: return $this->showMensaje("Modificar Aniversario", "Módulo para MODIFICAR ANIVERSARIO", "");
               case 1303: return $this->showMensaje("Eliminar Aniversario", "Módulo para ELIMINAR ANIVERSARIO", "");
               case 1304: return $this->showMensaje("Listar Aniversario", "Módulo para LISTAR ANIVERSARIO", "");
               default:   return $this->showMensaje("Error", "Fallo en la petición: ".$op, "");
           }
       }
   }
			
   $Aniv = new CAdmAniv();
   $html_out = $Aniv->ejecutar($_REQUEST['opcion']);
	
   $Login = new CLogin();
   $Login->setOutputBody($html_out);      
   $Login->ejecutar();
?>