"""Build a reviewable landscape PDF from the Markdown draft and generated model."""

import html
import re
import subprocess
from pathlib import Path

from reportlab.lib import colors
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import mm
from reportlab.platypus import Image, Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle

folder = Path(__file__).resolve().parent
subprocess.run(["dot", "-Tpng", str(folder / "booking-flow.dot"), "-o", str(folder / "booking-flow.png")], check=True)
subprocess.run(["dot", "-Tsvg", str(folder / "booking-flow.dot"), "-o", str(folder / "booking-flow.svg")], check=True)
source = (folder / "exam-report-draft.md").read_text()
relations = (folder / "relational-model.md").read_text().split("| Relation |", 1)[1]
source = source.replace("<!-- RDM_TABLE -->", "| Relation |" + relations)

styles = getSampleStyleSheet()
styles.add(ParagraphStyle(name="ReportBody", parent=styles["BodyText"], fontName="Helvetica",
                          fontSize=9.4, leading=12.8, spaceAfter=5))
styles.add(ParagraphStyle(name="ReportTable", parent=styles["BodyText"], fontName="Helvetica",
                          fontSize=7.9, leading=10))
styles["Heading1"].fontSize = 17
styles["Heading2"].fontSize = 12.5


def markup(value):
    value = html.escape(value)
    value = re.sub(r"\*\*(.*?)\*\*", r"<b>\1</b>", value)
    value = re.sub(r"\[([^]]+)\]\([^)]+\)", r"\1", value)
    return re.sub(r"`([^`]+)`", r'<font face="Courier">\1</font>', value)


story = []
lines = source.splitlines()
index = 0
while index < len(lines):
    line = lines[index].strip()
    if not line:
        index += 1
        continue
    if line.startswith(("![ER diagram", "![Booking flowchart")):
        er = line.startswith("![ER diagram")
        picture = Image(str(folder / ("er-diagram.png" if er else "booking-flow.png")))
        factor = min(730 / picture.imageWidth, (440 if er else 120) / picture.imageHeight)
        picture.drawWidth = picture.imageWidth * factor
        picture.drawHeight = picture.imageHeight * factor
        story += [Spacer(1, 4), picture, Spacer(1, 6)]
        index += 1
        continue
    if line.startswith("| "):
        rows = []
        while index < len(lines) and lines[index].startswith("|"):
            fields = [cell.strip() for cell in lines[index].strip().strip("|").split("|")]
            if not all(re.fullmatch(r"[-: ]+", value) for value in fields):
                rows.append([Paragraph(markup(value), styles["ReportTable"]) for value in fields])
            index += 1
        first_width = 180 if rows[0][0].text == "Page" else 135
        table = Table(rows, colWidths=[first_width, 735 - first_width], repeatRows=1, hAlign="LEFT")
        table.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (-1, 0), colors.HexColor("#e8edf2")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("LINEBELOW", (0, 0), (-1, -1), .2, colors.HexColor("#d0dbe4")),
            ("LEFTPADDING", (0, 0), (-1, -1), 5), ("RIGHTPADDING", (0, 0), (-1, -1), 5),
        ]))
        story += [table, Spacer(1, 6)]
        continue
    if line.startswith("#"):
        level = len(line) - len(line.lstrip("#"))
        story.append(Paragraph(markup(line[level:].strip()), styles["Heading1" if level == 1 else "Heading2"]))
        index += 1
        continue
    paragraph = [line]
    index += 1
    while (index < len(lines) and lines[index].strip()
           and not lines[index].startswith(("#", "|", "!["))
           and not re.match(r"\d+\. ", lines[index])):
        paragraph.append(lines[index].strip())
        index += 1
    story.append(Paragraph(markup(" ".join(paragraph)), styles["ReportBody"]))

pdf = folder / "exam-report-draft.pdf"
doc = SimpleDocTemplate(str(pdf), pagesize=landscape(A4), leftMargin=15 * mm,
                        rightMargin=15 * mm, topMargin=13 * mm, bottomMargin=13 * mm)
doc.build(story)
