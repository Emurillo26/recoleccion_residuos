<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor', 'tecnico']);

$tipos = $pdo->query("SELECT * FROM tipos_residuo ORDER BY nombre")->fetchAll();
$rutas = $pdo->query("SELECT * FROM rutas ORDER BY nombre")->fetchAll();
$choferes = $pdo->query("SELECT * FROM choferes WHERE activo=1 ORDER BY empresa,nombre_completo")->fetchAll();

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['accion'] === 'eliminar') {
        try {
            $pdo->prepare("DELETE FROM registros_recoleccion WHERE id=?")->execute([$_POST['id']]);
            registrar_auditoria($pdo, 'Registro eliminado', 'ID:' . $_POST['id']);
            $mensaje = 'eliminado';
        } catch (Exception $e) {
            $mensaje = 'error';
        }
    }
    if ($_POST['accion'] === 'editar') {
        try {
            $stmt = $pdo->prepare("UPDATE registros_recoleccion SET fecha=?,hora=?,peso_toneladas=?,boleta=?,factura=?,id_tipo_residuo=?,id_ruta=?,placa=?,id_chofer=? WHERE id=?");
            $stmt->execute([$_POST['fecha'], $_POST['hora'] ?: null, $_POST['peso_toneladas'], $_POST['boleta'] ?: null, $_POST['factura'] ?: null, $_POST['id_tipo_residuo'], $_POST['id_ruta'], $_POST['placa'] ?: null, $_POST['id_chofer'] ?: null, $_POST['id']]);
            registrar_auditoria($pdo, 'Registro editado', 'ID:' . $_POST['id']);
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
if (!empty($_GET['id_tipo'])) {
    $where .= " AND r.id_tipo_residuo = ?";
    $params[] = $_GET['id_tipo'];
}
if (!empty($_GET['id_ruta'])) {
    $where .= " AND r.id_ruta = ?";
    $params[] = $_GET['id_ruta'];
}

$stmt_tot = $pdo->prepare("SELECT COUNT(*) as total,COALESCE(SUM(r.peso_toneladas),0) as toneladas FROM registros_recoleccion r $where");
$stmt_tot->execute($params);
$totales = $stmt_tot->fetch();

$stmt = $pdo->prepare("SELECT r.id,r.fecha,r.hora,r.peso_toneladas,r.boleta,r.factura,r.placa,t.nombre AS tipo,ru.nombre AS ruta,r.id_tipo_residuo,r.id_ruta,r.id_chofer,c.nombre_completo AS chofer,c.empresa FROM registros_recoleccion r JOIN tipos_residuo t ON r.id_tipo_residuo=t.id JOIN rutas ru ON r.id_ruta=ru.id LEFT JOIN choferes c ON r.id_chofer=c.id $where ORDER BY r.fecha DESC,r.hora DESC LIMIT 100");
$stmt->execute($params);
$registros = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial — Municipalidad de Montes de Oca</title>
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
            max-width: 600px;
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
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Historial de recolecciones';
    $page_sub = 'Consultá, editá y filtrá todos los registros';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'eliminado'): ?><div class="alert alert-warning">✅ Registro eliminado correctamente.</div>
            <?php elseif ($mensaje === 'editado'): ?><div class="alert alert-success">✅ Registro actualizado correctamente.</div>
            <?php elseif ($mensaje === 'error'): ?><div class="alert alert-error">❌ Ocurrió un error.</div><?php endif; ?>

            <div class="panel" style="margin-bottom:20px">
                <form method="GET" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:12px;align-items:flex-end">
                    <div class="form-group" style="margin:0"><label>Fecha inicio</label><input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>"></div>
                    <div class="form-group" style="margin:0"><label>Fecha fin</label><input type="date" name="fecha_fin" value="<?= $_GET['fecha_fin'] ?? '' ?>"></div>
                    <div class="form-group" style="margin:0"><label>Tipo</label><select name="id_tipo">
                            <option value="">Todos</option><?php foreach ($tipos as $t): ?><option value="<?= $t['id'] ?>" <?= ($_GET['id_tipo'] ?? '') == $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['nombre']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="form-group" style="margin:0"><label>Ruta</label><select name="id_ruta">
                            <option value="">Todas</option><?php foreach ($rutas as $r): ?><option value="<?= $r['id'] ?>" <?= ($_GET['id_ruta'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nombre']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div style="display:flex;gap:8px"><button type="submit" class="btn-primary">Filtrar</button><a href="/recoleccion_residuos/pages/historial.php" class="btn-secondary">Limpiar</a></div>
                </form>
            </div>

            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px">
                <div class="card">
                    <div class="card-accent" style="background:#29ABE2"></div>
                    <div class="card-label">Registros</div>
                    <div class="card-value"><?= $totales['total'] ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-label">Total toneladas</div>
                    <div class="card-value"><?= number_format($totales['toneladas'], 3) ?> t</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-label">Promedio</div>
                    <div class="card-value"><?= $totales['total'] > 0 ? number_format($totales['toneladas'] / $totales['total'], 3) : '0.000' ?> t</div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title">Registros de recolección</div>
                    <a href="/recoleccion_residuos/pages/exportar_excel.php?tipo=recoleccion" class="btn-secondary">⬇ Exportar Excel</a>
                </div>
                <?php if (count($registros) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Ruta</th>
                                <th>Tipo</th>
                                <th>Peso</th>
                                <th>Chofer</th>
                                <th>Empresa</th>
                                <th>Placa</th>
                                <th>Boleta</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registros as $r): ?>
                                <tr>
                                    <td style="color:var(--gris);font-size:12px"><?= $r['id'] ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                                    <td><?= $r['hora'] ? substr($r['hora'], 0, 5) : '—' ?></td>
                                    <td><?= htmlspecialchars($r['ruta']) ?></td>
                                    <td><span class="badge badge-blue"><?= htmlspecialchars($r['tipo']) ?></span></td>
                                    <td><strong><?= number_format($r['peso_toneladas'], 3) ?> t</strong></td>
                                    <td><?= htmlspecialchars($r['chofer'] ?? '—') ?></td>
                                    <td><?php if ($r['empresa']): ?><span class="badge <?= $r['empresa'] === 'EBI' ? 'badge-blue' : 'badge-green' ?>"><?= $r['empresa'] ?></span><?php else: ?>—<?php endif; ?></td>
                                    <td><?= htmlspecialchars($r['placa'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($r['boleta'] ?? '—') ?></td>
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
            <div class="modal-title">Editar registro</div>
            <form method="POST">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" id="edit-id">
                <div class="grid-3">
                    <div class="form-group"><label>Fecha *</label><input type="date" name="fecha" id="edit-fecha" required></div>
                    <div class="form-group"><label>Hora</label><input type="time" name="hora" id="edit-hora"></div>
                    <div class="form-group"><label>Tipo *</label>
                        <select name="id_tipo_residuo" id="edit-tipo" required>
                            <?php foreach ($tipos as $t): ?><option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nombre']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="grid-2-equal">
                    <div class="form-group"><label>Ruta *</label>
                        <select name="id_ruta" id="edit-ruta" required>
                            <?php foreach ($rutas as $r): ?><option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Peso (toneladas) *</label><input type="number" name="peso_toneladas" id="edit-peso" step="0.001" min="0" required></div>
                </div>
                <div class="grid-2-equal">
                    <div class="form-group"><label>Chofer</label>
                        <select name="id_chofer" id="edit-chofer">
                            <option value="">—</option>
                            <?php foreach ($choferes as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre_completo']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Placa</label><input type="text" name="placa" id="edit-placa" maxlength="20"></div>
                </div>
                <div class="grid-2-equal">
                    <div class="form-group"><label>Boleta</label><input type="text" name="boleta" id="edit-boleta"></div>
                    <div class="form-group"><label>Factura</label><input type="text" name="factura" id="edit-factura"></div>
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
            document.getElementById('edit-hora').value = r.hora ? r.hora.substring(0, 5) : '';
            document.getElementById('edit-tipo').value = r.id_tipo_residuo;
            document.getElementById('edit-ruta').value = r.id_ruta;
            document.getElementById('edit-peso').value = r.peso_toneladas;
            document.getElementById('edit-chofer').value = r.id_chofer || '';
            document.getElementById('edit-placa').value = r.placa || '';
            document.getElementById('edit-boleta').value = r.boleta || '';
            document.getElementById('edit-factura').value = r.factura || '';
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