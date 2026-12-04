<?php
/* PARAISOS — recibe los eventos de uso que manda nav.js (vistas de página,
   toques a WhatsApp y a «Llamar», cotizaciones y formularios enviados).
   Solo acepta peticiones del propio sitio; no responde datos. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/admin/inc/nucleo.php';
require_once dirname(__DIR__) . '/admin/inc/uso.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit;
}

$host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
$origen = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
$sitio = isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? (string) $_SERVER['HTTP_SEC_FETCH_SITE'] : '';
if (($origen !== '' && parse_url($origen, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host))
  || ($sitio !== '' && $sitio !== 'same-origin')) {
  http_response_code(403);
  exit;
}

$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
if (es_robot($ua) || admin_visitando()) {
  http_response_code(204);
  exit;
}

$ev = json_decode((string) file_get_contents('php://input', false, null, 0, 1000), true);
if (is_array($ev)) {
  uso_registrar($ev, $ua, $host);
}
http_response_code(204);
