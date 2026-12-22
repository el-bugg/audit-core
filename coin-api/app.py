from flask import Flask, request, jsonify
import cv2
import numpy as np
import base64
import os
import re

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 20 * 1024 * 1024

# ==========================================
# 1. SETUP GLOBAL & DATABASE
# ==========================================
print("--- MEMULAI APLIKASI COIN VISION (INTEGRATED) ---")

# Fitur extraction object
ORB = cv2.ORB_create(nfeatures=2000)
DATABASE_DESCRIPTORS = {}

# --- SETUP PATH & KONFIGURASI (bisa dioverride lewat environment) ---
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
SHARED_DIR = os.path.join(BASE_DIR, "..", "api")

def _resolve_asset(local_name, env_key, shared_name=None):
    """Pakai file lokal; jika tidak ada, fallback ke folder ../api."""
    local = os.environ.get(env_key, os.path.join(BASE_DIR, local_name))
    if os.path.exists(local) and (not os.path.isdir(local) or os.listdir(local)):
        return local
    shared = os.path.join(SHARED_DIR, shared_name or local_name)
    if os.path.exists(shared):
        print(f"[INFO] Memakai aset dari folder bersama: {os.path.abspath(shared)}")
        return shared
    return local

MODEL_PATH = _resolve_asset("FSRCNN_x3.pb", "ENGINE_MODEL_PATH")
REF_DIR = _resolve_asset("ref_coins", "ENGINE_REF_DIR")
ENGINE_HOST = os.environ.get("ENGINE_HOST", "0.0.0.0")
ENGINE_PORT = int(os.environ.get("ENGINE_PORT", "5001"))
ENGINE_DEBUG = os.environ.get("ENGINE_DEBUG", "0") == "1"

sr = cv2.dnn_superres.DnnSuperResImpl_create()

# Cek model (hanya disiapkan, dipanggil nanti di fungsi premium)
if os.path.exists(MODEL_PATH):
    try:
        sr.readModel(MODEL_PATH)
        sr.setModel("fsrcnn", 3)
        print("[INFO] Model AI Super Resolution (FSRCNN) SIAP.")
    except Exception as e:
        print(f"[ERROR] Gagal memuat model SR: {e}")
else:
    print(f"[WARNING] File '{MODEL_PATH}' tidak ditemukan! Fitur HD mungkin non-aktif.")

# Metadata Koin
COIN_DB = {
    "100": { "bahan": "Aluminium", "asal": "Bank Indonesia", "tahun": "2016", "sumber": "Ref Image" },
    "200": { "bahan": "Aluminium", "asal": "Bank Indonesia", "tahun": "2016", "sumber": "Ref Image" },
    "500": { "bahan": "Aluminium", "asal": "Bank Indonesia", "tahun": "2016", "sumber": "Ref Image" },
    "1000": { "bahan": "Nikel", "asal": "Bank Indonesia", "tahun": "2010", "sumber": "Ref Image" }
}

def nominal_from_filename(filename):
    """Ambil angka di awal nama file, mis. '1000(1).jpg' -> '1000'."""
    match = re.match(r"^(\d+)", filename)
    return match.group(1) if match else None

def load_references():
    """Memuat gambar referensi koin untuk pencocokan ORB"""
    ref_path = REF_DIR
    if not os.path.exists(ref_path):
        os.makedirs(ref_path)
        print(f"[INFO] Folder '{ref_path}' dibuat. Harap isi dengan 100.jpg, 200.jpg, dst.")
        return

    print("[INFO] Memuat database referensi...")
    for filename in sorted(os.listdir(ref_path)):
        if not filename.lower().endswith(('.png', '.jpg', '.jpeg')):
            continue
        nominal = nominal_from_filename(filename)
        if nominal is None:
            print(f"[WARNING] Lewati file tanpa nominal numerik: {filename}")
            continue
        img = cv2.imread(os.path.join(ref_path, filename), 0)
        if img is None:
            print(f"[WARNING] Gagal membaca file referensi: {filename}")
            continue
        _, des = ORB.detectAndCompute(img, None)
        if des is None:
            print(f"[WARNING] Tidak ada fitur ORB pada referensi: {filename}")
            continue
        DATABASE_DESCRIPTORS.setdefault(nominal, []).append(des)
        print(f"  > Loaded: {filename} -> Rp {nominal}")

    print(f"[INFO] Total nominal referensi: {len(DATABASE_DESCRIPTORS)}")

load_references()

FLANN = cv2.FlannBasedMatcher(
    dict(algorithm=6, table_number=6, key_size=12, multi_probe_level=1),
    dict(checks=50)
)

def match_coin(image, mask):
    """Cocokkan area ber-mask dengan semua referensi. Return (nominal, jumlah good match)."""
    best_nominal, max_matches = 0, 0
    if not DATABASE_DESCRIPTORS:
        return best_nominal, max_matches
    try:
        _, des = ORB.detectAndCompute(image, mask=mask)
        if des is None:
            return best_nominal, max_matches
        for nominal, ref_list in DATABASE_DESCRIPTORS.items():
            for des_ref in ref_list:
                matches = FLANN.knnMatch(des_ref, des, k=2)
                good = sum(
                    1 for pair in matches
                    if len(pair) == 2 and pair[0].distance < 0.75 * pair[1].distance
                )
                if good > max_matches:
                    max_matches = good
                    best_nominal = int(nominal)
    except cv2.error as e:
        print(f"[WARNING] Pencocokan ORB gagal: {e}")
    return best_nominal, max_matches

# ==========================================
# 2. UTILITY FUNCTIONS
# ==========================================
def decode_image(image_data):
    try:
        if image_data.startswith(b'data:image') or image_data.startswith(b'data:application'):
            header, encoded = image_data.split(b',', 1)
            nparr = np.frombuffer(base64.b64decode(encoded), np.uint8)
        else:
            nparr = np.frombuffer(image_data, np.uint8)
        return cv2.imdecode(nparr, cv2.IMREAD_COLOR)
    except Exception:
        return None

def img_to_base64(img):
    _, buffer = cv2.imencode('.jpg', img)
    return f"data:image/jpeg;base64,{base64.b64encode(buffer).decode('utf-8')}"

def klasifikasi_radius(radius):
    if radius < 32: return 100
    elif 32 <= radius < 38: return 200
    elif 38 <= radius < 44: return 500
    elif radius >= 44: return 1000
    return 0

# ==========================================
# 3. ALGORITMA 1: SCAN BIASA (INTEGRASI DARI COLAB)
# ==========================================
def process_biasa(img_input):
    img = img_input.copy()
    output = img.copy()
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    
    # 1. Pre-processing
    blurred = cv2.GaussianBlur(gray, (9, 9), 0)
    
    # 2. Adaptive Threshold
    thresh = cv2.adaptiveThreshold(blurred, 255, 
        cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, 11, 2)
    
    # "Lem" (Closing)
    kernel = np.ones((3,3), np.uint8)
    thresh = cv2.morphologyEx(thresh, cv2.MORPH_CLOSE, kernel, iterations=1)

    # 3. Cari Kontur pakai RETR_LIST
    contours, _ = cv2.findContours(thresh, cv2.RETR_LIST, cv2.CHAIN_APPROX_SIMPLE)

    # --- TAHAP FILTER DUPLIKAT (LOGIKA BARU) ---
    kandidat_koin = []

    for cnt in contours:
        area = cv2.contourArea(cnt)
        if area < 300: continue # Buang noise kecil
        
        ((x, y), radius) = cv2.minEnclosingCircle(cnt)
        x, y, r = int(x), int(y), int(radius)
        
        # Filter Radius (Sesuaikan ukuran untuk Web)
        # Catatan: Di web mungkin gambar di resize, sesuaikan min/max jika perlu
        if r < 15 or r > 200: continue
        
        # Simpan dulu sebagai kandidat: [x, y, radius, contour_object]
        kandidat_koin.append((x, y, r, cnt))

    # URUTKAN dari radius TERBESAR ke terkecil
    kandidat_koin.sort(key=lambda k: k[2], reverse=True)

    final_coins = []
    
    for k in kandidat_koin:
        kx, ky, kr, kcnt = k
        
        # Cek duplikat (lingkaran dalam lingkaran)
        is_duplicate = False
        for saved in final_coins:
            sx, sy, sr, scnt = saved
            jarak = np.sqrt((kx - sx)**2 + (ky - sy)**2)
            
            # Jika jarak dekat (< 50% radius koin besar), anggap itu tekstur dalam koin
            if jarak < sr * 0.5: 
                is_duplicate = True
                break
        
        if not is_duplicate:
            final_coins.append(k)

    # --- PROSES FINALISASI & FORMATTING UNTUK FLASK ---
    rincian = []
    
    for (x_int, y_int, r_int, cnt) in final_coins:
        best_nominal = 0
        max_matches = 0
        match_method = "Radius (Fallback)"

        mask = np.zeros_like(gray)
        cv2.circle(mask, (x_int, y_int), r_int, 255, -1)

        best_nominal, max_matches = match_coin(gray, mask)

        if max_matches >= 4:
            match_method = f"ORB Match ({max_matches})"
        else:
            best_nominal = klasifikasi_radius(r_int)
        
        # Format Data untuk Frontend
        meta = COIN_DB.get(str(best_nominal), {"bahan":"?","tahun":"?","sumber":"-"})
        rincian.append({
            "jenis": f"Rp {best_nominal}", 
            "radius": int(r_int), 
            "nilai": best_nominal, 
            "info": { "sumber": match_method, "bahan": meta['bahan'] }
        })
        
        # Visualisasi
        color = (0, 255, 0) if "ORB" in match_method else (0, 0, 255)
        cv2.circle(output, (x_int, y_int), r_int, color, 2)
        cv2.putText(output, str(best_nominal), (x_int-20, y_int), 
                    cv2.FONT_HERSHEY_SIMPLEX, 0.6, (255,0,0), 2)
            
    return rincian, output, thresh

# ==========================================
# 4. ALGORITMA 2: SCAN PREMIUM (INTEGRASI DARI COLAB)
# ==========================================
def process_premium(img_input):
    # Tahap 1: AI Super Resolution (Internal)
    h, w = img_input.shape[:2]
    img = img_input.copy()
    
    # Hanya jalankan SR jika model ada dan gambar tidak terlalu besar
    if w < 1000 and os.path.exists(MODEL_PATH): 
        try:
            img = sr.upsample(img)
            # Resize balik jika terlalu besar agar server tidak hang
            if img.shape[1] > 1600:
                s = 1600 / img.shape[1]
                img = cv2.resize(img, None, fx=s, fy=s)
        except: pass

    output = img.copy()
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

    # Tahap 2: Adaptive Threshold
    blurred = cv2.GaussianBlur(gray, (5, 5), 0)
    thresh = cv2.adaptiveThreshold(blurred, 255, 
        cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, 11, 2)

    # === [PERBAIKAN UTAMA: FILL CONTOURS] ===
    contours_fill, _ = cv2.findContours(thresh, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    filled_thresh = np.zeros_like(thresh)
    
    for c in contours_fill:
        if cv2.contourArea(c) > 100: 
            cv2.drawContours(filled_thresh, [c], -1, 255, thickness=cv2.FILLED)

    # Tahap 3: Morphology
    kernel = np.ones((3,3), np.uint8)
    closing = cv2.morphologyEx(filled_thresh, cv2.MORPH_CLOSE, kernel, iterations=2)
    sure_bg = cv2.dilate(closing, kernel, iterations=3)

    # Tahap 4: Watershed
    dist_transform = cv2.distanceTransform(closing, cv2.DIST_L2, 5)
    ret, sure_fg = cv2.threshold(dist_transform, 0.4 * dist_transform.max(), 255, 0)
    
    sure_fg = np.uint8(sure_fg)
    unknown = cv2.subtract(sure_bg, sure_fg)
    
    ret, markers = cv2.connectedComponents(sure_fg)
    markers = markers + 1
    markers[unknown == 255] = 0
    
    markers = cv2.watershed(img, markers)

    # Tahap 5: Ekstraksi & Pencocokan
    rincian = []
    unique_markers = np.unique(markers)

    for label in unique_markers:
        if label <= 1: continue 

        mask = np.zeros(gray.shape, dtype="uint8")
        mask[markers == label] = 255
        
        cnts, _ = cv2.findContours(mask.copy(), cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        
        if len(cnts) > 0:
            c = max(cnts, key=cv2.contourArea)
            ((x, y), radius) = cv2.minEnclosingCircle(c)

            if radius < 15: continue

            x_int, y_int, r_int = int(x), int(y), int(radius)
            best_nominal = 0
            max_matches = 0
            match_method = "Radius (Fallback)"
            
            # Radius visualisasi (+2 pixel)
            r_vis = r_int + 2
            
            # Logic ORB
            mask_orb = np.zeros_like(gray)
            cv2.circle(mask_orb, (x_int, y_int), r_int, 255, -1)
            
            try:
                best_nominal, max_matches = match_coin(gray, mask_orb)
            except Exception as e:
                print(f"[WARNING] Pencocokan ORB gagal: {e}")

            if max_matches >= 4:
                match_method = f"Wtr+ORB ({max_matches})"
            else:
                best_nominal = klasifikasi_radius(radius)
                
            # Format Data untuk Frontend
            meta = COIN_DB.get(str(best_nominal), {"bahan":"?","tahun":"?","sumber":"-"})
            rincian.append({
                "jenis": f"Rp {best_nominal}", 
                "radius": int(radius), 
                "nilai": best_nominal, 
                "info": { "sumber": match_method, "bahan": meta['bahan'] }
            })

            # Visualisasi
            color = (0, 255, 0) if max_matches >= 4 else (0, 0, 255)
            cv2.circle(output, (x_int, y_int), r_vis, color, 2)
            cv2.putText(output, str(best_nominal), (x_int-20, y_int),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.6, (255, 0, 0), 2)

    # Return output (filled_thresh agar user bisa lihat prosesnya)
    return rincian, output, filled_thresh

# ==========================================
# 5. API ROUTES
# ==========================================
@app.route('/proses', methods=['POST'])
def api_proses():
    mode = request.form.get('mode', 'biasa')
    img_bytes = None
    
    if 'camera_image' in request.form and request.form['camera_image']:
        img_bytes = request.form['camera_image'].encode('utf-8')
    elif 'file_gambar' in request.files:
        img_bytes = request.files['file_gambar'].read()
        
    if not img_bytes: 
        return jsonify({"status": "gagal", "pesan": "Gambar kosong"}), 400
    
    try:
        img = decode_image(img_bytes)
        if img is None:
            return jsonify({"status": "gagal", "pesan": "File gambar tidak dapat dibaca"}), 400
        
        # Resize Awal (Biar tidak terlalu berat sebelum masuk algoritma)
        h, w = img.shape[:2]
        if w > 1200: img = cv2.resize(img, (1200, int(h * (1200/w))))

        # ROUTING ALGORITMA SESUAI PILIHAN WEB
        if mode == 'premium':
            # Premium sudah include Super Resolution di dalam fungsinya
            data, res_img, dbg_img = process_premium(img)
            mtd = "Scan Premium (SuperRes+Watershed+ORB)"
        else:
            # Biasa (Cepat, tanpa Super Resolution)
            data, res_img, dbg_img = process_biasa(img)
            mtd = "Scan Biasa (Adaptive+Contour+ORB)"
            
        total = sum(x['nilai'] for x in data)
        
        return jsonify({
            "status": "sukses",
            "metode": mtd,
            "total_rupiah": total,
            "jumlah_koin": len(data),
            "data_rinci": data,
            "img_final": img_to_base64(res_img),
            "img_edge": img_to_base64(dbg_img)
        })
    except Exception as e:
        print("ERROR:", str(e))
        return jsonify({"status": "error", "pesan": str(e)}), 500

if __name__ == '__main__':
    app.run(debug=ENGINE_DEBUG, port=ENGINE_PORT, host=ENGINE_HOST)