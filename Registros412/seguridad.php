<?php
// Sesión, permisos por rol y protección CSRF.

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'use_strict_mode' => 1,
        'cookie_httponly' => true,
    ]);
}

// Busca una cuenta activa por id o por correo (nombre de usuario).
function cuenta_activa($conexion, $campo, $valor)
{
    $columna = ($campo === 'id') ? 'u.id_user' : 'u.nombreuser';
    $tipo = ($campo === 'id') ? 'i' : 's';

    $consulta = $conexion->prepare("SELECT u.* FROM usuarios u
        LEFT JOIN alumnos a ON a.idalumn = u.idalumn
        LEFT JOIN profesores p ON p.idprof = u.idprof
        WHERE $columna = ? AND u.status_user = 'ALTA'
        AND (u.puesto = 'administrador'
            OR (u.puesto = 'alumno' AND a.estatus_al = 'ALTA')
            OR (u.puesto = 'maestro' AND p.estatus_prof = 'ALTA'))");
    $consulta->bind_param($tipo, $valor);
    $consulta->execute();
    return $consulta->get_result()->fetch_assoc();
}

// Si no hay sesión válida manda al login.
function exigir_sesion()
{
    global $conexion;

    $cuenta = null;
    if (isset($_SESSION['uid']) && $conexion) {
        $cuenta = cuenta_activa($conexion, 'id', $_SESSION['uid']);
    }

    // Si cambiaron la contraseña, la firma ya no coincide y se cierra la sesión.
    $firma = isset($_SESSION['firma_clave']) ? $_SESSION['firma_clave'] : '';
    if (!$cuenta || !hash_equals($firma, hash('sha256', $cuenta['pwuser']))) {
        $_SESSION = [];
        header('Location: ' . RUTA_INICIO . 'login.php');
        exit;
    }
    actualizar_sesion($cuenta);
}

function actualizar_sesion($cuenta)
{
    $_SESSION['uid'] = $cuenta['id_user'];
    $_SESSION['firma_clave'] = hash('sha256', $cuenta['pwuser']);
    $_SESSION['rol'] = $cuenta['puesto'];
    $_SESSION['usuario'] = $cuenta['nombreuser'];
    $_SESSION['idalumn'] = $cuenta['idalumn'];
    $_SESSION['idprof'] = $cuenta['idprof'];
}

function es_admin()
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'administrador';
}

function es_personal()
{
    return es_admin() || (isset($_SESSION['rol']) && $_SESSION['rol'] === 'maestro');
}

function alumno_actual()
{
    return isset($_SESSION['idalumn']) ? (int) $_SESSION['idalumn'] : 0;
}

function profesor_actual()
{
    return isset($_SESSION['idprof']) ? (int) $_SESSION['idprof'] : 0;
}

function prohibir_acceso()
{
    http_response_code(403);
    exit('Tu cuenta no tiene acceso a esta sección.');
}

function exigir_admin()
{
    exigir_sesion();
    if (!es_admin()) {
        prohibir_acceso();
    }
    verificar_csrf();
}

function exigir_maestro()
{
    exigir_sesion();
    if (!es_personal()) {
        prohibir_acceso();
    }
    verificar_csrf();
}

// Token CSRF: se crea una vez por sesión.
function token_csrf()
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf()
{
    return '<input type="hidden" name="csrf" value="' . token_csrf() . '">';
}

function verificar_csrf()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $token = isset($_POST['csrf']) ? $_POST['csrf'] : '';
    if (!is_string($token) || !hash_equals(token_csrf(), $token)) {
        http_response_code(400);
        exit('Vuelve a cargar el formulario e inténtalo de nuevo.');
    }
}

// Ruta base del proyecto (para los enlaces desde las subcarpetas).
$rutaProyecto = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$subcarpetas = ['admin', 'consultas', 'entradas', 'procesos'];
if (in_array(basename($rutaProyecto), $subcarpetas, true)) {
    $rutaProyecto = dirname($rutaProyecto);
}
define('RUTA_INICIO', rtrim($rutaProyecto, '/') . '/');
