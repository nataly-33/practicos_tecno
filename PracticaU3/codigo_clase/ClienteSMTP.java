import java.net.*;
import java.io.*;

public class ClienteSMTP{
    static final String HOST = "mail.tecnoweb.org.bo";
    static final int PUERTO = 25;
    String EMISOR="nataly.vane.mm@gmail.com";
    String RECEPTOR="grupo05sc@tecnoweb.org.bo";
    String COMMAND="";

    static protected String getMultiline(BufferedReader in) throws IOException {
        String lines="";
        while (true) {
            String line = in.readLine();
            if (line == null) {
                throw new IOException("S : Server unawares closed the connection.");
            }
            if (line.charAt(3)==' ') {
                lines=lines.isEmpty()?line : lines+"\n"+line;
                break;
            }
            lines=lines+"\n"+line;
        }
        return lines;
    }

    public ClienteSMTP() {
        try {
            Socket skCliente = new Socket(HOST, PUERTO);
            BufferedReader entrada = new BufferedReader(new InputStreamReader(skCliente.getInputStream()));
            DataOutputStream salida = new DataOutputStream(skCliente.getOutputStream());

            if (skCliente!= null && entrada != null && salida != null) {

            System.out.println("C: Conectado a " + HOST + " en el puerto " + PUERTO);
            System.out.println("S : "+entrada.readLine());

            //SMTP
            COMMAND="HELO "+HOST+"\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());


            //MAIL FROM
            COMMAND="MAIL FROM: <"+EMISOR+">\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            //RCPT TO
            COMMAND="RCPT TO: <"+RECEPTOR+">\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());

            //DATA
            COMMAND = "DATA\r\n";
            System.out.println("C: " + COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : " + getMultiline(entrada));

            COMMAND = "SUBJECT: DEMO \r\n"+"\r\n"+"ENVIO\r\n"+"VIA SOCKETS\r\n"+".\r\n";
            System.out.println("C: " + COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : " + entrada.readLine());

            //QUIT
            COMMAND="QUIT\r\n";
            System.out.println("C: "+COMMAND);
            salida.writeBytes(COMMAND);
            System.out.println("S : "+entrada.readLine());
            } 

            System.out.println("C: Desconectado de " + HOST + " en el puerto " + PUERTO);
            skCliente.close();
            salida.close();
            entrada.close();

        } catch (UnknownHostException e) {
            e.printStackTrace();
            System.out.println("C: Error -> " + e.getMessage());
        } catch (IOException e) {
            e.printStackTrace();
            System.out.println("C: Error -> " + e.getMessage());
        }
    }

    public static void main(String[] args) {
        new ClienteSMTP();
    }
}