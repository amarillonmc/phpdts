"""Render all 50 frames from Sanbu’s approved layered SVG, including the native eye and eyelid groups."""

import json
import math
from xml.etree import ElementTree as E

import cv2
import numpy as np
import render_routes as rt
from PIL import Image

d = rt.review / "type34_5a"
master = next((d / "02_分层SVG").glob("*.svg"))
S = "{http://www.w3.org/2000/svg}"
I = "{http://www.inkscape.org/namespaces/inkscape}"
E.register_namespace("", S[1:-1])
E.register_namespace("inkscape", I[1:-1])
svg = E.parse(master).getroot()
layers = [g for g in svg if g.tag == S + "g"]
full = rt.snapshot(svg)
art = np.array(full.convert("RGB"))
h, w = art.shape[:2]
dr = json.loads((d / "分层草案.json").read_text(encoding="utf8"))


def single(g, child=None):
    for z in layers:
        if z is not g:
            z.set("display", "none")
    if child is not None:
        for z in g:
            if z is not child:
                z.set("display", "none")
    px = np.array(rt.snapshot(svg))
    for z in layers:
        z.attrib.pop("display", None)
    if child is not None:
        for z in g:
            z.attrib.pop("display", None)
    return px


data = {
    "arm_left": ([73, 202], [76, 334], [3.1, 1.2]),
    "hand_left": ([73, 202], [73, 343], [3.3, 1.1]),
    "skirt": ([118, 284], [134, 373], [5.8, 1.7]),
}
hair_delta = {
    "L1": (-2.9, 0.6),
    "L2": (-4.1, 1.1),
    "L3": (-5.1, 0.9),
    "F1": (-1.35, 0.35),
    "F2": (1.4, 0.4),
    "F3": (1.6, 0.25),
    "R1": (3.1, 0.5),
    "R2": (2.7, 0.5),
    "R3": (4.7, 0.7),
}
eye_params = [(111.6, 131.7, 143.0, 0.105), (141.4, 138.0, 147.3, 0.19)]
eye = {}
order = []
rigs = {}
motiondata = []


def transform_shape(key, layer, joint, tip, delta, index):
    p = dict(name=key, root=joint, tip=tip, offset=delta)
    rig = rt.make_motion(layer, p, np.array([1.0, 1.0]), index)
    rigs[key] = rig
    motiondata.append(p)
    order.append((key, None))


for g in layers:
    key = g.get("id")
    if key in data:
        transform_shape(key, single(g), *data[key], 2 if key == "skirt" else 1)
    elif key in ["bangs", "back_hair"]:
        for child in g:
            sp = child.get("data-spine")
            if sp:
                pts = [[float(n) for n in a.split(",")] for a in sp.split()]
                k = child.get("id").split("_")[-1]
                transform_shape(
                    g.get("id") + "_" + k,
                    single(g, child),
                    pts[0],
                    pts[-1],
                    hair_delta[k],
                    len(order),
                )
            else:
                order.append((key, rt.to_pre(single(g, child))))
    elif key == "eyes":
        for child in g:
            eye[child.get("id")] = rt.to_pre(single(g, child))
    else:
        order.append((key, rt.to_pre(single(g))))
np_eye = {id: px[121:155, 98:155].copy() for id, px in eye.items()}
ey, ex = np.mgrid[121:155, 98:155].astype("float32")
eye_boxes = [ex < 128, ex >= 128]


def blinkstate(k):
    return {
        19: 0.19,
        20: 0.54,
        21: 0.88,
        22: 1.0,
        23: 1.0,
        24: 0.70,
        25: 0.30,
        26: 0.05,
    }.get(k, 0)


def eye_shift(img, dy, dx=0):
    return cv2.remap(
        img,
        (ex - 98 - dx).astype("float32"),
        (ey - 121 - dy).astype("float32"),
        cv2.INTER_LINEAR,
        borderMode=cv2.BORDER_CONSTANT,
    )


def gaze_paint(canvas, ph, k):
    close = blinkstate(k)
    eye_layer = np.zeros_like(canvas[121:155, 98:155])
    white = np_eye["eye_whites"]
    iris = np_eye["irises_pupils"]
    shine = np_eye["eye_highlights"]
    gx = 0.65 * math.sin(ph)
    gy = 0.17 * math.sin(2 * ph)
    o = white.copy()

    def alpha(dst, fore):
        a = fore[..., 3:4] / 255
        return np.concatenate(
            [
                fore[..., :3] + dst[..., :3] * (1 - a),
                fore[..., 3:] + dst[..., 3:] * (1 - a),
            ],
            axis=2,
        )

    for arr in [eye_shift(iris, gy, gx), eye_shift(shine, gy, gx)]:
        o = alpha(o, arr)
    lt = np.zeros(ex.shape, np.float32)
    lb = lt.copy()
    ld = lt.copy()
    for mask, (cx, top, bot, slope) in zip(eye_boxes, eye_params):
        u = (ex - cx) / 8.0
        topbound = top + 0.070 * (ex - cx) + 2.4 * np.minimum(u * u, 1.40)
        botbound = bot + 0.09 * (ex - cx) - 1.9 * np.minimum(u * u, 1.44)
        mid = (
            top
            + (bot - top) * 0.67
            + slope * (ex - cx)
            + 0.70 * np.maximum(0, 1 - u * u)
        )
        lt[mask] = (mid - topbound)[mask]
        lb[mask] = (mid - botbound)[mask]
        if close > 0:
            topdraw = topbound + close * (mid - topbound)
            botdraw = botbound + close * (mid - botbound)
            cover = np.clip((ey - topdraw + 0.9), 0, 1) * np.clip(
                (botdraw - ey + 1), 0, 1
            )
            if close >= 0.999:
                cover[:] = 0
            o[mask] *= cover[mask, None]
    o = alpha(o, eye_shift(np_eye["upper_lashes"], lt * close))
    low = eye_shift(np_eye["lower_lashes"], lb * close) * (1 - close * 0.86)
    o = alpha(o, low)
    o = alpha(o, eye_shift(np_eye["eyebrows"], close * 0.2))
    canvas[121:155, 98:155] = rt.over(canvas[121:155, 98:155], o)


def raw(k):
    canvas = np.zeros((h, w, 3), np.float32)
    phase = 2 * math.pi * k / 50
    for id, plane in order:
        if plane is not None:
            canvas = rt.over(canvas, plane)
        else:
            r = rigs[id]
            u = r["u"]
            delta = r["delta"]
            i = r["i"]
            lag = 0.24 * np.sin(i * 1.61 + 0.33) * u
            mode = np.sin(phase + lag) - np.sin(lag) * np.cos(2 * phase)
            dx = delta[0] * mode * u
            dy = (
                delta[1] * mode * u
                + np.linalg.norm(delta) * 0.075 * np.sin(2 * phase) * u * u
            )
            if id in ("back_hair_L2", "bangs_R2"):
                # Daughter lock follows the travel at the fork in the parent before adding its own bend.
                parent = "back_hair_L1" if id == "back_hair_L2" else "bangs_R1"
                px = rigs[parent]
                d0 = next(z for z in motiondata if z["name"] == id)["root"]
                a0 = next(z for z in motiondata if z["name"] == parent)
                axis = np.array(a0["tip"]) - a0["root"]
                f = np.clip(
                    np.dot(np.array(d0) - a0["root"], axis) / np.dot(axis, axis), 0, 1
                )
                f = f * f * (3 - 2 * f)
                p = np.sin(phase + 0.24 * np.sin(px["i"] * 1.61 + 0.33) * f) - np.sin(
                    0.24 * np.sin(px["i"] * 1.61 + 0.33) * f
                ) * np.cos(2 * phase)
                dx = dx + px["delta"][0] * f * p
                dy = dy + px["delta"][1] * f * p
            moved = cv2.remap(
                r["layer"],
                r["x"] - dx.astype("float32"),
                r["y"] - dy.astype("float32"),
                cv2.INTER_LINEAR,
                borderMode=cv2.BORDER_CONSTANT,
            )
            at = r["rect"]
            canvas[at] = rt.over(canvas[at], moved)
    gaze_paint(canvas, phase, k)
    return canvas


neutral = raw(0)
lock = np.zeros((h, w), np.uint8)
for poly in dr["locked_art"].values():
    cv2.fillPoly(lock, [np.array(poly, dtype="int32")], 1)
# Protect all of the actual printed art, the edges of the hanging flag, and the lamp body and handle.
cv2.fillPoly(lock, [np.array(dr["parts_back_to_front"][0]["polygons"][0], np.int32)], 1)
for poly in dr["parts_back_to_front"][9]["polygons"]:
    cv2.fillPoly(lock, [np.array(poly, np.int32)], 1)
lock = lock.astype(bool)
seq = []
for k in range(50):
    rendered = np.clip(
        np.rint(art.astype("float32") + raw(k) - neutral), 0, 255
    ).astype("uint8")
    rendered[lock] = art[lock]
    seq.append(Image.fromarray(rendered))
# The neutral formula is a difference from the exact approved composite, including fine antialias edges at contacts.
assert np.max(np.abs(np.asarray(seq[0]).astype(int) - art)) == 0
assert np.allclose(raw(50), neutral, atol=0.001)
special = d / "03_动画"
special.mkdir(exist_ok=True)
(special / "动作数据.json").write_text(
    json.dumps(
        {
            "source": "../02_分层SVG/三步.svg",
            "period": 3,
            "frames": 50,
            "duration_ms": 60,
            "units": "280×680 原画像素",
            "neutral_pose_max_error": 0,
            "parts": motiondata,
            "blink_frames": {str(k): blinkstate(k) for k in range(50) if blinkstate(k)},
            "eyes": eye_params,
            "fixed": ["banner", "shoulder_badge", "lantern"],
            "gaze_amplitude": [0.65, 0.17],
        },
        ensure_ascii=False,
        indent=2,
    ),
    encoding="utf8",
)
rt.inspect(
    "type34_5a",
    seq,
    lock,
    np.asarray(Image.open(rt.srcdir / "type34_5a.jpg").convert("RGB")),
    motiondata + [dict(name="双侧眼睑与视线")],
)
proof = Image.new("RGB", (7 * 112, 64), "#f7f5f1")
for i, k in enumerate((0, 20, 21, 22, 23, 24, 26)):
    proof.paste(
        seq[k].crop((99, 124, 150, 151)).resize((106, 58), Image.Resampling.LANCZOS),
        (112 * i, 3),
    )
proof.save(special / "眼睑开合检查.png")
