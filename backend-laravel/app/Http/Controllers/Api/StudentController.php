<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Helpers\AuditLogHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with(['user', 'kelas', 'faceEmbeddings']);

        if ($request->has('class_id') && !empty($request->class_id)) {
            $query->where('class_id', $request->class_id);
        }

        $students = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $students
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'nis' => 'required|string|unique:students,nis',
            'nama_lengkap' => 'required|string',
            'jenis_kelamin' => 'required|in:L,P',
            'tanggal_lahir' => 'required|date',
            'class_id' => 'required|exists:classes,id',
            'foto' => 'nullable|string', // Support base64 profile photo
        ]);

        $student = DB::transaction(function () use ($validated, $request) {
            // Create user
            $user = User::create([
                'name' => $validated['nama_lengkap'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->assignRole('siswa');

            // Handle Photo upload (Base64 check)
            $photoPath = null;
            if ($request->filled('foto')) {
                $photoPath = $this->uploadBase64Image($request->foto, 'students');
            }

            // Create student
            $student = Student::create([
                'user_id' => $user->id,
                'nis' => $validated['nis'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'class_id' => $validated['class_id'],
                'foto' => $photoPath,
            ]);

            return $student;
        });

        AuditLogHelper::log("Created student profile for: " . $student->nama_lengkap, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Siswa berhasil ditambahkan.',
            'data' => $student->load('user', 'kelas')
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email,' . $student->user_id,
            'password' => 'nullable|string|min:6',
            'nis' => 'required|string|unique:students,nis,' . $student->id,
            'nama_lengkap' => 'required|string',
            'jenis_kelamin' => 'required|in:L,P',
            'tanggal_lahir' => 'required|date',
            'class_id' => 'required|exists:classes,id',
            'foto' => 'nullable|string',
        ]);

        DB::transaction(function () use ($student, $validated, $request) {
            // Update user details
            $user = $student->user;
            $userData = [
                'name' => $validated['nama_lengkap'],
                'email' => $validated['email'],
            ];
            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }
            $user->update($userData);

            // Handle photo update
            $photoPath = $student->foto;
            if ($request->filled('foto')) {
                // Delete old photo if exists
                if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $this->uploadBase64Image($request->foto, 'students');
            }

            // Update student
            $student->update([
                'nis' => $validated['nis'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'class_id' => $validated['class_id'],
                'foto' => $photoPath,
            ]);
        });

        AuditLogHelper::log("Updated student profile for: " . $student->nama_lengkap, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Siswa berhasil diubah.',
            'data' => $student->load('user', 'kelas')
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $name = $student->nama_lengkap;

        DB::transaction(function () use ($student) {
            // Delete photo file from disk if exists
            if ($student->foto && Storage::disk('public')->exists($student->foto)) {
                Storage::disk('public')->delete($student->foto);
            }

            // Delete face embeddings photopath files
            foreach ($student->faceEmbeddings as $embedding) {
                if ($embedding->photo_path && Storage::disk('public')->exists($embedding->photo_path)) {
                    Storage::disk('public')->delete($embedding->photo_path);
                }
            }

            // Cascade delete user
            $user = $student->user;
            if ($user) {
                $user->delete();
            } else {
                $student->delete();
            }
        });

        AuditLogHelper::log("Deleted student profile for: " . $name, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Siswa berhasil dihapus.'
        ]);
    }

    private function uploadBase64Image(string $base64String, string $folder): string
    {
        // Decode base64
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
