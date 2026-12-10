# Lunex Evidencias

Herramienta interna e **independiente** del sistema de tickets. Permite al equipo generar un enlace para que un
cliente suba fotos del error (cámara o galería), sin WhatsApp ni correo y sin crear cuenta.

El **ID del cliente** y el **número de ticket** se guardan solo como texto de referencia: no hay conexión con el CRM
ni con el sistema de tickets.

## Cómo funciona

1. Un agente entra al panel (`/login`) y crea una **Nueva solicitud** con ID del cliente, número de ticket, vigencia del
   enlace e instrucción opcional.
2. Copia el enlace (o el mensaje ya redactado).
3. El cliente abre `/e/{uuid}` en su celular (la página se abre en el idioma de su navegador si es English, हिन्दी o
   Español, y él puede cambiarlo arriba), toma o elige fotos, graba o elige un video, escribe una nota opcional y envía.
4. La solicitud pasa a **Recibida** y el agente ve las imágenes, reproduce los videos en la misma pantalla y puede descargar todo (uno a uno o en ZIP) o borrarlo.

Estados: Pendiente · Recibida · Expirada · Cancelada. El listado filtra por estado y busca por ticket o ID del cliente.

## Puesta en marcha

Requiere MySQL (Laragon). Crea las bases de datos una sola vez (la segunda es solo para las pruebas):

```powershell
mysql -uroot -e "CREATE DATABASE lunex_evidencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE lunex_evidencias_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Ajusta `DB_USERNAME` / `DB_PASSWORD` en `.env` si tu MySQL no usa `root` sin contraseña. Luego:

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan agents:create "Nombre Agente" agente@empresa.com
php artisan serve
```

No hay registro público. Los usuarios los crea un **administrador** desde el panel, en **Usuarios → Nuevo usuario**: el
sistema genera una contraseña temporal (10 caracteres, sin letras que se confundan como 0/O o 1/l), la muestra una sola
vez y el usuario debe cambiarla al entrar. El administrador también puede **restablecer la contraseña** de un
compañero (se cierra su sesión y se genera otra temporal).

El primer administrador se crea por consola, porque aún no hay nadie que pueda hacerlo desde el panel:

```powershell
php artisan agents:create "Nombre" correo@empresa.com --admin
php artisan agents:admin correo@empresa.com            # convertir a un agente existente en administrador
php artisan agents:admin correo@empresa.com --remove   # quitarle el rol (no deja quitar al último administrador)
```

La contraseña con la que se crea un agente es **temporal**: al iniciar sesión por primera vez el sistema le obliga a
elegir una nueva (mínimo 8 caracteres, con letras y números) antes de usar el panel. Lo mismo ocurre cuando se
restablece con `php artisan agents:password correo`. Para una contraseña definitiva, añade `--final` a cualquiera de los
dos comandos. Cualquier agente puede cambiarla cuando quiera haciendo clic en su nombre, arriba a la derecha.

## Decisiones de seguridad

- El enlace usa un UUID v4 no adivinable, vence (1–30 días) y se puede cancelar o extender.
- Se aceptan solo fotos (JPG, PNG, WEBP, GIF, HEIC) y videos (MP4, MOV de iPhone, WEBM, 3GP); el tipo se detecta por el
  **contenido**, no por la extensión.
- Máximo 10 archivos por solicitud, de los cuales hasta 3 pueden ser videos; 15 MB por foto y 100 MB por video; las subidas están limitadas por IP.
- Las fotos se guardan en disco **privado** (`storage/app/private/evidence`) y solo las sirve el panel con sesión iniciada,
  con `X-Content-Type-Options: nosniff`.
- El navegador del cliente reduce las fotos a 2048 px y las recodifica en JPG, lo que además elimina los datos EXIF
  (ubicación). Las capturas PNG pequeñas se conservan sin pérdida para que el texto siga legible.

## Saber si el cliente abrió el enlace

Cada solicitud muestra si el cliente ya abrió el enlace (primera y última vez, y cuántas visitas), y la lista tiene la pestaña
*Sin abrir*. Solo cuenta una persona real: no cuentan las vistas previas que generan SMS/WhatsApp/iMessage, los rastreadores, las
recargas dentro de 30 minutos ni el agente probando el enlace con su sesión iniciada.

## Seguridad: IP de la oficina y sesión

- **Solo desde la oficina.** En el menú *Seguridad* (solo administradores) se registran las IP o rangos (`203.0.113.0/24`) de los puestos
  de trabajo. Mientras la lista esté vacía no hay restricción; en cuanto hay una IP, los **agentes** solo pueden iniciar sesión
  y usar el panel desde esas conexiones. Los **administradores** entran desde cualquier lugar. La página del cliente nunca se restringe.
- **IP real del visitante.** Detrás de un proxy o CDN el servidor ve la IP del proxy, no la del agente. La pantalla *Seguridad* muestra
  la IP detectada y avisa si hay un intermediario; en ese caso define `TRUSTED_PROXIES` en `.env` (IP de los proxies separadas por coma).
  No uses `*` si el servidor también se puede alcanzar sin el proxy, porque cualquiera podría falsear su IP con una cabecera.
- **Sesión de 8 horas.** `SESSION_LIFETIME=480` (minutos sin actividad). Mientras trabajen no se les cierra la sesión; si no la usan
  por 8 horas, vuelven a iniciar. La casilla *Mantener sesión iniciada* del login la extiende más.

## Producción

- **Videos:** PHP debe permitir subidas de al menos 100 MB (`upload_max_filesize` y `post_max_size`, y un
  `max_execution_time` generoso). En Hostinger se cambia en hPanel → Avanzado → Configuración de PHP. Si el límite es
  menor, el cliente verá «El archivo es demasiado grande».
- Configurar las credenciales de MySQL del servidor y `APP_URL` con el dominio real: los enlaces se
  generan con esa URL.
- `APP_DEBUG=false`, HTTPS obligatorio (la cámara del celular lo exige en la mayoría de navegadores).
- Programar una limpieza de archivos antiguos si se quiere (hoy se conservan hasta que un agente los borre).

## Pruebas

Corren contra la base `lunex_evidencias_test` (definida en `phpunit.xml`), nunca contra la real.

```powershell
php artisan test
```
