import os
import random
import sys

import cv2
import numpy as np

ML_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "..", "ml"))
if ML_DIR not in sys.path:
    sys.path.insert(0, ML_DIR)

import synthetic  # noqa: E402

API_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
CATALOG_DIR = os.path.join(API_DIR, "catalog")


def test_coin_mask_on_white_background():
    img = np.full((120, 140, 3), 255, np.uint8)
    cv2.circle(img, (70, 60), 40, (80, 100, 120), -1)
    mask = synthetic.coin_mask(img)
    assert mask[60, 70] == 255
    assert mask[2, 2] == 0
    area = (mask > 0).sum()
    assert 4500 < area < 5600


def test_paste_coin_returns_polygon_inside_canvas():
    pool = synthetic.load_pool(CATALOG_DIR)
    assert len(pool) >= 5
    canvas = np.full((200, 200, 3), 50, np.uint8)
    rng = random.Random(1)
    pts = synthetic.paste_coin(canvas, pool[0], rng, 100, 100, 100)
    assert pts.shape[1] == 2
    assert len(pts) >= 3
    assert pts[:, 0].min() >= 0 and pts[:, 0].max() <= 199
    assert pts[:, 1].min() >= 0 and pts[:, 1].max() <= 199
    assert (canvas != 50).any()


def test_make_sample_labels_match_coin_count():
    pool = synthetic.load_pool(CATALOG_DIR)
    rng = random.Random(7)
    size = 320
    for _ in range(5):
        canvas, polygons = synthetic.make_sample(pool, rng, size=size, min_coins=1, max_coins=4)
        assert canvas.shape == (size, size, 3)
        lines = synthetic.yolo_label_lines(polygons, size)
        assert len(lines) == len(polygons)
        assert len(lines) >= 1
        for line in lines:
            parts = line.split()
            assert parts[0] == "0"
            assert (len(parts) - 1) % 2 == 0
            vals = [float(v) for v in parts[1:]]
            assert all(0.0 <= v <= 1.0 for v in vals)
