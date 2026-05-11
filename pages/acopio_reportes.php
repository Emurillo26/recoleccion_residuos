<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();

$mes_actual = date('Y-m');
$mes = $_GET['mes'] ?? $mes_actual;
$anio = substr($mes, 0, 4);
$mes_n = substr($mes, 5, 2);
$materiales_cat = $pdo->query("SELECT * FROM materiales_acopio ORDER BY nombre")->fetchAll();
$mats_sel = $_GET['materiales'] ?? [];

$meses_es = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
$mes_nombre = $meses_es[date('F', strtotime($mes . '-01'))] . ' ' . date('Y', strtotime($mes . '-01'));

$where_mat = "WHERE YEAR(r.fecha)=? AND MONTH(r.fecha)=?";
$params_mat = [$anio, $mes_n];
if (!empty($mats_sel)) {
    $placeholders = implode(',', array_fill(0, count($mats_sel), '?'));
    $where_mat .= " AND r.id_material IN ($placeholders)";
    $params_mat = array_merge($params_mat, $mats_sel);
}

$stmt = $pdo->prepare("SELECT COUNT(*) as total,COALESCE(SUM(kilos),0) as kilos,COALESCE(SUM(monto),0) as monto FROM registros_acopio r $where_mat");
$stmt->execute($params_mat);
$totales = $stmt->fetch();

$stmt_mat = $pdo->prepare("SELECT m.nombre,COUNT(*) as registros,COALESCE(SUM(r.kilos),0) as kilos,COALESCE(SUM(r.monto),0) as monto FROM registros_acopio r JOIN materiales_acopio m ON r.id_material=m.id $where_mat GROUP BY m.id,m.nombre ORDER BY monto DESC");
$stmt_mat->execute($params_mat);
$por_material = $stmt_mat->fetchAll();

$max_monto = count($por_material) > 0 ? max(array_column($por_material, 'monto')) : 1;
$total_monto = $totales['monto'] > 0 ? $totales['monto'] : 1;
$colores = ['#1B3A6B', '#29ABE2', '#4CAF82', '#F5A623', '#7B6DD4', '#E85D5D', '#00B4A0', '#6DD4F0', '#8BC34A', '#7A9BB5'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acopio — Reportes</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Reportes — Centro de Acopio';
    $page_sub = 'Resumen de materiales y montos por período';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <div class="panel" style="margin-bottom:20px">
                <form method="GET">
                    <div style="display:grid;grid-template-columns:auto auto;gap:12px;margin-bottom:14px;align-items:flex-end;justify-content:start">
                        <div class="form-group" style="margin:0"><label>Período</label><input type="month" name="mes" value="<?= $mes ?>"></div>
                        <div style="display:flex;gap:8px;align-items:flex-end">
                            <button type="submit" class="btn-primary" style="padding:9px 16px">Generar reporte</button>
                            <a href="/recoleccion_residuos/pages/acopio_reportes.php" class="btn-secondary">Limpiar</a>
                        </div>
                    </div>
                    <div>
                        <label style="font-size:13px;font-weight:500;color:var(--gris);display:block;margin-bottom:8px">Filtrar por material</label>
                        <div style="display:flex;flex-wrap:wrap;gap:8px">
                            <?php foreach ($materiales_cat as $m): ?>
                                <label style="display:flex;align-items:center;gap:5px;font-size:13px;cursor:pointer;background:#F4F6F9;padding:5px 10px;border-radius:20px;border:1px solid <?= in_array($m['id'], $mats_sel) ? '#29ABE2' : '#DEE3EA' ?>;color:<?= in_array($m['id'], $mats_sel) ? '#1B3A6B' : '#6B7280' ?>">
                                    <input type="checkbox" name="materiales[]" value="<?= $m['id'] ?>" <?= in_array($m['id'], $mats_sel) ? 'checked' : '' ?> style="accent-color:#29ABE2">
                                    <?= htmlspecialchars($m['nombre']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </form>
            </div>

            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px">
                <div class="card">
                    <div class="card-accent" style="background:#29ABE2"></div>
                    <div class="card-label">Total registros</div>
                    <div class="card-value"><?= $totales['total'] ?></div>
                    <div class="card-sub"><?= $mes_nombre ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-label">Total kilos</div>
                    <div class="card-value"><?= number_format($totales['kilos'], 2) ?> kg</div>
                    <div class="card-sub">materiales recuperados</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#7B6DD4"></div>
                    <div class="card-label">Total toneladas</div>
                    <div class="card-value"><?= number_format($totales['kilos'] / 1000, 3) ?> t</div>
                    <div class="card-sub">materiales recuperados</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-label">Monto total</div>
                    <div class="card-value">₡<?= number_format($totales['monto'], 0) ?></div>
                    <div class="card-sub">vendido a CAPRI</div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:16px;margin-bottom:18px">
                <div class="panel" style="margin-bottom:0">
                    <div class="panel-title" style="margin-bottom:16px">Resumen por material</div>
                    <?php if (count($por_material) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th>Kilos</th>
                                    <th>Toneladas</th>
                                    <th>Monto (₡)</th>
                                    <th>%</th>
                                    <th style="width:80px">Prop.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($por_material as $i => $m): ?>
                                    <tr>
                                        <td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= $colores[$i % count($colores)] ?>;margin-right:6px"></span><?= htmlspecialchars($m['nombre']) ?></td>
                                        <td><?= number_format($m['kilos'], 2) ?> kg</td>
                                        <td style="color:var(--gris)"><?= number_format($m['kilos'] / 1000, 3) ?> t</td>
                                        <td><strong>₡<?= number_format($m['monto'], 0) ?></strong></td>
                                        <td style="color:var(--gris)"><?= number_format($m['monto'] / $total_monto * 100, 1) ?>%</td>
                                        <td>
                                            <div style="background:#F0F2F5;border-radius:4px;height:8px">
                                                <div style="background:<?= $colores[$i % count($colores)] ?>;border-radius:4px;height:8px;width:<?= $max_monto > 0 ? round(($m['monto'] / $max_monto) * 100) : 0 ?>%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?><p style="color:var(--gris);font-size:13px">No hay datos para este período.</p><?php endif; ?>
                </div>
                <div class="panel" style="margin-bottom:0">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                        <div>
                            <div class="panel-title">Distribución por monto</div>
                            <div class="panel-sub"><?= $mes_nombre ?></div>
                        </div>
                        <button onclick="exportarGraficaProfesional('donutMaterial','Distribución por monto — Acopio','<?= $mes_nombre ?>')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                    </div>
                    <?php if (count($por_material) > 0): ?>
                        <canvas id="donutMaterial" height="200"></canvas>
                    <?php else: ?><p style="color:var(--gris);font-size:13px">No hay datos para este período.</p><?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <script>
        const totalMonto = <?= $total_monto ?>;
        <?php if (count($por_material) > 0): ?>
            new Chart(document.getElementById('donutMaterial'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($por_material, 'nombre')) ?>,
                    datasets: [{
                        data: <?= json_encode(array_column($por_material, 'monto')) ?>,
                        backgroundColor: <?= json_encode(array_slice(['#1B3A6B', '#29ABE2', '#4CAF82', '#F5A623', '#7B6DD4', '#E85D5D', '#00B4A0', '#6DD4F0', '#8BC34A', '#7A9BB5'], 0, count($por_material))) ?>,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '60%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: {
                                    size: 12
                                },
                                color: '#1A2B3C',
                                boxWidth: 12,
                                padding: 12
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    const pct = (c.parsed / totalMonto * 100).toFixed(1);
                                    return ' ' + c.label + ': ₡' + c.parsed.toLocaleString('es-CR') + ' (' + pct + '%)'
                                }
                            }
                        }
                    }
                }
            });
        <?php endif; ?>

        function exportarGraficaProfesional(canvasId, titulo, periodo) {
            const canvas = document.getElementById(canvasId);
            const margen = 40,
                alturaExtra = 100;
            const ec = document.createElement('canvas');
            ec.width = canvas.width + margen * 2;
            ec.height = canvas.height + alturaExtra + margen;
            const ctx = ec.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, ec.width, ec.height);
            ctx.fillStyle = '#1B3A6B';
            ctx.fillRect(0, 0, ec.width, 8);
            ctx.fillStyle = '#1B3A6B';
            ctx.font = 'bold 16px Segoe UI, Arial';
            ctx.fillText('Municipalidad de Montes de Oca — Centro de Acopio CAPRI', margen, 35);
            ctx.fillStyle = '#1A2B3C';
            ctx.font = 'bold 14px Segoe UI, Arial';
            ctx.fillText(titulo, margen, 58);
            ctx.fillStyle = '#6B7280';
            ctx.font = '12px Segoe UI, Arial';
            ctx.fillText('Período: ' + periodo, margen, 76);
            ctx.drawImage(canvas, margen, alturaExtra);
            ctx.fillStyle = '#9CA3AF';
            ctx.font = '11px Segoe UI, Arial';
            const fecha = new Date().toLocaleDateString('es-CR', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            ctx.fillText('Generado el ' + fecha, margen, ec.height - 12);
            const img = ec.toDataURL('image/png');
            const v = window.open();
            v.document.write('<html><head><title>' + titulo + '</title></head><body style="margin:0;background:#f0f0f0;display:flex;flex-direction:column;align-items:center;padding:20px">');
            v.document.write('<img src="' + img + '" style="max-width:100%;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.15)">');
            v.document.write('<br><a href="' + img + '" download="acopio_' + titulo.toLowerCase().replace(/ /g, '_') + '_' + new Date().toISOString().slice(0, 10) + '.png" style="margin-top:16px;padding:10px 24px;background:#29ABE2;color:#fff;border-radius:8px;text-decoration:none;font-family:Arial;font-weight:600">⬇ Descargar imagen</a>');
            v.document.write('</body></html>');
        }
    </script>
</body>

</html>