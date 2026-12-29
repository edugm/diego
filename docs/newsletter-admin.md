# Administración de la newsletter

Este panel permite consultar solicitudes de contacto y crear, editar y eliminar artículos con título,
imagen, texto enriquecido, fecha de publicación y estado de publicación. Solo los
artículos publicados aparecen en la web. El envío de campañas se realiza desde
un proceso CLI independiente. No hay registro público ni gestión de roles.

## Preparación

1. Instala las dependencias con `composer install` y habilita las extensiones PHP
   `pdo_mysql`, `dom`, `mbstring`, `fileinfo` y `gd` (con soporte JPEG, PNG y WebP).
2. Crea una base de datos MySQL con `utf8mb4` y un usuario con permisos sobre ella.
   Importa [newsletter.sql](../database/newsletter.sql) una sola vez. Por ejemplo:

   ```sh
   mysql -u usuario -p nombre_de_base_de_datos < database/newsletter.sql
   ```

   Si la instalación es anterior a las páginas de artículos, importa también
   [newsletter-article-slugs.sql](../database/newsletter-article-slugs.sql)
   una sola vez. Después de configurar la conexión del paso 3, ejecuta
   `php scripts/newsletter-backfill-slugs.php` para asignar URL a los artículos
   existentes. El script puede ejecutarse de nuevo de forma segura.

   Si la instalación es anterior al formulario de suscripción, importa una vez
   [newsletter-subscribers.sql](../database/newsletter-subscribers.sql) con un
   usuario que pueda crear tablas.

   Si la instalación es anterior al proceso diario de newsletter, importa una
   vez [newsletter-daily-runs.sql](../database/newsletter-daily-runs.sql).
   Después importa una vez
   [newsletter-daily-campaigns.sql](../database/newsletter-daily-campaigns.sql).
   Si las tablas de ejecuciones ya existen, importa solo la segunda migración.

   Si la instalación es anterior al registro de contactos, importa una vez
   [contact-requests.sql](../database/contact-requests.sql) **antes** de
   desplegar esta versión para poder guardar las solicitudes de contacto.

   Si la tabla de contactos ya existe con nombre y email, importa una vez
   [contact-requests-remove-personal-data.sql](../database/contact-requests-remove-personal-data.sql).
   Esta migración elimina de forma irreversible esos datos de la tabla. Pon la
   web y el panel en mantenimiento y aplica la migración junto al despliegue:
   las versiones anterior y nueva requieren esquemas distintos.

   En una instalación existente sin fecha ni estado de publicación, haz una
   copia de seguridad e importa una vez
   [newsletter-publication.sql](../database/newsletter-publication.sql), con la
   web y el panel en mantenimiento y antes de desplegar esta versión. Los
   artículos existentes quedan publicados con su fecha de creación; las nuevas
   instalaciones ya incluyen estos campos en el esquema.

   En una instalación existente sin campos de traducción, importa una vez
   [newsletter-translations.sql](../database/newsletter-translations.sql)
   **antes** de desplegar esta versión. Añade `title_en` y `body_en` vacíos sin
   modificar el contenido existente.

3. Configura `DB_NAME`, `DB_USER` y `DB_PASSWORD`, y `DB_HOST`/`DB_PORT` o
   `DB_SOCKET`, mediante variables de entorno. Para desarrollo local también
   puedes añadirlas a `.env.local`; consulta [.env.example](../.env.example).
   No subas contraseñas al repositorio.
4. En una instalación existente, sigue las instrucciones de migración de
   imágenes de abajo antes de activar esta versión.
5. Crea cada usuario desde una terminal de confianza:

   ```sh
   php scripts/newsletter-create-user.php admin@example.com
   ```

   El programa pide la contraseña por entrada estándar y esta **se muestra al
   escribirla**. Debe tener entre 12 y 72 bytes. No hay recuperación de
   contraseña en el panel; para recuperar el acceso, crea otro usuario mediante
   este comando o actualiza el hash con `password_hash` desde un entorno seguro.

6. Abre `/admin/login.php`. En producción, sirve todo el panel exclusivamente
   por HTTPS. Si HTTPS termina en un proxy, configura `NEWSLETTER_HTTPS=1` para
   que la cookie de sesión sea segura.

Las imágenes se guardan en `uploads/newsletter/`, una carpeta persistente
excluida de Git. PHP necesita permisos de lectura, escritura y borrado en ella
y permiso para crearla si aún no existe. No la sobrescribas en los despliegues.
Incluye tanto esta carpeta como MySQL en las copias de seguridad. Las sesiones
siguen guardándose en MySQL. Este almacenamiento no es apto para el disco
efímero de App Engine sin un volumen persistente compartido.

## Newsletter diaria

El proceso [newsletter-daily.php](../scripts/newsletter-daily.php)
selecciona los artículos con fecha igual al día de MySQL y `published = false`.
Prepara un resumen con todos ellos por idioma, usando castellano cuando falta una
traducción. Los artículos ya publicados no se incluyen.

Antes de programarlo:

1. Configura `BREVO_NEWSLETTER_API_KEY` con una clave independiente de la del
   formulario, con permisos para campañas de email y contactos. El remitente
   opcional `BREVO_NEWSLETTER_FROM_EMAIL` debe estar verificado en Brevo; si
   falta, se usa el remitente del formulario. El nombre se configura con
   `BREVO_NEWSLETTER_FROM_NAME` y por defecto es `Movent`.
2. Crea en Brevo dos listas vacías con los nombres exactos `Newsletter ES` y
   `Newsletter EN`. Son exclusivas de este proceso: no gestiones sus contactos
   manualmente salvo para corregir incidencias con el cron detenido.
   Si contienen direcciones que no corresponden a los suscriptores locales de
   ese idioma, el proceso se detiene sin enviar.
3. Configura y comprueba la página de baja de Brevo. Cada resumen incluye su
   enlace de baja global. Brevo conserva las bajas; no elimines sus contactos
   bloqueados ni los vuelvas a suscribir manualmente sin consentimiento. La
   base local conserva las suscripciones y no recibe las bajas de Brevo.
4. Comprueba los requisitos de privacidad y los límites y validación de la
   cuenta de Brevo. El sandbox del formulario **no se aplica** a estas campañas:
   ejecutar el proceso puede enviar correos reales.

El proceso sincroniza las altas locales sin desbloquear contactos y respeta las
bajas de Brevo. Si una persona está dada de baja en una lista y activa en la
otra, se detiene para evitar enviarle por accidente. No elimina contactos
ajenos de las listas: informa del problema para su revisión.

La publicación manual sigue disponible. El panel publica inmediatamente los
artículos nuevos con fecha de hoy, por lo que estos no entrarán en el resumen
salvo que se desmarquen antes de que pase el cron.

El proceso crea una campaña por idioma con suscriptores activos. Primero crea
los borradores y después solicita su envío. Solo publica los artículos cuando
Brevo confirma que todas las campañas de esa ejecución están en estado `sent`.
Consulta el estado durante un minuto; si aún están en cola, las comprueba de
nuevo en la siguiente ejecución. Una campaña pendiente bloquea el envío de otra
para no modificar sus listas antes de que termine; si pasa al día siguiente,
los artículos del día anterior no se recuperan para enviar.

El día se obtiene de MySQL. Un bloqueo y un registro diario evitan ejecuciones
simultáneas y nuevos envíos del mismo día. No se incluyen artículos añadidos
después de una ejecución completada. Si no hay suscriptores activos, no se
publican los artículos. Si una petición queda en estado incierto o una campaña
se suspende, el proceso requiere revisión manual y no la reenvía. Consulta sus
identificadores y estados en `newsletter_daily_campaigns` y en Brevo antes de
tomar medidas: un fallo de conexión no demuestra que la campaña no se enviara.
El estado `sent` de Brevo no garantiza la entrega en todas las bandejas.

Con todo configurado, un ejemplo de cron diario en un servidor Unix es:

```cron
0 8 * * * /usr/bin/php /ruta/al/proyecto/scripts/newsletter-daily.php >> /ruta/privada/newsletter-cron.log 2>&1
```

Adapta las rutas y revisa la zona horaria del servidor y de MySQL. El usuario
del cron necesita PHP CLI con `pdo_mysql` y `curl`, acceso a la configuración,
a la base y a Brevo; protege el archivo de registro.

## Migración de imágenes existentes

1. Haz una copia de seguridad de MySQL y de `uploads/newsletter/`, si existe.
2. Pon la web y el panel en mantenimiento y detén cualquier proceso que escriba
   artículos. Mantén el mantenimiento hasta terminar la migración y el despliegue.
3. Configura la conexión a la base existente y comprueba que PHP CLI tiene GD y
   que puede escribir en `uploads/newsletter/`. El usuario de MySQL necesita
   permisos `ALTER` y `DROP`, además de los permisos habituales.
4. Ejecuta `php scripts/newsletter-migrate-images.php`. El script copia y verifica
   los originales, genera las miniaturas y guarda ambas rutas. Solo después de
   verificar todos los archivos elimina las columnas binarias y la tabla de
   fragmentos. Si falla, corrige el error y vuelve a ejecutarlo; las imágenes
   originales se conservan en la base hasta superar la verificación.
5. Comprueba los artículos y despliega esta versión antes de quitar el mantenimiento.
   Para volver a la versión anterior después de la migración, restaura la copia
   de seguridad de la base y los archivos correspondientes.

## Entorno de prueba local

En esta máquina se ha configurado la base `movent_studio` en el
MySQL de XAMPP, con un usuario de base de datos dedicado y un administrador de
prueba. La configuración de conexión está en `.env.local`, que no se versiona.
Estos datos son exclusivamente para desarrollo y no deben usarse en producción.

Para volver a iniciar el panel después de detener el servidor PHP, comprueba que
MySQL está iniciado en XAMPP y ejecuta desde la raíz del proyecto:

```powershell
php -d upload_max_filesize=4M -d post_max_size=5M -S 127.0.0.1:18087 -t . router.php
```

Accede a `http://127.0.0.1:18087/admin/login.php`. El servidor de desarrollo solo
escucha en el equipo local; ciérralo con `Ctrl+C` cuando ya no lo necesites.
Si el puerto ya está en uso, usa otro puerto tanto en el comando como en la URL.

## Límites y funcionamiento

- La sección **Contactos** del panel muestra las solicitudes en una tabla de
  20 filas por página, ordenadas por recepción, de la más reciente a la más
  antigua. Incluye clase, nivel, día de la semana y fecha elegida, franja y
  momento de recepción; no almacena nombre ni email. Cada solicitud se guarda
  independientemente del envío a Brevo.
  Con JavaScript ambas peticiones se
  realizan en paralelo y se espera a que terminen antes de mostrar el resultado
  del email. Si falla el guardado, se registra el error sin afectar al envío ni
  al resultado mostrado. Si falla el envío, la solicitud puede quedar guardada y
  un nuevo intento puede crear otra entrada. También se guardan las
  solicitudes realizadas en modo sandbox, aunque Brevo no envíe ningún correo.
  Revisa la información de privacidad y los plazos de conservación aplicables.
- La portada permite suscribirse por AJAX, tras aceptar recibir la newsletter.
  La tabla `newsletter_subscribers` guarda el email, el idioma y la fecha de
  suscripción; los correos repetidos no crean registros adicionales. Todavía
  no hay confirmación por correo ni gestión de suscriptores en el panel. Las
  bajas de campañas se gestionan en Brevo, no se borran de la tabla local. Revisa
  la información de privacidad y los requisitos legales aplicables.
- Las imágenes son obligatorias al crear un artículo y opcionales al editarlo.
  Se aceptan JPEG, PNG y WebP de hasta 4 MB y 40 megapíxeles. El servidor PHP
  debe permitir `upload_max_filesize=4M` y `post_max_size=5M`; se incluye una
  configuración en el directorio del panel para servidores que admitan `.user.ini`.
  La configuración efectiva del servidor puede prevalecer sobre ella.
  Al guardar una imagen se crea una miniatura JPEG de 433 × 244 píxeles, con
  recorte centrado y fondo blanco para las transparencias. Se usa en los listados
  públicos y del panel; la página del artículo conserva la imagen original.
  Al reemplazar una imagen o borrar un artículo se eliminan los archivos anteriores.
- El texto se guarda como HTML saneado, con párrafos, títulos, listas, citas,
  negrita, cursiva, subrayado y enlaces HTTP, HTTPS o mailto. Se descartan
  scripts, estilos, imágenes incrustadas y otros elementos no permitidos.
  El editor funciona con JavaScript; sin él se puede introducir HTML en el campo
  de texto y se aplican las mismas reglas de saneamiento.
- El acceso se limita a cinco intentos por email cada 15 minutos. La sesión se
  invalida al cerrar sesión y caduca según `session.gc_maxlifetime` de PHP.
- La página principal muestra los tres artículos más recientes por fecha de
  creación en una fila y oculta la sección si no hay ninguno. En móvil se puede
  deslizar la fila horizontalmente para ver los demás artículos; el siguiente
  se muestra parcialmente para indicar que hay más contenido.
  En la portada cada tarjeta muestra la imagen, el título, un extracto de hasta
  tres líneas generado a partir del texto y un enlace al artículo completo.
  Un enlace lleva al listado completo en `/blog` o `/en/blog`, que muestra cuatro
  tarjetas por fila en escritorio y dos en móvil. Cada tarjeta enlaza al artículo
  completo en `/blog/titulo` o `/en/blog/titulo`.
  La URL se asigna al crear el artículo y no cambia al editar su título; los
  títulos repetidos reciben un sufijo numérico. Al crear un artículo con fecha
  de hoy se publica inmediatamente; con fecha futura queda sin publicar.
  El proceso diario envía los artículos sin publicar de la fecha de MySQL.
  La fecha se guarda sin hora y se compara con el día de MySQL.
  No se permiten fechas anteriores a hoy al crear ni anteriores a la creación
  del artículo al editar. El estado se puede cambiar manualmente al editar.
  El título y el texto en inglés son opcionales. En `/en` se muestra cada uno si
  está relleno y, si no, su versión en castellano. La URL se genera siempre a
  partir del título en castellano.

## Prueba de integración

El script [newsletter_integration.py](../tests/newsletter_integration.py) requiere
Python 3 y un servidor PHP conectado a una **base de datos desechable** con el
esquema y un usuario de prueba creados. Configura `NEWSLETTER_TEST_URL`,
`NEWSLETTER_TEST_EMAIL` y `NEWSLETTER_TEST_PASSWORD` en el entorno y ejecuta
`python tests/newsletter_integration.py`. La prueba crea y elimina artículos,
prueba el límite de subida y registra intentos de acceso; no la ejecutes en producción.
Para comprobar específicamente el funcionamiento con `max_allowed_packet=1M`,
usa el mismo entorno desechable y ejecuta `python tests/newsletter_packet_limit.py`.
Para comprobar el listado público, ejecuta `python tests/newsletter_blog.py` con
la base desechable vacía y el mismo entorno configurado.
Para comprobar el alta, duplicados y validación de suscripciones, configura
también las variables `DB_*` hacia esa misma base y ejecuta
`python tests/newsletter_subscribe.py`.
Para comprobar el registro de contactos y su independencia de Brevo, usa una
base MySQL desechable vacía cuyo nombre contenga `test` o `prueba`, configura
sus variables `DB_*` y `CONTACT_TEST_DB=1`, y ejecuta `php -n` con la extensión
`pdo_mysql` habilitada seguido de `tests/brevo_booking.php`. La prueba crea y
elimina la tabla de contactos de esa base; no la ejecutes en producción.
Para comprobar el acceso al listado y los campos mostrados, importa el esquema
completo en otra base desechable vacía, configura sus variables `DB_*` y ejecuta
`python tests/contact_admin.py`. La prueba inicia un servidor local, crea un
usuario y una solicitud de prueba, y no envía correos.
Para comprobar la selección y publicación del proceso diario sin enviar correos,
importa el esquema completo en una base desechable vacía cuyo nombre contenga
`test` o `prueba`, configura sus variables `DB_*` y ejecuta
`php tests/newsletter_daily.php`. La prueba utiliza un transporte simulado.
Para comprobar la sincronización de contactos, las bajas y las peticiones de
campaña sin conectar a Brevo, ejecuta `php -n tests/newsletter_brevo.php`.
Para comprobar la interacción AJAX y los mensajes de éxito y error, ejecuta
`node tests/newsletter_signup_ui.js`.
Para comprobar la generación y el recorte de miniaturas, ejecuta
`php tests/newsletter_thumbnails.php` con GD habilitado.
Para probar la migración, usa una **base desechable vacía** cuyo nombre contenga
`test` o `prueba`, con el esquema actual y permisos de `ALTER`, `CREATE` y
`DROP`. Configura `DB_*` y `NEWSLETTER_MIGRATION_TEST=1` y ejecuta
`php tests/newsletter_migrate_images.php`. Esta prueba modifica
el esquema y crea y elimina artículos.
