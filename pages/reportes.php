<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();

$tipos = $pdo->query("SELECT * FROM tipos_residuo ORDER BY nombre")->fetchAll();
$periodo = $_GET['periodo'] ?? 'mensual';
$fecha_ini = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipos_sel = $_GET['tipos'] ?? [];

switch ($periodo) {
    case 'diario':
        $agrupacion = "DATE(r.fecha)";
        $formato_label = "%d/%m/%Y";
        break;
    case 'cuatrimestral':
        $agrupacion = "WEEK(r.fecha)";
        $formato_label = "%d/%m";
        break;
    case 'semestral':
    case 'anual':
        $agrupacion = "MONTH(r.fecha)";
        $formato_label = "%m/%Y";
        break;
    default:
        $agrupacion = "DATE(r.fecha)";
        $formato_label = "%d/%m";
}

$where = "WHERE r.fecha BETWEEN ? AND ?";
$params = [$fecha_ini, $fecha_fin];
if (!empty($tipos_sel)) {
    $placeholders = implode(',', array_fill(0, count($tipos_sel), '?'));
    $where .= " AND r.id_tipo_residuo IN ($placeholders)";
    $params = array_merge($params, $tipos_sel);
}

$stmt_tot = $pdo->prepare("SELECT COUNT(*) as total,COALESCE(SUM(peso_toneladas),0) as toneladas FROM registros_recoleccion r $where");
$stmt_tot->execute($params);
$totales = $stmt_tot->fetch();

$stmt_linea = $pdo->prepare("SELECT DATE_FORMAT(r.fecha,'$formato_label') as periodo,COALESCE(SUM(r.peso_toneladas),0) as toneladas FROM registros_recoleccion r $where GROUP BY $agrupacion ORDER BY r.fecha ASC");
$stmt_linea->execute($params);
$datos_linea = $stmt_linea->fetchAll();

$stmt_tipo = $pdo->prepare("SELECT t.nombre,COALESCE(SUM(r.peso_toneladas),0) as toneladas FROM registros_recoleccion r JOIN tipos_residuo t ON r.id_tipo_residuo=t.id $where GROUP BY t.id,t.nombre ORDER BY toneladas DESC");
$stmt_tipo->execute($params);
$datos_tipo = $stmt_tipo->fetchAll();

$stmt_ruta = $pdo->prepare("SELECT ru.nombre,COALESCE(SUM(r.peso_toneladas),0) as toneladas,COUNT(*) as registros FROM registros_recoleccion r JOIN rutas ru ON r.id_ruta=ru.id $where GROUP BY ru.id,ru.nombre ORDER BY toneladas DESC");
$stmt_ruta->execute($params);
$por_ruta = $stmt_ruta->fetchAll();

$max_ruta = count($por_ruta) > 0 ? max(array_column($por_ruta, 'toneladas')) : 1;
$colores = ['#1B3A6B', '#29ABE2', '#4CAF82', '#F5A623', '#7B6DD4', '#E85D5D', '#00B4A0', '#6DD4F0', '#8BC34A', '#7A9BB5'];
$periodos_nombres = ['diario' => 'Diario', 'mensual' => 'Mensual', 'cuatrimestral' => 'Cuatrimestral', 'semestral' => 'Semestral', 'anual' => 'Anual'];

$total_ton = $totales['toneladas'] > 0 ? $totales['toneladas'] : 1;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>

<body>
    <?php include '../includes/navbar.php'; ?>
    <?php $page_title = 'Reportes de recolección';
    $page_sub = 'Filtrá por período y tipo de residuo';
    include '../includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <div class="panel" style="margin-bottom:20px">
                <form method="GET">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:12px;margin-bottom:14px;align-items:flex-end">
                        <div class="form-group" style="margin:0">
                            <label>Período</label>
                            <select name="periodo">
                                <?php foreach ($periodos_nombres as $val => $label): ?>
                                    <option value="<?= $val ?>" <?= $periodo === $val ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0"><label>Fecha inicio</label><input type="date" name="fecha_inicio" value="<?= $fecha_ini ?>"></div>
                        <div class="form-group" style="margin:0"><label>Fecha fin</label><input type="date" name="fecha_fin" value="<?= $fecha_fin ?>"></div>
                        <div style="display:flex;gap:8px;align-items:flex-end">
                            <button type="submit" class="btn-primary" style="padding:9px 16px">Aplicar</button>
                            <a href="/recoleccion_residuos/pages/reportes.php" class="btn-secondary">Limpiar</a>
                        </div>
                    </div>
                    <div>
                        <label style="font-size:13px;font-weight:500;color:var(--gris);display:block;margin-bottom:8px">Tipos de residuo</label>
                        <div style="display:flex;flex-wrap:wrap;gap:8px">
                            <?php foreach ($tipos as $t): ?>
                                <label style="display:flex;align-items:center;gap:5px;font-size:13px;cursor:pointer;background:#F4F6F9;padding:5px 10px;border-radius:20px;border:1px solid <?= in_array($t['id'], $tipos_sel) ? '#29ABE2' : '#DEE3EA' ?>;color:<?= in_array($t['id'], $tipos_sel) ? '#1B3A6B' : '#6B7280' ?>">
                                    <input type="checkbox" name="tipos[]" value="<?= $t['id'] ?>" <?= in_array($t['id'], $tipos_sel) ? 'checked' : '' ?> style="accent-color:#29ABE2">
                                    <?= htmlspecialchars($t['nombre']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </form>
            </div>

            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px">
                <div class="card">
                    <div class="card-accent" style="background:#29ABE2"></div>
                    <div class="card-label">Total registros</div>
                    <div class="card-value"><?= $totales['total'] ?></div>
                    <div class="card-sub"><?= date('d/m/Y', strtotime($fecha_ini)) ?> al <?= date('d/m/Y', strtotime($fecha_fin)) ?></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-label">Total toneladas</div>
                    <div class="card-value"><?= number_format($totales['toneladas'], 3) ?> t</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-label">Promedio por registro</div>
                    <div class="card-value"><?= $totales['total'] > 0 ? number_format($totales['toneladas'] / $totales['total'], 3) : '0.000' ?> t</div>
                </div>
            </div>

            <div class="panel" style="margin-bottom:18px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                    <div>
                        <div class="panel-title">Toneladas recolectadas por período</div>
                        <div class="panel-sub"><?= date('d/m/Y', strtotime($fecha_ini)) ?> — <?= date('d/m/Y', strtotime($fecha_fin)) ?></div>
                    </div>
                    <button onclick="exportarGraficaProfesional('lineChart','Recolección por período','<?= date('d/m/Y', strtotime($fecha_ini)) ?> al <?= date('d/m/Y', strtotime($fecha_fin)) ?>')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                </div>
                <canvas id="lineChart" height="100"></canvas>
            </div>

            <div style="display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr);gap:16px;margin-bottom:18px">
                <div class="panel" style="margin-bottom:0">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                        <div>
                            <div class="panel-title">Distribución por tipo de residuo</div>
                            <div class="panel-sub"><?= date('d/m/Y', strtotime($fecha_ini)) ?> — <?= date('d/m/Y', strtotime($fecha_fin)) ?></div>
                        </div>
                        <button onclick="exportarGraficaProfesional('donutTipo','Distribución por tipo de residuo','<?= date('d/m/Y', strtotime($fecha_ini)) ?> al <?= date('d/m/Y', strtotime($fecha_fin)) ?>')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                    </div>
                    <?php if (count($datos_tipo) > 0): ?>
                        <canvas id="donutTipo" height="200"></canvas>
                    <?php else: ?><p style="color:var(--gris);font-size:13px">No hay datos para este período.</p><?php endif; ?>
                </div>
                <div class="panel" style="margin-bottom:0">
                    <div class="panel-title" style="margin-bottom:16px">Por ruta</div>
                    <?php if (count($por_ruta) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Ruta</th>
                                    <th>Registros</th>
                                    <th>Toneladas</th>
                                    <th style="width:80px">Prop.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($por_ruta as $r): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($r['nombre']) ?></td>
                                        <td><?= $r['registros'] ?></td>
                                        <td><strong><?= number_format($r['toneladas'], 3) ?> t</strong></td>
                                        <td>
                                            <div style="background:#F0F2F5;border-radius:4px;height:8px">
                                                <div style="background:#29ABE2;border-radius:4px;height:8px;width:<?= $max_ruta > 0 ? round(($r['toneladas'] / $max_ruta) * 100) : 0 ?>%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?><p style="color:var(--gris);font-size:13px">No hay datos.</p><?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <script>
        const colores = <?= json_encode($colores) ?>;
        const fechaIni = '<?= date('d/m/Y', strtotime($fecha_ini)) ?>';
        const fechaFin = '<?= date('d/m/Y', strtotime($fecha_fin)) ?>';

        new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($datos_linea, 'periodo')) ?>,
                datasets: [{
                    label: 'Toneladas recolectadas',
                    data: <?= json_encode(array_column($datos_linea, 'toneladas')) ?>,
                    borderColor: '#29ABE2',
                    backgroundColor: 'rgba(41,171,226,0.08)',
                    borderWidth: 2.5,
                    pointRadius: 5,
                    pointBackgroundColor: '#29ABE2',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: {
                                size: 12
                            },
                            color: '#1A2B3C',
                            boxWidth: 12
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return ' ' + c.parsed.y.toFixed(3) + ' toneladas';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: '#F0F2F5'
                        },
                        ticks: {
                            color: '#6B7280',
                            font: {
                                size: 11
                            }
                        }
                    },
                    y: {
                        grid: {
                            color: '#F0F2F5'
                        },
                        ticks: {
                            color: '#6B7280',
                            font: {
                                size: 11
                            },
                            callback: function(v) {
                                return v.toFixed(1) + 't'
                            }
                        },
                        beginAtZero: true
                    }
                }
            }
        });

        <?php if (count($datos_tipo) > 0): ?>
            const totalTon = <?= $total_ton ?>;
            new Chart(document.getElementById('donutTipo'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($datos_tipo, 'nombre')) ?>,
                    datasets: [{
                        data: <?= json_encode(array_column($datos_tipo, 'toneladas')) ?>,
                        backgroundColor: colores.slice(0, <?= count($datos_tipo) ?>),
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
                                    const pct = (c.parsed / totalTon * 100).toFixed(1);
                                    return ' ' + c.label + ': ' + c.parsed.toFixed(3) + 't (' + pct + '%)'
                                }
                            }
                        }
                    }
                }
            });
        <?php endif; ?>

        function exportarGraficaProfesional(canvasId, titulo, periodo) {
            const canvas = document.getElementById(canvasId);
            const margen = 40;
            const alturaExtra = 100;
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
            ctx.fillText('Municipalidad de Montes de Oca — Sistema de Recolección de Residuos', margen, 35);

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
            v.document.write('<br><a href="' + img + '" download="reporte_' + titulo.toLowerCase().replace(/ /g, '_') + '_' + new Date().toISOString().slice(0, 10) + '.png" style="margin-top:16px;padding:10px 24px;background:#29ABE2;color:#fff;border-radius:8px;text-decoration:none;font-family:Arial;font-weight:600">⬇ Descargar imagen</a>');
            v.document.write('</body></html>');
        }
    </script>
</body>

</html>