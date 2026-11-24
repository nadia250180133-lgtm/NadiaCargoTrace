<?php

namespace App\Http\Controllers;

use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExceptionController extends Controller
{
    protected ExceptionService $exceptionService;

    public function __construct(ExceptionService $exceptionService)
    {
        $this->exceptionService = $exceptionService;
    }

    /**
     * Tampilkan Daftar Insiden Kendala Kargo (Exceptions).
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $query = ShipmentException::with(['shipment.carrier', 'shipment.customer', 'reporter', 'resolver'])->latest();

        if ($user->isCustomer()) {
            $query->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        // Filter Severity
        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter Tipe Exception
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $exceptions = $query->paginate(10)->appends($request->all());

        // Metrik Ringkas Exception
        $baseCountQuery = ShipmentException::query();
        if ($user->isCustomer()) {
            $baseCountQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('customer_id', $user->id);
            });
        }

        $totalOpen = (clone $baseCountQuery)->where('status', 'OPEN')->count();
        $totalInvestigating = (clone $baseCountQuery)->where('status', 'INVESTIGATING')->count();
        $totalResolved = (clone $baseCountQuery)->where('status', 'RESOLVED')->count();
        $totalHighSeverity = (clone $baseCountQuery)->where('severity', 'HIGH')->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'totalOpen' => $totalOpen,
            'totalInvestigating' => $totalInvestigating,
            'totalResolved' => $totalResolved,
            'totalHighSeverity' => $totalHighSeverity,
        ]);
    }

    /**
     * Selesaikan Insiden Exception.
     */
    public function resolve(Request $request, $id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->isCustomer()) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'resolution_notes' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $exception = ShipmentException::findOrFail($id);
        
        try {
            $this->exceptionService->updateStatus($exception, 'RESOLVED', $request->input('resolution_notes'), $user);
            return back()->with('success', "Insiden {$exception->type} pada kargo {$exception->shipment->shipment_number} berhasil diselesaikan!");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menyelesaikan exception: ' . $e->getMessage());
        }
    }
}

