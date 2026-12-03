<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../seguridad.php';
require_once __DIR__ . '/../plantilla.php';
exigir_admin();

$mensaje = '';
$clase = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materia = (int) post('materia');
    $alumno = (int) post('alumno');
    $profesor = (int) post('profesor');
    // La calificación es opcional; si va vacía se guarda como NULL.
    $calificacion = post('calificacion') === '' ? null : (float) post('calificacion');

    try {
        $consulta = $conexion->prepare('INSERT INTO asignar_materia (idmateria, idalumn, idprof, calificacion) VALUES (?, ?, ?, ?)');
        $consulta->bind_param('iiid', $materia, $alumno, $profesor, $calificacion);
        $consulta->execute();
        $mensaje = 'Materia asignada correctamente.';
    } catch (Throwable $e) {
        $mensaje = 'No se pudo asignar la materia (verifica que el alumno no la tenga ya asignada).';
        $clase = 'danger';
    }
}

$alumnos = $conexion->query("SELECT idalumn, matricula_al, nombre_al, apaterno_al FROM alumnos WHERE estatus_al = 'ALTA' ORDER BY nombre_al");
$materias = $conexion->query("SELECT idmateria, descripcion_mat FROM materias WHERE estatus_mat = 'ACTIVA' ORDER BY descripcion_mat");
$profesores = $conexion->query("SELECT idprof, nombre_prof, apaterno_prof FROM profesores WHERE estatus_prof = 'ALTA' ORDER BY nombre_prof");

inicio_pagina('Asignar materia', true);
?>
<a href="../index.php" class="btn btn-secondary mb-3">Volver al menú</a>
<div class="card"><div class="card-body">
    <h2>Asignar materia</h2>
    <?php if ($mensaje): ?>
        <div class="alert alert-<?= e($clase) ?>"><?= e($mensaje) ?></div>
    <?php endif; ?>
    <form method="post">
        <?= campo_csrf() ?>

        <label class="form-label mt-2" for="alumno">Alumno</label>
        <select id="alumno" name="alumno" class="form-select" required>
            <option value="">Selecciona</option>
            <?php while ($fila = $alumnos->fetch_assoc()): ?>
                <option value="<?= e($fila['idalumn']) ?>"><?= e($fila['matricula_al'] . ' - ' . $fila['nombre_al'] . ' ' . $fila['apaterno_al']) ?></option>
            <?php endwhile; ?>
        </select>

        <label class="form-label mt-2" for="materia">Materia</label>
        <select id="materia" name="materia" class="form-select" required>
            <option value="">Selecciona</option>
            <?php while ($fila = $materias->fetch_assoc()): ?>
                <option value="<?= e($fila['idmateria']) ?>"><?= e($fila['descripcion_mat']) ?></option>
            <?php endwhile; ?>
        </select>

        <label class="form-label mt-2" for="profesor">Profesor</label>
        <select id="profesor" name="profesor" class="form-select" required>
            <option value="">Selecciona</option>
            <?php while ($fila = $profesores->fetch_assoc()): ?>
                <option value="<?= e($fila['idprof']) ?>"><?= e($fila['nombre_prof'] . ' ' . $fila['apaterno_prof']) ?></option>
            <?php endwhile; ?>
        </select>

        <label class="form-label mt-2" for="calificacion">Calificación (opcional)</label>
        <input id="calificacion" type="number" name="calificacion" min="0" max="100" step="0.01" class="form-control">

        <button class="btn btn-success mt-3">Guardar asignación</button>
    </form>
</div></div>
<?php fin_pagina(); ?>
