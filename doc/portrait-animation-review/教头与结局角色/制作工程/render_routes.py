"""Rebuild selected ending-route portraits from their traced joints and material boundaries."""

import argparse
import gzip
import hashlib
import io
import json
import math
import os
import sys
from pathlib import Path
from tempfile import gettempdir
from xml.etree import ElementTree as ET

import cv2
import numpy as np
import resvg_py
from PIL import Image

cv2.setNumThreads(1)
root = Path(__file__).resolve().parents[4]
review = root / "doc/portrait-animation-review"
work = review / "教头与结局角色"
srcdir = root / "img/ending_routes"
cache = Path(gettempdir()) / "phpdts-routes26-cache"
cache.mkdir(exist_ok=True)
masterdir = work / "分层母版"
masterdir.mkdir(exist_ok=True)
skill_scripts = Path(
    os.environ.get(
        "SVG_LIVE2D_SCRIPTS", Path.home() / ".codex/skills/svg-live2d/scripts"
    )
)
sys.path.insert(0, str(skill_scripts))
sys.path.insert(0, str(review))
from fit_surface import nearest_colors
from surface_detail import add_reflections, silhouette
from webp_delta import write_deltas


def encode(seq, path, motion):
    write_deltas(seq, path, duration_ms=60, motion_mask=motion)


def parse():
    specs = {}
    cur = None
    for line in (work / "部件与动作.txt").read_text(encoding="utf-8-sig").splitlines():
        line = line.strip()
        if not line or line.startswith("#"):
            continue
        if line.startswith("["):
            cur = line[1:-1]
            specs[cur] = []
            continue
        name, body, polygon = [s.strip() for s in line.split("|")]
        pairs = lambda s: [[float(n) for n in a.split(",")] for a in s.split()]
        joint, tip, delta = pairs(body)
        specs[cur].append(
            dict(name=name, root=joint, tip=tip, offset=delta, outline=pairs(polygon))
        )
    locked = {}
    for line in (
        (work / "徽标固定区域.txt").read_text(encoding="utf-8-sig").splitlines()
    ):
        if not line or line.startswith("#"):
            continue
        key, *rects = line.split()
        locked[key] = [[int(n) for n in r.split(",")] for r in rects]
    return specs, locked


def snapshot(svg):
    text = ET.tostring(svg, encoding="unicode")
    return Image.open(
        io.BytesIO(resvg_py.svg_to_bytes(svg_string=text, skip_system_fonts=True))
    ).convert("RGBA")


def kernel(n):
    return cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (2 * n + 1, 2 * n + 1))


def morph(mask, r, func=cv2.dilate):
    return func(mask.astype("uint8"), kernel(r)).astype(bool)


def ordered_shapes(src, parts, locks):
    h, w, _ = src.shape
    xunit = w / 140
    yunit = h / 340
    no = np.zeros((h, w), bool)
    for x0, y0, x1, y1 in locks:
        no[
            int(y0 * yunit) : int(y1 * yunit) + 1, int(x0 * xunit) : int(x1 * xunit) + 1
        ] = 1
    masks = []
    for i, p in enumerate(parts):
        pg = np.float32(p["outline"]) * [xunit, yunit]
        brush = np.zeros((h, w), np.uint8)
        cv2.fillPoly(brush, [np.rint(pg).astype("int32")], 1)
        brush = brush.astype(bool)
        band = max(2, int(round(2.0 * xunit)))
        outer = morph(brush, band)
        inner = morph(brush, band, cv2.erode)
        if not inner.any():
            inner = morph(brush, 1, cv2.erode)
        refined = brush.copy()
        if inner.any():
            corners = np.where(outer)
            y0 = max(0, corners[0].min() - 7)
            y1 = min(h, corners[0].max() + 8)
            x0 = max(0, corners[1].min() - 7)
            x1 = min(w, corners[1].max() + 8)
            o = outer[y0:y1, x0:x1]
            b = brush[y0:y1, x0:x1]
            it = inner[y0:y1, x0:x1]
            seed = np.where(o, cv2.GC_PR_BGD, cv2.GC_BGD).astype("uint8")
            seed[b] = cv2.GC_PR_FGD
            seed[it] = cv2.GC_FGD
            cv2.setRNGSeed(143 + i)
            cv2.grabCut(
                cv2.cvtColor(src[y0:y1, x0:x1], cv2.COLOR_RGB2BGR),
                seed,
                None,
                None,
                None,
                3,
                cv2.GC_INIT_WITH_MASK,
            )
            foreground = (seed == 1) | (seed == 3)
            if 0.64 * b.sum() < foreground.sum() < 1.36 * b.sum():
                refined[y0:y1, x0:x1] = foreground
        refined &= ~no
        masks.append(refined)
    return masks, no


def named(g, id, name, **attrs):
    return ET.SubElement(g, "g", {"id": id, "inkscape:label": name, **attrs})


def texture(d, group, id, rgb, valid, step):
    if not valid.any():
        return
    yy, xx = np.where(valid)
    b = max(0, yy.min() - 1)
    t = min(valid.shape[0], yy.max() + 2)
    l = max(0, xx.min() - 1)
    r = min(valid.shape[1], xx.max() + 2)
    field = rgb[b:t, l:r].astype(np.float32)
    shape = valid[b:t, l:r]
    origin = np.array([l, b])
    ds = ET.Element("defs")
    # Closed Bézier outline in the part’s own group. Its undercolour carries through each interior join.
    contour = silhouette(shape.astype("float32"), 0.5, origin, 0.30, 0.5)
    if not contour:
        return
    col = np.median(field[shape], axis=0).astype("uint8")
    fill = "#%02x%02x%02x" % tuple(col)
    ET.SubElement(
        group,
        "path",
        {
            "d": contour,
            "fill": fill,
            "fill-rule": "evenodd",
            "data-paint-stage": "underpaint",
        },
    )
    try:
        add_reflections(group, ds, field, shape, id, origin, step)
    except ValueError:
        return
    for z in ds:
        d.append(z)


def inpaint_base(src, removed):
    protect = morph(removed, 2)
    base = cv2.inpaint(src, protect.astype("uint8") * 255, 3, cv2.INPAINT_TELEA)
    # Reinstate clean pixels exactly wherever a moving part is absent.
    base[~removed] = src[~removed]
    return base


def normalsvg(key, src, parts, locks):
    h, w, _ = src.shape
    unit = np.array([w / 140, h / 340])
    masks, frozen = ordered_shapes(src, parts, locks)
    occ = np.zeros((h, w), bool)
    visible = []
    for m in reversed(masks):
        visible += [m & ~occ]
        occ |= m
    visible.reverse()
    bg = inpaint_base(src, occ)
    s = ET.Element(
        "svg",
        {
            "xmlns": "http://www.w3.org/2000/svg",
            "xmlns:inkscape": "http://www.inkscape.org/namespaces/inkscape",
            "viewBox": f"0 0 {w} {h}",
            "width": str(w),
            "height": str(h),
        },
    )
    ET.SubElement(s, "title").text = key + " · 角色大头像"
    ET.SubElement(
        s, "desc"
    ).text = "原画轮廓与明暗归入局部活动组。景物、站姿和徽标固定。出片数据使用本组移动量与中线。"
    defs = ET.SubElement(s, "defs")
    fixed = named(
        s,
        "scenery",
        "背景、站姿与固定衣装",
        **{"data-motion": "static", "inkscape:groupmode": "layer"},
    )
    texture(defs, fixed, key + "_scene", bg, np.ones((h, w), bool), 2)
    for i, (p, full, v) in enumerate(zip(parts, masks, visible)):
        joint = np.array(p["root"]) * unit
        tip = np.array(p["tip"]) * unit
        cp = np.linspace(joint, tip, 8)
        g = named(
            s,
            "part_" + str(i),
            p["name"],
            **{
                "inkscape:groupmode": "layer",
                "data-root": ",".join(f"{v:.2f}" for v in joint),
                "data-spine": " ".join(",".join(f"{n:.2f}" for n in pt) for pt in cp),
            },
        )
        dist, near = (
            nearest_colors(v, src.astype(np.float32)) if v.any() else (None, src)
        )
        field = np.where(v[..., None], src, near)
        texture(
            defs, g, key + "_p" + str(i), field, full, 1 if full.sum() < 18000 else 2
        )
    # Separate the protected emblem artwork so its pose and RGB can be audited independently.
    badge = named(
        s,
        "emblems",
        "固定旗徽、袖章与衣饰印纹",
        **{"data-motion": "static", "inkscape:groupmode": "layer"},
    )
    texture(defs, badge, key + "_marks", src, frozen, 1)
    dest = masterdir / (key + ".svgz")
    raw = ET.tostring(s, encoding="utf-8", xml_declaration=True)
    with gzip.GzipFile(filename=str(dest), mode="wb", compresslevel=6, mtime=0) as f:
        f.write(raw)
    groupels = [el for el in s if el.tag == "g"]
    return s, groupels, frozen


def isolate(svg, layers, wanted):
    for g in layers:
        if g.get("id") not in wanted:
            g.set("display", "none")
    out = np.array(snapshot(svg))
    for g in layers:
        g.attrib.pop("display", None)
    return out


def to_pre(src):
    a = src[..., 3:4].astype("float32") / 255
    return np.concatenate([src[..., :3].astype("float32") * a, 255 * a], axis=2)


def over(dst, rgb):
    return rgb[..., :3] + dst * (1 - rgb[..., 3:4] / 255)


def make_motion(layer, p, unit, index):
    yy, xx = np.where(layer[..., 3] > 0)
    if len(xx) == 0:
        return None
    delta = np.array(p["offset"]) * unit
    margin = int(np.ceil(np.abs(delta).max() * 2)) + 3
    x0 = max(0, xx.min() - margin)
    x1 = min(layer.shape[1], xx.max() + margin + 1)
    y0 = max(0, yy.min() - margin)
    y1 = min(layer.shape[0], yy.max() + margin + 1)
    y, x = np.mgrid[y0:y1, x0:x1]
    j, t = (np.array(p[key]) * unit for key in ("root", "tip"))
    axis = t - j
    u = np.clip(((x - j[0]) * axis[0] + (y - j[1]) * axis[1]) / (axis @ axis), 0, 1)
    u = u * u * (3 - 2 * u)
    # Root remains attached. A modest curvature term adds lag at the free end rather than sliding the entire cutout.
    return {
        "rect": (slice(y0, y1), slice(x0, x1)),
        "x": (x - x0).astype("float32"),
        "y": (y - y0).astype("float32"),
        "u": u.astype("float32"),
        "delta": delta,
        "i": index,
        "layer": to_pre(layer[y0:y1, x0:x1]),
    }


def draw_pose(plane, rigs, phase):
    fr = plane.copy()
    for r in rigs:
        if r is None:
            continue
        u = r["u"]
        d = r["delta"]
        i = r["i"]
        lag = 0.30 * np.sin(i * 2.1 + 0.45) * u
        bend = np.sin(phase + lag) - np.sin(lag) * np.cos(phase * 2)
        swing = bend * u
        dx = (d[0] * swing).astype("float32")
        dy = (
            d[1] * swing + np.linalg.norm(d) * 0.095 * np.sin(phase * 2) * u * u
        ).astype("float32")
        moving = cv2.remap(
            r["layer"],
            r["x"] - dx,
            r["y"] - dy,
            cv2.INTER_LINEAR,
            borderMode=cv2.BORDER_CONSTANT,
        )
        at = r["rect"]
        fr[at] = over(fr[at], moving)
    return fr


def rgbframes(art, base, rigs, locks):
    # Composite the authoring master at rest and reuse its exact still RGB where nothing has moved.
    rest = draw_pose(base, rigs, 0)
    seq = []
    for k in range(50):
        fr = draw_pose(base, rigs, 2 * math.pi * k / 50)
        f = np.clip(np.rint(art.astype("float32") + (fr - rest)), 0, 255).astype(
            "uint8"
        )
        f[locks] = art[locks]
        seq.append(Image.fromarray(f))
    return seq


def run_norm(key, parts, locks):
    src = np.array(Image.open(srcdir / (key + ".jpg")).convert("RGB"))
    h, w = src.shape[:2]
    unit = np.array([w / 140, h / 340])
    s, groups, frozen = normalsvg(key, src, parts, locks)
    art = np.array(snapshot(s).convert("RGB"))
    bg = isolate(s, groups, ["scenery"])
    bg = to_pre(bg)[..., :3]
    rigs = []
    for i, p in enumerate(parts):
        rigs.append(make_motion(isolate(s, groups, ["part_" + str(i)]), p, unit, i))
    frames = rgbframes(art, bg, rigs, frozen)
    return frames, frozen, src, parts


def inspect(key, seq, locked, orig, parts):
    p = srcdir / (key + ".webp")
    tmp = p.with_suffix(".building.webp")
    a = np.asarray(seq[0])
    motion = np.zeros(a.shape[:2], bool)
    for f in seq[1:]:
        motion |= np.any(np.asarray(f) != a, axis=2)
    encode(seq, tmp, motion)
    decoded = []
    times = []
    with Image.open(tmp) as im:
        n = im.n_frames
        loop = im.info["loop"]
        for k in range(n):
            im.seek(k)
            decoded.append(np.array(im.convert("RGB")))
            times.append(im.info["duration"])
    assert n == 50 and loop == 0 and times == [60] * 50, (key, n, set(times), loop)
    b = decoded[0].astype("int16")
    m = np.zeros(locked.shape, bool)
    err = 0
    step = []
    for i, f in enumerate(decoded):
        d = np.abs(f.astype("int16") - b)
        m |= d.max(axis=2) > 0
        err = max(err, int(d[locked].max()) if locked.any() else 0)
        step.append(np.abs(f.astype("int16") - decoded[i - 1].astype("int16")).mean())
    assert err == 0, (key, "徽标漂移", err)
    assert 0.0001 < step[0] < max(step[1:]) * 2.2, (key, step[0], max(step[1:]))
    assert m.mean() > 0.003, (key, "活动面积过小", m.mean())
    tmp.replace(p)
    samples = [0, 12, 25, 37, 49]
    thumb = Image.new("RGB", (len(samples) * 140, 340))
    for i, k in enumerate(samples):
        thumb.paste(
            Image.fromarray(decoded[k]).resize((140, 340), Image.Resampling.LANCZOS),
            (140 * i, 0),
        )
    thumb.save(cache / (key + "_poses.jpg"), quality=94)
    peak = np.maximum.reduce(
        [np.abs(f.astype("int16") - b).max(axis=2) for f in decoded]
    )
    heat = (
        np.asarray(
            Image.fromarray(b.astype("uint8")).convert("L").convert("RGB"), float
        )
        * 0.35
        + 157
    )
    heat[peak > 4] = heat[peak > 4] * 0.25 + np.array([181, 50, 83]) * 0.75
    Image.fromarray(heat.astype("uint8")).resize(
        (140, 340), Image.Resampling.LANCZOS
    ).save(cache / (key + "_heat.jpg"), quality=92)
    # Archive self-review for this asset: already decoded animated data, static locks, cycle and source fidelity.
    record = {
        "asset": key,
        "bytes": p.stat().st_size,
        "width": a.shape[1],
        "height": a.shape[0],
        "frames": n,
        "duration_ms": sum(times),
        "loop": loop,
        "locked_pixels": int(locked.sum()),
        "lock_max_error": err,
        "motion_area_pct": round(m.mean() * 100, 2),
        "seam_mean": round(float(step[0]), 4),
        "max_ordinary_step_mean": round(float(max(step[1:])), 4),
        "source_mean_error": round(np.abs(b - orig).mean(), 3),
        "sha256": hashlib.sha256(p.read_bytes()).hexdigest(),
        "parts": [a["name"] for a in parts],
    }
    (cache / (key + ".json")).write_text(
        json.dumps(record, ensure_ascii=False), encoding="utf8"
    )
    print(
        key, record["bytes"], record["motion_area_pct"], record["seam_mean"], flush=True
    )


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("names", nargs="*")
    args = ap.parse_args()
    specs, locks = parse()
    for key in args.names or specs:
        inspect(key, *run_norm(key, specs[key], locks[key]))
