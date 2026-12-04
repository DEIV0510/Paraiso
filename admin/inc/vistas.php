<?php
/* =====================================================================
   PARAISOS — pantallas del panel (HTML). Todo texto que viene de los
   ajustes o de las estadísticas pasa por e(). Sin estilos ni scripts en
   línea: la CSP del sitio solo deja admin.css y admin.js.
   ===================================================================== */
declare(strict_types=1);

const ADMIN_VERSION = '20261204e';

function menu_admin(): array
{
  return [
    'uso' => 'Uso de la página',
    'contenido' => 'Textos y contacto',
    'tarifas' => 'Tarifas y cinta',
    'resenas' => 'Reseñas de Google',
    'diseno' => 'Diseño y secciones',
    'mantenimiento' => 'Mantenimiento',
    'historial' => 'Historial',
    'clave' => 'Contraseña',
  ];
}

function num($n): string
{
  return number_format((int) $n, 0, ',', '.');
}

function fecha_corta(string $iso): string
{
  $t = strtotime($iso);
  return $t ? date('d/m/Y g:i a', $t) : '';
}

/* ----------------------------- Esqueleto ----------------------------- */

function cabeza(string $titulo): void
{
  echo '<!DOCTYPE html>
<html lang="es-CO">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>' . e($titulo) . ' · Panel PARAISOS</title>
  <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32.png" />
  <link rel="stylesheet" href="../css/fonts.css" />
  <link rel="stylesheet" href="admin.css?v=' . ADMIN_VERSION . '" />
  <script src="admin.js?v=' . ADMIN_VERSION . '" defer></script>
</head>
';
}

function pagina_abrir(string $s, array $a): void
{
  $menu = menu_admin();
  cabeza(isset($menu[$s]) ? $menu[$s] : 'Panel');
  echo '<body class="adm">
<a class="adm-salto" href="#principal">Saltar al contenido</a>
<header class="adm-top">
  <a class="adm-top__marca" href="./">
    <img src="../assets/images/logo-paraisos-130.png" srcset="../assets/images/logo-paraisos-130.png 1x, ../assets/images/logo-paraisos-260.png 2x" width="452" height="200" alt="PARAISOS" />
    <span>Panel de administración</span>
  </a>
  <div class="adm-top__acciones">';
  // Total de ingresos en la barra fija: se ve en todo el panel al subir o bajar
  $total = uso_total();
  echo '<a class="adm-top__visitas" href="./?s=uso" title="Páginas vistas en total. Clic para ver el detalle."><strong data-total>' . num($total) . '</strong> <span data-total-txt>' . ($total === 1 ? 'visita' : 'visitas') . '</span></a>';
  if ($a['mantenimiento']['activo']) {
    echo '<a class="adm-estado" href="./?s=mantenimiento">Mantenimiento<span class="adm-estado__extra"> activo</span></a>';
  }
  echo '<a class="adm-top__ver" href="../" target="_blank" rel="noopener">Ver la página</a>
    <form method="post" action="./">
      <input type="hidden" name="csrf" value="' . e(csrf_token()) . '" />
      <button class="adm-top__salir" type="submit" name="accion" value="salir">Salir</button>
    </form>
  </div>
</header>
<div class="adm-cuerpo">
  <nav class="adm-menu" aria-label="Secciones del panel"><ul>';
  foreach ($menu as $k => $nombre) {
    echo '<li><a href="./?s=' . e($k) . '"' . ($k === $s ? ' aria-current="page"' : '') . '>' . e($nombre) . '</a></li>';
  }
  echo '</ul></nav>
  <main class="adm-main" id="principal" tabindex="-1">
';
}

function pagina_cerrar(): void
{
  echo '
  </main>
</div>
</body>
</html>
';
}

function mensajes(array $r): void
{
  if (!empty($r['msgs'])) {
    $tipo = !empty($r['ok']) ? 'ok' : 'error';
    echo '<div class="adm-msg adm-msg--' . $tipo . '" role="' . ($tipo === 'ok' ? 'status' : 'alert') . '">';
    if (!empty($r['ok'])) {
      echo '<p>' . e(implode(' ', $r['msgs'])) . '</p>';
    } else {
      echo '<p><strong>No se guardó nada.</strong> Corrige esto:</p><ul>';
      foreach ($r['msgs'] as $m) {
        echo '<li>' . e($m) . '</li>';
      }
      echo '</ul>';
    }
    echo '</div>';
  }
  if (!empty($r['avisos'])) {
    echo '<div class="adm-msg adm-msg--aviso" role="status"><ul>';
    foreach ($r['avisos'] as $m) {
      echo '<li>' . e($m) . '</li>';
    }
    echo '</ul></div>';
  }
}

function titulo(string $t, string $sub = ''): void
{
  echo '<header class="adm-head"><h1>' . e($t) . '</h1>' . ($sub !== '' ? '<p>' . e($sub) . '</p>' : '') . '</header>';
}

function form_abrir(string $s, string $accion, string $confirmar = ''): void
{
  echo '<form class="adm-form" method="post" action="./?s=' . e($s) . '"' . ($confirmar !== '' ? ' data-confirmar="' . e($confirmar) . '"' : '') . '>
  <input type="hidden" name="csrf" value="' . e(csrf_token()) . '" />
  <input type="hidden" name="accion" value="' . e($accion) . '" />';
}

function campo(string $nombre, string $etiqueta, string $valor, string $ayuda = '', string $extra = '', string $tipo = 'text'): void
{
  $id = 'f_' . $nombre;
  echo '<div class="adm-campo">
    <label for="' . e($id) . '">' . e($etiqueta) . '</label>
    <input type="' . e($tipo) . '" id="' . e($id) . '" name="' . e($nombre) . '" value="' . e($valor) . '"' . ($ayuda !== '' ? ' aria-describedby="' . e($id) . '_a"' : '') . ' ' . $extra . ' />'
    . ($ayuda !== '' ? '<p class="adm-ayuda" id="' . e($id) . '_a">' . e($ayuda) . '</p>' : '') . '
  </div>';
}

function interruptor(string $nombre, string $etiqueta, bool $marcado, string $ayuda = ''): void
{
  $id = 'f_' . $nombre;
  echo '<div class="adm-check">
    <input type="checkbox" id="' . e($id) . '" name="' . e($nombre) . '" value="1"' . ($marcado ? ' checked' : '') . ' />
    <label for="' . e($id) . '"><strong>' . e($etiqueta) . '</strong>' . ($ayuda !== '' ? '<span>' . e($ayuda) . '</span>' : '') . '</label>
  </div>';
}

/* ------------------------- Entrar e instalar ------------------------- */

function vista_acceso(string $modo, array $msgs = [], int $espera = 0): void
{
  cabeza($modo === 'crear' ? 'Crear contraseña' : 'Entrar');
  echo '<body class="adm adm--acceso">
<main class="adm-acceso">
  <img class="adm-acceso__logo" src="../assets/images/logo-paraisos-260.png" width="260" height="115" alt="PARAISOS" />';
  if ($modo === 'cerrado') {
    echo '<h1>Panel sin contraseña</h1>
  <p>Todavía no se ha creado la contraseña del panel y el plazo para crearla pasó (son 3 horas después de publicar desde el cPanel).</p>
  <p>Para abrirlo de nuevo: cPanel &gt; Git Version Control &gt; Administrar &gt; Pull or Deploy &gt; «Deploy HEAD Commit», y vuelve aquí.</p>
</main></body></html>';
    return;
  }
  echo '<h1>' . ($modo === 'crear' ? 'Crea la contraseña del panel' : 'Panel de administración') . '</h1>';
  if ($modo === 'crear') {
    echo '<p>Es la primera vez que se abre el panel. La contraseña que escribas será la única forma de entrar: guárdala en un lugar seguro.</p>';
  }
  if ($msgs) {
    echo '<div class="adm-msg adm-msg--error" role="alert"><ul>';
    foreach ($msgs as $m) {
      echo '<li>' . e($m) . '</li>';
    }
    echo '</ul></div>';
  }
  if ($espera > 0) {
    echo '<p class="adm-msg adm-msg--aviso">Por seguridad, espera ' . e((string) max(1, (int) ceil($espera / 60))) . ' min antes de volver a intentar.</p>';
  }
  echo '<form class="adm-form" method="post" action="./">
    <input type="hidden" name="csrf" value="' . e(csrf_token()) . '" />
    <input type="hidden" name="accion" value="' . ($modo === 'crear' ? 'crear' : 'entrar') . '" />';
  if ($modo === 'crear') {
    campo('nueva', 'Contraseña nueva', '', 'Mínimo 10 caracteres. Mejor una frase que puedas recordar.', 'autocomplete="new-password" required minlength="10"', 'password');
    campo('repetida', 'Repite la contraseña', '', '', 'autocomplete="new-password" required minlength="10"', 'password');
    echo '<button class="adm-btn" type="submit">Crear y entrar</button>';
  } else {
    campo('clave', 'Contraseña', '', '', 'autocomplete="current-password" required autofocus', 'password');
    echo '<button class="adm-btn" type="submit"' . ($espera > 0 ? ' disabled' : '') . '>Entrar</button>';
  }
  echo '</form>
  <p class="adm-acceso__volver"><a href="../">Volver a la página</a></p>
</main>
</body>
</html>';
}

/* ------------------------------- Uso ------------------------------- */

function etiqueta_lista(string $lista, string $k): string
{
  $mapas = [
    'paginas' => ['index' => 'Inicio', 'nosotros' => 'Nosotros', 'la-tienda' => 'Tienda'],
    'origenes' => ['google' => 'Google', 'buscadores' => 'Otros buscadores', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok', 'directo' => 'Directo o desde una app', 'otros' => 'Otros sitios web'],
    'dispositivos' => ['celular' => 'Celular', 'computador' => 'Computador', 'tableta' => 'Tableta'],
    'lugar' => ['menu' => 'Menú de arriba', 'flotante' => 'Botón redondo', 'barra' => 'Barra del celular', 'pie' => 'Pie de página', 'inicio' => 'Portada', 'viajes' => 'Tarjetas de destinos', 'putumayo' => 'Sección Putumayo', 'mapa' => 'Mapa', 'asistente' => 'Cotizador', 'servicios' => 'Servicios', 'nosotros' => 'Quiénes somos', 'faq' => 'Preguntas frecuentes', 'contacto' => 'Contacto', 'cotizar' => 'Nosotros: botón final', 'comprar' => 'Tienda: cómo comprar', 'productos' => 'Tienda: productos', 'otro' => 'Otro lugar'],
  ];
  $m = isset($mapas[$lista]) ? $mapas[$lista] : [];
  return isset($m[$k]) ? $m[$k] : $k;
}

function tabla_lista(string $titulo, array $datos, string $tipo, string $vacio, string $nota = ''): void
{
  echo '<section class="adm-caja"><h2>' . e($titulo) . '</h2>';
  if ($nota !== '') {
    echo '<p class="adm-ayuda">' . e($nota) . '</p>';
  }
  if (!$datos) {
    echo '<p class="adm-vacio">' . e($vacio) . '</p></section>';
    return;
  }
  $total = array_sum($datos);
  $max = max($datos);
  echo '<table class="adm-tabla"><tbody>';
  foreach (array_slice($datos, 0, 12, true) as $k => $v) {
    $pct = $total > 0 ? round($v * 100 / $total) : 0;
    echo '<tr><th scope="row">' . e(etiqueta_lista($tipo, (string) $k)) . '</th>'
      . '<td class="adm-tabla__barra"><progress max="' . e((string) $max) . '" value="' . e((string) $v) . '">' . e((string) $pct) . ' %</progress></td>'
      . '<td class="adm-tabla__num">' . num($v) . '</td><td class="adm-tabla__pct">' . e((string) $pct) . ' %</td></tr>';
  }
  echo '</tbody></table></section>';
}

function grafico_dias(array $serie): void
{
  $n = count($serie);
  $max = 1;
  foreach ($serie as $d) {
    $max = max($max, $d['visitantes']);
  }
  $w = 720;
  $h = 200;
  $base = 170;
  $alto = 150;
  $paso = $w / $n;
  $ancho = max(4, $paso - 6);
  echo '<svg class="adm-grafico" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-labelledby="grafTit">
    <title id="grafTit">Visitantes por día, últimos ' . $n . ' días. Máximo: ' . num($max) . '.</title>
    <line class="adm-grafico__base" x1="0" y1="' . $base . '" x2="' . $w . '" y2="' . $base . '" />';
  $i = 0;
  foreach ($serie as $fecha => $d) {
    $v = $d['visitantes'];
    $hb = $v > 0 ? max(3, round($v / $max * $alto)) : 0;
    $x = round($i * $paso + ($paso - $ancho) / 2, 1);
    $etq = date('d/m', (int) strtotime($fecha));
    echo '<g class="adm-grafico__dia' . ($i === $n - 1 ? ' es-hoy' : '') . '"><rect x="' . $x . '" y="' . ($base - $hb) . '" width="' . round($ancho, 1) . '" height="' . $hb . '"><title>' . e($etq) . ': ' . num($v) . ' visitantes, ' . num($d['vistas']) . ' páginas vistas</title></rect>';
    if ($v > 0 && $n <= 31) {
      echo '<text class="adm-grafico__valor" x="' . round($x + $ancho / 2, 1) . '" y="' . ($base - $hb - 5) . '">' . num($v) . '</text>';
    }
    if ($i % 5 === 0 || $i === $n - 1) {
      echo '<text class="adm-grafico__fecha' . ($i === 0 ? ' es-ini' : ($i === $n - 1 ? ' es-fin' : '')) . '" x="' . round($i === 0 ? $x : ($i === $n - 1 ? $x + $ancho : $x + $ancho / 2), 1) . '" y="' . ($base + 20) . '">' . ($i === $n - 1 ? 'Hoy' : e($etq)) . '</text>';
    }
    echo '</g>';
    $i++;
  }
  echo '</svg>';
}

function vista_uso(int $rango): void
{
  $r = uso_resumen($rango);
  $t = $r['total'];
  $l = $r['listas'];
  $desde = uso_desde();
  titulo('Uso de la página', $desde !== '' ? 'Se cuenta desde el ' . date('d/m/Y', (int) strtotime($desde)) . '. No se cuentan robots ni tus visitas mientras tienes el panel abierto.' : 'Todavía no hay visitas registradas: se empiezan a contar desde hoy.');

  $total = uso_total();
  echo '<div class="adm-total">
    <p class="adm-total__cifra"><strong data-total>' . num($total) . '</strong> <span data-total-txt>' . ($total === 1 ? 'visita' : 'visitas') . '</span> en total</p>
    <p class="adm-total__nota">Todas las páginas vistas' . ($desde !== '' ? ' desde el ' . e(date('d/m/Y', (int) strtotime($desde))) : '') . '. Con la página abierta en este momento: <strong data-ahora>' . num(uso_personas_ahora()) . '</strong>.</p>
  </div>';

  echo '<nav class="adm-rangos" aria-label="Periodo">';
  foreach ([1 => 'Hoy', 7 => '7 días', 30 => '30 días', 90 => '90 días'] as $k => $nombre) {
    echo '<a href="./?s=uso&amp;r=' . $k . '"' . ($k === $rango ? ' aria-current="true"' : '') . '>' . e($nombre) . '</a>';
  }
  echo '</nav>';

  $cot = $t['cot'] + $t['frm'];
  echo '<dl class="adm-cifras">
    <div><dt>Visitantes</dt><dd>' . num($t['visitantes']) . '</dd><p>personas distintas (por día)</p></div>
    <div><dt>Páginas vistas</dt><dd>' . num($t['vistas']) . '</dd><p>Inicio, Nosotros y Tienda</p></div>
    <div><dt>Toques a WhatsApp</dt><dd>' . num($t['wa']) . '</dd><p>botones y enlaces de WhatsApp</p></div>
    <div><dt>Cotizaciones armadas</dt><dd>' . num($cot) . '</dd><p>' . num($t['cot']) . ' del cotizador y ' . num($t['frm']) . ' del formulario</p></div>
    <div><dt>Toques a «Llamar»</dt><dd>' . num($t['tel']) . '</dd><p>desde el celular</p></div>
  </dl>';

  echo '<section class="adm-caja"><h2>Visitantes por día</h2>';
  grafico_dias(uso_resumen(30)['serie']);
  echo '<p class="adm-ayuda">Últimos 30 días. Pasa el mouse sobre una barra para ver el detalle.</p></section>';

  echo '<div class="adm-rejilla">';
  tabla_lista('De dónde llegan', isset($l['origenes']) ? $l['origenes'] : [], 'origenes', 'Sin datos en este periodo.', '«Directo o desde una app» incluye WhatsApp e Instagram cuando la app no dice de dónde viene la visita.');
  tabla_lista('Páginas más vistas', isset($l['paginas']) ? $l['paginas'] : [], 'paginas', 'Sin datos en este periodo.');
  tabla_lista('Dónde tocan WhatsApp', isset($l['wa_lugar']) ? $l['wa_lugar'] : [], 'lugar', 'Nadie ha tocado WhatsApp en este periodo.');
  $destinos = [];
  foreach (['cot_destino', 'frm_destino'] as $k) {
    foreach ((isset($l[$k]) ? $l[$k] : []) as $d => $v) {
      $destinos[$d] = (isset($destinos[$d]) ? $destinos[$d] : 0) + $v;
    }
  }
  arsort($destinos);
  tabla_lista('Destinos que cotizan', $destinos, 'destino', 'Nadie ha armado una cotización en este periodo.', 'Del cotizador y del formulario de contacto, al tocar «enviar por WhatsApp».');
  tabla_lista('Celular o computador', isset($l['dispositivos']) ? $l['dispositivos'] : [], 'dispositivos', 'Sin datos en este periodo.');
  if (!empty($l['sitios'])) {
    tabla_lista('Otros sitios web que traen visitas', $l['sitios'], 'sitio', '');
  }
  echo '</div>';
}

/* ------------------------- Textos y contacto ------------------------- */

function vista_contenido(array $a): void
{
  $d = ajustes_defecto();
  titulo('Textos y contacto', 'Lo que cambies aquí se ve de inmediato en la página. Las tres páginas usan los mismos datos de contacto.');
  form_abrir('contenido', 'contenido');
  echo '<fieldset class="adm-caja"><legend>Portada del inicio</legend>';
  campo('kicker', 'Línea pequeña sobre el título', $a['inicio']['kicker'], 'Original: «' . $d['inicio']['kicker'] . '»', 'maxlength="90" required');
  campo('titulo', 'Título', $a['inicio']['titulo'], 'Original: «' . $d['inicio']['titulo'] . '»', 'maxlength="100" required');
  campo('acento', 'Final del título en letra cursiva naranja', $a['inicio']['acento'], 'Original: «' . $d['inicio']['acento'] . '». Puede quedar vacío.', 'maxlength="40"');
  campo('subtitulo', 'Frase debajo del título', $a['inicio']['subtitulo'], 'Original: «' . $d['inicio']['subtitulo'] . '»', 'maxlength="200" required');
  echo '</fieldset>';

  echo '<fieldset class="adm-caja"><legend>Datos de contacto</legend>';
  campo('whatsapp', 'Número de WhatsApp y teléfono', telefono_texto($a['contacto']['whatsapp']), 'Todos los botones de WhatsApp, «Llamar» y el cotizador usan este número.', 'inputmode="tel" maxlength="30" required');
  campo('correo1', 'Correo principal', $a['contacto']['correo1'], '', 'maxlength="80" required', 'email');
  campo('correo2', 'Correo de reservas', $a['contacto']['correo2'], '', 'maxlength="80" required', 'email');
  campo('direccion', 'Dirección (sin la ciudad)', $a['contacto']['direccion'], 'Se completa sola con «Mocoa, Putumayo». También cambia el enlace a Google Maps.', 'maxlength="90" required');
  campo('horario', 'Horario de atención', $a['contacto']['horario'], '', 'maxlength="90" required');
  campo('facebook', 'Página de Facebook', $a['contacto']['facebook'], '', 'maxlength="150" required', 'url');
  echo '</fieldset>';
  echo '<div class="adm-acciones"><button class="adm-btn" type="submit">Guardar cambios</button></div></form>';
}

/* --------------------------- Tarifas y cinta --------------------------- */

function vista_tarifas(array $a): void
{
  titulo('Tarifas y cinta', 'Las tarifas «desde» salen en las tarjetas de destinos, en el mapa, en el cotizador y en la sección Putumayo.');
  form_abrir('tarifas', 'tarifas');
  echo '<fieldset class="adm-caja"><legend>Tarifas «desde» por persona</legend>
  <p class="adm-ayuda">Escribe solo el número, por ejemplo 999000. Si lo dejas vacío, el destino dice «Precio por WhatsApp».</p>
  <div class="adm-tarifas">';
  foreach (destinos_nombres() as $id => $nombre) {
    $v = $a['tarifas'][$id];
    campo('tarifa_' . $id, $nombre, $v === null ? '' : number_format($v, 0, ',', '.'), '', 'inputmode="numeric" maxlength="14" placeholder="Precio por WhatsApp" data-precio');
  }
  echo '</div></fieldset>';

  echo '<fieldset class="adm-caja"><legend>Cinta superior</legend>
  <div class="adm-campo">
    <label for="f_cinta">Frases de la cinta (una por línea, máximo 10)</label>
    <textarea id="f_cinta" name="cinta" rows="8" aria-describedby="f_cinta_a">' . e(implode("\n", $a['cinta'])) . '</textarea>
    <p class="adm-ayuda" id="f_cinta_a">Corre arriba en las 3 páginas. Si cambias una tarifa, revisa que la cinta diga lo mismo. Para quitarla, apágala en «Diseño y secciones».</p>
  </div></fieldset>';
  echo '<div class="adm-acciones"><button class="adm-btn" type="submit">Guardar cambios</button></div></form>';
}

/* -------------------------- Reseñas de Google -------------------------- */

function vista_resenas(array $a): void
{
  $r = $a['resenas'];
  titulo('Reseñas de Google', 'En el inicio, después de «Quiénes somos», está «Déjanos tu comentario»: el botón para que cualquiera escriba su reseña directo en tu ficha de Google, el número de visitas y las reseñas que copies aquí.');
  if (!$a['secciones']['resenas']) {
    echo '<p class="adm-msg adm-msg--aviso">«Déjanos tu comentario» está apagada en «Diseño y secciones»: no se ve en la página hasta que la enciendas.</p>';
  }

  echo '<section class="adm-caja"><h2>Conseguir más reseñas</h2>
  <p class="adm-ayuda">Es el mismo del botón «Deja tu comentario en Google» de la página. Mándalo por WhatsApp a cada cliente cuando termine su viaje: abre Google directo en la ventana para calificar a PARAISOS.</p>
  <div class="adm-enlace">
    <input type="text" id="f_enlace_resena" value="' . e(google_enlace_resena()) . '" readonly aria-label="Enlace para pedir reseñas" />
    <button class="adm-btn adm-btn--sec" type="button" data-copiar="f_enlace_resena">Copiar enlace</button>
  </div>
  <p class="adm-enlace__ver"><a href="' . e(google_enlace_ficha()) . '" target="_blank" rel="noopener">Ver la ficha de PARAISOS en Google Maps</a></p>
  </section>';

  form_abrir('resenas', 'resenas');
  echo '<fieldset class="adm-caja"><legend>Calificación de la ficha</legend>
  <p class="adm-ayuda">Cópiala de la ficha en Google Maps, por ejemplo 4,9 y 23 reseñas. Si dejas los dos vacíos, la página no muestra el resumen.</p>
  <div class="adm-tarifas">';
  campo('calificacion', 'Calificación (de 1 a 5)', $r['calificacion'], '', 'inputmode="decimal" maxlength="3" placeholder="4,9" autocomplete="off"');
  campo('total', 'Número de reseñas en Google', $r['total'] > 0 ? num($r['total']) : '', '', 'inputmode="numeric" maxlength="9" autocomplete="off" data-precio');
  echo '</div></fieldset>';

  echo '<fieldset class="adm-caja"><legend>Reseñas que se muestran</legend>
  <p class="adm-ayuda">Las reseñas nuevas quedan en Google; para que también salgan como tarjetas en la página, cópialas aquí. Hasta ' . RESENAS_MAX . ', tal como están en Google, con el nombre de quien la escribió: no cambies ni inventes ninguna, cualquiera puede comprobarlas. Las que en Google solo tienen estrellas no se copian. En la fecha escribe el mes y el año (Google dice «hace 2 meses»). Para quitar una, borra su nombre y su texto.</p>';
  $vacia = ['nombre' => '', 'estrellas' => 5, 'fecha' => '', 'texto' => ''];
  for ($i = 0; $i < RESENAS_MAX; $i++) {
    $x = isset($r['lista'][$i]) ? $r['lista'][$i] : $vacia;
    $n = (string) ($i + 1);
    echo '<div class="adm-resena"><h3>Reseña ' . $n . '</h3><div class="adm-resena__datos">';
    campo('nombre_' . $n, 'Nombre', $x['nombre'], '', 'maxlength="60" autocomplete="off"');
    echo '<div class="adm-campo"><label for="f_estrellas_' . $n . '">Estrellas</label><select id="f_estrellas_' . $n . '" name="estrellas_' . $n . '">';
    for ($k = 5; $k >= 1; $k--) {
      echo '<option value="' . $k . '"' . ((int) $x['estrellas'] === $k ? ' selected' : '') . '>' . $k . ' de 5</option>';
    }
    echo '</select></div>';
    campo('fecha_' . $n, 'Fecha', $x['fecha'], '', 'maxlength="30" placeholder="mes y año" autocomplete="off"');
    echo '</div><div class="adm-campo"><label for="f_texto_' . $n . '">Texto de la reseña</label><textarea id="f_texto_' . $n . '" name="texto_' . $n . '" rows="3" maxlength="600">' . e($x['texto']) . '</textarea></div></div>';
  }
  echo '</fieldset>';
  echo '<div class="adm-acciones"><button class="adm-btn" type="submit">Guardar reseñas</button></div></form>';
}

/* ------------------------ Diseño y secciones ------------------------ */

function vista_diseno(array $a): void
{
  $d = ajustes_defecto();
  titulo('Diseño y secciones', 'Colores de la marca y partes de la página que se muestran.');
  form_abrir('diseno', 'diseno');
  echo '<fieldset class="adm-caja"><legend>Colores</legend>
  <p class="adm-ayuda">El panel no deja guardar combinaciones que no se lean bien.</p>
  <div class="adm-colores">';
  $nombres = [
    'naranja' => ['Naranja', 'Botones principales y acentos.'],
    'azul' => ['Azul', 'Enlaces, detalles y el borde de foco del teclado.'],
    'verde' => ['Verde', 'Detalles decorativos: líneas y bordes.'],
    'tinta' => ['Tinta', 'Texto y fondos oscuros (portada, pie de página).'],
  ];
  foreach ($nombres as $k => $n) {
    $id = 'f_color_' . $k;
    echo '<div class="adm-color" data-color="' . e($k) . '">
      <label for="' . e($id) . '"><strong>' . e($n[0]) . '</strong><span>' . e($n[1]) . ' Original: ' . e($d['colores'][$k]) . '</span></label>
      <div class="adm-color__campos">
        <input type="color" id="' . e($id) . '_sel" value="' . e(strtolower($a['colores'][$k])) . '" aria-label="Elegir ' . e(strtolower($n[0])) . '" />
        <input type="text" id="' . e($id) . '" name="color_' . e($k) . '" value="' . e($a['colores'][$k]) . '" maxlength="7" pattern="#[0-9A-Fa-f]{6}" spellcheck="false" required />
      </div>
    </div>';
  }
  echo '</div>
  <div class="adm-muestra" id="muestra" aria-hidden="true">
    <div class="adm-muestra__oscuro"><span class="adm-muestra__titulo">Más que un destino</span><span class="adm-muestra__btn">Cotizar por WhatsApp</span></div>
    <div class="adm-muestra__claro"><span class="adm-muestra__texto">Texto de la página</span><span class="adm-muestra__enlace">Un enlace</span><span class="adm-muestra__punto"></span></div>
  </div>
  <p class="adm-msg adm-msg--aviso" id="coloresAviso" hidden></p>
  </fieldset>';

  echo '<fieldset class="adm-caja"><legend>Secciones que se muestran</legend><div class="adm-checks">';
  foreach (secciones_nombres() as $k => $n) {
    interruptor('sec_' . $k, $n[0], $a['secciones'][$k], $n[1]);
  }
  echo '</div>';
  campo('contador_minimo', 'Mostrar el contador de visitas desde', (string) $a['contador_minimo'], 'Total a partir del cual aparece en la página (hoy van ' . num(uso_total()) . '). 0 = siempre.', 'inputmode="numeric" maxlength="7" data-precio');
  echo '</fieldset>';
  echo '<div class="adm-acciones"><button class="adm-btn" type="submit">Guardar cambios</button></div></form>';

  form_abrir('diseno', 'colores_originales', '¿Volver a los colores originales de PARAISOS?');
  echo '<div class="adm-acciones"><button class="adm-btn adm-btn--sec" type="submit">Volver a los colores originales</button></div></form>';
}

/* --------------------------- Mantenimiento --------------------------- */

function vista_mantenimiento(array $a): void
{
  titulo('Mantenimiento', 'Muestra un aviso de «Volvemos pronto» con el botón de WhatsApp en lugar de la página.');
  form_abrir('mantenimiento', 'mantenimiento');
  echo '<fieldset class="adm-caja"><legend>Aviso para los visitantes</legend>';
  interruptor('activo', 'Activar el modo mantenimiento', $a['mantenimiento']['activo'], 'Tú seguirás viendo la página normal mientras tengas el panel abierto. Google no la quita de sus resultados por unas horas.');
  echo '<div class="adm-campo">
    <label for="f_mensaje">Mensaje</label>
    <textarea id="f_mensaje" name="mensaje" rows="3" maxlength="300">' . e($a['mantenimiento']['mensaje']) . '</textarea>
  </div></fieldset>';
  echo '<div class="adm-acciones"><button class="adm-btn" type="submit">Guardar</button></div></form>';
}

/* ----------------------------- Historial ----------------------------- */

function vista_historial(): void
{
  titulo('Historial', 'Cada vez que guardas, queda una copia. Puedes volver a cualquiera de las últimas 40.');
  $lista = historial_lista();
  echo '<section class="adm-caja">';
  if (!$lista) {
    echo '<p class="adm-vacio">Todavía no hay cambios guardados.</p>';
  } else {
    echo '<table class="adm-tabla adm-tabla--historial"><thead><tr><th scope="col">Fecha</th><th scope="col">Cambio</th><th scope="col"><span class="adm-oculto">Acción</span></th></tr></thead><tbody>';
    foreach ($lista as $i => $v) {
      echo '<tr><td>' . e(fecha_corta($v['fecha'])) . '</td><td>' . e($v['nota']) . ($i === 0 ? ' <em>(lo que se ve ahora)</em>' : '') . '</td><td>';
      if ($i > 0) {
        form_abrir('historial', 'restaurar', '¿Volver a la versión del ' . fecha_corta($v['fecha']) . '?');
        echo '<input type="hidden" name="version" value="' . e($v['id']) . '" /><button class="adm-btn adm-btn--sec adm-btn--chico" type="submit">Volver a esta</button></form>';
      }
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  }
  echo '</section>';
  form_abrir('historial', 'todo_original', '¿Volver TODO a como estaba la página al principio? Textos, tarifas, colores, secciones y reseñas.');
  echo '<div class="adm-acciones"><button class="adm-btn adm-btn--sec" type="submit">Volver todo a como estaba al principio</button></div></form>';
}

/* ----------------------------- Contraseña ----------------------------- */

function vista_clave(): void
{
  titulo('Contraseña', 'Cámbiala si crees que alguien más la conoce.');
  form_abrir('clave', 'clave');
  echo '<fieldset class="adm-caja"><legend>Cambiar la contraseña</legend>';
  campo('actual', 'Contraseña actual', '', '', 'autocomplete="current-password" required', 'password');
  campo('nueva', 'Contraseña nueva', '', 'Mínimo 10 caracteres.', 'autocomplete="new-password" required minlength="10"', 'password');
  campo('repetida', 'Repite la contraseña nueva', '', '', 'autocomplete="new-password" required minlength="10"', 'password');
  echo '</fieldset><div class="adm-acciones"><button class="adm-btn" type="submit">Cambiar contraseña</button></div></form>';
}
