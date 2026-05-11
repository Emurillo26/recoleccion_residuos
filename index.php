<?php
require_once 'config/db.php';
require_once 'config/session.php';
verificar_sesion();

$hoy = date('Y-m-d');
$mes = date('Y-m');
$semana_ini = date('Y-m-d', strtotime('monday this week'));
$semana_fin = date('Y-m-d', strtotime('sunday this week'));

$total_rutas = $pdo->query("SELECT COUNT(*) FROM rutas")->fetchColumn();
$rec_hoy = $pdo->query("SELECT COUNT(*) FROM registros_recoleccion WHERE fecha='$hoy'")->fetchColumn();
$ton_mes = $pdo->query("SELECT COALESCE(SUM(peso_toneladas),0) FROM registros_recoleccion WHERE DATE_FORMAT(fecha,'%Y-%m')='$mes'")->fetchColumn();
$choferes = $pdo->query("SELECT COUNT(*) FROM choferes WHERE activo=1")->fetchColumn();

$recientes = $pdo->query("
  SELECT r.fecha,r.hora,r.peso_toneladas,t.nombre AS tipo,ru.nombre AS ruta,c.nombre_completo AS chofer
  FROM registros_recoleccion r
  JOIN tipos_residuo t ON r.id_tipo_residuo=t.id
  JOIN rutas ru ON r.id_ruta=ru.id
  LEFT JOIN choferes c ON r.id_chofer=c.id
  ORDER BY r.fecha DESC,r.hora DESC LIMIT 8
")->fetchAll();

$datos_semana = $pdo->query("
  SELECT DAYOFWEEK(fecha) as dia, COALESCE(SUM(peso_toneladas),0) as toneladas
  FROM registros_recoleccion
  WHERE fecha BETWEEN '$semana_ini' AND '$semana_fin'
  GROUP BY DAYOFWEEK(fecha)
")->fetchAll(PDO::FETCH_KEY_PAIR);

$ton_por_dia = [0, 0, 0, 0, 0, 0, 0];
foreach ($datos_semana as $dia => $ton) {
    $idx = ($dia + 5) % 7;
    $ton_por_dia[$idx] = (float)$ton;
}

$datos_tipo = $pdo->query("
  SELECT t.nombre, COALESCE(SUM(r.peso_toneladas),0) as toneladas
  FROM registros_recoleccion r
  JOIN tipos_residuo t ON r.id_tipo_residuo=t.id
  WHERE DATE_FORMAT(r.fecha,'%Y-%m')='$mes'
  GROUP BY t.id,t.nombre
  ORDER BY toneladas DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
</head>

<body>

    <?php include 'includes/navbar.php'; ?>
    <?php $page_title = 'Dashboard';
    $page_sub = '';
    include 'includes/topbar.php'; ?>

    <div class="main">
        <div class="content">

            <div class="cards-grid">
                <div class="card">
                    <div class="card-accent" style="background:#29ABE2"></div>
                    <div class="card-icon" style="background:#E3F3FB"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#1B3A6B" stroke-width="2" stroke-linecap="round">
                            <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" />
                        </svg></div>
                    <div class="card-label">Rutas activas</div>
                    <div class="card-value"><?= $total_rutas ?></div>
                    <div class="card-sub"><span class="card-trend trend-up">todas operando</span></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#4CAF82"></div>
                    <div class="card-icon" style="background:#E8F5EE"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2E7D52" stroke-width="2" stroke-linecap="round">
                            <rect x="1" y="3" width="15" height="13" rx="2" />
                            <path d="M16 8h4l3 5v3h-7V8zM5.5 21a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM18.5 21a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" />
                        </svg></div>
                    <div class="card-label">Recolecciones hoy</div>
                    <div class="card-value"><?= $rec_hoy ?></div>
                    <div class="card-sub">registros del día</div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#F5A623"></div>
                    <div class="card-icon" style="background:#FEF3E2"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9A5000" stroke-width="2" stroke-linecap="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" />
                        </svg></div>
                    <div class="card-label">Toneladas este mes</div>
                    <div class="card-value"><?= number_format($ton_mes, 1) ?> t</div>
                    <div class="card-sub"><span class="card-trend trend-up">acumulado del mes</span></div>
                </div>
                <div class="card">
                    <div class="card-accent" style="background:#7B6DD4"></div>
                    <div class="card-icon" style="background:#EEEDFE"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#534AB7" stroke-width="2" stroke-linecap="round">
                            <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                        </svg></div>
                    <div class="card-label">Choferes activos</div>
                    <div class="card-value"><?= $choferes ?></div>
                    <div class="card-sub"><span class="card-trend trend-neu">Municipal + EBI</span></div>
                </div>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <div class="panel-header">
                        <div>
                            <div class="panel-title">Recolecciones de la semana</div>
                            <div class="panel-sub">toneladas por día</div>
                        </div>
                        <button onclick="exportarGrafica('lineChart','Recolecciones de la semana')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                    </div>
                    <canvas id="lineChart" height="110"></canvas>
                </div>
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title">Por tipo de residuo</div>
                        <button onclick="exportarGrafica('donutChart','Distribución por tipo de residuo')" class="btn-secondary" style="font-size:12px;padding:6px 12px">⬇ Exportar</button>
                    </div>
                    <canvas id="donutChart" height="140"></canvas>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title">Recolecciones recientes</div>
                    <a href="/recoleccion_residuos/pages/historial.php" class="btn-secondary">Ver todas</a>
                </div>
                <?php if (count($recientes) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Ruta</th>
                                <th>Tipo</th>
                                <th>Peso</th>
                                <th>Chofer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recientes as $r): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                                    <td><?= $r['hora'] ? substr($r['hora'], 0, 5) : '—' ?></td>
                                    <td><?= htmlspecialchars($r['ruta']) ?></td>
                                    <td><span class="badge badge-blue"><?= htmlspecialchars($r['tipo']) ?></span></td>
                                    <td><strong><?= number_format($r['peso_toneladas'], 3) ?> t</strong></td>
                                    <td><?= htmlspecialchars($r['chofer'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color:var(--gris);font-size:13px;padding:20px 0">No hay registros aún. <a href="/recoleccion_residuos/pages/nuevo_registro.php" style="color:var(--azul)">Agregar el primero</a></p>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <script>
        const hoy = new Date();
        const dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        const meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        const fechaSub = document.querySelector('.page-sub');
        if (fechaSub) fechaSub.textContent = dias[hoy.getDay()] + ', ' + hoy.getDate() + ' de ' + meses[hoy.getMonth()] + ' ' + hoy.getFullYear();

        const colores = ['#1B3A6B', '#29ABE2', '#4CAF82', '#F5A623', '#7B6DD4', '#E85D5D', '#00B4A0', '#6DD4F0', '#8BC34A', '#7A9BB5'];

        const lineChart = new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                datasets: [{
                    label: 'Toneladas',
                    data: <?= json_encode($ton_por_dia) ?>,
                    borderColor: '#29ABE2',
                    backgroundColor: 'rgba(41,171,226,0.06)',
                    borderWidth: 2,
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
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return ' ' + c.parsed.y.toFixed(3) + ' t';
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
            const totalTon = <?= array_sum(array_column($datos_tipo, 'toneladas')) > 0 ? array_sum(array_column($datos_tipo, 'toneladas')) : 1 ?>;
            const donutChart = new Chart(document.getElementById('donutChart'), {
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
                                    size: 11
                                },
                                color: '#6B7280',
                                boxWidth: 10,
                                padding: 8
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
        <?php else: ?>
            new Chart(document.getElementById('donutChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Sin datos'],
                    datasets: [{
                        data: [1],
                        backgroundColor: ['#DEE3EA'],
                        borderWidth: 0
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
                                    size: 11
                                },
                                color: '#6B7280',
                                boxWidth: 10
                            }
                        }
                    }
                }
            });
        <?php endif; ?>

        function exportarGrafica(canvasId, titulo) {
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
            ctx.font = 'bold 15px Segoe UI, Arial';
            ctx.fillText('Municipalidad de Montes de Oca — Sistema de Recolección de Residuos', margen, 34);
            ctx.fillStyle = '#1A2B3C';
            ctx.font = 'bold 13px Segoe UI, Arial';
            ctx.fillText(titulo, margen, 56);
            ctx.fillStyle = '#6B7280';
            ctx.font = '12px Segoe UI, Arial';
            const mes = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
            const ahora = new Date();
            ctx.fillText('Período: ' + mes[ahora.getMonth()] + ' ' + ahora.getFullYear(), margen, 74);
            ctx.drawImage(canvas, margen, alturaExtra);
            ctx.fillStyle = '#9CA3AF';
            ctx.font = '11px Segoe UI, Arial';
            const fecha = ahora.toLocaleDateString('es-CR', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            ctx.fillText('Generado el ' + fecha, margen, ec.height - 12);
            const img = ec.toDataURL('image/png');
            const v = window.open();
            v.document.write('<html><head><title>' + titulo + '</title></head><body style="margin:0;background:#f0f0f0;display:flex;flex-direction:column;align-items:center;padding:20px">');
            v.document.write('<img src="' + img + '" style="max-width:100%;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.15)">');
            v.document.write('<br><a href="' + img + '" download="dashboard_' + titulo.toLowerCase().replace(/ /g, '_') + '_' + ahora.toISOString().slice(0, 10) + '.png" style="margin-top:16px;padding:10px 24px;background:#29ABE2;color:#fff;border-radius:8px;text-decoration:none;font-family:Arial;font-weight:600">⬇ Descargar imagen</a>');
            v.document.write('</body></html>');
        }
    </script>
</body>

</html>