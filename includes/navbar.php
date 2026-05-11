<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$p = basename($_SERVER['PHP_SELF']);
$rol = $_SESSION['usuario_rol'] ?? 'visitante';
?>
<div class="sidebar">
    <div class="sidebar-logo">
        <img src="/recoleccion_residuos/assets/img/logo municipalidad.png" alt="Logo">
        <div class="sidebar-logo-text">
            <span class="logo-title">Montes de Oca</span>
            <span class="logo-sub">Gestión de Residuos</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Principal</div>
        <a href="/recoleccion_residuos/index.php" class="nav-item <?= $p == 'index.php' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                <polyline points="9 22 9 12 15 12 15 22" />
            </svg>
            Dashboard
        </a>

        <div class="nav-section">Recolección</div>
        <?php if ($rol !== 'visitante'): ?>
            <a href="/recoleccion_residuos/pages/nuevo_registro.php" class="nav-item <?= $p == 'nuevo_registro.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Nuevo registro
            </a>
            <a href="/recoleccion_residuos/pages/historial.php" class="nav-item <?= $p == 'historial.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Historial
            </a>
        <?php endif; ?>
        <a href="/recoleccion_residuos/pages/reportes.php" class="nav-item <?= $p == 'reportes.php' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="18" y1="20" x2="18" y2="10" />
                <line x1="12" y1="20" x2="12" y2="4" />
                <line x1="6" y1="20" x2="6" y2="14" />
            </svg>
            Reportes
        </a>

        <div class="nav-section">Centro de Acopio</div>
        <?php if ($rol !== 'visitante'): ?>
            <a href="/recoleccion_residuos/pages/acopio_nuevo.php" class="nav-item <?= $p == 'acopio_nuevo.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Nuevo registro
            </a>
            <a href="/recoleccion_residuos/pages/acopio_historial.php" class="nav-item <?= $p == 'acopio_historial.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Historial
            </a>
        <?php endif; ?>
        <a href="/recoleccion_residuos/pages/acopio_reportes.php" class="nav-item <?= $p == 'acopio_reportes.php' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="18" y1="20" x2="18" y2="10" />
                <line x1="12" y1="20" x2="12" y2="4" />
                <line x1="6" y1="20" x2="6" y2="14" />
            </svg>
            Reportes
        </a>

        <div class="nav-section">Alcantarillado</div>
        <?php if ($rol !== 'visitante'): ?>
            <a href="/recoleccion_residuos/pages/alcantarillado_nuevo.php" class="nav-item <?= $p == 'alcantarillado_nuevo.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Nuevo registro
            </a>
            <a href="/recoleccion_residuos/pages/alcantarillado_historial.php" class="nav-item <?= $p == 'alcantarillado_historial.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Historial
            </a>
        <?php endif; ?>
        <a href="/recoleccion_residuos/pages/alcantarillado_reportes.php" class="nav-item <?= $p == 'alcantarillado_reportes.php' ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="18" y1="20" x2="18" y2="10" />
                <line x1="12" y1="20" x2="12" y2="4" />
                <line x1="6" y1="20" x2="6" y2="14" />
            </svg>
            Reportes
        </a>

        <?php if ($rol !== 'visitante'): ?>
            <div class="nav-section">Administración</div>
            <a href="/recoleccion_residuos/pages/administracion.php" class="nav-item <?= $p == 'administracion.php' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z" />
                </svg>
                Administración
            </a>
            <?php if ($rol === 'admin' || $rol === 'gestor'): ?>
                <a href="/recoleccion_residuos/pages/usuarios.php" class="nav-item <?= $p == 'usuarios.php' ? 'active' : '' ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                    Usuarios
                </a>
                <a href="/recoleccion_residuos/pages/auditoria.php" class="nav-item <?= $p == 'auditoria.php' ? 'active' : '' ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" />
                        <path d="M14 2v6h6" />
                    </svg>
                    Auditoría
                </a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>
</div>