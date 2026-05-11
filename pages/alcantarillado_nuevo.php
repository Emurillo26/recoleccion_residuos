<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor', 'tecnico']);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $galones = floatval($_POST['galones']);
        $costo_unitario = floatval($_POST['costo_unitario']);
        $m3 = $galones * 0.003785;
        $costo_total = $m3 * $costo_unitario;
        $estado = $_POST['estado'] ?? 'PENDIENTE';
        $stmt = $pdo->prepare("INSERT INTO registros_alcantarillado (fecha, galones, m3, costo_unitario, costo_total, estado) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$_POST['fecha'], $galones, $m3, $costo_unitario, $costo_total, $estado]);
        registrar_auditoria($pdo, 'Nuevo registro alcantarillado', 'Fecha:' . $_POST['fecha'] . ' Galones:' . $galones);
        $mensaje = 'exito';
    } catch (Exception $e) {
        $mensaje = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alcantarillado — Nuevo registro</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        .calc-preview {
            background: var(--fondo);
            border: 1px solid var(--borde);
            border-radius: 10px;
            padding: 16px;
            margin-top: 4px
        }

        .calc-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            border-bottom: 1px solid var(--borde);
            font-size: 13px
        }

        .calc-row:last-child {
            border-bottom: none;
            font-size: 15px;
            font-weight: 700;
            color: var(--azul-o)
        }

        .calc-label {
            color: var(--gris)
        }

        .calc-value {
            font-weight: 600;
            color: var(--texto)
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
    <?php $page_title = 'Nuevo registro — Alcantarillado';
    $page_sub = 'Registrá una nueva descarga de lodos para tratamiento';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'exito'): ?>
                <div class="alert alert-success">✅ Registro guardado correctamente. <a href="/recoleccion_residuos/pages/alcantarillado_nuevo.php" style="margin-left:8px;color:#2E7D52;font-weight:500">Agregar otro</a> | <a href="/recoleccion_residuos/pages/alcantarillado_historial.php" style="margin-left:8px;color:#2E7D52;font-weight:500">Ver historial</a></div>
            <?php endif; ?>
            <?php if ($mensaje === 'error'): ?>
                <div class="alert alert-error">❌ Ocurrió un error al guardar.</div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="estado" id="estado-hidden" value="PENDIENTE">
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Datos de la descarga</div>
                    <div class="grid-2-equal">
                        <div class="form-group">
                            <label>Fecha *</label>
                            <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required>
                            <div style="font-size:11px;color:var(--gris);margin-top:3px"><span style="color:#E85D5D;font-weight:600">*</span> Campo obligatorio</div>
                        </div>
                        <div class="form-group">
                            <label>Cantidad de galones *</label>
                            <input type="number" name="galones" id="galones" step="0.01" min="0" placeholder="Ej: 1665" required oninput="calcular()">
                            <div style="font-size:11px;color:var(--gris);margin-top:3px"><span style="color:#E85D5D;font-weight:600">*</span> Campo obligatorio</div>
                        </div>
                    </div>
                    <div class="grid-2-equal">
                        <div class="form-group">
                            <label>Costo unitario (₡ por M³) *</label>
                            <input type="number" name="costo_unitario" id="costo_unitario" step="0.01" min="0" placeholder="Ej: 10000" required oninput="calcular()">
                            <div style="font-size:11px;color:var(--gris);margin-top:3px"><span style="color:#E85D5D;font-weight:600">*</span> Campo obligatorio</div>
                        </div>
                        <div>
                            <label style="font-size:13px;font-weight:500;color:var(--gris);display:block;margin-bottom:6px">Cálculo automático</label>
                            <div class="calc-preview">
                                <div class="calc-row"><span class="calc-label">Galones ingresados</span><span class="calc-value" id="prev-galones">—</span></div>
                                <div class="calc-row"><span class="calc-label">Convertido a M³ (× 0.003785)</span><span class="calc-value" id="prev-m3">—</span></div>
                                <div class="calc-row"><span class="calc-label">Costo total (M³ × costo unitario)</span><span class="calc-value" id="prev-total">—</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="margin-bottom:12px">Estado del pago</div>
                    <p style="font-size:13px;color:var(--gris);margin-bottom:12px">Opcional — podés actualizarlo después desde el historial.</p>
                    <button type="button" class="toggle-btn pendiente active" id="btn-pendiente" onclick="setEstado('PENDIENTE')">⏳ Pendiente</button>
                    <button type="button" class="toggle-btn pagada" id="btn-pagada" onclick="setEstado('PAGADA')">✅ Pagada</button>
                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:24px">
                        <a href="/recoleccion_residuos/pages/alcantarillado_historial.php" class="btn-secondary">Cancelar</a>
                        <button type="submit" class="btn-primary">Guardar registro</button>
                    </div>
                </div>
            </form>

        </div>
    </div>
    <script>
        function calcular() {
            const g = parseFloat(document.getElementById('galones').value) || 0;
            const c = parseFloat(document.getElementById('costo_unitario').value) || 0;
            const m3 = g * 0.003785,
                total = m3 * c;
            document.getElementById('prev-galones').textContent = g > 0 ? g.toLocaleString('es-CR') + ' gal' : '—';
            document.getElementById('prev-m3').textContent = g > 0 ? m3.toFixed(6) + ' m³' : '—';
            document.getElementById('prev-total').textContent = total > 0 ? '₡' + total.toLocaleString('es-CR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) : '—';
        }

        function setEstado(val) {
            document.getElementById('estado-hidden').value = val;
            document.getElementById('btn-pendiente').classList.toggle('active', val === 'PENDIENTE');
            document.getElementById('btn-pagada').classList.toggle('active', val === 'PAGADA');
        }
    </script>
</body>

</html>