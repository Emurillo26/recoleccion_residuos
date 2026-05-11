<?php
session_start();
session_destroy();
header('Location: /recoleccion_residuos/login.php');
exit;
?>