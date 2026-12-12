# Explicación y Defensa: Práctica U3-1 (Consulta a BD vía Correo)
> **Materia:** Tecnología Web (INF513 - SC) — Ing. Evans Balcázar Veizaga  
> **Estudiante:** Nataly Vanessa Martinez Martinez — Reg: 223059676 — Grupo: `grupo05sc`  
> **Tema:** Integración de Sockets TCP (POP3 y SMTP) con Base de Datos PostgreSQL (JDBC)  
> **Archivo Implementado:** `ClienteDB.java`

---

## 1. Desglose de la Orden Oficial (`orden.png`)

La práctica exige construir un sistema automatizado en Java que actúe como un **servidor de consultas asíncronas vía email**:

* **Base de Datos:**
  * **Servidor:** `www.tecnoweb.org.bo` (PostgreSQL en puerto por defecto `5432`)
  * **Base de Datos:** `db_agenda`
  * **Usuario:** `agenda`
  * **Contraseña:** `agendaagenda`
  * **Tabla:** `persona`
* **Lógica del Negocio:**
  1. Un usuario envía un correo electrónico a nuestro buzón (`grupo05sc@tecnoweb.org.bo`).
  2. El asunto (**Subject**) del correo contiene el **patrón de búsqueda** (por ejemplo: `er`).
  3. El programa se conecta vía **POP3 (puerto 110)** al servidor `mail.tecnoweb.org.bo`, extrae el asunto y el remitente.
  4. Ejecuta una consulta SQL en la tabla `persona` buscando el patrón en **todos los campos de tipo String** usando la cláusula `LIKE %patron%` (ej: `per_nom LIKE '%er%' OR per_appm LIKE '%er%' ...`).
  5. Formatea los registros encontrados en una tabla de texto.
  6. Envía un correo de vuelta al remitente vía **SMTP (puerto 25)** con el resultado de la búsqueda.

---

## 2. Auditoría del Código Recibido (`Practico U3-1(1).docx`)

El código que te pasaron tenía fallas críticas que en una revisión o exposición con el docente provocarían que te "tumben" la nota de inmediato:

| Error / Vulnerabilidad en el `.docx` | Riesgo Real | Solución Aplicada en `ClienteDB.java` |
| :--- | :--- | :--- |
| **Credenciales de otro grupo:** Tenía `grupo017sa` y `grup017grup017*`. | El profesor nota de inmediato que el código es copiado de otro semestre o grupo. | Corregido a tus credenciales asignadas: `grupo05sc` y `grup005grup005*`. |
| **Inconsistencia de nombres:** El texto decía compilar `ConsultaEmailBD.java`, pero la clase se llamaba `ClienteDB`. | Error al compilar o confusión en consola. | Estandarizado a `ClienteDB.java`. |
| **Cero validaciones de respuestas:** Enviaba comandos POP3 y SMTP asumiendo ciegamente que el servidor respondió `+OK` o `250`. | Si la contraseña cambia o el buzón falla, el programa colapsa con un `NullPointerException` o lectura desfasada. | Se valida cada respuesta: `if (!saludo.startsWith("+OK")) throw ...` y códigos `250`, `354` en SMTP. |
| **Falta de bloques `finally` (Fugas de Recursos):** Los `close()` estaban al final del `try`. Si ocurría cualquier excepción, el socket y la conexión JDBC quedaban abiertos para siempre. | Fugas de sockets en el sistema operativo y saturación de conexiones en el PostgreSQL del docente. | Se implementaron bloques `finally` estrictos para cerrar streams, sockets y conexiones JDBC en orden inverso (siguiendo `java.net.pdf`). |
| **Riesgo de Deadlock en `RETR`:** Llamaba a `getMultiline()` sin verificar primero si el servidor respondió `+OK`. | Si el servidor respondía `-ERR Message not found`, `getMultiline` se congelaba esperando un punto `.` que nunca llegaría. | Se lee primero la línea de respuesta `+OK` antes de activar la lectura multilínea. |
| **Bucle infinito de correos:** Si el programa responde a un correo, el correo de respuesta llega al mismo buzón. | El programa podría leer su propia respuesta, volver a consultar y mandar correos en un bucle infinito. | Se filtra cualquier correo cuyo asunto empiece con `"RE: Consulta DB"`. |
| **Manejo de `DATA` en SMTP:** En el docx usaban `getMultilineSMTP` para la respuesta de `DATA`. | La respuesta de `DATA` es una sola línea (`354 Enter mail`), no una multilínea. | Se lee con `readLine()` verificando el código `354`. |

---

## 3. Arquitectura del Flujo: Las 3 Fases

```mermaid
sequenceDiagram
    autonumber
    actor Usuario as Usuario Remitente
    participant POP3 as Servidor POP3 (:110)
    participant Java as ClienteDB (Java)
    participant DB as PostgreSQL (:5432)
    participant SMTP as Servidor SMTP (:25)

    Usuario->>POP3: Envía correo (Subject: "er", From: "usuario@gmail.com")
    Note over Java,POP3: FASE 1: Extracción vía POP3
    Java->>POP3: TCP Connect :110
    Java->>POP3: USER grupo05sc / PASS grup005grup005*
    Java->>POP3: STAT (Ver total mensajes)
    Java->>POP3: RETR <último>
    POP3-->>Java: Contenido del correo (Subject="er", From="usuario@gmail.com")
    Java->>POP3: QUIT

    Note over Java,DB: FASE 2: Consulta SQL vía JDBC
    Java->>DB: Conexión JDBC (db_agenda, tabla persona)
    Java->>DB: PreparedStatement (SELECT * WHERE campo LIKE '%er%')
    DB-->>Java: ResultSet con registros coincidentes
    Java->>Java: Formateo de tabla de resultados

    Note over Java,SMTP: FASE 3: Notificación vía SMTP
    Java->>SMTP: TCP Connect :25
    Java->>SMTP: HELO mail.tecnoweb.org.bo
    Java->>SMTP: MAIL FROM: <grupo05sc@tecnoweb.org.bo>
    Java->>SMTP: RCPT TO: <usuario@gmail.com>
    Java->>SMTP: DATA (Subject, Headers, Tabla de resultados)
    Java->>SMTP: QUIT
    SMTP-->>Usuario: Entrega correo con el reporte de la consulta
```

---

## 4. Explicación Detallada del Código (`ClienteDB.java`)

### 4.1. Configuración de Constantes
* **Servidores y Puertos:**  
  `MAIL_SERVER = "mail.tecnoweb.org.bo"` (sirve tanto para POP3 en el puerto 110 como para SMTP en el puerto 25).  
  `DB_HOST = "www.tecnoweb.org.bo"` en el puerto `5432`.
* **Arreglo `CAMPOS_TEXTO`:**  
  Contiene los nombres exactos de las columnas alfanuméricas de la tabla `persona`:  
  `per_cod`, `per_nom`, `per_appm`, `per_prof`, `per_telf`, `per_cel`, `per_email`, `per_dir`, `per_lnac`.

---

### 4.2. Fase 1: `leerUltimoCorreoValido()` (POP3)

1. **Apertura del Socket y Streams (según `java.net.pdf`):**
   ```java
   socket = new Socket(MAIL_SERVER, POP_PORT);
   socket.setSoTimeout(10000); // 10s de timeout para evitar bloqueos
   entrada = new BufferedReader(new InputStreamReader(socket.getInputStream()));
   salida = new DataOutputStream(socket.getOutputStream());
   ```
   > [!IMPORTANT]
   > `setSoTimeout(10000)`: Si el servidor de red o el ingeniero corta la conexión a medio camino, tu programa no se quedará colgado para siempre. Lanzará un `SocketTimeoutException` y liberará los recursos limpiamente.

2. **Validación del triple puntero (Estilo Balcázar):**
   ```java
   if (socket == null || entrada == null || salida == null) { ... }
   ```
   Garantiza que la conexión física y los flujos de lectura/escritura están listos.

3. **Autenticación e Inspección del Buzón:**
   * `salida.writeBytes("USER " + POP_USER + "\r\n");`
   * `salida.writeBytes("PASS " + POP_PASS + "\r\n");`
   * `salida.writeBytes("STAT\r\n");` $\rightarrow$ El servidor responde `+OK <total_mensajes> <tamaño_octetos>`.
   * Si `totalMensajes == 0`, se envía `QUIT\r\n` y se sale ordenadamente.

4. **Búsqueda en Reversa (Del más nuevo al más antiguo):**
   * Se inicia el bucle en `msg = totalMensajes` descendiendo hasta 1.
   * `RETR <msg>`: Se lee primero la confirmación `+OK`.
   * `getMultilinePOP(entrada)`: Se descarga el correo completo hasta la línea con el punto solitario `.`.
   * **Parseo de Cabeceras:** Se extrae `Subject:` y `From:`. Si el remitente viene como `"Nombre <correo@dominio.com>"`, se extrae únicamente lo que está dentro de `< >`.
   * **Filtro Anti-Bucle:** Si el asunto comienza con `"RE: Consulta DB"`, se descarta para no procesar respuestas generadas por nosotros mismos.

5. **Cierre Garantizado en `finally`:**
   ```java
   finally {
       try { if (salida != null) salida.close(); } catch (Exception e) {}
       try { if (entrada != null) entrada.close(); } catch (Exception e) {}
       try { if (socket != null && !socket.isClosed()) socket.close(); } catch (Exception e) {}
   }
   ```
   Como explica el documento `java.net.pdf` (Sección 5: *Cierre de Sockets*), los flujos y los descriptores deben cerrarse en orden inverso a su apertura para asegurar que el sistema operativo libere el socket TCP.

---

### 4.3. Fase 2: `consultarBaseDatos(String patron)` (PostgreSQL + JDBC)

1. **Carga del Driver y Conexión:**
   ```java
   Class.forName("org.postgresql.Driver");
   conexion = DriverManager.getConnection(DB_URL, DB_USER, DB_PASS);
   ```

2. **Construcción Dinámica del SQL con `LIKE`:**
   La orden pide:
   `select * from persona where per_nom like %patron% OR per_appm like %patron% ...`
   
   En Java se construye dinámicamente con `StringBuilder`:
   ```java
   StringBuilder sql = new StringBuilder("SELECT * FROM persona WHERE ");
   for (int i = 0; i < CAMPOS_TEXTO.length; i++) {
       if (i > 0) sql.append(" OR ");
       sql.append("CAST(").append(CAMPOS_TEXTO[i]).append(" AS TEXT) ILIKE ?");
   }
   ```
   > [!TIP]
   > Se utiliza `CAST(campo AS TEXT) ILIKE ?` porque en PostgreSQL el tipo `character(N)` rellena con espacios fijos. El `CAST` normaliza el texto y `ILIKE` realiza la búsqueda **sin distinguir mayúsculas de minúsculas** (si buscan `"alan"`, encontrará tanto `"Alan"` como `"ALAN"`).

3. **Protección contra Inyección SQL (`PreparedStatement`):**
   ```java
   ps = conexion.prepareStatement(sql.toString());
   String parametroLike = "%" + patronLimpio + "%";
   for (int i = 1; i <= CAMPOS_TEXTO.length; i++) {
       ps.setString(i, parametroLike);
   }
   ```
   Al asignar el valor mediante `ps.setString(i, ...)`, los comodines o comillas simples que el usuario ingrese en el Subject **nunca romperán la consulta SQL ni permitirán inyección**.

4. **Formateo Tabular de Resultados:**
   Se recorre el `ResultSet rs` y se da formato de columnas alineadas usando `String.format("%-12s | %-20s | ...", ...)`. Además se usa la función `limpiarCadena()` para eliminar los espacios en blanco sobrantes propios del tipo `CHAR` de PostgreSQL.

5. **Cierre de Recursos JDBC en `finally`:**
   Se cierran estrictamente en orden: primero `rs.close()`, luego `ps.close()`, y finalmente `conexion.close()`.

---

### 4.4. Fase 3: `enviarRespuestaSMTP(...)` (SMTP)

1. **Apertura del Socket en el Puerto 25:**
   ```java
   socket = new Socket(MAIL_SERVER, SMTP_PORT);
   ```

2. **Protocolo Estricto Ping-Pong:**
   * **Banner inicial:** Lee el `220 ...`.
   * **HELO:** Envía `HELO mail.tecnoweb.org.bo\r\n` y verifica código `250`.
   * **MAIL FROM:** Envía `MAIL FROM: <grupo05sc@tecnoweb.org.bo>\r\n` y verifica código `250`.
   * **RCPT TO:** Envía `RCPT TO: <destinatario>\r\n` y verifica código `250`.
   * **DATA:** Envía `DATA\r\n` y verifica código `354` (*Start mail input*).

3. **Construcción del Mensaje (RFC 5322):**
   ```java
   mensaje.append("From: ").append(MAIL_EMISOR).append("\r\n");
   mensaje.append("To: ").append(destinatario).append("\r\n");
   mensaje.append("Subject: ").append(PREFIJO_RESPUESTA).append(" patron \"").append(patron).append("\"\r\n");
   mensaje.append("\r\n"); // <-- DOBLE \r\n OBLIGATORIO: Separa cabeceras del cuerpo
   mensaje.append(resultado).append("\r\n");
   mensaje.append(".\r\n"); // <-- Fin de DATA: Punto solitario
   ```
   * Cada línea termina rigurosamente en `\r\n`.
   * La línea vacía (`\r\n\r\n`) separa las cabeceras del cuerpo.
   * La secuencia `\r\n.\r\n` indica al servidor SMTP el final de los datos.

4. **QUIT:** Cierra la sesión SMTP de manera limpia.

---

## 5. Guía de Defensa ante las Pruebas del Ingeniero ("Te tumbará el sistema")

Durante la exposición, el docente suele someter los programas a escenarios extremos. Así es cómo `ClienteDB.java` responde a cada prueba:

### Prueba 1: "¿Qué pasa si mandan un correo con el Subject vacío?"
* **Ataque:** Alguien manda un correo sin asunto.
* **Defensa:** El código detecta que `subjectActual.isEmpty()` y lo ignora, o si se procesa, `patronLimpio` se convierte en `""` y la consulta busca `LIKE '%%'`, retornando los registros ordenadamente sin caer en error de puntero nulo.

### Prueba 2: "¿Qué pasa si intentan hacer Inyección SQL en el Subject?" (Ejemplo: `' OR '1'='1`)
* **Ataque:** El profesor envía en el Subject: `' OR '1'='1' --`.
* **Defensa:** Como usamos `PreparedStatement` con parámetros `?` en lugar de concatenar cadenas con `+`, el motor de PostgreSQL trata todo el texto como un literal plano: buscará a personas que literalmente tengan comillas o signos igual en su nombre. ¡La base de datos es inmune!

### Prueba 3: "¿Qué pasa si no hay correos en el buzón?"
* **Ataque:** La bandeja está vacía.
* **Defensa:** El comando `STAT` retorna `+OK 0 0`. El código valida `if (totalMensajes == 0)`, envía `QUIT\r\n` para cerrar la sesión POP3 sin errores y muestra en consola:  
  `[ALERTA] No se encontró ninguna petición válida para procesar.`

### Prueba 4: "¿Qué pasa si el servidor rechaza el destinatario o el remitente?"
* **Ataque:** Se ingresa un correo inválido en `RCPT TO`.
* **Defensa:** El servidor SMTP responde con código `550` o `501`. Como nuestro código valida cada respuesta con `if (!respRcpt.startsWith("250")) throw new IOException(...)`, el error es capturado con un mensaje descriptivo:  
  `Error en RCPT TO (usuario@invalido): 550 User unknown`  
  No se congela ni se cae el programa.

### Prueba 5: "¿Por qué cierras los sockets en el bloque `finally`?"
* **Pregunta teórica:** Basada en el documento `java.net.pdf`.
* **Respuesta de 100:**  
  *"En Java, si ocurre una excepción dentro de un bloque `try`, la ejecución salta de inmediato al `catch`. Si los `close()` estuvieran al final del `try`, nunca se ejecutarían ante un error, dejando descriptores de archivo y puertos TCP abiertos en el sistema operativo (sockets huérfanos). El bloque `finally` garantiza al 100% que los recursos se liberen siempre, haya o no excepción."*

---

## 6. Instrucciones de Compilación y Ejecución

Para compilar y ejecutar en Linux teniendo el archivo del driver de PostgreSQL (`postgresql.jar`) en el mismo directorio:

```bash
# 1. Compilar el programa junto con el driver de PostgreSQL
javac -cp postgresql.jar:. ClienteDB.java

# 2. Ejecutar la aplicación
java -cp postgresql.jar:. ClienteDB
```
