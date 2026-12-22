import argparse
import glob
import os
import random

import cv2
import numpy as np


def coin_mask(img_bgr):
    mx = img_bgr.max(axis=2)
    mn = img_bgr.min(axis=2)
    white = (mn > 225) & ((mx - mn) < 25)
    fg = (~white).astype(np.uint8) * 255
    kernel = np.ones((3, 3), np.uint8)
    fg = cv2.morphologyEx(fg, cv2.MORPH_OPEN, kernel)
    fg = cv2.morphologyEx(fg, cv2.MORPH_CLOSE, kernel, iterations=2)
    cnts, _ = cv2.findContours(fg, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    mask = np.zeros(img_bgr.shape[:2], dtype=np.uint8)
    if not cnts:
        h, w = img_bgr.shape[:2]
        cv2.ellipse(mask, (w // 2, h // 2), (max(1, w // 2 - 2), max(1, h // 2 - 2)), 0, 0, 360, 255, -1)
        return mask
    c = max(cnts, key=cv2.contourArea)
    cv2.drawContours(mask, [c], -1, 255, -1)
    return mask


def load_pool(catalog_dir):
    pool = []
    for path in sorted(glob.glob(os.path.join(catalog_dir, "images", "*", "*"))):
        img = cv2.imread(path)
        if img is None:
            continue
        mask = coin_mask(img)
        ys, xs = np.where(mask > 0)
        if len(xs) == 0:
            continue
        x1, x2, y1, y2 = xs.min(), xs.max() + 1, ys.min(), ys.max() + 1
        pool.append({"img": img[y1:y2, x1:x2].copy(), "mask": mask[y1:y2, x1:x2].copy(), "path": path})
    return pool


def load_ref_pool(ref_dir):
    pool = []
    for path in sorted(glob.glob(os.path.join(ref_dir, "*"))):
        if not path.lower().endswith((".jpg", ".jpeg", ".png")):
            continue
        img = cv2.imread(path)
        if img is None:
            continue
        mask = coin_mask(img)
        ys, xs = np.where(mask > 0)
        if len(xs) == 0:
            continue
        x1, x2, y1, y2 = xs.min(), xs.max() + 1, ys.min(), ys.max() + 1
        pool.append({"img": img[y1:y2, x1:x2].copy(), "mask": mask[y1:y2, x1:x2].copy(), "path": path})
    return pool


def random_background(rng, size):
    if rng.random() < 0.35:
        shade = rng.randint(225, 255) if rng.random() < 0.6 else rng.randint(120, 235)
        base = np.full((size, size, 3), shade, dtype=np.float32)
        base += np.random.default_rng(rng.randint(0, 2**31)).normal(0, rng.uniform(1, 6), (size, size, 3)).astype(np.float32)
        grad = np.linspace(rng.uniform(-25, 25), rng.uniform(-25, 25), size, dtype=np.float32)[None, :, None]
        bg = np.clip(base + grad, 0, 255).astype(np.uint8)
        return cv2.GaussianBlur(bg, (0, 0), rng.uniform(0.5, 3))
    base = np.array([rng.randint(20, 235) for _ in range(3)], dtype=np.float32)
    color = base + np.random.default_rng(rng.randint(0, 2**31)).normal(0, 18, (size, size, 3)).astype(np.float32)
    color = cv2.GaussianBlur(color, (0, 0), rng.uniform(2, 9))
    grain = np.random.default_rng(rng.randint(0, 2**31)).normal(0, rng.uniform(2, 10), (size, size, 1))
    bg = np.clip(color + grain, 0, 255).astype(np.uint8)
    if rng.random() < 0.5:
        style = rng.choice(["wood", "cloth", "paper"])
        if style == "wood":
            freq = rng.uniform(0.03, 0.12)
            phase = rng.uniform(0, 6.28)
            xs = np.arange(size, dtype=np.float32)
            wave = (np.sin(xs * freq + phase) * 0.5 + 0.5)[None, :, None] * 28 - 14
            bg = np.clip(bg.astype(np.float32) + wave, 0, 255).astype(np.uint8)
        elif style == "cloth":
            yy, xx = np.mgrid[0:size, 0:size]
            period = rng.uniform(8, 20)
            weave = ((np.sin(xx * (6.28 / period)) + np.sin(yy * (6.28 / period))) * 6)[..., None]
            bg = np.clip(bg.astype(np.float32) + weave, 0, 255).astype(np.uint8)
        else:
            grain2 = np.random.default_rng(rng.randint(0, 2**31)).normal(0, 5, (size, size, 1))
            bg = np.clip(bg.astype(np.float32) + grain2, 0, 255).astype(np.uint8)
    return bg


def paste_coin(canvas, coin, rng, cx, cy, diameter):
    img, mask = coin["img"], coin["mask"]
    h, w = img.shape[:2]
    scale = diameter / max(h, w)
    nw, nh = max(2, int(round(w * scale))), max(2, int(round(h * scale)))
    interp = cv2.INTER_AREA if scale < 1 else cv2.INTER_LINEAR
    img_r = cv2.resize(img, (nw, nh), interpolation=interp)
    mask_r = cv2.resize(mask, (nw, nh), interpolation=cv2.INTER_NEAREST)
    angle = rng.uniform(0, 360)
    diag = int(np.ceil(np.hypot(nw, nh))) + 2
    M = cv2.getRotationMatrix2D((nw / 2.0, nh / 2.0), angle, 1.0)
    M[0, 2] += diag / 2.0 - nw / 2.0
    M[1, 2] += diag / 2.0 - nh / 2.0
    rot_img = cv2.warpAffine(img_r, M, (diag, diag), borderValue=(0, 0, 0))
    rot_mask = cv2.warpAffine(mask_r, M, (diag, diag), flags=cv2.INTER_NEAREST, borderValue=0)

    if rng.random() < 0.8:
        gain = rng.uniform(0.8, 1.15)
        bias = rng.uniform(-15, 15)
        rot_img = np.clip(rot_img.astype(np.float32) * gain + bias, 0, 255).astype(np.uint8)

    x0 = int(round(cx - diag / 2.0))
    y0 = int(round(cy - diag / 2.0))
    ch, cw = canvas.shape[:2]
    sx1, sy1 = max(0, -x0), max(0, -y0)
    dx1, dy1 = max(0, x0), max(0, y0)
    ww = min(diag - sx1, cw - dx1)
    hh = min(diag - sy1, ch - dy1)
    if ww > 0 and hh > 0:
        src = rot_img[sy1:sy1 + hh, sx1:sx1 + ww]
        sm = rot_mask[sy1:sy1 + hh, sx1:sx1 + ww]
        dst = canvas[dy1:dy1 + hh, dx1:dx1 + ww]
        dst[sm > 0] = src[sm > 0]

    cnts, _ = cv2.findContours(rot_mask, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    if not cnts:
        pts = np.array([[cx - diameter / 2, cy], [cx + diameter / 2, cy], [cx, cy - diameter / 2]], np.float32)
    else:
        c = max(cnts, key=cv2.contourArea)
        hull = cv2.convexHull(c)
        eps = 0.02 * cv2.arcLength(hull, True)
        approx = cv2.approxPolyDP(hull, eps, True).reshape(-1, 2).astype(np.float32)
        pts = approx + np.array([x0, y0], np.float32)
    pts[:, 0] = np.clip(pts[:, 0], 0, cw - 1)
    pts[:, 1] = np.clip(pts[:, 1], 0, ch - 1)
    return pts


def make_sample(pool, rng, size=640, min_coins=1, max_coins=8, overlap_prob=0.5):
    canvas = random_background(rng, size)
    if rng.random() < 0.35:
        d = rng.randint(int(size * 0.55), int(size * 0.95))
        cx = size // 2 + rng.randint(-size // 12, size // 12)
        cy = size // 2 + rng.randint(-size // 12, size // 12)
        cx = min(max(cx, d // 2), size - d // 2)
        cy = min(max(cy, d // 2), size - d // 2)
        pts = paste_coin(canvas, rng.choice(pool), rng, cx, cy, d)
        polygons = [pts] if len(pts) >= 3 else []
        return _finish(canvas, polygons, rng)
    n = rng.randint(min_coins, max_coins)
    placed = []
    polygons = []
    for _ in range(n):
        for _attempt in range(25):
            d = rng.randint(int(size * 0.12), int(size * 0.42))
            cx = rng.randint(d // 2, size - d // 2)
            cy = rng.randint(d // 2, size - d // 2)
            allow_overlap = rng.random() < overlap_prob
            ok = True
            for px, py, pd in placed:
                dist = float(np.hypot(cx - px, cy - py))
                min_dist = (d + pd) / 2.0
                if allow_overlap:
                    if dist < 0.55 * min_dist:
                        ok = False
                        break
                else:
                    if dist < min_dist * 1.02:
                        ok = False
                        break
            if ok:
                coin = rng.choice(pool)
                pts = paste_coin(canvas, coin, rng, cx, cy, d)
                if len(pts) >= 3:
                    placed.append((cx, cy, d))
                    polygons.append(pts)
                break
    return _finish(canvas, polygons, rng)


def _finish(canvas, polygons, rng):
    if rng.random() < 0.5:
        k = rng.choice([3, 5])
        canvas = cv2.GaussianBlur(canvas, (k, k), 0)
    if rng.random() < 0.35:
        lab = cv2.cvtColor(canvas, cv2.COLOR_BGR2LAB)
        l, a, b = cv2.split(lab)
        clahe = cv2.createCLAHE(clipLimit=rng.uniform(1.5, 3.0), tileGridSize=(8, 8))
        canvas = cv2.cvtColor(cv2.merge((clahe.apply(l), a, b)), cv2.COLOR_LAB2BGR)
    if rng.random() < 0.6:
        noise = np.random.default_rng(rng.randint(0, 2**31)).normal(0, rng.uniform(1, 7), canvas.shape)
        canvas = np.clip(canvas.astype(np.float32) + noise, 0, 255).astype(np.uint8)
    return canvas, polygons


def yolo_label_lines(polygons, size):
    lines = []
    for poly in polygons:
        pts = np.asarray(poly, dtype=np.float32).copy()
        if len(pts) < 3:
            continue
        pts[:, 0] = np.clip(pts[:, 0] / float(size), 0.0, 1.0)
        pts[:, 1] = np.clip(pts[:, 1] / float(size), 0.0, 1.0)
        coords = " ".join(f"{v:.6f}" for v in pts.reshape(-1))
        lines.append(f"0 {coords}")
    return lines


def generate_split(pool, out_dir, split, count, size, seed, overlap_prob=0.5):
    img_dir = os.path.join(out_dir, "images", split)
    lbl_dir = os.path.join(out_dir, "labels", split)
    os.makedirs(img_dir, exist_ok=True)
    os.makedirs(lbl_dir, exist_ok=True)
    rng = random.Random(seed)
    written = 0
    idx = 0
    while written < count:
        idx += 1
        canvas, polygons = make_sample(pool, rng, size=size, overlap_prob=overlap_prob)
        lines = yolo_label_lines(polygons, size)
        if not lines:
            continue
        name = f"{split}_{written:04d}"
        cv2.imwrite(os.path.join(img_dir, name + ".jpg"), canvas)
        with open(os.path.join(lbl_dir, name + ".txt"), "w", encoding="utf-8") as f:
            f.write("\n".join(lines) + "\n")
        written += 1
    return written


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--catalog", default=os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "api", "catalog"))
    parser.add_argument("--ref", default=os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "api", "ref_coins"))
    parser.add_argument("--out", default=os.path.join(os.path.dirname(os.path.abspath(__file__)), "dataset"))
    parser.add_argument("--train", type=int, default=200)
    parser.add_argument("--val", type=int, default=40)
    parser.add_argument("--size", type=int, default=640)
    parser.add_argument("--seed", type=int, default=42)
    parser.add_argument("--overlap", type=float, default=0.5)
    args = parser.parse_args()

    pool = load_pool(args.catalog)
    ref_pool = load_ref_pool(args.ref) if os.path.isdir(args.ref) else []
    pool = pool + ref_pool
    if not pool:
        raise SystemExit(f"Tidak ada gambar koin di {args.catalog}")
    print(f"[INFO] Pool koin: {len(pool)} gambar")
    n_train = generate_split(pool, args.out, "train", args.train, args.size, args.seed, args.overlap)
    n_val = generate_split(pool, args.out, "val", args.val, args.size, args.seed + 1000, args.overlap)
    data_yaml = os.path.join(os.path.abspath(args.out), "data.yaml")
    with open(data_yaml, "w", encoding="utf-8") as f:
        f.write(f"path: {os.path.abspath(args.out)}\ntrain: images/train\nval: images/val\nnames:\n  0: coin\n")
    print(f"[INFO] Dataset ditulis: train={n_train}, val={n_val} -> {args.out}")


if __name__ == "__main__":
    main()
