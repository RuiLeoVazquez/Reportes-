<?php
// Diseño común de las páginas.

// Escapa texto para mostrarlo en HTML.
function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Valor de un campo de formulario (texto sin espacios sobrantes).
function post($campo)
{
    if (isset($_POST[$campo]) && is_string($_POST[$campo])) {
        return trim($_POST[$campo]);
    }
    return '';
}

function inicio_pagina($titulo, $sesion = false)
{
    header('Cache-Control: no-store');
    $roles = [
        'administrador' => ['Administrador', 'warning text-dark'],
        'maestro' => ['Maestro / Docente', 'success'],
        'alumno' => ['Alumno', 'info text-dark'],
    ];
    $rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : '';
    ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> | Sistema Escolar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(RUTA_INICIO) ?>assets/estilos.css" rel="stylesheet">
</head>
<body>
<header class="barra text-white shadow-sm">
    <nav class="container d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
        <div class="d-flex align-items-center gap-3">
            <a class="text-white text-decoration-none fw-bold fs-5" href="<?= e(RUTA_INICIO) ?>index.php">Sistema Escolar</a>
            <?php if ($sesion && isset($roles[$rol])): ?>
                <span class="badge bg-<?= $roles[$rol][1] ?>"><?= e($roles[$rol][0]) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($sesion): ?>
            <div class="d-flex align-items-center gap-3">
                <span class="small text-white-50 d-none d-md-inline"><?= e($_SESSION['usuario']) ?></span>
                <form method="post" action="<?= e(RUTA_INICIO) ?>login.php" class="m-0">
                    <?= campo_csrf() ?>
                    <input type="hidden" name="salir" value="1">
                    <button class="btn btn-outline-light btn-sm">Cerrar sesión</button>
                </form>
            </div>
        <?php endif; ?>
    </nav>
</header>
<main class="container py-4">
<?php
}

function fin_pagina()
{
    echo '</main><footer class="border-top py-3 mt-5 text-center text-muted small d-print-none">Sistema Escolar</footer></body></html>';
}

// Dibuja una tabla con el resultado de una consulta.
// Los encabezados son los nombres (AS) de las columnas del SELECT.
function tabla_consulta($resultado)
{
    $columnas = $resultado->fetch_fields();
    ?>
    <div class="card"><div class="card-body table-responsive">
        <table class="table table-striped table-bordered mb-0">
            <thead class="table-dark">
                <tr>
                    <?php foreach ($columnas as $columna): ?>
                        <th><?= e($columna->name) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <?php foreach ($fila as $valor): ?>
                            <td><?= e($valor === null ? 'Sin capturar' : $valor) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div></div>
    <button onclick="print()" class="btn btn-primary mt-3 d-print-none">Imprimir</button>
    <?php
}
