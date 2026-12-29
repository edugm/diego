# Administración de la newsletter

Este panel permite consultar solicitudes de contacto y crear, editar y eliminar artículos con título,
imagen, texto enriquecido, fecha de publicación y estado de publicación. Solo los
artículos publicados aparecen en la web. No envía campañas de newsletter, no hay
registro público ni gestión de roles.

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
  no hay confirmación por correo, baja automática ni gestión de suscriptores
  en el panel. Antes de enviar campañas, implementa la gestión de bajas y revisa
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
  Todavía no existe publicación automática para las fechas futuras ni envío de
  correos. La fecha se guarda sin hora y se compara con el día de MySQL.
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
Para comprobar la interacción AJAX y los mensajes de éxito y error, ejecuta
`node tests/newsletter_signup_ui.js`.
Para comprobar la generación y el recorte de miniaturas, ejecuta
`php tests/newsletter_thumbnails.php` con GD habilitado.
Para probar la migración, usa una **base desechable vacía** cuyo nombre contenga
`test` o `prueba`, con el esquema actual y permisos de `ALTER`, `CREATE` y
`DROP`. Configura `DB_*` y `NEWSLETTER_MIGRATION_TEST=1` y ejecuta
`php tests/newsletter_migrate_images.php`. Esta prueba modifica
el esquema y crea y elimina artículos.
