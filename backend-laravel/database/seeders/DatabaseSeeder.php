<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\AcademicYear;
use App\Models\Teacher;
use App\Models\Kelas;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Run Roles and Permissions Seeder
        $this->call(RolesAndPermissionsSeeder::class);

        // 2. Create Administrator User
        $adminUser = User::create([
            'name' => 'Administrator',
            'email' => 'admin@admin.com',
            'password' => Hash::make('password'),
        ]);
        $adminUser->assignRole('admin');

        // 3. Create Academic Years
        $ay1 = AcademicYear::create([
            'nama_tahun_ajaran' => '2025/2026 - Ganjil',
            'status_aktif' => true,
        ]);
        AcademicYear::create([
            'nama_tahun_ajaran' => '2025/2026 - Genap',
            'status_aktif' => false,
        ]);

        // 4. Create Teacher Users and Teachers (Only 1 Teacher)
        $teacherUser1 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@guru.com',
            'password' => Hash::make('password'),
        ]);
        $teacherUser1->assignRole('guru');

        $teacher1 = Teacher::create([
            'user_id' => $teacherUser1->id,
            'nip' => '198001012005011001',
            'nama' => 'Budi Santoso, S.Pd.',
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Merdeka No. 10, Kota Bandung',
        ]);

        // 5. Create Classes (Only 1 Class: Kelas 6)
        $class6 = Kelas::create([
            'nama_kelas' => 'Kelas 6',
            'teacher_id' => $teacher1->id,
        ]);

        // 6. Create Students (All enrolled in Kelas 6)
        $studentsData = [
            [
                'nis' => '26001',
                'nama_lengkap' => 'Andi Pratama',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2014-05-15',
                'class_id' => $class6->id,
            ],
            [
                'nis' => '26002',
                'nama_lengkap' => 'Bella Saputri',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '2014-08-20',
                'class_id' => $class6->id,
            ],
            [
                'nis' => '26003',
                'nama_lengkap' => 'Citra Lestari',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '2014-03-10',
                'class_id' => $class6->id,
            ],
            [
                'nis' => '26004',
                'nama_lengkap' => 'Dodi Hermawan',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2014-06-05',
                'class_id' => $class6->id,
            ],
        ];

        foreach ($studentsData as $data) {
            $studentUser = User::create([
                'name' => $data['nama_lengkap'],
                'email' => strtolower(str_replace(' ', '', $data['nama_lengkap'])) . '@siswa.com',
                'password' => Hash::make('password'),
            ]);
            $studentUser->assignRole('siswa');

            Student::create([
                'user_id' => $studentUser->id,
                'nis' => $data['nis'],
                'nama_lengkap' => $data['nama_lengkap'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'class_id' => $data['class_id'],
                'foto' => null,
            ]);
        }
    }
}
