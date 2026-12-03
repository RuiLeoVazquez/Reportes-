<?php
// Guarda las calificaciones de una o varias asignaciones (materia-alumno).
// $lote tiene la forma: [id_asignacion => ['unidad1' => .., 'unidad2' => .., ...]]

function guardar_notas($conexion, $lote)
{
    if (!$lote) {
        throw new DomainException('Selecciona una asignación para guardar.');
    }
    $admin = es_admin() ? 1 : 0;
    $profesor = profesor_actual();

    // Un maestro solo puede editar sus propias asignaciones.
    $buscar = $conexion->prepare('SELECT idasignar_materia FROM asignar_materia
        WHERE idasignar_materia = ? AND (? = 1 OR idprof = ?)');
    $guardar = $conexion->prepare('UPDATE asignar_materia
        SET unidad1 = ?, unidad2 = ?, unidad3 = ?, unidad4 = ?, calificacion = ?
        WHERE idasignar_materia = ?');

    $conexion->begin_transaction();
    try {
        foreach ($lote as $id => $notas) {
            $id = (int) $id;
            if ($id < 1 || !is_array($notas)) {
                throw new DomainException('La asignación es inválida.');
            }
            $buscar->bind_param('iii', $id, $admin, $profesor);
            $buscar->execute();
            if (!$buscar->get_result()->fetch_assoc()) {
                throw new DomainException('Tu cuenta no puede editar esa asignación.');
            }

            // Se validan las 4 unidades (vacío = sin calificación).
            $unidades = [];
            $suma = 0;
            $cuantas = 0;
            for ($i = 1; $i <= 4; $i++) {
                $valor = isset($notas['unidad' . $i]) ? $notas['unidad' . $i] : '';
                if ($valor === '') {
                    $unidades[] = null;
                    continue;
                }
                if (!is_numeric($valor) || $valor < 0 || $valor > 100) {
                    throw new DomainException('Las calificaciones deben estar entre 0 y 100.');
                }
                $unidades[] = (float) $valor;
                $suma += $valor;
                $cuantas++;
            }

            // El promedio se calcula con las unidades capturadas.
            $promedio = $cuantas > 0 ? $suma / $cuantas : null;
            $guardar->bind_param('dddddi', $unidades[0], $unidades[1], $unidades[2], $unidades[3], $promedio, $id);
            $guardar->execute();
        }
        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }
}
