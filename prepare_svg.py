#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Prépare les 4 SVG exportés de Figma pour le système de recolorisation du motif."""
import base64, os, re, sys
import xml.etree.ElementTree as ET
from io import BytesIO
from PIL import Image

SVG_DIR = r"D:\DEV\zeroh-mova\assets\images\products"
SVG_FILES = [
    "i-feel-the-zeroh-6b08cf2519898.svg",
    "i-feel-the-zeroh-6b08cf3f876de.svg",
    "i-feel-the-zeroh-6b097ea161961.svg",
    "i-feel-the-zeroh-6b097ea187afb.svg",
]
SVG_NS = "http://www.w3.org/2000/svg"
XLINK_NS = "http://www.w3.org/1999/xlink"
ET.register_namespace("", SVG_NS)
ET.register_namespace("xlink", XLINK_NS)

def q(tag): return f"{{{SVG_NS}}}{tag}"
def xlink_href(el): return el.get(f"{{{XLINK_NS}}}href")

def decode_data_uri(data_uri):
    m = re.match(r"data:([^,;]+)(?:;base64)?,(.*)", data_uri, re.DOTALL)
    if not m: return None, None
    try: return m.group(1), base64.b64decode(m.group(2))
    except Exception: return m.group(1), None

def convert_to_webp(data, out_path, quality=80):
    img = Image.open(BytesIO(data))
    if img.mode not in ("RGBA", "RGB"): img = img.convert("RGBA")
    img.save(out_path, "WEBP", quality=quality, method=6)
    return os.path.getsize(out_path)

def process_svg(filepath):
    print(f"\n{'='*70}")
    print(f"Traitement : {os.path.basename(filepath)}")
    print(f"{'='*70}")
    base_name = os.path.splitext(os.path.basename(filepath))[0]
    with open(filepath, "r", encoding="utf-8") as f:
        content = f.read()
    size_before = len(content)

    # --- 1. Extraire et convertir les images base64 ---
    image_counter = 0
    webp_files = []
    def replace_data_uri(match):
        nonlocal image_counter
        full = match.group(0)
        mime, data = decode_data_uri(full)
        if data is None:
            return full
        image_counter += 1
        webp_name = f"{base_name}-img{image_counter}.webp"
        webp_path = os.path.join(SVG_DIR, webp_name)
        try:
            wsize = convert_to_webp(data, webp_path, quality=80)
            webp_files.append((webp_name, wsize))
            print(f"  [IMG] {webp_name} ({wsize} octets, WebP q80)")
            return webp_name
        except Exception as e:
            print(f"  [ERR] Impossible de convertir l'image : {e}")
            return full
    content = re.sub(r'data:image/[^;]+;base64,[A-Za-z0-9+/=]+', replace_data_uri, content)

    # --- 2. Parser le SVG ---
    try:
        root = ET.fromstring(content)
    except ET.ParseError as e:
        print(f"  [ERR] Erreur de parsing XML : {e}")
        return
    if root.get("viewBox") != "0 0 1080 1350":
        root.set("viewBox", "0 0 1080 1350")
        print("  [FIX] viewBox forcé à 0 0 1080 1350")

    # --- 3. Supprimer <filter>, <pattern>,  des <defs> ---
    defs = root.find(q("defs"))
    if defs is not None:
        for tag in ("filter", "pattern", "image"):
            for el in defs.findall(q(tag)):
                defs.remove(el)
                print(f"  [DEL] <defs><{tag}> supprimé")

    # --- 4. Trouver ou créer le g id="logo" ---
    logo_g = root.find(f".//{q('g')}[@id='logo']")
    svg_has_logo_id = root.get("id") == "logo"
    if logo_g is None:
        logo_g = ET.Element(q("g"))
        logo_g.set("id", "logo")
        logo_g.set("fill", "#FF6A00")
        root.insert(0, logo_g)
        print("  [CRÉATION] <g id='logo' fill='#FF6A00'> créé")
    else:
        logo_g.set("fill", "#FF6A00")
        if logo_g.get("clip-path"):
            del logo_g.attrib["clip-path"]
            print("  [FIX] clip-path retiré de g#logo")
    if svg_has_logo_id:
        del root.attrib["id"]
        print("  [FIX] id='logo' retiré de <svg>")

    # --- 5. Indexer les parents pour pouvoir retirer les éléments ---
    parents = {}
    for el in root.iter():
        for child in list(el):
            parents[child] = el

    # --- 6. Nettoyer l'intérieur de g#logo (rects fond/pattern, t-shirt, groupes filtrés) ---
    if logo_g is not None:
        for child in list(logo_g):
            tag = child.tag
            fill = child.get("fill")
            if tag == q("rect"):
                if fill == "#FFFEFD":
                    logo_g.remove(child)
                    print("  [DEL] rect fond blanc retiré de g#logo")
                elif fill and fill.startswith("url("):
                    logo_g.remove(child)
                    print("  [DEL] rect pattern retiré de g#logo")
                elif fill == "black" and child.get("data-zm-nofill") == "1":
                    logo_g.remove(child)
                    root.append(child)
                    print("  [MOVE] T-shirt sorti de g#logo")
            elif tag == q("g") and child.get("filter"):
                logo_g.remove(child)
                print("  [DEL] groupe avec filtre retiré de g#logo")

    # --- 7. Recueillir TOUS les paths du logo (#FF6A00) partout dans le svg ---
    logo_paths = []
    tshirt_paths = []
    to_remove = []
    for el in root.iter():
        if el is root:
            continue
        if el.tag in (q("defs"), q("style")):
            continue
        in_logo = False
        for desc in logo_g.iter():
            if el is desc:
                in_logo = True
                break
        tag = el.tag
        fill = el.get("fill")
        if in_logo:
            if tag == q("path") and fill == "#FF6A00":
                del el.attrib["fill"]
                logo_paths.append(el)
            continue
        if tag == q("path"):
            if fill == "#FF6A00":
                logo_paths.append(el)
            elif fill == "black":
                tshirt_paths.append(el)
        elif tag == q("rect"):
            if fill == "#FFFEFD":
                to_remove.append(el)
            elif fill == "black" and el.get("data-zm-nofill") == "1":
                tshirt_paths.append(el)
            elif fill and fill.startswith("url("):
                to_remove.append(el)
            else:
                to_remove.append(el)
        elif tag == q("g"):
            if el.get("filter"):
                to_remove.append(el)
            else:
                to_remove.append(el)

    # Retirer les éléments non-logo (hors g#logo)
    for el in to_remove:
        parent = parents.get(el)
        if parent is not None:
            parent.remove(el)
            print(f"  [DEL] <{el.tag.split('}')[-1]} fill={el.get('fill')}> retiré")

    # --- 8. Déplacer les paths du logo (hors g#logo) dans g id="logo" ---
    for path_el in logo_paths:
        parent = parents.get(path_el)
        if parent is not None:
            parent.remove(path_el)
        if path_el.get("fill") == "#FF6A00":
            del path_el.attrib["fill"]
        logo_g.append(path_el)
    print(f"  [LOGO] {len(logo_paths)} path(s) du logo dans <g id='logo'>")

    # --- 8. S'assurer que le t-shirt reste dans le svg, hors de g logo ---
    for tshirt in tshirt_paths:
        if tshirt in list(logo_g):
            logo_g.remove(tshirt)
            root.append(tshirt)
            print("  [MOVE] T-shirt sorti de <g id='logo'>")

    # --- 9. Supprimer les références clip-path restantes ---
    for el in root.iter():
        if el.get("clip-path"):
            del el.attrib["clip-path"]

    # --- 10. Nettoyer les defs vides ---
    if defs is not None and len(defs) == 0:
        root.remove(defs)
        print("  [DEL] <defs> vide supprimé")

    # --- 11. Sauvegarder ---
    tree = ET.ElementTree(root)
    xml_str = ET.tostring(root, encoding="unicode")
    svg_output = '<?xml version="1.0" encoding="UTF-8"?>\n' + xml_str
    with open(filepath, "w", encoding="utf-8") as f:
        f.write(svg_output)
    size_after = len(svg_output)
    print(f"  [TAILLE] Avant : {size_before} | Après : {size_after} octets")
    print(f"  [WEB] {len(webp_files)} fichier(s) WebP généré(s)")
    return {
        "file": os.path.basename(filepath),
        "size_before": size_before,
        "size_after": size_after,
        "webp": webp_files,
        "logo_paths": len(logo_paths),
    }

if __name__ == "__main__":
    results = []
    for svg_file in SVG_FILES:
        path = os.path.join(SVG_DIR, svg_file)
        if not os.path.exists(path):
            print(f"[ERR] Fichier introuvable : {path}")
            continue
        r = process_svg(path)
        if r:
            results.append(r)
    print(f"\n{'='*70}")
    print("RÉCAPITULATIF FINAL")
    print(f"{'='*70}")
    for r in results:
        print(f"\n{r['file']}")
        print(f"  Taille : {r['size_before']} → {r['size_after']} octets")
        print(f"  Paths logo : {r['logo_paths']}")
        for wname, wsize in r["webp"]:
            print(f"  WebP : {wname} ({wsize} octets)")