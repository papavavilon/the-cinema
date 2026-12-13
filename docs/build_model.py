"""Regenerate the exam diagrams and relational key list from database/schema.sql."""

import re
import subprocess
from pathlib import Path

root = Path(__file__).resolve().parents[1]
directory = Path(__file__).resolve().parent
schema = (root / "database/schema.sql").read_text()
tables = re.findall(r"CREATE TABLE\s+`?([\w]+)`?\s*\((.*?)\) ENGINE=", schema, re.S)
if len(tables) != 25:
    raise SystemExit(f"Expected 25 tables, found {len(tables)}")

lines = ["# Relational model from schema.sql", "", "Generated from the current SQL schema. PK = primary key, FK = foreign key.", "",
         "| Relation | All columns (PK and FK marked) |", "|---|---|"]
dot = ['digraph ER {', '  graph [rankdir=LR, bgcolor="white", nodesep="0.36", ranksep="0.65"];',
       '  node [shape=box, style="rounded,filled", fillcolor="#f3f6fa", color="#8495a7", fontname="DejaVu Sans", fontsize=10];',
       '  edge [arrowsize=0.55, color="#63778b"];']

for name, body in tables:
    column_names = re.findall(r"(?m)^\s+`?([A-Za-z_][\w]*)`?\s+(?:int|bigint|tinyint|decimal|varchar|text|date|datetime|timestamp|time|enum)\b", body, re.I)
    pk = re.search(r"PRIMARY KEY\s*\(([^)]+)\)", body)
    pk_names = re.findall(r"[A-Za-z_][\w]*", pk.group(1)) if pk else []
    if not pk_names:
        inline = re.search(r"(?m)^\s+`?([\w]+)`?\s+[^\n,]+\bPRIMARY KEY\b", body)
        pk_names = [inline.group(1)] if inline else []
    foreign = re.findall(r"FOREIGN KEY\s*\(`?(\w+)`?\) REFERENCES\s*`?(\w+)`?", body)
    fk_names = {column for column, _ in foreign}
    if not column_names or not pk_names:
        raise SystemExit(f"Cannot determine columns or PK for {name}")
    fields = [f"{col} {'PK' if col in pk_names else 'FK' if col in fk_names else ''}".strip() for col in column_names]
    lines.append(f"| {name} | {', '.join(fields)} |")
    label = name + "\\nPK: " + ", ".join(pk_names)
    dot.append(f'  "{name}" [label="{label}"];')
    for column, target in foreign:
        dot.append(f'  "{name}" -> "{target}" [label="{column}", fontsize=8];')

dot.append("}")
(directory / "relational-model.md").write_text("\n".join(lines) + "\n")
for format in ("svg", "png"):
    subprocess.run(["dot", "-T" + format, "-o", str(directory / ("er-diagram." + format))],
                   input="\n".join(dot), text=True, check=True)
