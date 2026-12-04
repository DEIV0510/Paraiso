<?php
/* =====================================================================
   PARAISOS — núcleo del panel de administración.
   Ajustes del sitio, sesión del administrador, seguridad y utilidades.
   Los datos viven FUERA de public_html: /home/viajespa/paraisos-data
   (en local, la carpeta de la variable PARAISOS_DATA).
   Compatible con PHP 7.1 o superior.
   ===================================================================== */
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

const ADMIN_COOKIE = 'PARAISOSADM';
const ADMIN_INACTIVIDAD = 14400;      // 4 h sin usar el panel cierra la sesión
const ADMIN_DURACION = 43200;         // 12 h como máximo por sesión
const INSTALACION_VENTANA = 10800;    // 3 h tras publicar para crear la contraseña
const ROBOTS_UA = '/bot|crawl|spider|slurp|headless|lighthouse|pagespeed|preview|facebookexternalhit|whatsapp\//i';

/* ---------------------------- Archivos ---------------------------- */

function datos_dir(): string
{
  static $dir = null;
  if ($dir === null) {
    $env = getenv('PARAISOS_DATA');
    $dir = $env ? rtrim($env, '/\\') : dirname(__DIR__, 3) . '/paraisos-data';
    if (!is_dir($dir)) {
      @mkdir($dir, 0700, true);
    }
  }
  return $dir;
}

function json_leer(string $ruta, $defecto)
{
  if (!is_file($ruta)) {
    return $defecto;
  }
  $texto = @file_get_contents($ruta);
  if ($texto === false || $texto === '') {
    return $defecto;
  }
  $datos = json_decode($texto, true);
  return is_array($datos) ? $datos : $defecto;
}

/* Escribe en un archivo temporal y lo renombra: nunca queda un JSON a medias */
function json_guardar(string $ruta, array $datos): bool
{
  $dir = dirname($ruta);
  if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
    return false;
  }
  $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
  if ($json === false) {
    return false;
  }
  $tmp = $ruta . '.' . bin2hex(random_bytes(4)) . '.tmp';
  if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
    return false;
  }
  @chmod($tmp, 0600);
  if (!@rename($tmp, $ruta)) {
    @unlink($tmp);
    return false;
  }
  return true;
}

/* Clave privada del servidor (para resumir IPs): se crea una vez */
function secreto(): string
{
  $ruta = datos_dir() . '/secreto.txt';
  $s = is_file($ruta) ? trim((string) @file_get_contents($ruta)) : '';
  if (strlen($s) < 32) {
    $s = bin2hex(random_bytes(32));
    @file_put_contents($ruta, $s, LOCK_EX);
    @chmod($ruta, 0600);
  }
  return $s;
}

/* IP resumida con un hash que cambia cada día: no se guarda la IP real */
function ip_resumen(): string
{
  $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
  return substr(hash('sha256', secreto() . date('Y-m-d') . $ip), 0, 16);
}

function e($texto): string
{
  return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* mbstring casi siempre está, pero sin él el sitio no debe caerse */
function minusculas(string $t): string
{
  return function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
}

function recortar(string $t, int $n): string
{
  return function_exists('mb_substr') ? mb_substr($t, 0, $n, 'UTF-8') : substr($t, 0, $n);
}

function largo(string $t): int
{
  return function_exists('mb_strlen') ? mb_strlen($t, 'UTF-8') : strlen($t);
}

function es_robot(string $ua): bool
{
  return $ua === '' || preg_match(ROBOTS_UA, $ua) === 1;
}

/* --------------------------- Ficha de Google --------------------------- */

/* Ficha de PARAISOS en Google Maps (Cl. 11 #9-146, Mocoa). Si Google
   llegara a cambiarla, el place_id nuevo se busca con el nombre en
   developers.google.com/maps/documentation/places/web-service/place-id */
const GOOGLE_PLACE_ID = 'ChIJKZOBz4SyKI4RbcGT10h5JYs';
const RESENAS_MAX = 6;

/* Abre Google directo en la ventana para calificar */
function google_enlace_resena(): string
{
  return 'https://search.google.com/local/writereview?placeid=' . GOOGLE_PLACE_ID;
}

/* La ficha en Google Maps, con sus reseñas */
function google_enlace_ficha(): string
{
  return 'https://www.google.com/maps/search/?api=1&query=PARAISOS%20Agencia%20de%20Viajes%20Mocoa&query_place_id=' . GOOGLE_PLACE_ID;
}

/* ----------------------------- Ajustes ----------------------------- */

/* Lo que el sitio dice hoy en su HTML. Si un ajuste es igual a esto, la
   página sale tal cual está escrita. */
function ajustes_defecto(): array
{
  return [
    'contacto' => [
      'whatsapp' => '573157347306',
      'correo1' => 'gerencia.paraisos@gmail.com',
      'correo2' => 'agenciadeviajesparaisos@gmail.com',
      'direccion' => 'Calle 11 Nro 9-146, Barrio Progreso',
      'horario' => 'Lunes a sábado, 8:00 a. m. a 7:00 p. m.',
      'facebook' => 'https://www.facebook.com/viajesparaisos/',
    ],
    'inicio' => [
      'kicker' => 'Agencia de viajes en Mocoa, Putumayo',
      'titulo' => 'Más que un destino, somos territorio',
      'acento' => 'de vida',
      'subtitulo' => 'Eco planes en Putumayo, viajes nacionales e internacionales y cruceros.',
    ],
    'tarifas' => [
      'putumayo' => 999000,
      'cartagena' => 999000,
      'san-andres' => 1250000,
      'santa-marta' => 999000,
      'eje-cafetero' => null,
      'tumaco' => 680000,
      'huila' => null,
      'atacames' => 699000,
    ],
    'cinta' => [
      'Putumayo fin de semana desde $999.000',
      'Tumaco desde $680.000',
      'Atacames desde $699.000',
      'Financia tu viaje con cooperativas en convenio',
      'Colegios y universidades: descuentos con carnet',
      'Registro Nacional de Turismo 84258',
    ],
    'colores' => [
      'naranja' => '#F39A1F',
      'azul' => '#0D47A1',
      'verde' => '#8BC34A',
      'tinta' => '#0F2845',
    ],
    'secciones' => [
      'cinta' => true,
      'contador' => true,
      'mapa' => true,
      'asistente' => true,
      'servicios' => true,
      'quienes' => true,
      'resenas' => true,
      'tienda' => true,
      'galeria' => true,
      'faq' => true,
      'flotante' => true,
      'barra' => true,
    ],
    'mantenimiento' => [
      'activo' => false,
      'mensaje' => 'Estamos actualizando la página. Mientras tanto, escríbenos por WhatsApp y te atendemos.',
    ],
    // El contador de visitas de la página aparece desde este total (0 = siempre)
    'contador_minimo' => 0,
    // Reseñas reales que el dueño copia de su ficha de Google (salen como
    // tarjetas en «Déjanos tu comentario»). calificacion: '4,9' o vacía; total: 0 = sin resumen
    'resenas' => [
      'calificacion' => '',
      'total' => 0,
      'lista' => [],
    ],
  ];
}

function destinos_nombres(): array
{
  return [
    'putumayo' => 'Putumayo (fin de semana)',
    'cartagena' => 'Cartagena',
    'san-andres' => 'San Andrés',
    'santa-marta' => 'Santa Marta',
    'eje-cafetero' => 'Eje Cafetero',
    'tumaco' => 'Tumaco',
    'huila' => 'Huila',
    'atacames' => 'Atacames (Ecuador)',
  ];
}

function secciones_nombres(): array
{
  return [
    'cinta' => ['Cinta superior', 'La franja que corre arriba con tarifas y datos (en las 3 páginas).'],
    'contador' => ['Contador de visitas', 'El total de visitas: recuadro fijo abajo a la izquierda (3 páginas) y número en «Déjanos tu comentario».'],
    'mapa' => ['Mapa de destinos', 'El mapa 3D de Colombia del inicio.'],
    'asistente' => ['Cotizador', 'El asistente de 5 pasos y su enlace «Cotizar» del menú.'],
    'servicios' => ['Servicios', 'Ancestralidad, excursiones, alianzas y demás servicios.'],
    'quienes' => ['Quiénes somos (inicio)', 'El bloque del inicio. La página Nosotros sigue igual.'],
    'resenas' => ['Déjanos tu comentario', 'La sección del inicio con el botón para comentar en Google, el número de visitas y las reseñas copiadas en «Reseñas de Google».'],
    'tienda' => ['Tienda', 'La franja del inicio, el enlace del menú y la página de la tienda.'],
    'galeria' => ['Galería', 'Las fotos del inicio.'],
    'faq' => ['Preguntas frecuentes', 'También sus datos para Google.'],
    'flotante' => ['Botón redondo de WhatsApp', 'El botón fijo de la esquina en computador.'],
    'barra' => ['Barra de celular', 'Los botones fijos «Llamar» y «Cotizar» abajo en el celular.'],
  ];
}

function ajustes_ruta(): string
{
  return datos_dir() . '/ajustes.json';
}

function ajustes_cargar(): array
{
  return ajustes_normalizar(json_leer(ajustes_ruta(), []));
}

/* Ajustes guardados sobre los de fábrica, solo con claves y tipos conocidos */
function ajustes_normalizar(array $g): array
{
  $d = ajustes_defecto();
  $a = $d;
  foreach (['contacto', 'inicio', 'colores', 'mantenimiento', 'secciones'] as $grupo) {
    if (!isset($g[$grupo]) || !is_array($g[$grupo])) {
      continue;
    }
    foreach ($d[$grupo] as $k => $v) {
      if (!array_key_exists($k, $g[$grupo])) {
        continue;
      }
      $nuevo = $g[$grupo][$k];
      if (is_bool($v) && is_bool($nuevo)) {
        $a[$grupo][$k] = $nuevo;
      } elseif (is_string($v) && is_string($nuevo)) {
        $a[$grupo][$k] = $nuevo;
      }
    }
  }
  if (isset($g['tarifas']) && is_array($g['tarifas'])) {
    foreach ($d['tarifas'] as $k => $v) {
      if (array_key_exists($k, $g['tarifas'])) {
        $t = $g['tarifas'][$k];
        $a['tarifas'][$k] = (is_int($t) && $t > 0) ? $t : null;
      }
    }
  }
  if (isset($g['cinta']) && is_array($g['cinta'])) {
    $lista = [];
    foreach ($g['cinta'] as $t) {
      if (is_string($t) && trim($t) !== '') {
        $lista[] = $t;
      }
    }
    $a['cinta'] = $lista;
  }
  if (isset($g['contador_minimo']) && is_int($g['contador_minimo']) && $g['contador_minimo'] >= 0) {
    $a['contador_minimo'] = min(100000, $g['contador_minimo']);
  }
  if (isset($g['resenas']) && is_array($g['resenas'])) {
    $a['resenas'] = resenas_normalizar($g['resenas']);
  }
  $a['actualizado'] = isset($g['actualizado']) && is_string($g['actualizado']) ? $g['actualizado'] : '';
  return $a;
}

/* Reseñas guardadas: solo las completas (nombre y texto), hasta RESENAS_MAX */
function resenas_normalizar(array $r): array
{
  $n = ['calificacion' => '', 'total' => 0, 'lista' => []];
  if (isset($r['calificacion'], $r['total']) && is_string($r['calificacion']) && is_int($r['total'])
    && preg_match('/^[1-5],\d$/', $r['calificacion']) === 1 && $r['calificacion'] <= '5,0' && $r['total'] > 0) {
    $n['calificacion'] = $r['calificacion'];
    $n['total'] = min(1000000, $r['total']);
  }
  if (isset($r['lista']) && is_array($r['lista'])) {
    foreach ($r['lista'] as $x) {
      if (!is_array($x) || !isset($x['nombre'], $x['texto']) || !is_string($x['nombre']) || !is_string($x['texto'])
        || trim($x['nombre']) === '' || trim($x['texto']) === '') {
        continue;
      }
      $n['lista'][] = [
        'nombre' => recortar($x['nombre'], 60),
        'estrellas' => isset($x['estrellas']) && is_int($x['estrellas']) ? max(1, min(5, $x['estrellas'])) : 5,
        'fecha' => isset($x['fecha']) && is_string($x['fecha']) ? recortar($x['fecha'], 30) : '',
        'texto' => recortar($x['texto'], 600),
      ];
      if (count($n['lista']) === RESENAS_MAX) {
        break;
      }
    }
  }
  return $n;
}

/* Guarda los ajustes y deja copia en el historial (se conservan 40) */
function ajustes_guardar(array $a, string $nota): bool
{
  $a['actualizado'] = date('c');
  unset($a['nota']);
  if (!json_guardar(ajustes_ruta(), $a)) {
    return false;
  }
  $copia = $a;
  $copia['nota'] = $nota;
  $dir = datos_dir() . '/historial';
  json_guardar($dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.json', $copia);
  $archivos = glob($dir . '/*.json') ?: [];
  sort($archivos);
  while (count($archivos) > 40) {
    @unlink(array_shift($archivos));
  }
  return true;
}

function historial_lista(): array
{
  $archivos = glob(datos_dir() . '/historial/*.json') ?: [];
  rsort($archivos);
  $lista = [];
  foreach ($archivos as $ruta) {
    $d = json_leer($ruta, null);
    if (!is_array($d)) {
      continue;
    }
    $lista[] = [
      'id' => basename($ruta, '.json'),
      'fecha' => isset($d['actualizado']) ? (string) $d['actualizado'] : '',
      'nota' => isset($d['nota']) ? (string) $d['nota'] : '',
    ];
  }
  return $lista;
}

function historial_leer(string $id): ?array
{
  if (preg_match('/^\d{8}-\d{6}-[a-f0-9]{4}$/', $id) !== 1) {
    return null;
  }
  $d = json_leer(datos_dir() . '/historial/' . $id . '.json', null);
  return is_array($d) ? $d : null;
}

/* ----------------------------- Formatos ----------------------------- */

function precio_texto(?int $n): string
{
  return $n === null ? '' : '$' . number_format($n, 0, ',', '.');
}

/* 573157347306 → +57 315 734 7306 */
function telefono_texto(string $digitos): string
{
  if (preg_match('/^57(\d{3})(\d{3})(\d{4})$/', $digitos, $m) === 1) {
    return '+57 ' . $m[1] . ' ' . $m[2] . ' ' . $m[3];
  }
  return '+' . $digitos;
}

/* ------------------------------ Colores ------------------------------ */

function color_rgb(string $hex): array
{
  $hex = ltrim($hex, '#');
  return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function color_hex(array $rgb): string
{
  return sprintf('#%02X%02X%02X', max(0, min(255, (int) round($rgb[0]))), max(0, min(255, (int) round($rgb[1]))), max(0, min(255, (int) round($rgb[2]))));
}

/* Mezcla a con b: p = cuánto de b (0 a 1) */
function color_mezcla(string $a, string $b, float $p): string
{
  $x = color_rgb($a);
  $y = color_rgb($b);
  return color_hex([$x[0] + ($y[0] - $x[0]) * $p, $x[1] + ($y[1] - $x[1]) * $p, $x[2] + ($y[2] - $x[2]) * $p]);
}

function color_luminancia(string $hex): float
{
  $l = [];
  foreach (color_rgb($hex) as $c) {
    $c = $c / 255;
    $l[] = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
  }
  return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
}

function color_contraste(string $a, string $b): float
{
  $la = color_luminancia($a);
  $lb = color_luminancia($b);
  return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
}

/* Problemas de lectura con una combinación de colores (vacío = todo bien) */
function colores_problemas(array $c): array
{
  $p = [];
  if (color_contraste($c['naranja'], $c['tinta']) < 4.5) {
    $p[] = 'El texto de los botones (color tinta) no se lee bien sobre el naranja.';
  }
  if (color_contraste($c['tinta'], '#FFFFFF') < 4.5) {
    $p[] = 'El color tinta es muy claro: el texto no se leería sobre blanco ni el blanco sobre él.';
  }
  if (color_contraste($c['azul'], '#FFFFFF') < 4.5) {
    $p[] = 'El azul es muy claro para títulos y enlaces sobre blanco.';
  }
  return $p;
}

/* CSS con los colores elegidos (lo sirve api/tema.php) */
function tema_css(array $c): string
{
  $d = ajustes_defecto()['colores'];
  $v = [];
  if ($c['naranja'] !== $d['naranja']) {
    $v[] = '--c-orange:' . $c['naranja'];
    $v[] = '--c-orange-dark:' . color_mezcla($c['naranja'], '#000000', 0.1);
  }
  if ($c['azul'] !== $d['azul']) {
    $v[] = '--c-blue-dark:' . $c['azul'];
    $v[] = '--focus:' . $c['azul'];
    $v[] = '--c-blue-tint:' . color_mezcla($c['azul'], '#FFFFFF', 0.9);
  }
  if ($c['verde'] !== $d['verde']) {
    $v[] = '--c-green:' . $c['verde'];
  }
  if ($c['tinta'] !== $d['tinta']) {
    $v[] = '--c-text:' . $c['tinta'];
  }
  return "/* Colores del panel de administración */\n:root{" . implode(';', $v) . "}\n";
}

/* ------------------------- Sesión del admin ------------------------- */

function es_https(): bool
{
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443');
}

function sesion_iniciar(): void
{
  if (session_status() === PHP_SESSION_ACTIVE) {
    return;
  }
  $dir = datos_dir() . '/sesiones';
  if (!is_dir($dir)) {
    @mkdir($dir, 0700, true);
  }
  if (is_dir($dir) && is_writable($dir)) {
    session_save_path($dir);
  }
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  ini_set('session.gc_maxlifetime', (string) ADMIN_DURACION);
  ini_set('session.gc_probability', '1');
  ini_set('session.gc_divisor', '50');
  session_name(ADMIN_COOKIE);
  if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Strict']);
  } else {
    session_set_cookie_params(0, '/; samesite=Strict', '', es_https(), true);
  }
  session_start();
}

function admin_existe(): bool
{
  $a = json_leer(datos_dir() . '/admin.json', []);
  return isset($a['hash']) && is_string($a['hash']) && $a['hash'] !== '';
}

function admin_activo(): bool
{
  if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['admin'])) {
    return false;
  }
  $ahora = time();
  $inicio = isset($_SESSION['inicio']) ? (int) $_SESSION['inicio'] : 0;
  $ultimo = isset($_SESSION['ultimo']) ? (int) $_SESSION['ultimo'] : 0;
  if ($ahora - $ultimo > ADMIN_INACTIVIDAD || $ahora - $inicio > ADMIN_DURACION) {
    $_SESSION = [];
    return false;
  }
  $_SESSION['ultimo'] = $ahora;
  return true;
}

/* Para las páginas públicas: mira si quien visita es el admin sin crear
   sesiones para los demás visitantes */
function admin_visitando(): bool
{
  if (empty($_COOKIE[ADMIN_COOKIE]) || !admin_existe()) {
    return false;
  }
  sesion_iniciar();
  $ok = !empty($_SESSION['admin'])
    && time() - (isset($_SESSION['ultimo']) ? (int) $_SESSION['ultimo'] : 0) <= ADMIN_INACTIVIDAD;
  session_write_close();
  return $ok;
}

function admin_entrar(): void
{
  session_regenerate_id(true);
  $_SESSION = ['admin' => true, 'inicio' => time(), 'ultimo' => time(), 'csrf' => bin2hex(random_bytes(16))];
}

function admin_salir(): void
{
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
  }
  session_destroy();
}

function csrf_token(): string
{
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return (string) $_SESSION['csrf'];
}

function csrf_ok(): bool
{
  $t = isset($_POST['csrf']) ? $_POST['csrf'] : '';
  return is_string($t) && !empty($_SESSION['csrf']) && hash_equals((string) $_SESSION['csrf'], $t);
}

/* ----------------------------- Contraseña ----------------------------- */

function clave_guardar(string $clave): bool
{
  $ruta = datos_dir() . '/admin.json';
  $a = json_leer($ruta, []);
  $a['hash'] = password_hash($clave, PASSWORD_DEFAULT);
  $a['cambiada'] = date('c');
  if (empty($a['creada'])) {
    $a['creada'] = $a['cambiada'];
  }
  return json_guardar($ruta, $a);
}

function clave_verificar(string $clave): bool
{
  $a = json_leer(datos_dir() . '/admin.json', []);
  if (empty($a['hash']) || !is_string($a['hash'])) {
    return false;
  }
  if (!password_verify($clave, $a['hash'])) {
    return false;
  }
  if (password_needs_rehash($a['hash'], PASSWORD_DEFAULT)) {
    clave_guardar($clave);
  }
  return true;
}

function clave_problema(string $clave, string $repetida): string
{
  if (strlen($clave) < 10) {
    return 'La contraseña debe tener al menos 10 caracteres.';
  }
  if (strlen($clave) > 200) {
    return 'La contraseña es demasiado larga.';
  }
  if ($clave !== $repetida) {
    return 'Las dos contraseñas no coinciden.';
  }
  if (preg_match('/^(.)\1+$/', $clave) === 1 || in_array(strtolower($clave), ['paraisos123', 'contraseña123', '1234567890', 'paraisos2026'], true)) {
    return 'Esa contraseña es muy fácil de adivinar.';
  }
  return '';
}

/* La contraseña inicial solo se puede crear en las 3 horas siguientes a una
   publicación desde el cPanel (el deploy renueva la fecha de admin/index.php) */
function instalacion_abierta(): bool
{
  $t = @filemtime(dirname(__DIR__) . '/index.php');
  return $t !== false && time() - $t <= INSTALACION_VENTANA;
}

/* -------------------- Intentos de entrada fallidos -------------------- */

function intentos_ruta(): string
{
  return datos_dir() . '/intentos.json';
}

/* Segundos que faltan para poder intentar de nuevo (0 = puede) */
function intentos_espera(): int
{
  $d = json_leer(intentos_ruta(), []);
  $ahora = time();
  $ip = ip_resumen();
  $espera = 0;
  if (isset($d['ip'][$ip]['hasta'])) {
    $espera = max($espera, (int) $d['ip'][$ip]['hasta'] - $ahora);
  }
  if (isset($d['todos']['hasta'])) {
    $espera = max($espera, (int) $d['todos']['hasta'] - $ahora);
  }
  return max(0, $espera);
}

function intentos_fallo(): void
{
  $d = json_leer(intentos_ruta(), []);
  $ahora = time();
  $ip = ip_resumen();
  $r = isset($d['ip'][$ip]) && is_array($d['ip'][$ip]) ? $d['ip'][$ip] : ['n' => 0, 'desde' => $ahora];
  if ($ahora - (int) $r['desde'] > 3600) {
    $r = ['n' => 0, 'desde' => $ahora];
  }
  $r['n'] = (int) $r['n'] + 1;
  if ($r['n'] >= 5) {
    // 5 fallos: 15 min de espera, y se duplica con cada fallo extra
    $r['hasta'] = $ahora + min(86400, 900 * (2 ** ($r['n'] - 5)));
  }
  $d['ip'][$ip] = $r;
  $t = isset($d['todos']) && is_array($d['todos']) ? $d['todos'] : ['n' => 0, 'desde' => $ahora];
  if ($ahora - (int) $t['desde'] > 3600) {
    $t = ['n' => 0, 'desde' => $ahora];
  }
  $t['n'] = (int) $t['n'] + 1;
  if ($t['n'] >= 40) {
    $t['hasta'] = $ahora + 3600;   // ataque desde muchas IP: 1 h para todos
  }
  $d['todos'] = $t;
  // Limpieza de registros viejos
  foreach ($d['ip'] as $k => $v) {
    if ($ahora - (int) ($v['desde'] ?? 0) > 86400 && $ahora > (int) ($v['hasta'] ?? 0)) {
      unset($d['ip'][$k]);
    }
  }
  json_guardar(intentos_ruta(), $d);
}

function intentos_limpiar(): void
{
  $d = json_leer(intentos_ruta(), []);
  unset($d['ip'][ip_resumen()]);
  json_guardar(intentos_ruta(), $d);
}
