# 🏛️ Sistema de Gestión de Residuos — Municipalidad de Montes de Oca

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB_10.4-4479A1?style=flat&logo=mysql&logoColor=white)
![XAMPP](https://img.shields.io/badge/Entorno-XAMPP-FB7A24?style=flat&logo=apache&logoColor=white)
![License](https://img.shields.io/badge/Licencia-Uso_Institucional-1B3A6B?style=flat)

Sistema web desarrollado como Trabajo Comunal Universitario (TCU) para la **Municipalidad de Montes de Oca**, que moderniza la gestión del servicio de recolección de residuos sólidos, sustituyendo el registro manual en hojas de cálculo por una plataforma centralizada, segura y con análisis estadístico.

---

## 📸 Capturas del sistema

> Dashboard principal, historial de recolección, reportes estadísticos y módulo de acopio.

---

## ✨ Funcionalidades principales

- 📋 **Registro de recolección** — fecha, tipo de residuo, ruta, peso, placa, chofer, boleta y factura con validaciones completas
- 🗂️ **Historial** — filtros por fecha, tipo y ruta, CRUD completo y exportación a Excel profesional
- 📊 **Reportes estadísticos** — gráficas interactivas exportables por tipo, ruta y período
- ♻️ **Centro de Acopio CAPRI** — registro de materiales valorizables con kilos, toneladas y montos
- 🚿 **Alcantarillado** — control de descargas de lodos con galones, M³, costos y estado de pago
- 👥 **Gestión de usuarios** — roles diferenciados: Administrador, Gestor, Técnico, Mantenimiento y Visitante
- 🔒 **Auditoría** — registro automático de todas las acciones críticas del sistema
- 🌙 **Modo oscuro** — interfaz adaptable con persistencia por usuario
- 📱 **Diseño responsivo** — paleta institucional azul #1B3A6B y celeste #29ABE2

---

## 🛠️ Tecnologías utilizadas

| Tecnología | Uso |
|---|---|
| PHP 8.2 | Backend y lógica de negocio |
| MySQL / MariaDB 10.4 | Base de datos |
| XAMPP | Entorno de desarrollo local |
| HTML5 / CSS3 / JavaScript | Frontend responsivo |
| Chart.js | Gráficas estadísticas exportables |
| PhpSpreadsheet | Exportación a Excel (.xlsx) |
| Python 3 + openpyxl | Importación masiva de datos históricos |
| Git + GitHub | Control de versiones |

---

## 📁 Estructura del proyecto

```
recoleccion_residuos/
├── .env.example          # Plantilla de variables de entorno
├── .gitignore
├── index.php             # Dashboard principal
├── login.php
├── logout.php
├── sin_permiso.php
├── config/
│   ├── db.php            # Conexión a base de datos (lee .env)
│   └── session.php       # Manejo de sesiones y roles
├── includes/
│   ├── navbar.php        # Sidebar de navegación
│   └── topbar.php        # Barra superior
├── pages/
│   ├── nuevo_registro.php
│   ├── historial.php
│   ├── reportes.php
│   ├── acopio_nuevo.php
│   ├── acopio_historial.php
│   ├── acopio_reportes.php
│   ├── alcantarillado_nuevo.php
│   ├── alcantarillado_historial.php
│   ├── alcantarillado_reportes.php
│   ├── administracion.php
│   ├── usuarios.php
│   ├── auditoria.php
│   ├── perfil.php
│   └── exportar_excel.php
├── assets/
│   ├── css/style.css
│   └── img/
└── vendor/               # Dependencias Composer (no incluido)
```

---

## ⚙️ Instalación local

### Requisitos previos
- [XAMPP](https://www.apachefriends.org/) con PHP 8.x y MySQL/MariaDB
- [Composer](https://getcomposer.org/)
- Git

### Pasos

**1. Cloná el repositorio**
```bash
git clone https://github.com/tu-usuario/recoleccion_residuos.git
cd recoleccion_residuos
```

**2. Instalá las dependencias**
```bash
composer install
```

**3. Configurá las variables de entorno**
```bash
cp .env.example .env
```
Editá el archivo `.env` con tus credenciales de base de datos:
```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=recoleccion_residuos
DB_USER=root
DB_PASS=
```

**4. Creá la base de datos**

Abrí phpMyAdmin, creá una base de datos llamada `recoleccion_residuos` con cotejamiento `utf8mb4_unicode_ci` e importá el archivo SQL incluido en la carpeta `/database/`.

**5. Habilitá extensiones PHP**

En `C:\xampp\php\php.ini` asegurate de que estas líneas no tengan `;`:
```
extension=gd
extension=zip
```

Reiniciá Apache desde el panel de XAMPP.

**6. Accedé al sistema**
```
http://localhost/recoleccion_residuos/
```

---

## 👤 Roles del sistema

| Rol | Acceso |
|---|---|
| **Administrador** | Acceso total a todos los módulos |
| **Gestor** | Todo excepto gestión de usuarios y auditoría |
| **Técnico** | Registro, historial y reportes de recolección y acopio |
| **Mantenimiento** | Acceso completo al módulo de alcantarillado |
| **Visitante** | Solo visualización de reportes |

---

## 📊 Módulos del sistema

### Recolección de Residuos
Gestión de registros diarios de recolección con tipos de residuo (Ordinario, Valorizable EBI, Comerciales, LV-IBT, No tradicional, etc.), rutas, choferes de empresas EBI y Municipal, y control de boletas y facturas.

### Centro de Acopio CAPRI
Control de materiales valorizables: Aluminio, Cartón, Cartoncillo, Metal, Papel Color, Plástico, Tetra pack y Vidrio. Incluye conversión automática de kilos a toneladas y cálculo de montos.

### Alcantarillado
Registro de descargas de lodos con conversión automática de galones a M³, cálculo de costos y control de estado de pago (Pendiente/Pagada).

---

## 🗃️ Base de datos

Tablas principales:
- `usuarios` — cuentas con roles y autenticación segura
- `rutas` — rutas de recolección con días asignados
- `tipos_residuo` — categorías de residuos
- `choferes` — personal EBI y Municipal
- `registros_recoleccion` — registros diarios de recolección
- `materiales_acopio` — materiales con precio por kg
- `registros_acopio` — registros del centro de acopio
- `registros_alcantarillado` — descargas de lodos
- `auditoria` — log de acciones del sistema

---

## 🎓 Información académica

| | |
|---|---|
| **Institución** | Universidad Fidélitas |
| **Carrera** | Ingeniería en Sistemas de la Computación |
| **Modalidad** | Trabajo Comunal Universitario (TCU) |
| **Estudiante** | Engel García Murillo |
| **Organización** | Municipalidad de Montes de Oca |
| **Supervisora** | Marla Sarmiento Brenes |

---

## 📄 Licencia

Este proyecto fue desarrollado con fines académicos e institucionales para la Municipalidad de Montes de Oca. El código fuente se comparte como parte del portafolio académico del desarrollador.

---

*Desarrollado con ❤️ para la Municipalidad de Montes de Oca — 2025/2026*