<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../seguridad.php';
require_once __DIR__ . '/../plantilla.php';
exigir_sesion();

$tipo = $_GET['tipo'] ?? 'boleta';
$admin = es_admin() ? 1 : 0;
$profesor = profesor_actual();
$alumno = alumno_actual();

$sql = [
    'alumnos' => ["SELECT matricula_al AS Matrícula, CONCAT_WS(' ',nombre_al,apaterno_al,amaterno_al) AS Nombre, mail_al AS Correo, tel_al AS Teléfono, estatus_al AS Estatus FROM alumnos ORDER BY nombre_al", true],
    'bajas' => ["SELECT matricula_al AS Matrícula, CONCAT_WS(' ',nombre_al,apaterno_al,amaterno_al) AS Nombre, mail_al AS Correo, tel_al AS Teléfono FROM alumnos WHERE estatus_al='BAJA' ORDER BY nombre_al", true],
    'profesores' => ["SELECT nocontrol_prof AS 'No. control', CONCAT_WS(' ',nombre_prof,apaterno_prof,amaterno_prof) AS Nombre, mail_prof AS Correo, tel_prof AS Teléfono, estatus_prof AS Estatus FROM profesores ORDER BY nombre_prof", true],
    'materias' => ["SELECT m.idmateria AS ID, m.descripcion_mat AS Materia, COUNT(am.idalumn) AS 'Cantidad de alumnos', m.estatus_mat AS Estatus FROM materias m LEFT JOIN asignar_materia am ON am.idmateria=m.idmateria GROUP BY m.idmateria,m.descripcion_mat,m.estatus_mat ORDER BY m.descripcion_mat", true],
    'grupos' => ["SELECT g.idgrupo AS ID, g.descripcion_grupo AS Grupo, COUNT(ag.idalumn) AS 'Cantidad de alumnos', g.estatus_grupo AS Estatus FROM grupos g LEFT JOIN asignar_grupo ag ON ag.idgrupo=g.idgrupo GROUP BY g.idgrupo,g.descripcion_grupo,g.estatus_grupo ORDER BY g.descripcion_grupo", true],
    'por_grupo' => ["SELECT g.descripcion_grupo AS Grupo, a.matricula_al AS Matrícula, CONCAT_WS(' ',a.nombre_al,a.apaterno_al,a.amaterno_al) AS Alumno FROM asignar_grupo ag JOIN grupos g ON g.idgrupo=ag.idgrupo JOIN alumnos a ON a.idalumn=ag.idalumn WHERE (?=1 OR ag.idprof=? OR a.idalumn=?) ORDER BY g.descripcion_grupo,a.apaterno_al", false],
    'materias_alumno' => ["SELECT a.matricula_al AS Matrícula, CONCAT_WS(' ',a.nombre_al,a.apaterno_al) AS Alumno, m.descripcion_mat AS Materia, CONCAT_WS(' ',p.nombre_prof,p.apaterno_prof) AS Profesor FROM asignar_materia am JOIN alumnos a ON a.idalumn=am.idalumn JOIN materias m ON m.idmateria=am.idmateria JOIN profesores p ON p.idprof=am.idprof WHERE (?=1 OR am.idprof=? OR a.idalumn=?) ORDER BY Alumno,Materia", false],
    'calificaciones' => ["SELECT m.descripcion_mat AS Materia, COALESCE(g.descripcion_grupo,'Sin grupo') AS Grupo, a.matricula_al AS Matrícula, CONCAT_WS(' ',a.nombre_al,a.apaterno_al) AS Alumno, am.unidad1 AS U1, am.unidad2 AS U2, am.unidad3 AS U3, am.unidad4 AS U4, am.calificacion AS Promedio FROM asignar_materia am JOIN alumnos a ON a.idalumn=am.idalumn JOIN materias m ON m.idmateria=am.idmateria LEFT JOIN asignar_grupo ag ON ag.idalumn=a.idalumn AND ag.idprof=am.idprof LEFT JOIN grupos g ON g.idgrupo=ag.idgrupo WHERE (?=1 OR am.idprof=? OR a.idalumn=?) ORDER BY Materia,Grupo,Alumno", false],
    'boleta' => ["SELECT a.matricula_al AS Matrícula, CONCAT_WS(' ',a.nombre_al,a.apaterno_al,a.amaterno_al) AS Alumno, m.descripcion_mat AS Materia, am.unidad1 AS U1, am.unidad2 AS U2, am.unidad3 AS U3, am.unidad4 AS U4, am.calificacion AS Promedio FROM asignar_materia am JOIN alumnos a ON a.idalumn=am.idalumn JOIN materias m ON m.idmateria=am.idmateria WHERE (?=1 OR am.idprof=? OR a.idalumn=?) ORDER BY Alumno,Materia", false],
];
$titulos = [
    'alumnos'=>'Lista de alumnos','bajas'=>'Alumnos dados de baja','profesores'=>'Lista de profesores',
    'materias'=>'Lista de materias','grupos'=>'Lista de grupos','por_grupo'=>'Alumnos por grupo',
    'materias_alumno'=>'Materias por alumno','calificaciones'=>'Calificaciones por materia y grupo','boleta'=>'Boleta de calificaciones'
];
if (!isset($sql[$tipo])) $tipo = 'boleta';
if ($sql[$tipo][1]) exigir_admin();

if ($sql[$tipo][1]) {
    $resultado = $conexion->query($sql[$tipo][0]);
} else {
    $consulta = $conexion->prepare($sql[$tipo][0]);
    $consulta->bind_param('iii', $admin, $profesor, $alumno);
    $consulta->execute();
    $resultado = $consulta->get_result();
}
inicio_pagina($titulos[$tipo], true);
?>
<a href="../index.php" class="btn btn-outline-secondary mb-3">Volver al menú</a>
<h1 class="h3 mb-3"><?= e($titulos[$tipo]) ?></h1>
<div class="mb-3 d-flex flex-wrap gap-2">
<?php if (es_admin()): ?>
<a class="btn btn-sm btn-outline-primary" href="?tipo=alumnos">Alumnos</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=bajas">Bajas</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=profesores">Profesores</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=materias">Materias</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=grupos">Grupos</a>
<?php endif; ?>
<a class="btn btn-sm btn-outline-primary" href="?tipo=por_grupo">Alumnos por grupo</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=materias_alumno">Materias por alumno</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=calificaciones">Calificaciones</a>
<a class="btn btn-sm btn-outline-primary" href="?tipo=boleta">Boleta</a>
</div>
<?php tabla_consulta($resultado); fin_pagina(); ?>
