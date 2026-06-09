import os
from dotenv import load_dotenv

load_dotenv()

# Server configurations
HOST = os.getenv("HOST", "127.0.0.1")
PORT = int(os.getenv("PORT", 8001))

# AI Models configurations
# similarity matching threshold (cosine similarity)
SIM_THRESHOLD = float(os.getenv("SIM_THRESHOLD", 0.60))

# InsightFace configuration
# buffalo_l is the high accuracy model pack (about 300MB)
INSIGHTFACE_MODEL_PACK = os.getenv("INSIGHTFACE_MODEL_PACK", "buffalo_l")
