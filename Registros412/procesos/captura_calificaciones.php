<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../seguridad.php';
require_once __DIR__ . '/../plantilla.php';
require_once __DIR__ . '/guardar_notas.php';
exigir_maestro();

$modo = ($_GET['modo'] ?? 'individual') === 'masiva' ? 'masiva' : 'individual';
$mensaje = '';
$clase = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $lote = $modo === 'masiva'
            ? ($_POST['notas'] ?? [])
            : [(int)post('asignacion') => $_POST];
        guardar_notas($conexion, $lote);
        $mensaje = 'Calificaciones guardadas correctamente.';
    } catch (DomainException $e) {
        $mensaje = $e->getMessage();
        $clase = 'danger';
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $mensaje = 'No se pudieron guardar las calificaciones.';
        $clase = 'danger';
    }
}

$filtro = es_admin() ? '' : ' WHERE am.idprof = ' . (int)profesor_actual();
$orden = $modo === 'masiva' ? 'm.descripcion_mat, a.apaterno_al' : 'a.apaterno_al, a.nombre_al';
$asignaciones = $conexion->query("SELECT am.idasignar_materia, a.matricula_al, a.nombre_al, a.apaterno_al, a.amaterno_al,
    m.descripcion_mat, am.unidad1, am.unidad2, am.unidad3, am.unidad4
    FROM asignar_materia am JOIN alumnos a ON a.idalumn=am.idalumn
    JOIN materias m ON m.idmateria=am.idmateria $filtro ORDER BY $orden");

inicio_pagina('Captura de calificaciones', true);
?>
<a href="../index.php" class="btn btn-outline-secondary mb-3">Volver al menú</a>
<h1 class="h3 mb-3">Captura de calificaciones</h1>
<div class="btn-group mb-3">
    <a class="btn btn-<?= $modo==='individual'?'primary':'outline-primary' ?>" href="?modo=individual">Individual</a>
    <a class="btn btn-<?= $modo==='masiva'?'primary':'outline-primary' ?>" href="?modo=masiva">Masiva</a>
</div>
<p class="text-muted"><?= $modo==='individual' ? 'Guarda las calificaciones de cada alumno por separado.' : 'Captura varios alumnos y guarda todo en una sola operación.' ?></p>
<?php if ($mensaje): ?><div class="alert alert-<?= e($clase) ?>"><?= e($mensaje) ?></div><?php endif; ?>

<?php if($modo==='masiva'): ?><form method="post"><?= campo_csrf() ?><?php endif; ?>
<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead class="table-dark"><tr><th>Matrícula</th><th>Alumno</th><th>Materia</th><th>U1</th><th>U2</th><th>U3</th><th>U4</th><?php if($modo==='individual'): ?><th>Acción</th><?php endif; ?></tr></thead>
<tbody>
<?php if ($asignaciones->num_rows===0): ?><tr><td colspan="<?= $modo==='individual'?8:7 ?>">No hay materias asignadas.</td></tr><?php endif; ?>
<?php while ($fila=$asignaciones->fetch_assoc()): ?>
<tr>
<td><?= e($fila['matricula_al']) ?></td>
<td><?= e($fila['nombre_al'].' '.$fila['apaterno_al'].' '.$fila['amaterno_al']) ?></td>
<td><?= e($fila['descripcion_mat']) ?></td>
<?php for($i=1;$i<=4;$i++): ?>
<td><input class="form-control" type="number" <?= $modo==='masiva' ? 'name="notas['.(int)$fila['idasignar_materia'].'][unidad'.$i.']"' : 'name="unidad'.$i.'" form="fila-'.(int)$fila['idasignar_materia'].'"' ?> min="0" max="100" step="0.01" value="<?= e($fila['unidad'.$i]) ?>"></td>
<?php endfor; ?>
<?php if($modo==='individual'): ?>
<td>
<form method="post" id="fila-<?= (int)$fila['idasignar_materia'] ?>"><?= campo_csrf() ?><input type="hidden" name="asignacion" value="<?= (int)$fila['idasignar_materia'] ?>"><button class="btn btn-sm btn-primary">Guardar</button></form>
</td>
<?php endif; ?>
</tr>
<?php endwhile; ?>
</tbody></table></div>
<?php if($modo==='masiva'): ?><button class="btn btn-primary">Guardar todas las calificaciones</button></form><?php endif; ?>
<?php fin_pagina(); ?>
