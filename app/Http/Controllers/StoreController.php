<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StoreController extends Controller
{
    /**
     * Memproses pergantian cabang untuk akun Owner
     */
    public function switchStore(Request $request)
    {
        abort_unless(Auth::user()?->isOwner(), 403);

        $request->validate([
            'store_id' => 'nullable|exists:stores,id',
        ]);

        // Jika store_id diisi, simpan cabang tersebut ke session.
        // Jika null/kosong, gunakan nilai agregasi untuk Semua Cabang.
        if ($request->filled('store_id')) {
            session(['selected_store_id' => $request->store_id]);
            $store = Store::find($request->store_id);
            $message = 'Berhasil berpindah ke '.($store ? $store->name : 'Cabang');
        } else {
            session(['selected_store_id' => 0]);
            $message = 'Berhasil menampilkan data Gabungan (Semua Cabang)';
        }

        return redirect()->back()->with('success', $message);
    }
}
