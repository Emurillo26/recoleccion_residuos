<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor']);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] === 'agregar') {
        try {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre,email,password,rol) VALUES (?,?,?,?)");
            $stmt->execute([trim($_POST['nombre']), $_POST['email'], $hash, $_POST['rol']]);
            registrar_auditoria($pdo, 'Usuario creado', $_POST['email']);
            $mensaje = 'agregado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'toggle') {
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET activo=NOT activo WHERE id=? AND id != ?");
            $stmt->execute([$_POST['id'], $_SESSION['usuario_id']]);
            registrar_auditoria($pdo, 'Estado usuario cambiado', 'ID:' . $_POST['id']);
            $mensaje = 'actualizado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'cambiar_rol') {
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET rol=? WHERE id=? AND id != ?");
            $stmt->execute([$_POST['rol'], $_POST['id'], $_SESSION['usuario_id']]);
            registrar_auditoria($pdo, 'Rol cambiado', 'ID:' . $_POST['id'] . ' Rol:' . $_POST['rol']);
            $mensaje = 'actualizado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'eliminar') {
        try {
            if ($_POST['id'] != $_SESSION['usuario_id']) {
                $pdo->prepare("DELETE FROM auditoria WHERE id_usuario=?")->execute([$_POST['id']]);
                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id=? AND id != ?");
                $stmt->execute([$_POST['id'], $_SESSION['usuario_id']]);
                registrar_auditoria($pdo, 'Usuario eliminado', 'ID:' . $_POST['id']);
                $mensaje = 'eliminado';
            }
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
}

$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY rol,nombre")->fetchAll();

$roles_labels = [
    'admin' => 'Administrador',
    'gestor' => 'Gestor',
    'tecnico' => 'Técnico',
    'mantenimiento' => 'Mantenimiento',
    'visitante' => 'Visitante',
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Gestión de usuarios';
    $page_sub = 'Administrá los usuarios del sistema';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'agregado'): ?><div class="alert alert-success">✅ Usuario creado correctamente.</div>
            <?php elseif ($mensaje === 'actualizado'): ?><div class="alert alert-info">✅ Usuario actualizado correctamente.</div>
            <?php elseif ($mensaje === 'eliminado'): ?><div class="alert alert-warning">✅ Usuario eliminado correctamente.</div>
            <?php elseif ($mensaje === 'error'): ?><div class="alert alert-error">❌ Ocurrió un error. El correo puede estar duplicado.</div><?php endif; ?>

            <div class="panel" style="margin-bottom:20px">
                <div class="panel-title" style="margin-bottom:20px">Agregar nuevo usuario</div>
                <form method="POST">
                    <input type="hidden" name="accion" value="agregar">
                    <div class="grid-2-equal">
                        <div class="form-group"><label>Nombre completo *</label><input type="text" name="nombre" placeholder="Ej: María González" required></div>
                        <div class="form-group"><label>Correo institucional *</label><input type="email" name="email" placeholder="usuario@montesdeoca.go.cr" required></div>
                        <div class="form-group"><label>Contraseña *</label><input type="password" name="password" placeholder="Mínimo 6 caracteres" minlength="6" required></div>
                        <div class="form-group"><label>Rol *</label>
                            <select name="rol" required>
                                <option value="gestor">Gestor</option>
                                <option value="tecnico"> Operador</option>
                                <option value="mantenimiento">Mantenimiento</option>
                                <option value="visitante">Visitante</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end">
                        <button type="submit" class="btn-primary">+ Agregar usuario</button>
                    </div>
                </form>
            </div>

            <div class="panel">
                <div class="panel-title" style="margin-bottom:16px">Usuarios registrados</div>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px">
                                        <div style="width:32px;height:32px;border-radius:50%;background:#1B3A6B;display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:600;flex-shrink:0"><?= strtoupper(substr($u['nombre'], 0, 1)) ?></div>
                                        <?= htmlspecialchars($u['nombre']) ?>
                                        <?php if ($u['id'] == $_SESSION['usuario_id']): ?><span class="badge badge-blue" style="font-size:10px">Tú</span><?php endif; ?>
                                    </div>
                                </td>
                                <td style="color:var(--gris)"><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="accion" value="cambiar_rol">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <select name="rol" onchange="this.form.submit()" style="font-size:12px;padding:4px 8px;border-radius:6px;border:1px solid var(--borde)">
                                                <option value="admin" <?= $u['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
                                                <option value="gestor" <?= $u['rol'] === 'gestor' ? 'selected' : '' ?>>Gestor</option>
                                                <option value="tecnico" <?= $u['rol'] === 'tecnico' ? 'selected' : '' ?>>Técnico</option>
                                                <option value="mantenimiento" <?= $u['rol'] === 'mantenimiento' ? 'selected' : '' ?>>Mantenimiento</option>
                                                <option value="visitante" <?= $u['rol'] === 'visitante' ? 'selected' : '' ?>>Visitante</option>
                                            </select>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge badge-blue"><?= $roles_labels[$u['rol']] ?? $u['rol'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= $u['activo'] ? 'badge-green' : 'badge-gray' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                                <td>
                                    <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                                        <div style="display:flex;gap:6px">
                                            <form method="POST" style="display:inline">
                                                <input type="hidden" name="accion" value="toggle">
                                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn-secondary" style="font-size:12px;padding:5px 12px"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                                            </form>
                                            <form method="POST" style="display:inline" onsubmit="return confirm('¿Seguro que querés eliminar a <?= htmlspecialchars($u['nombre']) ?>? Esta acción no se puede deshacer.')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn-secondary" style="font-size:12px;padding:5px 12px;border-color:#E85D5D;color:#E85D5D">Eliminar</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size:12px;color:var(--gris)">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>

</html>