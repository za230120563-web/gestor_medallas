<?php

session_start();

include '../config/conexion.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['evidencia_id'], $_POST['accion'])) {
    $evidencia_id = (int)$_POST['evidencia_id'];
    $accion       = $conn->real_escape_string($_POST['accion']); // 'Aceptado' o 'Devuelto'
    $comentario   = $conn->real_escape_string(trim($_POST['comentario'] ?? ''));

    // 1. Actualizar el estado y comentario de la evidencia
    $sql_update = "UPDATE evidencias 
                   SET estado = '$accion', comentario = '$comentario' 
                   WHERE id = $evidencia_id";
    if (!$conn->query($sql_update)) {
        die("Error al actualizar evidencia: " . $conn->error);
    }

    // 2. Si fue ACEPTADA, otorgar y almacenar la medalla correspondiente al docente
    if ($accion === 'Aceptado') {
        $q_datos = $conn->query("SELECT e.usuario_id, a.medalla_id 
                                 FROM evidencias e 
                                 INNER JOIN actividades a ON e.actividad_id = a.id 
                                 WHERE e.id = $evidencia_id");

        if ($q_datos && $row = $q_datos->fetch_assoc()) {
            $docente_id = (int)$row['usuario_id'];
            $medalla_id = (int)$row['medalla_id'];

            // Insertar la medalla obtenida cada vez que se acepta una evidencia
            $sql_medalla = "INSERT INTO medallas_obtenidas (usuario_id, medalla_id) 
                            VALUES ($docente_id, $medalla_id)";

            if (!$conn->query($sql_medalla)) {
                die("Error al guardar la medalla en MySQL: " . $conn->error);
            }
        }
    }
}

header("Location: revisar_evidencias.php");
exit();

?>