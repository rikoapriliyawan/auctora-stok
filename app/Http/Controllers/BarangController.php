<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Barang::orderBy('nama')->get()->map(fn ($b) => $this->bentuk($b))->all(),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $barang = Barang::find($id);

        if ($barang === null) {
            return Problem::tidakDitemukan($request, 'Barang tidak ditemukan', "Tidak ada barang dengan id {$id}.");
        }

        return response()->json($this->bentuk($barang));
    }

    public function ubahStok(Request $request, string $id): JsonResponse
    {
        $barang = Barang::find($id);

        if ($barang === null) {
            return Problem::tidakDitemukan($request, 'Barang tidak ditemukan', "Tidak ada barang dengan id {$id}.");
        }

        $data = $request->validate(['stok' => ['required', 'integer', 'min:0']]);
        $barang->update(['stok' => $data['stok']]);

        return response()->json($this->bentuk($barang->fresh()));
    }

    private function bentuk(Barang $b): array
    {
        return ['id' => $b->id, 'nama' => $b->nama, 'harga' => $b->harga, 'stok' => $b->stok];
    }
}
