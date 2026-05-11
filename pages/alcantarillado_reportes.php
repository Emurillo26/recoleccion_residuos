<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();

$mes_actual = date('Y-m');
$mes = $_GET['mes'] ?? $mes_actual;
$anio = substr($mes, 0, 4);
$mes_n = substr($mes, 5, 2);

$meses_es = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
$mes_nombre = $meses_es[date('F', strtotime($mes . '-01'))] . ' ' . date('Y', strtotime($mes . '-01'));

$stmt = $pdo->prepare("SELECT COUNT(*) as total, COALESCE(SUM(galones),0) as galones, COALESCE(SUM(m3),0) as m3, COALESCE(SUM(costo_total),0) as costo_total, SUM(CASE WHEN estado='PAGADA' THEN 1 ELSE 0 END) as pagadas, SUM(CASE WHEN estado='PENDIENTE' THEN 1 ELSE 0 END) as pendientes FROM registros_alcantarillado WHERE YEAR(fecha)=? AND MONTH(fecha)=?");
$stmt->execute([$anio, $mes_n]);
$totales = $stmt->fetch();

// Por semana del mes
$stmt_sem = $pdo->prepare("SELECT WEEK(fecha,1) as semana, COUNT(*) as registros, SUM(galones) as galones, SUM(m3) as m3, SUM(costo_total) as costo FROM registros_alcantarillado WHERE YEAR(fecha)=? AND MONTH(fecha)=? GROUP BY WEEK(fecha,1) ORDER BY semana");
$stmt_sem->execute([$anio, $mes_n]);
$por_semana = $stmt_sem->fetchAll();

// Evolución mensual del año
$stmt_anual = $pdo->prepare("SELECT MONTH(fecha) as mes, COUNT(*) as registros, SUM(galones) as galones, SUM(costo_total) as costo FROM registros_alcantarillado WHERE YEAR(fecha)=? GROUP BY MONTH(fecha) ORDER BY mes");
$stmt_anual->execute([$anio]);
$por_mes = $stmt_anual->fetchAll();

$meses_labels = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$datos_meses = array_fill(1, 12, 0);
$datos_costos = array_fill(1, 12, 0);
foreach ($por_mes as $m) {
    $datos_meses[$m['mes']] = $m['galones'];
    $datos_costos[$m['mes']] = $m['costo'];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alcantarillado — Reportes</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Reportes — Alcantarillado';
    $page_sub = 'Análisis de descargas de lodos por período';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <div class="panel" style="margin-bottom:20px">
                <form method="GET" style="display:flex;gap:12px;align-items:flex-end">
                    <div class="form-group" style="margin:0"><label>Período</label><input type="month" name="mes" value="<?= $mes ?>"></div>
                    <button type="submit" class="btn-primary" style="padding:9px 16px">Generar reporte</button>
                    <a href="/recoleccion_residuos/pages/alcantarillado_reportes.php" class="btn-secondary">Limpiar</a>
                </form>
            </div>

            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px">
                <div class="card">
                    <div class="card-accent" style="background:#29ABE2"></div>
                    <div class="card-label">Registros</div>
                    <div class="card-value"><?= $totales['total'] ?></div>
                    <div class="card-sub"><?= $mes_nombre ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-label">Total galones</div>
                    <div class="card-value"><?= number_format($totales['galones'], 2) ?></div>
                    <div class="card-sub">descargas del mes</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#7B6DD4"></div>
                    <div class="card-label">Total M³</div>
                    <div class="card-value"><?= number_format($totales['m3'], 4) ?></div>
                    <div class="card-sub">metros cúbicos</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-label">Costo total</div>
                    <div class="card-value">₡<?= number_format($totales['costo_total'], 0) ?></div>
                    <div class="card-sub">del período</div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-bottom:20px">
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-label">Registros pagados</div>
                    <div class="card-value" style="color:#2E7D52"><?= $totales['pagadas'] ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#E85D5D"></div>
                    <div class="card-label">Registros pendientes</div>
                    <div class="card-value" style="color:#E85D5D"><?= $totales['pendientes'] ?></div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;margin-bottom:18px">
                <div class="panel" style="margin-bottom:0">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                        <div>
                            <div class="panel-title">Galones por mes — <?= $anio ?></div>
                            <div class="panel-sub">Evolución anual de descargas</div>
                        </div>
                        <button onclick="exportarGrafica('chartGalones','Galones por mes','<?= $mes_nombre ?>')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                    </div>
                    <canvas id="chartGalones" height="200"></canvas>
                </div>
                <div class="panel" style="margin-bottom:0">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                        <div>
                            <div class="panel-title">Costo mensual — <?= $anio ?></div>
                            <div class="panel-sub">Evolución anual de costos</div>
                        </div>
                        <button onclick="exportarGrafica('chartCostos','Costo mensual','<?= $mes_nombre ?>')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                    </div>
                    <canvas id="chartCostos" height="200"></canvas>
                </div>
            </div>

            <?php if (count($por_semana) > 0): ?>
                <div class="panel">
                    <div class="panel-title" style="margin-bottom:16px">Resumen semanal — <?= $mes_nombre ?></div>
                    <table>
                        <thead>
                            <tr>
                                <th>Semana</th>
                                <th>Registros</th>
                                <th>Galones</th>
                                <th>M³</th>
                                <th>Costo (₡)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($por_semana as $i => $s): ?>
                                <tr>
                                    <td>Semana <?= $i + 1 ?></td>
                                    <td><?= $s['registros'] ?></td>
                                    <td><?= number_format($s['galones'], 2) ?> gal</td>
                                    <td style="color:var(--gris)"><?= number_format($s['m3'], 4) ?> m³</td>
                                    <td style="color:var(--azul-o);font-weight:600">₡<?= number_format($s['costo'], 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        const labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        const galones = [<?= implode(',', array_values($datos_meses)) ?>];
        const costos = [<?= implode(',', array_values($datos_costos)) ?>];

        new Chart(document.getElementById('chartGalones'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Galones',
                    data: galones,
                    backgroundColor: '#29ABE2',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });

        new Chart(document.getElementById('chartCostos'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Costo ₡',
                    data: costos,
                    backgroundColor: '#F5A623',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: {
                                size: 11
                            },
                            callback: v => '₡' + v.toLocaleString('es-CR')
                        }
                    }
                }
            }
        });

        function exportarGrafica(id, titulo, periodo) {
            const canvas = document.getElementById(id);
            const m = 40,
                ae = 100;
            const ec = document.createElement('canvas');
            ec.width = canvas.width + m * 2;
            ec.height = canvas.height + ae + m;
            const ctx = ec.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, ec.width, ec.height);
            ctx.fillStyle = '#1B3A6B';
            ctx.fillRect(0, 0, ec.width, 8);
            ctx.fillStyle = '#1B3A6B';
            ctx.font = 'bold 16px Arial';
            ctx.fillText('Municipalidad de Montes de Oca — Alcantarillado', m, 35);
            ctx.fillStyle = '#1A2B3C';
            ctx.font = 'bold 14px Arial';
            ctx.fillText(titulo, m, 58);
            ctx.fillStyle = '#6B7280';
            ctx.font = '12px Arial';
            ctx.fillText('Período: ' + periodo, m, 76);
            ctx.drawImage(canvas, m, ae);
            ctx.fillStyle = '#9CA3AF';
            ctx.font = '11px Arial';
            ctx.fillText('Generado el ' + new Date().toLocaleDateString('es-CR', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            }), m, ec.height - 12);
            const img = ec.toDataURL('image/png');
            const v = window.open();
            v.document.write('<html><body style="margin:0;background:#f0f0f0;display:flex;flex-direction:column;align-items:center;padding:20px"><img src="' + img + '" style="max-width:100%;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.15)"><br><a href="' + img + '" download="alcantarillado_' + new Date().toISOString().slice(0, 10) + '.png" style="margin-top:16px;padding:10px 24px;background:#29ABE2;color:#fff;border-radius:8px;text-decoration:none;font-family:Arial;font-weight:600">⬇ Descargar imagen</a></body></html>');
        }
    </script>
</body>

</html>