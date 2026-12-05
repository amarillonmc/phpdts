"""Lossless animated WebP with exact source colors in fixed portrait regions."""
from io import BytesIO
from pathlib import Path
import struct

import numpy as np
from PIL import Image


def riff_chunk(tag, payload):
    return tag + struct.pack('<I', len(payload)) + payload + (b'\0' if len(payload) % 2 else b'')


def uint24(value):
    return int(value).to_bytes(3, 'little')


def write_deltas(frames, path, duration_ms=60, motion_mask=None):
    # Native animated WebP can blend transparent change rectangles over the previous
    # canvas. The hood, emblems and thin typography can therefore stay completely untouched.
    if not frames or not 0 < duration_ms < 2**24:
        raise ValueError('Pass a nonempty frame sequence and a positive WebP frame duration.')
    path = Path(path)
    w, h = frames[0].size
    allowed = None if motion_mask is None else np.asarray(motion_mask).astype(bool)
    if allowed is not None and allowed.shape != (h, w):
        raise ValueError('The motion mask must have the same width and height as the frames.')
    payload = [riff_chunk(b'VP8X', b'\x12\0\0\0' + uint24(w-1) + uint24(h-1)),
               riff_chunk(b'ANIM', b'\0' * 6)]
    prev = None
    for number, image in enumerate(frames):
        if image.size != (w, h):
            raise ValueError('All frames must have the same dimensions.')
        now = np.array(image.convert('RGBA'))
        now[now[:, :, 3] == 0, :3] = 0
        if prev is None:
            x0, y0, x1, y1 = 0, 0, w, h
            patch = image
            flag = 2
        else:
            differs = np.any(now != prev, axis=2)
            yy, xx = np.where(differs)
            if allowed is not None and np.any(differs & ~allowed):
                raise ValueError(f'Frame {number} changed pixels outside the motion mask.')
            if len(yy):
                x0, y0 = int(xx.min()) & ~1, int(yy.min()) & ~1
                x1, y1 = int(xx.max()) + 1, int(yy.max()) + 1
                rect = now[y0:y1, x0:x1].copy()
                if np.any(now[yy, xx, 3] < 255):
                    # Replacing the rectangle preserves changed semitransparent pixels.
                    flag = 2
                else:
                    rect[~differs[y0:y1,x0:x1]] = 0
                    flag = 0
                patch = Image.fromarray(rect)
            else:
                # Preserve holds and the requested frame count with a transparent no-op.
                x0, y0, x1, y1, flag = 0, 0, 1, 1, 0
                patch = Image.new('RGBA', (1, 1))
        data = BytesIO()
        patch.save(data,'WEBP',lossless=True,method=3)
        vp8 = data.getvalue()[12:]
        assert vp8[:4] == b'VP8L'
        head = b''.join(uint24(a) for a in (x0//2, y0//2, x1-x0-1, y1-y0-1, duration_ms))
        payload.append(riff_chunk(b'ANMF', head + bytes((flag,)) + vp8))
        prev = now
    body = b'WEBP' + b''.join(payload)
    path.write_bytes(b'RIFF' + struct.pack('<I', len(body)) + body)

