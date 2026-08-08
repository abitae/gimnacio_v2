# Glosario de dominio — Gimnacio v2

> Borrador inicial (Fase 0). Ampliar al cerrar cada fase.

| Grupo sidebar | Alcance |
| --- | --- |
| Inicio | Dashboard |
| Operaciones | Caja, POS, Checking, CxC, BioTime (acceso), Cupones |
| Clientes | Ficha, listado, membresías, clases, enrollments |
| Bienestar | Nutrición + entrenamiento |
| Comercial | CRM, retención, WhatsApp |
| Recursos | Productos, servicios, categorías, alquileres |
| Analítica | Hub de reportes |
| Administración | Usuarios, roles, empleados, métodos de pago |
| Super administración | Empresa, sucursales, imports, backups |

## Términos clave

| Término | Significado v2 |
| --- | --- |
| Enrollment | Matrícula comercial (única fuente; reemplaza dualidad v1.1) |
| DebtResolver | Servicio único de deuda pendiente del cliente |
| Sucursal activa | Contexto de sesión obligatorio (`session('sucursal_id')`) para operación |
| Empresa | Tenant raíz; tiene N sucursales |
| Caja | Sesión de efectivo por usuario/sucursal |
| PermissionCatalog | Fuente canónica de permisos/roles Spatie (`App\Domains\Identity\Support`) |
| Money | Redondeo PEN half-up a 2 decimales (`App\Domains\Shared\Support\Money`) |
| AuditLogger | Persistencia de `audit_logs` (`App\Domains\Shared\Services`) |

## Roles canónicos (Fase 0)

`super_administrador`, `administrador_sucursal`, `caja`, `vendedor`, `trainer`, `nutricionista`, `cafetin`
