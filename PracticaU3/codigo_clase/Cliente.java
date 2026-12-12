import java.net.*;
import java.io.*;

public class Cliente {
    static final String HOST = "localhost";
    static final int PUERTO = 5000;

    public Cliente() {
        try {
            Socket skCliente = new Socket(HOST, PUERTO);
            BufferedReader entrada = new BufferedReader(new InputStreamReader(skCliente.getInputStream()));
            System.out.println("C: Conectado a " + HOST + " en el puerto " + PUERTO);
            System.out.println("S : "+entrada.readLine());
            System.out.println("C: Desconectado de " + HOST + " en el puerto " + PUERTO);
            skCliente.close();
        } catch (Exception e) {
            System.out.println("C: Error -> " + e.getMessage());
        }
    }

    public static void main(String[] args) {
        new Cliente();
    }
}