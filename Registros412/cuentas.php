<?php
// Funciones para crear y validar cuentas de usuario.

// Crea la cuenta de un alumno o de un maestro ya registrado.
function crear_cuenta($conexion, $rol, $correo, $clave, $id, $estado)
{
    $alumno = ($rol === 'alumno') ? $id : null;
    $profesor = ($rol === 'maestro') ? $id : null;
    if ($alumno === null && $profesor === null) {
        throw new InvalidArgumentException('Tipo de usuario inválido.');
    }

    // Una persona solo puede tener una cuenta.
    $existe = $conexion->prepare('SELECT id_user FROM usuarios WHERE idalumn = ? OR idprof = ? LIMIT 1');
    $existe->bind_param('ii', $alumno, $profesor);
    $existe->execute();
    if ($existe->get_result()->fetch_assoc()) {
        throw new DomainException('Esta persona ya tiene una cuenta vinculada.');
    }

    $hash = password_hash($clave, PASSWORD_DEFAULT);
    $consulta = $conexion->prepare('INSERT INTO usuarios
        (nombreuser, pwuser, puesto, idalumn, idprof, status_user) VALUES (?, ?, ?, ?, ?, ?)');
    $consulta->bind_param('sssiis', $correo, $hash, $rol, $alumno, $profesor, $estado);
    $consulta->execute();
}

function correo_cuenta($correo)
{
    $correo = strtolower(trim($correo));
    if (strlen($correo) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Escribe un correo electrónico válido de hasta 100 caracteres.');
    }
    return $correo;
}

function validar_clave($clave)
{
    if (strlen($clave) < 10 || strlen($clave) > 72) {
        throw new DomainException('La contraseña debe tener entre 10 y 72 caracteres.');
    }
}
