import java.io.*;
import java.net.*;

public class Servidor {
    static final int PUERTO = 5000;

    public Servidor() {
        try {
            ServerSocket skServidor = new ServerSocket(PUERTO);
            System.out.println("S: Servidor escuchando en el puerto " + PUERTO);
            for (int i = 0; i < 10; i++) {
                Socket skCliente = skServidor.accept();
                System.out.println("S: sirvo al cliente " + i);
                DataOutputStream salida = new DataOutputStream(skCliente.getOutputStream());
                salida.writeBytes("Hola, cliente!"+i+skCliente.getInetAddress()+"\n");
                skCliente.close();
            }
            System.out.println("S: Demasiado clientes, cerrando servidor en el puerto " + PUERTO);
            skServidor.close();
        } catch (Exception e) {
            System.out.println("S: Error -> " + e.getMessage());
        }
    }

    public static void main(String[] args) {
        new Servidor();
    }
}