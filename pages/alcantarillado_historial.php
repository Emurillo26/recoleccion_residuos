<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor', 'tecnico']);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['accion'] === 'eliminar') {
        try {
            $pdo->prepare("DELETE FROM registros_alcantarillado WHERE id=?")->execute([$_POST['id']]);
            registrar_auditoria($pdo, 'Registro alcantarillado eliminado', 'ID:' . $_POST['id']);
            $mensaje = 'eliminado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'editar') {
        try {
            $galones = floatval($_POST['galones']);
            $costo_unitario = floatval($_POST['costo_unitario']);
            $m3 = $galones * 0.003785;
            $costo_total = $m3 * $costo_unitario;
            $pdo->prepare("UPDATE registros_alcantarillado SET fecha=?,galones=?,m3=?,costo_unitario=?,costo_total=?,estado=? WHERE id=?")
                ->execute([$_POST['fecha'], $galones, $m3, $costo_unitario, $costo_total, $_POST['estado'], $_POST['id']]);
            registrar_auditoria($pdo, 'Registro alcantarillado editado', 'ID:' . $_POST['id']);
            $mensaje = 'editado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'cambiar_estado') {
        try {
            $nuevo = $_POST['estado_actual'] === 'PAGADA' ? 'PENDIENTE' : 'PAGADA';
            $pdo->prepare("UPDATE registros_alcantarillado SET estado=? WHERE id=?")->execute([$nuevo, $_POST['id']]);
            registrar_auditoria($pdo, 'Estado alcantarillado cambiado', 'ID:' . $_POST['id'] . ' → ' . $nuevo);
            $mensaje = 'editado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
}

$where = "WHERE 1=1";
$params = [];
if (!empty($_GET['fecha_inicio'])) {
    $where .= " AND fecha >= ?";
    $params[] = $_GET['fecha_inicio'];
}
if (!empty($_GET['fecha_fin'])) {
    $where .= " AND fecha <= ?";
    $params[] = $_GET['fecha_fin'];
}
if (!empty($_GET['estado'])) {
    $where .= " AND estado = ?";
    $params[] = $_GET['estado'];
}

$stmt_tot = $pdo->prepare("SELECT COUNT(*) as total,COALESCE(SUM(galones),0) as galones,COALESCE(SUM(m3),0) as m3,COALESCE(SUM(costo_total),0) as costo_total FROM registros_alcantarillado $where");
$stmt_tot->execute($params);
$totales = $stmt_tot->fetch();

$stmt = $pdo->prepare("SELECT * FROM registros_alcantarillado $where ORDER BY fecha DESC,id DESC LIMIT 300");
$stmt->execute($params);
$registros = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alcantarillado — Historial</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 500;
            align-items: center;
            justify-content: center
        }

        .modal-overlay.active {
            display: flex
        }

        .modal-box {
            background: #fff;
            border-radius: 14px;
            padding: 28px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto
        }

        body.dark .modal-box {
            background: #1A1D27
        }

        .modal-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--texto);
            margin-bottom: 20px
        }

        .badge-pagada {
            background: #E8F5E9;
            color: #2E7D52;
            border: 1px solid #4CAF82;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600
        }

        .badge-pendiente {
            background: #FFF3E0;
            color: #E65100;
            border: 1px solid #F5A623;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600
        }

        .toggle-btn {
            padding: 8px 20px;
            border-radius: 20px;
            border: 2px solid var(--borde);
            background: transparent;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
            margin-right: 10px
        }

        .toggle-btn.pendiente.active {
            background: #FFF3E0;
            border-color: #F5A623;
            color: #E65100
        }

        .toggle-btn.pagada.active {
            background: #E8F5E9;
            border-color: #4CAF82;
            color: #2E7D52
        }

        .toggle-btn:not(.active) {
            color: var(--gris)
        }
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Historial — Alcantarillado';
    $page_sub = 'Consultá, editá y filtrá todos los registros de descarga';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'eliminado'): ?><div class="alert alert-warning">✅ Registro eliminado correctamente.</div>
            <?php elseif ($mensaje === 'editado'): ?><div class="alert alert-success">✅ Registro actualizado correctamente.</div>
            <?php elseif ($mensaje === 'error'): ?><div class="alert alert-error">❌ Ocurrió un error.</div><?php endif; ?>

            <div class="panel" style="margin-bottom:20px">
                <form method="GET" style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:12px;align-items:flex-end">
                    <div class="form-group" style="margin:0"><label>Fecha inicio</label><input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>"></div>
                    <div class="form-group" style="margin:0"><label>Fecha fin</label><input type="date" name="fecha_fin" value="<?= $_GET['fecha_fin'] ?? '' ?>"></div>
                    <div class="form-group" style="margin:0"><label>Estado</label>
                        <select name="estado">
                            <option value="">Todos</option>
                            <option value="PENDIENTE" <?= ($_GET['estado'] ?? '') === 'PENDIENTE' ? 'selected' : '' ?>>⏳ Pendiente</option>
                            <option value="PAGADA" <?= ($_GET['estado'] ?? '') === 'PAGADA' ? 'selected' : '' ?>>✅ Pagada</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:8px"><button type="submit" class="btn-primary">Filtrar</button><a href="/recoleccion_residuos/pages/alcantarillado_historial.php" class="btn-secondary">Limpiar</a></div>
                </form>
            </div>

            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px">
                <div class="card">
                    <div class="card-accent" style="background:#29ABE2"></div>
                    <div class="card-label">Registros</div>
                    <div class="card-value"><?= $totales['total'] ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-label">Total galones</div>
                    <div class="card-value"><?= number_format($totales['galones'], 2) ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#7B6DD4"></div>
                    <div class="card-label">Total M³</div>
                    <div class="card-value"><?= number_format($totales['m3'], 4) ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-label">Costo total</div>
                    <div class="card-value">₡<?= number_format($totales['costo_total'], 0) ?></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title">Registros de alcantarillado</div>
                    <a href="/recoleccion_residuos/pages/exportar_excel.php?tipo=alcantarillado" class="btn-secondary">⬇ Exportar Excel</a>
                </div>
                <?php if (count($registros) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Fecha</th>
                                <th>Galones</th>
                                <th>M³</th>
                                <th>Costo unitario</th>
                                <th>Costo total</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registros as $r): ?>
                                <tr>
                                    <td style="color:var(--gris);font-size:12px"><?= $r['id'] ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                                    <td><?= number_format($r['galones'], 2) ?> gal</td>
                                    <td style="color:var(--gris)"><?= number_format($r['m3'], 6) ?> m³</td>
                                    <td>₡<?= number_format($r['costo_unitario'], 2) ?></td>
                                    <td style="color:var(--azul-o);font-weight:600">₡<?= number_format($r['costo_total'], 2) ?></td>
                                    <td>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="accion" value="cambiar_estado">
                                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                            <input type="hidden" name="estado_actual" value="<?= $r['estado'] ?>">
                                            <button type="submit" class="<?= $r['estado'] === 'PAGADA' ? 'badge-pagada' : 'badge-pendiente' ?>" style="border:none;cursor:pointer">
                                                <?= $r['estado'] === 'PAGADA' ? '✅ Pagada' : '⏳ Pendiente' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <button onclick="abrirEditar(<?= htmlspecialchars(json_encode($r)) ?>)" class="btn-secondary" style="font-size:12px;padding:5px 10px">Editar</button>
                                            <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar este registro?')">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                                <button type="submit" class="btn-secondary" style="font-size:12px;padding:5px 10px;border-color:#E85D5D;color:#E85D5D">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color:var(--gris);font-size:14px;padding:20px 0">No se encontraron registros.</p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <div class="modal-overlay" id="modal-editar">
        <div class="modal-box">
            <div class="modal-title">Editar registro de alcantarillado</div>
            <form method="POST">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit-id">
                <input type="hidden" name="estado" id="edit-estado-hidden" value="PENDIENTE">
                <div class="form-group"><label>Fecha *</label><input type="date" name="fecha" id="edit-fecha" required></div>
                <div class="form-group"><label>Galones *</label><input type="number" name="galones" id="edit-galones" step="0.01" min="0" required oninput="calcularEdit()"></div>
                <div class="form-group"><label>Costo unitario (₡ por M³) *</label><input type="number" name="costo_unitario" id="edit-costo" step="0.01" min="0" required oninput="calcularEdit()"></div>
                <div style="background:var(--fondo);border:1px solid var(--borde);border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px">
                    <div style="display:flex;justify-content:space-between;margin-bottom:6px"><span style="color:var(--gris)">M³:</span><span id="edit-prev-m3" style="font-weight:600">—</span></div>
                    <div style="display:flex;justify-content:space-between"><span style="color:var(--gris)">Costo total:</span><span id="edit-prev-total" style="font-weight:700;color:var(--azul-o)">—</span></div>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <div style="margin-top:6px">
                        <button type="button" class="toggle-btn pendiente active" id="edit-btn-pendiente" onclick="setEditEstado('PENDIENTE')">⏳ Pendiente</button>
                        <button type="button" class="toggle-btn pagada" id="edit-btn-pagada" onclick="setEditEstado('PAGADA')">✅ Pagada</button>
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px">
                    <button type="button" onclick="cerrarModal()" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirEditar(r) {
            document.getElementById('edit-id').value = r.id;
            document.getElementById('edit-fecha').value = r.fecha;
            document.getElementById('edit-galones').value = r.galones;
            document.getElementById('edit-costo').value = r.costo_unitario;
            setEditEstado(r.estado);
            calcularEdit();
            document.getElementById('modal-editar').classList.add('active');
        }

        function calcularEdit() {
            const g = parseFloat(document.getElementById('edit-galones').value) || 0;
            const c = parseFloat(document.getElementById('edit-costo').value) || 0;
            const m3 = g * 0.003785,
                total = m3 * c;
            document.getElementById('edit-prev-m3').textContent = g > 0 ? m3.toFixed(6) + ' m³' : '—';
            document.getElementById('edit-prev-total').textContent = total > 0 ? '₡' + total.toLocaleString('es-CR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) : '—';
        }

        function setEditEstado(val) {
            document.getElementById('edit-estado-hidden').value = val;
            document.getElementById('edit-btn-pendiente').classList.toggle('active', val === 'PENDIENTE');
            document.getElementById('edit-btn-pagada').classList.toggle('active', val === 'PAGADA');
        }

        function cerrarModal() {
            document.getElementById('modal-editar').classList.remove('active');
        }
        document.getElementById('modal-editar').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>
</body>

</html>