import uvicorn
from fastapi import FastAPI, HTTPException, status
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import List
import numpy as np

from app.services.face_recognition_service import FaceRecognitionService
from app.services.liveness_service import LivenessService
from app.config import HOST, PORT

app = FastAPI(
    title="Face Recognition Attendance AI Engine",
    description="Microservice Python untuk mendeteksi wajah, ekstraksi embedding, pencocokan wajah, dan liveness check.",
    version="1.0.0"
)

# Allow browser to call liveness endpoint directly (for lower latency scanning)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:8000", "http://127.0.0.1:8000"],
    allow_methods=["POST", "GET"],
    allow_headers=["Content-Type"],
)

# Initialize services
face_service = FaceRecognitionService()
liveness_service = LivenessService()

# --- Pydantic Schema Models ---

class RegisterFaceRequest(BaseModel):
    image_base64: str

class CandidateModel(BaseModel):
    student_id: int
    embeddings: List[List[float]]

class RecognizeFaceRequest(BaseModel):
    image_base64: str
    candidates: List[CandidateModel]

class LivenessCheckRequest(BaseModel):
    image_base64: str

# --- Endpoints ---

@app.get("/health", status_code=status.HTTP_200_OK)
def health_check():
    """Health check endpoint to monitor service status"""
    return {
        "status": "ok",
        "message": "AI Engine is running and ready."
    }

@app.post("/register-face")
def register_face(request: RegisterFaceRequest):
    """
    Extracts face embedding from base64 image for student registration.
    Returns a 512-dimension normalized vector.
    """
    try:
        # 1. Decode image
        img = face_service.decode_base64(request.image_base64)
        if img is None:
            raise HTTPException(status_code=400, detail="Format gambar tidak valid atau tidak bisa didecode.")
        
        # 2. Get embedding
        embedding = face_service.get_face_embedding(img)
        if embedding is None:
            return {
                "status": "error",
                "message": "Wajah tidak terdeteksi pada gambar. Pastikan posisi wajah tegak dan pencahayaan cukup."
            }
            
        return {
            "status": "success",
            "embedding": embedding
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Terjadi kesalahan internal: {str(e)}")

@app.post("/recognize-face")
def recognize_face(request: RecognizeFaceRequest):
    """
    Compares face embedding from frame image against candidates list.
    """
    try:
        # 1. Decode image
        img = face_service.decode_base64(request.image_base64)
        if img is None:
            raise HTTPException(status_code=400, detail="Format gambar tidak valid.")

        # Convert candidates schema to simple dictionary format
        candidates_list = []
        for candidate in request.candidates:
            candidates_list.append({
                "student_id": candidate.student_id,
                "embeddings": candidate.embeddings
            })

        # 2. Match face
        result = face_service.recognize_face(img, candidates_list)
        return result
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Terjadi kesalahan internal: {str(e)}")

@app.post("/liveness-check")
def liveness_check(request: LivenessCheckRequest):
    """
    Analyzes base64 frame for eye-blinking, smiling, and head movements metrics.
    """
    try:
        # 1. Decode image
        img = face_service.decode_base64(request.image_base64)
        if img is None:
            raise HTTPException(status_code=400, detail="Format gambar tidak valid.")

        # 2. Analyze liveness
        metrics = liveness_service.analyze_frame(img)
        return {
            "status": "success",
            "data": metrics
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Terjadi kesalahan internal: {str(e)}")

if __name__ == "__main__":
    # Run server locally on specified host and port
    uvicorn.run("app.main:app", host=HOST, port=PORT, reload=True)
