import java.io.*;
import java.net.*;
import java.sql.*;

public class ClienteDB {

    static final String MAIL_SERVER = "mail.tecnoweb.org.bo";
    static final int POP_PORT = 110;
    static final int SMTP_PORT = 25;
    
    static final String POP_USER = "grupo05sc";
    static final String POP_PASS = "grup005grup005*";
    static final String MAIL_EMISOR = "grupo05sc@tecnoweb.org.bo";

    static final String DB_HOST = "www.tecnoweb.org.bo";
    static final String DB_NAME = "db_agenda";
    static final String DB_PORT = "5432";
    static final String DB_USER = "agenda";
    static final String DB_PASS = "agendaagenda";
    static final String DB_URL = "jdbc:postgresql://" + DB_HOST + ":" + DB_PORT + "/" + DB_NAME;

    // Campos de tipo String de la tabla 'persona' para el SELECT con LIKE
    static final String[] CAMPOS_TEXTO = {
        "per_cod", "per_nom", "per_appm", "per_prof", 
        "per_telf", "per_cel", "per_email", "per_dir", "per_lnac"
    };

    // Prefijo de los correos automáticos para evitar bucles infinitos de respuesta
    static final String PREFIJO_RESPUESTA = "RE: Consulta DB";

    public static void main(String[] args) {
        System.out.println("  INICIANDO SISTEMA DE CONSULTA DB VIA CORREO    ");

        try {
            // FASE 1: LECTURA VIA POP3
            System.out.println("\n[PASO 1] Conectando a POP3 para buscar peticiones entrantes...");
            String[] peticion = leerUltimoCorreoValido();

            if (peticion == null || peticion.length < 2) {
                System.out.println("[ALERTA] No se encontró ninguna petición válida para procesar.");
                return;
            }

            String patron = peticion[0];
            String remitente = peticion[1];

            System.out.println(">>> Petición detectada:");
            System.out.println("    - Patrón a buscar (Subject): \"" + patron + "\"");
            System.out.println("    - Destinatario de respuesta (From): " + remitente);

            // FASE 2: CONSULTA A POSTGRESQL VIA JDBC
            System.out.println("\n[PASO 2] Consultando la Base de Datos PostgreSQL...");
            String resultadoConsulta = consultarBaseDatos(patron);
            System.out.println(">>> Resultado generado:\n" + resultadoConsulta);

            // FASE 3: ENVÍO DE RESPUESTA VIA SMTP
            System.out.println("[PASO 3] Enviando correo con los resultados vía SMTP...");
            enviarRespuestaSMTP(remitente, patron, resultadoConsulta);
            System.out.println(">>> ¡Proceso completado exitosamente!");

        } catch (Exception e) {
            System.err.println("\n[ERROR CRÍTICO] " + e.getMessage());
            e.printStackTrace();
        }
    }

    // FASE 1: LEER EL ÚLTIMO CORREO VÁLIDO VÍA POP3
    public static String[] leerUltimoCorreoValido() throws Exception {
        Socket socket = null;
        BufferedReader entrada = null;
        DataOutputStream salida = null;

        try {
            socket = new Socket(MAIL_SERVER, POP_PORT);
            socket.setSoTimeout(10000);
            entrada = new BufferedReader(new InputStreamReader(socket.getInputStream()));
            salida = new DataOutputStream(socket.getOutputStream());

            if (socket == null || entrada == null || salida == null) {
                throw new IOException("Fallo en la inicialización del socket o flujos de POP3.");
            }

            String saludo = entrada.readLine();
            if (saludo == null || !saludo.startsWith("+OK")) {
                throw new IOException("Servidor POP3 rechazó la conexión: " + saludo);
            }

            // USER
            salida.writeBytes("USER " + POP_USER + "\r\n");
            String respUser = entrada.readLine();
            if (respUser == null || !respUser.startsWith("+OK")) {
                throw new IOException("Error en comando USER: " + respUser);
            }

            // PASS
            salida.writeBytes("PASS " + POP_PASS + "\r\n");
            String respPass = entrada.readLine();
            if (respPass == null || !respPass.startsWith("+OK")) {
                throw new IOException("Error de autenticación PASS: " + respPass);
            }

            // STAT
            salida.writeBytes("STAT\r\n");
            String respStat = entrada.readLine();
            if (respStat == null || !respStat.startsWith("+OK")) {
                throw new IOException("Error en comando STAT: " + respStat);
            }

            String[] partesStat = respStat.split(" ");
            if (partesStat.length < 2) {
                throw new IOException("Respuesta STAT inválida: " + respStat);
            }

            int totalMensajes = Integer.parseInt(partesStat[1]);
            System.out.println("    [POP3] Mensajes totales en buzón: " + totalMensajes);

            if (totalMensajes == 0) {
                salida.writeBytes("QUIT\r\n");
                entrada.readLine();
                return null;
            }

            String patronEncontrado = null;
            String remitenteEncontrado = null;

            // Recorremos los correos desde el más reciente (último) hacia atrás
            for (int msg = totalMensajes; msg >= 1; msg--) {
                salida.writeBytes("RETR " + msg + "\r\n");
                String respRetr = entrada.readLine();

                if (respRetr == null || !respRetr.startsWith("+OK")) {
                    System.out.println("    [POP3] Error al descargar mensaje #" + msg + ": " + respRetr);
                    continue;
                }

                // Leemos el contenido multilínea del mensaje terminado en "."
                String contenidoEmail = getMultilinePOP(entrada);

                String subjectActual = "";
                String remitenteActual = "";

                String[] lineas = contenidoEmail.split("\n");
                for (String linea : lineas) {
                    // Una línea vacía marca el fin de los encabezados (RFC 5322)
                    if (linea.trim().isEmpty()) {
                        break;
                    }

                    // Extracción estricta del Asunto (Subject) de las cabeceras
                    if (linea.toLowerCase().startsWith("subject:")) {
                        subjectActual = linea.substring(8).trim();
                    }

                    // Extracción del Remitente (From)
                    if (linea.toLowerCase().startsWith("from:")) {
                        remitenteActual = linea.substring(5).trim();
                        // Si viene en formato: "Nombre <usuario@correo.com>", extraemos solo el email
                        if (remitenteActual.contains("<") && remitenteActual.contains(">")) {
                            int inicio = remitenteActual.indexOf("<") + 1;
                            int fin = remitenteActual.indexOf(">");
                            if (inicio < fin) {
                                remitenteActual = remitenteActual.substring(inicio, fin).trim();
                            }
                        }
                    }
                }

                // Ignoramos correos que son respuestas automáticas de nuestro propio sistema
                if (subjectActual.startsWith(PREFIJO_RESPUESTA)) {
                    continue;
                }

                // Solo es válido si tiene un Asunto con patrón y un remitente
                if (!subjectActual.isEmpty() && !remitenteActual.isEmpty()) {
                    patronEncontrado = subjectActual;
                    remitenteEncontrado = remitenteActual;
                    System.out.println("    [POP3] Mensaje #" + msg + " seleccionado para consulta (Subject: \"" + patronEncontrado + "\").");
                    break;
                }
            }

            // QUIT
            salida.writeBytes("QUIT\r\n");
            entrada.readLine();

            if (patronEncontrado != null && remitenteEncontrado != null) {
                return new String[]{ patronEncontrado, remitenteEncontrado };
            }
            return null;

        } finally {
            try { if (salida != null) salida.close(); } catch (Exception e) {}
            try { if (entrada != null) entrada.close(); } catch (Exception e) {}
            try { if (socket != null && !socket.isClosed()) socket.close(); } catch (Exception e) {}
        }
    }

    // FASE 2: CONSULTAR POSTGRESQL CON PREPARED STATEMENT Y LIKE
    public static String consultarBaseDatos(String patron) throws Exception {
        Connection conexion = null;
        PreparedStatement ps = null;
        ResultSet rs = null;

        // Limpieza del patrón para evitar espacios accidentales
        String patronLimpio = (patron != null) ? patron.trim() : "";

        try {
            // Carga explícita del driver JDBC
            Class.forName("org.postgresql.Driver");
            conexion = DriverManager.getConnection(DB_URL, DB_USER, DB_PASS);

            if (conexion == null) {
                throw new SQLException("No se pudo establecer conexión con el servidor PostgreSQL.");
            }

            // Construcción dinámica de la consulta SQL:
            StringBuilder sql = new StringBuilder("SELECT * FROM persona WHERE ");
            for (int i = 0; i < CAMPOS_TEXTO.length; i++) {
                if (i > 0) sql.append(" OR ");
                // Usamos ILIKE o CAST(campo AS TEXT) ILIKE para compatibilidad insensible a mayúsculas
                sql.append("CAST(").append(CAMPOS_TEXTO[i]).append(" AS TEXT) ILIKE ?");
            }

            System.out.println("    [SQL Generado] " + sql.toString());

            ps = conexion.prepareStatement(sql.toString());
            String parametroLike = "%" + patronLimpio + "%";

            // Asignación de parámetros a cada '?' del PreparedStatement
            for (int i = 1; i <= CAMPOS_TEXTO.length; i++) {
                ps.setString(i, parametroLike);
            }

            rs = ps.executeQuery();

            // Construcción del reporte en formato texto legible
            StringBuilder reporte = new StringBuilder();
            reporte.append("========================================================================================================================\r\n");
            reporte.append("                           REPORTE DE CONSULTA A BASE DE DATOS - TABLA PERSONA                                         \r\n");
            reporte.append("========================================================================================================================\r\n");
            reporte.append("Patron de busqueda: \"").append(patronLimpio).append("\"\r\n");
            reporte.append("------------------------------------------------------------------------------------------------------------------------\r\n");
            reporte.append(String.format("%-12s | %-20s | %-20s | %-16s | %-12s | %-12s | %-25s | %-20s\r\n",
                    "CODIGO", "NOMBRE", "APELLIDOS", "PROFESION", "TELEFONO", "CELULAR", "EMAIL", "CIUDAD ORIGEN"));
            reporte.append("------------------------------------------------------------------------------------------------------------------------\r\n");

            int contador = 0;
            while (rs.next()) {
                contador++;
                reporte.append(String.format("%-12s | %-20s | %-20s | %-16s | %-12s | %-12s | %-25s | %-20s\r\n",
                        limpiarCadena(rs.getString("per_cod")),
                        limpiarCadena(rs.getString("per_nom")),
                        limpiarCadena(rs.getString("per_appm")),
                        limpiarCadena(rs.getString("per_prof")),
                        limpiarCadena(rs.getString("per_telf")),
                        limpiarCadena(rs.getString("per_cel")),
                        limpiarCadena(rs.getString("per_email")),
                        limpiarCadena(rs.getString("per_lnac"))));
            }

            reporte.append("========================================================================================================================\r\n");
            reporte.append("Total de registros encontrados: ").append(contador).append("\r\n");

            if (contador == 0) {
                reporte.append("(No se encontraron registros que coincidan con el patron solicitado)\r\n");
            }

            return reporte.toString();

        } finally {
            // Cierre seguro de recursos de base de datos
            try { if (rs != null) rs.close(); } catch (Exception e) {}
            try { if (ps != null) ps.close(); } catch (Exception e) {}
            try { if (conexion != null) conexion.close(); } catch (Exception e) {}
        }
    }

    // FASE 3: ENVIAR RESPUESTA VÍA SMTP
    public static void enviarRespuestaSMTP(String destinatario, String patron, String resultado) throws Exception {
        Socket socket = null;
        BufferedReader entrada = null;
        DataOutputStream salida = null;

        try {
            socket = new Socket(MAIL_SERVER, SMTP_PORT);
            socket.setSoTimeout(10000);
            entrada = new BufferedReader(new InputStreamReader(socket.getInputStream()));
            salida = new DataOutputStream(socket.getOutputStream());

            if (socket == null || entrada == null || salida == null) {
                throw new IOException("Fallo en la inicialización del socket o flujos de SMTP.");
            }

            // Saludo inicial del servidor SMTP (220 ...)
            String banner = entrada.readLine();
            if (banner == null || !banner.startsWith("220")) {
                throw new IOException("Servidor SMTP no disponible: " + banner);
            }

            // 1. HELO (Estilo estándar de la materia)
            String comando = "HELO " + MAIL_SERVER + "\r\n";
            salida.writeBytes(comando);
            String respHelo = entrada.readLine();
            if (respHelo == null || !respHelo.startsWith("250")) {
                throw new IOException("Error en HELO: " + respHelo);
            }

            // 2. MAIL FROM
            comando = "MAIL FROM: <" + MAIL_EMISOR + ">\r\n";
            salida.writeBytes(comando);
            String respMail = entrada.readLine();
            if (respMail == null || !respMail.startsWith("250")) {
                throw new IOException("Error en MAIL FROM: " + respMail);
            }

            // 3. RCPT TO
            comando = "RCPT TO: <" + destinatario + ">\r\n";
            salida.writeBytes(comando);
            String respRcpt = entrada.readLine();
            if (respRcpt == null || !respRcpt.startsWith("250")) {
                throw new IOException("Error en RCPT TO (" + destinatario + "): " + respRcpt);
            }

            // 4. DATA
            comando = "DATA\r\n";
            salida.writeBytes(comando);
            String respData = entrada.readLine();
            if (respData == null || !respData.startsWith("354")) {
                throw new IOException("Error en DATA: " + respData);
            }

            // 5. CABECERAS Y CUERPO DEL CORREO
            // Separación obligatoria de RFC 5322: Doble salto de línea entre headers y body
            StringBuilder mensaje = new StringBuilder();
            mensaje.append("From: ").append(MAIL_EMISOR).append("\r\n");
            mensaje.append("To: ").append(destinatario).append("\r\n");
            mensaje.append("Subject: ").append(PREFIJO_RESPUESTA).append(" patron \"").append(patron).append("\"\r\n");
            mensaje.append("\r\n"); // Línea en blanco que separa cabeceras del cuerpo
            mensaje.append("Estimado usuario,\r\n\r\n");
            mensaje.append("Se proceso su solicitud de consulta a la base de datos con el patron: \"").append(patron).append("\".\r\n\r\n");
            mensaje.append(resultado).append("\r\n");
            mensaje.append(".\r\n"); // Terminación del comando DATA: <CRLF>.<CRLF>

            salida.writeBytes(mensaje.toString());
            String respEnvio = entrada.readLine();
            if (respEnvio == null || !respEnvio.startsWith("250")) {
                throw new IOException("Error al transmitir datos del correo: " + respEnvio);
            }

            // 6. QUIT
            salida.writeBytes("QUIT\r\n");
            entrada.readLine();

            System.out.println("    [SMTP] Correo enviado satisfactoriamente a " + destinatario);

        } finally {
            try { if (salida != null) salida.close(); } catch (Exception e) {}
            try { if (entrada != null) entrada.close(); } catch (Exception e) {}
            try { if (socket != null && !socket.isClosed()) socket.close(); } catch (Exception e) {}
        }
    }

    // UTILIDADES: GETMULTILINE POP3 Y LIMPIEZA
    /**
     * Lectura multilínea para POP3: Lee hasta encontrar una línea con un solo punto "."
     * Aplica des-escape de punto (Byte-Stuffing) según RFC 1939.
     */
    static protected String getMultilinePOP(BufferedReader in) throws IOException {
        StringBuilder lineas = new StringBuilder();
        while (true) {
            String line = in.readLine();
            if (line == null) {
                throw new IOException("El servidor cerro abruptamente la conexion POP3.");
            }
            if (line.equals(".")) {
                break;
            }
            // Byte-stuffing: Si la línea inicia con '.', se remueve el punto adicional
            if (line.length() > 0 && line.charAt(0) == '.') {
                line = line.substring(1);
            }
            if (lineas.length() > 0) {
                lineas.append("\n");
            }
            lineas.append(line);
        }
        return lineas.toString();
    }

    /**
     * Limpia cadenas devueltas por PostgreSQL (CHAR rellena con espacios a la derecha).
     */
    static private String limpiarCadena(String valor) {
        return (valor != null) ? valor.trim() : "";
    }
}
