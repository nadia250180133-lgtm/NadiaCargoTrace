<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Tampilkan jejak rekam audit sistem (Khusus Administrator - Slide 5 & 10).
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        // Filter berdasarkan jenis aksi jika ada
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        // Filter pencarian teks deskripsi
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('description', 'LIKE', "%{$search}%");
        }

        $logs = $query->paginate(15)->appends($request->all());

        // Ambil daftar unik jenis aksi untuk dropdown filter
        $availableActions = AuditLog::select('action')->distinct()->pluck('action');

        return view('audit_logs.index', compact('logs', 'availableActions'));
    }
}