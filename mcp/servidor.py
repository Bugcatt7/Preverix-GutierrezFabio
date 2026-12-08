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
                os.environ.setdefault(key.strip(), value.strip().strip("\"'"))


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
    sql = """SELECT c.codigo, c.titulo_original, c.idioma_original, c.titulo_traducido,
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
        cur.execute("""SELECT a.atributo,a.valor,a.texto_literal,a.estado_evidencia,a.estado_vigencia,
                              a.version,f.referencia,f.tipo AS tipo_fuente,f.fecha_dato,f.fecha_consulta
                       FROM AFIRMACION a JOIN FUENTE f ON f.fuente_id=a.fuente_id
                       WHERE a.sujeto_tipo=%s AND a.sujeto_id=%s
                       ORDER BY a.creada_en,a.version""", (subject_type, row["sujeto_id"]))
        return cur.fetchall()


if __name__ == "__main__":
    mcp.run()
