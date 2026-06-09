import base64
import cv2
import numpy as np
from insightface.app import FaceAnalysis
from app.config import SIM_THRESHOLD, INSIGHTFACE_MODEL_PACK

class FaceRecognitionService:
    def __init__(self):
        # Initialize the InsightFace App using CPU execution provider
        # det_size: detection size (640x640 is standard)
        self.app = FaceAnalysis(name=INSIGHTFACE_MODEL_PACK, providers=['CPUExecutionProvider'])
        # ctx_id < 0 means CPU execution.
        self.app.prepare(ctx_id=-1, det_size=(640, 640))
        print("InsightFace models loaded successfully.")

    def decode_base64(self, image_base64: str) -> np.ndarray:
        """Decodes base64 image string to OpenCV BGR image"""
        if "," in image_base64:
            # Strip metadata headers (e.g. data:image/jpeg;base64,)
            image_base64 = image_base64.split(",")[1]
        
        img_data = base64.b64decode(image_base64)
        nparr = np.frombuffer(img_data, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        return img

    def get_face_embedding(self, img: np.ndarray):
        """Detects faces in image and returns the embedding of the largest face"""
        faces = self.app.get(img)
        if not faces:
            return None
        
        # Sort faces by bounding box size to pick the closest/largest face
        faces = sorted(faces, key=lambda x: (x.bbox[2] - x.bbox[0]) * (x.bbox[3] - x.bbox[1]), reverse=True)
        largest_face = faces[0]
        
        # normed_embedding is a 512-dimension normalized float array
        return largest_face.normed_embedding.tolist()

    def compare_embeddings(self, emb1: np.ndarray, emb2: np.ndarray) -> float:
        """Computes cosine similarity between two normalized embedding vectors"""
        # Since InsightFace embeddings are already normalized (norm = 1.0),
        # the cosine similarity is simply the dot product.
        return float(np.dot(emb1, emb2))

    def recognize_face(self, img: np.ndarray, candidates: list):
        """
        Matches an input image against a list of student candidates
        candidates structure:
        [
            {
                "student_id": 1,
                "embeddings": [ [512 floats], [512 floats], ... ]
            },
            ...
        ]
        """
        input_emb = self.get_face_embedding(img)
        if input_emb is None:
            return {"status": "no_face", "message": "Tidak ada wajah terdeteksi."}

        input_emb = np.array(input_emb, dtype=np.float32)
        
        best_match_id = None
        best_score = -1.0

        for candidate in candidates:
            student_id = candidate["student_id"]
            student_embs = candidate["embeddings"]

            # Compare input embedding to all registered embeddings of this student
            for registered_emb_list in student_embs:
                registered_emb = np.array(registered_emb_list, dtype=np.float32)
                similarity = self.compare_embeddings(input_emb, registered_emb)
                
                if similarity > best_score:
                    best_score = similarity
                    best_match_id = student_id

        # Determine if the best match exceeds our matching threshold
        if best_score >= SIM_THRESHOLD:
            return {
                "status": "success",
                "match_found": True,
                "student_id": best_match_id,
                "similarity_score": best_score
            }
        else:
            return {
                "status": "unrecognized",
                "match_found": False,
                "similarity_score": best_score,
                "message": "Wajah tidak cocok dengan data siswa terdaftar."
            }
