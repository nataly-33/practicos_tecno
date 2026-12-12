import java.net.*;
import java.io.*;

public class ClientePOP {

    static final String HOST = "mail.tecnoweb.org.bo";
    static final int PUERTO = 110;
    String USER="grupo05sc";
    String PASS="grup005grup005*";
    String COMMAND="";

    static protected String getMultiline(BufferedReader in) throws IOException{
        String lines = "";
        while (true){
            String line = in.readLine();
            if (line == null){
               // Server closed connection
               throw new IOException(" S : Server unawares closed the connection.");
            }
            if (line.equals(".")){
                // No more lines in the server response
                break;
            }
            if ((line.length() > 0) && (line.charAt(0) == '.')){
                // The line starts with a "." - strip it off.
                line = line.substring(1);
            }
            // Add read line to the list of lines
            lines=lines+"\n"+line;
        }       
        return lines;
    }

    public ClientePOP() {
        try {
            Socket skCliente = new Socket(HOST, PUERTO);
            BufferedReader entrada = new BufferedReader(new InputStreamReader(skCliente.getInputStream()));
            DataOutputStream salida = new DataOutputStream(skCliente.getOutputStream());

            System.out.println("C: Conectado a " + HOST + " en el puerto " + PUERTO);
            System.out.println("S : "+entrada.readLine());

            //USER
            COMMAND="USER "+USER+"\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            //PASS
            COMMAND="PASS "+PASS+"\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            //STAT
            COMMAND="STAT\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            //LIST
            COMMAND="LIST\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+getMultiline(entrada));
            //RETR 
            COMMAND="RETR 1\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+getMultiline(entrada));

            //DELE 
            COMMAND="DELE 1\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            //QUIT 
            COMMAND="QUIT\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            System.out.println("C: Desconectado de " + HOST + " en el puerto " + PUERTO);
            skCliente.close();
            salida.close();
            entrada.close();
        } catch (Exception e) {
            System.out.println("C: Error -> " + e.getMessage());
        }
    }

    public static void main(String[] args) {
        new ClientePOP();
    }
}