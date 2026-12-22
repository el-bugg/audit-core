import json
import os

DEFAULT_CATALOG_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "catalog")
DEFAULT_IMAGES_DIR = os.path.join(DEFAULT_CATALOG_DIR, "images")
VALID_JENIS = ("beredar", "langka")


class Coin:
    def __init__(self, data):
        self.id = data["id"]
        self.negara = data["negara"]
        self.mata_uang = data["mata_uang"]
        self.nominal = int(data["nominal"])
        self.tahun = data.get("tahun")
        self.jenis = data["jenis"]
        self.bahan = data.get("bahan")
        self.nama = data.get("nama") or f"{self.mata_uang} {self.nominal}"
        self.gambar = list(data.get("gambar", []))


class Catalog:
    def __init__(self, coins=None, base_dir=DEFAULT_IMAGES_DIR):
        self.coins = coins or {}
        self.base_dir = base_dir

    def get(self, coin_id):
        return self.coins.get(coin_id)

    def entries(self):
        return list(self.coins.values())

    def image_path(self, coin):
        return [os.path.join(self.base_dir, g) for g in coin.gambar]


def _validate_entry(entry, base_dir, seen):
    if not isinstance(entry, dict):
        return None, "entri bukan objek"
    coin_id = entry.get("id")
    if not isinstance(coin_id, str) or not coin_id.strip():
        return None, "id kosong"
    if coin_id in seen:
        return None, f"id duplikat: {coin_id}"
    if entry.get("jenis") not in VALID_JENIS:
        return None, f"jenis tidak valid: {entry.get('jenis')}"
    for key in ("negara", "mata_uang"):
        if not isinstance(entry.get(key), str) or not entry[key].strip():
            return None, f"{key} kosong"
    nominal = entry.get("nominal")
    if not isinstance(nominal, (int, float)) or isinstance(nominal, bool) or int(nominal) <= 0:
        return None, "nominal tidak valid"
    gambar = entry.get("gambar")
    if not isinstance(gambar, list) or not gambar:
        return None, "gambar kosong"
    for g in gambar:
        if not isinstance(g, str) or not os.path.isfile(os.path.join(base_dir, g)):
            return None, f"gambar tidak ditemukan: {g}"
    return Coin(entry), None


def load_catalog(catalog_dir=None):
    catalog_dir = catalog_dir or os.environ.get("ENGINE_CATALOG_DIR", DEFAULT_CATALOG_DIR)
    image_dir = os.path.join(catalog_dir, "images")
    path = os.path.join(catalog_dir, "coins.json")
    coins = {}
    try:
        with open(path, "r", encoding="utf-8") as f:
            raw = json.load(f)
    except (OSError, ValueError) as e:
        print(f"[WARNING] Katalog tidak dapat dimuat ({path}): {e}")
        return Catalog(coins, image_dir)

    entries = raw.get("koin", []) if isinstance(raw, dict) else []
    if not isinstance(entries, list):
        entries = []
    for entry in entries:
        coin, err = _validate_entry(entry, image_dir, coins)
        if err:
            print(f"[WARNING] Entri katalog dilewati: {err}")
            continue
        coins[coin.id] = coin
    print(f"[INFO] Katalog dimuat: {len(coins)} koin dari {len(entries)} entri")
    return Catalog(coins, image_dir)
