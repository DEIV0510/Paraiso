<?php
/* =====================================================================
   PARAISOS — aplica los ajustes del panel al HTML de las páginas.
   Las páginas tienen marcas (comentarios HTML) alrededor de lo editable:
     <!--s:clave-->…<!--/s:clave-->  sección que se puede apagar
     <!--e:clave-->…<!--/e:clave-->  texto editable
     <!--l:cinta-->…<!--/l:cinta-->  lista de la cinta superior
     <!--t:destino-->…<!--/t:destino-->  tarifa de un destino
   Los datos de contacto se cambian por texto exacto en todo el HTML.
   Solo se toca lo que difiere de ajustes_defecto(): sin ajustes guardados
   la página sale idéntica al archivo.
   ===================================================================== */
declare(strict_types=1);

/* Cambia el contenido entre <!--marca--> y <!--/marca--> (todas las veces) */
function marca_poner(string $html, string $marca, string $contenido): string
{
  $q = preg_quote($marca, '/');
  $r = preg_replace_callback('/<!--' . $q . '-->.*?<!--\/' . $q . '-->/s', function () use ($marca, $contenido) {
    return '<!--' . $marca . '-->' . $contenido . '<!--/' . $marca . '-->';
  }, $html);
  return $r === null ? $html : $r;
}

function marca_quitar(string $html, string $marca): string
{
  $q = preg_quote($marca, '/');
  $r = preg_replace('/<!--' . $q . '-->.*?<!--\/' . $q . '-->/s', '', $html);
  return $r === null ? $html : $r;
}

/* Clase en <html> (la cinta y la barra apagadas ajustan sus alturas en CSS) */
function html_clase(string $html, string $clase): string
{
  $r = preg_replace_callback('/<html\b([^>]*)>/', function ($m) use ($clase) {
    if (preg_match('/\sclass="([^"]*)"/', $m[1], $c) === 1) {
      return '<html' . str_replace($c[0], ' class="' . trim($c[1] . ' ' . $clase) . '"', $m[1]) . '>';
    }
    return '<html' . $m[1] . ' class="' . $clase . '">';
  }, $html, 1);
  return $r === null ? $html : $r;
}

/* Reemplazos de texto: primero dentro de los JSON-LD (con escape JSON) y
   luego en el resto del HTML (con escape HTML) */
function reemplazar_textos(string $html, array $pares): string
{
  if (!$pares) {
    return $html;
  }
  $html = (string) preg_replace_callback('/(<script type="application\/ld\+json">)(.*?)(<\/script>)/s', function ($m) use ($pares) {
    $json = $m[2];
    foreach ($pares as $viejo => $nuevo) {
      $j = json_encode($nuevo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
      // Las claves solo de dígitos (el teléfono) PHP las vuelve enteros
      $json = str_replace((string) $viejo, substr((string) $j, 1, -1), $json);
    }
    return $m[1] . $json . $m[3];
  }, $html);
  foreach ($pares as $viejo => $nuevo) {
    $html = str_replace((string) $viejo, e((string) $nuevo), $html);
  }
  return $html;
}

function render_aplicar(string $html, array $a, string $pagina): string
{
  $d = ajustes_defecto();

  /* Secciones apagadas */
  foreach ($a['secciones'] as $clave => $visible) {
    if (!$visible) {
      $html = marca_quitar($html, 's:' . $clave);
    }
  }
  if (!$a['secciones']['cinta']) {
    $html = html_clase($html, 'sin-cinta');
  }
  if (!$a['secciones']['barra']) {
    $html = html_clase($html, 'sin-barra');
  }

  /* Reseñas de Google (las copia el dueño en el panel; sin reseñas, nada) */
  if ($pagina === 'index' && $a['secciones']['resenas'] && $a['resenas']['lista']) {
    $html = marca_poner($html, 's:resenas', resenas_html($a['resenas']));
  }

  /* Portada del inicio */
  foreach (['kicker', 'titulo', 'acento', 'subtitulo'] as $k) {
    if ($a['inicio'][$k] !== $d['inicio'][$k]) {
      $html = marca_poner($html, 'e:hero_' . $k, e($a['inicio'][$k]));
    }
  }

  /* Cinta superior: las dos listas (la segunda cierra el bucle) */
  if ($a['secciones']['cinta'] && $a['cinta'] !== $d['cinta']) {
    $items = '';
    foreach ($a['cinta'] as $t) {
      $items .= "\n        <li>" . e($t) . '</li>';
    }
    $html = marca_poner($html, 'l:cinta', $items . "\n      ");
  }

  /* Tarifas «desde» */
  foreach ($a['tarifas'] as $id => $precio) {
    if ($precio === $d['tarifas'][$id]) {
      continue;
    }
    if ($precio === null) {
      $tarjeta = '<span>Tarifa</span> <strong class="is-ask">Precio por WhatsApp</strong>';
    } else {
      $tarjeta = '<span>' . ($id === 'putumayo' ? 'Fin de semana desde' : 'Desde') . '</span> <strong>' . precio_texto($precio) . '</strong>';
    }
    $html = marca_poner($html, 't:' . $id, $tarjeta);
    if ($id === 'putumayo') {
      $plan = $precio === null
        ? 'Plan fin de semana: <strong>precio por WhatsApp</strong>'
        : 'Plan fin de semana <strong>desde ' . precio_texto($precio) . '</strong>';
      $html = marca_poner($html, 't:putumayo-plan', $plan);
    }
  }

  /* Datos de contacto (en las 3 páginas, también en los datos para Google) */
  $c = $a['contacto'];
  $dc = $d['contacto'];
  $pares = [];
  if ($c['whatsapp'] !== $dc['whatsapp']) {
    $pares[telefono_texto($dc['whatsapp'])] = telefono_texto($c['whatsapp']);
    $pares[$dc['whatsapp']] = $c['whatsapp'];
  }
  foreach (['correo1', 'correo2', 'horario'] as $k) {
    if ($c[$k] !== $dc[$k]) {
      $pares[$dc[$k]] = $c[$k];
    }
  }
  if ($c['direccion'] !== $dc['direccion']) {
    $pares[$dc['direccion']] = $c['direccion'];
    $pares['calle+11+%23+9-146+barrio+progreso+mocoa+putumayo+colombia'] = urlencode(minusculas($c['direccion']) . ' mocoa putumayo colombia');
  }
  if ($c['facebook'] !== $dc['facebook']) {
    $pares[$dc['facebook']] = $c['facebook'];
  }
  $html = reemplazar_textos($html, $pares);
  if ($c['facebook'] !== $dc['facebook']) {
    // El enlace visible de #contacto muestra solo la ruta: «/viajesparaisos»
    $ruta = trim((string) parse_url($c['facebook'], PHP_URL_PATH), '/');
    $html = str_replace('>/viajesparaisos</a>', '>/' . e($ruta) . '</a>', $html);
  }
  // El horario para Google es estructurado: si cambió, se quita (mejor sin dato que con uno viejo)
  if ($c['horario'] !== $dc['horario']) {
    $html = (string) preg_replace('/,\s*"openingHoursSpecification":\s*\[\s*\{.*?\}\s*\]/s', '', $html);
  }

  /* Colores: hoja aparte (la CSP no deja estilos en línea) */
  if ($a['colores'] !== $d['colores']) {
    $v = substr(hash('sha256', json_encode($a['colores'])), 0, 10);
    $html = str_replace('</head>', '  <link rel="stylesheet" href="api/tema.php?v=' . $v . '" />' . "\n" . '</head>', $html);
  }

  /* Datos para el mapa y el cotizador (main.js los lee de aquí) */
  if ($pagina === 'index' && ($c['whatsapp'] !== $dc['whatsapp'] || $a['tarifas'] !== $d['tarifas'])) {
    $tarifas = [];
    foreach ($a['tarifas'] as $id => $precio) {
      $tarifas[$id] = precio_texto($precio);
    }
    $json = json_encode(['whatsapp' => $c['whatsapp'], 'tarifas' => $tarifas], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $bloque = '<script type="application/json" id="paraisosAjustes">' . $json . '</script>' . "\n  ";
    $pos = strpos($html, '<script src="js/nav.js');
    if ($pos !== false) {
      $html = substr_replace($html, $bloque, $pos, 0);
    }
  }

  return $html;
}

/* Sección «Opiniones en Google» del inicio. Cada reseña enlaza a la ficha
   para que cualquiera la compruebe. Todo el texto pasa por e(). */
function resenas_html(array $r): string
{
  $h = "\n  <section id=\"resenas\" class=\"resenas\" aria-labelledby=\"resTitle\">\n    <div class=\"container\">\n"
    . "      <header class=\"section-head section-head--compact resenas__head\">\n"
    . "        <h2 id=\"resTitle\" class=\"section-title\">Opiniones en Google</h2>\n";
  if ($r['total'] > 0) {
    $h .= '        <p class="resenas__resumen"><strong>' . e($r['calificacion']) . '</strong>'
      . '<svg class="icon" aria-hidden="true"><use href="#ico-star"/></svg><span class="sr-only"> de 5.</span>'
      . '<span>' . number_format($r['total'], 0, ',', '.') . ' ' . ($r['total'] === 1 ? 'reseña' : 'reseñas') . ' en Google</span></p>' . "\n";
  }
  $h .= "      </header>\n      <ul class=\"resenas__lista\">\n";
  foreach ($r['lista'] as $x) {
    $est = '';
    for ($i = 1; $i <= 5; $i++) {
      $est .= '<svg class="icon' . ($i > $x['estrellas'] ? ' is-vacia' : '') . '" aria-hidden="true"><use href="#ico-star"/></svg>';
    }
    $h .= '        <li class="resena">'
      . '<p class="resena__estrellas">' . $est . '<span class="sr-only">' . $x['estrellas'] . ' de 5 estrellas</span></p>'
      . '<blockquote class="resena__texto"><p>' . e($x['texto']) . '</p></blockquote>'
      . '<p class="resena__autor"><strong>' . e($x['nombre']) . '</strong>' . ($x['fecha'] !== '' ? '<span>' . e($x['fecha']) . '</span>' : '') . '</p>'
      . "</li>\n";
  }
  $h .= "      </ul>\n      <p class=\"resenas__acciones\">"
    . '<a class="btn btn--ghost" href="' . e(google_enlace_ficha()) . '" target="_blank" rel="noopener">Ver las reseñas en Google</a>'
    . '<a class="resenas__escribir" href="' . e(google_enlace_resena()) . '" target="_blank" rel="noopener">¿Ya viajaste con nosotros? Escribe tu reseña</a>'
    . "</p>\n    </div>\n  </section>";
  return $h;
}

/* Página de «volvemos pronto» del modo mantenimiento */
function render_mantenimiento(array $a): string
{
  $wa = $a['contacto']['whatsapp'];
  $tel = telefono_texto($wa);
  $msg = $a['mantenimiento']['mensaje'];
  return '<!DOCTYPE html>
<html lang="es-CO">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex" />
  <title>PARAISOS - Agencia de Viajes &amp; Turismo</title>
  <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32.png" />
  <link rel="stylesheet" href="css/fonts.css" />
  <link rel="stylesheet" href="css/aviso.css?v=20261204" />
</head>
<body>
  <main class="aviso">
    <img class="aviso__logo" src="assets/images/logo-paraisos-260.png" width="260" height="115" alt="PARAISOS, Agencia de Viajes &amp; Turismo" />
    <h1 class="aviso__titulo">Volvemos pronto</h1>
    <p class="aviso__texto">' . e($msg) . '</p>
    <a class="aviso__btn" href="https://wa.me/' . e($wa) . '?text=' . rawurlencode('Hola, PARAISOS. Quiero cotizar un viaje.') . '" target="_blank" rel="noopener">Escribir por WhatsApp</a>
    <p class="aviso__dato">WhatsApp ' . e($tel) . ' · ' . e($a['contacto']['direccion']) . ', Mocoa, Putumayo</p>
  </main>
</body>
</html>
';
}
