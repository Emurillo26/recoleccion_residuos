# Sistema de Gestión de Residuos — Municipalidad de Montes de Oca

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=flat&logo=php&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-10.4-003545?style=flat&logo=mariadb&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?style=flat&logo=chartdotjs&logoColor=white)
![Licencia](https://img.shields.io/badge/Licencia-Uso_institucional-1B3A6B?style=flat)

Sistema web que reemplaza el registro en hojas de cálculo del servicio de recolección de residuos sólidos por una plataforma centralizada, con control de acceso por roles, reportes gráficos y auditoría.

Lo desarrollé como Trabajo Comunal Universitario (TCU) para la **Municipalidad de Montes de Oca**, Costa Rica.

![Dashboard del sistema](docs/capturas/02-dashboard.png)

> Todas las capturas y la base de datos de este repositorio usan **datos inventados**. No se publica información real de la Municipalidad.

## Contenido

- [Funcionalidades](#funcionalidades)
- [Capturas](#capturas)
- [Tecnologías](#tecnologías)
- [Instalación local](#instalación-local)
- [Roles y permisos](#roles-y-permisos)
- [Base de datos](#base-de-datos)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Autora](#autora)

## Funcionalidades

**Recolección de residuos**
- Registro de fecha, hora, tipo de residuo, ruta, peso, placa, chofer, boleta y factura.
- Historial con filtros por fecha, tipo y ruta, edición, eliminación y exportación a Excel.
- Reportes por período, tipo de residuo y ruta, con gráficos que se pueden descargar.

**Centro de acopio**
- Registro de varios materiales valorizables en un solo formulario.
- Cálculo automático del monto según el precio por kilo, y conversión de kilos a toneladas.
- Historial con exportación a Excel y reporte mensual por material.

**Alcantarillado**
- Registro de descargas de lodos, con conversión automática de galones a metros cúbicos y cálculo del costo.
- Control del estado de pago: pendiente o pagada.
- Reporte mensual y evolución anual.

**Administración y seguridad**
- Gestión de choferes, rutas, precios de materiales y usuarios.
- Control de acceso por roles.
- Contraseñas cifradas con `password_hash` y consultas preparadas con PDO.
- Auditoría de inicios de sesión y de cambios en los registros.
- Credenciales fuera del código, en un archivo `.env`.
- Modo oscuro.

## Capturas

### Inicio de sesión
![Inicio de sesión](docs/capturas/01-login.png)

### Recolección

| Nuevo registro | Historial |
|---|---|
| ![Nuevo registro](docs/capturas/03-nuevo-registro.png) | ![Historial](docs/capturas/04-historial.png) |

![Reportes de recolección](docs/capturas/05-reportes.png)

### Centro de acopio

| Historial | Reportes |
|---|---|
| ![Historial de acopio](docs/capturas/06-acopio-historial.png) | ![Reportes de acopio](docs/capturas/07-acopio-reportes.png) |

### Alcantarillado

| Historial | Reportes |
|---|---|
| ![Historial de alcantarillado](docs/capturas/08-alcantarillado-historial.png) | ![Reportes de alcantarillado](docs/capturas/09-alcantarillado-reportes.png) |

### Administración

| Rutas | Usuarios |
|---|---|
| ![Administración de rutas](docs/capturas/10-administracion-rutas.png) | ![Gestión de usuarios](docs/capturas/11-usuarios.png) |

| Auditoría | Modo oscuro |
|---|---|
| ![Auditoría](docs/capturas/12-auditoria.png) | ![Modo oscuro](docs/capturas/13-modo-oscuro.png) |

## Tecnologías

| Tecnología | Uso |
|---|---|
| PHP 8.2 | Backend y lógica del sistema |
| MySQL / MariaDB 10.4 | Base de datos |
| HTML, CSS y JavaScript | Interfaz |
| Chart.js 4.4 | Gráficos |
| PhpSpreadsheet | Exportación a Excel |
| Composer | Manejo de dependencias |
| XAMPP | Entorno de desarrollo local |

## Instalación local

**Requisitos:** [XAMPP](https://www.apachefriends.org/) con PHP 8.2 o superior, [Composer](https://getcomposer.org/) y Git.

**1. Cloná el repositorio dentro de `htdocs`**

La carpeta debe llamarse `recoleccion_residuos`, porque las rutas del sistema usan ese nombre.

```bash
cd C:\xampp\htdocs
git clone https://github.com/Emurillo26/recoleccion_residuos.git
cd recoleccion_residuos
```

**2. Habilitá las extensiones de PHP**

En `C:\xampp\php\php.ini`, quitá el `;` al inicio de estas líneas y reiniciá Apache:

```ini
extension=gd
extension=zip
```

**3. Instalá las dependencias**

```bash
composer install
```

**4. Creá el archivo `.env`**

```bash
copy .env.example .env
```

Los valores de ejemplo funcionan con la configuración inicial de XAMPP. Si tu MySQL tiene contraseña, escribila en `DB_PASS`.

**5. Importá la base de datos**

En phpMyAdmin, abrí la pestaña **Importar** y seleccioná `database/recoleccion_residuos.sql`. El archivo crea la base, las tablas y los datos de ejemplo.

**6. Abrí el sistema**

Entrá a `http://localhost/recoleccion_residuos/` con cualquiera de estos usuarios de prueba. La contraseña de todos es `Demo2026!`.

| Correo | Rol |
|---|---|
| `admin@ejemplo.com` | Administrador |
| `gestor@ejemplo.com` | Gestor |
| `tecnico@ejemplo.com` | Técnico |
| `mantenimiento@ejemplo.com` | Mantenimiento |
| `visitante@ejemplo.com` | Visitante |

> Estos usuarios son solo para pruebas locales. No los usés en un servidor real.

## Roles y permisos

| Módulo | Administrador | Gestor | Técnico | Mantenimiento | Visitante |
|---|:---:|:---:|:---:|:---:|:---:|
| Dashboard y reportes | ✅ | ✅ | ✅ | ✅ | ✅ |
| Registros e historiales | ✅ | ✅ | ✅ | — | — |
| Administración de catálogos | ✅ | ✅ | ✅ | — | — |
| Usuarios y auditoría | ✅ | ✅ | — | — | — |

## Base de datos

| Tabla | Contenido |
|---|---|
| `usuarios` | Cuentas, roles y estado |
| `auditoria` | Acciones realizadas en el sistema |
| `rutas` | Rutas y sus días de recolección |
| `tipos_residuo` | Categorías de residuos |
| `choferes` | Choferes y empresa a la que pertenecen |
| `registros_recoleccion` | Registros de recolección |
| `materiales_acopio` | Materiales y precio por kilo |
| `registros_acopio` | Ingresos del centro de acopio |
| `registros_alcantarillado` | Descargas de lodos, costos y estado de pago |

## Estructura del proyecto

```
recoleccion_residuos/
├── assets/               # Estilos e imágenes
├── config/
│   ├── db.php            # Conexión a la base de datos (lee .env)
│   └── session.php       # Sesiones, roles y auditoría
├── database/
│   └── recoleccion_residuos.sql   # Estructura y datos de ejemplo
├── docs/capturas/        # Imágenes de este README
├── includes/             # Menú lateral y barra superior
├── pages/                # Módulos del sistema
├── .env.example          # Plantilla de configuración
├── composer.json
├── index.php             # Dashboard
└── login.php
```

## Autora

**Engel García Murillo** — [@Emurillo26](https://github.com/Emurillo26)

Trabajo Comunal Universitario, Universidad Fidélitas, Costa Rica.
Organización: Municipalidad de Montes de Oca.

## Licencia

Proyecto desarrollado con fines académicos e institucionales para la Municipalidad de Montes de Oca. El código se comparte como parte de mi portafolio.
