<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PintuKandangLog;

class KandangController extends Controller
{
    public function index()
    {
        $logs = PintuKandangLog::latest()->take(15)->get();
        $latest = PintuKandangLog::latest()->first();

        // Ambil data jadwal dari tabel jadwal_pintus (buat default jika kosong)
        $jadwal = DB::table('jadwal_pintus')->first();
        if (!$jadwal) {
            DB::table('jadwal_pintus')->insert([
                'waktu_buka'  => '06:00',
                'waktu_tutup' => '18:00',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
            $jadwal = DB::table('jadwal_pintus')->first();
        }

        return view('kandang.dashboard', compact('logs', 'latest', 'jadwal'));
    }

    public function kirimPerintah(Request $request)
    {
        $request->validate([
            'perintah' => 'required|in:BUKA,TUTUP'
        ]);

        $perintah = $request->perintah;
        $statusPintu = ($perintah === 'BUKA') ? 'TERBUKA' : 'TERTUTUP';
        $sudut = ($perintah === 'BUKA') ? 90 : 0;

        PintuKandangLog::create([
            'status_pintu'  => $statusPintu,
            'pintu_sudut'   => $sudut,
            'jarak_sensor'  => 45.0,
            'kondisi_hewan' => 'AMAN',
            'pemicu'        => 'MANUAL_WEB'
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Perintah ' . $perintah . ' berhasil dicatat!'
        ]);
    }

    public function simpanJadwal(Request $request)
    {
        $request->validate([
            'waktu_buka'  => 'required',
            'waktu_tutup' => 'required',
        ]);

        DB::table('jadwal_pintus')->where('id', 1)->update([
            'waktu_buka'  => $request->waktu_buka,
            'waktu_tutup' => $request->waktu_tutup,
            'updated_at'  => now(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Jadwal buka & tutup berhasil disimpan dan dikirim ke alat!'
        ]);
    }

    public function simpanLogOtomatis(Request $request)
    {
        $log = PintuKandangLog::create([
            'status_pintu'  => $request->status_pintu ?? 'TERBUKA',
            'pintu_sudut'   => $request->pintu_sudut ?? 90,
            'jarak_sensor'  => $request->jarak_sensor ?? 45.0,
            'kondisi_hewan' => $request->kondisi_hewan ?? 'AMAN',
            'pemicu'        => $request->pemicu ?? 'JADWAL_RTC'
        ]);

        return response()->json([
            'status' => 'success',
            'data'   => $log
        ]);
    }
}
