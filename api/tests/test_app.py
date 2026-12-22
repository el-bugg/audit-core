import io

import cv2
import numpy as np


def _post_jpeg(client, img, mode="biasa"):
    ok, buf = cv2.imencode(".jpg", img)
    assert ok
    data = {"mode": mode, "file_gambar": (io.BytesIO(buf.tobytes()), "t.jpg")}
    return client.post("/proses", data=data, content_type="multipart/form-data")


def test_no_coin_returns_gagal(app_module):
    client = app_module.app.test_client()
    blank = np.full((300, 300, 3), 20, np.uint8)
    resp = _post_jpeg(client, blank)
    body = resp.get_json()
    assert resp.status_code == 200
    assert body["status"] == "gagal"
    assert "Tidak ada koin" in body["pesan"]


def test_invalid_bytes_400(app_module):
    client = app_module.app.test_client()
    resp = client.post(
        "/proses",
        data={"mode": "biasa", "file_gambar": (io.BytesIO(b"notimage"), "x.jpg")},
        content_type="multipart/form-data",
    )
    assert resp.status_code == 400
    assert resp.get_json()["status"] == "gagal"


def test_two_coins_success_contract(app_module):
    client = app_module.app.test_client()
    img = np.full((300, 300, 3), 30, np.uint8)
    cv2.circle(img, (70, 150), 45, (200, 200, 200), -1)
    cv2.circle(img, (230, 150), 45, (200, 200, 200), -1)
    resp = _post_jpeg(client, img)
    body = resp.get_json()
    assert resp.status_code == 200
    assert body["status"] == "sukses"
    for key in ("metode", "ringkasan", "koin", "total_rupiah", "jumlah_koin", "data_rinci", "img_final"):
        assert key in body
    assert body["ringkasan"]["jumlah_koin"] == len(body["koin"]) == body["jumlah_koin"]
    assert len(body["koin"]) == 2
    for k in body["koin"]:
        assert {"index", "bbox", "coin_id", "jenis", "confidence", "metode"} <= set(k)
    for item in body["data_rinci"]:
        assert {"jenis", "nilai", "info"} <= set(item)
        assert {"tahun", "bahan", "sumber"} <= set(item["info"])
    total = sum(t["nilai"] for t in body["ringkasan"]["total"] if t["mata_uang"] == "IDR")
    assert body["total_rupiah"] == total
