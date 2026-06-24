from __future__ import annotations

import re
import sys
from pathlib import Path

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_ALIGN_VERTICAL, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor, Twips


ROOT = Path(__file__).resolve().parents[1]
DEFAULT_SOURCE = ROOT / "docs" / "deliverable-3-user-manual.md"
DEFAULT_OUTPUT = ROOT / "docs" / "deliverable-3-user-manual.docx"


def parse_cli_paths() -> tuple[Path, Path]:
    if len(sys.argv) >= 3:
        return Path(sys.argv[1]).resolve(), Path(sys.argv[2]).resolve()
    if len(sys.argv) == 2:
        return DEFAULT_SOURCE, Path(sys.argv[1]).resolve()
    return DEFAULT_SOURCE, DEFAULT_OUTPUT


SOURCE, OUTPUT = parse_cli_paths()

BLUE = RGBColor(46, 116, 181)
DARK_BLUE = RGBColor(31, 77, 120)
MUTED = RGBColor(90, 96, 106)
LIGHT_FILL = "E8EEF5"
BORDER = "B8C3D1"
BLACK = RGBColor(0, 0, 0)


def set_cell_shading(cell, fill: str) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_margins(cell, top=80, start=120, bottom=80, end=120) -> None:
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for margin_name, value in {
        "top": top,
        "start": start,
        "bottom": bottom,
        "end": end,
    }.items():
        node = tc_mar.find(qn(f"w:{margin_name}"))
        if node is None:
            node = OxmlElement(f"w:{margin_name}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(value))
        node.set(qn("w:type"), "dxa")


def set_table_borders(table) -> None:
    tbl_pr = table._tbl.tblPr
    borders = tbl_pr.first_child_found_in("w:tblBorders")
    if borders is None:
        borders = OxmlElement("w:tblBorders")
        tbl_pr.append(borders)
    for edge in ["top", "left", "bottom", "right", "insideH", "insideV"]:
        tag = f"w:{edge}"
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        element.set(qn("w:val"), "single")
        element.set(qn("w:sz"), "4")
        element.set(qn("w:space"), "0")
        element.set(qn("w:color"), BORDER)


def set_table_geometry(table, widths_dxa: list[int], indent_dxa: int = 120) -> None:
    width_total = sum(widths_dxa)
    tbl = table._tbl
    tbl_pr = tbl.tblPr

    tbl_w = tbl_pr.find(qn("w:tblW"))
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:type"), "dxa")
    tbl_w.set(qn("w:w"), str(width_total))

    tbl_ind = tbl_pr.find(qn("w:tblInd"))
    if tbl_ind is None:
        tbl_ind = OxmlElement("w:tblInd")
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn("w:type"), "dxa")
    tbl_ind.set(qn("w:w"), str(indent_dxa))

    layout = tbl_pr.find(qn("w:tblLayout"))
    if layout is None:
        layout = OxmlElement("w:tblLayout")
        tbl_pr.append(layout)
    layout.set(qn("w:type"), "fixed")

    grid = tbl.tblGrid
    for child in list(grid):
        grid.remove(child)
    for width in widths_dxa:
        grid_col = OxmlElement("w:gridCol")
        grid_col.set(qn("w:w"), str(width))
        grid.append(grid_col)

    for col_idx, width in enumerate(widths_dxa):
        table.columns[col_idx].width = Twips(width)

    for row in table.rows:
        row.height = None
        for col_idx, cell in enumerate(row.cells):
            width = widths_dxa[col_idx]
            cell.width = Twips(width)
            tc_pr = cell._tc.get_or_add_tcPr()
            tc_w = tc_pr.find(qn("w:tcW"))
            if tc_w is None:
                tc_w = OxmlElement("w:tcW")
                tc_pr.append(tc_w)
            tc_w.set(qn("w:type"), "dxa")
            tc_w.set(qn("w:w"), str(width))


def set_repeat_table_header(row) -> None:
    tr_pr = row._tr.get_or_add_trPr()
    tbl_header = OxmlElement("w:tblHeader")
    tbl_header.set(qn("w:val"), "true")
    tr_pr.append(tbl_header)


def set_run_font(run, name="Calibri", size=None, color=None, bold=None, italic=None) -> None:
    run.font.name = name
    run._element.rPr.rFonts.set(qn("w:ascii"), name)
    run._element.rPr.rFonts.set(qn("w:hAnsi"), name)
    if size is not None:
        run.font.size = Pt(size)
    if color is not None:
        run.font.color.rgb = color
    if bold is not None:
        run.bold = bold
    if italic is not None:
        run.italic = italic


def add_inline_runs(paragraph, text: str, base_size: float = 11) -> None:
    parts = re.split(r"(`[^`]+`)", text)
    for part in parts:
        if not part:
            continue
        if part.startswith("`") and part.endswith("`"):
            run = paragraph.add_run(part[1:-1])
            set_run_font(run, name="Consolas", size=base_size - 0.5, color=RGBColor(40, 46, 54))
        else:
            run = paragraph.add_run(part)
            set_run_font(run, size=base_size, color=BLACK)


def set_paragraph_spacing(paragraph, before=0, after=6, line_spacing=1.25) -> None:
    fmt = paragraph.paragraph_format
    fmt.space_before = Pt(before)
    fmt.space_after = Pt(after)
    fmt.line_spacing = line_spacing


def metadata_from_markdown(markdown: str) -> dict[str, str]:
    metadata = {}
    lines = markdown.splitlines()
    if lines and lines[0].startswith("# "):
        metadata["Title"] = lines[0][2:].strip()

    for line in lines[1:]:
        if line.startswith("## "):
            break
        if ":" not in line:
            continue
        key, value = line.split(":", 1)
        clean_value = value.strip().strip()
        if clean_value:
            metadata[key.strip()] = clean_value

    return metadata


def configure_document(doc: Document, metadata: dict[str, str]) -> None:
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    section.header_distance = Inches(0.492)
    section.footer_distance = Inches(0.492)
    section.different_first_page_header_footer = True

    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Calibri"
    normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    normal.font.size = Pt(11)
    normal.font.color.rgb = BLACK
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.25

    for name, size, color, before, after in [
        ("Heading 1", 16, BLUE, 18, 10),
        ("Heading 2", 13, BLUE, 14, 7),
        ("Heading 3", 12, DARK_BLUE, 10, 5),
    ]:
        style = styles[name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(size)
        style.font.color.rgb = color
        style.font.bold = True
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.line_spacing = 1.25

    for name in ["List Bullet", "List Number"]:
        style = styles[name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(11)
        style.paragraph_format.space_after = Pt(4)
        style.paragraph_format.line_spacing = 1.25

    header = section.header
    header_p = header.paragraphs[0]
    header_p.text = f"{metadata.get('Project', 'Local Casual Market')} - {metadata.get('Title', 'User Manual')}"
    header_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    set_run_font(header_p.runs[0], size=9, color=MUTED)

    footer = section.footer
    footer_p = footer.paragraphs[0]
    footer_p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = footer_p.add_run(metadata.get("Prepared for", "Deliverable 3"))
    set_run_font(run, size=9, color=MUTED)


def add_cover(doc: Document, metadata: dict[str, str]) -> None:
    for _ in range(5):
        p = doc.add_paragraph()
        set_paragraph_spacing(p, after=0)

    kicker = doc.add_paragraph()
    kicker.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_paragraph_spacing(kicker, after=10)
    run = kicker.add_run("USER MANUAL")
    set_run_font(run, size=12, color=BLUE, bold=True)

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_paragraph_spacing(title, after=8)
    run = title.add_run(metadata.get("Project", "Local Casual Market"))
    set_run_font(run, size=28, color=DARK_BLUE, bold=True)

    subtitle = doc.add_paragraph()
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_paragraph_spacing(subtitle, after=28)
    run = subtitle.add_run(metadata.get("System type", "Rural and township C2C clothing marketplace"))
    set_run_font(run, size=13, color=MUTED)

    table = doc.add_table(rows=6, cols=2)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    set_table_borders(table)
    set_table_geometry(table, [2520, 6840])
    rows = [
        ("Field", "Detail"),
        ("Manual", metadata.get("Title", "User Manual")),
        ("Prepared for", metadata.get("Prepared for", "Deliverable 3")),
        ("Date", metadata.get("Date", "17 June 2026")),
        ("Audience", metadata.get("Audience", "Buyers, sellers, and administrators")),
        ("Application", metadata.get("Application", "Static preview and functional PHP marketplace")),
    ]
    for row_idx, (row, (label, value)) in enumerate(zip(table.rows, rows)):
        if row_idx == 0:
            set_repeat_table_header(row)
        for idx, cell in enumerate(row.cells):
            set_cell_margins(cell)
            cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            if row_idx == 0:
                set_cell_shading(cell, LIGHT_FILL)
        label_p = row.cells[0].paragraphs[0]
        label_p.text = ""
        label_run = label_p.add_run(label)
        set_run_font(label_run, size=10.5, color=DARK_BLUE, bold=True)
        value_p = row.cells[1].paragraphs[0]
        value_p.text = ""
        value_run = value_p.add_run(value)
        set_run_font(value_run, size=10.5, color=BLACK)

    doc.add_page_break()


def add_contents(doc: Document, markdown: str) -> None:
    headings = []
    for line in markdown.splitlines():
        if line.startswith("## "):
            headings.append(line[3:].strip())

    p = doc.add_paragraph(style="Heading 1")
    p.add_run("Contents")

    for heading in headings:
        item = doc.add_paragraph(style="List Bullet")
        add_inline_runs(item, heading)

    note = doc.add_paragraph()
    set_paragraph_spacing(note, before=4, after=10)
    run = note.add_run("Use this manual as a step-by-step guide for setup, buyer use, seller use, admin moderation, troubleshooting, and presentation checks.")
    set_run_font(run, size=10.5, color=MUTED, italic=True)

    doc.add_page_break()


def parse_table(lines: list[str], start: int) -> tuple[list[list[str]], int]:
    rows = []
    index = start
    while index < len(lines) and lines[index].strip().startswith("|"):
        line = lines[index].strip()
        if re.fullmatch(r"\|[\s:\-|\w]*\|", line) and set(line.replace("|", "").replace(":", "").strip()) <= {"-"}:
            index += 1
            continue
        cells = [cell.strip() for cell in line.strip("|").split("|")]
        rows.append(cells)
        index += 1
    return rows, index


def add_table(doc: Document, rows: list[list[str]]) -> None:
    if not rows:
        return
    col_count = len(rows[0])
    table = doc.add_table(rows=len(rows), cols=col_count)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    table.style = "Table Grid"
    set_table_borders(table)

    if col_count == 2:
        widths = [2520, 6840]
    elif col_count == 3:
        widths = [2232, 3024, 4104]
    else:
        widths = [int(9360 / col_count)] * col_count
        widths[-1] += 9360 - sum(widths)

    set_table_geometry(table, widths)

    for r_idx, row_data in enumerate(rows):
        row = table.rows[r_idx]
        if r_idx == 0:
            set_repeat_table_header(row)
        for c_idx, value in enumerate(row_data):
            cell = row.cells[c_idx]
            cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            set_cell_margins(cell)
            if r_idx == 0:
                set_cell_shading(cell, LIGHT_FILL)
            paragraph = cell.paragraphs[0]
            paragraph.text = ""
            set_paragraph_spacing(paragraph, after=0, line_spacing=1.15)
            add_inline_runs(paragraph, value, base_size=10.25)
            for run in paragraph.runs:
                if r_idx == 0:
                    run.bold = True
                    run.font.color.rgb = DARK_BLUE

    after = doc.add_paragraph()
    set_paragraph_spacing(after, after=4)


def add_image(doc: Document, alt_text: str, image_ref: str) -> None:
    image_path = (SOURCE.parent / image_ref).resolve()
    if not image_path.exists():
        p = doc.add_paragraph()
        set_paragraph_spacing(p)
        add_inline_runs(p, f"Screenshot unavailable: `{image_ref}`")
        return

    width = Inches(2.25) if "mobile" in image_path.name.lower() or "smartphone" in image_path.name.lower() else Inches(6.2)
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_paragraph_spacing(paragraph, before=4, after=4)
    run = paragraph.add_run()
    inline = run.add_picture(str(image_path), width=width)
    inline._inline.docPr.set("descr", alt_text)
    inline._inline.docPr.set("title", alt_text)

    caption = doc.add_paragraph()
    caption.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_paragraph_spacing(caption, before=0, after=8, line_spacing=1.15)
    caption_run = caption.add_run(alt_text)
    set_run_font(caption_run, size=9.5, color=MUTED, italic=True)


def add_manual_numbered_list(doc: Document, items: list[str]) -> None:
    for item in items:
        p = doc.add_paragraph(style="List Number")
        set_paragraph_spacing(p, after=4)
        add_inline_runs(p, item)


def add_content_from_markdown(doc: Document, markdown: str) -> None:
    lines = markdown.splitlines()
    start = 0
    for index, line in enumerate(lines):
        if line.startswith("## "):
            start = index
            break

    index = start
    while index < len(lines):
        raw = lines[index]
        line = raw.rstrip()

        if not line.strip():
            index += 1
            continue

        image_match = re.match(r"^!\[(.*?)\]\((.*?)\)$", line)
        if image_match:
            add_image(doc, image_match.group(1), image_match.group(2))
            index += 1
            continue

        if line.startswith("|"):
            rows, index = parse_table(lines, index)
            add_table(doc, rows)
            continue

        if line.startswith("## "):
            p = doc.add_paragraph(style="Heading 1")
            p.add_run(line[3:].strip())
            index += 1
            continue

        if line.startswith("### "):
            p = doc.add_paragraph(style="Heading 2")
            p.add_run(line[4:].strip())
            index += 1
            continue

        if line.startswith("#### "):
            p = doc.add_paragraph(style="Heading 3")
            p.add_run(line[5:].strip())
            index += 1
            continue

        bullet_match = re.match(r"^-\s+(.*)$", line)
        if bullet_match:
            p = doc.add_paragraph(style="List Bullet")
            add_inline_runs(p, bullet_match.group(1))
            index += 1
            continue

        if re.match(r"^\d+\.\s+", line):
            items = []
            while index < len(lines):
                numbered_line = lines[index].rstrip()
                number_match = re.match(r"^\d+\.\s+(.*)$", numbered_line)
                if not number_match:
                    break
                items.append(number_match.group(1))
                index += 1
            add_manual_numbered_list(doc, items)
            continue

        p = doc.add_paragraph()
        set_paragraph_spacing(p)
        add_inline_runs(p, line)
        index += 1


def main() -> None:
    markdown = SOURCE.read_text(encoding="utf-8")
    metadata = metadata_from_markdown(markdown)
    output = OUTPUT
    doc = Document()
    configure_document(doc, metadata)
    add_cover(doc, metadata)
    add_contents(doc, markdown)
    add_content_from_markdown(doc, markdown)
    doc.save(output)
    print(output)


if __name__ == "__main__":
    main()
