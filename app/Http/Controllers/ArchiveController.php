<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\DesignAsset;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $view = $request->input('view') === 'trash' ? 'trash' : 'active';

        $baseScope = function ($q) use ($user, $request) {
            if (!$user->isOwner()) {
                $q->whereHas('designJob.order', function ($sub) use ($user) {
                    $sub->where('branch_id', $user->branch_id);
                });
            } elseif ($request->filled('branch_id')) {
                $q->whereHas('designJob.order', function ($sub) use ($request) {
                    $sub->where('branch_id', $request->branch_id);
                });
            }
        };

        $query = ($view === 'trash'
            ? DesignAsset::onlyTrashed()->latest('deleted_at')
            : DesignAsset::query()->latest()
        )->with([
            'designJob.order.branch',
            'designJob.assets:id,design_job_id,file_type',
            'uploader',
            'deletedBy',
        ]);

        $baseScope($query);

        if ($request->filled('file_type')) {
            $query->where('file_type', $request->file_type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'like', "%{$search}%")
                    ->orWhereHas('designJob.order', function ($sub) use ($search) {
                        $sub->where('order_number', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('designJob', function ($sub) use ($search) {
                        $sub->where('title', 'like', "%{$search}%");
                    });
            });
        }

        $assets = $query->paginate(18)->withQueryString();
        $branches = Branch::all();

        // Scoped stats for active and trashed assets (trashed files still consume cloud storage until purged)
        $activeStatsQuery = DesignAsset::query();
        $baseScope($activeStatsQuery);
        $activeBytes = (int) (clone $activeStatsQuery)->sum('file_size');
        $activeCount = (int) (clone $activeStatsQuery)->count();

        $trashStatsQuery = DesignAsset::onlyTrashed();
        $baseScope($trashStatsQuery);
        $trashBytes = (int) (clone $trashStatsQuery)->sum('file_size');
        $trashCount = (int) (clone $trashStatsQuery)->count();

        $totalBytes = $activeBytes + $trashBytes;
        $totalCount = $activeCount;

        return view('archive.index', compact(
            'assets',
            'branches',
            'view',
            'activeCount',
            'activeBytes',
            'trashCount',
            'trashBytes',
            'totalBytes',
            'totalCount'
        ));
    }

    public function download(DesignAsset $asset)
    {
        $user = Auth::user();
        $order = $asset->designJob?->order;

        if (!$order) {
            abort(404, 'Tiket order untuk berkas ini tidak ditemukan.');
        }

        if (!$user->isOwner() && $order->branch_id !== $user->branch_id) {
            abort(403, 'Akses file ditolak.');
        }

        $disk = $asset->disk ?: config('filesystems.archive_disk', 'public');

        if (!Storage::disk($disk)->exists($asset->file_path)) {
            if ($disk !== 'public' && Storage::disk('public')->exists($asset->file_path)) {
                $disk = 'public';
            } else {
                abort(404, 'File tidak ditemukan di disk penyimpanan.');
            }
        }

        return Storage::disk($disk)->download($asset->file_path, $asset->file_name);
    }

    public function preview(DesignAsset $asset)
    {
        $user = Auth::user();
        $order = $asset->designJob?->order;

        if (!$order) {
            abort(404, 'Tiket order untuk berkas ini tidak ditemukan.');
        }

        if (!$user->isOwner() && $order->branch_id !== $user->branch_id) {
            abort(403, 'Akses file ditolak.');
        }

        $disk = $asset->disk ?: config('filesystems.archive_disk', 'public');

        if (!Storage::disk($disk)->exists($asset->file_path)) {
            if ($disk !== 'public' && Storage::disk('public')->exists($asset->file_path)) {
                $disk = 'public';
            } else {
                abort(404, 'File tidak ditemukan di disk penyimpanan.');
            }
        }

        return Storage::disk($disk)->response($asset->file_path, $asset->file_name);
    }

    /**
     * Soft-delete a design asset (moves it to Trash without removing the physical cloud file).
     */
    public function destroy(Request $request, DesignAsset $asset)
    {
        $user = Auth::user();
        $job = $asset->designJob;
        $order = $job?->order;

        if (!$job || !$order) {
            abort(404, 'Tiket order untuk berkas ini tidak ditemukan.');
        }

        if (!$user->isOwner() && $order->branch_id !== $user->branch_id) {
            abort(403, 'Akses ditolak. Anda tidak berhak menghapus berkas cabang lain.');
        }

        if ($order->isLocked()) {
            $lockedMsg = 'Order sudah selesai atau dibatalkan. Berkas arsip terkunci dan tidak dapat dihapus kecuali tiket dibuka kembali oleh Owner.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $lockedMsg,
                ], 422);
            }
            return back()->with('error', $lockedMsg);
        }

        $fileName = $asset->file_name;
        $statusReverted = false;

        DB::transaction(function () use ($asset, $job, $order, $user, &$statusReverted) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            $wasFinalPrint = ($asset->file_type === 'final_print');

            $asset->deleted_by = $user->id;
            $asset->save();
            $asset->delete();

            if ($wasFinalPrint && $lockedOrder && $lockedOrder->work_status === 'ready_to_print') {
                $remainingFinalCount = DesignAsset::where('design_job_id', $job->id)
                    ->where('file_type', 'final_print')
                    ->count();

                if ($remainingFinalCount === 0) {
                    $lockedOrder->work_status = 'in_progress';
                    $lockedOrder->save();
                    $statusReverted = true;
                }
            }
        });

        $message = $statusReverted
            ? "Berkas {$fileName} dipindahkan ke Sampah. Karena tidak ada file cetak final tersisa, status order dikembalikan ke Proses Desain."
            : "Berkas {$fileName} dipindahkan ke Sampah. Anda masih dapat memulihkannya dari tab Sampah di Arsip Cloud.";

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);
            return response()->json([
                'success' => true,
                'trashed' => true,
                'message' => $message,
                'status_reverted' => $statusReverted,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Restore a soft-deleted design asset from Trash back to Active Archive.
     */
    public function restore(Request $request, DesignAsset $asset)
    {
        $user = Auth::user();
        $job = $asset->designJob;
        $order = $job?->order;

        if (!$job || !$order) {
            abort(404, 'Tiket order untuk berkas ini tidak ditemukan.');
        }

        if (!$user->isOwner() && $order->branch_id !== $user->branch_id) {
            abort(403, 'Akses ditolak. Anda tidak berhak memulihkan berkas cabang lain.');
        }

        if (!$asset->trashed()) {
            $msg = 'Berkas ini sudah berada di Arsip Aktif.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        if ($order->isLocked()) {
            $lockedMsg = 'Order sudah selesai atau dibatalkan. Buka kembali tiket terlebih dahulu oleh Owner sebelum memulihkan berkas.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $lockedMsg], 422);
            }
            return back()->with('error', $lockedMsg);
        }

        $fileName = $asset->file_name;
        $statusPromoted = false;

        DB::transaction(function () use ($asset, $order, &$statusPromoted) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();

            $asset->deleted_by = null;
            $asset->restore();
            $asset->save();

            if ($asset->file_type === 'final_print' && $lockedOrder && $lockedOrder->work_status === 'in_progress') {
                $lockedOrder->work_status = 'ready_to_print';
                $lockedOrder->save();
                $statusPromoted = true;
            }
        });

        $message = $statusPromoted
            ? "Berkas {$fileName} berhasil dipulihkan dan status order dikembalikan ke Siap Cetak."
            : "Berkas {$fileName} berhasil dipulihkan ke Arsip Aktif.";

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);
            return response()->json([
                'success' => true,
                'restored' => true,
                'message' => $message,
                'status_promoted' => $statusPromoted,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Restore all trashed design assets in the authorized scope (skipping locked orders).
     */
    public function restoreAll(Request $request)
    {
        $user = Auth::user();

        $query = DesignAsset::onlyTrashed()->with(['designJob.order']);

        if (!$user->isOwner()) {
            $query->whereHas('designJob.order', function ($sub) use ($user) {
                $sub->where('branch_id', $user->branch_id);
            });
        } elseif ($request->filled('branch_id')) {
            $query->whereHas('designJob.order', function ($sub) use ($request) {
                $sub->where('branch_id', $request->branch_id);
            });
        }

        $trashedAssets = $query->get();

        if ($trashedAssets->isEmpty()) {
            $emptyMsg = 'Sampah sudah kosong, tidak ada berkas untuk dipulihkan.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $emptyMsg], 422);
            }
            return back()->with('error', $emptyMsg);
        }

        $restoredCount = 0;
        $skippedLockedCount = 0;
        $promotedOrderIds = [];

        DB::transaction(function () use ($trashedAssets, &$restoredCount, &$skippedLockedCount, &$promotedOrderIds) {
            foreach ($trashedAssets as $asset) {
                $order = $asset->designJob?->order;
                if (!$order || $order->isLocked()) {
                    $skippedLockedCount++;
                    continue;
                }

                $asset->deleted_by = null;
                $asset->restore();
                $asset->save();
                $restoredCount++;

                if ($asset->file_type === 'final_print') {
                    $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
                    if ($lockedOrder && $lockedOrder->work_status === 'in_progress') {
                        $lockedOrder->work_status = 'ready_to_print';
                        $lockedOrder->save();
                        $promotedOrderIds[$lockedOrder->id] = true;
                    }
                }
            }
        });

        if ($restoredCount === 0) {
            $lockedMsg = 'Tidak ada berkas yang dapat dipulihkan karena semua order terkait sudah terkunci.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $lockedMsg,
                    'skipped_locked_count' => $skippedLockedCount,
                ], 422);
            }
            return back()->with('error', $lockedMsg);
        }

        $message = "{$restoredCount} berkas berhasil dipulihkan ke Arsip Aktif.";
        if ($skippedLockedCount > 0) {
            $message .= " ({$skippedLockedCount} dilewati karena order terkunci.)";
        }

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);
            return response()->json([
                'success' => true,
                'restored_count' => $restoredCount,
                'skipped_locked_count' => $skippedLockedCount,
                'promoted_orders_count' => count($promotedOrderIds),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Permanently delete a trashed design asset from database and cloud/local storage (Owner only).
     */
    public function forceDestroy(Request $request, DesignAsset $asset)
    {
        $user = Auth::user();

        if (!$user->isOwner()) {
            abort(403, 'Akses ditolak. Hanya Owner yang dapat menghapus berkas secara permanen.');
        }

        if (!$asset->trashed()) {
            $msg = 'Berkas harus dipindahkan ke Sampah terlebih dahulu sebelum dihapus permanen.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $fileName = $asset->file_name;
        $asset->forceDelete();

        $message = "Berkas {$fileName} berhasil dihapus permanen dari database dan penyimpanan cloud.";

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);
            return response()->json([
                'success' => true,
                'force_deleted' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Permanently purge all trashed design assets (Owner only).
     */
    public function emptyTrash(Request $request)
    {
        $user = Auth::user();

        if (!$user->isOwner()) {
            abort(403, 'Akses ditolak. Hanya Owner yang dapat mengosongkan Sampah.');
        }

        $query = DesignAsset::onlyTrashed();

        if ($request->filled('branch_id')) {
            $query->whereHas('designJob.order', function ($sub) use ($request) {
                $sub->where('branch_id', $request->branch_id);
            });
        }

        $deletedCount = 0;
        $freedBytes = 0;

        $query->chunkById(100, function ($assets) use (&$deletedCount, &$freedBytes) {
            foreach ($assets as $asset) {
                $freedBytes += (int) $asset->file_size;
                $asset->forceDelete();
                $deletedCount++;
            }
        });

        if ($deletedCount === 0) {
            $emptyMsg = 'Sampah sudah kosong, tidak ada berkas yang dihapus.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $emptyMsg], 422);
            }
            return back()->with('error', $emptyMsg);
        }

        $freedLabel = $freedBytes >= 1048576
            ? number_format($freedBytes / 1048576, 2) . ' MB'
            : number_format($freedBytes / 1024, 2) . ' KB';

        $message = "Sampah dikosongkan: {$deletedCount} berkas dihapus permanen ({$freedLabel} ruang cloud dibebaskan).";

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);
            return response()->json([
                'success' => true,
                'deleted_count' => $deletedCount,
                'freed_bytes' => $freedBytes,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
