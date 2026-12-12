# Guía Maestra para el Primer Parcial: Sistema de Correos (CRM Educativo)
> **Materia:** Tecnología Web (INF513 - SC) — Docente: Ing. Evans Balcázar Veizaga  
> **Estudiante:** Nataly Vanessa Martinez Martinez — Reg: 223059676 — Grupo: `grupo05sc`  
> **Tema Central:** Automatización de Negocio (CRM Educativo) vía Protocolos de Correo Electrónico (POP3 y SMTP sobre Sockets TCP) con Base de Datos PostgreSQL.

---

## 1. El Perfil y la Filosofía del Docente (Ing. Evans Balcázar)

Para aprobar y destacar en la exposición oral del primer parcial, es fundamental entender **qué busca y cómo evalúa el ingeniero**:

1. **Cero Librerías de Alto Nivel:**  
   Está estrictamente prohibido usar librerías como `JavaMail` (`javax.mail.*`). El docente evalúa el conocimiento de **redes a bajo nivel** mediante `java.net.Socket`, flujos de bytes (`InputStream`, `OutputStream`, `BufferedReader`, `DataOutputStream`) y protocolos de aplicación RFC puros.
2. **"Te intentará tumbar la aplicación":**  
   Durante la defensa, el docente no es un espectador pasivo. Buscará escenarios extremos:
   * Enviará correos vacíos o mal estructurados.
   * Intentará inyecciones SQL en los comandos del correo.
   * Modificará datos en caliente en la base de datos para ver si tu código arroja excepciones no controladas.
   * Cortará la red o verificará si dejas conexiones zombis / sockets abiertos.
3. **Calidad de los Mensajes de Error:**  
   El docente penaliza severamente los códigos genéricos (como mostrar un `Error 500` o mensajes mudos). **Cada error devuelto al usuario en el correo debe ser explicativo y semántico**:
   * ❌ Mal: `"Error en el servidor."`
   * ✅ Bien: `"Error de sintaxis en comando. El formato esperado es: REGISTRAR [ci] [nombre] [apellido]. Se recibieron menos parámetros de los requeridos."`
4. **La Doctrina de `java.net.pdf`:**  
   El documento entregado en la plataforma establece el ciclo Unix/Java Stream:
   $$\text{Abrir Descriptor (Socket)} \longrightarrow \text{Leer / Escribir (Streams)} \longrightarrow \text{Cerrar Descriptor (finally)}$$
   Todo recurso abierto debe tener su contraparte de cierre garantizado.

---

## 2. Los Mandamientos de Código para el Parcial

### Regla 1: Validación Estricta de Sockets y Flujos
En cada método que maneje sockets, jamás empezar a leer o escribir sin validar los punteros:
```java
Socket socket = new Socket(HOST, PUERTO);
BufferedReader entrada = new BufferedReader(new InputStreamReader(socket.getInputStream()));
DataOutputStream salida = new DataOutputStream(socket.getOutputStream());

// Validación obligatoria al estilo de la materia:
if (socket == null || entrada == null || salida == null) {
    throw new IOException("Fallo crítico: No se pudieron inicializar los flujos de red.");
}
```

---

### Regla 2: Configuración de Timeouts para Evitar Congelamientos
Si el servidor remoto deja de responder o la conexión se corta, el hilo del programa no debe congelarse eternamente:
```java
socket.setSoTimeout(10000); // 10 segundos máximo de espera en lecturas
```

---

### Regla 3: Cierre Garantizado de Recursos en Bloques `finally`
Los `close()` **nunca** van al final del bloque `try`. Si ocurre una excepción a mitad del proceso, el código salta al `catch` y el socket queda huérfano en el sistema operativo. Se deben cerrar en orden inverso dentro de `finally`:
```java
finally {
    try { if (salida != null) salida.close(); } catch (Exception e) {}
    try { if (entrada != null) entrada.close(); } catch (Exception e) {}
    try { if (socket != null && !socket.isClosed()) socket.close(); } catch (Exception e) {}
    
    // Y para bases de datos:
    try { if (rs != null) rs.close(); } catch (Exception e) {}
    try { if (ps != null) ps.close(); } catch (Exception e) {}
    try { if (conexion != null) conexion.close(); } catch (Exception e) {}
}
```

---

### Regla 4: Sincronización Estricta Ping-Pong de Comandos
SMTP y POP3 son protocolos secuenciales. Por cada comando que envíes, **debes leer y verificar la respuesta correspondiente** antes de enviar el siguiente:
* En **POP3:** Cada comando (`USER`, `PASS`, `STAT`, `DELE`) debe responder con una línea que empiece con `+OK`. Si responde `-ERR`, se debe capturar y abortar ordenadamente.
* En **SMTP:**
  * Saludo inicial: Debe comenzar con `220`.
  * `HELO`, `MAIL FROM`, `RCPT TO`: Deben responder con `250`.
  * `DATA`: Debe responder con `354`.
  * Transmisión de datos: Debe finalizar con `250`.

---

### Regla 5: Los Saltos de Línea Correctos (`\r\n`)
* **Comandos de protocolo:** Siempre deben terminar en un único `\r\n` (CRLF). Jamás enviar `\r\n\r\n` al enviar comandos.
* **Separación Cabeceras / Cuerpo (RFC 5322):** En el comando `DATA`, las cabeceras (`From`, `To`, `Subject`) se separan del cuerpo del mensaje mediante una **línea en blanco (`\r\n\r\n`)**.
* **Fin de datos en DATA:** Se finaliza con un punto solitario en una nueva línea: `\r\n.\r\n`.

---

### Regla 6: Lectura Multilínea Diferenciada
* **En POP3 (`getMultilinePOP`):**
  Lee líneas hasta encontrar una línea con únicamente un punto (`line.equals(".")`). Implementa el des-escape de puntos (Byte-stuffing):
  ```java
  if (line.length() > 0 && line.charAt(0) == '.') {
      line = line.substring(1);
  }
  ```
* **En SMTP (`getMultilineSMTP`):**
  Solo si se usa `EHLO`. Se verifica que el cuarto carácter sea un espacio:
  ```java
  if (line.length() >= 4 && line.charAt(3) == ' ') break;
  ```
  *(Consejo: Usar `HELO` en el examen es más simple y predecible porque responde en una sola línea `250`)*.

---

### Regla 7: Blindaje Total contra Inyección SQL
En el proyecto (CRM Educativo), los comandos recibidos por correo modificarán o consultarán la base de datos.
* **Nunca concatenar:** `SELECT * FROM alumno WHERE ci = '` + ci + `'` ❌
* **Siempre usar `PreparedStatement`:**
  ```java
  PreparedStatement ps = con.prepareStatement("SELECT * FROM alumno WHERE ci = ?");
  ps.setString(1, ci);
  ```

---

### Regla 8: Control de Transacciones para Operaciones de Escritura
Si el correo solicita una operación compleja (ej: registrar un alumno y matricularlo en 3 materias):
```java
conexion.setAutoCommit(false);
try {
    // Operación 1: Insertar alumno
    // Operación 2: Insertar matrícula
    conexion.commit();
} catch (Exception e) {
    conexion.rollback(); // Si falla a la mitad, no deja datos corruptos
    throw new Exception("Error al procesar la matrícula: " + e.getMessage());
}
```

---

### Regla 9: Prevención de Bucles Infinitos de Correo
Cuando tu sistema responde a un usuario, esa respuesta podría llegar al mismo buzón.
* El asunto del correo de respuesta siempre debe incluir un prefijo identificador:  
  `Subject: RE: [CRM-EDUCATIVO] Respuesta a solicitud...`
* Al leer correos por POP3, **se debe ignorar cualquier correo cuyo asunto empiece con el prefijo de respuesta**:
  ```java
  if (asunto.toUpperCase().startsWith("RE: [CRM-EDUCATIVO]")) {
      continue; // Ignorar para no auto-responderse eternamente
  }
  ```

---

## 3. Arquitectura Recomendada para el Proyecto del Parcial

En lugar de tener una sola clase gigante, estructurar el proyecto en capas limpias demuestra madurez de software ante el tribunal:

```mermaid
graph TD
    A[Buzón POP3 :110] -->|1. Descargar correos nuevos| B(EmailReceiver / POP3Service)
    B -->|2. Extraer Subject y From| C(CommandParser)
    C -->|3. Validar sintaxis y extraer parámetros| D{Comando Válido?}
    D -->|No| E[Generar Mensaje de Ayuda / Error Semántico]
    D -->|Sí| F(CRMService / BusinessLogic)
    F -->|4. Transacciones SQL| G[(PostgreSQL :5432)]
    G -->|5. Retornar datos / confirmación| F
    F -->|6. Formatear reporte tabular| H(EmailResponder / SMTPService)
    E -->|6. Formatear reporte de error| H
    H -->|7. Enviar correo vía SMTP :25| I[Buzón Usuario Remitente]
```

### Componentes Sugeridos:
1. **`Config.java`:** Centraliza constantes de red, credenciales (`grupo05sc`), puertos y cadenas de conexión a base de datos.
2. **`POP3Service.java`:** Responsable exclusivo de conectar, autenticar, listar, descargar correos con `RETR` y marcar procesados con `DELE`.
3. **`CommandParser.java`:** Interpreta el comando recibido en el `Subject:` (ej: `HELP`, `CONSULTAR [ci]`, `INSCRIPCION [ci] [id_materia]`). Valida la cantidad y tipo de parámetros.
4. **`CRMDatabase.java`:** Métodos JDBC que ejecutan las consultas (`SELECT`) y modificaciones (`INSERT`, `UPDATE`, `DELETE`) con `PreparedStatement`.
5. **`SMTPService.java`:** Arma el correo de respuesta con cabeceras RFC 5322 y envía el reporte formateado al remitente.

---

## 4. Banco de Preguntas y Trampas Típicas en la Exposición

| Trampa del Docente | Qué busca probar | Cómo responder y demostrar en tu código |
| :--- | :--- | :--- |
| **"Te mandaré un correo sin Asunto o vacío."** | Que tu código no lance un `NullPointerException` o `StringIndexOutOfBoundsException`. | Mostrar cómo el parser valida `if (asunto == null \|\| asunto.trim().isEmpty())` y descarta el correo o responde con la guía de comandos. |
| **"Enviaré comillas `' OR 1=1 --` en el Subject."** | Inyección SQL para ver si salta la seguridad de la BD. | Explicar que se usa `PreparedStatement` con `?`, por lo que el motor de PostgreSQL toma el texto como valor literal y no altera la estructura de la consulta. |
| **"¿Por qué no usas `\n` en lugar de `\r\n`?"** | Conocimiento de estándares RFC 5321 y RFC 1939. | Responder: *"Los RFCs de protocolos de Internet exigen la secuencia CRLF (`\r\n`). Enviar únicamente `\n` puede funcionar en algunos servidores Linux pero viola el estándar y falla en servidores que siguen estrictamente el RFC."* |
| **"Desconectaré el cable de red a la mitad del proceso."** | Resiliencia ante fallos de conexión y fugas de sockets. | Mostrar el `socket.setSoTimeout(10000)` que evita congelamientos, y los bloques `finally` que garantizan el cierre de descriptores. |
| **"Si varios alumnos mandan correos al mismo tiempo, ¿cómo aseguras no procesar dos veces el mismo correo?"** | Concurrencia e idempotencia. | Explicar el ciclo de lectura descendente y el marcado de eliminación con `DELE <id>` al finalizar el procesamiento exitoso. |
| **"¿Por qué da `550 Relaying denied` al mandar a un Gmail?"** | Comprensión de seguridad en servidores de correo (Open Relay). | Explicar que Sendmail bloquea envíos a dominios externos desde IPs que no están en su lista blanca de retransmisión (`/etc/mail/access`), pero acepta entregas locales para `@tecnoweb.org.bo`. |

---

## 5. Datos Técnicos de Referencia Rápida para el Grupo 05

* **Host Correo:** `mail.tecnoweb.org.bo`
* **Puerto POP3:** `110`
* **Puerto SMTP:** `25`
* **Usuario Correo:** `grupo05sc`
* **Contraseña Correo:** `grup005grup005*`
* **Dirección Local de Correo:** `grupo05sc@tecnoweb.org.bo`
* **Host Base de Datos:** `www.tecnoweb.org.bo`
* **Puerto Base de Datos:** `5432` (PostgreSQL)
* **Driver JDBC:** `org.postgresql.Driver` (incluido en `postgresql.jar`)
* **Comando de Compilación:** `javac -cp postgresql.jar:. *.java`
* **Comando de Ejecución:** `java -cp postgresql.jar:. Main`
