import json
import os

import cv2
import numpy as np

from catalog import load_catalog


def _write_img(path):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    cv2.imwrite(path, np.full((32, 32, 3), 128, np.uint8))


def _make_catalog(tmp_path, entries):
    cat_dir = tmp_path / "catalog"
    (cat_dir / "images").mkdir(parents=True)
    (cat_dir / "coins.json").write_text(json.dumps({"versi": 1, "koin": entries}), encoding="utf-8")
    return cat_dir


def _entry(coin_id, gambar):
    return {
        "id": coin_id, "negara": "Indonesia", "mata_uang": "IDR", "nominal": 500,
        "tahun": "2016", "jenis": "beredar", "bahan": "Aluminium",
        "nama": "500 Rupiah", "gambar": gambar,
    }


def test_load_catalog_valid_and_skips_bad_entries(tmp_path, capsys):
    cat_dir = _make_catalog(tmp_path, [])
    _write_img(str(cat_dir / "images" / "ok" / "001.jpg"))
    entries = [
        _entry("ok", ["ok/001.jpg"]),
        _entry("ok", ["ok/001.jpg"]),
        {"id": "bad-jenis", "negara": "Indonesia", "mata_uang": "IDR", "nominal": 100,
         "jenis": "antik", "gambar": ["ok/001.jpg"]},
        _entry("missing-img", ["nope/001.jpg"]),
        {"id": "no-negara", "negara": "", "mata_uang": "IDR", "nominal": 100,
         "jenis": "beredar", "gambar": ["ok/001.jpg"]},
        {"id": "bad-nominal", "negara": "Indonesia", "mata_uang": "IDR", "nominal": -5,
         "jenis": "beredar", "gambar": ["ok/001.jpg"]},
        "bukan objek",
    ]
    (cat_dir / "coins.json").write_text(json.dumps({"versi": 1, "koin": entries}), encoding="utf-8")

    catalog = load_catalog(str(cat_dir))
    out = capsys.readouterr().out

    assert list(catalog.coins.keys()) == ["ok"]
    assert catalog.get("ok").nominal == 500
    assert catalog.image_path(catalog.get("ok")) == [os.path.join(str(cat_dir / "images"), "ok/001.jpg")]
    assert "id duplikat" in out
    assert "jenis tidak valid" in out
    assert "gambar tidak ditemukan" in out
    assert "nominal tidak valid" in out
    assert "Katalog dimuat: 1 koin dari 7 entri" in out


def test_load_catalog_missing_file_returns_empty(tmp_path, capsys):
    catalog = load_catalog(str(tmp_path / "tidak-ada"))
    assert catalog.coins == {}
    assert catalog.entries() == []
    assert "Katalog tidak dapat dimuat" in capsys.readouterr().out


def test_load_catalog_malformed_json_returns_empty(tmp_path, capsys):
    cat_dir = tmp_path / "catalog"
    cat_dir.mkdir()
    (cat_dir / "coins.json").write_text("{bukan json", encoding="utf-8")
    catalog = load_catalog(str(cat_dir))
    assert catalog.coins == {}
    assert "Katalog tidak dapat dimuat" in capsys.readouterr().out
