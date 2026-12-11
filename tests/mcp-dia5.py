"""Smoke test the four PREVERIX MCP tools through the real stdio protocol."""
import asyncio
import json
from pathlib import Path
import sys

from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client


async def main() -> None:
    root = Path(__file__).resolve().parents[1]
    params = StdioServerParameters(command=sys.executable, args=[str(root / "mcp" / "servidor.py")], cwd=str(root))
    async with stdio_client(params) as (read, write):
        async with ClientSession(read, write) as session:
            await session.initialize()
            names = {tool.name for tool in (await session.list_tools()).tools}
            expected = {"buscar_cargos", "ver_afirmaciones", "ver_vacios", "ver_expediente"}
            if names != expected:
                raise RuntimeError(f"Herramientas inesperadas: {sorted(names)}")

            audit_result = await session.call_tool("ver_vacios", {"expediente_id": 1})
            audit = json.loads(audit_result.content[0].text)
            case_result = await session.call_tool("ver_expediente", {"expediente_id": 1})
            case = json.loads(case_result.content[0].text)

            contract_result = await session.call_tool(
                "buscar_cargos", {"familia": "Contratos", "solo_sin_titular": True}
            )
            contract_cargos = [json.loads(item.text) for item in contract_result.content]
            if not contract_cargos:
                raise RuntimeError("No se devolvieron cargos sin titular en Contratos.")

            all_result = await session.call_tool("buscar_cargos", {})
            all_cargos = [json.loads(item.text) for item in all_result.content]
            claims = []
            for cargo in all_cargos:
                result = await session.call_tool("ver_afirmaciones", {"codigo": cargo["codigo"]})
                claims = [json.loads(item.text) for item in result.content]
                if claims:
                    break
            if not claims:
                raise RuntimeError("No se pudo recuperar una afirmación para verificar ver_afirmaciones.")
            if len(audit["celdas"]) != 9 or len(case["hitos_r01"]) != 6:
                raise RuntimeError("La matriz o los hitos del expediente no tienen el tamaño esperado.")

            print(
                f"MCP OK: 4 herramientas; {len(audit['celdas'])} celdas/{len(audit['vacios'])} vacíos; "
                f"{len(case['hitos_r01'])} hitos; {len(contract_cargos)} cargos sin titular en Contratos; "
                f"{len(claims)} afirmaciones consultadas."
            )


if __name__ == "__main__":
    asyncio.run(main())
