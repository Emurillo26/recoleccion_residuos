<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor', 'tecnico']);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] === 'agregar_chofer') {
        try {
            $stmt = $pdo->prepare("INSERT INTO choferes (nombre_completo,empresa) VALUES (?,?)");
            $stmt->execute([trim($_POST['nombre_completo']), $_POST['empresa']]);
            registrar_auditoria($pdo, 'Chofer agregado', trim($_POST['nombre_completo']));
            $mensaje = 'chofer_agregado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'toggle_chofer') {
        try {
            $stmt = $pdo->prepare("UPDATE choferes SET activo=NOT activo WHERE id=?");
            $stmt->execute([$_POST['id']]);
            registrar_auditoria($pdo, 'Estado chofer cambiado', 'ID:' . $_POST['id']);
            $mensaje = 'actualizado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'editar_chofer') {
        try {
            $stmt = $pdo->prepare("UPDATE choferes SET nombre_completo=?,empresa=? WHERE id=?");
            $stmt->execute([trim($_POST['nombre_completo']), $_POST['empresa'], $_POST['id']]);
            registrar_auditoria($pdo, 'Chofer editado', 'ID:' . $_POST['id']);
            $mensaje = 'chofer_editado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'editar_precio') {
        try {
            $stmt = $pdo->prepare("UPDATE materiales_acopio SET precio_por_kg=? WHERE id=?");
            $stmt->execute([$_POST['precio_por_kg'], $_POST['id']]);
            registrar_auditoria($pdo, 'Precio material editado', 'ID:' . $_POST['id']);
            $mensaje = 'precio_editado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'editar_ruta') {
        try {
            $stmt = $pdo->prepare("UPDATE rutas SET nombre=?,descripcion=?,dias_ordinario=?,dias_valorizable=?,dias_no_tradicional=? WHERE id=?");
            $stmt->execute([trim($_POST['nombre']), trim($_POST['descripcion']), trim($_POST['dias_ordinario']), trim($_POST['dias_valorizable']), trim($_POST['dias_no_tradicional']), $_POST['id']]);
            registrar_auditoria($pdo, 'Ruta editada', 'ID:' . $_POST['id']);
            $mensaje = 'ruta_editada';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
}

$choferes = $pdo->query("SELECT * FROM choferes ORDER BY empresa,nombre_completo")->fetchAll();
$materiales = $pdo->query("SELECT * FROM materiales_acopio ORDER BY nombre")->fetchAll();
$rutas = $pdo->query("SELECT * FROM rutas ORDER BY nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        .tabs {
            display: flex;
            justify-content: center;
            gap: 4px;
            margin-bottom: 24px;
            background: #fff;
            border: 1px solid var(--borde);
            border-radius: 12px;
            padding: 6px
        }

        body.dark .tabs {
            background: #1A1D27;
            border-color: rgba(255, 255, 255, 0.06)
        }

        .tab-btn {
            padding: 9px 24px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            background: none;
            cursor: pointer;
            color: var(--gris);
            border-radius: 8px;
            transition: all .15s
        }

        .tab-btn.active {
            background: #29ABE2;
            color: #fff
        }

        .tab-btn:hover:not(.active) {
            background: var(--fondo);
            color: var(--texto)
        }
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Administración';
    $page_sub = 'Gestioná choferes, rutas y materiales de acopio';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'chofer_agregado'): ?><div class="alert alert-success">✅ Chofer agregado correctamente.</div>
            <?php elseif ($mensaje === 'chofer_editado'): ?><div class="alert alert-success">✅ Chofer actualizado correctamente.</div>
            <?php elseif ($mensaje === 'precio_editado'): ?><div class="alert alert-success">✅ Precio actualizado correctamente.</div>
            <?php elseif ($mensaje === 'ruta_editada'): ?><div class="alert alert-success">✅ Ruta actualizada correctamente.</div>
            <?php elseif ($mensaje === 'actualizado'): ?><div class="alert alert-info">✅ Estado actualizado.</div>
            <?php elseif ($mensaje === 'error'): ?><div class="alert alert-error">❌ Ocurrió un error.</div><?php endif; ?>

            <div class="tabs">
                <button onclick="mostrarTab('choferes')" id="tab-choferes" class="tab-btn active">👤 Choferes</button>
                <button onclick="mostrarTab('rutas')" id="tab-rutas" class="tab-btn">🗺️ Rutas</button>
                <button onclick="mostrarTab('materiales')" id="tab-materiales" class="tab-btn">♻️ Materiales de Acopio</button>
            </div>

            <!-- TAB CHOFERES -->
            <div id="tab-content-choferes">
                <div class="panel" style="margin-bottom:20px">
                    <div class="panel-title" style="margin-bottom:20px">Agregar nuevo chofer</div>
                    <form method="POST">
                        <input type="hidden" name="accion" value="agregar_chofer">
                        <div class="grid-3">
                            <div class="form-group"><label>Nombre completo *</label><input type="text" name="nombre_completo" placeholder="Ej: Juan Pérez" required></div>
                            <div class="form-group"><label>Empresa *</label><select name="empresa" required>
                                    <option value="EBI">EBI</option>
                                    <option value="Municipal">Municipal</option>
                                </select></div>
                            <div style="display:flex;align-items:flex-end;padding-bottom:16px">
                                <button type="submit" class="btn-primary" style="padding:8px 14px;font-size:13px">+ Agregar chofer</button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:16px">Choferes registrados</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Empresa</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($choferes as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['nombre_completo']) ?></td>
                                    <td><span class="badge <?= $c['empresa'] === 'EBI' ? 'badge-blue' : 'badge-green' ?>"><?= $c['empresa'] ?></span></td>
                                    <td><span class="badge <?= $c['activo'] ? 'badge-green' : 'badge-gray' ?>"><?= $c['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <button onclick="abrirEditarChofer(<?= htmlspecialchars(json_encode($c)) ?>)" class="btn-secondary" style="font-size:12px;padding:5px 10px">Editar</button>
                                            <form method="POST" style="display:inline">
                                                <input type="hidden" name="accion" value="toggle_chofer">
                                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                <button type="submit" class="btn-secondary" style="font-size:12px;padding:5px 10px"><?= $c['activo'] ? 'Desactivar' : 'Activar' ?></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB RUTAS -->
            <div id="tab-content-rutas" style="display:none">
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:16px">Rutas registradas</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Días ordinario</th>
                                <th>Días valorizable</th>
                                <th>Días no tradicional</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rutas as $r): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['nombre']) ?></strong></td>
                                    <td style="color:var(--gris);font-size:12px"><?= htmlspecialchars($r['dias_ordinario'] ?? '—') ?></td>
                                    <td style="color:var(--gris);font-size:12px"><?= htmlspecialchars($r['dias_valorizable'] ?? '—') ?></td>
                                    <td style="color:var(--gris);font-size:12px"><?= htmlspecialchars($r['dias_no_tradicional'] ?? '—') ?></td>
                                    <td><button onclick="abrirEditarRuta(<?= htmlspecialchars(json_encode($r)) ?>)" class="btn-secondary" style="font-size:12px;padding:5px 10px">Editar</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB MATERIALES -->
            <div id="tab-content-materiales" style="display:none">
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:16px">Precios de materiales de acopio</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Precio actual (₡/kg)</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materiales as $m): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
                                    <td>₡<?= number_format($m['precio_por_kg'], 0) ?>/kg</td>
                                    <td><button onclick="abrirEditarPrecio(<?= $m['id'] ?>,'<?= htmlspecialchars($m['nombre']) ?>',<?= $m['precio_por_kg'] ?>)" class="btn-secondary" style="font-size:12px;padding:5px 10px">Editar precio</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL EDITAR CHOFER -->
    <div class="modal-overlay" id="modal-chofer">
        <div class="modal-box" style="max-width:440px">
            <div class="modal-title">Editar chofer</div>
            <form method="POST">
                <input type="hidden" name="accion" value="editar_chofer">
                <input type="hidden" name="id" id="chofer-id">
                <div class="form-group"><label>Nombre completo *</label><input type="text" name="nombre_completo" id="chofer-nombre" required></div>
                <div class="form-group"><label>Empresa *</label>
                    <select name="empresa" id="chofer-empresa" required>
                        <option value="EBI">EBI</option>
                        <option value="Municipal">Municipal</option>
                    </select>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px">
                    <button type="button" onclick="cerrarModal('modal-chofer')" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR PRECIO -->
    <div class="modal-overlay" id="modal-precio">
        <div class="modal-box" style="max-width:400px">
            <div class="modal-title">Editar precio de material</div>
            <form method="POST">
                <input type="hidden" name="accion" value="editar_precio">
                <input type="hidden" name="id" id="precio-id">
                <div class="form-group"><label id="precio-label">Precio (₡/kg)</label><input type="number" name="precio_por_kg" id="precio-valor" step="0.01" min="0" required></div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px">
                    <button type="button" onclick="cerrarModal('modal-precio')" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar precio</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR RUTA -->
    <div class="modal-overlay" id="modal-ruta">
        <div class="modal-box" style="max-width:500px">
            <div class="modal-title">Editar ruta</div>
            <form method="POST">
                <input type="hidden" name="accion" value="editar_ruta">
                <input type="hidden" name="id" id="ruta-id">
                <div class="form-group"><label>Nombre de la ruta *</label><input type="text" name="nombre" id="ruta-nombre" required></div>
                <div class="form-group"><label>Descripción</label><input type="text" name="descripcion" id="ruta-descripcion" placeholder="Opcional"></div>
                <div class="form-group"><label>Días ordinario</label><input type="text" name="dias_ordinario" id="ruta-ordinario" placeholder="Ej: Lunes y miércoles"></div>
                <div class="form-group"><label>Días valorizable</label><input type="text" name="dias_valorizable" id="ruta-valorizable" placeholder="Ej: Martes"></div>
                <div class="form-group"><label>Días no tradicional</label><input type="text" name="dias_no_tradicional" id="ruta-no-tradicional" placeholder="Ej: 1er lunes de cada mes"></div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px">
                    <button type="button" onclick="cerrarModal('modal-ruta')" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function mostrarTab(tab) {
            ['choferes', 'rutas', 'materiales'].forEach(t => {
                document.getElementById('tab-content-' + t).style.display = t === tab ? 'block' : 'none';
                const btn = document.getElementById('tab-' + t);
                btn.classList.toggle('active', t === tab);
            });
        }

        function abrirEditarChofer(c) {
            document.getElementById('chofer-id').value = c.id;
            document.getElementById('chofer-nombre').value = c.nombre_completo;
            document.getElementById('chofer-empresa').value = c.empresa;
            document.getElementById('modal-chofer').classList.add('active');
        }

        function abrirEditarPrecio(id, nombre, precio) {
            document.getElementById('precio-id').value = id;
            document.getElementById('precio-label').textContent = 'Nuevo precio para ' + nombre + ' (₡/kg)';
            document.getElementById('precio-valor').value = precio;
            document.getElementById('modal-precio').classList.add('active');
        }

        function abrirEditarRuta(r) {
            document.getElementById('ruta-id').value = r.id;
            document.getElementById('ruta-nombre').value = r.nombre;
            document.getElementById('ruta-descripcion').value = r.descripcion || '';
            document.getElementById('ruta-ordinario').value = r.dias_ordinario || '';
            document.getElementById('ruta-valorizable').value = r.dias_valorizable || '';
            document.getElementById('ruta-no-tradicional').value = r.dias_no_tradicional || '';
            document.getElementById('modal-ruta').classList.add('active');
        }

        function cerrarModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        document.querySelectorAll('.modal-overlay').forEach(m => {
            m.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('active');
            });
        });
    </script>
</body>

</html>