<?php
session_start();

function verificar_sesion()
{
  if (!isset($_SESSION['usuario_id'])) {
    header('Location: /recoleccion_residuos/login.php');
    exit;
  }
}

function verificar_rol($roles_permitidos)
{
  if (!in_array($_SESSION['usuario_rol'], $roles_permitidos)) {
    header('Location: /recoleccion_residuos/sin_permiso.php');
    exit;
  }
}

function es_visitante()
{
  return $_SESSION['usuario_rol'] === 'visitante';
}

function es_admin()
{
  return $_SESSION['usuario_rol'] === 'admin';
}

function es_mantenimiento()
{
  return $_SESSION['usuario_rol'] === 'mantenimiento';
}

function registrar_auditoria($pdo, $accion, $detalle = '')
{
  if (isset($_SESSION['usuario_id'])) {
    $stmt = $pdo->prepare("INSERT INTO auditoria (id_usuario, accion, detalle, ip) VALUES (?, ?, ?, ?)");
    $stmt->execute([
      $_SESSION['usuario_id'],
      $accion,
      $detalle,
      $_SERVER['REMOTE_ADDR']
    ]);
  }
}
