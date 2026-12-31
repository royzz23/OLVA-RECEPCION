# Olva Recepción

Sistema web para la gestión y control de recepción de sacas y paquetes en agencias de destino.

## Descripción

Olva Recepción permite administrar la recepción de paquetes, verificar manifiestos, registrar incidencias y controlar el estado de los envíos mediante un flujo de revisión y confirmación de operaciones.

La aplicación incorpora control de acceso por roles y sedes, historial de operaciones y generación de reportes administrativos.

## Tecnologías

| Componente | Tecnología |
|---|---|
| Frontend | React, JavaScript, CSS |
| Compilación | Vite |
| Backend | PHP 8.1+ |
| Base de datos | MySQL |
| Acceso a datos | PDO |
| Dependencias PHP | Composer |
| Servidor web | Apache |

## Funcionalidades

- Autenticación de usuarios.
- Control de acceso por roles y sedes.
- Gestión de sacas y manifiestos.
- Registro de recepción de paquetes.
- Revisión y confirmación de solicitudes.
- Gestión de incidencias.
- Seguimiento del estado de los envíos.
- Historial y control de versiones.
- Auditoría de operaciones.
- Generación de reportes HTML y CSV.

## Estructura del proyecto

```text
├── config/
├── diagramas/
├── frontend/
├── pruebas/
├── public/
├── sql/
├── src/
│   ├── Controller/
│   ├── Domain/
│   ├── Http/
│   ├── Repository/
│   ├── Report/
│   └── Service/
├── vistas/
├── composer.json
├── composer.lock
└── LEEME.md
```

El backend está organizado en capas que separan el procesamiento de solicitudes, la lógica de negocio y el acceso a datos. El frontend se desarrolla de forma independiente y se integra con PHP mediante una API.

## Requisitos

- PHP 8.1 o superior.
- MySQL.
- Composer.
- Extensión PDO MySQL.
- Node.js y npm para modificaciones del frontend.
- Laragon o un entorno equivalente.

## Instalación

Iniciar el servicio MySQL y abrir una terminal en el directorio raíz del proyecto.

Instalar las dependencias:

```bash
composer install
```

Crear el archivo de configuración local:

```powershell
Copy-Item config/local.example.php config/local.php
```

## Base de datos

La aplicación utiliza la base de datos `olva_recepcion`.

Los scripts SQL se encuentran en el directorio `sql/` y deben ejecutarse en el siguiente orden:

1. Esquema de la base de datos.
2. Datos iniciales.
3. Procedimientos almacenados para reportes.

Configurar los parámetros de conexión en `config/local.php`:

```php
'database' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'olva_recepcion',
    'user' => 'root',
    'password' => '',
],
```

Los valores deben ajustarse a la configuración del servidor MySQL.

## Ejecución

Desde el directorio raíz del proyecto:

```bash
php -S localhost:8000 -t public
```

Acceder a la aplicación desde:

```text
http://localhost:8000
```

El frontend compilado se encuentra en `public/app/`. No requiere un servidor Node.js adicional para su ejecución.

## Desarrollo del frontend

El código fuente de la interfaz se encuentra en `frontend/`.

Instalar las dependencias:

```bash
cd frontend
npm install
```

Generar una nueva compilación:

```bash
npm run build
```

Los archivos compilados se almacenan en `public/app/`.

## Usuarios

El sistema dispone de tres roles:

| Rol | Permisos |
|---|---|
| Operador | Registro y modificación de solicitudes de recepción. |
| Supervisor | Revisión, confirmación y devolución de solicitudes. |
| Auditor | Consulta de operaciones y generación de reportes. |

Cuentas disponibles en el entorno local:

| Usuario | Rol | Sede |
|---|---|---|
| elena | Operador | Centro |
| marco | Supervisor | Centro |
| lucia | Supervisor | Centro |
| diego | Supervisor | Sur |
| ana | Auditor | Centro |
| rosa | Auditor | Sur |

Contraseña de acceso para las cuentas de prueba: `Local2026!`

Estas cuentas corresponden exclusivamente al entorno local.

## Flujo de recepción

El operador registra los paquetes recibidos y envía la solicitud a revisión. El supervisor verifica la información y determina si corresponde confirmar o devolver la operación.

Durante la confirmación, el sistema actualiza el estado de los paquetes, registra las incidencias por faltantes y determina la disponibilidad de los envíos.

Las operaciones confirmadas conservan su historial y no representan una entrega al destinatario final.

## Reportes

El módulo de auditoría permite consultar las operaciones mediante filtros por sede y rango de fechas.

La información puede visualizarse en formato HTML o exportarse en formato CSV. Ambas salidas utilizan el mismo origen de datos.

## Seguridad

- Autenticación mediante sesiones PHP.
- Contraseñas almacenadas mediante bcrypt.
- Validación de permisos en el servidor.
- Consultas parametrizadas mediante PDO.
- Protección CSRF.
- Control de concurrencia.
- Transacciones de base de datos.
- Control de versiones e idempotencia.

El archivo `config/local.php` contiene la configuración particular del entorno y debe mantenerse fuera del repositorio.

## Mantenimiento

El directorio `pruebas/` contiene las consultas SQL para verificar la integridad de las operaciones.

Los scripts de reinicio permiten restaurar los datos iniciales del entorno local. Su ejecución elimina las operaciones registradas, por lo que no deben utilizarse sobre una base de datos de producción.

Los diagramas de arquitectura y comportamiento se encuentran en el directorio `diagramas/`.

## Autor

Roy Alber Ordoñez Ayna

