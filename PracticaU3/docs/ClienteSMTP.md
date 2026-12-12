# Guía a Fondo de ClienteSMTP.java y el Protocolo SMTP
> **Materia:** Tecnología Web — Ing. Evans Balcázar  
> **Tema:** Envío de Correos mediante Sockets TCP (Protocolo SMTP / RFC 5321)  
> **Archivo Analizado:** `ClienteSMTP.java`

---

## 1. El Misterio Resuelto: ¿Por qué se trababa en DATA?

Antes de entrar en cada detalle, resolvamos de inmediato **el error exacto por el cual tu programa se congeló en DATA**.

### El culpable: La línea 18 de tu método `getMultiline()`
Revisa cómo estaba escrito en tu `ClienteSMTP.java`:

```java
// ❌ CÓDIGO CON ERROR EN ClienteSMTP.java:
if (line.charAt(3) != ' ') {
    lines = lines + "\n" + line;
    break;
}
```

Ahora mira cómo lo puso el ingeniero en la plataforma:
```java
// ✅ CÓDIGO CORRECTO:
if (line.charAt(3) == ' ') {
    lines = lines + "\n" + line;
    break;
}
```

### ¿Por qué ese simple `!=` congeló todo el programa?
1. En el protocolo SMTP, las respuestas del servidor siempre empiezan con un código numérico de 3 dígitos (por ejemplo: `220`, `250`, `354`).
2. **La regla de oro de SMTP para saber si una respuesta tiene más líneas o es la última:**
   * Si la respuesta continúa en la siguiente línea, el servidor pone un guion `-` en la posición 4 (índice 3 en Java):  
     `250-mail.ficct.uagrm.edu.bo` → posición `charAt(3)` es `'-'`.
   * Cuando es la **última línea** (o si es una respuesta de una sola línea), el servidor pone un **espacio** `' '`:  
     `250 OK` → posición `charAt(3)` es `' '`.  
     `354 Start mail input; end with <CRLF>.<CRLF>` → posición `charAt(3)` es `' '`.
3. Al enviar `DATA\r\n`, el servidor responde:
   `354 Start mail input...` (donde en la posición 3 hay un **espacio**).
4. Como tu código decía `if (line.charAt(3) != ' ') break;`:
   * Como sí había un espacio, la condición fue **falsa**, ¡así que **NO HIZO EL BREAK**!
   * El ciclo `while (true)` continuó y ejecutó `in.readLine()` pidiendo otra línea.
5. **El Deadlock (Bloqueo Mutuo):**
   * El servidor ya terminó de responder y está esperando que **tú** le envíes el contenido del correo.
   * Tu programa en Java se quedó esperando en `in.readLine()` a que el **servidor** hable primero.
   * **Resultado:** Ambos se quedaron mirándose en silencio eternamente. ¡El programa se colgó!

> [!IMPORTANT]
> Para solucionar esto en `ClienteSMTP.java`, la condición en `getMultiline` debe ser:
> `if (line.charAt(3) == ' ') { ... break; }`  
> O mejor aún: como la respuesta a `DATA` es **una sola línea** (`354`), ¡simplemente puedes leerla con `entrada.readLine()` en lugar de `getMultiline(entrada)`!

---

## 2. Los Saltos de Línea: `\r` y `\n` desmitificados

Esta es una de las mayores dudas en redes.

### 2.1. ¿Qué significan exactamente?
* `\r` = **Carriage Return (CR)** (Retorno de carro, ASCII 13). En las antiguas máquinas de escribir, regresaba el cabezal al inicio de la línea.
* `\n` = **Line Feed (LF)** (Salto de línea, ASCII 10). Hacía girar el rodillo hacia abajo para pasar a la siguiente línea.
* `\r\n` = **CRLF** (ambos juntos).

### 2.2. ¿Solo es para que en consola se lea mejor?
**¡NO! En absoluto.**  
En la consola local de tu computadora da igual, pero en el cable de red es **vital**:
* El estándar oficial de Internet para SMTP (**RFC 5321**) estipula formalmente:  
  > *"Los comandos SMTP son secuencias de caracteres terminadas obligatoriamente por `<CRLF>` (`\r\n`)"*.
* El servidor de correo de la FICCT/TecnoWeb va leyendo byte tras byte que tú le mandas por el socket. El servidor **no ejecuta nada** hasta que ve llegar la combinación exacta `\r\n`.
* Si le mandas `MAIL FROM: evansbv@gmail.com` sin `\r\n`, el servidor piensa que tu dedo sigue en el teclado y que todavía vas a escribir más letras. Se queda esperando y nunca te va a responder.

### 2.3. ¿Cuándo colocar cuál?
* **Al final de CADA comando SMTP:** Siempre debes colocar `\r\n`.  
  Ejemplo: `"HELO servidor\r\n"`, `"QUIT\r\n"`.
* **¿Por qué a veces ves solo `\n`?**  
  Muchos servidores modernos basados en Linux son tolerantes y si les mandas solo `\n` lo aceptan, pero **no te confíes**. La buena práctica de ingeniería de software en redes es usar siempre **`\r\n`**.

---

## 3. ¿Qué hace `getMultiline(BufferedReader in)` línea por línea?

Veamos la función completa con la lógica correcta:

```java
static protected String getMultiline(BufferedReader in) throws IOException {
    String lines = "";
    while (true) {
        String line = in.readLine();
        if (line == null) {
            // El servidor cortó la conexión abruptamente
            throw new IOException("S : Server unawares closed the connection.");
        }
        if (line.charAt(3) == ' ') {
            lines = lines + "\n" + line;
            // Era la última línea de la respuesta, salimos del ciclo
            break;
        }           
        // Si no tenía espacio (tenía un guion '-'), acumulamos y seguimos leyendo
        lines = lines + "\n" + line;
    }       
    return lines;
}
```

### ¿Por qué existe este método?
Comandos como `EHLO` devuelven una lista larga de características soportadas por el servidor:
```text
250-mail.ficct.uagrm.edu.bo
250-PIPELINING
250-SIZE 10240000
250-VRFY
250-ETRN
250 8BITMIME
```
Si usas un simple `entrada.readLine()`, solo leerías la primera línea (`250-mail...`). Las demás se quedarían flotando en el buffer y romperían tus siguientes lecturas.

`getMultiline` hace lo siguiente:
1. `while (true)`: Un bucle infinito que lee línea por línea.
2. `if (line == null)`: Si el servidor cerró la conexión, lanza un error en vez de que el programa falle con un `NullPointerException`.
3. `if (line.charAt(3) == ' ')`: Revisa el 4to carácter (índice 3). 
   * En `250-PIPELINING`: el carácter en la posición 3 es `'-'`, lo que significa: *"vienen más líneas"*.
   * En `250 8BITMIME`: el carácter en la posición 3 es `' '`, lo que significa: *"esta es la última línea"*. Al ver el espacio, añade la línea al acumulador y ejecuta `break;` para salir del ciclo.
4. `return lines;`: Devuelve todas las líneas unidas como un solo texto para poder imprimirlas en pantalla.

---

## 4. Análisis de la Línea 63: El envío del Correo (`SUBJECT:...`)

En tu código viste esta línea:
```java
COMMAND = "SUBJECT: DEMO \r\n" + "ENVIO\n" + "VIA SOCKETS\r\n" + ".\r\n";
salida.writeBytes(COMMAND);
```

### ¿Qué significa cada parte de esta cadena?
Cuando le dijiste al servidor `DATA\r\n` y este te respondió `354`, entraste al **modo de redacción**. A partir de ahí, todo lo que envíes se considera parte del mensaje de correo.

Un correo electrónico estándar se compone de dos secciones:
1. **Encabezados (Headers):** Metadatos del correo.
   * `SUBJECT: DEMO \r\n` → Define el asunto que verá el usuario en su bandeja de entrada.
2. **Cuerpo (Body):** El texto del mensaje.
   * `"ENVIO\n"` y `"VIA SOCKETS\r\n"` → Es el contenido que redactaste.
3. **El Fin del Mensaje:** `".\r\n"`
   * **¿Cómo sabe el servidor que terminaste de escribir el correo?**  
     A través de una regla universal de SMTP: **Un punto solitario en una línea propia (`\r\n.\r\n`)**.
   * Cuando el servidor ve un punto solo en la línea, sabe que la carta terminó, la guarda en el buzón y vuelve al modo normal de comandos respondiendo `250 2.0.0 Ok: queued as ...`.

---

## 5. El Cierre de Flujos: ¿Por qué se cierran `salida`, `entrada` y `socket`?

Al final del bloque `try` encontramos:
```java
salida.close();
entrada.close();
socket.close();
```

### ¿Qué hace cada uno y por qué es obligatorio?
1. `salida.close()`:
   * Antes de cerrarse, vacía cualquier dato que haya quedado atrapado en memoria intermedia (*flush*).
   * Le avisa al sistema operativo que ya no vas a emitir más bytes por ese canal.
2. `entrada.close()`:
   * Libera el buffer en memoria RAM (`BufferedReader`) que estaba reservado para recibir texto.
3. `socket.close()`:
   * **Cierra formalmente la conexión TCP**.
   * Envía un paquete especial llamado `FIN` al servidor de correo para decirle: *"Terminamos la conversación de forma ordenada"*.
   * Libera el puerto de red en tu sistema operativo. Si no cierras los sockets en programas grandes, tu máquina se quedará sin puertos libres y el sistema se volverá inestable (*Resource Leak*).

---

## 6. Manejo de Errores: `UnknownHostException` vs `IOException` y `printStackTrace()`

En el bloque `catch` tienes dos capturas distintas:

```java
} catch (UnknownHostException e) {
    e.printStackTrace();
    System.out.println(" S : No se pudo conectar con el servidor indicado");
} catch (IOException e) {
    e.printStackTrace();
}
```

### 6.1. ¿Cuál es la diferencia entre los dos errores?
* **`UnknownHostException` (Host Desconocido):**
  * Ocurre cuando el sistema de nombres de dominio (**DNS**) no puede convertir el nombre que pusiste (por ejemplo `"mail.ficct.uagrm.edu.bo"`) en una dirección IP numérica.
  * **Causas típicas:** Escribiste mal el nombre del servidor (ej. `mail.fictt...`), o tu computadora no tiene conexión a internet / no tiene configurado un servidor DNS.
* **`IOException` (Input/Output Exception):**
  * Es un error más general durante la transmisión o recepción de datos.
  * **Causas típicas:** El servidor existe y tiene IP, pero el puerto 25 está cerrado; el servidor se apagó en medio de la conversación; se cayó tu red Wi-Fi mientras enviabas el correo; o el servidor rechazó tu conexión por el firewall.

### 6.2. ¿Qué es `e.printStackTrace()`?
* En español significa *"Imprimir el rastreo de la pila de llamadas"*.
* Cuando ocurre un error en Java, el lenguaje anota exactamente:
  1. Qué tipo de error fue (la clase de la excepción).
  2. El mensaje explicativo del error.
  3. **El archivo y el número exacto de línea** donde ocurrió el fallo, y qué métodos llamaron a qué otros métodos antes de llegar ahí.
* **Ejemplo de lo que imprime en consola:**
  ```text
  java.net.ConnectException: Connection refused
      at java.base/sun.nio.ch.Net.connect0(Native Method)
      at java.base/sun.nio.ch.Net.connect(Net.java:579)
      at ClienteSMTP.<init>(ClienteSMTP.java:29)
      at ClienteSMTP.main(ClienteSMTP.java:90)
  ```
  Al leer eso, sabes al instante: *"Ah, el error ocurrió en `ClienteSMTP.java` en la línea 29 cuando intentó hacer `new Socket()`"*. Es la herramienta principal para depurar fallos.

---

## 7. Tabla Resumen del Diálogo SMTP (El Paso a Paso Completo)

| Paso | Quién habla | Qué envía | Significado |
| :---: | :---: | :--- | :--- |
| **0** | **Servidor** | `220 mail.ficct.uagrm.edu.bo ESMTP ...` | *"Hola, soy el servidor de correos y estoy listo para escucharte."* |
| **1** | **Cliente** | `HELO mail.ficct.uagrm.edu.bo\r\n` (o `EHLO`) | *"Hola servidor, me presento."* |
| **2** | **Servidor** | `250 mail.ficct.uagrm.edu.bo` | *"Hola, te reconozco y acepto hablar contigo."* |
| **3** | **Cliente** | `MAIL FROM: <evansbv@gmail.com>\r\n` | *"El correo lo envía esta persona."* |
| **4** | **Servidor** | `250 2.1.0 Ok` | *"Remitente válido, continúa."* |
| **5** | **Cliente** | `RCPT TO: <grupo01sa@ficct.uagrm.edu.bo>\r\n` | *"El correo va dirigido a esta casilla."* |
| **6** | **Servidor** | `250 2.1.5 Ok` | *"Destinatario aceptado."* |
| **7** | **Cliente** | `DATA\r\n` | *"Ahora te voy a pasar el contenido de la carta."* |
| **8** | **Servidor** | `354 End data with <CR><LF>.<CR><LF>` | *"Adelante, escribe. Cuando termines, pon un punto solo."* |
| **9** | **Cliente** | `SUBJECT: Asunto\r\n\r\nHola mundo\r\n.\r\n` | Envío de encabezados, cuerpo y el **punto final**. |
| **10** | **Servidor** | `250 2.0.0 Ok: queued as ...` | *"Mensaje recibido y puesto en cola para entrega."* |
| **11** | **Cliente** | `QUIT\r\n` | *"Adiós, cerremos la sesión."* |
| **12** | **Servidor** | `221 2.0.0 Bye` | *"Hasta luego."* (Se corta la conexión). |
