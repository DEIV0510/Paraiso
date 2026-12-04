<?php
/* =====================================================================
   PARAISOS — lo que hace cada formulario del panel.
   Cada acción recibe los ajustes actuales y lo enviado, y devuelve:
     ['ok' => bool, 'a' => ajustes (nuevos o con lo escrito), 'msgs' => [],
      'avisos' => [], 'nota' => texto para el historial]
   Si algo no es válido no se guarda nada y la página vuelve a mostrarse
   con lo que se escribió y el error.
   ===================================================================== */
declare(strict_types=1);

function post_texto(string $clave, int $max = 300): string
{
  $v = isset($_POST[$clave]) && is_string($_POST[$clave]) ? $_POST[$clave] : '';
  $v = (string) preg_replace('/[\x00-\x1F\x7F<>]/u', ' ', $v);   // sin saltos ni etiquetas
  $v = trim((string) preg_replace('/\s+/u', ' ', $v));
  return recortar($v, $max);
}

function post_si(string $clave): bool
{
  return isset($_POST[$clave]) && $_POST[$clave] === '1';
}

function resultado(bool $ok, array $a, array $msgs = [], string $nota = '', array $avisos = []): array
{
  return ['ok' => $ok, 'a' => $a, 'msgs' => $msgs, 'nota' => $nota, 'avisos' => $avisos];
}

/* ------------------- Portada y datos de contacto ------------------- */
function accion_contenido(array $a): array
{
  $msgs = [];
  $i = [
    'kicker' => post_texto('kicker', 90),
    'titulo' => post_texto('titulo', 100),
    'acento' => post_texto('acento', 40),
    'subtitulo' => post_texto('subtitulo', 200),
  ];
  if (largo($i['kicker']) < 3) { $msgs[] = 'Escribe la línea pequeña de arriba del título.'; }
  if (largo($i['titulo']) < 3) { $msgs[] = 'Escribe el título de la portada.'; }
  if (largo($i['subtitulo']) < 3) { $msgs[] = 'Escribe la frase de debajo del título.'; }

  $c = [
    'whatsapp' => (string) preg_replace('/\D/', '', post_texto('whatsapp', 30)),
    'correo1' => strtolower(post_texto('correo1', 80)),
    'correo2' => strtolower(post_texto('correo2', 80)),
    'direccion' => post_texto('direccion', 90),
    'horario' => post_texto('horario', 90),
    'facebook' => post_texto('facebook', 150),
  ];
  // Celular colombiano sin indicativo: se agrega el 57
  if (preg_match('/^3\d{9}$/', $c['whatsapp']) === 1) {
    $c['whatsapp'] = '57' . $c['whatsapp'];
  }
  if (preg_match('/^\d{11,15}$/', $c['whatsapp']) !== 1) {
    $msgs[] = 'El número de WhatsApp no es válido. Escríbelo con el indicativo, por ejemplo 57 315 734 7306.';
  }
  foreach (['correo1' => 'principal', 'correo2' => 'de reservas'] as $k => $nombre) {
    if (filter_var($c[$k], FILTER_VALIDATE_EMAIL) === false) {
      $msgs[] = 'El correo ' . $nombre . ' no es válido.';
    }
  }
  if (preg_match('/^[\p{L}\p{N} #.,\-\/°ºª()]{5,90}$/u', $c['direccion']) !== 1) {
    $msgs[] = 'Revisa la dirección: solo letras, números y los signos # . , - / ( ).';
  }
  if (preg_match('/^[\p{L}\p{N} #.,:\-\/()]{3,90}$/u', $c['horario']) !== 1) {
    $msgs[] = 'Revisa el horario: solo letras, números y los signos . , : - / ( ).';
  }
  if (preg_match('#^https://(www\.|m\.)?facebook\.com/[A-Za-z0-9._\-]+/?$#', $c['facebook']) !== 1) {
    $msgs[] = 'El enlace de Facebook debe ser como https://www.facebook.com/viajesparaisos/';
  }

  $nuevo = $a;
  $nuevo['inicio'] = $i;
  $nuevo['contacto'] = $c;
  if ($msgs) {
    return resultado(false, $nuevo, $msgs);
  }
  return resultado(true, $nuevo, ['Textos y datos de contacto guardados. Ya se ven en la página.'], 'Textos y contacto');
}

/* ------------------------- Tarifas y cinta ------------------------- */
function accion_tarifas(array $a): array
{
  $msgs = [];
  $avisos = [];
  $nuevo = $a;
  foreach (destinos_nombres() as $id => $nombre) {
    $v = (string) preg_replace('/\D/', '', post_texto('tarifa_' . $id, 20));
    if ($v === '') {
      $nuevo['tarifas'][$id] = null;
      continue;
    }
    $n = (int) $v;
    if ($n < 10000 || $n > 99000000) {
      $msgs[] = 'La tarifa de ' . $nombre . ' no parece correcta (' . precio_texto($n) . ').';
    }
    $nuevo['tarifas'][$id] = $n;
  }

  $texto = isset($_POST['cinta']) && is_string($_POST['cinta']) ? $_POST['cinta'] : '';
  $lineas = [];
  foreach (preg_split('/\R/u', $texto) ?: [] as $l) {
    $l = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\x00-\x1F\x7F<>]/u', ' ', $l)));
    if ($l !== '') {
      $lineas[] = $l;
    }
  }
  if (!$lineas) {
    $msgs[] = 'Escribe al menos una frase para la cinta (o apágala en Diseño).';
  }
  if (count($lineas) > 10) {
    $msgs[] = 'La cinta admite hasta 10 frases.';
  }
  foreach ($lineas as $l) {
    if (largo($l) > 90) {
      $msgs[] = 'Esta frase de la cinta es muy larga (máximo 90 letras): «' . recortar($l, 40) . '…».';
    }
  }
  $nuevo['cinta'] = $lineas;
  if ($msgs) {
    return resultado(false, $nuevo, $msgs);
  }

  // ¿La cinta repite una tarifa vieja?
  $cortos = ['putumayo' => 'putumayo', 'cartagena' => 'cartagena', 'san-andres' => 'san andrés', 'santa-marta' => 'santa marta', 'eje-cafetero' => 'eje cafetero', 'tumaco' => 'tumaco', 'huila' => 'huila', 'atacames' => 'atacames'];
  foreach ($lineas as $l) {
    if (preg_match('/\$\s?([\d.]+)/', $l, $m) !== 1) {
      continue;
    }
    $precio = (int) str_replace('.', '', $m[1]);
    foreach ($cortos as $id => $corto) {
      if (strpos(minusculas($l), $corto) !== false && $nuevo['tarifas'][$id] !== $precio) {
        $avisos[] = 'La cinta dice «' . $l . '», pero la tarifa de ' . destinos_nombres()[$id] . ' es '
          . ($nuevo['tarifas'][$id] === null ? '«precio por WhatsApp»' : precio_texto($nuevo['tarifas'][$id])) . '. Revisa que digan lo mismo.';
      }
    }
  }
  return resultado(true, $nuevo, ['Tarifas y cinta guardadas. Ya se ven en la página.'], 'Tarifas y cinta', $avisos);
}

/* ------------------------- Reseñas de Google ------------------------- */
function accion_resenas(array $a): array
{
  $msgs = [];
  $nuevo = $a;
  $cal = str_replace('.', ',', post_texto('calificacion', 4));
  if (preg_match('/^[1-5]$/', $cal) === 1) {
    $cal .= ',0';
  }
  $t = (string) preg_replace('/\D/', '', post_texto('total', 12));
  $total = $t === '' ? 0 : min(1000000, (int) $t);
  if ($cal !== '' && (preg_match('/^[1-5],\d$/', $cal) !== 1 || $cal > '5,0')) {
    $msgs[] = 'La calificación debe ser un número de 1 a 5, como 4,9.';
  }
  if (($cal === '') !== ($total === 0)) {
    $msgs[] = 'Escribe la calificación y el número de reseñas de la ficha, o deja los dos vacíos.';
  }
  $lista = [];
  for ($i = 1; $i <= RESENAS_MAX; $i++) {
    $nombre = post_texto('nombre_' . $i, 60);
    $texto = post_texto('texto_' . $i, 600);
    if ($nombre === '' && $texto === '') {
      continue;
    }
    if ($nombre === '') {
      $msgs[] = 'Reseña ' . $i . ': falta el nombre de quien la escribió.';
    }
    if (largo($texto) < 3) {
      $msgs[] = 'Reseña ' . $i . ': falta el texto. Las reseñas que en Google solo tienen estrellas no se copian.';
    }
    $est = (int) post_texto('estrellas_' . $i, 1);
    $lista[] = [
      'nombre' => $nombre,
      'estrellas' => $est >= 1 && $est <= 5 ? $est : 5,
      'fecha' => post_texto('fecha_' . $i, 30),
      'texto' => $texto,
    ];
  }
  if ($total > 0 && count($lista) > $total) {
    $msgs[] = 'Copiaste ' . count($lista) . ' reseñas, pero escribiste que la ficha tiene ' . num($total) . '. Revisa el número de reseñas.';
  }
  $nuevo['resenas'] = ['calificacion' => $cal, 'total' => $total, 'lista' => $lista];
  if ($msgs) {
    return resultado(false, $nuevo, $msgs);
  }
  $avisos = [];
  if ($lista && !$a['secciones']['resenas']) {
    $avisos[] = 'La sección «Déjanos tu comentario» está apagada en «Diseño y secciones»: enciéndela para que se vea en la página.';
  }
  $ok = $lista ? 'Reseñas guardadas. Ya se ven en el inicio, en «Déjanos tu comentario».' : 'Guardado. «Déjanos tu comentario» sigue en el inicio con el botón para escribir reseñas, sin tarjetas.';
  return resultado(true, $nuevo, [$ok], 'Reseñas de Google', $avisos);
}

/* ---------------------- Colores y secciones ---------------------- */
function accion_diseno(array $a): array
{
  $msgs = [];
  $nuevo = $a;
  foreach (array_keys(ajustes_defecto()['colores']) as $k) {
    $v = strtoupper(post_texto('color_' . $k, 7));
    if (preg_match('/^#[0-9A-F]{6}$/', $v) !== 1) {
      $msgs[] = 'Un color no es válido: usa el selector o un código como #F39A1F.';
      $v = $a['colores'][$k];
    }
    $nuevo['colores'][$k] = $v;
  }
  foreach (array_keys(ajustes_defecto()['secciones']) as $k) {
    $nuevo['secciones'][$k] = post_si('sec_' . $k);
  }
  $minimo = (string) preg_replace('/\D/', '', post_texto('contador_minimo', 12));
  $nuevo['contador_minimo'] = $minimo === '' ? 0 : min(100000, (int) $minimo);
  foreach (colores_problemas($nuevo['colores']) as $p) {
    $msgs[] = $p . ' Elige un tono más oscuro o vuelve a los originales.';
  }
  if ($msgs) {
    return resultado(false, $nuevo, $msgs);
  }
  return resultado(true, $nuevo, ['Diseño guardado. Ya se ve en la página.'], 'Colores y secciones');
}

function accion_colores_originales(array $a): array
{
  $nuevo = $a;
  $nuevo['colores'] = ajustes_defecto()['colores'];
  return resultado(true, $nuevo, ['Volvieron los colores originales de PARAISOS.'], 'Colores originales');
}

/* -------------------------- Mantenimiento -------------------------- */
function accion_mantenimiento(array $a): array
{
  $nuevo = $a;
  $nuevo['mantenimiento']['activo'] = post_si('activo');
  $nuevo['mantenimiento']['mensaje'] = post_texto('mensaje', 300);
  if (largo($nuevo['mantenimiento']['mensaje']) < 10) {
    return resultado(false, $nuevo, ['Escribe el mensaje que verán los visitantes.']);
  }
  $msg = $nuevo['mantenimiento']['activo']
    ? 'Modo mantenimiento ACTIVO: los visitantes ven solo el aviso. Tú sigues viendo la página porque tienes la sesión abierta.'
    : 'Modo mantenimiento apagado: la página se ve normal.';
  return resultado(true, $nuevo, [$msg], $nuevo['mantenimiento']['activo'] ? 'Mantenimiento activado' : 'Mantenimiento apagado');
}

/* ---------------------------- Historial ---------------------------- */
function accion_restaurar(array $a): array
{
  $id = isset($_POST['version']) && is_string($_POST['version']) ? $_POST['version'] : '';
  $v = historial_leer($id);
  if ($v === null) {
    return resultado(false, $a, ['No se encontró esa versión.']);
  }
  // Pasa por la misma limpieza que los ajustes guardados
  $nuevo = ajustes_normalizar($v);
  $fecha = isset($v['actualizado']) ? date('d/m/Y g:i a', (int) strtotime((string) $v['actualizado'])) : '';
  return resultado(true, $nuevo, ['Se restauró la versión del ' . $fecha . '.'], 'Restaurada la versión del ' . $fecha);
}

function accion_todo_original(): array
{
  return resultado(true, ajustes_defecto(), ['Todo volvió a como estaba la página al principio.'], 'Todo como al principio');
}

/* ---------------------------- Contraseña ---------------------------- */
function accion_clave(): array
{
  $actual = isset($_POST['actual']) && is_string($_POST['actual']) ? $_POST['actual'] : '';
  $nueva = isset($_POST['nueva']) && is_string($_POST['nueva']) ? $_POST['nueva'] : '';
  $repetida = isset($_POST['repetida']) && is_string($_POST['repetida']) ? $_POST['repetida'] : '';
  if (!clave_verificar($actual)) {
    intentos_fallo();
    return ['ok' => false, 'msgs' => ['La contraseña actual no es correcta.']];
  }
  $p = clave_problema($nueva, $repetida);
  if ($p !== '') {
    return ['ok' => false, 'msgs' => [$p]];
  }
  if (!clave_guardar($nueva)) {
    return ['ok' => false, 'msgs' => ['No se pudo guardar la contraseña. Intenta de nuevo.']];
  }
  return ['ok' => true, 'msgs' => ['Contraseña cambiada.']];
}
