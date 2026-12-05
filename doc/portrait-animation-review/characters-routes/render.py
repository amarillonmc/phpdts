"""Offline renderer for the 25 portraits in motion.json. Run from the repository root."""
import argparse
import json
import math
import sys
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile
from xml.sax.saxutils import escape

import cv2
import numpy as np
from PIL import Image, ImageSequence

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[2]
sys.path.insert(0, str(HERE.parent))
from webp_delta import write_deltas


def original_path(name):
    if name.startswith('type'):
        return ROOT / 'img/ending_routes' / (name + '.jpg')
    if name.startswith('raid_'):
        return ROOT / 'gamedata/ruleset/RAIDCAGEDBIRD/img' / (name[5:] + '.png')
    folder = 'quest_npc' if name.startswith('quest') else 'avatar_kh'
    return ROOT / 'img' / folder / (name + '.jpg')


def prepare_piece(source, spec, scale, locked, name):
    h, w = source.shape[:2]
    outline = np.int32(np.rint(np.array(spec['outline']) * scale))
    drawn = np.zeros((h, w), np.uint8)
    cv2.fillPoly(drawn, [outline], 255)
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (9, 9))
    outer = cv2.dilate(drawn, kernel)
    inner = cv2.erode(drawn, kernel)
    labels = np.where(drawn != 0, cv2.GC_PR_FGD, cv2.GC_PR_BGD).astype('uint8')
    labels[outer == 0] = cv2.GC_BGD
    labels[inner != 0] = cv2.GC_FGD
    cv2.grabCut(source, labels, None, np.zeros((1, 65)), np.zeros((1, 65)), 3, cv2.GC_INIT_WITH_MASK)
    matte = np.uint8((labels == cv2.GC_FGD) | (labels == cv2.GC_PR_FGD)) * 255
    r,g,b = source.astype('float32').transpose(2,0,1)
    select = None
    if name=='type39_4a' and spec['name']=='侧后银发':
        select=(r>100)&(r>b-17)&((r+g+b)>278)
    elif name=='quest4_phantom_a':
        select=(b>r*.98)&((b-r>9)|(r>135))
    elif name=='quest6_hide_a' and spec['name']=='绿发右侧翘梢':
        select=(g>r*.97)&(g>b*1.02)&(g>63)
    elif name=='quest7_idol_a':
        select=(r>g*1.15+4)&(r>b*1.04)&(r>49)
    if select is not None:
        # Keep the openings between wispy hair strands clear. The one-pixel fringe
        # retains the original antialiasing where the bright edge meets the background.
        matte &= cv2.dilate(np.uint8(select)*255,np.ones((3,3),np.uint8))
    matte[locked] = 0
    if not matte.any():
        raise ValueError('Empty piece: ' + spec['name'])
    # Only a few edge pixels are exposed by the motion. Pull the surrounding colour
    # into the hidden surface, leaving skin, embroidery and edge ink on the owner.
    x, y, bw, bh = cv2.boundingRect(matte)
    pad = int(np.ceil(np.linalg.norm(spec['amplitude']) * scale)) + 7
    x0, y0 = max(0, x-pad), max(0, y-pad)
    x1, y1 = min(w, x+bw+pad), min(h, y+bh+pad)
    yy, xx = np.mgrid[y0:y1, x0:x1].astype('float32')
    crop = source[y0:y1, x0:x1].copy()
    cut = matte[y0:y1, x0:x1]
    alpha = cv2.GaussianBlur(cut.astype('float32') / 255, (3, 3), .58)
    base = cv2.inpaint(crop, cv2.dilate(cut, np.ones((3, 3), np.uint8)), 3, cv2.INPAINT_TELEA)
    patches = {('type39_4a', '侧后银发'): (110, 76, 350, 306),
               ('quest4_phantom_a', '裙外层左下摆'): (900, 260, 1046, 384),
               ('annabelle_a', '画面右侧鬓发'): (2065, 178, 2160, 311)}
    patch_box = patches.get((name, spec['name']))
    if patch_box:
        with Image.open(HERE/'patch-reference.jpg') as reference:
            patch = np.asarray(reference.crop(patch_box).resize((x1-x0,y1-y0)),dtype='float32')
        detail = patch - cv2.GaussianBlur(patch,(0,0),3)
        weight = (cut.astype('float32') / 255 * .32)[:,:,None]
        if name=='quest4_phantom_a':
            weight *= (base.mean(axis=2,keepdims=True)>75)
        base = np.uint8(np.clip(base+detail*weight,0,255))
    root, tip = (np.array(spec[k], dtype='float32') * scale for k in ('root', 'tip'))
    axis = tip - root
    along = np.clip(((xx-root[0])*axis[0] + (yy-root[1])*axis[1]) / max(1., axis @ axis), 0, 1)
    along = along * along * (3 - 2 * along)
    return dict(spec=spec, location=(slice(y0,y1), slice(x0,x1)), crop=crop, base=base,
                alpha=alpha, along=along, xx=xx-x0, yy=yy-y0, matte=matte)


def bend(canvas, piece, theta, scale):
    p = piece
    u = p['along']
    phase = p['spec']['phase'] - .27*u
    wave = np.sin(theta+phase) - np.sin(phase)
    wave += .13*(np.sin(2*theta+phase+.3) - np.sin(phase+.3))
    dx, dy = p['spec']['amplitude']
    mx = p['xx'] - scale * dx * u * wave
    my = p['yy'] - scale * dy * u * wave
    def sample(tile):
        return cv2.remap(tile, mx, my, cv2.INTER_LINEAR, borderMode=cv2.BORDER_REPLICATE)
    a = p['alpha']
    shifted = sample(a)
    # Premultiplied interpolation prevents a dark background from following pale hair ends.
    paint = sample(p['crop'].astype('float32') * a[:,:,None])
    underneath = canvas[p['location']].astype('float32')
    old = a[:,:,None]
    underneath = underneath*(1-old) + p['base']*old
    merged = paint + underneath*(1-shifted[:,:,None])
    # At zero travel the two antialiased edges must reconstruct the rest pose
    # exactly. Fade the subpixel correction out as the two edges separate.
    travel_sq=(mx-p['xx'])**2+(my-p['yy'])**2
    merged += ((p['crop'].astype('float32')-p['base'])*old*(1-old)*
               np.exp(-travel_sq*.7)[:,:,None])
    changed = (u > 0) & ((a > 0) | (shifted > 0))
    original = canvas[p['location']]
    original[changed] = np.uint8(np.clip(np.rint(merged[changed]),0,255))


def blink(canvas, original, eye, amount, scale):
    if amount <= 0:
        return
    xa, ya, xb, yb, above, below = np.array(eye) * scale
    x0, x1 = max(0, math.floor(xa)-1), min(original.shape[1], math.ceil(xb)+2)
    y0, y1 = max(0, math.floor(min(ya,yb)-above)-3), min(original.shape[0], math.ceil(max(ya,yb)+below)+4)
    yy, xx = np.mgrid[y0:y1,x0:x1].astype('float32')
    u = np.clip((xx-xa)/(xb-xa),0,1)
    curve = np.sin(np.pi*u).clip(0,1)**.64
    centre = ya + (yb-ya)*u
    top, bottom = centre-above*curve, centre+below*curve
    mx = xx
    def sample(vertical):
        return cv2.remap(original, mx, vertical.astype('float32'), cv2.INTER_LINEAR,
                         borderMode=cv2.BORDER_REPLICATE).astype('float32')
    offsets=np.arange(-max(1,round(scale)),max(1,round(1.6*scale))+1)
    strokes=np.stack([sample(top+d) for d in offsets])
    darkest=np.argmin(strokes.mean(axis=3),axis=0)
    actual=top+offsets[darkest]*curve
    lash_color=np.take_along_axis(strokes,darkest[None,:,:,None],axis=0)[0]
    shut = centre + .43*below*curve
    newtop = actual + (shut-actual)*amount
    newbottom = bottom + (shut-bottom)*amount
    inside = (xx>=xa) & (xx<=xb) & (yy>=actual-1.3*scale) & (yy<=bottom+1)
    t = (yy-newtop) / np.maximum(.1,newbottom-newtop)
    result = sample(actual + t.clip(0,1)*(bottom-actual))
    above_skin = sample(actual-2.1*scale)
    below_skin = sample(bottom+2.1*scale)
    # The upper lid takes the local cheek hue. Mixing the upper sample lightly keeps
    # the shadow of the fringe without dragging a dark strand down across the iris.
    skin = .20*above_skin + .80*below_skin
    result = np.where((yy<newtop)[:,:,None],skin,result)
    result = np.where((yy>newbottom)[:,:,None],below_skin,result)
    lash = np.clip(1-np.abs(yy-newtop)/(1+.26*scale),0,1)*curve
    result = result*(1-lash[:,:,None]) + lash_color*lash[:,:,None]
    edge = np.clip(np.minimum(yy-actual+1.2*scale,bottom-yy+1.1),0,1)*np.minimum(1,amount*5)
    patch = canvas[y0:y1,x0:x1]
    new = patch*(1-edge[:,:,None]) + result*edge[:,:,None]
    patch[inside] = np.uint8(np.clip(np.rint(new[inside]),0,255))


def svg_color_paths(rgb, mask, colors):
    """Preserve the painting in closed, editable colour regions on its own layer."""
    ys, xs = np.where(mask)
    if not len(ys):
        return ''
    y0, y1 = ys.min(), ys.max() + 1
    x0, x1 = xs.min(), xs.max() + 1
    crop = rgb[y0:y1, x0:x1]
    selected = mask[y0:y1, x0:x1]
    samples = Image.fromarray(crop[selected].reshape(-1, 1, 3))
    palette = samples.quantize(colors=colors, dither=Image.Dither.NONE)
    indices = np.array(Image.fromarray(crop).quantize(palette=palette, dither=Image.Dither.NONE), dtype='int16')
    indices[~selected] = -1
    palette_rgb = np.array(palette.getpalette()).reshape(-1, 3)
    paths = {}
    for y, row in enumerate(indices):
        edges = np.r_[0, np.where(np.diff(row))[0] + 1, len(row)]
        for a, b in zip(edges, edges[1:]):
            color = int(row[a])
            if color >= 0:
                paths.setdefault(color, []).append(f'M{a+x0} {y+y0}h{b-a}v1h{a-b}z')
    return ''.join('<path fill="#%02x%02x%02x" d="%s"/>' % (*palette_rgb[k], ''.join(v))
                   for k, v in paths.items())


def write_vector_master(artifacts, name, original, pieces, locked, eyes, scale, source_alpha):
    height, width = original.shape[:2]
    base = original.copy()
    layers = []
    def layer(group_id, title, pixels, selected, colors):
        paths = svg_color_paths(pixels, selected, colors)
        if paths:
            layers.append(f'<g id="{group_id}"><title>{escape(title)}</title>{paths}</g>')

    for idx, piece in enumerate(pieces, 1):
        region = piece['location']
        mask = piece['matte'] != 0
        base[region][mask[region]] = piece['base'][mask[region]]
        layer(f'part-{idx}', piece['spec']['name'], original, mask, 180)

    # The same original eye contours drive blink(). Keep the visible eyelid and
    # eye interior editable above the hair, even when their canvas areas overlap.
    yy, xx = np.mgrid[:height, :width]
    eye_area = np.zeros_like(locked)
    for idx, coordinates in enumerate(eyes, 1):
        xa, ya, xb, yb, above, below = np.array(coordinates) * scale
        u = np.clip((xx - xa) / (xb - xa), 0, 1)
        curve = np.sin(np.pi * u).clip(0, 1) ** .64
        centre = ya + (yb - ya) * u
        top = centre - above * curve
        inside = (xx >= xa) & (xx <= xb) & (yy >= top - scale) & (yy <= centre + below * curve + scale)
        eyelid = inside & (yy <= top + scale)
        layer(f'eye-{idx}', '眼白与虹膜', original, inside & ~eyelid, 160)
        layer(f'lid-{idx}', '上眼睑与原睫线', original, eyelid, 120)
        eye_area |= inside

    layer('fixed-marks', '固定图案与保护区域', original, locked & ~eye_area, 224)
    background = svg_color_paths(base, ~(locked | eye_area), 224)
    artwork = f'<g id="background">{background}</g>{"".join(layers)}'
    if source_alpha is not None and source_alpha.getextrema()[0] != 255:
        alpha = np.array(source_alpha)
        gray = np.repeat(alpha[:, :, None], 3, axis=2)
        rows = svg_color_paths(gray, alpha != 255, 256)
        mask = (f'<defs><mask id="edge-alpha" maskUnits="userSpaceOnUse" x="0" y="0" '
                f'width="{width}" height="{height}"><rect width="{width}" height="{height}" '
                f'fill="white"/>{rows}</mask></defs>')
        artwork = mask + f'<g mask="url(#edge-alpha)">{artwork}</g>'
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{width}" height="{height}" '
           f'viewBox="0 0 {width} {height}" shape-rendering="crispEdges"><title>{escape(name)}</title>'
           f'{artwork}</svg>')
    with ZipFile(artifacts / (name + '.zip'), 'w', ZIP_DEFLATED, compresslevel=6) as archive:
        archive.writestr(name + '.svg', svg)


def render(name, spec, artifacts, masters_only=False):
    path=original_path(name)
    with Image.open(path) as source:
        original=np.array(source.convert('RGB'))
        source_alpha=source.getchannel('A') if 'A' in source.getbands() else None
    h, w = original.shape[:2]
    scale = w / 140
    locked=np.zeros((h,w),np.uint8)
    for xa,ya,xb,yb in spec['locks']:
        cv2.rectangle(locked,(round(xa*scale),round(ya*scale)),(round(xb*scale),round(yb*scale)),1,-1)
    locked=locked!=0
    pieces=[prepare_piece(original, s,scale,locked,name) for s in spec['moves']]
    if masters_only:
        artifacts.mkdir(exist_ok=True, parents=True)
        write_vector_master(artifacts, name, original, pieces, locked, spec['eyes'], scale, source_alpha)
        return
    frames=[]
    for i in range(50):
        t=2*math.pi*i/50
        canvas=original.copy()
        if i:
            for piece in pieces:
                bend(canvas,piece,t,scale)
        eyelid={22:.22,23:.62,24:1.,25:.98,26:.57,27:.14}.get(i,0.)
        for eye in spec['eyes']:
            blink(canvas,original,eye,eyelid,scale)
        canvas[locked]=original[locked]
        frames.append(Image.fromarray(canvas))
    target=path.with_suffix('.webp')
    staging=target.with_suffix('.webp.part')
    encoded_frames=frames if source_alpha is None else [Image.merge('RGBA',(*f.split(),source_alpha)) for f in frames]
    write_deltas(encoded_frames,staging,motion_mask=~locked)
    extent=np.zeros((h,w), bool)
    deltas = []
    last = np.array(frames[-1])
    with Image.open(staging) as test:
        assert test.n_frames==50 and test.info['loop']==0
        for i,frame in enumerate(ImageSequence.Iterator(test)):
            decoded=np.array(frame.convert('RGB'))
            assert frame.info['duration']==60 and np.array_equal(decoded,np.array(frames[i]))
            if source_alpha is not None:
                assert frame.convert('RGBA').getchannel('A').tobytes()==source_alpha.tobytes()
            extent |= np.any(decoded!=original,axis=2)
            deltas.append(float(np.abs(decoded.astype('int16')-last).mean()))
            last=decoded
    assert extent.any() and not np.any(extent & locked)
    staging.replace(target)
    artifacts.mkdir(exist_ok=True,parents=True)
    proof=[]
    for idx in (0,12,24,37):
        proof.append(frames[idx].resize((140,340),Image.Resampling.LANCZOS))
    color = original.copy()
    color[extent] = color[extent] * .46 + np.array([56, 221, 209]) * .54
    proof.append(Image.fromarray(color).resize((140,340),Image.Resampling.LANCZOS))
    proof.append(Image.fromarray(np.uint8(locked)*255).convert('RGB').resize((140,340),Image.Resampling.NEAREST))
    sheet = Image.new('RGB', (6*140, 340))
    for j, image in enumerate(proof):
        sheet.paste(image, (j*140, 0))
    sheet.save(artifacts/(name+'.jpg'),quality=90)
    # The editable vector proof and the native-colour animation share the same masks,
    # joints and travel. Native-colour surfaces preserve all of the original JPEG detail.
    write_vector_master(artifacts, name, original, pieces, locked, spec['eyes'], scale, source_alpha)
    result={'name':name,'file':target.relative_to(ROOT).as_posix(),'bytes':target.stat().st_size,
            'changed_percent':round(100*extent.mean(),1),'fixed_logo_pixels':int(locked.sum()),
            'seam_difference':round(deltas[0],3),'median_difference':round(float(np.median(deltas)),3)}
    (artifacts/(name+'.json')).write_text(json.dumps(result,ensure_ascii=False),encoding='utf8')
    print(json.dumps(result,ensure_ascii=True),flush=True)
    return result


if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('names',nargs='*')
    parser.add_argument('--out',type=Path,required=True,help='Temporary directory for per-image QA output')
    parser.add_argument('--workers',type=int,default=2)
    parser.add_argument('--masters-only',action='store_true',help='Rebuild only the editable SVGs')
    args=parser.parse_args()
    specs=json.loads((HERE/'motion.json').read_text(encoding='utf-8-sig'))['portraits']
    cv2.setNumThreads(1)
    with ThreadPoolExecutor(max_workers=args.workers) as pool:
        jobs=[pool.submit(render,n,specs[n],args.out,args.masters_only) for n in args.names or specs]
        for job in jobs:
            job.result()
