<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();

$usuario = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
$usuario->execute([$_SESSION['usuario_id']]);
$usuario = $usuario->fetch();

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['accion'] === 'perfil') {
        try {
            // Manejar foto
            $foto_actual = $usuario['foto'];
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($ext, $permitidos) && $_FILES['foto']['size'] <= 2097152) {
                    $nombre_foto = 'user_' . $_SESSION['usuario_id'] . '_' . time() . '.' . $ext;
                    $destino = dirname(__DIR__) . '/assets/img/perfiles/' . $nombre_foto;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                        // Borrar foto anterior
                        if ($foto_actual && file_exists(dirname(__DIR__) . '/assets/img/perfiles/' . $foto_actual)) {
                            unlink(dirname(__DIR__) . '/assets/img/perfiles/' . $foto_actual);
                        }
                        $foto_actual = $nombre_foto;
                    }
                }
            }
            $stmt = $pdo->prepare("UPDATE usuarios SET nombre=?,email=?,foto=? WHERE id=?");
            $stmt->execute([trim($_POST['nombre']), $_POST['email'], $foto_actual, $_SESSION['usuario_id']]);
            $_SESSION['usuario_nombre'] = $_POST['nombre'];
            $_SESSION['usuario_foto'] = $foto_actual;
            registrar_auditoria($pdo, 'Perfil actualizado', 'Nombre: ' . $_POST['nombre']);
            $mensaje = 'perfil_ok';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'password') {
        if ($_POST['nueva'] !== $_POST['confirmar']) {
            $mensaje = 'pass_no_match';
        } else {
            try {
                $hash = password_hash($_POST['nueva'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET password=? WHERE id=?");
                $stmt->execute([$hash, $_SESSION['usuario_id']]);
                registrar_auditoria($pdo, 'Contraseña cambiada', '');
                $mensaje = 'pass_ok';
            } catch (Exception $e) {
                $mensaje = 'error';
            }
        }
    }
    $usuario = $pdo->prepare("SELECT * FROM usuarios WHERE id=?");
    $usuario->execute([$_SESSION['usuario_id']]);
    $usuario = $usuario->fetch();
}

$foto_url = $usuario['foto'] ? '/recoleccion_residuos/assets/img/perfiles/' . $usuario['foto'] : null;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        .foto-wrapper {
            position: relative;
            width: 80px;
            height: 80px;
            flex-shrink: 0;
            cursor: pointer;
        }

        .foto-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #1B3A6B;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #fff;
            font-weight: 700;
            overflow: hidden;
        }

        .foto-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .foto-overlay {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 26px;
            height: 26px;
            background: #29ABE2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #fff;
        }

        #foto-input {
            display: none;
        }
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Mi perfil';
    $page_sub = 'Gestioná tu información personal';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'perfil_ok'): ?><div class="alert alert-success">✅ Perfil actualizado correctamente.</div>
            <?php elseif ($mensaje === 'pass_ok'): ?><div class="alert alert-success">✅ Contraseña cambiada correctamente.</div>
            <?php elseif ($mensaje === 'pass_no_match'): ?><div class="alert alert-error">❌ Las contraseñas no coinciden.</div>
            <?php elseif ($mensaje === 'error'): ?><div class="alert alert-error">❌ Ocurrió un error.</div><?php endif; ?>

            <div class="grid-2-equal">
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Información personal</div>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="perfil">
                        <input type="file" id="foto-input" name="foto" accept="image/*" onchange="previewFoto(this)">

                        <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;padding:16px;background:#F4F6F9;border-radius:12px">
                            <div class="foto-wrapper" onclick="document.getElementById('foto-input').click()" title="Clic para cambiar foto">
                                <div class="foto-avatar" id="foto-preview">
                                    <?php if ($foto_url): ?>
                                        <img src="<?= $foto_url ?>" alt="Foto de perfil">
                                    <?php else: ?>
                                        <?= strtoupper(substr($usuario['nombre'], 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="foto-overlay">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round">
                                        <path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z" />
                                        <circle cx="12" cy="13" r="4" />
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:16px;font-weight:600;color:var(--texto)"><?= htmlspecialchars($usuario['nombre']) ?></div>
                                <div style="font-size:13px;color:var(--gris)"><?= htmlspecialchars($usuario['email']) ?></div>
                                <span class="badge badge-blue" style="margin-top:4px;display:inline-block"><?= htmlspecialchars($usuario['rol']) ?></span>
                                <div style="font-size:11px;color:var(--gris);margin-top:6px">Clic en la foto para cambiarla</div>
                            </div>
                        </div>

                        <div class="form-group"><label>Nombre completo</label><input type="text" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>" required></div>
                        <div class="form-group"><label>Correo institucional</label><input type="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required></div>
                        <div style="display:flex;justify-content:flex-end">
                            <button type="submit" class="btn-primary">Guardar cambios</button>
                        </div>
                    </form>
                </div>

                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Cambiar contraseña</div>
                    <form method="POST">
                        <input type="hidden" name="accion" value="password">
                        <div class="form-group"><label>Nueva contraseña</label><input type="password" name="nueva" placeholder="Mínimo 6 caracteres" minlength="6" required></div>
                        <div class="form-group"><label>Confirmar contraseña</label><input type="password" name="confirmar" placeholder="Repetí la contraseña" required></div>
                        <div style="display:flex;justify-content:flex-end">
                            <button type="submit" class="btn-primary">Cambiar contraseña</button>
                        </div>
                    </form>

                    <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--borde)">
                        <div class="panel-title" style="margin-bottom:12px;font-size:13px">Información de la cuenta</div>
                        <div style="display:flex;flex-direction:column;gap:8px;font-size:13px">
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--gris)">Rol</span>
                                <span style="font-weight:500"><?= ucfirst($usuario['rol']) ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--gris)">Estado</span>
                                <span class="badge <?= $usuario['activo'] ? 'badge-green' : 'badge-gray' ?>"><?= $usuario['activo'] ? 'Activo' : 'Inactivo' ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between">
                                <span style="color:var(--gris)">Miembro desde</span>
                                <span style="font-weight:500"><?= date('d/m/Y', strtotime($usuario['fecha_creacion'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        function previewFoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('foto-preview');
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview" style="width:100%;height:100%;object-fit:cover;border-radius:50%">';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>

</html>