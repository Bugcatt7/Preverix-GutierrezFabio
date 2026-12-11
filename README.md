# PREVERIX PMV - Trabajo individual

Especificación del PMV PREVERIX para el caso del Día 2.

Descripción del PMV en cinco líneas:

1. El usuario crea un expediente para la organización objetivo e indica país, oferta, ruta y objetivo.
2. PREVERIX registra organizaciones, sedes, cargos, personas, vínculos, fuentes y afirmaciones por separado.
3. El directorio presenta evidencia, vigencia, título original y traducción sin inventar datos.
4. El auditor compara la matriz con lo registrado y explica vacíos, conflictos y resultados parciales.
5. El estratega propone pasos internos R01 y exporta el expediente; no promete ventas ni envía mensajes.

**Autor:** Fabio Gutiérrez Arcibia.

## Documentos

- [D0 del Día 1](docs/D0.pdf)
- [Validación y trazabilidad](docs/validacion.md)
- [Bitácora del Día 2: especificación y uso de herramientas](docs/bitacora-dia2.md)
- [Bitácora de implementación y pruebas del Día 3](docs/bitacora-dia3.md)
- [ADR-001: afirmaciones con fuente obligatoria](docs/adr/ADR-001-fuente-obligatoria.md)
- [ADR-002: historial inmutable](docs/adr/ADR-002-historial-inmutable.md)
- [Steering de producto](.kiro/steering/product.md)
- [Steering técnico](.kiro/steering/tech.md)
- [Estructura y convenciones](.kiro/steering/structure.md)
- [Reglas PREVERIX](.kiro/steering/reglas-preverix.md)
- [Requisitos](.kiro/specs/preverix-pmv/requirements.md)
- [Diseño](.kiro/specs/preverix-pmv/design.md)
- [Tareas propuestas](.kiro/specs/preverix-pmv/tasks.md)

## Alcance

El repositorio incluye la base de evidencias y las pantallas PHP iniciales del PMV. La prospección de cargos y personas de Minera Las Bambas no se ha ejecutado; las personas y cargos incluidos en `database/seed.sql` son demostrativos y no deben interpretarse como hallazgos verificados.

## Aplicación local PHP

La aplicación del PMV usa PHP 8.0 o posterior, PDO MySQL y MySQL 8.0.16+ o MariaDB 10.2+; no requiere framework ni dependencias de Composer.

1. Importe `database/schema.sql` y luego `database/seed.sql` una sola vez en una base `preverix` vacía. El seed usa identificadores fijos; no lo vuelva a importar sobre datos existentes. `schema.sql` es el esquema inicial, no una migración automática para bases antiguas.
2. Copie `app/config.example.php` como `app/config.php` y ajuste host, puerto, usuario y contraseña de MariaDB. `app/config.php` está excluido de Git.
3. Desde la raíz del proyecto, inicie `php -S 127.0.0.1:8000 -t public` y abra `http://127.0.0.1:8000/`. En XAMPP, coloque el repositorio dentro de `htdocs` y abra `http://localhost/Preverix-GutierrezFabio/`; la página raíz redirige a la aplicación.
4. Las pantallas principales del Día 3 están en `public/`: **Ficha de expediente** (`expedientes.php`, P1), **Directorio** (`directorio.php`, P2), **Detalle con evidencia** (`detalle.php`, P3) y **Fuentes y afirmaciones** (`afirmaciones.php`, P4). La pantalla inicial es P1.
5. Compruebe la conexión en `/health.php` (por ejemplo `http://127.0.0.1:8000/health.php`); responde `ok` si PHP puede consultar MariaDB y `unavailable` si el servicio no está listo.

Las pantallas principales cubren alta/edición de expedientes, filtros de directorio, detalle con fuentes e historial y registro/versionado de afirmaciones. Los datos semilla incluyen la matriz y las acciones requeridas por el caso. El formulario no solicita correo ni teléfono personal. La integración del extractor IA, auditor automático, reporte PDF y MCP/n8n queda para la fase posterior.

## Día 4: extractor y MCP

La pantalla `public/extraer.php` invoca Gemini con salida JSON estructurada y aplica el verificador PHP antes de guardar. Usa el prompt versionado `prompts/extractor_v2.md`; la primera versión queda conservada en `prompts/extractor_v1.md`. Agrega `GEMINI_API_KEY` solo a tu `.env` local (copia `.env.example`).

Si ya importaste la base del Día 3, aplica una sola vez `database/day4-migration.sql`. En una base nueva usa el `schema.sql` actualizado y el seed habitual. Registra las tres fuentes de prueba desde `database/day4-fixtures.sql` (o por la pantalla de fuentes), y pega los textos de `docs/textos-prueba-dia4.md` para E1-E4. Para E5 configura el usuario SQL con SELECT únicamente siguiendo `mcp/README.md`. Registra los resultados observados en `docs/pruebas-dia4.md`; sus filas siguen pendientes de ejecución local.

- Bitacora: `docs/bitacora-dia4.md`
- Pruebas: `docs/pruebas-dia4.md`
- Textos de prueba: `docs/textos-prueba-dia4.md`

Los resultados observados de E1–E5 están documentados en `docs/pruebas-dia4.md`. El fixture añade un cargo simulado sin titular de la familia Contratos para la consulta E5. El video de entrega debe mostrar E1–E4 en la aplicación y E5 desde el cliente MCP de Visual Studio Code.

## Día 5: auditoría, estratega y n8n

### Chat web del estratega R01

La pantalla independiente `public/estratega.php`, enlazada junto a Auditoria Dia 5, ofrece el chat Gemini de solo lectura sobre el expediente y la matriz. Si se solicita, devuelve un plan R01 para pasarlo al validador de auditoria; guardar acciones sigue requiriendo validacion y aceptacion humana. Detalles, limites y privacidad: `docs/estratega-web.md`.

La pantalla `public/auditoria.php` calcula los estados de la matriz 3×3 y expone `public/api/auditoria.php` en modo lectura. El estratega para VS Code MCP usa `prompts/estratega_v2.md`; la app valida referencias y exige aceptación humana antes de registrar acciones. `public/reporte-r01.php` genera el informe imprimible. La configuración del flujo y las credenciales locales están descritas en `n8n/README.md`.

En una base existente del Día 4, ejecuta una vez `database/day5-migration.sql`. La base XAMPP usada durante este trabajo ya tiene la migración aplicada. Las pruebas y resultados están en `docs/pruebas-dia5.md`, la bitácora en `docs/bitacora-dia5.md`, el guion de grabación en `docs/guion-video-dia5.md` y el reporte R01 aceptado en `docs/reporte-r01.pdf`.

## Día 6: demo pública en Render

Para la demostración, `render.yaml` despliega un contenedor Docker temporal con Apache/PHP y MariaDB con datos DEMO. Render Free no conserva el filesystem tras reinicios; el contenido de la base se vuelve a sembrar y no debe usarse para guardar datos reales. El despliegue y sus pasos están en `docs/despliegue-dia6.md`; la clave de Gemini se configura en Render como variable secreta, nunca en el repositorio.

La suite PHPUnit se ejecuta con `C:\xampp\php\php.exe phpunit.phar --configuration phpunit.xml`. Resultados y estado F1–F5: `docs/pruebas-dia6.md`; revisión S1–S6: `docs/seguridad.md`; acta: `docs/acta-aceptacion.md`; bitácora: `docs/bitacora-dia6.md`. A pedido de Fabio, ATQ‑3/4/5, gobernanza y reflexión se prepararon con IA y se registró ese uso; ATQ‑5 aún debe contrastarse con el estratega.
