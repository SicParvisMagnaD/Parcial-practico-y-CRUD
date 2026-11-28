# 🔐 Autenticación segura con 2FA y CRUD con Fetch en PHP

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-D22128?style=for-the-badge&logo=apache&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![OWASP](https://img.shields.io/badge/OWASP-Authentication%20Failures-1EA362?style=for-the-badge)

Proyecto de la **Ferretería El Clavo**, de la materia *Desarrollo Web VII: PHP y MySQL* (Licenciatura en Ciberseguridad, Universidad Tecnológica de Panamá).

El repositorio reúne dos partes que comparten servidor y base de código:

- **Parte A: acceso seguro con verificación en dos pasos (2FA).** Registro de usuarios, inicio de sesión con contraseña y un segundo factor con código TOTP de una app de autenticación.
- **Parte B: CRUD de productos con Fetch.** Catálogo con guardar, editar y buscar sin recargar la página, en PHP orientado a objetos con PDO.

## 📌 ¿De qué trata?

Cuando el acceso a un sistema depende solo de una contraseña, robarla basta para entrar. OWASP agrupa ese tipo de debilidades como *Identification and Authentication Failures*. Cada técnica de este proyecto cierra una puerta distinta:

| Qué se protege | Técnica | Dónde |
|---|---|---|
| **Contraseñas guardadas**: que no se puedan leer si se filtra la base | Hash Argon2id (bcrypt si el PHP no lo trae) con `password_hash()` | `ServicioHash.php` |
| **Identidad**: que la contraseña sola no alcance | TOTP (RFC 6238), código de 6 dígitos cada 30 segundos | `Totp.php`, `Base32.php` |
| **Sesión**: que no se pueda saltar un paso | Cuatro sesiones PHP independientes, cada una con su cookie | `Sesiones.php` |
| **Peticiones**: que otro sitio no actúe en nombre del usuario | Token anti-CSRF con `hash_equals()` | `TokenCsrf.php` |
| **Entradas**: que un dato malicioso no llegue a la base ni a la pantalla | Sanitización al entrar, escape al salir y consultas preparadas | `Sanitizador.php`, `RepositorioUsuarios.php` |
| **Base de datos**: limitar el daño si la aplicación es vulnerada | Usuarios MySQL con privilegios mínimos, nunca `root` | `sql/` |

## 📁 Contenido del repositorio

| Carpeta o archivo | Qué hace |
|---|---|
| `index.php` | Entrada de la parte A: manda al panel si hay sesión de acceso y al login si no. |
| `nucleo/` | Piezas transversales: `Configuracion.php` (lee `.env`), `ConexionBD.php` (PDO), `Sesiones.php`, `TokenCsrf.php`, `Respuesta.php` (salida JSON única), `arranque.php` y `arranque_api.php` (autocarga y cabecera común de los endpoints). |
| `dominio/` | Reglas del negocio: `FormularioRegistro.php`, `Sanitizador.php`, `RepositorioUsuarios.php` (todo el SQL), `ServicioHash.php`, `Totp.php` y `Base32.php`. |
| `api/` | Endpoints delgados: `disponibilidad.php`, `login.php`, `verificar_codigo.php`, `salir.php`, `hash.php` y `registrar.php`. |
| `vistas/` | Pantallas PHP: `registro.php`, `login.php`, `verificar.php`, `panel.php`, `hash.php`, `privilegios.php`, más `parciales/` con la cabecera y el pie comunes. |
| `public/` | `css/estilo.css` y los módulos JavaScript de cada pantalla (`comun.js`, `registro.js`, `login.js`, `verificar.js`, `panel.js`, `hash.js`), con `vendor/qrcode.js` para dibujar el QR sin salir del navegador. |
| `index.html`, `Modelo/`, `public/js/script.js` | Parte B (CRUD): interfaz con Bootstrap 5 y SweetAlert2, clase `Producto`, conexión y salida JSON. |
| `sql/` | Esquemas, usuarios con privilegios mínimos, consulta de privilegios y datos de prueba. |
| `.htaccess` | Apaga el listado de carpetas y bloquea el acceso web a `.env` y `.git`. Las carpetas `nucleo/`, `dominio/`, `Modelo/` y `sql/` tienen su propio `.htaccess` con `Require all denied`. |

## 🛠️ Requisitos

- Windows con **WampServer** (Apache + PHP) o **XAMPP**, con **PHP 8.1 o superior** y MySQL/MariaDB.
- Extensiones `pdo_mysql` y `mbstring` activas (vienen por defecto).
- Un navegador moderno. La parte B carga Bootstrap y SweetAlert2 por CDN, así que necesita internet.
- Una app de autenticación en el teléfono: Google Authenticator, Microsoft Authenticator o Authy.

### Verificar el algoritmo de hash disponible

`ServicioHash` usa **Argon2id** si esa compilación de PHP lo incluye y **bcrypt** si no. Para saber cuál queda activo, entra a la pantalla `vistas/hash.php` (en desarrollo): muestra el algoritmo activo en la primera línea. También puedes revisarlo desde el navegador con un `phpinfo()` y no solo desde la terminal, porque la terminal y Apache pueden usar versiones distintas de PHP.

## ⚙️ Configuración

La configuración se lee en este orden: **variable de entorno real, archivo `.env` y valores por defecto del laboratorio** (`nucleo/Configuracion.php`). XAMPP y WampServer no cargan `.env` por su cuenta, por eso la clase lo interpreta una vez por petición.

| Variable | Para qué sirve |
|---|---|
| `APP_ENV` | `desarrollo` habilita `hash.php` y `privilegios.php` sin sesión; cualquier otro valor los restringe y oculta los detalles de los errores. |
| `APP_EMISOR` | Nombre que aparece en la app de autenticación junto a la cuenta. |
| `DB_HOST`, `DB_PORT`, `DB_NAME` | Dónde está la base. |
| `DB_USER`, `DB_PASS` | Usuario de la aplicación (privilegios mínimos). |
| `DB_LECTOR_USER`, `DB_LECTOR_PASS` | Usuario de solo lectura, que solo usa la pantalla de privilegios. |

> **Ojo con el `.env`:** `Modelo/config.php` (parte B) y `nucleo/Configuracion.php` (parte A) leen el mismo archivo `.env` y las mismas llaves `DB_NAME`, `DB_USER` y `DB_PASS`. Cada parte usa su propia base (`productosdb` el CRUD y `parcial2fa_db` el 2FA), así que un `.env` con los datos de una rompe la otra. Sin `.env`, cada una usa sus valores por defecto y no hay problema.

Las contraseñas de los usuarios MySQL **no están escritas en este README**. Son valores de laboratorio y están en `sql/02_usuario_app.sql`, `sql/02_usuarios_mysql.sql` y `.env.example`; cámbialas antes de usar el proyecto fuera del laboratorio.

## 🚀 Cómo usar este repositorio

1. Clona el repositorio dentro de la carpeta `www` (WampServer) o `htdocs` (XAMPP):

   ```bash
   git clone https://github.com/<tu-usuario>/<tu-repo>.git parcial-2fa-elclavo
   ```

2. Inicia Apache y MySQL desde WampServer o XAMPP.
3. Crea las bases y los usuarios con el administrador de MySQL (en XAMPP suele ser `root` sin clave), desde la carpeta del proyecto:

   ```bash
   # Parte B (CRUD): base productosdb, usuario tienda_app y datos de prueba
   mysql -u root -p < sql/01_esquema.sql
   mysql -u root -p < sql/02_usuario_app.sql
   mysql -u root -p < sql/04_datos_prueba.sql

   # Parte A (2FA): usuarios p2fa_app (CRUD completo) y p2fa_lector (solo SELECT)
   mysql -u root -p < sql/02_usuarios_mysql.sql
   ```

   <!-- PENDIENTE: falta el script que crea la base parcial2fa_db y sus tablas `usuarios` y `factores_2fa` (el código las usa, pero ningún archivo de sql/ las crea). Agrégalo como sql/05_esquema_2fa.sql y enlázalo aquí. -->

4. Abre cada parte desde el navegador:

   ```text
   Parte A (2FA):  http://localhost/parcial-2fa-elclavo/
   Parte B (CRUD): http://localhost/parcial-2fa-elclavo/index.html
   ```

5. Orden recomendado en la parte A: `registro.php`, escanear el QR, `login.php`, `verificar.php` y `panel.php`.

Para ver los privilegios de los usuarios MySQL: `sql/03_ver_privilegios.sql` (`SHOW GRANTS FOR 'tienda_app'@'localhost';`) o la pantalla `vistas/privilegios.php`.

## 🧪 Resultados por pantalla

### 1. `registro.php`: alta de usuario y vinculación del QR

El formulario valida en el navegador y **otra vez en el servidor** (la validación del cliente es solo comodidad). Pide nombre, apellido, sexo (lista cerrada M, F, Otro), usuario, correo y contraseña con confirmación. La contraseña debe tener entre 8 y 72 caracteres, con al menos una letra y un número; el tope de 72 existe porque bcrypt ignora lo que pase de 72 bytes. Mientras el usuario escribe, `disponibilidad.php` revisa si el usuario o el correo ya existen (con pausa de 450 ms y un tope de 30 consultas por minuto por sesión, para que el endpoint no sirva de lista de cuentas).

Al terminar, la persona recibe un **secreto TOTP** de 20 bytes aleatorios (160 bits) en base32 y un QR con la URI `otpauth://` para escanearlo con su app. El QR se dibuja en el navegador con `qrcode.js`.

### 2. `login.php`: primer factor (contraseña)

Compara la contraseña con `password_verify()`. Si el usuario no existe, compara contra un **hash señuelo** para que el tiempo de respuesta sea parecido y no se pueda descubrir qué cuentas existen; el mensaje de error es el mismo en ambos casos. Tras **5 fallos** la sesión queda bloqueada **5 minutos**. Si el hash guardado es de un algoritmo viejo (`password_needs_rehash()`), se actualiza solo al iniciar sesión correctamente.

Con la contraseña correcta se crea la sesión `fase1` (vigencia de 5 minutos) y se pasa a la verificación del código.

### 3. `verificar.php`: segundo factor (código TOTP)

El código de 6 dígitos se calcula con HMAC-SHA1 sobre el contador de tiempo (intervalos de 30 s, la configuración por defecto de las apps de autenticación). Se aceptan el paso actual y los dos vecinos, para tolerar un reloj desfasado. Cada código **solo sirve una vez**: el servidor guarda el último paso aceptado en `ultimo_paso` y rechaza cualquier paso igual o menor, así que un código espiado no se puede reutilizar. Después de **5 códigos incorrectos** se destruye la fase 1 y hay que empezar de nuevo.

Si la persona nunca completó su primera verificación, la pantalla le vuelve a mostrar el QR (ya probó su contraseña). Al validar el primer código el factor queda `confirmado`.

### 4. `panel.php`: sesión de acceso

Solo abre con la sesión **`acceso`**, que se crea únicamente después de validar el código. Que `acceso` sea una sesión distinta de `fase1` es la prueba de que la fase de solicitud del código terminó bien: sin la segunda no se entra, aunque la contraseña sea correcta. El panel muestra el estado de cada sesión y cierra la sesión con `salir.php`.

| Sesión | Cookie | Para qué sirve |
|---|---|---|
| `general` | `CLAVO_GEN` | Token CSRF y contadores de intentos. |
| `registro` | `CLAVO_REGISTRO` | El registro terminó y el QR se generó. Se cierra al completar el 2FA. |
| `fase1` | `CLAVO_FASE1` | La contraseña ya fue validada; falta el código. Dura 5 minutos. |
| `acceso` | `CLAVO_ACCESO` | El código fue validado. Es la única que abre el panel. |

Todas las cookies son `HttpOnly` y `SameSite=Strict` (y `Secure` cuando hay HTTPS), y cada ascenso de nivel regenera el identificador de sesión para evitar la fijación de sesión.

### 5. `hash.php` y `privilegios.php`: utilidades de laboratorio

- **`hash.php`** genera el hash de un texto y verifica si un texto coincide con un hash pegado. Al ejecutarlo dos veces con la misma contraseña salen hashes distintos, porque cada uno lleva su propia sal.
- **`privilegios.php`** muestra los `GRANT` reales de `p2fa_app` y `p2fa_lector` e intenta un `INSERT` que no inserta nada (`WHERE 1 = 0`): el usuario de solo lectura debe aparecer como **DENEGADO**.

Ambas pantallas se abren sin sesión solo con `APP_ENV=desarrollo`; fuera de desarrollo `hash.php` exige sesión de acceso y `privilegios.php` responde 404.

### 6. Parte B: CRUD de productos (`index.html`)

Catálogo de la ferretería con **guardar, editar y buscar** sin recargar la página. Todo el tráfico pasa por el objeto `Cliente` de `script.js`: un único `fetch`, un único manejo de errores de red o de formato y un único lugar donde se usa SweetAlert. El buscador espera 350 ms después de la última tecla y descarta respuestas atrasadas para que no se pisen los resultados.

El endpoint recibe `FormData` con el campo `Accion`: `ping`, `crear` (alias `guardar`), `actualizar` (alias `modificar`), `listar` y `buscar`. Toda respuesta tiene la misma forma:

```json
{ "success": true, "message": "...", "accion": "creado", "errors": {}, "data": {}, "timestamp": "2026-11-25T10:00:00-05:00" }
```

y un header `X-Respuesta-Id` para rastrear la petición en el Inspector de Red.

**Reglas de negocio:**

- Al **registrar**, la cantidad mínima es **1** (no se da de alta mercancía inexistente).
- Al **editar**, la cantidad mínima es **0**: un producto agotado igual debe poder corregirse.
- El código se guarda en mayúsculas y no puede repetirse. La restricción `UNIQUE` de MySQL cubre el caso de dos personas guardando el mismo código a la vez (error 23000 → respuesta 409).

## 🛡️ Argon2id vs. bcrypt

| Característica | Argon2id | bcrypt |
|---|---|---|
| Diseño | Exige memoria además de tiempo de cálculo, lo que encarece los ataques con GPU | Solo exige tiempo de cálculo |
| Límite de contraseña | Sin límite práctico | 72 bytes; el resto se ignora |
| Disponibilidad en PHP | Depende de cómo se compiló PHP | Siempre disponible |
| En este proyecto | Se usa si está disponible | Respaldo automático |
| Cambio de algoritmo | `password_needs_rehash()` actualiza el hash en el siguiente login correcto | Igual |

## 🔒 Notas de seguridad

Lo que el proyecto sí hace y conviene tener presente:

- **Nada se concatena en el SQL.** Todas las consultas son preparadas, con `ATTR_EMULATE_PREPARES` apagado, y el alta de usuario y de su factor 2FA van en **una sola transacción**: o quedan las dos filas o ninguna.
- **Sanitizar al entrar, escapar al salir.** `Sanitizador` limpia y valida cada campo con una lista de formatos permitidos; todo dato que se imprime pasa por `h()` (`htmlspecialchars`) para evitar XSS. Guardar el texto ya escapado provocaría doble codificación.
- **Las contraseñas no se sanitizan.** Alterarlas cambiaría lo que la persona eligió.
- **Errores controlados.** Los endpoints apagan `display_errors` y devuelven siempre JSON; en producción el mensaje de error es genérico y el detalle va al log.
- **Un solo punto de salida JSON.** `Respuesta::enviar()` descarta cualquier salida accidental con `ob_end_clean()` para que el `.json()` del navegador nunca reciba basura.

Límites que encontré y que no hacen fallar el programa, pero sí lo debilitan:

- **El secreto TOTP se guarda en texto plano** en `factores_2fa`. El servidor necesita el valor original para recalcular los códigos, así que no se puede guardar como hash. Lo correcto sería cifrarlo con una clave que no esté en la base (por ejemplo con `sodium_crypto_secretbox()`, como en el laboratorio de Libsodium).
- **Los límites de intentos viven en la sesión.** Frenan pruebas manuales, pero quien descarte la cookie los reinicia. En producción haría falta un límite por IP o por cuenta.
- **El QR tiene un plan B externo.** Si `qrcode.js` no carga, `comun.js` pide la imagen a `api.qrserver.com`, y eso envía el secreto a un tercero dentro de la URL. Conviene quitar ese respaldo en un sistema real.
- **TOTP usa HMAC-SHA1.** No es una debilidad aquí (lo exige el estándar y las apps), pero es la razón por la que no se cambia el algoritmo.
- **Utilidades abiertas en desarrollo.** `hash.php` y `privilegios.php` no piden sesión con `APP_ENV=desarrollo`; hay que cambiarlo antes de publicar.
- **Contraseñas de laboratorio.** Las de los usuarios MySQL viven en `sql/`, `.env.example` y los valores por defecto del código. El `.env` real está en el `.gitignore` y no se sube.
- **Un solo `.env` para dos partes.** Ver la advertencia en la sección *Configuración*.

## 📚 Referencias

- [OWASP Top 10: A07:2021 Identification and Authentication Failures](https://owasp.org/Top10/A07_2021-Identification_and_Authentication_Failures/)
- [OWASP Top 10: A03:2021 Injection](https://owasp.org/Top10/A03_2021-Injection/)
- [OWASP Cross-Site Request Forgery Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)
- [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html)
- [RFC 6238: TOTP](https://datatracker.ietf.org/doc/html/rfc6238)
- [Manual de PHP: password_hash](https://www.php.net/manual/es/function.password-hash.php)
- [Manual de PHP: PDO y consultas preparadas](https://www.php.net/manual/es/pdo.prepared-statements.php)

## 👨‍💻 Autor

**Javier Vallarino** (8-1040-1488)
Licenciatura en Ciberseguridad, Facultad de Ingeniería de Sistemas Computacionales
Universidad Tecnológica de Panamá

**Facilitadora:** Ing. Irina Fong
