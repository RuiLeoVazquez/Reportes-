<?php
// Conexion y comprobacion compatible de la estructura SAE.
// No elimina tablas ni registros. Si detecta datos incompatibles, informa el motivo.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conexion = null;
$bd_disponible = false;
$bd_error = '';

$host = getenv('SAE_DB_HOST') ?: 'localhost';
$usuario = getenv('SAE_DB_USER') ?: 'root';
$clave = getenv('SAE_DB_PASS');
$clave = ($clave === false) ? '' : $clave;
$base = getenv('SAE_DB_NAME') ?: 'sae_escolar';

function sae_identificador($nombre) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $nombre)) {
        throw new RuntimeException('Nombre SQL no válido: ' . $nombre);
    }
    return '`' . $nombre . '`';
}

function sae_tabla_existe(mysqli $db, string $tabla): bool {
    $q = $db->prepare("SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    $q->bind_param('s', $tabla);
    $q->execute();
    return (int)$q->get_result()->fetch_assoc()['n'] > 0;
}

function sae_columna(mysqli $db, string $tabla, string $columna): ?array {
    $q = $db->prepare("SELECT COLUMN_TYPE, IS_NULLABLE, EXTRA, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $q->bind_param('ss', $tabla, $columna);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    return $r ?: null;
}

function sae_motor_innodb(mysqli $db, string $tabla): void {
    $q = $db->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    $q->bind_param('s', $tabla);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    if (!$r) throw new RuntimeException("No existe la tabla requerida: $tabla.");
    if (strtolower((string)$r['ENGINE']) !== 'innodb') {
        $db->query("ALTER TABLE " . sae_identificador($tabla) . " ENGINE=InnoDB");
    }
}

function sae_normalizar_id(mysqli $db, string $tabla, string $columna, bool $nullable=false, bool $autoincrement=false): void {
    $meta = sae_columna($db, $tabla, $columna);
    if (!$meta) throw new RuntimeException("Falta la columna $tabla.$columna; no se modificó la base de datos.");

    $max = $db->query("SELECT MAX(" . sae_identificador($columna) . ") m FROM " . sae_identificador($tabla))->fetch_assoc()['m'];
    if ($max !== null && (float)$max > 2147483647) {
        throw new RuntimeException("El valor de $tabla.$columna supera el rango INT con signo. Se requiere revisión manual; no se alteraron esos datos.");
    }
    $null = $nullable ? 'NULL' : 'NOT NULL';
    $extra = $autoincrement ? ' AUTO_INCREMENT' : '';
    $tipoActual = strtolower((string)$meta['COLUMN_TYPE']);
    $tipoEsperado = $nullable ? 'int' : 'int';
    $debeCambiar = ($tipoActual !== 'int') || ((strtoupper((string)$meta['IS_NULLABLE']) === 'YES') !== $nullable) ||
                   ($autoincrement && stripos((string)$meta['EXTRA'], 'auto_increment') === false);
    if ($debeCambiar) {
        $db->query("ALTER TABLE " . sae_identificador($tabla) . " MODIFY " . sae_identificador($columna) . " INT $null$extra");
    }
}

function sae_reparar_relaciones(mysqli $db): void {
    $tablas = ['alumnos','profesores','grupos','materias','asignar_grupo','asignar_materia','usuarios'];
    foreach ($tablas as $t) {
        if (sae_tabla_existe($db, $t)) sae_motor_innodb($db, $t);
    }

    // Retirar únicamente las claves foráneas de las relaciones que administra este sistema.
    $relaciones = [
        'asignar_grupo' => ['idgrupo','idalumn','idprof'],
        'asignar_materia' => ['idmateria','idalumn','idprof'],
        'usuarios' => ['idalumn','idprof']
    ];
    foreach ($relaciones as $tabla => $columnas) {
        if (!sae_tabla_existe($db, $tabla)) continue;
        $q = $db->prepare("SELECT CONSTRAINT_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL");
        $q->bind_param('s', $tabla);
        $q->execute();
        $rs = $q->get_result();
        $eliminar = [];
        while ($r = $rs->fetch_assoc()) {
            if (in_array($r['COLUMN_NAME'], $columnas, true)) $eliminar[$r['CONSTRAINT_NAME']] = true;
        }
        foreach (array_keys($eliminar) as $fk) {
            $db->query("ALTER TABLE " . sae_identificador($tabla) . " DROP FOREIGN KEY " . sae_identificador($fk));
        }
    }

    // Normalizar primero las claves primarias referenciadas y después las columnas hijas.
    foreach ([['alumnos','idalumn'],['profesores','idprof'],['grupos','idgrupo'],['materias','idmateria']] as [$t,$c]) {
        if (sae_tabla_existe($db, $t)) sae_normalizar_id($db, $t, $c, false, true);
    }

    $defs = [
        ['asignar_grupo','idgrupo','grupos','idgrupo',false],
        ['asignar_grupo','idalumn','alumnos','idalumn',false],
        ['asignar_grupo','idprof','profesores','idprof',false],
        ['asignar_materia','idmateria','materias','idmateria',false],
        ['asignar_materia','idalumn','alumnos','idalumn',false],
        ['asignar_materia','idprof','profesores','idprof',false],
        ['usuarios','idalumn','alumnos','idalumn',true],
        ['usuarios','idprof','profesores','idprof',true]
    ];
    foreach ($defs as [$hija,$col,$padre,$pk,$nullable]) {
        if (!sae_tabla_existe($db, $hija) || !sae_tabla_existe($db, $padre)) continue;
        sae_normalizar_id($db, $hija, $col, $nullable, false);
        $fk = 'fk_sae_' . $hija . '_' . $col;
        $db->query("ALTER TABLE " . sae_identificador($hija) .
            " ADD CONSTRAINT " . sae_identificador($fk) .
            " FOREIGN KEY (" . sae_identificador($col) . ") REFERENCES " .
            sae_identificador($padre) . " (" . sae_identificador($pk) . ")" .
            ($hija === 'usuarios' ? " ON DELETE SET NULL" : " ON DELETE RESTRICT") .
            " ON UPDATE CASCADE");
    }
}

try {
    try {
        $conexion = new mysqli($host, $usuario, $clave, $base);
    } catch (mysqli_sql_exception $error) {
        if ((int)$error->getCode() !== 1049) throw $error;
        $conexion = new mysqli($host, $usuario, $clave);
        $baseSql = str_replace('`', '', $base);
        if (!preg_match('/^[A-Za-z0-9_]+$/', $baseSql)) throw new RuntimeException('Nombre de base de datos no válido.');
        $conexion->query("CREATE DATABASE IF NOT EXISTS `" . $baseSql . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci");
        $conexion->select_db($baseSql);
    }
    $conexion->set_charset('utf8mb4');

    // Retirar temporalmente las relaciones SAE existentes antes de normalizar
    // los identificadores padre. No se eliminan filas ni tablas.
    $relacionesPrevias = [
        'asignar_grupo' => ['idgrupo','idalumn','idprof'],
        'asignar_materia' => ['idmateria','idalumn','idprof'],
        'usuarios' => ['idalumn','idprof']
    ];
    foreach ($relacionesPrevias as $tablaRelacion => $columnasRelacion) {
        if (!sae_tabla_existe($conexion, $tablaRelacion)) continue;
        $qfk = $conexion->prepare("SELECT CONSTRAINT_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL");
        $qfk->bind_param('s', $tablaRelacion);
        $qfk->execute();
        $rfk = $qfk->get_result();
        $fks = [];
        while ($filaFk = $rfk->fetch_assoc()) {
            if (in_array($filaFk['COLUMN_NAME'], $columnasRelacion, true)) $fks[$filaFk['CONSTRAINT_NAME']] = true;
        }
        foreach (array_keys($fks) as $nombreFk) {
            $conexion->query("ALTER TABLE " . sae_identificador($tablaRelacion) . " DROP FOREIGN KEY " . sae_identificador($nombreFk));
        }
    }

    // Preparar primero las tablas padre existentes para que la creacion de tablas
    // hijas faltantes no tropiece con INT/INT UNSIGNED incompatibles.
    foreach ([['alumnos','idalumn'],['profesores','idprof'],['grupos','idgrupo'],['materias','idmateria']] as [$tablaPadre,$columnaPadre]) {
        if (sae_tabla_existe($conexion, $tablaPadre)) {
            sae_motor_innodb($conexion, $tablaPadre);
            sae_normalizar_id($conexion, $tablaPadre, $columnaPadre, false, true);
        }
    }

    // Crear solamente las tablas que falten. Las existentes no se borran.
    $rutaSql = __DIR__ . '/base_datos_sae.sql';
    if (!is_file($rutaSql) || !is_readable($rutaSql)) throw new RuntimeException('No se encontró base_datos_sae.sql.');
    $sql = file_get_contents($rutaSql);
    foreach (explode(';', $sql) as $sentencia) {
        $sentencia = trim($sentencia);
        if (preg_match('/^CREATE\s+TABLE\b/i', $sentencia)) $conexion->query($sentencia);
    }

    sae_reparar_relaciones($conexion);
    $bd_disponible = true;
} catch (Throwable $e) {
    $bd_error = $e->getMessage();
    error_log('SAE - Error de conexión/estructura: ' . $bd_error);
    $conexion = null;
}
