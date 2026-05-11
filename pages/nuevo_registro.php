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
    try {
        $stmt = $pdo->prepare("INSERT INTO registros_recoleccion (fecha,hora,peso_toneladas,boleta,factura,id_tipo_residuo,id_ruta,placa,id_chofer) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$_POST['fecha'], $_POST['hora'] ?: null, $_POST['peso_toneladas'], $_POST['boleta'] ?: null, $_POST['factura'] ?: null, $_POST['id_tipo_residuo'], $_POST['id_ruta'], $_POST['placa'], $_POST['id_chofer'] ?: null]);
        registrar_auditoria($pdo, 'Nuevo registro recolección', 'Ruta ID:' . $_POST['id_ruta'] . ' Peso:' . $_POST['peso_toneladas'] . 't');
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
    <title>Nuevo registro — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        .campo-req {
            font-size: 11px;
            color: var(--gris);
            margin-top: 3px
        }

        .campo-req span {
            color: #E85D5D;
            font-weight: 600
        }
    </style>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Nuevo registro de recolección';
    $page_sub = 'Completá los campos para registrar una recolección';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <?php if ($mensaje === 'exito'): ?>
                <div class="alert alert-success">✅ Registro guardado correctamente. <a href="/recoleccion_residuos/pages/nuevo_registro.php" style="margin-left:8px;color:#2E7D52;font-weight:500">Agregar otro</a> | <a href="/recoleccion_residuos/index.php" style="margin-left:8px;color:#2E7D52;font-weight:500">Ir al dashboard</a></div>
            <?php endif; ?>
            <?php if ($mensaje === 'error'): ?>
                <div class="alert alert-error">❌ Ocurrió un error al guardar.</div>
            <?php endif; ?>

            <form method="POST">
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Información de la recolección</div>
                    <div class="grid-3">
                        <div class="form-group">
                            <label>Fecha *</label>
                            <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required>
                            <div class="campo-req"><span>*</span> Campo obligatorio</div>
                        </div>
                        <div class="form-group">
                            <label>Hora</label>
                            <input type="time" name="hora" value="<?= date('H:i') ?>">
                        </div>
                        <div class="form-group">
                            <label>Tipo de residuo *</label>
                            <select name="id_tipo_residuo" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($tipos as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="campo-req"><span>*</span> Campo obligatorio</div>
                        </div>
                    </div>
                    <div class="grid-2-equal">
                        <div class="form-group">
                            <label>Ruta *</label>
                            <select name="id_ruta" required onchange="mostrarDias(this)">
                                <option value="">Seleccione...</option>
                                <?php foreach ($rutas as $r): ?>
                                    <option value="<?= $r['id'] ?>"
                                        data-ordinario="<?= htmlspecialchars($r['dias_ordinario'] ?? 'No definido') ?>"
                                        data-valorizable="<?= htmlspecialchars($r['dias_valorizable'] ?? 'No definido') ?>"
                                        data-no-tradicional="<?= htmlspecialchars($r['dias_no_tradicional'] ?? 'No definido') ?>">
                                        <?= htmlspecialchars($r['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="campo-req"><span>*</span> Campo obligatorio</div>
                            <div id="dias-ruta" style="margin-top:6px;display:none;font-size:12px;line-height:1.8;color:var(--gris)">
                                <span style="color:#29ABE2;font-weight:600">Ordinario:</span> <span id="dias-ordinario"></span>
                                &nbsp;·&nbsp;
                                <span style="color:#4CAF82;font-weight:600">Valorizable:</span> <span id="dias-valorizable"></span>
                                &nbsp;·&nbsp;
                                <span style="color:#F5A623;font-weight:600">No tradicional:</span> <span id="dias-no-tradicional"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Peso en toneladas *</label>
                            <input type="number" name="peso_toneladas" step="0.001" min="0" placeholder="Ej: 4.250" required>
                            <div class="campo-req"><span>*</span> Campo obligatorio</div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Vehículo y chofer</div>
                    <div class="grid-2-equal">
                        <div class="form-group">
                            <label>Chofer</label>
                            <select name="id_chofer">
                                <option value="">Seleccione...</option>
                                <?php
                                $empresa_actual = '';
                                foreach ($choferes as $c):
                                    if ($c['empresa'] !== $empresa_actual):
                                        if ($empresa_actual !== '') echo '</optgroup>';
                                        echo '<optgroup label="' . $c['empresa'] . '">';
                                        $empresa_actual = $c['empresa'];
                                    endif;
                                ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre_completo']) ?></option>
                                <?php endforeach;
                                if ($empresa_actual !== '') echo '</optgroup>'; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Placa del vehículo *</label>
                            <input type="text" name="placa" placeholder="Ej: SJD 1234" maxlength="20" required>
                            <div class="campo-req"><span>*</span> Campo obligatorio</div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="margin-bottom:20px">Documentos</div>
                    <div class="grid-2-equal">
                        <div class="form-group"><label>Número de boleta</label><input type="text" name="boleta" placeholder="Ej: B-1042"></div>
                        <div class="form-group"><label>Número de factura</label><input type="text" name="factura" placeholder="Ej: F-0289"></div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:8px">
                        <a href="/recoleccion_residuos/index.php" class="btn-secondary">Cancelar</a>
                        <button type="submit" class="btn-primary">Guardar registro</button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        function mostrarDias(sel) {
            const opt = sel.options[sel.selectedIndex];
            const div = document.getElementById('dias-ruta');
            if (!opt.value) {
                div.style.display = 'none';
                return;
            }
            document.getElementById('dias-ordinario').textContent = opt.getAttribute('data-ordinario') || '—';
            document.getElementById('dias-valorizable').textContent = opt.getAttribute('data-valorizable') || '—';
            document.getElementById('dias-no-tradicional').textContent = opt.getAttribute('data-no-tradicional') || '—';
            div.style.display = 'block';
        }
    </script>
</body>

</html>