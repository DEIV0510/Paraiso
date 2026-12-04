<?php
/* Solo para probar en local (no se publica):
     set PARAISOS_DATA=%TEMP%\paraisos-data
     php -S localhost:8080 dev-router.php
   Imita las reglas del .htaccess (las 3 páginas por pagina.php, admin/inc
   cerrado) y manda las mismas cabeceras de seguridad, CSP incluida. */
$ruta = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$ht = (string) @file_get_contents(__DIR__ . '/.htaccess');
foreach (['Content-Security-Policy', 'X-Frame-Options', 'X-Content-Type-Options', 'Referrer-Policy', 'Permissions-Policy'] as $h) {
  if (preg_match('/Header always set ' . preg_quote($h, '/') . ' "([^"]+)"/', $ht, $m)) {
    header($h . ': ' . $m[1]);
  }
}

if (preg_match('#^/admin/inc(/|$)#', $ruta) || preg_match('#/(dev-router\.php|\.htaccess|\.cpanel\.yml)$#', $ruta)) {
  http_response_code(403);
  return true;
}
if (preg_match('#^/el-piqueteadero(\.html)?$#', $ruta)) {
  header('Location: /', true, 302);
  return true;
}
$paginas = ['/' => 'index', '/index.html' => 'index', '/nosotros.html' => 'nosotros', '/la-tienda.html' => 'la-tienda'];
if (isset($paginas[$ruta])) {
  $_GET['__pg'] = $paginas[$ruta];
  require __DIR__ . '/pagina.php';
  return true;
}
if ($ruta === '/admin') {
  header('Location: /admin/', true, 301);
  return true;
}
if ($ruta === '/admin/') {
  chdir(__DIR__ . '/admin');
  require __DIR__ . '/admin/index.php';
  return true;
}
return false;
