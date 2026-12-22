import argparse
import glob
import os
import random
import sys

import cv2
import numpy as np

HERE = os.path.dirname(os.path.abspath(__file__))
REPO = os.path.abspath(os.path.join(HERE, ".."))
API_DIR = os.path.join(REPO, "api")
if API_DIR not in sys.path:
    sys.path.insert(0, API_DIR)

from catalog import load_catalog  # noqa: E402
from detector import Detector  # noqa: E402
from recognizer import EmbeddingBackend, ROT_ANGLES  # noqa: E402


def _mask_of(img):
    mx, mn = img.max(axis=2), img.min(axis=2)
    white = (mn > 225) & ((mx - mn) < 25)
    fg = (~white).astype(np.uint8) * 255
    k = np.ones((3, 3), np.uint8)
    fg = cv2.morphologyEx(fg, cv2.MORPH_OPEN, k)
    fg = cv2.morphologyEx(fg, cv2.MORPH_CLOSE, k, iterations=2)
    cnts, _ = cv2.findContours(fg, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    m = np.zeros(img.shape[:2], np.uint8)
    if cnts:
        cv2.drawContours(m, [max(cnts, key=cv2.contourArea)], -1, 255, -1)
    return m


def _augment(img, mask, rng):
    h, w = img.shape[:2]
    diag = int(np.hypot(h, w))
    bg = np.full((diag, diag, 3), 255, np.uint8)
    fm = np.zeros((diag, diag), np.uint8)
    y0, x0 = (diag - h) // 2, (diag - w) // 2
    bg[y0:y0 + h, x0:x0 + w][mask > 0] = img[mask > 0]
    fm[y0:y0 + h, x0:x0 + w] = mask
    M = cv2.getRotationMatrix2D((diag / 2, diag / 2), rng.uniform(-35, 35), rng.uniform(0.7, 1.05))
    out = cv2.warpAffine(bg, M, (diag, diag), borderValue=(255, 255, 255))
    om = cv2.warpAffine(fm, M, (diag, diag), flags=cv2.INTER_NEAREST, borderValue=0)
    out = np.clip(out.astype(np.float32) * rng.uniform(0.75, 1.25) + rng.uniform(-15, 15), 0, 255).astype(np.uint8)
    out[om == 0] = (255, 255, 255)
    if rng.random() < 0.5:
        out = cv2.GaussianBlur(out, (3, 3), 0)
    ys, xs = np.where(om > 0)
    if len(xs):
        out = out[ys.min():ys.max() + 1, xs.min():xs.max() + 1]
        om = om[ys.min():ys.max() + 1, xs.min():xs.max() + 1]
    return out, om


def _rot_scores(backend, mean, gal, img, mask=None):
    h, w = img.shape[:2]
    best = None
    for angle in ROT_ANGLES:
        if angle == 0:
            im, m = img, mask
        else:
            M = cv2.getRotationMatrix2D((w / 2.0, h / 2.0), angle, 1.0)
            im = cv2.warpAffine(img, M, (w, h), borderValue=(255, 255, 255))
            m = cv2.warpAffine(mask, M, (w, h), flags=cv2.INTER_NEAREST, borderValue=0) if mask is not None else None
        q = backend.embed(im, m) - mean
        n = np.linalg.norm(q)
        if n > 0:
            q = q / n
        sc = gal @ q
        best = sc if best is None else np.maximum(best, sc)
    return best


def similarity_report(catalog, backend):
    ids, imgs, vecs = [], [], []
    for coin in catalog.entries():
        for p in catalog.image_path(coin):
            img = cv2.imread(p)
            if img is None:
                continue
            ids.append(coin.id)
            imgs.append(img)
            vecs.append(backend.embed(img))
    if len(vecs) < 2:
        print("[WARNING] Butuh >= 2 gambar katalog untuk kalibrasi.")
        return
    raw = np.stack(vecs).astype(np.float32)
    raw = raw / np.linalg.norm(raw, axis=1, keepdims=True)
    mean = raw.mean(axis=0)
    gal = raw - mean
    gal = gal / np.linalg.norm(gal, axis=1, keepdims=True)

    within, between = [], []
    print("[SIM] Pasangan antar gambar katalog (rotation-max centered cosine):")
    for i, img in enumerate(imgs):
        sc = _rot_scores(backend, mean, gal, img)
        for j in range(i + 1, len(ids)):
            tag = "within" if ids[i] == ids[j] else "between"
            (within if ids[i] == ids[j] else between).append(float(sc[j]))
            print(f"  {ids[i]:<14} vs {ids[j]:<14} {tag:<7} {sc[j]:.4f}")
    between_max = max(between) if between else 0.0
    print(f"[SIM] between-coin max={between_max:.4f}")

    rng = random.Random(0)
    top1, total, match_scores, wrong = 0, 0, [], []
    for i, img in enumerate(imgs):
        mask = _mask_of(img)
        for _ in range(10):
            ai, am = _augment(img, mask, rng)
            sc = _rot_scores(backend, mean, gal, ai, am)
            top = int(np.argmax(sc))
            total += 1
            match_scores.append(float(sc[top]))
            if ids[top] == ids[i]:
                top1 += 1
            else:
                wrong.append((ids[i], ids[top], round(float(sc[top]), 3)))
    ss = sorted(match_scores)
    p10 = ss[len(ss) // 10]
    med = ss[len(ss) // 2]
    print(f"[AUG] top-1 augmentasi: {top1}/{total}  skor-match min={ss[0]:.4f} p10={p10:.4f} median={med:.4f}")
    if wrong:
        print(f"[AUG] salah top-1: {wrong[:5]}")
    if p10 > between_max:
        print(f"[SIM] saran threshold (tengah between-max & p10 match): {(between_max + p10) / 2:.4f}")
    else:
        print("[SIM] distribusi match dan between bertumpang tindih; pertimbangkan threshold konservatif.")


def detector_report(detector, ref_dir):
    paths = sorted(glob.glob(os.path.join(ref_dir, "*.jpg")) + glob.glob(os.path.join(ref_dir, "*.png")))
    if not paths:
        print(f"[WARNING] Tidak ada gambar referensi di {ref_dir}")
        return
    for p in paths:
        img = cv2.imread(p)
        dets, kind = detector.detect(img, "biasa")
        print(f"[DET] {os.path.basename(p):<12} deteksi={len(dets)} kind={kind} bbox={[d.bbox for d in dets]}")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--catalog", default=os.path.join(API_DIR, "catalog"))
    parser.add_argument("--embed", default=os.path.join(API_DIR, "models", "coin_embedder.onnx"))
    parser.add_argument("--det", default=os.path.join(API_DIR, "models", "coin_detector.onnx"))
    parser.add_argument("--ref", default=os.path.join(API_DIR, "ref_coins"))
    args = parser.parse_args()

    catalog = load_catalog(args.catalog)
    if os.path.isfile(args.embed):
        similarity_report(catalog, EmbeddingBackend(args.embed))
    else:
        print(f"[WARNING] Model embedder tidak ditemukan: {args.embed}")
    detector_report(Detector(args.det), args.ref)


if __name__ == "__main__":
    main()
