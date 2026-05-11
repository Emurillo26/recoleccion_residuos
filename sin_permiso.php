<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sin permiso — Municipalidad de Montes de Oca</title>
    <link rel="stylesheet" href="/recoleccion_residuos/assets/css/style.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: var(--fondo);
        }

        .box {
            background: #fff;
            border: 1px solid var(--borde);
            border-radius: 14px;
            padding: 48px;
            text-align: center;
            max-width: 420px;
            width: 100%;
        }

        .icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #FCEAEA;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--texto);
            margin-bottom: 8px;
        }

        p {
            font-size: 14px;
            color: var(--gris);
            margin-bottom: 24px;
        }
    </style>
</head>

<body>
    <div class="box">
        <div class="icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#E24B4A" stroke-width="2" stroke-linecap="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="15" y1="9" x2="9" y2="15" />
                <line x1="9" y1="9" x2="15" y2="15" />
            </svg>
        </div>
        <h1>Acceso denegado</h1>
        <p>No tenés permiso para acceder a esta sección. Contactá al administrador si creés que es un error.</p>
        <a href="/recoleccion_residuos/index.php" class="btn-primary">Volver al dashboard</a>
    </div>
</body>

</html>