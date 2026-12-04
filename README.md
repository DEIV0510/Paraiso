# PARAISOS, agencia de viajes en Mocoa, Putumayo

Sitio estático de PARAISOS - Agencia de Viajes & Turismo (RNT 84258).
En vivo: https://viajesparaisos.com/

HTML, CSS y JavaScript sin build ni dependencias. Todas las cotizaciones
terminan en WhatsApp (+57 315 734 7306). Un panel en `/admin` (PHP, sin base
de datos) cambia textos, contacto, tarifas, colores y secciones, y muestra
cuánta gente usa la página.

## Páginas

- `index.html`: inicio. Hero con video, destinos y cruceros, Putumayo, mapa 3D,
  cotizador de 5 pasos, servicios, quiénes somos, franja de la tienda, galería,
  preguntas frecuentes y contacto.
- `nosotros.html`: quiénes somos, misión, visión 2030, valores, políticas y
  experiencia contractual.
- `la-tienda.html`: productos artesanales y agroindustriales del Putumayo, sin
  precios (se preguntan por WhatsApp).
- `el-piqueteadero.html`: oculto. `.htaccess` lo redirige al inicio.

## Archivos

```
css/fonts.css            fuentes autoalojadas (Montserrat, Poppins, Playfair Display)
css/styles.css           tokens, base, header, cinta, hero, pie
css/components.css       secciones y componentes
js/nav.js                header, menú, cinta, barra fija del celular, anclas (3 páginas)
js/main.js               datos de destinos (PARAISOS_DATA), chips y panel del mapa, galería, formulario, video (inicio)
js/colombia-map-3d.js    mapa 3D (Three.js r128 desde cdnjs con SRI, se carga al acercarse; dibuja solo cuando algo cambia)
js/wizard.js             cotizador de 5 pasos
assets/fonts/            woff2, solo latín
assets/images/           WebP con srcset (galeria/w480|w960|w1400, tienda), logo en 130/260/390 px
assets/videos/           hero-bg-h-1920 (pantallas grandes o retina), hero-bg-h-1600 (resto),
                         hero-bg-t-810 (tableta vertical) y hero-bg-v-720 (celular), cada uno
                         en H.264 y AV1 (-av1). Fuentes: 2 tomas de Pixabay (356820 y 356815),
                         bucle de 14 s
assets/data/             colombia.geo.json simplificado
api/online.php           total de visitas (contador fijo y panel) y personas con la página abierta
api/evento.php           recibe visitas y toques a WhatsApp, Llamar y Cotizar (estadísticas)
api/tema.php             hoja con los colores elegidos en el panel
pagina.php               sirve las 3 páginas con los ajustes del panel aplicados
admin/                   panel de administración (admin/inc no se puede abrir desde la web)
css/aviso.css            página de «Volvemos pronto» del modo mantenimiento
dev-router.php           solo local: imita el .htaccess con php -S (no se publica)
```

### Contador de visitas

`#visitas` («1.234 visitas a la página») es un recuadro fijo abajo a la
izquierda en las 3 páginas: se ve al subir o bajar (el header se esconde al
bajar), para que quien entra vea que la página tiene tráfico. En el inicio va
a la derecha del botón de pausa del video; en celular es una pestaña pegada
al borde de abajo o encima de la barra «Llamar / Cotizar». En el inicio el
número también está dentro de «Déjanos tu comentario». El total también
está fijo en la barra superior del panel y primero en «Uso de la página».

Cuenta todas las páginas vistas (inicio, Nosotros y Tienda) desde que se
empezó a contar, el 2026-12-04. Cada página vista la anota `api/evento.php`
(sin robots, sin las visitas de quien tiene el panel abierto y con un tope de
400 por conexión al día) y suma 1 en `/home/viajespa/paraisos-data/uso/total.json`.
Si ese archivo falta, se rearma con las estadísticas de cada mes.

En el panel, «Diseño y secciones» lo apaga o elige desde cuántas visitas
aparece («Mostrar el contador de visitas desde», 0 = siempre), para no
mostrar números pequeños.

`js/nav.js` manda un latido a `api/online.php` cada 25 s mientras la pestaña
está a la vista (y avisa al cerrarla). El PHP guarda quién latió en el último
minuto en `online.json` (personas ahora, para el panel) y responde el total y
si ya llegó al mínimo. Todo sin cookies ni datos personales (cada navegador
manda un id aleatorio; la IP solo se usa resumida con un hash que cambia cada
día).

### Reseñas de Google

Ficha de PARAISOS en Google Maps: place_id `ChIJKZOBz4SyKI4RbcGT10h5JYs`
(cid 10026553499171668333), constante `GOOGLE_PLACE_ID` en
`admin/inc/nucleo.php`. El 2026-12-04 tenía 1 reseña (5 estrellas, sin texto).

- **Bloque «Déjanos tu comentario»** del inicio, después de «Quiénes somos»
  (siempre visible; se apaga en «Diseño y secciones»):
  - «Deja tu comentario en Google» abre la ventana de Google para calificar a
    PARAISOS (`https://search.google.com/local/writereview?placeid=…`): la
    reseña queda publicada en la ficha de Google, con la cuenta de Google de
    quien la escribe. Ninguna página puede publicar en Google por otra
    persona, así que no hay formulario propio.
  - El número de visitas (`#visitasResenas`, lo pone `nav.js` con el mismo
    total y mínimo del contador). Mientras está en pantalla, el contador fijo
    se esconde para no repetirse (`html.visitas-en-pantalla`).
  - `pagina.php` llena `<!--r:resumen-->` (calificación y número de la ficha)
    y `<!--r:lista-->` (hasta 6 reseñas con nombre, estrellas, mes y texto)
    con lo que el dueño copia en el panel («Reseñas de Google»). Las reseñas
    nuevas llegan a Google solas; para que salgan como tarjetas aquí, se copian.
- **Pedir reseñas**: el panel muestra el mismo enlace con un botón para
  copiarlo y mandarlo por WhatsApp a cada cliente. También está en el
  contacto del inicio («Reseñas en Google · Escribe tu reseña»).
- «Ver en Google Maps» del contacto y `hasMap` de los datos para Google llevan
  `query_place_id`, así abren la ficha del negocio y no solo la dirección.
  `sameAs` incluye el enlace de la ficha.

Las reseñas se copian a mano a propósito: la API de Google (Places) pide una
cuenta de Google Cloud con facturación y no deja guardar reseñas en el sitio.
No se marcan con `aggregateRating`: Google no muestra estrellas para reseñas
del propio negocio.

## Panel de administración

https://viajesparaisos.com/admin/ (Google no lo indexa). Secciones:

- **Uso de la página**: visitantes, páginas vistas, toques a WhatsApp y a
  «Llamar», cotizaciones, de dónde llegan (Google, Facebook, Instagram...),
  celular o computador, en qué parte tocan WhatsApp y qué destinos cotizan.
  Hoy, 7, 30 o 90 días. Sin cookies ni datos personales; no cuenta robots ni
  las visitas de quien tiene el panel abierto.
- **Textos y contacto**: portada del inicio, WhatsApp y teléfono, correos,
  dirección (y su enlace a Maps), horario y Facebook, en las 3 páginas y en los
  datos para Google.
- **Tarifas y cinta**: tarifas «desde» (vacío = «Precio por WhatsApp») en
  tarjetas, mapa, cotizador y Putumayo; frases de la cinta superior.
- **Reseñas de Google**: enlace para pedir reseñas a los clientes y las
  reseñas reales que salen en el inicio (ver «Reseñas de Google» arriba).
- **Diseño y secciones**: 4 colores de marca (no deja guardar combinaciones
  ilegibles), encender o apagar cinta, contador de visitas, mapa, cotizador,
  servicios, quiénes somos, reseñas, tienda, galería, preguntas, botón de WhatsApp y
  barra del celular, y desde cuántas visitas aparece el contador.
- **Mantenimiento**: aviso de «Volvemos pronto» con WhatsApp (código 503).
- **Historial**: copia de cada cambio (las últimas 40) y «volver todo a como
  estaba al principio».
- **Contraseña**.

Cómo funciona: `.htaccess` manda `/`, `nosotros.html` y `la-tienda.html` a
`pagina.php`, que lee el HTML y aplica los ajustes sobre marcas en comentarios
(`<!--s:galeria-->`, `<!--e:hero_titulo-->`, `<!--t:huila-->`,
`<!--l:cinta-->`; `<!--r:resumen-->` y `<!--r:lista-->` van vacías y las
llena el panel). Sin
ajustes, la página sale idéntica al archivo, y si algo
falla sirve el HTML tal cual. **Si editas los HTML a mano, no borres esas
marcas.** Los datos de contacto se cambian buscando el texto original exacto.

Los datos viven fuera de `public_html`, en `/home/viajespa/paraisos-data`:
`ajustes.json`, `historial/`, `admin.json` (solo el hash de la contraseña),
`sesiones/`, `intentos.json` y `uso/` (un archivo por mes).

Seguridad: contraseña con `password_hash`, sesión con cookie `HttpOnly`,
`Secure` y `SameSite=Strict` (se cierra tras 4 h sin uso o 12 h en total),
token en cada formulario, 5 intentos fallidos = 15 min de espera (se duplica),
y más de 40 fallos en una hora cierran la entrada 1 h para todos.

**Primera vez o contraseña olvidada**: la contraseña solo se puede crear en
las 3 horas siguientes a un «Deploy HEAD Commit». Si se olvida: en el
Administrador de archivos del cPanel borra `/home/viajespa/paraisos-data/admin.json`,
haz «Deploy HEAD Commit» y entra a `/admin` para crear una nueva. Los ajustes
y las estadísticas no se pierden.

## Probar en local

Con PHP: `php -S localhost:8080 dev-router.php` y abrir http://localhost:8080
(el router imita el `.htaccess`: panel, ajustes y contador). Para no escribir
datos de prueba fuera del proyecto, antes `set PARAISOS_DATA=%TEMP%\paraisos-data`.
Sin PHP también sirve `npx serve .` (sin panel ni contador). El mapa necesita
servidor: con `file://` no carga.

## Datos que se repiten

- Tarifas «desde»: tarjetas de `#viajes` en `index.html`, `PARAISOS_DATA` en
  `js/main.js` y la cinta superior de las 3 páginas.
- Preguntas frecuentes: `#faq` y el JSON-LD `FAQPage` del `<head>` de
  `index.html` deben decir lo mismo.
- Dirección, teléfono, correos, horario y RNT: `#contacto`, pie de las 3
  páginas y JSON-LD de las 3 páginas.

El panel cambia todo eso a la vez al servir la página (los archivos no se
tocan); si lo cambias a mano en el HTML, hazlo en todos los lugares.

Por confirmar con el cliente: el horario (lunes a sábado, 8:00 a. m. a
7:00 p. m.) y el pueblo indígena que falta en la lista de 15.

## Caché y versiones

`.htaccess` guarda `css/`, `js/` y las fuentes un año (`immutable`), el resto de
`assets/` siete días y los HTML sin caché. Por eso:

- Cada vez que cambie un CSS o JS, sube el `?v=AAAAMMDD` en los `<link>` y
  `<script>` de las 3 páginas antes de publicar. Si publicas dos veces el mismo
  día, agrega una letra (`20261024b`).
- Si cambia una fuente, una foto o el video, usa un nombre de archivo nuevo.

## Publicación

El sitio vive en el hosting cPanel de viajesparaisos.com (usuario `viajespa`).
cPanel clona este repositorio de GitHub con «Git Version Control» en
`/home/viajespa/repositories/paraiso`. Para publicar un cambio:

1. Commit y push a `main` en GitHub.
2. En cPanel > Git Version Control > Manage > Pull or Deploy: «Update from
   Remote» y después «Deploy HEAD Commit».

`.cpanel.yml` copia a `public_html` solo las páginas, `pagina.php`,
`robots.txt`, `sitemap.xml`, `.htaccess`, `css/`, `js/`, `assets/`, `api/` y
`admin/`: las herramientas locales (`dev-router.php`, `start-server.*`,
`extract-favicon.ps1`, este README) no se publican.
`.htaccess` fuerza `https://viajesparaisos.com` (sin www), redirige El
Piqueteadero, define la caché y bloquea `php.ini`.

El sitio ya no usa Vercel: el proyecto `paraisosagencia` se borró el
2026-11-13 y paraisosagencia.vercel.app dejó de existir.

## Seguridad

`.htaccess` envía HSTS, `X-Frame-Options: DENY`, `Permissions-Policy` (sin
cámara, micrófono, ubicación, pagos ni sensores) y una CSP estricta: solo
archivos propios, Three.js de cdnjs (con SRI), el GeoJSON de respaldo de
gist.githubusercontent.com y los 2 `<script>` en línea autorizados por hash
(el que marca `html.js` en las 3 páginas y el que elige el póster del video en
`index.html`). No hay estilos ni eventos en línea ni imágenes `data:`.

Si cambias o agregas un `<script>` en línea, recalcula su hash y ponlo en la
CSP del `.htaccess`, o el navegador lo bloqueará:

```
node -e "const s=require('fs').readFileSync('index.html','utf8');for(const m of s.matchAll(/<script>([\s\S]*?)<\/script>/g))console.log('sha256-'+require('crypto').createHash('sha256').update(m[1]).digest('base64'))"
```

Pendiente del dueño: verificación en dos pasos y contraseñas fuertes en el
cPanel y en GitHub.
