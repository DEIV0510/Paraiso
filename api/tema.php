<?php
/* PARAISOS — colores elegidos en el panel, como hoja de estilos.
   La página la pide con ?v=<huella de los colores>: cada cambio es otra
   dirección, así que se puede guardar en caché un año. */
declare(strict_types=1);

require_once dirname(__DIR__) . '/admin/inc/nucleo.php';

header('Content-Type: text/css; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');

$a = ajustes_cargar();
echo tema_css($a['colores']);
