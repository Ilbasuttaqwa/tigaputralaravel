<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MonthlyAttendanceReport;
use App\Models\Absensi;
use App\Models\Gudang;
use Carbon\Carbon;

class MonthlyAttendanceReportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $tahun = $request->get('tahun', Carbon::now()->year);
        $bulan = $request->get('bulan', Carbon::now()->month);
        $tipe = $request->get('tipe', 'all');

        // Get real-time data from Absensi table
        $query = Absensi::whereYear('tanggal', $tahun)
                        ->whereMonth('tanggal', $bulan);

        // Filter by tipe if not 'all'
        if ($tipe !== 'all') {
            $query->where('role_karyawan', $tipe);
        }

        // Admin can only see non-mandor employees
        if (auth()->check() && auth()->user()->isAdmin()) {
            $query->where('role_karyawan', '!=', 'mandor');
        }

        $absensis = $query->orderBy('nama_karyawan')->get();

        // Group by employee and calculate statistics
        $reports = $absensis->groupBy(function ($item) {
            return $item->nama_karyawan . '_' . $item->role_karyawan . '_' . $item->source_id;
        })->map(function ($group) use ($tahun, $bulan) {
            $first = $group->first();
            $totalHari = $group->count();
            $totalFull = $group->where('status', 'full')->count();
            $totalSetengah = $group->where('status', 'setengah_hari')->count();
            $totalAbsen = $totalHari - $totalFull - $totalSetengah;
            
            $persentase = $totalHari > 0 ? (($totalFull + $totalSetengah) / $totalHari) * 100 : 0;

            return (object) [
                'nama_karyawan' => $first->nama_karyawan,
                'role_karyawan' => $first->role_karyawan,
                'source_id' => $first->source_id,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'total_hari_kerja' => $totalHari,
                'total_hari_full' => $totalFull,
                'total_hari_setengah' => $totalSetengah,
                'total_hari_absen' => $totalAbsen,
                'persentase_kehadiran' => $persentase,
                'data_absensi' => $group->keyBy('tanggal')->map(function ($item) {
                    return $item->status;
                })->toArray()
            ];
        })->values();

        // Get available years and months for filter from actual data
        $availableYears = Absensi::selectRaw('YEAR(tanggal) as tahun')
                                ->distinct()
                                ->orderBy('tahun')
                                ->pluck('tahun');
        
        $availableMonths = collect([
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ]);

        return view('monthly-attendance-reports.index', compact(
            'reports', 'tahun', 'bulan', 'tipe', 'availableYears', 'availableMonths'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $namaKaryawan = $request->get('nama_karyawan');
        $roleKaryawan = $request->get('role_karyawan');
        $sourceId = $request->get('source_id');
        $tahun = $request->get('tahun', Carbon::now()->year);
        $bulan = $request->get('bulan', Carbon::now()->month);
        
        // Get detailed attendance data for the month from real-time data
        $absensis = Absensi::where('nama_karyawan', $namaKaryawan)
            ->where('role_karyawan', $roleKaryawan)
            ->where('source_id', $sourceId)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->orderBy('tanggal')
            ->get();

        // Create report object for compatibility
        $report = (object) [
            'nama_karyawan' => $namaKaryawan,
            'role_karyawan' => $roleKaryawan,
            'source_id' => $sourceId,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total_hari_kerja' => $absensis->count(),
            'total_hari_full' => $absensis->where('status', 'full')->count(),
            'total_hari_setengah' => $absensis->where('status', 'setengah_hari')->count(),
            'total_hari_absen' => $absensis->count() - $absensis->where('status', 'full')->count() - $absensis->where('status', 'setengah_hari')->count(),
            'persentase_kehadiran' => $absensis->count() > 0 ? (($absensis->where('status', 'full')->count() + $absensis->where('status', 'setengah_hari')->count()) / $absensis->count()) * 100 : 0
        ];

        return view('monthly-attendance-reports.show', compact('report', 'absensis'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(MonthlyAttendanceReport $monthlyAttendanceReport)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MonthlyAttendanceReport $monthlyAttendanceReport)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MonthlyAttendanceReport $monthlyAttendanceReport)
    {
        //
    }

    /**
     * Generate monthly report for specific period
     */
    public function generate(Request $request)
    {
        $tahun = $request->get('tahun', Carbon::now()->year);
        $bulan = $request->get('bulan', Carbon::now()->month);

        // Run the artisan command to generate reports
        \Artisan::call('attendance:generate-monthly-report', [
            'tahun' => $tahun,
            'bulan' => $bulan
        ]);

        return redirect()->route('monthly-attendance-reports.index', [
            'tahun' => $tahun,
            'bulan' => $bulan
        ])->with('success', 'Laporan bulanan berhasil digenerate untuk ' . $this->getMonthName($bulan) . ' ' . $tahun);
    }

    /**
     * Export monthly report to PDF
     */
    public function export(Request $request)
    {
        $tahun = $request->get('tahun', Carbon::now()->year);
        $bulan = $request->get('bulan', Carbon::now()->month);
        $tipe = $request->get('tipe', 'all');

        // Get real-time data from Absensi table
        $query = Absensi::whereYear('tanggal', $tahun)
                        ->whereMonth('tanggal', $bulan);

        // Filter by tipe if not 'all'
        if ($tipe !== 'all') {
            $query->where('role_karyawan', $tipe);
        }

        // Admin can only see non-mandor employees
        if (auth()->check() && auth()->user()->isAdmin()) {
            $query->where('role_karyawan', '!=', 'mandor');
        }

        $absensis = $query->orderBy('nama_karyawan')->get();

        // Group by employee and calculate statistics
        $reports = $absensis->groupBy(function ($item) {
            return $item->nama_karyawan . '_' . $item->role_karyawan . '_' . $item->source_id;
        })->map(function ($group) use ($tahun, $bulan) {
            $first = $group->first();
            $totalHari = $group->count();
            $totalFull = $group->where('status', 'full')->count();
            $totalSetengah = $group->where('status', 'setengah_hari')->count();
            $totalAbsen = $totalHari - $totalFull - $totalSetengah;
            
            $persentase = $totalHari > 0 ? (($totalFull + $totalSetengah) / $totalHari) * 100 : 0;

            return (object) [
                'nama_karyawan' => $first->nama_karyawan,
                'role_karyawan' => $first->role_karyawan,
                'source_id' => $first->source_id,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'total_hari_kerja' => $totalHari,
                'total_hari_full' => $totalFull,
                'total_hari_setengah' => $totalSetengah,
                'total_hari_absen' => $totalAbsen,
                'persentase_kehadiran' => $persentase,
                'data_absensi' => $group->keyBy('tanggal')->map(function ($item) {
                    return $item->status;
                })->toArray()
            ];
        })->values();

        // Here you can implement PDF export using libraries like dompdf or tcpdf
        // For now, we'll return a simple view
        return view('monthly-attendance-reports.export', compact(
            'reports', 'tahun', 'bulan', 'tipe'
        ));
    }

    private function getMonthName($bulan)
    {
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return $bulanNames[$bulan] ?? 'Bulan Tidak Valid';
    }
}