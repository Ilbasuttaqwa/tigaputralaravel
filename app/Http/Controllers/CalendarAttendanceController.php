<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CalendarAttendance;
use App\Models\Employee;
use App\Models\Gudang;
use App\Models\Mandor;
use App\Models\Absensi;
use Carbon\Carbon;

class CalendarAttendanceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Validate and get parameters
        $tahun = $request->get('tahun', Carbon::now()->year);
        $bulan = $request->get('bulan', Carbon::now()->month);
        $tipe = $request->get('tipe', 'all');
        
        // Validate year range
        if ($tahun < 2020 || $tahun > 2030) {
            $tahun = Carbon::now()->year;
        }
        
        // Validate month range
        if ($bulan < 1 || $bulan > 12) {
            $bulan = Carbon::now()->month;
        }

        // Get real-time attendance data from Absensi table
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

        // Group by employee and create attendance data
        $attendances = $absensis->groupBy(function ($item) {
            return $item->nama_karyawan . '_' . $item->role_karyawan . '_' . $item->source_id;
        })->map(function ($group) use ($tahun, $bulan) {
            $first = $group->first();
            
            // Create attendance data array for the month
            $attendanceData = [];
            $daysInMonth = Carbon::create($tahun, $bulan)->daysInMonth;
            
            // Initialize all days as 'absen'
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $attendanceData[$day] = 'absen';
            }
            
            // Fill with actual attendance data
            foreach ($group as $absensi) {
                $day = $absensi->tanggal->day;
                $attendanceData[$day] = $absensi->status;
            }

            return (object) [
                'id' => $first->source_type . '_' . $first->source_id,
                'employee_id' => $first->source_id,
                'nama_karyawan' => $first->nama_karyawan,
                'tipe_karyawan' => $first->role_karyawan,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'attendance_data' => $attendanceData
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

        // Get all employees for dropdown
        $allEmployees = collect();
        
        // Get employees from Employee table
        $employeeQuery = Employee::select('id', 'nama', 'role');
        if (auth()->check() && auth()->user()->isAdmin()) {
            $employeeQuery->where('role', 'karyawan');
        }
        $employeeData = $employeeQuery->get()->map(function($emp) {
            return [
                'id' => 'employee_' . $emp->id,
                'nama' => $emp->nama,
                'role' => $emp->role
            ];
        });
        $allEmployees = $allEmployees->merge($employeeData);
        
        // Get employees from Gudang table
        $gudangData = Gudang::select('id', 'nama', 'gaji')->get()->map(function($gudang) {
            return [
                'id' => 'gudang_' . $gudang->id,
                'nama' => $gudang->nama,
                'role' => 'karyawan_gudang'
            ];
        });
        $allEmployees = $allEmployees->merge($gudangData);
        
        // Get employees from Mandor table (admin cannot see)
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            $mandorData = Mandor::select('id', 'nama', 'gaji')->get()->map(function($mandor) {
                return [
                    'id' => 'mandor_' . $mandor->id,
                    'nama' => $mandor->nama,
                    'role' => 'mandor'
                ];
            });
            $allEmployees = $allEmployees->merge($mandorData);
        }

        return view('calendar-attendances.index', compact(
            'attendances', 'tahun', 'bulan', 'tipe', 
            'availableYears', 'availableMonths', 'allEmployees'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $query = Employee::query();
        
        // Admin can only see karyawan (not mandor)
        if (auth()->user()->isAdmin()) {
            $query->where('role', 'karyawan');
        }
        
        $employees = $query->get();
        $tahun = Carbon::now()->year;
        $bulan = Carbon::now()->month;

        return view('calendar-attendances.create', compact('employees', 'tahun', 'bulan'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'karyawan_tipe' => 'required|in:gudang,mandor',
            'karyawan_id' => 'required|integer',
            'tahun' => 'required|integer|min:2020|max:2030',
            'bulan' => 'required|integer|min:1|max:12',
        ]);

        $karyawanTipe = $request->karyawan_tipe;
        $karyawanId = $request->karyawan_id;
        $tahun = $request->tahun;
        $bulan = $request->bulan;

        // Check if attendance record already exists
        $existingAttendance = CalendarAttendance::where($karyawanTipe . '_id', $karyawanId)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        if ($existingAttendance) {
            return redirect()->back()->with('error', 'Data absensi untuk karyawan ini pada periode tersebut sudah ada.');
        }

        // Create new attendance record
        $attendanceData = [];
        $daysInMonth = Carbon::create($tahun, $bulan)->daysInMonth;
        
        // Initialize all days as 'absen'
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $attendanceData[$day] = 'absen';
        }

        $calendarAttendance = new CalendarAttendance();
        $calendarAttendance->{$karyawanTipe . '_id'} = $karyawanId;
        $calendarAttendance->tahun = $tahun;
        $calendarAttendance->bulan = $bulan;
        $calendarAttendance->attendance_data = $attendanceData;
        $calendarAttendance->save();

        return redirect()->route('manager.calendar-attendances.index', [
            'tahun' => $tahun,
            'bulan' => $bulan
        ])->with('success', 'Data absensi berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(CalendarAttendance $calendarAttendance)
    {
        $calendarAttendance->load(['gudang', 'mandor']);
        return view('calendar-attendances.show', compact('calendarAttendance'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CalendarAttendance $calendarAttendance)
    {
        $calendarAttendance->load(['gudang', 'mandor']);
        return view('calendar-attendances.edit', compact('calendarAttendance'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CalendarAttendance $calendarAttendance)
    {
        $request->validate([
            'attendance_data' => 'required|array',
            'attendance_data.*' => 'in:aktif,setengah_hari,absen',
        ]);

        $calendarAttendance->attendance_data = $request->attendance_data;
        $calendarAttendance->save();

        return redirect()->route('manager.calendar-attendances.index', [
            'tahun' => $calendarAttendance->tahun,
            'bulan' => $calendarAttendance->bulan
        ])->with('success', 'Data absensi berhasil diperbarui.');
    }

    /**
     * Update single day attendance
     */
    public function updateDay(Request $request, CalendarAttendance $calendarAttendance)
    {
        $request->validate([
            'day' => 'required|integer|min:1|max:31',
            'status' => 'required|in:aktif,setengah_hari,absen',
        ]);

        $day = $request->day;
        $status = $request->status;

        $calendarAttendance->updateAttendanceStatus($day, $status);

        return response()->json([
            'success' => true,
            'message' => 'Status absensi berhasil diperbarui',
            'day' => $day,
            'status' => $status
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CalendarAttendance $calendarAttendance)
    {
        $calendarAttendance->delete();

        return redirect()->route('manager.calendar-attendances.index')->with('success', 'Data absensi berhasil dihapus.');
    }

    /**
     * Get attendance data for specific employee and month
     */
    public function getAttendanceData(Request $request)
    {
        $karyawanTipe = $request->get('karyawan_tipe');
        $karyawanId = $request->get('karyawan_id');
        $tahun = $request->get('tahun', Carbon::now()->year);
        $bulan = $request->get('bulan', Carbon::now()->month);

        $attendance = CalendarAttendance::where($karyawanTipe . '_id', $karyawanId)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->first();

        if (!$attendance) {
            return response()->json([
                'success' => false,
                'message' => 'Data absensi tidak ditemukan'
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $attendance->attendance_data,
            'statistics' => $attendance->getStatistics()
        ]);
    }

    /**
     * Get attendance data for specific employee from absensis table
     */
    private function getAttendanceDataForEmployee($employeeId, $tipe, $tahun, $bulan)
    {
        $startDate = Carbon::create($tahun, $bulan, 1);
        $endDate = $startDate->copy()->endOfMonth();
        
        $query = Absensi::whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                        ->where('employee_id', $employeeId);
        
        $absensis = $query->get();
        
        // Convert to array format for calendar
        $attendanceData = [];
        foreach ($absensis as $absensi) {
            $day = $absensi->tanggal->day;
            $attendanceData[$day] = $absensi->status;
        }
        
        return $attendanceData;
    }

    /**
     * Get employees by type for AJAX dropdown
     */
    public function getEmployees(Request $request)
    {
        $tipe = $request->get('tipe', 'karyawan');
        $employees = [];
        
        // Get employees from Employee table
        if ($tipe === 'karyawan' || $tipe === 'all') {
            $employeeQuery = Employee::select('id', 'nama', 'role');
            
            // Admin can only see karyawan (not mandor)
            if (auth()->check() && auth()->user()->isAdmin()) {
                $employeeQuery->where('role', 'karyawan');
            }
            
            $employeeData = $employeeQuery->get()->map(function($emp) {
                return [
                    'id' => 'employee_' . $emp->id,
                    'nama' => $emp->nama,
                    'role' => $emp->role
                ];
            });
            $employees = array_merge($employees, $employeeData->toArray());
        }
        
        // Get employees from Gudang table
        if ($tipe === 'karyawan_gudang' || $tipe === 'all') {
            $gudangData = Gudang::select('id', 'nama', 'gaji')->get()->map(function($gudang) {
                return [
                    'id' => 'gudang_' . $gudang->id,
                    'nama' => $gudang->nama,
                    'role' => 'karyawan_gudang'
                ];
            });
            $employees = array_merge($employees, $gudangData->toArray());
        }
        
        // Get employees from Mandor table
        if ($tipe === 'mandor' || $tipe === 'all') {
            // Admin cannot see mandor
            if (!auth()->check() || !auth()->user()->isAdmin()) {
                $mandorData = Mandor::select('id', 'nama', 'gaji')->get()->map(function($mandor) {
                    return [
                        'id' => 'mandor_' . $mandor->id,
                        'nama' => $mandor->nama,
                        'role' => 'mandor'
                    ];
                });
                $employees = array_merge($employees, $mandorData->toArray());
            }
        }

        return response()->json($employees);
    }
}