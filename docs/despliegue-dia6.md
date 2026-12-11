# Despliegue PREVERIX · Día 6

## Estado

**Destino elegido para la demostración: Render Free mediante Docker. Blueprint creado desde `main`; la imagen construyó, pero el primer arranque falló al crear `ACCION`.** Render/MariaDB reportó error 1901 porque el `CHECK` de trazabilidad usaba columnas con FK `ON DELETE SET NULL`. Se cambiaron esas acciones a `RESTRICT` y el detector de bootstrap ahora busca la tabla final `REPORTE_AUTOMATIZADO`, de modo que pueda continuar una inicialización parcial. Corrección subida pendiente de confirmar en el siguiente deploy. La app reúne Apache/PHP y MariaDB en un contenedor DEMO temporal. URL, `/health.php` y acceso externo todavía sin verificar; n8n y MCP siguen locales.

**Límite para la presentación:** el contenedor gratuito no tiene almacenamiento persistente; si Render reinicia, duerme o redepliega la instancia, la base DEMO vuelve a su estado inicial. Es apropiado para una demostración efímera, no para conservar registros ni para uso oficial. Render indica que Free Web Services se duermen tras 15 minutos sin tráfico y pueden tardar cerca de un minuto en reactivarse.

## Paquete y configuración

- La raíz pública del sitio debe ser el directorio `public/`. Así `app/`, `.env`, `database/`, `mcp/`, `prompts/` y `tests/` quedan fuera de la raíz servida por HTTP.
- Configuración de ejemplo de producción: `app/config.production.example.php`. Copiarla a `app/config.php` en el servidor y completar host, nombre, usuario y clave de la base desde el panel del proveedor. Nunca desplegar `app/config.php` ni subir credenciales a Git.
- Crear `.env` junto a `app/` (fuera de `public/`) con `GEMINI_API_KEY` y `GEMINI_MODEL` si se necesita el extractor. El servidor web debe poder leerlo, pero no servirlo como archivo.
- Usar HTTPS. En PHP, `display_errors=Off` y `log_errors=On`; los errores van al log del hosting. No habilitar `phpinfo()` ni dejar copias `.zip`, `.sql` o de respaldo bajo la raíz pública.
- Crear un usuario de aplicación distinto de `root`, con SELECT e INSERT en tablas operativas, UPDATE solo para `AFIRMACION`, `EXPEDIENTE` y `ACCION`, y sin DELETE/CREATE/ALTER. El usuario MCP conserva SELECT únicamente. No usar el usuario MCP como cuenta de la aplicación.
- No configurar el token n8n en producción a menos que se publique también el flujo. Si se usa, generar un valor aleatorio de al menos 32 caracteres y transferirlo por configuración privada.

## Base DEMO nueva

Solo para una base vacía. En phpMyAdmin, crear la base con `utf8mb4` y ejecutar en este orden:

1. `database/schema.sql`
2. `database/seed.sql`
3. `database/day4-fixtures.sql`
4. `database/fresh-deploy-day6.sql`

No ejecutar `day4-migration.sql` ni `day5-migration.sql` después de `schema.sql`: el esquema actual ya tiene esas columnas/tablas de Días 4/5 y se duplicarían. Para migrar una copia antigua existente, primero identificar exactamente si es Día 3, Día 4 o Día 5 y aplicar únicamente la migración que le corresponda; respaldar antes.

## Despliegue en Render

1. El repositorio incluye `Dockerfile`, `.dockerignore`, `deploy/render-entrypoint.sh` y `render.yaml`. El document root de Apache apunta a `public/`; el script crea el esquema y seed DEMO en el contenedor.
2. En Render, crea un **Blueprint** desde el repositorio de GitHub y rama `main`; inspecciona el plan `free` y servicio `preverix-demo` descritos en `render.yaml`.
3. En la variable secreta `GEMINI_API_KEY`, introduce la clave desde el panel de Render. No la pongas en un commit, archivo de la imagen ni chat. La extracción del Día 4 la necesita; la app sin esa variable seguirá pudiendo abrir las otras pantallas.
4. Espera el build/deploy. Render asignará una URL `https://preverix-demo.onrender.com` (confirma el nombre real que muestre el panel).
5. Abre `/health.php`; se espera HTTP 200 y `ok`. Comprueba que `/` muestra PREVERIX y que Directorio, Extractor y Auditoría usan solo datos DEMO.
6. Desde otra computadora o ventana incógnita, prueba la URL y la función de extracción con una fuente DEMO. No declares F4 aprobado hasta observar el sitio desplegado.
7. Registra abajo la URL asignada, fecha, resultado de acceso y cualquier problema. MCP/n8n pueden quedar locales; decláralos así en el video.

Si se usa la URL para grabar, despierta el servicio unos minutos antes: Free se duerme después de inactividad. No ingreses información real ni dejes la demo como servicio oficial.

## Registro de ejecución

| Dato | Resultado |
|---|---|
| Opción/proveedor | Render Free, Blueprint Docker creado; corrección de bootstrap pendiente de verificar |
| URL pública | Pendiente; Render la asigna al crear el servicio |
| Document root | Apache del contenedor: `/var/www/html/public` |
| Base DEMO | MariaDB dentro del contenedor; seed al arranque; datos efímeros |
| MCP y n8n | Locales; no expuestos públicamente |
| Acceso desde incógnito/otra computadora | Pendiente; despliegue no ejecutado |
| Problemas y correcciones | Render construyó la imagen. El primer arranque falló con MariaDB error 1901 en `chk_accion_trazable`; FK de fuente/celda cambiadas a `RESTRICT` y bootstrap parcial corregido. XAMPP MariaDB 10.4 aceptó una prueba DDL equivalente. Confirmar redeploy, `/health.php` y URL. Docker no está instalado localmente. |
