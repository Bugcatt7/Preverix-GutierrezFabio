"""Servidor MCP PREVERIX de consulta. Requiere un usuario SQL con SELECT únicamente."""
import os
from pathlib import Path
from contextlib import closing
import mysql.connector
from mcp.server.fastmcp import FastMCP


def load_local_env() -> None:
    env_file = Path(__file__).resolve().parents[1] / ".env"
    if env_file.exists():
        for line in env_file.read_text(encoding="utf-8").splitlines():
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                key, value = line.split("=", 1)
                os.environ[key.strip()] = value.strip().strip("\"'")


load_local_env()
mcp = FastMCP("PREVERIX lectura")


def connect():
    return mysql.connector.connect(
        host=os.getenv("DB_HOST", "127.0.0.1"),
        port=int(os.getenv("DB_PORT", "3307")),
        database=os.getenv("DB_NAME", "preverix"),
        user=os.environ["MCP_DB_USER"],
        password=os.environ["MCP_DB_PASSWORD"],
        charset="utf8mb4",
    )


@mcp.tool()
def buscar_cargos(familia: str = "", nivel: str = "", solo_sin_titular: bool = False) -> list[dict]:
    """Busca cargos por familia y nivel; puede limitar a cargos sin persona vinculada."""
    sql = """SELECT c.codigo, c.es_simulado, c.titulo_original, c.idioma_original, c.titulo_traducido,
                    c.familia_funcional, c.nivel,
                    CASE WHEN COUNT(DISTINCT v.persona_id)=0 THEN 'SIN TITULAR' ELSE 'CON TITULAR' END AS estado
             FROM CARGO c LEFT JOIN VINCULO v ON v.cargo_id=c.cargo_id
             WHERE (%s='' OR c.familia_funcional=%s) AND (%s='' OR c.nivel=%s)
             GROUP BY c.cargo_id, c.codigo, c.titulo_original, c.idioma_original,
                      c.titulo_traducido, c.familia_funcional, c.nivel
             HAVING (%s=0 OR COUNT(DISTINCT v.persona_id)=0)
             ORDER BY c.familia_funcional, c.nivel, c.titulo_original LIMIT 100"""
    with closing(connect()) as conn, closing(conn.cursor(dictionary=True)) as cur:
        cur.execute(sql, (familia, familia, nivel, nivel, int(solo_sin_titular)))
        return cur.fetchall()


@mcp.tool()
def ver_afirmaciones(codigo: str) -> list[dict]:
    """Consulta afirmaciones de un cargo/persona por su código; incluye evidencia y fechas."""
    with closing(connect()) as conn, closing(conn.cursor(dictionary=True)) as cur:
        cur.execute("SELECT cargo_id AS sujeto_id FROM CARGO WHERE codigo=%s", (codigo,))
        row = cur.fetchone(); subject_type = "CARGO"
        if not row:
            cur.execute("SELECT persona_id AS sujeto_id FROM PERSONA WHERE identificador=%s", (codigo,))
            row = cur.fetchone(); subject_type = "PERSONA"
        if not row:
            return []
        cur.execute("""SELECT a.afirmacion_id,a.atributo,a.valor,a.texto_literal,a.estado_evidencia,a.estado_vigencia,
                              a.estado_version,a.version,c.codigo AS cargo_codigo,c.es_simulado AS cargo_simulado,
                              f.es_simulada AS fuente_simulada,f.referencia,f.tipo AS tipo_fuente,f.fecha_dato,f.fecha_consulta
                       FROM AFIRMACION a JOIN FUENTE f ON f.fuente_id=a.fuente_id
                       LEFT JOIN CARGO c ON a.sujeto_tipo='CARGO' AND a.sujeto_id=c.cargo_id
                       WHERE a.sujeto_tipo=%s AND a.sujeto_id=%s
                       ORDER BY a.creada_en,a.version""", (subject_type, row["sujeto_id"]))
        claims=cur.fetchall()
        for claim in claims:
            claim['codigo_afirmacion']=f"AFI-{claim['afirmacion_id']}"
            claim['simulado']=bool(claim.get('cargo_simulado')) or bool(claim.get('fuente_simulada'))
        return claims


@mcp.tool()
def ver_vacios(expediente_id: int = 1) -> dict:
    """Audita la matriz 3x3 con datos registrados; solo consulta y no cambia estados."""
    with closing(connect()) as conn, closing(conn.cursor(dictionary=True)) as cur:
        cur.execute("""SELECT cm.celda_id,cm.familia,cm.nivel,cm.aplicable,cm.prioridad,
             COUNT(DISTINCT c.cargo_id) AS cargos,
             COUNT(DISTINCT CASE WHEN a.estado_version='ACTUAL' THEN a.afirmacion_id END) AS afirmaciones,
             MAX(CASE WHEN a.estado_version='ACTUAL' AND a.estado_evidencia IN ('CONFIRMADO_POR_CLIENTE','CORROBORADO_INDEPENDIENTE') AND a.estado_vigencia='VIGENTE_CON_EVIDENCIA' THEN 1 ELSE 0 END) AS evidencia_cliente_vigente,
             MAX(CASE WHEN a.estado_version='ACTUAL' AND a.estado_evidencia IN ('DECLARADO_POR_PROFESIONAL','REPORTADO_POR_TERCERO') THEN 1 ELSE 0 END) AS evidencia_parcial,
             SUM(CASE WHEN a.estado_version='ACTUAL' AND a.estado_evidencia NOT IN ('SUGERIDO_POR_PREVERIX','PENDIENTE_O_EN_CONFLICTO') THEN 1 ELSE 0 END) AS no_sugeridas
             FROM CELDA_MATRIZ cm
             LEFT JOIN EXPEDIENTE e ON e.expediente_id=cm.expediente_id
             LEFT JOIN CARGO c ON c.organizacion_id=e.organizacion_id AND c.familia_funcional=cm.familia AND c.nivel=cm.nivel
             LEFT JOIN AFIRMACION a ON a.sujeto_tipo='CARGO' AND a.sujeto_id=c.cargo_id
             WHERE cm.expediente_id=%s GROUP BY cm.celda_id ORDER BY FIELD(cm.familia,'Compras de bienes','Contratos','Materiales y almacenes'),FIELD(cm.nivel,'Gerencia','Jefatura / superintendencia','Profesional')""", (expediente_id,))
        cells=cur.fetchall(); gaps=[]
        for cell in cells:
            if not cell['aplicable']: cell['estado']='No aplica'; reason='La matriz marca esta combinación como no aplicable.'
            elif not cell['afirmaciones']: cell['estado']='Sin evidencia'; reason='No hay afirmaciones actuales asociadas.'
            elif cell['evidencia_cliente_vigente']: cell['estado']='Con evidencia del cliente'; reason='Hay evidencia confirmada/corroborada vigente.'
            elif cell['no_sugeridas']==0: cell['estado']='Solo sugerida'; reason='Solo existen afirmaciones sugeridas o pendientes.'
            else: cell['estado']='Evidencia parcial'; reason='Hay afirmaciones sin evidencia confirmada/corroborada vigente.'
            cell['motivo']=reason
            if cell['estado'] in ('Sin evidencia','Solo sugerida','Evidencia parcial'):
                cell['tarea']=f"Verificar {cell['familia']} nivel {cell['nivel']} por canales oficiales; buscar organigrama, portal de proveedores y convocatorias públicas. Consultas: \"{cell['familia']}\" \"{cell['nivel']}\" Las Bambas; site:mmg.com proveedores. Registrar la fuente, sin inferir estado ni vigencia."
                gaps.append(cell)
        return {'expediente_id':expediente_id,'celdas':cells,'vacios':gaps,
                'advertencia':None if gaps else 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos'}


@mcp.tool()
def ver_expediente(expediente_id: int = 1) -> dict:
    """Lee el expediente, objetivo comercial e hitos R01 con consultas SQL SELECT."""
    with closing(connect()) as conn, closing(conn.cursor(dictionary=True)) as cur:
        cur.execute("""SELECT e.expediente_id,e.pais,e.oferta,e.ruta,e.objetivo,o.nombre_comercial,o.dominio_oficial
                     FROM EXPEDIENTE e JOIN ORGANIZACION o ON o.organizacion_id=e.organizacion_id
                     WHERE e.expediente_id=%s""", (expediente_id,))
        case=cur.fetchone()
        if not case: return {'error':'No existe el expediente.'}
        cur.execute("""SELECT accion_id,paso,canal,estado,celda_id,fuente_id FROM ACCION
                     WHERE expediente_id=%s ORDER BY accion_id LIMIT 6""", (expediente_id,))
        case['hitos_r01']=cur.fetchall()
        return case


if __name__ == "__main__":
    mcp.run()
