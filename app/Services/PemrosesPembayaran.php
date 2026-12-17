<?php

namespace App\Services;

use App\Models\Barang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class PemrosesPembayaran
{
    /**
     * Kurangi stok berdasarkan event PembayaranDikonfirmasi.
     * Mengembalikan false jika event sudah pernah diproses (idempoten).
     */
    public function tangani(array $pesan): bool
    {
        $eventId = $pesan['event_id'] ?? null;
        $item = $pesan['data']['item'] ?? null;

        if (! is_string($eventId) || ! is_array($item)) {
            throw new InvalidArgumentException('Format event tidak dikenal.');
        }

        return DB::transaction(function () use ($eventId, $item, $pesan) {
            $order = $pesan['data']['pesanan_id'] ?? null;
            if (is_string($order) && \Illuminate\Support\Str::isUuid($order) && DB::table('alokasi_online')->where('id', $order)->exists()) {
                return DB::table('event_diproses')->insertOrIgnore(['event_id'=>$eventId,'created_at'=>now(),'updated_at'=>now()]) === 1;
            }
            if (DB::table('event_diproses')->where('event_id', $eventId)->exists()) {
                return false;
            }

            foreach ($item as $i) {
                $barangId = $i['barang_id'] ?? null;
                $barang = $barangId ? Barang::lockForUpdate()->find($barangId) : null;

                if ($barang === null) {
                    Log::warning("Event {$eventId}: barang tidak ditemukan", ['barang_id' => $barangId]);
                    continue;
                }

                $barang->stok = max(0, $barang->stok - (int) ($i['jumlah'] ?? 0));
                $barang->save();
            }

            DB::table('event_diproses')->insert([
                'event_id' => $eventId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        });
    }
}
