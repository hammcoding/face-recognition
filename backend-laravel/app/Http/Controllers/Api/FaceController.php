<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\FaceEmbedding;
use App\Helpers\AuditLogHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FaceController extends Controller
{
    private string $aiEngineUrl;

    public function __construct()
    {
        $this->aiEngineUrl = env('AI_ENGINE_URL', 'http://localhost:8001');
    }

    public function register(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'photos' => 'required|array|min:1',
            'photos.*' => 'required|string', // Base64 images
        ]);

        $student = Student::findOrFail($request->student_id);
        $photos = $request->photos;
        $embeddingsSaved = 0;

        // Clean existing embeddings for this student to re-register
        foreach ($student->faceEmbeddings as $oldEmbedding) {
            if ($oldEmbedding->photo_path && Storage::disk('public')->exists($oldEmbedding->photo_path)) {
                Storage::disk('public')->delete($oldEmbedding->photo_path);
            }
            $oldEmbedding->delete();
        }

        foreach ($photos as $index => $base64Photo) {
            // 1. Save photo to disk
            $photoPath = $this->uploadBase64Image($base64Photo, 'embeddings/' . $student->id);

            // 2. Call FastAPI AI Engine to get face embedding
            try {
                $response = Http::timeout(15)->post($this->aiEngineUrl . '/register-face', [
                    'image_base64' => $base64Photo
                ]);

                if ($response->successful()) {
                    $result = $response->json();
                    
                    if (isset($result['status']) && $result['status'] === 'success') {
                        $embedding = $result['embedding'];

                        // 3. Save to database
                        FaceEmbedding::create([
                            'student_id' => $student->id,
                            'photo_path' => $photoPath,
                            'embedding' => $embedding
                        ]);

                        $embeddingsSaved++;
                    } else {
                        // Cleanup saved image if embedding failed
                        Storage::disk('public')->delete($photoPath);
                    }
                } else {
                    Storage::disk('public')->delete($photoPath);
                }
            } catch (\Exception $e) {
                Storage::disk('public')->delete($photoPath);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal menghubungi AI Engine: ' . $e->getMessage()
                ], 500);
            }
        }

        if ($embeddingsSaved < 1) {
            return response()->json([
                'status' => 'error',
                'message' => "Gagal mengekstrak wajah dari foto. Pastikan wajah terlihat jelas dan tidak buram."
            ], 422);
        }

        AuditLogHelper::log("Registered face embedding for student: " . $student->nama_lengkap, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi wajah berhasil. 1 foto wajah telah terdaftar.'
        ]);
    }

    public function recognize(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'photo' => 'required|string', // Base64 frame
        ]);

        // 1. Get all students in the class with their face embeddings
        $students = Student::where('class_id', $request->class_id)
            ->with('faceEmbeddings')
            ->get();

        $candidates = [];
        foreach ($students as $student) {
            $embeddingsList = [];
            foreach ($student->faceEmbeddings as $face) {
                $embeddingsList[] = $face->embedding;
            }

            if (!empty($embeddingsList)) {
                $candidates[] = [
                    'student_id' => $student->id,
                    'embeddings' => $embeddingsList
                ];
            }
        }

        if (empty($candidates)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data wajah siswa terdaftar untuk kelas ini.'
            ], 422);
        }

        // 2. Call FastAPI AI Engine to perform comparison
        try {
            $response = Http::timeout(10)->post($this->aiEngineUrl . '/recognize-face', [
                'image_base64' => $request->photo,
                'candidates' => $candidates
            ]);

            if ($response->successful()) {
                $result = $response->json();
                if (isset($result['status']) && $result['status'] === 'success' && isset($result['student_id'])) {
                    $matchedStudent = Student::find($result['student_id']);
                    if ($matchedStudent) {
                        $result['student_name'] = $matchedStudent->nama_lengkap;
                    }
                }
                return response()->json($result);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'AI Engine mengembalikan respon tidak valid.'
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghubungi AI Engine: ' . $e->getMessage()
            ], 500);
        }
    }

    public function liveness(Request $request)
    {
        $request->validate([
            'photo' => 'required|string', // Base64 image
        ]);

        try {
            // Strip data:image/jpeg;base64, prefix if present
            $base64Photo = $request->photo;
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Photo)) {
                $base64Photo = substr($base64Photo, strpos($base64Photo, ',') + 1);
            }

            $response = Http::timeout(10)->post($this->aiEngineUrl . '/liveness-check', [
                'image_base64' => $base64Photo
            ]);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'status' => 'error',
                'message' => 'AI Engine mengembalikan respon tidak valid.'
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghubungi AI Engine: ' . $e->getMessage()
            ], 500);
        }
    }


    private function uploadBase64Image(string $base64String, string $folder): string
    {
        if (preg_match('/^data:image\/(\w+);base64,/', $base64String, $type)) {
            $base64String = substr($base64String, strpos($base64String, ',') + 1);
            $ext = strtolower($type[1]);
        } else {
            $ext = 'jpg';
        }

        $image = base64_decode($base64String);
        $fileName = Str::random(40) . '.' . $ext;
        $path = $folder . '/' . $fileName;

        Storage::disk('public')->put($path, $image);

        return $path;
    }
}
