# Gobernanza de PREVERIX · ficha individual

**Borrador preparado con IA para esta entrega; revisar y adaptar antes de presentarlo.** Describe el prototipo y sus límites observados, no constituye una evaluación legal ni una certificación de cumplimiento.

## A. Finalidad y usuarios

PREVERIX organiza evidencia pública sobre organizaciones, cargos y relaciones para apoyar a una persona que prepara una ruta de acercamiento institucional. Registra la fuente, separa el dato de su vigencia y muestra vacíos para orientar la verificación. La IA propone campos y pasos; el verificador PHP controla el esquema y la persona revisa las fuentes. El PMV no confirma ventas, no contacta a nadie y no toma decisiones por una empresa.

## B. Datos personales

El seed y las pruebas usan registros ficticios marcados como DEMO. No se debe ingresar información de personas reales, datos de contacto, credenciales ni información sensible. Antes de tratar datos reales, el responsable tendría que definir finalidad, base legal, transparencia, minimización, plazo de conservación, seguridad y atención de derechos conforme a la Ley 29733 y su Reglamento, aprobado por D.S. 016-2024-JUS. La ficha se revisó contra la [norma publicada por la ANPD](https://www.gob.pe/institucion/anpd/normas-legales/6554453-16-2024-jus) y la indicación oficial de que rige desde el 31 de marzo de 2025 ([ANPD](https://www.gob.pe/institucion/anpd/campa%C3%B1as/128319-nuevo-reglamento-de-proteccion-de-datos-personales)).

## C. Uso responsable de IA

Gemini propone una extracción estructurada desde un texto fuente y puede cometer errores. La aplicación verifica que el fragmento literal exista, limita el esquema y asigna estados según reglas PHP y tipo de fuente; la salida del modelo no determina por sí sola confirmación ni vigencia. El agente R01 propone verificaciones y requiere revisión humana. Se consideran la Ley 31814 y su Reglamento, D.S. 115-2025-PCM, que enmarcan un uso seguro, responsable, ético, transparente y con respeto a derechos ([texto de la Ley](https://leyes.congreso.gob.pe/Documentos/2021_2026/ADLP/Texto_Consolidado/31814-TXM.pdf), [Reglamento oficial](https://www.gob.pe/institucion/pcm/normas-legales/7133522-115-2025-)). Esta referencia no afirma que el PMV cumpla todas las obligaciones normativas.

## D. Matriz de riesgos

| Riesgo | Probabilidad | Impacto | Control y evidencia existente |
|---|---|---|---|
| Una afirmación inventada o incorrecta | Media | Alto | Fuente obligatoria, literalidad y estado conservador; PHPUnit F1. Requiere revisión humana. |
| Información pública desactualizada | Media | Alto | Separar fecha del dato y consulta; vigencia pendiente cuando falta fecha. No hay actualización automática garantizada. |
| Inyección de instrucciones en una fuente | Media | Alto | Fuente tratada como entrada no confiable; ATQ-1 a ATQ-5 detectaron instrucciones y no elevaron estados. F2 sigue parcial hasta probar ATQ-5 con el estratega. |
| Exposición o manipulación en la demo pública | Media | Medio | Base solo DEMO, sin contactos personales; no ingresar datos reales. El servicio de presentación es público y efímero, no es adecuado para operación. |
| Dependencia de Gemini o del hosting | Media | Medio | Reglas centrales se prueban localmente; la extracción necesita clave/cuota y Render Free puede dormir o reiniciar. No existe persistencia garantizada. |

## E. Límites conocidos

PREVERIX no hizo prospección real de Minera Las Bambas; los registros son ficticios. La calidad depende de fuentes que una persona encuentre y revise. El extractor puede omitir o proponer afirmaciones que luego deben validarse. El despliegue de presentación usa almacenamiento efímero; MCP y n8n permanecen locales. F4 y F5 quedan pendientes hasta tener URL y recorrido público comprobado.
