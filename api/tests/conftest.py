import os
import sys

API_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
if API_DIR not in sys.path:
    sys.path.insert(0, API_DIR)

os.environ.setdefault("ENGINE_DET_MODEL_PATH", os.path.join(API_DIR, "models", "__missing_detector.onnx"))
os.environ.setdefault("ENGINE_EMBED_MODEL_PATH", os.path.join(API_DIR, "models", "__missing_embedder.onnx"))


import pytest  # noqa: E402


@pytest.fixture(scope="session")
def app_module():
    import app as app_mod
    return app_mod
