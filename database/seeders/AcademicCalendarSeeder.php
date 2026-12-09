<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AcademicCalendarSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        $events = [

            // =====================================
            // SEMESTER GASAL TA 2026/2027
            // =====================================

            ['Batas Akhir Pengumpulan Kurikulum Baru Tahun 2025', '2026-07-16', null, 'PIC: Kaprodi'],

            ['Pengecekan Kesesuaian Kode dan Mata Kuliah, Penerbitan Berita Acara Penyerahan Kurikulum, serta Penginputan Kode dan Mata Kuliah pada Sistem', '2026-07-17', '2026-07-28', 'PIC: BAAK'],

            ['Penyesuaian Jadwal dan Mapping Kelas', '2026-08-03', '2026-08-15', 'PIC: Kaprodi, BAAK. Keterangan: Kaprodi memetakan dosen pengampu mata kuliah tanggal 3-8 Agustus 2026.'],

            ['Screening Data Mahasiswa KIP (On Going)', '2026-08-10', '2026-08-21', 'PIC: KIP-K'],

            ['Pengumpulan Data untuk Assessment Portofolio', '2026-08-13', '2026-08-31', 'PIC: Dosen'],

            ['Daftar Ulang Mahasiswa Baru Semester Gasal', '2026-08-20', '2026-08-22', 'PIC: EE'],

            ['Pengajuan Cuti Akademik', '2026-08-31', '2026-09-12', 'PIC: Mahasiswa, PA, Kaprodi'],

            ['Pengisian KRS Online dan Bimbingan Akademik Semester Gasal', '2026-08-31', '2026-09-12', 'PIC: Mahasiswa Aktif, PA. Keterangan: KRS mahasiswa KIP tanggal 31 Agustus - 5 September 2026.'],

            ['Pelaksanaan Audit / Penilaian Assessment Portofolio', '2026-09-01', '2026-09-11', 'PIC: Tim Auditor / Penjaminan Mutu Internal'],

            ['Pelaksanaan PKKMB / PBAK (Pengenalan Kampus)', '2026-09-07', '2026-09-12', 'PIC: Mahasiswa Baru, SCD'],

            ['Screening untuk Penentuan Sifat Ujian, Input Komponen Penilaian, Input RPS pada Sistem', '2026-09-07', '2026-09-12', 'PIC: Dosen, Exam'],

            ['Awal Perkuliahan Semester Gasal TA 2026/2027', '2026-09-14', null, 'Keterangan: Minggu ke-1 Perkuliahan'],

            ['Pelaporan Checkpoint 1 (Data KIP-K On Going)', '2026-09-19', null, 'PIC: BAAK dan Tim KIP-K'],

            ['Masa Batal Tambah KRS', '2026-09-21', '2026-09-26', 'PIC: Mahasiswa Aktif, PA. Keterangan: Minggu ke-2 Perkuliahan'],

            ['Pelaksanaan Audit Mutu Internal (AMI) Semester Gasal', '2026-09-21', '2026-09-25', 'PIC: Tim Auditor / Penjaminan Mutu Internal'],

            ['Cut Off Pendaftaran dan Penerimaan Mahasiswa Baru Periode Semester Ganjil TA 2026/2027', '2026-09-26', null, 'PIC: BAAK, PMB'],

            ['Pelaporan Checkpoint 2 (ALL Data)', '2026-10-03', null, 'PIC: BAAK'],

            ['Pembuatan dan Pemetaan Jadwal UTS serta Pengumpulan dan Validasi Soal UTS', '2026-10-12', '2026-10-21', 'PIC: Exam, Dosen, Program Studi. Keterangan: Pembuatan dan pemetaan jadwal UTS tanggal 12-14 Oktober 2026.'],

            ['Rapat Internal Program Studi - Evaluasi Kehadiran Mahasiswa (Pertemuan 1-5)', '2026-10-19', '2026-10-21', 'PIC: Program Studi'],

            ['Pengumpulan Berkas Sidang Gelombang 1 (Pertengahan Semester)', '2026-10-19', '2026-10-31', 'PIC: Mahasiswa'],

            ['Pengumuman Lolos Berkas Sidang Gelombang 1 dan Pengumuman Jadwal Sidang Gelombang 1', '2026-11-02', '2026-11-07', 'PIC: BAAK'],

            ['Pelaksanaan Ujian Tengah Semester (UTS)', '2026-11-02', '2026-11-07', 'PIC: Exam, Dosen. Keterangan: Minggu ke-8'],

            ['Pelaksanaan Sidang Gelombang 1 (Pertengahan Semester)', '2026-11-09', '2026-11-14', 'PIC: BAAK, Keuangan, Program Studi'],

            ['Batas Input Penilaian Periode Ke-1', '2026-11-09', '2026-11-21', 'PIC: Dosen Pengampu'],

            ['Rapat Internal Prodi - Pembahasan Penilaian Periode Ke-1', '2026-11-23', '2026-11-25', 'PIC: Program Studi'],

            ['Rapat Senat Periode Ke-1 - Monitoring dan Evaluasi Kehadiran Mahasiswa serta Monitoring Penilaian Periode Ke-1', '2026-11-26', '2026-11-27', 'PIC: Senat Akademik'],

            ['Pembuatan dan Pemetaan Jadwal UAS serta Pengumpulan dan Validasi Soal UAS', '2026-11-28', '2026-12-09', 'PIC: Exam, Dosen, Program Studi. Keterangan: Pembuatan dan pemetaan jadwal UAS tanggal 28-30 November 2026.'],

            ['Pengumpulan Berkas Sidang Gelombang 2 (Proposal Skripsi / Proposal Tesis / Skripsi / Tesis)', '2026-12-14', '2027-01-09', 'PIC: Mahasiswa'],

            ['Minggu Tenang Perkuliahan Semester Gasal', '2026-12-28', '2027-01-02', null],

            ['Pelaksanaan Ujian Akhir Semester (UAS)', '2027-01-06', '2027-01-16', 'PIC: Exam, Dosen, Program Studi. Keterangan: UAS Tertulis tanggal 6-11 Januari 2027; UAS Project tanggal 13-16 Januari 2027.'],

            ['Pengumuman Lolos Berkas Sidang Gelombang 2', '2027-01-12', '2027-01-13', 'PIC: BAAK'],

            ['Pengumuman Jadwal Sidang Gelombang 2', '2027-01-14', '2027-01-15', 'PIC: BAAK'],

            ['Pelaksanaan Sidang Gelombang 2', '2027-01-18', '2027-01-30', 'PIC: BAAK, Keuangan, Program Studi'],

            ['Batas Input Penilaian Periode Ke-2', '2027-01-18', '2027-02-06', 'PIC: Dosen Pengampu'],

            ['Pembekasan Sidang Ulang Gelombang 2', '2027-02-01', '2027-02-03', 'PIC: Mahasiswa'],

            ['Sidang MBKM / Magang', '2027-02-01', '2027-02-05', 'PIC: Program Studi'],

            ['Pengumuman Lolos Berkas dan Jadwal Sidang Ulang Gelombang 2', '2027-02-05', '2027-02-06', 'PIC: BAAK'],

            ['Pelaksanaan Sidang Ulang Gelombang 2', '2027-02-08', '2027-02-10', 'PIC: BAAK, Keuangan, Program Studi'],

            ['Rapat Internal Program Studi - Pembahasan Penilaian Periode Ke-2', '2027-02-11', '2027-02-12', 'PIC: Program Studi'],

            ['Rapat Senat - Monitoring Penilaian Periode Ke-2 dan Pembahasan Yudisium Semester Ganjil TA 2026/2027', '2027-02-16', '2027-02-17', 'PIC: Senat Akademik'],

            ['Batas Akhir Pengisian Clearance Kelulusan', '2027-02-17', null, 'PIC: Mahasiswa'],

            ['Yudisium Semester Gasal 2026/2027', '2027-02-19', null, 'PIC: Exam'],

            ['Kartu Hasil Studi (KHS) Rilis', '2027-02-22', null, 'PIC: BAAK'],

            // =====================================
            // SEMESTER GENAP TA 2026/2027
            // =====================================

            ['Pengumpulan Data untuk Assessment Portofolio', '2027-02-22', '2027-03-05', 'PIC: Dosen'],

            ['Daftar Ulang Mahasiswa Baru Semester Genap', '2027-02-25', '2027-02-27', 'PIC: EE'],

            ['Penyesuaian Jadwal dan Mapping Kelas', '2027-02-15', '2027-02-27', 'PIC: Kaprodi, BAAK'],

            ['Screening Data Mahasiswa KIP (On Going)', '2027-02-18', '2027-02-19', 'PIC: KIP-K'],

            ['Pelaksanaan Audit / Penilaian Assessment Portofolio', '2027-03-08', '2027-03-19', 'PIC: Tim Auditor / Penjaminan Mutu Internal'],

            ['Pengajuan Cuti Akademik', '2027-03-01', '2027-03-20', 'PIC: Mahasiswa, PA, Kaprodi'],

            ['Pengisian KRS Online dan Bimbingan Akademik Semester Genap', '2027-03-01', '2027-03-20', 'PIC: Mahasiswa Aktif, PA. Keterangan: KRS mahasiswa KIP tanggal 1-6 Maret 2027.'],

            ['Pelaporan Checkpoint 1 (Data KIP-K On Going)', '2027-03-15', '2027-03-17', 'PIC: BAAK dan KIP-K'],

            ['Pelaksanaan PKKMB / PBAK (Pengenalan Kampus)', '2027-03-15', '2027-03-20', 'PIC: Mahasiswa Baru, SCD'],

            ['Screening Dosen untuk Penentuan Sifat Ujian, Input Komponen Penilaian, Input RPS pada Sistem', '2027-03-15', '2027-03-20', 'PIC: Dosen, Exam'],

            ['Awal Perkuliahan Semester Genap TA 2026/2027', '2027-03-22', null, 'Keterangan: Minggu ke-1 Perkuliahan'],

            ['Cut Off Pendaftaran dan Penerimaan Mahasiswa Baru Semester Genap TA 2026/2027', '2027-03-27', null, 'PIC: BAAK, PMB'],

            ['Masa Batal Tambah KRS (Minggu ke-2)', '2027-03-29', '2027-04-03', 'Keterangan: Minggu ke-2 Perkuliahan'],

            ['Pelaporan Checkpoint 2 (ALL Data)', '2027-04-10', null, 'PIC: BAAK'],

            ['Pembuatan dan Pemetaan Jadwal UTS serta Pengumpulan dan Validasi Soal UTS', '2027-04-12', '2027-04-21', 'PIC: Exam, Dosen, Program Studi. Keterangan: Pembuatan dan pemetaan jadwal UTS tanggal 12-14 April 2027.'],

            ['Rapat Internal Program Studi - Evaluasi Kehadiran Mahasiswa (Pertemuan 1-5)', '2027-04-19', '2027-04-21', 'PIC: Program Studi'],

            ['Pengumpulan Berkas Sidang Gelombang 1 (Pertengahan Semester)', '2027-04-19', '2027-05-04', 'PIC: Mahasiswa'],

            ['Pengumuman Lolos Berkas Sidang Gelombang 1 dan Pengumuman Jadwal Sidang Gelombang 1', '2027-05-05', '2027-05-08', 'PIC: BAAK. Keterangan: Pengumuman lolos berkas sidang tanggal 10-12 Mei 2027.'],

            ['Pelaksanaan Ujian Tengah Semester (UTS)', '2027-05-10', '2027-05-15', 'PIC: Exam, Dosen'],

            ['Pelaksanaan Sidang Gelombang 1', '2027-05-17', '2027-05-22', 'PIC: BAAK, Keuangan, Program Studi'],

            ['Batas Input Penilaian Periode Ke-1', '2027-05-17', '2027-05-29', 'PIC: Dosen'],

            ['Rapat Internal Prodi - Pembahasan Penilaian Periode Ke-1', '2027-05-31', '2027-06-02', 'PIC: Program Studi'],

            ['Rapat Senat Periode Ke-1 - Monitoring dan Evaluasi Kehadiran Mahasiswa serta Monitoring Penilaian Periode Ke-1', '2027-06-03', '2027-06-04', 'PIC: Senat Akademik'],

            ['Pembuatan dan Pemetaan Jadwal UAS serta Pengumpulan dan Validasi Soal UAS', '2027-06-07', '2027-06-15', 'PIC: Exam, Dosen, Program Studi'],

            ['Pengumpulan Berkas Sidang Gelombang 2 (Proposal Skripsi / Proposal Tesis / Skripsi / Tesis)', '2027-06-14', '2027-06-26', 'PIC: Mahasiswa'],

            ['Pengumuman Lolos Berkas Sidang Gelombang 2 dan Pengumuman Jadwal Sidang Gelombang 2', '2027-06-28', '2027-06-30', 'PIC: BAAK'],

            ['Minggu Tenang Perkuliahan Semester Genap', '2027-07-05', '2027-07-10', null],

            ['Pelaksanaan Ujian Akhir Semester (UAS)', '2027-07-12', '2027-07-24', 'PIC: Exam, Dosen, Program Studi. Keterangan: UAS Tertulis tanggal 12-17 Juli 2027; UAS Project tanggal 19-24 Juli 2027.'],

            ['Pelaksanaan Sidang Gelombang 2', '2027-07-26', '2027-08-07', 'PIC: BAAK, Keuangan, Program Studi'],

            ['Batas Input Nilai Periode Ke-2', '2027-07-26', '2027-08-14', 'PIC: Dosen'],

            ['Pembekasan Sidang Ulang Gelombang 2', '2027-08-09', '2027-08-11', 'PIC: Mahasiswa'],

            ['Sidang MBKM / Magang', '2027-08-09', '2027-08-11', 'PIC: Program Studi'],

            ['Pengumuman Lolos Berkas dan Jadwal Sidang Ulang Gelombang 2', '2027-08-12', '2027-08-14', 'PIC: BAAK'],

            ['Pelaksanaan Sidang Ulang Gelombang 2', '2027-08-18', '2027-08-20', 'PIC: BAAK, Keuangan, Program Studi'],

            ['Rapat Internal Prodi - Pembahasan Nilai Periode Ke-2', '2027-08-23', '2027-08-24', 'PIC: Program Studi'],

            ['Batas Akhir Pengisian Clearance Kelulusan', '2027-08-24', null, 'PIC: Mahasiswa'],

            ['Rapat Senat - Monitoring Pembahasan Nilai Periode Ke-2 dan Pembahasan Yudisium Semester Genap TA 2026/2027', '2027-08-25', null, 'PIC: Senat Akademik'],

            ['Yudisium Semester Genap 2026/2027', '2027-08-26', null, 'PIC: Exam'],

            ['Kartu Hasil Studi (KHS) Rilis', '2027-08-27', null, 'PIC: BAAK'],
        ];

        foreach ($events as $event) {
            DB::table('academic_calendars')->updateOrInsert(
                [
                    'title' => $event[0],
                    'start_date' => $event[1],
                ],
                [
                    'end_date' => $event[2],
                    'detail' => $event[3],
                    'created_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
