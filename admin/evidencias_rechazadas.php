<?php

session_start();

include '../config/conexion.php';
include '../includes/header.php';
require_once '../ia_helper.php';

$sql = "SELECT
e.id,
u.nombre AS docente,
a.titulo AS actividad,
e.archivo,
e.estado,
e.comentario
FROM evidencias e
INNER JOIN usuarios u ON e.usuario_id = u.id
INNER JOIN actividades a ON e.actividad_id = a.id
WHERE e.estado IN ('Devuelto', 'Rechazado', 'Pendiente revisión docente')
ORDER BY e.id DESC";

$devueltas = $conn->query($sql);

?>

<h1>🔁 Evidencias devueltas</h1>

<table style="width:100%; background:white; border-radius:10px; overflow:hidden; box-shadow:0px 0px 10px rgba(0,0,0,0.1);">

<tr style="background:#1f3a68;color:white;">
    <th style="padding:15px;">Docente</th>
    <th style="padding:15px;">Actividad</th>
    <th style="padding:15px;">Archivo</th>
    <th style="padding:15px;">Comentario RH</th>
    <th style="padding:15px;">Motivo Técnico (IA)</th>
    <th style="padding:15px;">Recomendación (IA)</th>
</tr>

<?php if($devueltas && $devueltas->num_rows > 0){ ?>
    <?php while($ev = $devueltas->fetch_assoc()){ ?>
    <?php
        $res_ia = consultar_ia('clasificar_devolucion', [
            'comentario' => $ev['comentario'] ?? ''
        ]);
        $motivo_ia = $res_ia['categoria'] ?? 'Sin clasificar';
        $recomendacion_ia = $res_ia['recomendacion'] ?? 'Revisa los datos y vuelve a subir tu constancia.';
    ?>
    <tr>
        <td style="padding:15px;"><?php echo htmlspecialchars($ev['docente']); ?></td>
        <td style="padding:15px;"><?php echo htmlspecialchars($ev['actividad']); ?></td>
        <td style="padding:15px;">
            <a class="btn" target="_blank" href="../assets/uploads/<?php echo $ev['archivo']; ?>">Ver archivo</a>
        </td>
        <td style="padding:15px;"><?php echo htmlspecialchars($ev['comentario']); ?></td>
        <td style="padding:15px;">
            <span style="background: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 4px 10px; border-radius: 12px; font-size: 0.85em; font-weight: bold;">
                🤖 <?php echo htmlspecialchars($motivo_ia); ?>
            </span>
        </td>
        <td style="padding:15px; font-size: 0.9em; color: #1b396a;">
            💡 <?php echo htmlspecialchars($recomendacion_ia); ?>
        </td>
    </tr>
    <?php } ?>
<?php } else { ?>
    <tr>
        <td colspan="6" style="padding:20px; text-align:center;">No hay evidencias devueltas registradas.</td>
    </tr>
<?php } ?>

</table>

<?php include '../includes/footer.php'; ?>