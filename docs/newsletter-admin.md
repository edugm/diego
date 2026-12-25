# Administración de la newsletter

Este panel permite iniciar sesión y crear, editar y eliminar artículos con título,
imagen y texto enriquecido. Los artículos guardados aparecen en el listado público
de la página principal. No envía correos, no hay registro público ni gestión de roles.

## Preparación

1. Instala las dependencias con `composer install` y habilita las extensiones PHP
   `pdo_mysql`, `dom`, `mbstring` y `fileinfo`.
2. Crea una base de datos MySQL con `utf8mb4` y un usuario con permisos sobre ella.
   Importa [newsletter.sql](../database/newsletter.sql) una sola vez. Por ejemplo:

   ```sh
   mysql -u usuario -p nombre_de_base_de_datos < database/newsletter.sql
   ```

   Si ya tenías instalada una versión anterior sin `newsletter_image_chunks`,
   importa únicamente [newsletter-image-chunks.sql](../database/newsletter-image-chunks.sql)
   con un usuario que pueda crear tablas. Conserva los artículos e imágenes
   existentes; no vuelvas a importar el esquema completo.

   Si la instalación es anterior a las páginas de artículos, importa también
   [newsletter-article-slugs.sql](../database/newsletter-article-slugs.sql)
   una sola vez. Después de configurar la conexión del paso 3, ejecuta
   `php scripts/newsletter-backfill-slugs.php` para asignar URL a los artículos
   existentes. El script puede ejecutarse de nuevo de forma segura.

   Si la instalación es anterior al formulario de suscripción, importa una vez
   [newsletter-subscribers.sql](../database/newsletter-subscribers.sql) con un
   usuario que pueda crear tablas.

3. Configura `DB_NAME`, `DB_USER` y `DB_PASSWORD`, y `DB_HOST`/`DB_PORT` o
   `DB_SOCKET`, mediante variables de entorno. Para desarrollo local también
   puedes añadirlas a `.env.local`; consulta [.env.example](../.env.example).
   No subas contraseñas al repositorio.
4. Crea cada usuario desde una terminal de confianza:

   ```sh
   php scripts/newsletter-create-user.php admin@example.com
   ```

   El programa pide la contraseña por entrada estándar y esta **se muestra al
   escribirla**. Debe tener entre 12 y 72 bytes. No hay recuperación de
   contraseña en el panel; para recuperar el acceso, crea otro usuario mediante
   este comando o actualiza el hash con `password_hash` desde un entorno seguro.

5. Abre `/admin/login.php`. En producción, sirve todo el panel exclusivamente
   por HTTPS. Si HTTPS termina en un proxy, configura `NEWSLETTER_HTTPS=1` para
   que la cookie de sesión sea segura.

En App Engine, configura la conexión a Cloud SQL y sus credenciales en el entorno
del servicio. Para una conexión Unix, usa `DB_SOCKET=/cloudsql/PROYECTO:REGION:INSTANCIA`
y configura el acceso del servicio a la instancia. Las sesiones y las imágenes
se guardan en MySQL, no en el disco efímero. Mantén las credenciales fuera de
`app.yaml` y usa el mecanismo de secretos del despliegue. El `app.yaml` actual
no configura un controlador frontal para el panel: antes de desplegarlo en el
entorno estándar PHP 8 de App Engine hay que configurar el enrutamiento y la
entrega de sus archivos CSS y JavaScript. Esta integración de despliegue no
está incluida en el panel.

## Entorno de prueba local

En esta máquina se ha configurado la base `movent_newsletter_pruebas` en el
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

El MySQL compartido de esta máquina tiene actualmente `max_allowed_packet` de
1 MB. Las imágenes nuevas se almacenan en fragmentos para admitir los 4 MB del
panel sin cambiar el límite del servidor ni reiniciarlo.

## Límites y funcionamiento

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
  La configuración efectiva del servidor puede prevalecer sobre ella. El panel
  ajusta los fragmentos de imagen al `max_allowed_packet` de la conexión MySQL.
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
  títulos repetidos reciben un sufijo numérico. No hay borradores: el texto y las
  imágenes son públicos en cuanto se guardan. Las dos versiones usan actualmente
  el mismo contenido; solo cambia el idioma de la navegación y el formulario.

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
Para comprobar la interacción AJAX y los mensajes de éxito y error, ejecuta
`node tests/newsletter_signup_ui.js`.
