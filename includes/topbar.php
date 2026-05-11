<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$foto_url = !empty($_SESSION['usuario_foto']) ? '/recoleccion_residuos/assets/img/perfiles/' . $_SESSION['usuario_foto'] : null;
?>
<meta name="color-scheme" content="light only">
<div class="topbar">
    <div>
        <div class="page-title"><?= $page_title ?? 'Dashboard' ?></div>
        <span class="page-sub"><?= $page_sub ?? '' ?></span>
    </div>
    <div class="topbar-right">
        <div class="user-pill" onclick="toggleDD(event)">
            <div class="user-av">
                <?php if ($foto_url): ?>
                    <img src="<?= $foto_url ?>" alt="Foto" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                <?php else: ?>
                    <?= strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)) ?>
                <?php endif; ?>
            </div>
            <span><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?></span>
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M6 9l6 6 6-6" />
            </svg>
            <div class="user-dropdown" id="dd" style="display:none">
                <div class="dd-head">
                    <div style="width:40px;height:40px;border-radius:50%;background:#1B3A6B;display:flex;align-items:center;justify-content:center;font-size:15px;color:#fff;font-weight:700;flex-shrink:0;overflow:hidden">
                        <?php if ($foto_url): ?>
                            <img src="<?= $foto_url ?>" alt="Foto" style="width:100%;height:100%;object-fit:cover">
                        <?php else: ?>
                            <?= strtoupper(substr($_SESSION['usuario_nombre'] ?? 'U', 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="dd-name"><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '') ?></div>
                        <div class="dd-role"><?= htmlspecialchars($_SESSION['usuario_rol'] ?? '') ?></div>
                    </div>
                </div>
                <a href="/recoleccion_residuos/pages/perfil.php" class="dd-item">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                    Editar perfil
                </a>
                <div class="dd-item" onclick="toggleModoOscuro()" style="cursor:pointer">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    Modo oscuro
                    <span id="modo-toggle" style="margin-left:auto;font-size:11px;background:#F0F2F5;padding:2px 8px;border-radius:20px;color:#4B5563">OFF</span>
                </div>
                <hr class="dd-sep">
                <a href="/recoleccion_residuos/logout.php" class="dd-item dd-logout">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#E24B4A" stroke-width="2">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                    </svg>
                    Cerrar sesión
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleDD(e) {
        e.stopPropagation();
        const dd = document.getElementById('dd');
        dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
    }
    document.addEventListener('click', function() {
        const dd = document.getElementById('dd');
        if (dd) dd.style.display = 'none';
    });

    function toggleModoOscuro() {
        const body = document.body;
        const toggle = document.getElementById('modo-toggle');
        const selects = document.querySelectorAll('select');
        if (body.classList.contains('dark')) {
            body.classList.remove('dark');
            localStorage.setItem('modo', 'claro');
            toggle.textContent = 'OFF';
            toggle.style.background = '#F0F2F5';
            toggle.style.color = '#4B5563';
            selects.forEach(s => {
                s.style.background = '#fff';
                s.style.color = '#1A2B3C';
                s.style.borderColor = '#DEE3EA';
            });
        } else {
            body.classList.add('dark');
            localStorage.setItem('modo', 'oscuro');
            toggle.textContent = 'ON';
            toggle.style.background = '#1B3A6B';
            toggle.style.color = '#fff';
            selects.forEach(s => {
                s.style.background = '#1A1D27';
                s.style.color = '#E2E8F0';
                s.style.borderColor = 'rgba(255,255,255,0.08)';
            });
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        if (localStorage.getItem('modo') === 'oscuro') {
            document.body.classList.add('dark');
            const t = document.getElementById('modo-toggle');
            if (t) {
                t.textContent = 'ON';
                t.style.background = '#1B3A6B';
                t.style.color = '#fff';
            }
            document.querySelectorAll('select').forEach(s => {
                s.style.background = '#1A1D27';
                s.style.color = '#E2E8F0';
                s.style.borderColor = 'rgba(255,255,255,0.08)';
            });
        }
    });
</script>