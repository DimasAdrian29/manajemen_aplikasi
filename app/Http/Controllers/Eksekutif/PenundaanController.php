<?php

namespace App\Http\Controllers\Eksekutif;

use App\Http\Controllers\Controller;
use App\Models\Penundaan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenundaanController extends Controller
{
    /**
     * Tampilkan pemantauan kendala dan permohonan penundaan proyek (read-only monitoring).
     */
    public function index(Request $request): View
    {
        $status = $request->input('status', 'diajukan');

        $query = Penundaan::with(['project.aplikasi.instansi', 'pengaju']);

        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        $penundaans = $query->latest()->paginate(10)->withQueryString();

        $counts = [
            'diajukan' => Penundaan::where('status', 'diajukan')->count(),
            'disetujui' => Penundaan::where('status', 'disetujui')->count(),
            'ditolak' => Penundaan::where('status', 'ditolak')->count(),
            'total' => Penundaan::count(),
        ];

        return view('eksekutif.penundaan.index', compact('penundaans', 'counts', 'status'));
    }
}
