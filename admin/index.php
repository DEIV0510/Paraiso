<?php
/* =====================================================================
   PARAISOS — panel de administración (viajesparaisos.com/admin/).
   Una sola contraseña. La primera vez se crea aquí mismo, solo en las
   3 horas siguientes a publicar desde el cPanel. Si se olvida: borrar
   /home/viajespa/paraisos-data/admin.json en el Administrador de
   archivos del cPanel, publicar de nuevo y crear otra.
   ===================================================================== */
declare(strict_types=1);

require_once __DIR__ . '/inc/nucleo.php';
require_once __DIR__ . '/inc/uso.php';
require_once __DIR__ . '/inc/acciones.php';
require_once __DIR__ . '/inc/vistas.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');

sesion_iniciar();

$metodo = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$accion = $metodo === 'POST' && isset($_POST['accion']) && is_string($_POST['accion']) ? $_POST['accion'] : '';
$s = isset($_GET['s']) && is_string($_GET['s']) && isset(menu_admin()[$_GET['s']]) ? $_GET['s'] : 'uso';

function ir(string $s): void
{
  header('Location: ./?s=' . rawurlencode($s), true, 303);
  exit;
}

/* ---------- Primera vez: crear la contraseña ---------- */
if (!admin_existe()) {
  if (!instalacion_abierta()) {
    http_response_code(403);
    vista_acceso('cerrado');
    exit;
  }
  $msgs = [];
  if ($accion === 'crear') {
    if (!csrf_ok()) {
      $msgs[] = 'La página caducó. Intenta de nuevo.';
    } else {
      $nueva = isset($_POST['nueva']) && is_string($_POST['nueva']) ? $_POST['nueva'] : '';
      $repetida = isset($_POST['repetida']) && is_string($_POST['repetida']) ? $_POST['repetida'] : '';
      $p = clave_problema($nueva, $repetida);
      if ($p !== '') {
        $msgs[] = $p;
      } elseif (admin_existe()) {
        $msgs[] = 'La contraseña ya se creó. Entra con ella.';
      } elseif (!clave_guardar($nueva)) {
        $msgs[] = 'No se pudo guardar. Revisa que exista la carpeta de datos del hosting.';
      } else {
        admin_entrar();
        $_SESSION['flash'] = ['ok' => true, 'msgs' => ['Contraseña creada. Bienvenido al panel.']];
        ir('uso');
      }
    }
  }
  vista_acceso('crear', $msgs);
  exit;
}

/* ---------- Entrar ---------- */
if (!admin_activo()) {
  $msgs = [];
  $espera = intentos_espera();
  if ($accion === 'entrar' && $espera === 0) {
    $clave = isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '';
    if (!csrf_ok()) {
      $msgs[] = 'La página caducó. Intenta de nuevo.';
    } elseif (clave_verificar($clave)) {
      intentos_limpiar();
      admin_entrar();
      ir($s);
    } else {
      intentos_fallo();
      usleep(800000);
      $msgs[] = 'Contraseña incorrecta.';
      $espera = intentos_espera();
    }
  }
  if ($accion !== '') {
    http_response_code(401);
  }
  vista_acceso('entrar', $msgs, $espera);
  exit;
}

/* ---------- Dentro del panel ---------- */
$a = ajustes_cargar();
$r = isset($_SESSION['flash']) && is_array($_SESSION['flash']) ? $_SESSION['flash'] : [];
unset($_SESSION['flash']);

if ($accion !== '') {
  if (!csrf_ok()) {
    $r = ['ok' => false, 'msgs' => ['La página caducó por seguridad. Vuelve a intentarlo.']];
  } elseif ($accion === 'salir') {
    admin_salir();
    header('Location: ./', true, 303);
    exit;
  } elseif ($accion === 'clave') {
    $r = accion_clave();
    if ($r['ok']) {
      $_SESSION['flash'] = $r;
      ir('clave');
    }
  } else {
    $acciones = [
      'contenido' => 'accion_contenido',
      'tarifas' => 'accion_tarifas',
      'resenas' => 'accion_resenas',
      'diseno' => 'accion_diseno',
      'colores_originales' => 'accion_colores_originales',
      'mantenimiento' => 'accion_mantenimiento',
      'restaurar' => 'accion_restaurar',
      'todo_original' => 'accion_todo_original',
    ];
    if (isset($acciones[$accion])) {
      $r = $accion === 'todo_original' ? accion_todo_original() : call_user_func($acciones[$accion], $a);
      if ($r['ok']) {
        if (ajustes_guardar($r['a'], $r['nota'])) {
          $_SESSION['flash'] = ['ok' => true, 'msgs' => $r['msgs'], 'avisos' => $r['avisos']];
          ir($s);
        }
        $r = ['ok' => false, 'msgs' => ['No se pudo guardar en el hosting. Intenta de nuevo en un momento.']];
      } else {
        $a = $r['a'];   // vuelve a mostrar lo que se escribió
        http_response_code(422);
      }
    }
  }
}

pagina_abrir($s, $a);
mensajes($r);
switch ($s) {
  case 'contenido':
    vista_contenido($a);
    break;
  case 'tarifas':
    vista_tarifas($a);
    break;
  case 'resenas':
    vista_resenas($a);
    break;
  case 'diseno':
    vista_diseno($a);
    break;
  case 'mantenimiento':
    vista_mantenimiento($a);
    break;
  case 'historial':
    vista_historial();
    break;
  case 'clave':
    vista_clave();
    break;
  default:
    $rango = isset($_GET['r']) && in_array((int) $_GET['r'], [1, 7, 30, 90], true) ? (int) $_GET['r'] : 7;
    vista_uso($rango);
}
pagina_cerrar();
