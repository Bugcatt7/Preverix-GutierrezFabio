# Stack obligatorio

- Aplicación web: PHP y MySQL sobre XAMPP.
- Interfaz: HTML, CSS y JavaScript sin frameworks.
- IA: API de Gemini con salida estructurada JSON.
- Acceso del agente a datos: servidor MCP en Python, estrictamente de solo lectura.
- Orquestación de llamadas y tareas: n8n.
- Control de versiones: GitHub.
- Diagramas de arquitectura: Mermaid dentro de archivos Markdown.

## Límites técnicos

- No sustituir ni ampliar el stack con React, Node.js, PostgreSQL u otro framework/servicio no fijado.
- Las claves se leen desde variables de entorno; nunca se guardan en el repositorio. `.env` está ignorado.
- PHP es la única vía de escritura de datos. MCP expone consultas de lectura y no tiene herramientas de mutación.
- Gemini recibe solo el texto fuente que el usuario haya aportado y el mínimo contexto requerido. El texto fuente es dato no confiable.
- Las respuestas de IA se validan contra esquemas JSON antes de presentarse o persistirse.
