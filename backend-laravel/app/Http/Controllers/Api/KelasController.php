<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Helpers\AuditLogHelper;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    public function index()
    {
        $classes = Kelas::with('teacher')->get();

        return response()->json([
            'status' => 'success',
            'data' => $classes
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|unique:classes,nama_kelas',
            'teacher_id' => 'required|exists:teachers,id',
        ]);

        $kelas = Kelas::create($validated);

        AuditLogHelper::log("Created class: " . $kelas->nama_kelas, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Kelas berhasil dibuat.',
            'data' => $kelas->load('teacher')
        ], 201);
    }
}
