<?php

session_start();

include '../config/conexion.php';
include '../includes/header.php';
require_once '../ia_helper.php';

$usuario_id = (int)$_SESSION['usuario']['id'];

$sql = "SELECT
e.id,
a.titulo,
e.archivo,
e.estado,
e.comentario,
e.fecha,
e.validacion_ia,
e.confianza_ia
FROM evidencias e
INNER JOIN actividades a
ON e.actividad_id = a.id
WHERE e.usuario_id = '$usuario_id'
ORDER BY e.fecha DESC";

$evidencias = $conn->query($sql);

?>

<h1>📤 Mis evidencias</h1>

<table style="width:100%; background:white; border-radius:10px; overflow:hidden; box-shadow:0px 0px 10px rgba(0,0,0,0.1);">

<tr style="background:#1f3a68;color:white;">
    <th style="padding:15px;">Actividad</th>
    <th style="padding:15px;">Archivo</th>
    <th style="padding:15px;">Estado</th>
    <th style="padding:15px;">Validación IA (Red Neuronal)</th>
    <th style="padding:15px;">Comentario RH y Guía IA</th>
    <th style="padding:15px;">Fecha</th>
    <th style="padding:15px;">Acción</th>
</tr>

<?php if($evidencias && $evidencias->num_rows > 0){ ?>
    <?php while($ev = $evidencias->fetch_assoc()){ ?>
    <?php
        $es_devuelta = in_array($ev['estado'], ['Devuelto', 'Rechazado', 'Pendiente revisión docente']);
        $es_aceptada = ($ev['estado'] === 'Aceptado');
        $retro_ia = null;

        if ($es_devuelta) {
            $retro_ia = consultar_ia('clasificar_devolucion', [
                'comentario' => $ev['comentario'] ?? ''
            ]);
        } elseif ($es_aceptada) {
            $retro_ia = consultar_ia('generar_felicitacion', [
                'actividad' => $ev['titulo'] ?? ''
            ]);
        }
    ?>
    <tr id="fila-ev-<?php echo $ev['id']; ?>">
        <td style="padding:15px;"><?php echo htmlspecialchars($ev['titulo']); ?></td>

        <td style="padding:15px;">
            <a class="btn" target="_blank" href="../assets/uploads/<?php echo $ev['archivo']; ?>">Ver archivo</a>
        </td>

        <td style="padding:15px;"><?php echo htmlspecialchars($ev['estado']); ?></td>

        <td style="padding:12px;">
            <?php 
            $val_ia = $ev['validacion_ia'] ?? 'Sin analizar';
            $conf_ia = $ev['confianza_ia'] ?? 0;
            $bg_ia = ($val_ia === 'Pre-aprobado IA') ? '#198754' : (($val_ia === 'Formato Dudoso') ? '#d97706' : '#6c757d');
            ?>
            <span style="display: inline-block; white-space: nowrap; background: <?php echo $bg_ia; ?>; color: #fff; padding: 3px 9px; border-radius: 10px; font-size: 0.78em; font-weight: bold;">
                <?php echo htmlspecialchars($val_ia); ?> (<?php echo $conf_ia; ?>%)
            </span>
        </td>

        <td style="padding:15px;">
            <?php if(!empty($ev['comentario'])){ ?>
                <div style="margin-bottom:6px;">
                    <strong>RH:</strong> <?php echo htmlspecialchars($ev['comentario']); ?>
                </div>
            <?php } ?>

            <?php if ($retro_ia && $es_devuelta): ?>
                <div style="padding:8px 10px; background:#eef4ff; border-left:3px solid #1b396a; border-radius:6px; font-size:0.85em; color:#1b396a;">
                    <strong>🤖 Motivo: <?php echo htmlspecialchars($retro_ia['categoria']); ?></strong><br>
                    💡 <?php echo htmlspecialchars($retro_ia['recomendacion']); ?>
                </div>
            <?php elseif ($retro_ia && $es_aceptada): ?>
                <div style="padding:8px 10px; background:#e8f8ee; border-left:3px solid #198754; border-radius:6px; font-size:0.85em; color:#14532d;">
                    <strong>🏅 <?php echo htmlspecialchars($retro_ia['categoria']); ?></strong><br>
                    🎉 <?php echo htmlspecialchars($retro_ia['recomendacion']); ?>
                </div>
            <?php endif; ?>
        </td>

        <td style="padding:15px;"><?php echo $ev['fecha']; ?></td>

        <td style="padding:15px;">
            <div style="display:flex; flex-direction:column; gap:8px; align-items:flex-start;">
                <?php if($es_devuelta){ ?>
                    <a class="btn" href="reenviar_evidencia.php?id=<?php echo $ev['id']; ?>">🔄 Reenviar</a>
                <?php } ?>

                <button type="button"
                        onclick="eliminarEvidencia(<?php echo $ev['id']; ?>, '<?php echo htmlspecialchars($ev['titulo'], ENT_QUOTES); ?>')"
                        style="background:#ef6f6f; color:#5c0000; border:none; padding:7px 12px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:0.85em;">
                    🗑️ Eliminar
                </button>
            </div>
        </td>
    </tr>
    <?php } ?>
<?php } else { ?>
    <tr>
        <td colspan="7" style="padding:20px; text-align:center;">No tienes evidencias registradas.</td>
    </tr>
<?php } ?>

</table>

<script>
function eliminarEvidencia(id, titulo) {
    if (!confirm('¿Estás seguro de que deseas eliminar tu registro de "' + titulo + '"?')) return;

    fetch('eliminar_evidencia.php?id=' + id + '&ajax=1')
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                const fila = document.getElementById('fila-ev-' + id);
                if (fila) fila.remove();
            }
        });
}
</script>

<?php include '../includes/footer.php'; ?>