# ADR-001: exigir fuente a cada afirmación

- **Estado:** Aceptado
- **Contexto:** PREVERIX prohíbe inventar y cada dato factual debe apuntar a evidencia. Un modelo o formulario podría proponer una afirmación sin referencia válida.
- **Decisión:** Aplicar INV-1 en dos capas. PHP valida que exista una fuente antes de guardar; MySQL declara `fuente_id NOT NULL` con clave foránea. La persistencia es rechazada ante ausencia o referencia inexistente.
- **Alternativas descartadas:** (1) validación solo en PHP, que podría omitirse por otro flujo o error; (2) restricción solo en MySQL, que daría un error menos útil y dejaría mensajes de validación inconsistentes.
- **Consecuencias:** Los datos falsos sin respaldo no pueden persistirse por la ruta normal ni por escritura SQL directa. Cada afirmación requiere registrar fuente primero. Las pruebas y cambios de esquema deben conservar la FK y la nulabilidad obligatoria.
