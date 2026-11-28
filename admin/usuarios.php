<?php

session_start();

include '../config/conexion.php';
include '../includes/header.php';

$rol_actual = $_SESSION['usuario']['rol_id'];

if($rol_actual != 1 && $rol_actual != 2){
    header("Location: ../dashboard.php");
    exit();
}

$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

if(!empty($buscar)) {
    if($rol_actual == 2) {
        $sql = "SELECT * FROM usuarios WHERE (nombre LIKE ? OR correo LIKE ?) AND rol_id = 3";
    } else {
        $sql = "SELECT * FROM usuarios WHERE nombre LIKE ? OR correo LIKE ?";
    }
    $stmt = $conn->prepare($sql);
    $param = "%" . $buscar . "%";
    $stmt->bind_param("ss", $param, $param);
    $stmt->execute();
    $usuarios = $stmt->get_result();
} else {
    if($rol_actual == 2) {
        $sql = "SELECT * FROM usuarios WHERE rol_id = 3";
    } else {
        $sql = "SELECT * FROM usuarios";
    }
    $usuarios = $conn->query($sql);
}

?>

<h1>👥 Registrar usuario</h1>

<form action="guardar_usuario.php" method="POST">
    <label>Nombre</label>
    <input type="text" name="nombre" required>

    <label>Correo</label>
    <input type="email" name="correo" required>

    <label>Contraseña</label>
    <input type="password" name="password" required>

    <label>Rol</label>
    <select name="rol_id" required>
        <option value="">Selecciona rol</option>
        <?php if($rol_actual == 1){ ?>
        <option value="2">División</option>
        <option value="3">Docente</option>
        <?php } ?>
        <?php if($rol_actual == 2){ ?>
        <option value="3">Docente</option>
        <?php } ?>
    </select>
    <br><br>
    <button type="submit">Guardar usuario</button>
</form>

<hr style="margin:40px 0;">

<h1 id="tabla-usuarios">📋 Usuarios registrados</h1>

<form method="GET" action="#tabla-usuarios" style="margin-bottom: 20px;">
    <input type="text" name="buscar" placeholder="Buscar por nombre o correo..." value="<?php echo htmlspecialchars($buscar); ?>">
    <button type="submit">Buscar</button>
    <?php if(!empty($buscar)){ ?>
        <a href="usuarios.php"><button type="button">Limpiar</button></a>
    <?php } ?>
</form>

<table>
<tr>
    <th>ID</th>
    <th>Nombre</th>
    <th>Correo</th>
    <th>Rol</th>
    <th>Acciones</th>
</tr>

<?php if($usuarios && $usuarios->num_rows > 0){ ?>
    <?php while($u = $usuarios->fetch_assoc()){ ?>
    <tr id="fila-<?php echo $u['id']; ?>">
        <td><?php echo $u['id']; ?></td>
        <td><?php echo $u['nombre']; ?></td>
        <td><?php echo $u['correo']; ?></td>
        <td>
        <?php
        if($u['rol_id'] == 1){ echo "RH"; }
        elseif($u['rol_id'] == 2){ echo "División"; }
        elseif($u['rol_id'] == 3){ echo "Docente"; }
        else{ echo "Sin rol"; }
        ?>
        </td>
        <td>
            <?php if($u['rol_id'] != 1 || $rol_actual == 1){ ?>
                <a href="#" 
                   onclick="eliminarUsuario(event, <?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['nombre'], ENT_QUOTES); ?>');" 
                   style="color: #dc3545; font-weight: bold; text-decoration: none;">
                   🗑️ Eliminar
                </a>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
<?php } else { ?>
    <tr>
        <td colspan="5" style="text-align: center;">No se encontraron usuarios.</td>
    </tr>
<?php } ?>
</table>

<script>
function eliminarUsuario(event, id, nombre) {
    event.preventDefault();
    if (!confirm('¿Estás seguro de que deseas eliminar a ' + nombre + '?')) return;

    fetch('eliminar_usuario.php?id=' + id + '&ajax=1')
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                const fila = document.getElementById('fila-' + id);
                if (fila) fila.remove();
            }
        });
}
</script>

<?php include '../includes/footer.php'; ?>