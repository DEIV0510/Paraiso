<?php
/* =====================================================================
   PARAISOS — estadísticas de uso para el panel.
   Sin cookies ni datos personales: cada navegador tiene un id aleatorio
   (el mismo del contador de personas) y la IP solo se usa resumida con un
   hash diario, para que una conexión no infle los números. No se cuentan
   robots ni las visitas del administrador con la sesión abierta.
   Archivos: paraisos-data/uso/AAAA-MM.json (totales por día) e
   ids-AAAA-MM-DD.txt (ids del día, para contar visitantes únicos).
   ===================================================================== */
declare(strict_types=1);

const USO_TOPE_IP = 400;        // eventos al día por conexión
const USO_TOPE_CLAVES = 40;     // claves distintas por lista y día

function uso_dir(): string
{
  $dir = datos_dir() . '/uso';
  if (!is_dir($dir)) {
    @mkdir($dir, 0700, true);
  }
  return $dir;
}

function uso_origen(string $host): string
{
  if ($host === '') {
    return 'directo';
  }
  if (preg_match('/(^|\.)google\.[a-z.]+$/', $host) === 1) {
    return 'google';
  }
  if (preg_match('/(^|\.)(bing\.com|duckduckgo\.com|yahoo\.com|ecosia\.org|search\.brave\.com)$/', $host) === 1) {
    return 'buscadores';
  }
  if (preg_match('/(^|\.)(facebook\.com|fb\.com|fb\.me|messenger\.com)$/', $host) === 1) {
    return 'facebook';
  }
  if (preg_match('/(^|\.)instagram\.com$/', $host) === 1) {
    return 'instagram';
  }
  if (preg_match('/(^|\.)(whatsapp\.com|whatsapp\.net|wa\.me)$/', $host) === 1) {
    return 'whatsapp';
  }
  if (preg_match('/(^|\.)tiktok\.com$/', $host) === 1) {
    return 'tiktok';
  }
  return 'otros';
}

function uso_dispositivo(string $ua): string
{
  if (preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $ua) === 1) {
    return 'tableta';
  }
  if (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone/i', $ua) === 1) {
    return 'celular';
  }
  return 'computador';
}

function uso_sumar(array &$dia, string $lista, string $clave): void
{
  if (!isset($dia[$lista]) || !is_array($dia[$lista])) {
    $dia[$lista] = [];
  }
  if (!isset($dia[$lista][$clave]) && count($dia[$lista]) >= USO_TOPE_CLAVES) {
    $clave = 'otros';
  }
  $dia[$lista][$clave] = (isset($dia[$lista][$clave]) ? (int) $dia[$lista][$clave] : 0) + 1;
}

/* Valida y guarda un evento que manda nav.js. Devuelve false si se descarta. */
function uso_registrar(array $ev, string $ua, string $host_propio): bool
{
  $tipo = isset($ev['t']) && is_string($ev['t']) ? $ev['t'] : '';
  if (!in_array($tipo, ['vista', 'wa', 'tel', 'cot', 'frm'], true)) {
    return false;
  }
  $id = isset($ev['id']) && is_string($ev['id']) ? $ev['id'] : '';
  if (preg_match('/^[a-f0-9]{24}$/', $id) !== 1) {
    return false;
  }

  $hoy = date('Y-m-d');
  $ruta = uso_dir() . '/' . date('Y-m') . '.json';
  $fh = @fopen($ruta, 'c+');
  if ($fh === false) {
    return false;
  }
  flock($fh, LOCK_EX);
  $datos = json_decode((string) stream_get_contents($fh), true);
  if (!is_array($datos)) {
    $datos = ['dias' => []];
  }

  // Tope por conexión (IP resumida, solo del día en curso)
  if (!isset($datos['ip']['dia']) || $datos['ip']['dia'] !== $hoy) {
    $datos['ip'] = ['dia' => $hoy, 'n' => []];
  }
  $ip = ip_resumen();
  $n = isset($datos['ip']['n'][$ip]) ? (int) $datos['ip']['n'][$ip] : 0;
  if ($n >= USO_TOPE_IP || count($datos['ip']['n']) > 20000) {
    flock($fh, LOCK_UN);
    fclose($fh);
    return false;
  }
  $datos['ip']['n'][$ip] = $n + 1;

  $dia = isset($datos['dias'][$hoy]) && is_array($datos['dias'][$hoy]) ? $datos['dias'][$hoy] : [];

  if ($tipo === 'vista') {
    $pagina = isset($ev['p']) && in_array($ev['p'], ['index', 'nosotros', 'la-tienda'], true) ? $ev['p'] : 'index';
    $dia['vistas'] = (isset($dia['vistas']) ? (int) $dia['vistas'] : 0) + 1;
    uso_sumar($dia, 'paginas', $pagina);

    // Visitante único del día
    $ids = uso_dir() . '/ids-' . $hoy . '.txt';
    $lista = is_file($ids) ? (string) @file_get_contents($ids) : '';
    if (strpos($lista, $id . "\n") === false) {
      @file_put_contents($ids, $id . "\n", FILE_APPEND | LOCK_EX);
      $dia['visitantes'] = (isset($dia['visitantes']) ? (int) $dia['visitantes'] : 0) + 1;
      uso_sumar($dia, 'dispositivos', uso_dispositivo($ua));
      if ($lista === '') {
        uso_limpiar_ids($hoy);
      }
    }

    // De dónde llega (solo al entrar, no al pasar de una página a otra)
    $ref = isset($ev['r']) && is_string($ev['r']) ? strtolower($ev['r']) : '';
    if (preg_match('/^[a-z0-9.-]{1,100}$/', $ref) !== 1) {
      $ref = '';
    }
    $propio = strtolower(preg_replace('/:\d+$/', '', $host_propio) ?? '');
    $interna = $ref !== '' && ($ref === $propio || $ref === 'www.' . $propio || 'www.' . $ref === $propio);
    if (!$interna) {
      $dia['entradas'] = (isset($dia['entradas']) ? (int) $dia['entradas'] : 0) + 1;
      $origen = uso_origen($ref);
      uso_sumar($dia, 'origenes', $origen);
      if ($origen === 'otros') {
        uso_sumar($dia, 'sitios', $ref);
      }
    }
  } else {
    $lugar = isset($ev['l']) && is_string($ev['l']) && preg_match('/^[a-z-]{1,24}$/', $ev['l']) === 1 ? $ev['l'] : 'otro';
    $destino = isset($ev['d']) && is_string($ev['d']) ? trim($ev['d']) : '';
    $destino = recortar(preg_replace('/[^\p{L}\p{N} ().,-]/u', '', $destino) ?? '', 50);
    if ($destino === '') {
      $destino = 'Sin elegir';
    }
    $dia[$tipo] = (isset($dia[$tipo]) ? (int) $dia[$tipo] : 0) + 1;
    if ($tipo === 'wa' || $tipo === 'tel') {
      uso_sumar($dia, $tipo . '_lugar', $lugar);
    } else {
      uso_sumar($dia, $tipo . '_destino', $destino);
    }
  }

  $datos['dias'][$hoy] = $dia;
  ftruncate($fh, 0);
  rewind($fh);
  fwrite($fh, (string) json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  fflush($fh);
  flock($fh, LOCK_UN);
  fclose($fh);
  if ($tipo === 'vista') {
    uso_total_sumar();
  }
  return true;
}

/* ---------- Total de visitas (páginas vistas desde que se cuenta) ----------
   Lo muestra el contador de la portada: api/online.php lee uso/total.json. */
function uso_total_ruta(): string
{
  return uso_dir() . '/total.json';
}

/* Suma las vistas de todos los meses guardados */
function uso_total_recalcular(): int
{
  $n = 0;
  foreach (glob(uso_dir() . '/????-??.json') ?: [] as $f) {
    $fh = @fopen($f, 'r');
    if ($fh === false) {
      continue;
    }
    flock($fh, LOCK_SH);
    $d = json_decode((string) stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    foreach ((is_array($d) && isset($d['dias']) && is_array($d['dias']) ? $d['dias'] : []) as $dia) {
      $n += is_array($dia) && isset($dia['vistas']) ? (int) $dia['vistas'] : 0;
    }
  }
  return $n;
}

/* +1 al total; si el archivo aún no existe, lo arma con lo ya guardado
   (que ya incluye esta vista) */
function uso_total_sumar(): void
{
  $candado = @fopen(uso_dir() . '/total.lock', 'c');
  if ($candado === false) {
    return;
  }
  flock($candado, LOCK_EX);
  $d = json_leer(uso_total_ruta(), []);
  $n = isset($d['vistas']) ? (int) $d['vistas'] + 1 : uso_total_recalcular();
  json_guardar(uso_total_ruta(), ['vistas' => $n]);
  flock($candado, LOCK_UN);
  fclose($candado);
}

function uso_total(): int
{
  $d = json_leer(uso_total_ruta(), []);
  return isset($d['vistas']) ? (int) $d['vistas'] : uso_total_recalcular();
}

/* Borra las listas de ids de días anteriores (solo sirven para el día) */
function uso_limpiar_ids(string $hoy): void
{
  foreach (glob(uso_dir() . '/ids-*.txt') ?: [] as $f) {
    if (basename($f) !== 'ids-' . $hoy . '.txt') {
      @unlink($f);
    }
  }
}

/* Totales de los últimos $dias días (incluido hoy) y la serie por día */
function uso_resumen(int $dias): array
{
  $meses = [];
  $serie = [];
  $total = ['vistas' => 0, 'visitantes' => 0, 'entradas' => 0, 'wa' => 0, 'tel' => 0, 'cot' => 0, 'frm' => 0];
  $listas = [];
  for ($i = $dias - 1; $i >= 0; $i--) {
    $t = strtotime('-' . $i . ' days');
    $fecha = date('Y-m-d', $t);
    $mes = date('Y-m', $t);
    if (!isset($meses[$mes])) {
      $meses[$mes] = json_leer(uso_dir() . '/' . $mes . '.json', ['dias' => []]);
    }
    $dia = isset($meses[$mes]['dias'][$fecha]) && is_array($meses[$mes]['dias'][$fecha]) ? $meses[$mes]['dias'][$fecha] : [];
    $serie[$fecha] = [
      'visitantes' => isset($dia['visitantes']) ? (int) $dia['visitantes'] : 0,
      'vistas' => isset($dia['vistas']) ? (int) $dia['vistas'] : 0,
    ];
    foreach ($total as $k => $v) {
      $total[$k] = $v + (isset($dia[$k]) ? (int) $dia[$k] : 0);
    }
    foreach (['paginas', 'origenes', 'sitios', 'dispositivos', 'wa_lugar', 'tel_lugar', 'cot_destino', 'frm_destino'] as $l) {
      if (!isset($dia[$l]) || !is_array($dia[$l])) {
        continue;
      }
      foreach ($dia[$l] as $k => $v) {
        $listas[$l][$k] = (isset($listas[$l][$k]) ? $listas[$l][$k] : 0) + (int) $v;
      }
    }
  }
  foreach ($listas as $l => $v) {
    arsort($listas[$l]);
  }
  return ['total' => $total, 'serie' => $serie, 'listas' => $listas];
}

/* Primer día con datos (para decir desde cuándo se cuenta) */
function uso_desde(): string
{
  $archivos = glob(uso_dir() . '/????-??.json') ?: [];
  sort($archivos);
  foreach ($archivos as $f) {
    $d = json_leer($f, []);
    if (!empty($d['dias']) && is_array($d['dias'])) {
      $fechas = array_keys($d['dias']);
      sort($fechas);
      return (string) $fechas[0];
    }
  }
  return '';
}

/* Personas con la página abierta ahora (lo que guarda api/online.php) */
function uso_personas_ahora(): int
{
  $d = json_leer(datos_dir() . '/online.json', []);
  $n = 0;
  foreach ((isset($d['v']) && is_array($d['v']) ? $d['v'] : []) as $e) {
    if (is_array($e) && isset($e['t']) && time() - (int) $e['t'] < 60) {
      $n++;
    }
  }
  return $n;
}
