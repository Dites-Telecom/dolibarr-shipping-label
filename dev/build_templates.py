"""Builds the label templates shipped with the module (templates/*.lbx).

A .lbx file is a ZIP archive holding label.xml and prop.xml. The layouts below were written for
this module; they are not copies of the samples installed with Brother software.

Usage: python dev/build_templates.py
"""
import zipfile
from pathlib import Path

NS = "http://schemas.brother.info/ptouch/2007/lbx/"
PREFIXES = ("main:pt", "style", "text", "draw", "image", "barcode", "database", "table")
OUT = Path(__file__).resolve().parent.parent / "templates"

# Sizes in points. "paper" is the media id used by the QL driver. For landscape labels, width and
# height describe the roll and object positions use the rotated page.
# The address is reduced until its longest line fits, never wrapped: La Poste wants the street on one line.
# It is in Verdana, at most 12 points: La Poste recognizes this font from 9 to 12 points, and Windows always has it.
# b-PAC silently replaces a font missing from the computer with Arial.
TEMPLATES = {
    # 62 mm continuous roll, cut at 100 mm. With 38 capitals, La Poste's limit, letters stay higher than
    # the 2.5 mm it asks for.
    "DK-22205": dict(
        paper=259, width=175.7, height=283.5, margins=(4.3, 8.4, 4.4, 8.4), orientation="landscape",
        address=(8.4, 4.3, 266.7, 145, 12), reference=(8.4, 154.3, 266.7, 17, 11)),
    "DK-11208": dict(  # 38 x 90 mm die-cut labels. With 38 capitals, letters stay higher than 2.3 mm.
        paper=272, width=107.7, height=255.1, margins=(4.3, 8.4, 4.4, 8.4), orientation="landscape",
        address=(8.4, 4.3, 238.3, 80, 12), reference=(8.4, 86.3, 238.3, 17, 11)),
}


def text(name, index, box, family, bold, align, sample, wrap=True):
    x, y, width, height, size = box
    control, line_feed = ("LONGTEXTFIXED", "true") if wrap else ("FIXEDFRAME", "false")
    font = (f'<text:ptFontInfo><text:logFont name="{family}" width="0" italic="false" weight="{700 if bold else 400}" '
            f'charSet="0" pitchAndFamily="34"/><text:fontExt effect="NOEFFECT" underline="0" strikeout="0" '
            f'size="{size}pt" orgSize="28.8pt" textColor="#000000"/></text:ptFontInfo>')
    return (f'<text:text><pt:objectStyle x="{x}pt" y="{y}pt" width="{width}pt" height="{height}pt" backColor="#FFFFFF" '
            f'ropMode="COPYPEN" angle="0" anchor="TOPLEFT" flip="NONE">'
            f'<pt:pen style="NULL" widthX="0.5pt" widthY="0.5pt" color="#000000"/>'
            f'<pt:brush style="NULL" color="#000000" id="0"/>'
            f'<pt:expanded objectName="{name}" ID="{index}" lock="0" templateMergeTarget="LABELLIST" '
            f'templateMergeType="NONE" templateMergeID="0" linkStatus="NONE" linkID="0"/></pt:objectStyle>{font}'
            f'<text:textControl control="{control}" clipFrame="false" aspectNormal="true" shrink="true" '
            f'autoLF="{line_feed}" avoidImage="false"/>'
            f'<text:textAlign horizontalAlignment="{align}" verticalAlignment="TOP" inLineAlignment="BASELINE"/>'
            f'<text:textStyle vertical="false" nullBlock="false" charSpace="0" lineSpace="0" orgPoint="{size}pt" '
            f'combinedChars="false"/><pt:data>{sample}</pt:data>'
            f'<text:stringItem charLen="{len(sample)}">{font}</text:stringItem></text:text>')


def label(t):
    left, top, right, bottom = t["margins"]
    area = (left, top, t["width"] - left - right, t["height"] - top - bottom)
    if t["orientation"] == "landscape":
        area = (area[1], area[0], area[3], area[2])
    names = " ".join(f'xmlns:{p.split(":")[-1]}="{NS}{p.split(":")[0]}"' for p in PREFIXES)
    return (f'<?xml version="1.0" encoding="UTF-8"?><pt:document {names} version="1.0"><pt:body currentSheet="Sheet 1">'
            f'<style:sheet name="Sheet 1"><style:paper media="0" width="{t["width"]}pt" height="{t["height"]}pt" '
            f'marginLeft="{left}pt" marginTop="{top}pt" marginRight="{right}pt" marginBottom="{bottom}pt" '
            f'orientation="{t["orientation"]}" autoLength="false" monochromeDisplay="true" paperColor="#FFFFFF" '
            f'paperInk="#000000" split="1" format="{t["paper"]}" backgroundTheme="0" printerID="20272" '
            f'printerName="Brother QL-700"/><style:cutLine regularCut="0pt" freeCut=""/>'
            f'<style:backGround x="{area[0]}pt" y="{area[1]}pt" width="{area[2]:.1f}pt" '
            f'height="{area[3]:.1f}pt" brushStyle="NULL" brushId="0" color="#000000" '
            f'backColor="#FFFFFF"/><pt:objects>'
            f'{text("destinataire", 0, t["address"], "Verdana", False, "LEFT", "Destinataire", wrap=False)}'
            f'{text("reference", 1, t["reference"], "Arial", True, "RIGHT", "Reference")}'
            f'</pt:objects></style:sheet></pt:body></pt:document>')


PROPERTIES = ('<?xml version="1.0" encoding="UTF-8"?><meta:properties '
              'xmlns:meta="http://schemas.brother.info/ptouch/2007/lbx/meta" '
              'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/">'
              '<meta:appName>P-touch Editor</meta:appName><dc:title></dc:title>'
              '<dc:creator>Dites Telecom</dc:creator></meta:properties>')

if __name__ == "__main__":
    OUT.mkdir(exist_ok=True)
    for name, template in TEMPLATES.items():
        with zipfile.ZipFile(OUT / f"{name}.lbx", "w", zipfile.ZIP_DEFLATED) as archive:
            for file, content in (("label.xml", label(template)), ("prop.xml", PROPERTIES)):
                # A fixed date keeps the output identical from one build to the next.
                info = zipfile.ZipInfo(file, (2026, 1, 1, 0, 0, 0))
                info.compress_type = zipfile.ZIP_DEFLATED
                archive.writestr(info, content)
        print(f"templates/{name}.lbx")
