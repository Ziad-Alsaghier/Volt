#!/usr/bin/env python3
import sys
from pathlib import Path
from PIL import Image

def chroma_key_to_png(src_path: str, dst_path: str) -> None:
    img = Image.open(src_path).convert("RGBA")
    pixels = img.load()
    w, h = img.size

    # Sample background green from corners
    corners = [pixels[2, 2], pixels[w - 3, 2], pixels[2, h - 3], pixels[w - 3, h - 3]]
    bg_r = sum(c[0] for c in corners) / 4.0
    bg_g = sum(c[1] for c in corners) / 4.0
    bg_b = sum(c[2] for c in corners) / 4.0

    for y in range(h):
        for x in range(w):
            r, g, b, a = pixels[x, y]
            # Green dominance over red & blue
            max_rb = max(r, b)
            green_excess = g - max_rb
            # Color distance from sampled chroma green
            dist = ((r - bg_r) ** 2 + (g - bg_g) ** 2 + (b - bg_b) ** 2) ** 0.5

            if green_excess > 38 or dist < 95:
                # Fully transparent background
                pixels[x, y] = (0, 0, 0, 0)
            elif green_excess > 14 or dist < 145:
                # Smooth anti-aliased edge feathering + green spill suppression
                t_g = max(0.0, min(1.0, (38.0 - green_excess) / 24.0))
                t_d = max(0.0, min(1.0, (dist - 95.0) / 50.0))
                alpha = int(255 * min(t_g, t_d))
                # Suppress green fringe
                clean_g = min(g, max_rb + 6)
                pixels[x, y] = (r, clean_g, b, alpha)
            else:
                # Subtle despill for crisp clothing/skin edges
                if g > max_rb:
                    clean_g = int(max_rb + (g - max_rb) * 0.35)
                    pixels[x, y] = (r, clean_g, b, 255)

    # Tightly crop transparent outer margin with small balanced padding
    bbox = img.getbbox()
    if bbox:
        left, top, right, bottom = bbox
        pad_x = max(12, int((right - left) * 0.04))
        pad_top = max(12, int((bottom - top) * 0.02))
        pad_bottom = max(4, int((bottom - top) * 0.008))
        crop_box = (
            max(0, left - pad_x),
            max(0, top - pad_top),
            min(w, right + pad_x),
            min(h, bottom + pad_bottom),
        )
        img = img.crop(crop_box)

    Path(dst_path).parent.mkdir(parents=True, exist_ok=True)
    img.save(dst_path, "PNG", optimize=True)
    print(f"Saved {dst_path}: {img.size[0]}x{img.size[1]}")

if __name__ == "__main__":
    chroma_key_to_png(sys.argv[1], sys.argv[2])
