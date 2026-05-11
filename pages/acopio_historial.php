<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor', 'tecnico']);

$materiales = $pdo->query("SELECT * FROM materiales_acopio ORDER BY nombre")->fetchAll();

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['accion'] === 'eliminar') {
        try {
            $pdo->prepare("DELETE FROM registros_acopio WHERE id=?")->execute([$_POST['id']]);
            registrar_auditoria($pdo, 'Registro acopio eliminado', 'ID:' . $_POST['id']);
            $mensaje = 'eliminado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'editar') {
        try {
            $precio = $pdo->prepare("SELECT precio_por_kg FROM materiales_acopio WHERE id=?");
            $precio->execute([$_POST['id_material']]);
            $precio_kg = $precio->fetchColumn();
            $monto = $_POST['kilos'] * $precio_kg;
            $stmt = $pdo->prepare("UPDATE registros_acopio SET fecha=?,id_material=?,kilos=?,monto=? WHERE id=?");
            $stmt->execute([$_POST['fecha'], $_POST['id_material'], $_POST['kilos'], $monto, $_POST['id']]);
            registrar_auditoria($pdo, 'Registro acopio editado', 'ID:' . $_POST['id']);
            $mensaje = 'editado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
}

$where = "WHERE 1=1";
$params = [];
if (!empty($_GET['fecha_inicio'])) {
    $where .= " AND r.fecha >= ?";
    $params[] = $_GET['fecha_inicio'];
}
if (!empty($_GET['fecha_fin'])) {
    $where .= " AND r.fecha <= ?";
    $params[] = $_GET['fecha_fin'];
}
if (!empty($_GET['id_material'])) {
    $where .= " AND r.id_material = ?";
    $params[] = $_GET['id_material'];
}

$stmt_tot = $pdo->prepare("SELECT COUNT(*) as total,COALESCE(SUM(r.kilos),0) as kilos,COALESCE(SUM(r.monto),0) as monto FROM registros_acopio r $where");
$stmt_tot->execute($params);
$totales = $stmt_tot->fetch();

$stmt = $pdo->prepare("SELECT r.id,r.fecha,r.kilos,r.monto,r.id_material,m.nombre AS material,m.precio_por_kg FROM registros_acopio r JOIN materiales_acopio m ON r.id_material=m.id $where ORDER BY r.fecha DESC,r.id DESC LIMIT 200");
$stmt->execute($params);
$registros = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acopio — Historial</title>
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
            max-width: 480px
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
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Historial — Centro de Acopio';
    $page_sub = 'Consultá, editá y filtrá todos los registros';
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
                    <div class="form-group" style="margin:0"><label>Material</label>
                        <select name="id_material">
                            <option value="">Todos</option>
                            <?php foreach ($materiales as $m): ?><option value="<?= $m['id'] ?>" <?= ($_GET['id_material'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nombre']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex;gap:8px"><button type="submit" class="btn-primary">Filtrar</button><a href="/recoleccion_residuos/pages/acopio_historial.php" class="btn-secondary">Limpiar</a></div>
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
                    <div class="card-label">Total kilos</div>
                    <div class="card-value"><?= number_format($totales['kilos'], 3) ?> kg</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#7B6DD4"></div>
                    <div class="card-label">Total toneladas</div>
                    <div class="card-value"><?= number_format($totales['kilos'] / 1000, 3) ?> t</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-label">Total monto</div>
                    <div class="card-value">₡<?= number_format($totales['monto'], 0) ?></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title">Registros de acopio</div>
                    <a href="/recoleccion_residuos/pages/exportar_excel.php?tipo=acopio" class="btn-secondary">⬇ Exportar Excel</a>
                </div>
                <?php if (count($registros) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Fecha</th>
                                <th>Material</th>
                                <th>Precio/kg</th>
                                <th>Kilos</th>
                                <th>Toneladas</th>
                                <th>Monto (₡)</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registros as $r): ?>
                                <tr>
                                    <td style="color:var(--gris);font-size:12px"><?= $r['id'] ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                                    <td><span class="badge badge-blue"><?= htmlspecialchars($r['material']) ?></span></td>
                                    <td style="color:var(--gris)">₡<?= number_format($r['precio_por_kg'], 0) ?></td>
                                    <td><strong><?= number_format($r['kilos'], 3) ?> kg</strong></td>
                                    <td style="color:var(--gris)"><?= number_format($r['kilos'] / 1000, 4) ?> t</td>
                                    <td style="color:var(--azul-o);font-weight:600">₡<?= number_format($r['monto'], 0) ?></td>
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
            <div class="modal-title">Editar registro de acopio</div>
            <form method="POST">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-group"><label>Fecha *</label><input type="date" name="fecha" id="edit-fecha" required></div>
                <div class="form-group"><label>Material *</label>
                    <select name="id_material" id="edit-material" required>
                        <?php foreach ($materiales as $m): ?><option value="<?= $m['id'] ?>" data-precio="<?= $m['precio_por_kg'] ?>"><?= htmlspecialchars($m['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Kilos *</label><input type="number" name="kilos" id="edit-kilos" step="0.001" min="0" required></div>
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
            document.getElementById('edit-material').value = r.id_material;
            document.getElementById('edit-kilos').value = r.kilos;
            document.getElementById('modal-editar').classList.add('active');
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