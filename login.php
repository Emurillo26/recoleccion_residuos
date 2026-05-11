<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: /recoleccion_residuos/index.php');
    exit;
}
require_once 'config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email=? AND activo=1");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();
    if ($usuario && password_verify($password, $usuario['password'])) {
        $_SESSION['usuario_id']     = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        $_SESSION['usuario_rol']    = $usuario['rol'];
        $_SESSION['usuario_email']  = $usuario['email'];
        $_SESSION['usuario_foto']   = $usuario['foto'];
        $stmt_aud = $pdo->prepare("INSERT INTO auditoria (id_usuario,accion,detalle,ip) VALUES (?,?,?,?)");
        $stmt_aud->execute([$usuario['id'], 'login', 'Inicio de sesión exitoso', $_SERVER['REMOTE_ADDR']]);
        header('Location: /recoleccion_residuos/index.php');
        exit;
    } else {
        $error = 'Correo o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            position: relative;
            overflow: hidden;
        }

        .fondo {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('/recoleccion_residuos/assets/img/fondo.jpeg') center center / cover no-repeat;
            filter: blur(3px) brightness(0.55);
            transform: scale(1.05);
            z-index: 0;
        }

        .login-box {
            position: relative;
            z-index: 1;
            background: rgba(255, 255, 255, 0.97);
            border-radius: 16px;
            padding: 44px 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-logo img {
            width: 80px;
            margin-bottom: 12px;
        }

        .login-logo h1 {
            font-size: 18px;
            font-weight: 700;
            color: #1B3A6B;
            margin-bottom: 4px;
        }

        .login-logo p {
            font-size: 13px;
            color: #6B7280;
        }

        .error-msg {
            background: #FCEAEA;
            border: 1px solid #E85D5D;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            color: #B71C1C;
            margin-bottom: 16px;
        }

        .login-box .form-group label {
            font-size: 13px;
            color: #6B7280;
            font-weight: 500;
            display: block;
            margin-bottom: 5px;
        }

        .login-box .form-group input {
            width: 100%;
            font-size: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #DEE3EA;
            background: #F9FAFB;
            color: #1A2B3C;
            transition: border-color .15s;
            margin-bottom: 16px;
        }

        .login-box .form-group input:focus {
            outline: none;
            border-color: #29ABE2;
            box-shadow: 0 0 0 3px rgba(41, 171, 226, 0.12);
            background: #fff;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            font-size: 15px;
            font-weight: 600;
            background: #29ABE2;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 4px;
            transition: background .15s;
        }

        .btn-login:hover {
            background: #1A7BAF;
        }

        .login-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #9CA3AF;
        }
    </style>
</head>

<body>
    <div class="fondo"></div>

    <div class="login-box">
        <div class="login-logo">
            <img src="/recoleccion_residuos/assets/img/logo municipalidad.png" alt="Logo Montes de Oca">
            <h1>Municipalidad de Montes de Oca</h1>
            <p>Sistema de Recolección de Residuos</p>
        </div>

        <?php if ($error): ?>
            <div class="error-msg">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Correo institucional</label>
                <input type="email" name="email" placeholder="usuario@montesdeoca.go.cr" required autofocus>
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-login">Iniciar sesión</button>
        </form>

        <div class="login-footer">
            Municipalidad de Montes de Oca © <?= date('Y') ?>
        </div>
    </div>
</body>

</html>