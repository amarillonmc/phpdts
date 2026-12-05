"""从审过的代码雨范围导出 3 秒循环。仅离线制作使用；不参与游戏请求。
python render_matrix.py                    # 所有 58 幅
python render_matrix.py img/n_128a.gif     # 单幅，使用仓库相对路径
"""
from pathlib import Path
from concurrent.futures import ProcessPoolExecutor
import sys
from webp_delta import write_deltas

import numpy as np
from PIL import Image

REVIEW = Path(__file__).resolve().parent
ROOT = REVIEW.parent.parent
FRAMES = 50
MS = 60


def inputs():
    for directory in ('matrix-legacy', 'matrix-179-203'):
        for mask in sorted((REVIEW / directory / 'masks').glob('*.png')):
            yield ROOT / 'img' / (mask.stem + '.gif'), mask, None
    for mask in sorted((REVIEW / 'matrix-routes').glob('*.png')):
        if mask.name.startswith('raid_'):
            source = ROOT / 'gamedata/ruleset/RAIDCAGEDBIRD/img' / mask.name[5:]
        else:
            source = ROOT / 'img/ending_routes' / mask.with_suffix('.jpg').name
        yield source, mask, None
    base = REVIEW / 'n_128a/rain-inputs'
    yield ROOT / 'img/n_128a.gif', base / 'rain-mask.png', base / 'rain-plate.png'
    base = REVIEW / 'type38_0a/rain-inputs'
    yield ROOT / 'img/ending_routes/type38_0a.jpg', base / 'rain-mask.png', base / 'rain-plate.png'


def clear_background(rgb, mask):
    # For a cropped or occluded column, complete it only with visible rain pixels.
    # Use a contiguous stretch of its own column so a sleeve never slides into view.
    height, width = mask.shape
    plate = rgb.copy()
    lengths = []
    starts = []
    for column in mask.T:
        edges = np.flatnonzero(np.diff(np.r_[False, column, False]))
        begins, ends = edges[::2], edges[1::2]
        if len(begins):
            i = np.argmax(ends - begins)
            starts.append(begins[i])
            lengths.append(ends[i] - begins[i])
        else:
            starts.append(0)
            lengths.append(0)
    lengths = np.array(lengths)
    reference = np.flatnonzero(lengths >= min(12, lengths.max()))
    rows = np.arange(height)
    for x in range(width):
        missing = ~mask[:, x]
        if not missing.any():
            continue
        sx = x if lengths[x] >= 8 else reference[np.argmin(abs(reference-x))]
        start = starts[sx]
        length = lengths[sx]
        donor = start + (rows - start) % length
        plate[missing, x] = rgb[donor[missing], sx]
    return plate


def film(source, maskfile, cleanfile):
    original = Image.open(source).convert('RGBA')
    rgba = np.array(original)
    rgba[rgba[:, :, 3] == 0, :3] = 0
    mask = np.array(Image.open(maskfile).convert('L')) == 255
    mask &= rgba[:, :, 3] == 255
    assert mask.shape == rgba.shape[:2] and mask.any()
    if cleanfile:
        plate = np.array(Image.open(cleanfile).convert('RGB'))
    else:
        plate = clear_background(rgba[:, :, :3], mask)
    height, width = mask.shape
    y, x = np.where(mask)
    # Speeds are constant inside each glyph column. Neighboring streams restart their
    # sequence at different times while flowing down, including the last-to-first step.
    # Keep ambient light, horizontal floor lines and shadows stationary. Only the
    # bright glyph signal relative to same-row neighbors travels down the streams.
    radius = max(4, width // 27)
    padded = np.pad(plate, ((0, 0), (radius, radius), (0, 0)), mode='edge')
    neighborhood = np.stack([padded[:, shift:shift+width] for shift in range(2*radius+1)])
    baseline = np.partition(neighborhood, radius//2, axis=0)[radius//2]
    signal = np.maximum(plate.astype('int16') - baseline, 0).astype('uint8')
    del neighborhood, padded
    value = signal.mean(2)
    columns = [0]
    while columns[-1] + int(13 * width / 140) < width:
        lo = columns[-1] + max(4, int(5 * width / 140))
        hi = min(width, columns[-1] + max(9, int(13 * width / 140)))
        columns.append(int(lo + np.argmin(value.mean(0)[lo:hi])))
    band = np.searchsorted(columns[1:], x, side='right')
    speed = (1 + ((band * 11 + 7) % 10 >= 7).astype(int)) * max(1, height // 340)
    span, origin = height, 0
    reflected = source.name == 'type38_0a.jpg'
    if reflected:
        # Reflected glyphs advance upward below the approved waterline. Keeping the
        # two strips separate also prevents sky pixels from entering the pool.
        water = y >= 517
        origin = np.where(water, 517, 0)
        span = np.where(water, height - 517, 517)
        speed = np.where(water, -np.maximum(1, speed // 2), speed)
    mid = (.33 + ((band * 7 + 2) % 13) / 36.)
    # JPEG backgrounds keep their original color range but need fewer noise shades.
    # The foreground and alpha stay byte-exact on every frame.
    # Reuse colors from the reviewed rain (never colors from a character). A compact
    # palette keeps the lossless change rectangles economical even in the shaded JPG art.
    samples = rgba[y,x,:3]
    unique = np.unique(samples,axis=0)
    if len(unique) <= 96:
        palette_rgb = unique.astype('int32')
    else:
        # The bright green reflection has many near-identical JPEG shades.
        colors = 32 if reflected else 64
        palette = Image.fromarray(samples.reshape(-1,1,3)).quantize(colors=colors,dither=Image.Dither.NONE)
        palette_rgb = np.array(palette.getpalette()[:colors*3], dtype=np.int32).reshape(-1,3)
    # Five-bit color lookup is applied only where the glyph's illumination really changes.
    grid = np.stack(np.meshgrid(np.arange(32),np.arange(32),np.arange(32),indexing='ij'),axis=-1)*8+4
    nearest = ((grid[..., None, :] - palette_rgb)**2).sum(-1).argmin(-1)
    back_palette = palette_rgb[nearest].astype('uint8')
    native_signal = signal[y, x].astype('int16')
    floor = rgba[y, x, :3].astype('int16') - native_signal
    frames = []
    has_alpha = rgba[:, :, 3].min() < 255
    for i in range(FRAMES):
        weight = np.clip((i / FRAMES - mid + .11) / .22, 0., 1.)
        weight = (weight*weight*(3.-2.*weight))[:, None]
        current = signal[origin + (y-origin-i*speed) % span, x].astype('float32')
        following = signal[origin + (y-origin+(FRAMES-i)*speed) % span, x]
        rain = current + weight * (following-current)
        change = (np.abs(rain-native_signal).max(1) >= (9 if reflected else 3))
        rain = (floor + np.rint(rain)).clip(0,255).astype('uint8')
        rq,gq,bq = (rain//8).T
        rain = back_palette[rq,gq,bq]
        rain[~change] = rgba[y[~change], x[~change], :3]
        f = rgba.copy()
        f[y, x, :3] = rain
        frames.append(Image.fromarray(f if has_alpha else f[:, :, :3]))
    return frames, mask, rgba


def produce(job):
    source, maskfile, cleanfile = job
    frames, mask, native = film(source, maskfile, cleanfile)
    dest = source.with_suffix('.webp')
    stage = dest.with_suffix('.webp.building')
    try:
        write_deltas(frames, stage, MS, mask)
        with Image.open(stage) as decoded:
            assert decoded.size == (native.shape[1], native.shape[0])
            assert decoded.n_frames == FRAMES and decoded.info['loop'] == 0
            first = None
            last = None
            peak = 0
            for i, expected_image in enumerate(frames):
                decoded.seek(i)
                actual = np.array(decoded.convert('RGBA'))
                expected = np.array(expected_image.convert('RGBA'))
                actual[actual[:, :, 3] == 0, :3] = 0
                assert decoded.info['duration'] == MS
                assert np.array_equal(actual, expected), (source, 'codec', i)
                assert np.array_equal(actual[~mask], native[~mask]), (source, 'fixed pixels', i)
                if first is None:
                    first = actual.copy()
                if last is not None:
                    peak = max(peak, int(np.any(actual != last, axis=2).sum()))
                last = actual
            assert peak > 0 and not np.array_equal(first, last)
        stage.replace(dest)
        return f'{source.relative_to(ROOT).as_posix()} {dest.stat().st_size} bytes, {int(mask.sum())} moving-area pixels'
    finally:
        if stage.exists():
            stage.unlink()


if __name__ == '__main__':
    jobs = list(inputs())
    if len(sys.argv) > 1:
        requested = {s.replace(chr(92), '/') for s in sys.argv[1:]}
        jobs = [j for j in jobs if j[0].relative_to(ROOT).as_posix() in requested]
        if len(jobs) != len(requested):
            raise SystemExit('Provide each source image as a repository-relative path.')
    with ProcessPoolExecutor(max_workers=min(4, len(jobs))) as pool:
        for line in pool.map(produce, jobs):
            print(line, flush=True)

