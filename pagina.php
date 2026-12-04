<?php
/* =====================================================================
   PARAISOS — sirve index.html, nosotros.html y la-tienda.html con los
   ajustes del panel (.htaccess manda aquí esas 3 direcciones).
   Si algo falla con los ajustes, sale la página tal cual está escrita:
   el sitio nunca se cae por el panel.
   ===================================================================== */
declare(strict_types=1);

$paginas = ['index' => 'index.html', 'nosotros' => 'nosotros.html', 'la-tienda' => 'la-tienda.html'];
$p = isset($_GET['__pg']) && is_string($_GET['__pg']) && isset($paginas[$_GET['__pg']]) ? $_GET['__pg'] : 'index';

$html = @file_get_contents(__DIR__ . '/' . $paginas[$p]);
if ($html === false) {
  http_response_code(500);
  exit('No se pudo cargar la página.');
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');

try {
  require_once __DIR__ . '/admin/inc/nucleo.php';
  require_once __DIR__ . '/admin/inc/render.php';
  $a = ajustes_cargar();

  if ($a['mantenimiento']['activo'] && !admin_visitando()) {
    http_response_code(503);
    header('Retry-After: 3600');
    header('X-Robots-Tag: noindex');
    echo render_mantenimiento($a);
    exit;
  }
  if ($p === 'la-tienda' && !$a['secciones']['tienda']) {
    header('Location: ./', true, 302);
    exit;
  }
  $html = render_aplicar($html, $a, $p);
} catch (Throwable $e) {
  error_log('PARAISOS pagina.php: ' . $e->getMessage());
}

echo $html;
