<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\AcademicYear;
use App\Models\Teacher;
use App\Models\Kelas;
use App\Helpers\AuditLogHelper;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    // Configure default school times
    private string $lateThresholdTime = '07:15:00';

    public function checkin(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'liveness_score' => 'required|numeric',
            'similarity_score' => 'required|numeric',
            'status_verifikasi' => 'nullable|in:Otomatis,Manual',
            'verified_by' => 'nullable|exists:users,id',
        ]);

        $student = Student::findOrFail($request->student_id);
        $today = Carbon::today()->toDateString();
        $now = Carbon::now();
        $currentTime = $now->toTimeString();

        // 1. Check if active academic year exists
        $academicYear = AcademicYear::where('status_aktif', true)->first();
        if (!$academicYear) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tahun ajaran aktif tidak ditemukan. Silakan hubungi Administrator.'
            ], 422);
        }

        // 2. Check if student already checkin today
        $existingAttendance = Attendance::where('student_id', $student->id)
            ->where('tanggal', $today)
            ->first();

        if ($existingAttendance) {
            return response()->json([
                'status' => 'error',
                'message' => 'Siswa sudah melakukan presensi masuk hari ini.',
                'data' => $existingAttendance
            ], 422);
        }

        // 3. Determine status (Hadir or Terlambat)
        $status = 'Hadir';
        if ($currentTime > $this->lateThresholdTime) {
            $status = 'Terlambat';
        }

        // 4. Create attendance record
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'academic_year_id' => $academicYear->id,
            'class_id' => $student->class_id,
            'tanggal' => $today,
            'jam_masuk' => $currentTime,
            'status' => $status,
        ]);

        // 5. Create log entry
        AttendanceLog::create([
            'student_id' => $student->id,
            'type' => 'masuk',
            'waktu' => $now,
            'liveness_score' => $request->liveness_score,
            'similarity_score' => $request->similarity_score,
            'status_verifikasi' => $request->status_verifikasi ?? 'Otomatis',
            'verified_by' => $request->verified_by ?? ($request->status_verifikasi === 'Manual' ? Auth::id() : null),
        ]);

        AuditLogHelper::log("Student check-in registered: " . $student->nama_lengkap . " ({$status})", $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Presensi masuk berhasil dicatat: ' . ($status === 'Terlambat' ? 'Terlambat' : 'Tepat waktu'),
            'data' => $attendance->load('student')
        ]);
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'liveness_score' => 'required|numeric',
            'similarity_score' => 'required|numeric',
            'status_verifikasi' => 'nullable|in:Otomatis,Manual',
            'verified_by' => 'nullable|exists:users,id',
        ]);

        $student = Student::findOrFail($request->student_id);
        $today = Carbon::today()->toDateString();
        $now = Carbon::now();
        $currentTime = $now->toTimeString();

        // 1. Get today's attendance record
        $attendance = Attendance::where('student_id', $student->id)
            ->where('tanggal', $today)
            ->first();

        if (!$attendance) {
            return response()->json([
                'status' => 'error',
                'message' => 'Siswa belum melakukan presensi masuk hari ini. Silakan masuk terlebih dahulu.'
            ], 422);
        }

        if ($attendance->jam_pulang) {
            return response()->json([
                'status' => 'error',
                'message' => 'Siswa sudah melakukan presensi pulang hari ini.',
                'data' => $attendance
            ], 422);
        }

        // 2. Update jam_pulang
        $attendance->update([
            'jam_pulang' => $currentTime
        ]);

        // 3. Create log entry
        AttendanceLog::create([
            'student_id' => $student->id,
            'type' => 'pulang',
            'waktu' => $now,
            'liveness_score' => $request->liveness_score,
            'similarity_score' => $request->similarity_score,
            'status_verifikasi' => $request->status_verifikasi ?? 'Otomatis',
            'verified_by' => $request->verified_by ?? ($request->status_verifikasi === 'Manual' ? Auth::id() : null),
        ]);

        AuditLogHelper::log("Student check-out registered: " . $student->nama_lengkap, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Presensi pulang berhasil dicatat.',
            'data' => $attendance->load('student')
        ]);
    }

    public function index(Request $request)
    {
        $request->validate([
            'tanggal' => 'nullable|date',
            'class_id' => 'nullable|exists:classes,id',
            'status' => 'nullable|in:Hadir,Sakit,Izin,Alpa,Terlambat',
        ]);

        $tanggal = $request->tanggal ?? Carbon::today()->toDateString();

        $query = Attendance::with(['student.kelas', 'academicYear'])
            ->where('tanggal', $tanggal);

        if ($request->has('class_id') && !empty($request->class_id)) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        $attendances = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $attendances
        ]);
    }

    public function summary(Request $request)
    {
        $request->validate([
            'class_id' => 'nullable|exists:classes,id',
        ]);

        $today = Carbon::today()->toDateString();

        // Today's attendance records
        $attQuery = Attendance::with(['student.kelas'])
            ->where('tanggal', $today)
            ->orderBy('jam_masuk', 'desc');

        if ($request->filled('class_id')) {
            $attQuery->where('class_id', $request->class_id);
        }

        $attendances = $attQuery->get();

        // Total students (per class if filtered)
        $studentQuery = Student::query();
        if ($request->filled('class_id')) {
            $studentQuery->where('class_id', $request->class_id);
        }
        $totalStudents = $studentQuery->count();

        // Count by status
        $countHadir     = $attendances->where('status', 'Hadir')->count();
        $countTerlambat = $attendances->where('status', 'Terlambat')->count();
        $countSakit     = $attendances->where('status', 'Sakit')->count();
        $countIzin      = $attendances->where('status', 'Izin')->count();
        $countBelum     = max(0, $totalStudents - $attendances->count());

        return response()->json([
            'status' => 'success',
            'data' => [
                'tanggal'         => $today,
                'total_students'  => $totalStudents,
                'stats' => [
                    'hadir'     => $countHadir,
                    'terlambat' => $countTerlambat,
                    'sakit'     => $countSakit,
                    'izin'      => $countIzin,
                    'belum'     => $countBelum,
                ],
                'attendances' => $attendances,
            ]
        ]);
    }

    public function reports(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'class_id' => 'nullable|exists:classes,id',
            'student_id' => 'nullable|exists:students,id',
        ]);

        $query = Attendance::with(['student.kelas'])
            ->whereBetween('tanggal', [$request->start_date, $request->end_date]);

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        $reports = $query->orderBy('tanggal', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $reports
        ]);
    }

    public function dashboard(Request $request)
    {
        $today = Carbon::today()->toDateString();

        // Check if user is Guru and load their specific class if so
        $user = $request->user();
        $isGuru = $user->hasRole('guru');
        $classId = null;

        if ($isGuru) {
            $teacher = Teacher::where('user_id', $user->id)->first();
            if ($teacher) {
                $kelas = Kelas::where('teacher_id', $teacher->id)->first();
                if ($kelas) {
                    $classId = $kelas->id;
                }
            }
        }

        // Total Master Counts
        $totalTeachers = Teacher::count();
        $totalClasses = Kelas::count();
        
        if ($classId) {
            $totalStudents = Student::where('class_id', $classId)->count();
        } else {
            $totalStudents = Student::count();
        }

        // Today's Attendance Counts
        $attendanceQuery = Attendance::where('tanggal', $today);
        if ($classId) {
            $attendanceQuery->where('class_id', $classId);
        }
        $todayAttendances = $attendanceQuery->get();

        $countHadir = $todayAttendances->where('status', 'Hadir')->count();
        $countTerlambat = $todayAttendances->where('status', 'Terlambat')->count();
        $countSakit = $todayAttendances->where('status', 'Sakit')->count();
        $countIzin = $todayAttendances->where('status', 'Izin')->count();
        $countAlpa = $totalStudents - $todayAttendances->count();
        if ($countAlpa < 0) $countAlpa = 0; // Safeguard

        // Recent Logs
        $logsQuery = AttendanceLog::with('student.kelas')->latest();
        if ($classId) {
            $logsQuery->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }
        $recentLogs = $logsQuery->limit(10)->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'counts' => [
                    'teachers' => $totalTeachers,
                    'classes' => $totalClasses,
                    'students' => $totalStudents,
                ],
                'attendance_today' => [
                    'hadir' => $countHadir,
                    'terlambat' => $countTerlambat,
                    'sakit' => $countSakit,
                    'izin' => $countIzin,
                    'alpa' => $countAlpa,
                    'total_scan' => $todayAttendances->count(),
                ],
                'recent_logs' => $recentLogs
            ]
        ]);
    }

    // Manual verification of attendance (e.g. if camera fails or student brings permission slip)
    public function manualVerification(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'status' => 'required|in:Hadir,Sakit,Izin,Alpa,Terlambat',
            'tanggal' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $student = Student::findOrFail($request->student_id);
        $academicYear = AcademicYear::where('status_aktif', true)->first();

        if (!$academicYear) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tahun ajaran aktif tidak ditemukan.'
            ], 422);
        }

        $attendance = Attendance::updateOrCreate(
            [
                'student_id' => $student->id,
                'tanggal' => $request->tanggal,
            ],
            [
                'academic_year_id' => $academicYear->id,
                'class_id' => $student->class_id,
                'jam_masuk' => $request->status === 'Hadir' || $request->status === 'Terlambat' ? Carbon::now()->toTimeString() : '00:00:00',
                'status' => $request->status,
            ]
        );

        // Log the manual override
        AttendanceLog::create([
            'student_id' => $student->id,
            'type' => 'masuk',
            'waktu' => Carbon::now(),
            'liveness_score' => 1.0,
            'similarity_score' => 1.0,
            'status_verifikasi' => 'Manual',
            'verified_by' => Auth::id(),
        ]);

        AuditLogHelper::log("Manual attendance verification: " . $student->nama_lengkap . " as " . $request->status, $request);

        return response()->json([
            'status' => 'success',
            'message' => 'Absensi berhasil diverifikasi secara manual.',
            'data' => $attendance
        ]);
    }

    /**
     * Delete an attendance record (admin only).
     * Also removes related AttendanceLog entries.
     */
    public function destroy(int $id)
    {
        $attendance = Attendance::with('student')->findOrFail($id);

        $studentName = optional($attendance->student)->nama_lengkap ?? 'Unknown';
        $tanggal     = $attendance->tanggal;

        // Remove all related logs for this student on this date
        AttendanceLog::where('student_id', $attendance->student_id)
            ->whereDate('waktu', $tanggal)
            ->delete();

        // Remove the attendance record itself
        $attendance->delete();

        AuditLogHelper::log(
            "Attendance record deleted: {$studentName} on {$tanggal}",
            request()
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Data absensi {$studentName} pada tanggal {$tanggal} berhasil dihapus.",
        ]);
    }
}
