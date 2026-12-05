"""Build FCG's 30-frame card illustrations. Python, Pillow, NumPy and OpenCV; offline only.

Example: python tools/fcg-animation/render.py 5 54 --qa path/to/review
Without card numbers, render all bindings. Each binding uses percentage coordinates.
"""
import argparse
import base64
import html
import io
import json
import math
import struct
from concurrent.futures import ProcessPoolExecutor
from pathlib import Path

import cv2
import numpy as np
from PIL import Image


HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
CARDS = ROOT / 'img/fcg/cards'
REVIEW = ROOT / 'doc/fcg/animation-review'
FRAMES = 30
MS = 70


def polygon(points, size):
    mask = np.zeros((size, size), 'uint8')
    coords = np.rint(np.asarray(points) * (size - 1) / 100).astype('int32')
    cv2.fillPoly(mask, [coords], 255)
    return mask


def contours(mask):
    # Draw the mask at pixel boundaries. cv2's centre-of-pixel contours leave a
    # half-pixel of the hidden plate visible where a diagonal crosses the outline.
    runs = {}
    subpaths = []
    for y, row in enumerate(np.asarray(mask, dtype=bool)):
        edges = np.flatnonzero(np.diff(np.r_[False, row, False]))
        spans = set(zip(edges[::2], edges[1::2]))
        for a, b in list(runs):
            if (a, b) not in spans:
                top = runs.pop((a, b))
                subpaths.append(f'M{a} {top}h{b-a}v{y-top}h{a-b}Z')
        for span in spans:
            runs.setdefault(span, y)
    for (a, b), top in runs.items():
        subpaths.append(f'M{a} {top}h{b-a}v{len(mask)-top}h{a-b}Z')
    return ''.join(subpaths)


def painted_matte(rgb, drawn):
    # Snap the art director's polygon to the original ink and colour edges.
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (11, 11))
    outer = cv2.dilate(drawn, kernel)
    inner = cv2.erode(drawn, kernel)
    if not inner.any() or not (outer == 0).any():
        return drawn
    seeds = np.where(drawn != 0, cv2.GC_PR_FGD, cv2.GC_PR_BGD).astype('uint8')
    seeds[outer == 0] = cv2.GC_BGD
    seeds[inner != 0] = cv2.GC_FGD
    cv2.grabCut(rgb, seeds, None, np.zeros((1, 65)), np.zeros((1, 65)), 2, cv2.GC_INIT_WITH_MASK)
    return np.uint8((seeds == cv2.GC_PR_FGD) | (seeds == cv2.GC_FGD)) * 255


class Part:
    def __init__(self, original, cfg, locked, order):
        size = original.shape[0]
        self.name = cfg['part']
        self.kind = cfg['kind']
        self.travel = np.array(cfg['travel'], dtype='float32') * (size - 1) / 100
        root, tip = (np.asarray(cfg[k], dtype='float32') * (size - 1) / 100 for k in ('root', 'tip'))
        supplied = cfg.get('mask')
        if supplied:
            bitmap = np.array(Image.open(REVIEW / supplied[0]).convert('L'))
            drawn = np.uint8(np.isin(bitmap, supplied[1])) * 255
        else:
            drawn = polygon(cfg['poly'], size)
        drawn[locked] = 0
        if not drawn.any():
            raise ValueError(f'Empty part {self.name}')
        x, y, w, h = cv2.boundingRect(drawn)
        margin = math.ceil(np.linalg.norm(self.travel) * 1.7) + 12
        x0, y0 = max(0, x - margin), max(0, y - margin)
        x1, y1 = min(size, x + w + margin), min(size, y + h + margin)
        self.region = np.s_[y0:y1, x0:x1]
        self.origin = (x0, y0)
        self.rgb = original[self.region].copy()
        mask = drawn[self.region]
        self.fluid = self.kind in ('flow', 'orbit')
        self.hologram = cfg.get('hologram', False)
        if self.hologram:
            # Include the light around the fingers as part of the projection.
            mask = cv2.dilate(mask, cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (13, 13)))
        if not self.fluid and not supplied:
            mask = painted_matte(self.rgb, mask)
        painted = mask.copy()
        mask[locked[self.region]] = 0
        self.mask = mask
        self.root = root - (x0, y0)
        self.y, self.x = np.indices(mask.shape, dtype='float32')
        self.rx, self.ry = self.x - self.root[0], self.y - self.root[1]
        axis = tip - root
        self.length = max(1., np.linalg.norm(axis))
        self.axis = axis / self.length
        self.along = np.clip((self.rx * self.axis[0] + self.ry * self.axis[1]) / self.length, 0, 1)
        self.along = self.along ** 2 * (3 - 2 * self.along)
        self.phase = cfg.get('phase', .11 + .23 * (order % 3))
        self.clean = None
        if self.fluid:
            # Fade the displacement into the surrounding still painting at the edge of the region.
            depth = cv2.distanceTransform(mask, cv2.DIST_L2, 3)
            self.alpha = np.clip(depth / 5.5, 0, 1).astype('float32')
            if cfg.get('plate'):
                plate = np.asarray(Image.open(REVIEW / cfg['plate']).convert('RGB').resize((size, size)))
                self.flow_surface = np.where((mask != 0)[:, :, None], self.rgb, plate[self.region])
            else:
                # Extend a curved stream with its own colours. A foreground face, wall
                # or printed glyph immediately outside the stream must not flow into it.
                _, nearest = cv2.distanceTransformWithLabels(np.uint8(mask == 0), cv2.DIST_L2, 5,
                                                             labelType=cv2.DIST_LABEL_PIXEL)
                py, px = np.where(mask != 0)
                labels = nearest[py, px]
                nearest_x = np.zeros(nearest.max() + 1, 'int32')
                nearest_y = np.zeros_like(nearest_x)
                nearest_x[labels], nearest_y[labels] = px, py
                tx, ty = nearest_x[nearest], nearest_y[nearest]
                rx = np.clip(2*tx - self.x.astype('int32'), 0, mask.shape[1] - 1)
                ry = np.clip(2*ty - self.y.astype('int32'), 0, mask.shape[0] - 1)
                inside = mask[ry, rx] != 0
                self.flow_surface = self.rgb[np.where(inside, ry, ty), np.where(inside, rx, tx)]
        else:
            self.alpha = cv2.GaussianBlur(mask.astype('float32') / 255, (3, 3), .58)
            self.clean = cv2.inpaint(self.rgb, cv2.dilate(mask, np.ones((3, 3), 'uint8')), 4, cv2.INPAINT_TELEA)
            if cfg.get('plate'):
                plate = np.array(Image.open(REVIEW / cfg['plate']).convert('RGB').resize((size, size)))[self.region]
                self.clean[mask != 0] = plate[mask != 0]
                if self.hologram:
                    # Carry only the projected light and colour. Moving an opaque
                    # forest-coloured cutout would leave dark blocks between the fingers.
                    soft = cv2.GaussianBlur(mask.astype('float32') / 255, (11, 11), 2)
                    soft[locked[self.region]] = 0
                    rgb = self.rgb.astype('float32')
                    back = plate.astype('float32')
                    difference = rgb - back
                    # Light fingers are nearly opaque, while the fringes and ghostly
                    # cuff transmit the forest. Estimate coverage from both images.
                    minimum = np.where(difference >= 0, difference / np.maximum(1, 255-back),
                                       -difference / np.maximum(1, back)).max(axis=2)
                    interior = cv2.erode(painted, np.ones((5, 5), 'uint8')).astype('float32') / 255
                    coverage = np.maximum(minimum, .94*interior) * soft
                    self.alpha = np.asarray(coverage.clip(0, 1), dtype='float32')
                    self.plate_delta = (back - rgb) * soft[:, :, None]
                    self.projection = rgb - (rgb + self.plate_delta) * (1 - self.alpha[:, :, None])
            self.paint = self.rgb.astype('float32') * self.alpha[:, :, None]
        self.alpha[locked[self.region]] = 0

    def sample(self, src, mx, my):
        return cv2.remap(src, mx.astype('float32'), my.astype('float32'), cv2.INTER_LINEAR,
                         borderMode=cv2.BORDER_REFLECT_101)

    def fluid_frame(self, t):
        dx, dy = self.travel
        # Crossfade two adjoining phases of forward advection. Water and sparks
        # keep travelling in one direction at the wrap, instead of flowing backwards.
        def advect(offset):
            if self.kind == 'orbit':
                normal = np.array([-self.axis[1], self.axis[0]])
                sign = 1 if np.dot(self.travel, normal) >= 0 else -1
                angle = offset * sign * min(.92, np.linalg.norm(self.travel) * 2.1 / self.length)
                co, si = math.cos(angle), math.sin(angle)
                mx = self.root[0] + co * self.rx + si * self.ry
                my = self.root[1] - si * self.rx + co * self.ry
            else:
                mx = self.x - offset * 2.1 * dx
                my = self.y - offset * 2.1 * dy
            return self.sample(self.flow_surface, mx, my).astype('float32')
        blend = t * t * (3 - 2 * t)
        return advect(t) * (1 - blend) + advect(t - 1) * blend

    def composite(self, canvas, t):
        region = canvas[self.region]
        if self.fluid:
            alpha = self.alpha[:, :, None]
            result = region * (1 - alpha) + self.fluid_frame(t) * alpha
            region[:] = np.uint8(np.rint(result).clip(0, 255))
            return
        theta = 2 * math.pi * t
        wave = math.sin(theta + self.phase) - math.sin(self.phase)
        dx, dy = self.travel
        if self.kind == 'float':
            mx, my = self.x - dx * wave, self.y - dy * wave
        elif self.kind == 'swing':
            # Invert a rotation around the chosen wrist, hinge or stem. The component
            # of travel parallel to the rest axis remains a small articulated bend.
            normal = np.array([-self.axis[1], self.axis[0]])
            angle = np.clip(np.dot(self.travel, normal) / self.length, -.65, .65) * wave
            if self.hologram:
                angle = angle * np.minimum(1, self.along*3.8)
            co, si = np.cos(angle), np.sin(angle)
            axial = np.clip(np.dot(self.travel, self.axis), -.14*self.length, .14*self.length) * self.along * wave
            mx = self.root[0] + co*self.rx + si*self.ry - axial*self.axis[0]
            my = self.root[1] - si*self.rx + co*self.ry - axial*self.axis[1]
        else:
            lag = self.phase - .28 * self.along
            motion = (np.sin(theta + lag) - np.sin(lag)) * self.along
            if self.kind == 'strike':
                motion *= .8 + .25 * math.cos(theta)
            mx, my = self.x - dx * motion, self.y - dy * motion
        if self.hologram:
            projected = self.sample(self.projection, mx, my)
            opacity = self.sample(self.alpha, mx, my)[:, :, None]
            merged = projected + (region.astype('float32') + self.plate_delta) * (1 - opacity)
            region[:] = np.uint8(np.rint(merged).clip(0, 255))
            return
        alpha = self.alpha[:, :, None]
        moved = self.sample(self.alpha, mx, my)[:, :, None]
        under = region * (1 - alpha) + self.clean * alpha
        result = self.sample(self.paint, mx, my) + under * (1 - moved)
        # Reconstruct the original antialiased outline at the hinge and at zero travel.
        dist = ((mx - self.x)**2 + (my - self.y)**2)[:, :, None]
        result += (self.rgb - self.clean.astype('float32')) * alpha * (1 - alpha) * np.exp(-.7 * dist)
        region[:] = np.uint8(np.rint(result).clip(0, 255))


def chunk(tag, data):
    return tag + struct.pack('<I', len(data)) + data + (b'\0' if len(data) & 1 else b'')


def u24(number):
    return int(number).to_bytes(3, 'little')


def webp_surface(image, lossless):
    data = io.BytesIO()
    image.save(data, 'WEBP', lossless=lossless, quality=83, method=3, exact=True)
    source = data.getvalue()
    chunks = []
    offset = 12
    while offset < len(source):
        n = struct.unpack_from('<I', source, offset + 4)[0]
        end = offset + 8 + n + (n & 1)
        if source[offset:offset+4] in (b'ALPH', b'VP8 ', b'VP8L'):
            chunks.append(source[offset:end])
        offset = end
    return b''.join(chunks)


def add_frame(stream, frame, previous, alpha):
    h, w = frame.shape[:2]
    x, y, x1, y1 = 0, 0, w, h
    if previous is None:
        full = Image.fromarray(frame)
        if alpha is not None:
            full.putalpha(Image.fromarray(alpha))
        surface, flags = webp_surface(full, True), 2
    else:
        changed = np.any(frame != previous, axis=2)
        if not changed.any():
            surface = webp_surface(Image.new('RGBA', (1, 1)), True)
            header = b''.join(u24(v) for v in (0, 0, 0, 0, MS)) + bytes([0])
            stream.append(chunk(b'ANMF', header + surface))
            return
        ys, xs = np.where(changed)
        x, y = int(xs.min()) & ~1, int(ys.min()) & ~1
        x1, y1 = int(xs.max()) + 1, int(ys.max()) + 1
        rgb = frame[y:y1, x:x1]
        extent = changed[y:y1, x:x1]
        overlay = np.zeros((*rgb.shape[:2], 4), 'uint8')
        overlay[extent, :3] = rgb[extent]
        overlay[extent, 3] = 255
        surface, flags = webp_surface(Image.fromarray(overlay), False), 0
    header = b''.join(u24(v) for v in (x//2, y//2, x1-x-1, y1-y-1, MS)) + bytes([flags])
    stream.append(chunk(b'ANMF', header + surface))


def write_master(path, source_name, original, parts, locked, alpha):
    size = original.shape[0]
    # Full-resolution paint is linked from its original card. Each movable outline,
    # fixed area and hidden repair is independently selectable in a vector editor.
    defs = [f'<pattern id="original" width="{size}" height="{size}" patternUnits="userSpaceOnUse">'
            f'<image href="../../../../img/fcg/cards/{source_name}" width="{size}" height="{size}"/></pattern>']
    groups = [f'<rect id="original-paint" width="{size}" height="{size}" fill="url(#original)"/>']
    for i, part in enumerate(parts):
        x, y = part.origin
        full = np.zeros((size, size), 'uint8')
        full[part.region] = part.mask
        path_data = contours(full)
        tag = html.escape(part.name)
        if part.clean is not None:
            output = io.BytesIO()
            Image.fromarray(part.clean).save(output, 'WEBP', quality=82)
            data = base64.b64encode(output.getvalue()).decode('ascii')
            h, w = part.mask.shape
            defs.append(f'<clipPath id="cut-{i}"><path fill-rule="evenodd" clip-rule="evenodd" d="{path_data}"/></clipPath>')
            groups.append(f'<image id="under-{i}" x="{x}" y="{y}" width="{w}" height="{h}" '
                          f'clip-path="url(#cut-{i})" href="data:image/webp;base64,{data}"/>')
        groups.append(f'<g id="part-{i}"><title>{tag}</title><path fill-rule="evenodd" fill="url(#original)" d="{path_data}"/></g>')
    fixed_paint = locked if alpha is None else locked & (alpha == 255)
    groups.append(f'<path id="fixed" fill-rule="evenodd" fill="url(#original)" d="{contours(fixed_paint)}"/>')
    path.write_text(f'<svg xmlns="http://www.w3.org/2000/svg" width="{size}" height="{size}" '
                    f'viewBox="0 0 {size} {size}" shape-rendering="crispEdges">'
                    + '<defs>' + ''.join(defs) + '</defs>' + ''.join(groups) + '</svg>', encoding='utf8')


def render_card(job):
    cfg, qa_directory, masters_only = job
    cv2.setNumThreads(1)
    cv2.setRNGSeed(cfg['id'] + 123)
    key = f'{cfg["id"]:03d}'
    src = CARDS / (key + '.png')
    target = src.with_suffix('.webp')
    with Image.open(src) as image:
        original = np.array(image.convert('RGB'))
        alpha = np.array(image.getchannel('A')) if 'A' in image.getbands() else None
    size = original.shape[0]
    locked = np.zeros((size, size), bool)
    for points in cfg.get('locks', []):
        locked |= polygon(points, size) != 0
    if cfg.get('lock_mask'):
        locked |= np.array(Image.open(REVIEW / cfg['lock_mask']).convert('L')) != 0
    if alpha is not None:
        locked |= alpha < 255
    parts = [Part(original, p, locked, i) for i, p in enumerate(cfg['moves'])]
    qa = Path(qa_directory)
    qa.mkdir(exist_ok=True, parents=True)
    master = REVIEW / 'masters'
    master.mkdir(exist_ok=True, parents=True)
    write_master(master / (key + '.svg'), src.name, original, parts, locked, alpha)
    if masters_only:
        return key
    stream = [chunk(b'VP8X', b'\x12\0\0\0' + u24(size-1) + u24(size-1)), chunk(b'ANIM', bytes(6))]
    previous = None
    proof = Image.new('RGB', (5*156, 156))
    motion = np.zeros((size, size), bool)
    for i in range(FRAMES):
        frame = original.copy()
        if i:
            for part in parts:
                part.composite(frame, i / FRAMES)
            frame[locked] = original[locked]
        motion |= np.any(frame != original, axis=2)
        add_frame(stream, frame, previous, alpha)
        if i in (0, 8, 15, 23):
            which = (0, 8, 15, 23).index(i)
            proof.paste(Image.fromarray(frame).resize((156, 156), Image.Resampling.LANCZOS), (which*156, 0))
        previous = frame
    marked = original.copy()
    marked[motion] = marked[motion] * .38 + np.array([45, 220, 210]) * .62
    proof.paste(Image.fromarray(marked).resize((156, 156)), (4*156, 0))
    proof.save(qa / (key + '.jpg'), quality=86)
    body = b'WEBP' + b''.join(stream)
    staging = target.with_suffix('.webp.part')
    staging.write_bytes(b'RIFF' + struct.pack('<I', len(body)) + body)
    with Image.open(staging) as result:
        assert result.n_frames == FRAMES and result.info['loop'] == 0 and result.size == (size, size)
        samples = set()
        for i in range(FRAMES):
            result.seek(i)
            frame = np.asarray(result.convert('RGBA'))
            assert result.info['duration'] == MS
            assert np.array_equal(frame[~motion, :3], original[~motion])
            if alpha is not None:
                assert np.array_equal(frame[:, :, 3], alpha)
            if i == 0:
                assert np.array_equal(frame[:, :, :3], original)
            samples.add(hash(frame.tobytes()))
        if len(samples) < 25:
            raise ValueError(f'{key} has only {len(samples)} distinct frames')
    staging.replace(target)
    summary = dict(id=cfg['id'], bytes=target.stat().st_size, motion_percent=round(100*motion.mean(), 2), distinct=len(samples))
    (qa / (key + '.json')).write_text(json.dumps(summary), encoding='utf8')
    return summary


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('ids', type=int, nargs='*')
    parser.add_argument('--qa', required=True, help='Working directory for four phases, motion inspection and per-card results')
    parser.add_argument('--workers', type=int, default=4)
    parser.add_argument('--missing', action='store_true', help='Render only cards without a WebP')
    parser.add_argument('--masters-only', action='store_true', help='Rebuild the editable SVGs without exporting the WebPs')
    args = parser.parse_args()
    specs = []
    for path in sorted(HERE.glob('*.json')):
        specs.extend(json.loads(path.read_text(encoding='utf-8-sig')))
    if len(set(c['id'] for c in specs)) != len(specs):
        parser.error('Duplicate card id')
    jobs = [(c, args.qa, args.masters_only) for c in specs if (not args.ids or c['id'] in args.ids) and
            (not args.missing or not (CARDS / ('%03d.webp' % c['id'])).exists())]
    with ProcessPoolExecutor(max_workers=max(1, args.workers)) as pool:
        for summary in pool.map(render_card, jobs):
            print(summary, flush=True)
