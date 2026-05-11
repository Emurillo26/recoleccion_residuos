<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin','gestor','tecnico']);

$materiales = $pdo->query("SELECT * FROM materiales_acopio ORDER BY nombre")->fetchAll();
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $fecha = $_POST['fecha'];
        $ids = $_POST['id_material'];
        $kilos = $_POST['kilos'];
        $stmt = $pdo->prepare("INSERT INTO registros_acopio (fecha,id_material,kilos,monto) VALUES (?,?,?,?)");
        $guardados = 0;
        foreach ($ids as $i => $id_material) {
            if (!empty($id_material) && !empty($kilos[$i]) && $kilos[$i] > 0) {
                $precio = $pdo->prepare("SELECT precio_por_kg FROM materiales_acopio WHERE id=?");
                $precio->execute([$id_material]);
                $precio_kg = $precio->fetchColumn();
                $stmt->execute([$fecha, $id_material, $kilos[$i], $kilos[$i] * $precio_kg]);
                $guardados++;
            }
        }
        registrar_auditoria($pdo, 'Registro acopio', 'Fecha:' . $fecha . ' Materiales:' . $guardados);
        $mensaje = $guardados > 0 ? 'exito' : 'vacio';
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
    <title>Acopio — Nuevo registro</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        .acopio-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px
        }

        .acopio-table th {
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: var(--gris);
            padding: 0 16px 12px 0;
            border-bottom: 1px solid var(--borde);
            text-transform: uppercase;
            letter-spacing: .04em
        }

        .acopio-table td {
            padding: 12px 16px 12px 0;
            border-bottom: 1px solid #F0F2F5;
            color: var(--texto);
            vertical-align: middle;
            font-size: 14px
        }

        .acopio-table tr:last-child td {
            border-bottom: none
        }

        .acopio-input {
            width: 100%;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--borde);
            font-size: 14px;
            color: var(--texto);
            background: #fff;
            transition: border-color .15s
        }

        .acopio-input:focus {
            outline: none;
            border-color: var(--azul);
            box-shadow: 0 0 0 3px rgba(41, 171, 226, 0.12)
        }
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Nuevo registro — Centro de Acopio';
    $page_sub = 'Registrá los materiales recibidos de la Recicladora CAPRI';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'exito'): ?><div class="alert alert-success">✅ Registro guardado. <a href="/recoleccion_residuos/pages/acopio_nuevo.php" style="margin-left:8px;color:#2E7D52;font-weight:500">Agregar otro</a> | <a href="/recoleccion_residuos/pages/acopio_historial.php" style="margin-left:8px;color:#2E7D52;font-weight:500">Ver historial</a></div>
            <?php elseif ($mensaje === 'vacio'): ?><div class="alert alert-warning">⚠️ Ingresá al menos un material con kilos válidos.</div>
            <?php elseif ($mensaje === 'error'): ?><div class="alert alert-error">❌ Ocurrió un error.</div><?php endif; ?>

            <form method="POST">
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Fecha de ingreso</div>
                    <div class="form-group" style="max-width:250px"><label>Fecha *</label><input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="panel-title" style="margin-top:24px;margin-bottom:6px">Materiales recibidos</div>
                    <p style="font-size:14px;color:var(--gris);margin-bottom:16px">El monto se calcula automáticamente según el precio por kg.</p>
                    <table class="acopio-table">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Precio/kg (₡)</th>
                                <th style="width:200px">Kilos</th>
                                <th>Monto (₡)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materiales as $i => $m): ?>
                                <tr>
                                    <td style="font-weight:500"><?= htmlspecialchars($m['nombre']) ?><input type="hidden" name="id_material[]" value="<?= $m['id'] ?>"></td>
                                    <td style="color:var(--gris)">₡<?= number_format($m['precio_por_kg'], 0) ?>/kg</td>
                                    <td><input type="number" name="kilos[]" step="0.001" min="0" placeholder="0.000" class="acopio-input" data-precio="<?= $m['precio_por_kg'] ?>" oninput="calcular(this,<?= $i ?>)"></td>
                                    <td id="monto-<?= $i ?>" style="font-weight:600;color:var(--azul-o);font-size:14px">—</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="background:#F4F6F9;border-radius:10px;padding:16px 20px;margin-top:20px;display:flex;justify-content:space-between;align-items:center">
                        <span style="font-size:15px;color:var(--gris);font-weight:500">Total del registro</span>
                        <span id="total-general" style="font-size:24px;font-weight:700;color:var(--azul-o)">₡0</span>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px">
                        <a href="/recoleccion_residuos/index.php" class="btn-secondary">Cancelar</a>
                        <button type="submit" class="btn-primary">Guardar registro</button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        function calcular(input, index) {
            const kilos = parseFloat(input.value) || 0;
            const precio = parseFloat(input.dataset.precio) || 0;
            const monto = kilos * precio;
            const celda = document.getElementById('monto-' + index);
            celda.textContent = monto > 0 ? '₡' + monto.toLocaleString('es-CR', {
                minimumFractionDigits: 0
            }) : '—';
            actualizarTotal();
        }

        function actualizarTotal() {
            let total = 0;
            document.querySelectorAll('input[name="kilos[]"]').forEach(function(input) {
                total += (parseFloat(input.value) || 0) * (parseFloat(input.dataset.precio) || 0);
            });
            document.getElementById('total-general').textContent = '₡' + total.toLocaleString('es-CR', {
                minimumFractionDigits: 0
            });
        }
    </script>
</body>

</html>