<?php
require_once '../config/db.php';
require_once '../config/session.php';
verificar_sesion();
verificar_rol(['admin', 'gestor']);

$where = "WHERE 1=1";
$params = [];
if (!empty($_GET['fecha_inicio'])) {
  $where .= " AND DATE(a.fecha) >= ?";
  $params[] = $_GET['fecha_inicio'];
}
if (!empty($_GET['fecha_fin'])) {
  $where .= " AND DATE(a.fecha) <= ?";
  $params[] = $_GET['fecha_fin'];
}
if (!empty($_GET['id_usuario'])) {
  $where .= " AND a.id_usuario = ?";
  $params[] = $_GET['id_usuario'];
}

$usuarios = $pdo->query("SELECT id,nombre FROM usuarios ORDER BY nombre")->fetchAll();

$stmt = $pdo->prepare("
  SELECT a.id,a.accion,a.detalle,a.ip,a.fecha,u.nombre AS usuario,u.rol
  FROM auditoria a
  JOIN usuarios u ON a.id_usuario=u.id
  $where
  ORDER BY a.fecha DESC
  LIMIT 200
");
$stmt->execute($params);
$registros = $stmt->fetchAll();

$total = $pdo->prepare("SELECT COUNT(*) FROM auditoria a $where");
$total->execute($params);
$total = $total->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Auditoría — Municipalidad de Montes de Oca</title>
  <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
</head>

<body>
  <?php include '../includes/navbar.php'; ?>
  <?php $page_title = 'Auditoría del sistema';
  $page_sub = 'Historial de acciones realizadas por los usuarios';
  include '../includes/topbar.php'; ?>

  <div class="main">
    <div class="content">

      <div class="panel" style="margin-bottom:20px">
        <form method="GET" style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:12px;align-items:flex-end">
          <div class="form-group" style="margin:0"><label>Fecha inicio</label><input type="date" name="fecha_inicio" value="<?= $_GET['fecha_inicio'] ?? '' ?>"></div>
          <div class="form-group" style="margin:0"><label>Fecha fin</label><input type="date" name="fecha_fin" value="<?= $_GET['fecha_fin'] ?? '' ?>"></div>
          <div class="form-group" style="margin:0">
            <label>Usuario</label>
            <select name="id_usuario">
              <option value="">Todos</option>
              <?php foreach ($usuarios as $u): ?>
                <option value="<?= $u['id'] ?>" <?= ($_GET['id_usuario'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="display:flex;gap:8px">
            <button type="submit" class="btn-primary">Filtrar</button>
            <a href="/recoleccion_residuos/pages/auditoria.php" class="btn-secondary">Limpiar</a>
          </div>
        </form>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px">
        <div class="card">
          <div class="card-accent" style="background:#29ABE2"></div>
          <div class="card-label">Total acciones</div>
          <div class="card-value"><?= $total ?></div>
        </div>
        <div class="card">
          <div class="card-accent" style="background:#7B6DD4"></div>
          <div class="card-label">Mostrando</div>
          <div class="card-value"><?= min(200, count($registros)) ?></div>
          <div class="card-sub">últimas acciones</div>
        </div>
      </div>

      <div class="panel">
        <?php if (count($registros) > 0): ?>
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Fecha y hora</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Acción</th>
                <th>Detalle</th>
                <th>IP</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registros as $r): ?>
                <tr>
                  <td style="color:var(--gris);font-size:12px"><?= $r['id'] ?></td>
                  <td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:8px">
                      <div style="width:26px;height:26px;border-radius:50%;background:#1B3A6B;display:flex;align-items:center;justify-content:center;font-size:10px;color:#fff;font-weight:600;flex-shrink:0"><?= strtoupper(substr($r['usuario'], 0, 1)) ?></div>
                      <?= htmlspecialchars($r['usuario']) ?>
                    </div>
                  </td>
                  <td><span class="badge badge-blue"><?= htmlspecialchars($r['rol']) ?></span></td>
                  <td><strong><?= htmlspecialchars($r['accion']) ?></strong></td>
                  <td style="color:var(--gris);font-size:12px"><?= htmlspecialchars($r['detalle'] ?? '') ?></td>
                  <td style="color:var(--gris);font-size:12px;font-family:monospace"><?= htmlspecialchars($r['ip'] ?? '') ?></td>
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
</body>

</html>