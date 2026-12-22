import json
import os

import cv2
import numpy as np

from catalog import load_catalog
from recognizer import Recognizer


class FakeBackend:
    def embed(self, crop_bgr, mask=None):
        v = np.array([crop_bgr.mean(), crop_bgr.std() + 1.0, float(crop_bgr.shape[0])], dtype=np.float32)
        n = np.linalg.norm(v)
        return v / n if n > 0 else v


def _build_catalog(tmp_path):
    cat_dir = tmp_path / "catalog"
    (cat_dir / "images").mkdir(parents=True)
    bright = np.full((64, 64, 3), 220, np.uint8)
    dark = np.full((64, 64, 3), 40, np.uint8)
    cv2.imwrite(str(cat_dir / "images" / "bright.jpg"), bright)
    cv2.imwrite(str(cat_dir / "images" / "dark.jpg"), dark)
    entries = [
        {"id": "bright", "negara": "Indonesia", "mata_uang": "IDR", "nominal": 500,
         "jenis": "beredar", "gambar": ["bright.jpg"]},
        {"id": "dark", "negara": "Indonesia", "mata_uang": "IDR", "nominal": 100,
         "jenis": "beredar", "gambar": ["dark.jpg"]},
    ]
    (cat_dir / "coins.json").write_text(json.dumps({"versi": 1, "koin": entries}), encoding="utf-8")
    return load_catalog(str(cat_dir)), cat_dir


def test_embedding_match_and_unknown(tmp_path):
    catalog, cat_dir = _build_catalog(tmp_path)
    cache = str(cat_dir / "gallery.npz")
    rec = Recognizer(catalog, backend=FakeBackend(), threshold=0.99, cache_path=cache)
    assert rec.mode == "embedding"
    assert os.path.isfile(cache)

    bright = np.full((64, 64, 3), 220, np.uint8)
    ident = rec.identify(bright)
    assert ident.coin_id == "bright"
    assert ident.metode == "embedding"
    assert ident.confidence >= 0.99
    assert ident.alternatif and ident.alternatif[0][0] == "bright"

    dark = np.full((64, 64, 3), 40, np.uint8)
    assert rec.identify(dark).coin_id == "dark"

    mid = np.full((64, 64, 3), 130, np.uint8)
    unknown = rec.identify(mid)
    assert unknown.coin_id is None
    assert unknown.metode == "embedding"


def test_gallery_cache_is_reused(tmp_path):
    catalog, cat_dir = _build_catalog(tmp_path)
    cache = str(cat_dir / "gallery.npz")
    Recognizer(catalog, backend=FakeBackend(), threshold=0.99, cache_path=cache)

    class CountingBackend(FakeBackend):
        calls = 0

        def embed(self, crop_bgr, mask=None):
            CountingBackend.calls += 1
            return super().embed(crop_bgr, mask)

    rec2 = Recognizer(catalog, backend=CountingBackend(), threshold=0.99, cache_path=cache)
    assert CountingBackend.calls == 0
    assert len(rec2.ids) == 2


def test_orb_fallback_without_backend(tmp_path):
    catalog, _ = _build_catalog(tmp_path)
    rec = Recognizer(catalog, backend=None, threshold=0.80)
    assert rec.mode == "orb"
    img = np.full((64, 64, 3), 128, np.uint8)
    cv2.rectangle(img, (10, 10), (50, 50), (255, 255, 255), 2)
    cv2.circle(img, (32, 32), 12, (0, 0, 0), 2)
    ident = rec.identify(img)
    assert ident.metode == "orb"
    assert ident.coin_id is None
