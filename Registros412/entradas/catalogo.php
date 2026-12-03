<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../seguridad.php';
require_once __DIR__ . '/../plantilla.php';
exigir_admin();

// Catálogos que se pueden administrar: tabla, llave primaria y campos.
$catalogos = [
    'alumnos' => [
        'tabla' => 'alumnos',
        'pk' => 'idalumn',
        'titulo' => 'Alumnos',
        'campos' => [
            'matricula_al' => 'Matrícula',
            'nombre_al' => 'Nombre',
            'apaterno_al' => 'Apellido paterno',
            'amaterno_al' => 'Apellido materno',
            'dom_al' => 'Domicilio',
            'mail_al' => 'Correo electrónico',
            'tel_al' => 'Teléfono',
            'estatus_al' => 'Estatus',
        ],
        'opciones' => ['estatus_al' => ['ALTA', 'BAJA']],
    ],
    'profesores' => [
        'tabla' => 'profesores',
        'pk' => 'idprof',
        'titulo' => 'Profesores',
        'campos' => [
            'nocontrol_prof' => 'Número de control',
            'nombre_prof' => 'Nombre',
            'apaterno_prof' => 'Apellido paterno',
            'amaterno_prof' => 'Apellido materno',
            'dom_prof' => 'Domicilio',
            'mail_prof' => 'Correo electrónico',
            'tel_prof' => 'Teléfono',
            'estatus_prof' => 'Estatus',
        ],
        'opciones' => ['estatus_prof' => ['ALTA', 'BAJA']],
    ],
    'materias' => [
        'tabla' => 'materias',
        'pk' => 'idmateria',
        'titulo' => 'Materias',
        'campos' => [
            'descripcion_mat' => 'Descripción',
            'estatus_mat' => 'Estatus',
        ],
        'opciones' => ['estatus_mat' => ['ACTIVA', 'INACTIVA']],
    ],
    'grupos' => [
        'tabla' => 'grupos',
        'pk' => 'idgrupo',
        'titulo' => 'Grupos',
        'campos' => [
            'descripcion_grupo' => 'Descripción del grupo',
            'estatus_grupo' => 'Estatus',
        ],
        'opciones' => ['estatus_grupo' => ['ALTA', 'BAJA']],
    ],
];

// Catálogo elegido (por defecto alumnos).
$tipo = 'alumnos';
if (isset($_POST['tipo']) && is_string($_POST['tipo'])) {
    $tipo = $_POST['tipo'];
} elseif (isset($_GET['tipo']) && is_string($_GET['tipo'])) {
    $tipo = $_GET['tipo'];
}
if (!isset($catalogos[$tipo])) {
    $tipo = 'alumnos';
}
$cat = $catalogos[$tipo];
$tabla = $cat['tabla'];
$pk = $cat['pk'];

$mensaje = '';
$clase = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = post('accion');
    $id = (int) post('id');

    try {
        if ($accion === 'eliminar') {
            $consulta = $conexion->prepare("DELETE FROM $tabla WHERE $pk = ?");
            $consulta->bind_param('i', $id);
            $consulta->execute();
            $mensaje = 'Registro eliminado correctamente.';
        } elseif ($accion === 'guardar') {
            $valores = [];
            foreach ($cat['campos'] as $campo => $etiqueta) {
                $valores[] = post($campo);
            }
            $columnas = array_keys($cat['campos']);
            $tipos = str_repeat('s', count($valores));

            if ($id > 0) {
                $asignaciones = [];
                foreach ($columnas as $columna) {
                    $asignaciones[] = "$columna = ?";
                }
                $consulta = $conexion->prepare("UPDATE $tabla SET " . implode(', ', $asignaciones) . " WHERE $pk = ?");
                $valores[] = $id;
                $consulta->bind_param($tipos . 'i', ...$valores);
                $mensaje = 'Registro actualizado correctamente.';
            } else {
                $marcas = implode(', ', array_fill(0, count($valores), '?'));
                $consulta = $conexion->prepare("INSERT INTO $tabla (" . implode(', ', $columnas) . ") VALUES ($marcas)");
                $consulta->bind_param($tipos, ...$valores);
                $mensaje = 'Registro agregado correctamente.';
            }
            $consulta->execute();
        }
    } catch (Throwable $e) {
        $mensaje = 'No se pudo completar la operación. Verifica que el dato no esté repetido y que el registro no esté relacionado con otros datos.';
        $clase = 'danger';
    }
}

// Registro que se va a editar.
$editar = null;
if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $consulta = $conexion->prepare("SELECT * FROM $tabla WHERE $pk = ?");
    $consulta->bind_param('i', $idEditar);
    $consulta->execute();
    $editar = $consulta->get_result()->fetch_assoc();
}

$registros = $conexion->query("SELECT * FROM $tabla ORDER BY $pk DESC");

inicio_pagina('Catálogo de ' . $cat['titulo'], true);
?>
<a href="../index.php" class="btn btn-secondary mb-3">← Menú principal</a>
<h1>Catálogo de <?= e($cat['titulo']) ?></h1>

<ul class="nav nav-pills mb-3">
    <?php foreach ($catalogos as $clave => $datos): ?>
        <li class="nav-item">
            <a class="nav-link <?= $clave === $tipo ? 'active' : '' ?>" href="catalogo.php?tipo=<?= e($clave) ?>"><?= e($datos['titulo']) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($mensaje): ?>
    <div class="alert alert-<?= e($clase) ?>"><?= e($mensaje) ?></div>
<?php endif; ?>

<div class="card mb-4"><div class="card-body">
    <h4><?= $editar ? 'Editar registro' : 'Agregar registro' ?></h4>
    <form method="post" class="row g-3">
        <?= campo_csrf() ?>
        <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
        <input type="hidden" name="accion" value="guardar">
        <input type="hidden" name="id" value="<?= $editar ? e($editar[$pk]) : 0 ?>">

        <?php foreach ($cat['campos'] as $campo => $etiqueta): ?>
            <?php $valorActual = $editar ? $editar[$campo] : ''; ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= e($campo) ?>"><?= e($etiqueta) ?></label>
                <?php if (isset($cat['opciones'][$campo])): ?>
                    <select class="form-select" id="<?= e($campo) ?>" name="<?= e($campo) ?>" required>
                        <?php foreach ($cat['opciones'][$campo] as $opcion): ?>
                            <option <?= $valorActual === $opcion ? 'selected' : '' ?>><?= e($opcion) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input class="form-control" id="<?= e($campo) ?>" name="<?= e($campo) ?>"
                           type="<?= strpos($campo, 'mail_') === 0 ? 'email' : 'text' ?>"
                           value="<?= e($valorActual) ?>" required>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="col-12">
            <button class="btn btn-principal"><?= $editar ? 'Guardar cambios' : 'Agregar registro' ?></button>
            <?php if ($editar): ?>
                <a class="btn btn-outline-secondary" href="catalogo.php?tipo=<?= e($tipo) ?>">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>
</div></div>

<div class="card"><div class="card-body">
    <h4>Listado de <?= e($cat['titulo']) ?></h4>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <?php foreach ($cat['campos'] as $etiqueta): ?>
                        <th><?= e($etiqueta) ?></th>
                    <?php endforeach; ?>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $registros->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($fila[$pk]) ?></td>
                        <?php foreach ($cat['campos'] as $campo => $etiqueta): ?>
                            <td><?= e($fila[$campo]) ?></td>
                        <?php endforeach; ?>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-primary" href="catalogo.php?tipo=<?= e($tipo) ?>&editar=<?= e($fila[$pk]) ?>">Editar</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('¿Seguro que deseas eliminar este registro?')">
                                <?= campo_csrf() ?>
                                <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= e($fila[$pk]) ?>">
                                <button class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div></div>
<?php fin_pagina(); ?>
