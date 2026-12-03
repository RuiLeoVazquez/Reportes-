<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../seguridad.php';
require_once __DIR__ . '/../plantilla.php';
exigir_maestro();

$mensaje = '';
$clase = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // El maestro siempre se asigna a sí mismo; el admin elige al profesor.
    $profesor = es_admin() ? (int) post('profesor') : profesor_actual();
    $grupo = (int) post('grupo');
    $alumno = (int) post('alumno');

    try {
        $consulta = $conexion->prepare('INSERT INTO asignar_grupo (idgrupo, idalumn, idprof) VALUES (?, ?, ?)');
        $consulta->bind_param('iii', $grupo, $alumno, $profesor);
        $consulta->execute();
        $mensaje = 'Grupo asignado correctamente.';
    } catch (Throwable $e) {
        $mensaje = 'No se pudo asignar el grupo (verifica que el alumno no esté ya inscrito en ese grupo).';
        $clase = 'danger';
    }
}

$alumnos = $conexion->query("SELECT idalumn, matricula_al, nombre_al, apaterno_al FROM alumnos WHERE estatus_al = 'ALTA' ORDER BY nombre_al");
$grupos = $conexion->query("SELECT idgrupo, descripcion_grupo FROM grupos WHERE estatus_grupo = 'ALTA' ORDER BY descripcion_grupo");
$profesores = $conexion->query("SELECT idprof, nombre_prof, apaterno_prof FROM profesores WHERE estatus_prof = 'ALTA' ORDER BY nombre_prof");

inicio_pagina('Asignar grupo', true);
?>
<a href="../index.php" class="btn btn-secondary mb-3">Volver al menú</a>
<div class="card"><div class="card-body">
    <h2>Asignar grupo</h2>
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

        <label class="form-label mt-2" for="grupo">Grupo</label>
        <select id="grupo" name="grupo" class="form-select" required>
            <option value="">Selecciona</option>
            <?php while ($fila = $grupos->fetch_assoc()): ?>
                <option value="<?= e($fila['idgrupo']) ?>"><?= e($fila['descripcion_grupo']) ?></option>
            <?php endwhile; ?>
        </select>

        <?php if (es_admin()): ?>
            <label class="form-label mt-2" for="profesor">Profesor</label>
            <select id="profesor" name="profesor" class="form-select" required>
                <option value="">Selecciona</option>
                <?php while ($fila = $profesores->fetch_assoc()): ?>
                    <option value="<?= e($fila['idprof']) ?>"><?= e($fila['nombre_prof'] . ' ' . $fila['apaterno_prof']) ?></option>
                <?php endwhile; ?>
            </select>
        <?php endif; ?>

        <button class="btn btn-success mt-3">Guardar asignación</button>
    </form>
</div></div>
<?php fin_pagina(); ?>
