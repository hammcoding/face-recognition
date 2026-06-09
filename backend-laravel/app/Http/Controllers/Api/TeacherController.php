<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Helpers\AuditLogHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TeacherController extends Controller
{
    public function index()
    {
        $teachers = Teacher::with('user', 'kelas')->get();

        return response()->json([
            'status' => 'success',
            'data' => $teachers
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'nip' => 'required|string|unique:teachers,nip',
            'nama' => 'required|string',
            'jenis_kelamin' => 'required|in:L,P',
            'no_hp' => 'required|string',
            'alamat' => 'required|string',
        ]);

        $teacher = DB::transaction(function () use ($validated, $request) {
            // Create user
            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->assignRole('guru');

            // Create teacher profile
            $teacher = Teacher::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'no_hp' => $validated['no_hp'],
                'alamat' => $validated['alamat'],
            ]);

            return $teacher;
        });

        AuditLogHelper::log("Created teacher profile for: " . $teacher->nama, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Guru berhasil ditambahkan.',
            'data' => $teacher->load('user')
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email,' . $teacher->user_id,
            'password' => 'nullable|string|min:6',
            'nip' => 'required|string|unique:teachers,nip,' . $teacher->id,
            'nama' => 'required|string',
            'jenis_kelamin' => 'required|in:L,P',
            'no_hp' => 'required|string',
            'alamat' => 'required|string',
        ]);

        DB::transaction(function () use ($teacher, $validated) {
            // Update user account details
            $user = $teacher->user;
            $userData = [
                'name' => $validated['nama'],
                'email' => $validated['email'],
            ];
            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }
            $user->update($userData);

            // Update teacher profile details
            $teacher->update([
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'no_hp' => $validated['no_hp'],
                'alamat' => $validated['alamat'],
            ]);
        });

        AuditLogHelper::log("Updated teacher profile for: " . $teacher->nama, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Guru berhasil diubah.',
            'data' => $teacher->load('user')
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);
        $name = $teacher->nama;

        DB::transaction(function () use ($teacher) {
            // Deleting the user automatically deletes the teacher due to CASCADE foreign key
            $user = $teacher->user;
            if ($user) {
                $user->delete();
            } else {
                $teacher->delete();
            }
        });

        AuditLogHelper::log("Deleted teacher profile for: " . $name, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Data Guru berhasil dihapus.'
        ]);
    }
}
