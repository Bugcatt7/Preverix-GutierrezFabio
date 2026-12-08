# Servidor MCP de PREVERIX (solo lectura)

El servidor ofrece `buscar_cargos` y `ver_afirmaciones`. El código solo ejecuta consultas `SELECT`; la barrera de escritura es el permiso del usuario SQL dedicado, no una promesa del agente.

## Preparación

1. Aplica `database/day4-migration.sql` una sola vez si la base Día 3 ya existe. Para una base vacía importa `database/schema.sql` y luego `database/seed.sql`.
2. Copia `.env.example` como `.env`, completa las variables DB y crea el usuario MCP con contraseña propia. Nunca uses `root`.
3. En MariaDB, reemplaza la contraseña de ejemplo y ejecuta:

```sql
CREATE USER 'preverix_mcp'@'localhost' IDENTIFIED BY 'CAMBIAR_POR_UNA_CLAVE_LOCAL';
GRANT SELECT ON preverix.* TO 'preverix_mcp'@'localhost';
SHOW GRANTS FOR 'preverix_mcp'@'localhost';
```

El resultado debe mostrar `SELECT` únicamente. Si el servidor conecta desde otro host, ajusta `'localhost'` al host concreto, no uses `%` sin necesidad.

4. Instala las dependencias en el entorno local que ya preparé: `.venv/Scripts/python.exe -m pip install -r mcp/requirements.txt`. Para reconstruirlo: `py -3 -m venv .venv` y luego ejecuta el comando anterior.
5. Agrega al archivo de configuración MCP que usa Visual Studio Code:

```json
{
  "servers": {
    "preverix": {
      "type": "stdio",
      "command": "C:/Users/fabio/OneDrive/Documentos/Preverix-GutierrezFabio/.venv/Scripts/python.exe",
      "args": ["C:/Users/fabio/OneDrive/Documentos/Preverix-GutierrezFabio/mcp/servidor.py"],
      "env": {
        "DB_HOST": "127.0.0.1",
        "DB_PORT": "3307",
        "DB_NAME": "preverix",
        "MCP_DB_USER": "preverix_mcp",
        "MCP_DB_PASSWORD": "LA_MISMA_CLAVE_LOCAL"
      }
    }
  }
}
```

Ya dejé creado el archivo local `.vscode/mcp.json` con el intérprete virtual y la ruta de este repositorio; está excluido de Git. El servidor lee `.env` al arrancar, así que completa allí `MCP_DB_USER` y `MCP_DB_PASSWORD` sin ponerlos en `mcp.json`. XAMPP está configurado para usar el puerto 3307 en este proyecto.

## Prueba de solo lectura

Desde la raíz del repositorio, ejecuta `C:\xampp\php\php.exe mcp\probar_solo_lectura.php`. El script lee las credenciales MCP del `.env` sin mostrarlas y prueba el `INSERT`. El resultado esperado es MariaDB 1142. Si muestra un error de autenticación, revisa las credenciales localmente; no las compartas.

También se puede hacer manualmente con el cliente SQL y el usuario MCP:

Desde el mismo host, intenta con las credenciales MCP:

```sql
INSERT INTO FUENTE (tipo,referencia,es_simulada,fecha_consulta)
VALUES ('PRUEBA','DEMO-NO-DEBE-INSERTARSE',TRUE,NOW());
```

Debe fallar por permisos. No hagas esta prueba en la sesión root; así no valida el control.
