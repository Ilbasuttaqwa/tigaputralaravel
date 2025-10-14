@extends('layouts.app')

@section('title', 'Laporan Gaji')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="bi bi-cash-stack"></i>
                    Laporan Gaji
                </h1>
                <p class="page-subtitle">Sistem laporan gaji terintegrasi dengan semua fitur</p>
                <div class="real-time-info">
                    <i class="fas fa-clock me-1"></i>
                    <span id="current-time">Loading...</span>
                    <small class="ms-2">(Waktu Jakarta)</small>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateReportModal">
                        <i class="bi bi-plus-circle"></i>
                        Generate Laporan
                    </button>
                </div>
                <div>
                    <a href="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.export' : 'manager.salary-reports.export', array_merge(request()->query(), ['report_type' => 'biaya_gaji'])) }}" 
                       class="btn btn-success" target="_blank">
                        <i class="bi bi-file-earmark-excel"></i>
                        Export Biaya Gaji
                    </a>
                    <a href="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.export' : 'manager.salary-reports.export', array_merge(request()->query(), ['report_type' => 'rinci'])) }}" 
                       class="btn btn-info" target="_blank">
                        <i class="bi bi-file-earmark-text"></i>
                        Export Rinci
                    </a>
                    <a href="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.export' : 'manager.salary-reports.export', array_merge(request()->query(), ['report_type' => 'singkat'])) }}" 
                       class="btn btn-warning" target="_blank">
                        <i class="bi bi-file-earmark"></i>
                        Export Singkat
                    </a>
                </div>
            </div>

            <!-- Filter Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.index' : 'manager.salary-reports.index') }}" class="row g-3">
                        <div class="col-md-2">
                            <label for="tahun" class="form-label">Tahun</label>
                            <input type="number" 
                                   name="tahun" 
                                   id="tahun" 
                                   class="form-control" 
                                   value="{{ $tahun }}" 
                                   min="2020" 
                                   max="2030"
                                   placeholder="Tahun">
                        </div>
                        <div class="col-md-2">
                            <label for="bulan" class="form-label">Bulan</label>
                            <select name="bulan" id="bulan" class="form-select">
                                @foreach($availableMonths as $monthNum => $monthName)
                                    <option value="{{ $monthNum }}" {{ $bulan == $monthNum ? 'selected' : '' }}>{{ $monthName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="tipe" class="form-label">Tipe Karyawan</label>
                            <select name="tipe" id="tipe" class="form-select">
                                <option value="all" {{ $tipe == 'all' ? 'selected' : '' }}>Semua</option>
                                <option value="gudang" {{ $tipe == 'gudang' ? 'selected' : '' }}>Gudang</option>
                                <option value="mandor" {{ $tipe == 'mandor' ? 'selected' : '' }}>Mandor</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="lokasi_id" class="form-label">Lokasi</label>
                            <select name="lokasi_id" id="lokasi_id" class="form-select">
                                <option value="">Semua Lokasi</option>
                                @foreach($lokasis as $lokasi)
                                    <option value="{{ $lokasi->id }}" {{ $lokasiId == $lokasi->id ? 'selected' : '' }}>
                                        {{ $lokasi->nama_lokasi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="kandang_id" class="form-label">Kandang</label>
                            <select name="kandang_id" id="kandang_id" class="form-select">
                                <option value="">Semua Kandang</option>
                                @foreach($kandangs as $kandang)
                                    <option value="{{ $kandang->id }}" {{ $kandangId == $kandang->id ? 'selected' : '' }}>
                                        {{ $kandang->nama_kandang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="pembibitan_id" class="form-label">Pembibitan</label>
                            <select name="pembibitan_id" id="pembibitan_id" class="form-select">
                                <option value="">Semua Pembibitan</option>
                                @foreach($pembibitans as $pembibitan)
                                    <option value="{{ $pembibitan->id }}" {{ $pembibitanId == $pembibitan->id ? 'selected' : '' }}>
                                        {{ $pembibitan->judul }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control" 
                                   value="{{ $tanggalMulai }}">
                        </div>
                        <div class="col-md-3">
                            <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control" 
                                   value="{{ $tanggalSelesai }}">
                        </div>
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i>
                                Filter
                            </button>
                            <a href="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.index' : 'manager.salary-reports.index') }}" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise"></i>
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Reports Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-table"></i>
                        Daftar Laporan Gaji
                    </h5>
                </div>
                <div class="card-body">
                    @if($reports->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Karyawan</th>
                                        <th>Tipe</th>
                                        <th>Lokasi</th>
                                        <th>Kandang</th>
                                        <th>Pembibitan</th>
                                        <th>Jml Hari Kerja</th>
                                        <th>Gaji Pokok</th>
                                        <th>Total Gaji</th>
                                        <th>Periode</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($reports as $index => $report)
                                        <tr>
                                            <td class="text-center">{{ $index + 1 }}</td>
                                            <td>
                                                <strong>{{ $report->nama_karyawan }}</strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-{{ $report->role_karyawan == 'karyawan_gudang' ? 'primary' : 'success' }}">
                                                    {{ ucfirst($report->role_karyawan) }}
                                                </span>
                                            </td>
                                            <td>{{ $report->lokasi->nama_lokasi ?? '-' }}</td>
                                            <td>{{ $report->kandang->nama_kandang ?? '-' }}</td>
                                            <td>{{ $report->pembibitan->judul ?? '-' }}</td>
                                            <td class="text-center">{{ $report->jml_hari_kerja }}</td>
                                            <td class="text-end">Rp {{ number_format($report->gaji_pokok, 0, ',', '.') }}</td>
                                            <td class="text-end">Rp {{ number_format($report->total_gaji, 0, ',', '.') }}</td>
                                            <td class="text-center">{{ \Carbon\Carbon::create($report->tahun, $report->bulan)->format('F Y') }}</td>
                                            <td class="text-center">
                                                <a href="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.show' : 'manager.salary-reports.show') }}?nama_karyawan={{ $report->nama_karyawan }}&role_karyawan={{ $report->role_karyawan }}&source_id={{ $report->source_id }}&tahun={{ $report->tahun }}&bulan={{ $report->bulan }}" 
                                                   class="btn btn-sm btn-info" title="Detail">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="7" class="text-end">Total:</th>
                                        <th class="text-end">{{ 'Rp ' . number_format($reports->sum('gaji_pokok'), 0, ',', '.') }}</th>
                                        <th class="text-end">{{ 'Rp ' . number_format($reports->sum('total_gaji'), 0, ',', '.') }}</th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle"></i>
                            Tidak ada data laporan gaji untuk periode yang dipilih.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Report Modal -->
<div class="modal fade" id="generateReportModal" tabindex="-1" aria-labelledby="generateReportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route(auth()->user()->isAdmin() ? 'admin.salary-reports.generate' : 'manager.salary-reports.generate') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="generateReportModalLabel">Generate Laporan Gaji</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="generate_tahun" class="form-label">Tahun</label>
                            <input type="number" 
                                   name="tahun" 
                                   id="generate_tahun" 
                                   class="form-control" 
                                   value="{{ $tahun }}" 
                                   min="2020" 
                                   max="2030"
                                   placeholder="Masukkan tahun"
                                   required>
                            <small class="text-muted">Range: 2020-2030</small>
                        </div>
                        <div class="col-md-6">
                            <label for="generate_bulan" class="form-label">Bulan</label>
                            <select name="bulan" id="generate_bulan" class="form-select" required>
                                @foreach($availableMonths as $monthNum => $monthName)
                                    <option value="{{ $monthNum }}" {{ $bulan == $monthNum ? 'selected' : '' }}>{{ $monthName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="generate_lokasi_id" class="form-label">Lokasi (Opsional)</label>
                            <select name="lokasi_id" id="generate_lokasi_id" class="form-select">
                                <option value="">Semua Lokasi</option>
                                @foreach($lokasis as $lokasi)
                                    <option value="{{ $lokasi->id }}">{{ $lokasi->nama_lokasi }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="generate_kandang_id" class="form-label">Kandang (Opsional)</label>
                            <select name="kandang_id" id="generate_kandang_id" class="form-select">
                                <option value="">Semua Kandang</option>
                                @foreach($kandangs as $kandang)
                                    <option value="{{ $kandang->id }}">{{ $kandang->nama_kandang }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="generate_pembibitan_id" class="form-label">Pembibitan (Opsional)</label>
                            <select name="pembibitan_id" id="generate_pembibitan_id" class="form-select">
                                <option value="">Semua Pembibitan</option>
                                @foreach($pembibitans as $pembibitan)
                                    <option value="{{ $pembibitan->id }}">{{ $pembibitan->judul }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="generate_tanggal_mulai" class="form-label">Tanggal Mulai (Opsional)</label>
                            <input type="date" name="tanggal_mulai" id="generate_tanggal_mulai" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label for="generate_tanggal_selesai" class="form-label">Tanggal Selesai (Opsional)</label>
                            <input type="date" name="tanggal_selesai" id="generate_tanggal_selesai" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Generate Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.real-time-info {
    background: rgba(0, 123, 255, 0.1);
    padding: 8px 16px;
    border-radius: 20px;
    display: inline-block;
    margin-top: 10px;
    font-size: 14px;
    font-weight: 500;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.real-time-info i {
    color: #007bff;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Real-time clock for Jakarta timezone
    function updateJakartaTime() {
        const now = new Date();
        const jakartaTime = new Date(now.toLocaleString("en-US", {timeZone: "Asia/Jakarta"}));
        
        const options = {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZone: 'Asia/Jakarta'
        };
        
        const timeString = jakartaTime.toLocaleDateString('id-ID', options);
        $('#current-time').text(timeString);
    }
    
    // Update time every second
    updateJakartaTime();
    setInterval(updateJakartaTime, 1000);
});
</script>
@endpush
