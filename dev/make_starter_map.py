#!/usr/bin/env python3
"""Draw the starter search map for MCCodes v2.5.

The map is a 10x10 grid of 60px cells, so 600x600. The game draws the
grid and the clickable squares over the top of it, so the picture only
has to read as a place: blocks, roads, a park and a river.

Run from the repository root:
    python3 dev/make_starter_map.py
"""
import os
import random

from PIL import Image, ImageDraw

CELL = 60
GRID = 10
SIZE = CELL * GRID
OUT = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "images", "sareas", "starter.jpg")

# The game's dark palette, so the map sits with the rest of the pages.
ROAD = (38, 38, 38)
ROAD_LINE = (54, 54, 54)
BLOCK = (62, 58, 50)
BLOCK_EDGE = (74, 70, 60)
PARK = (44, 68, 44)
PARK_TREE = (56, 84, 54)
WATER = (32, 52, 78)
WATER_EDGE = (44, 70, 102)
SAND = (78, 72, 56)


def cell(r, c):
    """Which kind of place this cell is."""
    # The river runs down the right-hand side, then turns left across the
    # bottom. The turn is stepped so it reads as a bend, not a wall.
    if c >= 8 and r >= 2:
        return "water"
    if r == 8 and 5 <= c <= 7:
        return "water"
    if r == 9 and 3 <= c <= 7:
        return "water"
    # A park in the upper left.
    if 1 <= r <= 3 and 1 <= c <= 3:
        return "park"
    return "block"


def draw():
    random.seed(20261207)
    img = Image.new("RGB", (SIZE, SIZE), ROAD)
    d = ImageDraw.Draw(img)

    for r in range(GRID):
        for c in range(GRID):
            kind = cell(r, c)
            x0, y0 = c * CELL, r * CELL
            x1, y1 = x0 + CELL, y0 + CELL
            if kind == "block":
                # A block with a little space inside, so the grid reads.
                inset = random.choice([6, 8, 10])
                d.rectangle([x0 + inset, y0 + inset, x1 - inset, y1 - inset], fill=BLOCK, outline=BLOCK_EDGE)
                # A few buildings inside the block.
                for _ in range(random.randint(1, 3)):
                    bw = random.randint(8, 16)
                    bh = random.randint(8, 16)
                    bx = random.randint(x0 + inset + 1, max(x0 + inset + 2, x1 - inset - bw - 1))
                    by = random.randint(y0 + inset + 1, max(y0 + inset + 2, y1 - inset - bh - 1))
                    d.rectangle([bx, by, bx + bw, by + bh], fill=(78, 74, 66), outline=BLOCK_EDGE)
            elif kind == "park":
                d.rectangle([x0 + 4, y0 + 4, x1 - 4, y1 - 4], fill=PARK)
                for _ in range(7):
                    tx = random.randint(x0 + 8, x1 - 10)
                    ty = random.randint(y0 + 8, y1 - 10)
                    d.ellipse([tx, ty, tx + 8, ty + 8], fill=PARK_TREE)
            elif kind == "water":
                d.rectangle([x0, y0, x1, y1], fill=WATER)
                d.line([x0, y0, x1, y1], fill=WATER_EDGE, width=2)
                # A sand edge where the water meets the land.
                if c < 8 and r >= 2:
                    d.rectangle([x0, y0, x0 + 3, y1], fill=SAND)
                if r >= 8 and c < 5:
                    d.rectangle([x0, y0, x1, y0 + 3], fill=SAND)
                if r == 9 and c >= 3:
                    d.rectangle([x0, y0, x1, y0 + 3], fill=SAND)

    # Lane markings down the middle of the roads.
    for i in range(GRID + 1):
        p = i * CELL
        d.line([p, 0, p, SIZE], fill=ROAD_LINE, width=1)
        d.line([0, p, SIZE, p], fill=ROAD_LINE, width=1)

    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    img.save(OUT, "JPEG", quality=88, optimize=True)
    print(f"{OUT} {img.size}")


if __name__ == "__main__":
    draw()
