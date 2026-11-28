<?php
session_start();

include '../config/conexion.php';
include '../includes/header.php';

$sql = "SELECT
u.nombre,
a.titulo,
e.archivo,
e.estado,
e.comentario,
e.validacion_ia,
e.confianza_ia
FROM evidencias e
INNER JOIN usuarios u ON e.usuario_id = u.id
INNER JOIN actividades a ON e.actividad_id = a.id
WHERE e.estado='Aceptado'";

$resultado = $conn->query($sql);
?>

<h1>✅ Evidencias aceptadas</h1>

<table>
<tr>
<th>Docente</th>
<th>Actividad</th>
<th>Archivo</th>
<th>Dictamen IA</th>
<th>Estado</th>
<th>Comentario</th>
</tr>

<?php while($e = $resultado->fetch_assoc()){ ?>
<?php
$val_ia = $e['validacion_ia'] ?? 'Sin analizar';
$conf_ia = $e['confianza_ia'] ?? 0;
$bg_ia = ($val_ia === 'Pre-aprobado IA') ? '#198754' : (($val_ia === 'Formato Dudoso') ? '#d97706' : '#6c757d');
?>
<tr>
<td><?php echo htmlspecialchars($e['nombre']); ?></td>
<td><?php echo htmlspecialchars($e['titulo']); ?></td>
<td>
<a class="btn" target="_blank" href="../assets/uploads/<?php echo $e['archivo']; ?>">
Ver archivo
</a>
</td>
<td>
<span style="display: inline-block; white-space: nowrap; background: <?php echo $bg_ia; ?>; color: #fff; padding: 3px 9px; border-radius: 10px; font-size: 0.78em; font-weight: bold;">
<?php echo htmlspecialchars($val_ia); ?> (<?php echo $conf_ia; ?>%)
</span>
</td>
<td><?php echo htmlspecialchars($e['estado']); ?></td>
<td><?php echo htmlspecialchars($e['comentario']); ?></td>
</tr>
<?php } ?>

</table>

<?php include '../includes/footer.php'; ?>