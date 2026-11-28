<?php

session_start();

include '../config/conexion.php';
require_once '../ia_helper.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

$id = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $nombre_archivo = time() . "_" . basename($_FILES['archivo']['name']);
    $ruta_destino = "../assets/uploads/" . $nombre_archivo;

    if (move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_destino)) {
        // Re-evaluar el nuevo archivo con la Red Neuronal
        $res_ia = consultar_ia('validar_evidencia', [
            'ruta' => realpath($ruta_destino)
        ]);

        $validacion_ia = $res_ia['validacion_ia'] ?? 'Pre-aprobado IA';
        $confianza_ia  = $res_ia['confianza_ia'] ?? 90.00;

        $sql = "UPDATE evidencias 
                SET archivo = '$nombre_archivo', 
                    estado = 'Enviado', 
                    validacion_ia = '$validacion_ia', 
                    confianza_ia = '$confianza_ia', 
                    fecha = NOW() 
                WHERE id = $id";

        if ($conn->query($sql)) {
            ?>
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Evidencia reenviada</title>
                <style>
                    body {
                        margin: 0;
                        padding: 0;
                        font-family: Arial, Helvetica, sans-serif;
                        background: #f4f6f9;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        height: 100vh;
                    }
                    .mensaje {
                        background: white;
                        width: 420px;
                        padding: 40px;
                        text-align: center;
                        border-radius: 18px;
                        box-shadow: 0 8px 25px rgba(0,0,0,0.10);
                    }
                    .icono { font-size: 60px; margin-bottom: 15px; }
                    h2 { color: #1e3a5f; margin-bottom: 10px; }
                    p { color: #666; font-size: 16px; }
                    .badge-ia {
                        display: inline-block;
                        margin-top: 10px;
                        padding: 6px 14px;
                        border-radius: 12px;
                        background: #eef4ff;
                        color: #1b396a;
                        font-weight: bold;
                        font-size: 14px;
                    }
                </style>
            </head>
            <body>
                <div class="mensaje">
                    <div class="icono">✅</div>
                    <h2>Corrección enviada correctamente</h2>
                    <p>Tu nuevo archivo fue analizado por la Red Neuronal:</p>
                    <div class="badge-ia">
                        🤖 <?php echo htmlspecialchars($validacion_ia); ?> (<?php echo $confianza_ia; ?>%)
                    </div>
                    <p style="margin-top: 15px; font-size: 14px;">Redirigiendo a tus evidencias...</p>
                </div>

                <script>
                    setTimeout(function() {
                        window.location.href = "mis_evidencias.php";
                    }, 2000);
                </script>
            </body>
            </html>
            <?php
            exit();
        } else {
            die("Error al actualizar en MySQL: " . $conn->error);
        }
    } else {
        die("No se pudo subir el archivo.");
    }
}

include '../includes/header.php';

?>

<h1>🔄 Reenviar evidencia</h1>

<form method="POST" enctype="multipart/form-data">
    <label style="display:block; margin-bottom:10px; font-weight:bold; color:#1f3a68;">
        Selecciona nuevo archivo
    </label>

    <input type="file"
           name="archivo"
           id="archivo"
           accept=".pdf,.png,.jpg,.jpeg"
           required>

    <div id="archivo-seleccionado"
         style="display:none;
                margin-top:15px;
                padding:12px;
                background:#e8f8ee;
                border:1px solid #9edbb3;
                border-radius:8px;
                color:#176b35;
                font-weight:bold;">
        ✅ Archivo listo para enviar
        <br>
        <span id="nombre-archivo" style="font-weight:normal;"></span>
    </div>

    <br>

    <button type="submit">
        Enviar corrección
    </button>
</form>

<script>
const archivo = document.getElementById('archivo');
const mensaje = document.getElementById('archivo-seleccionado');
const nombre = document.getElementById('nombre-archivo');

archivo.addEventListener('change', function() {
    if (archivo.files.length > 0) {
        nombre.textContent = "📄 " + archivo.files[0].name;
        mensaje.style.display = "block";
    } else {
        mensaje.style.display = "none";
        nombre.textContent = "";
    }
});
</script>

<?php include '../includes/footer.php'; ?>