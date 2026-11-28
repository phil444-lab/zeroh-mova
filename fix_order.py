#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Corrige l'ordre des éléments : le t-shirt (fond noir) doit être AVANT g#logo (derrière)."""
import os
import xml.etree.ElementTree as ET

SVG_DIR = r"D:\DEV\zeroh-mova\assets\images\products"
SVG_FILES = [
    "i-feel-the-zeroh-6b08cf2519898.svg",
    "i-feel-the-zeroh-6b08cf3f876de.svg",
    "i-feel-the-zeroh-6b097ea161961.svg",
    "i-feel-the-zeroh-6b097ea187afb.svg",
]
SVG_NS = "http://www.w3.org/2000/svg"
ET.register_namespace("", SVG_NS)

def q(tag): return f"{{{SVG_NS}}}{tag}"

for svg_file in SVG_FILES:
    path = os.path.join(SVG_DIR, svg_file)
    if not os.path.exists(path):
        print(f"[ERR] Introuvable : {path}")
        continue

    with open(path, "r", encoding="utf-8") as f:
        content = f.read()

    try:
        root = ET.fromstring(content)
    except ET.ParseError as e:
        print(f"[ERR] Parsing {svg_file}: {e}")
        continue

    logo_g = root.find(f".//{q('g')}[@id='logo']")
    if logo_g is None:
        print(f"  [SKIP] Pas de g#logo dans {svg_file}")
        continue

    # Indexer les parents
    parents = {}
    for el in root.iter():
        for child in list(el):
            parents[child] = el

    # Trouver les enfants de g#logo qui sont le t-shirt (fill noir, data-zm-nofill)
    tshirts = []
    for child in list(logo_g):
        fill = child.get("fill")
        nofill = child.get("data-zm-nofill")
        if child.tag == q("path") and fill == "black" and nofill == "1":
            tshirts.append(child)
        elif child.tag == q("rect") and fill == "black" and nofill == "1":
            tshirts.append(child)

    for t in tshirts:
        logo_g.remove(t)
        parent = parents[logo_g]
        idx = list(parent).index(logo_g)
        parent.insert(idx, t)
        print(f"  [MOVE] T-shirt sorti de g#logo et placé avant (derrière) dans {svg_file}")

    # --- Gérer aussi les éléments noirs qui sont après g#logo (frères directs) ---
    for child in list(root):
        if child is logo_g:
            continue
        fill = child.get("fill")
        nofill = child.get("data-zm-nofill")
        if child.tag in (q("rect"), q("path")) and fill == "black" and nofill == "1":
            root.remove(child)
            idx = list(root).index(logo_g)
            root.insert(idx, child)
            print(f"  [MOVE] Fond noir placé avant g#logo dans {svg_file}")

    tree = ET.ElementTree(root)
    xml_str = ET.tostring(root, encoding="unicode")
    svg_output = '<?xml version="1.0" encoding="UTF-8"?>\n' + xml_str
    with open(path, "w", encoding="utf-8") as f:
        f.write(svg_output)
    print(f"  [OK] {svg_file} sauvegardé")

print("\nTerminé.")