<?php

namespace App\Console\Commands;

use App\Services\PemrosesPembayaran;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class DengarPembayaran extends Command
{
    protected $signature = 'stok:dengar';

    protected $description = 'Mendengarkan event PembayaranDikonfirmasi dari RabbitMQ dan mengurangi stok';

    public function handle(PemrosesPembayaran $pemroses): int
    {
        $cfg = config('auctora.rabbitmq');
        $this->info("Menghubungkan ke RabbitMQ {$cfg['host']}:{$cfg['port']} ...");

        try {
            $koneksi = new AMQPStreamConnection($cfg['host'], $cfg['port'], $cfg['user'], $cfg['password']);
        } catch (\Throwable $e) {
            $this->error('Gagal terhubung ke RabbitMQ: '.$e->getMessage());

            return self::FAILURE;
        }

        $kanal = $koneksi->channel();
        $kanal->exchange_declare($cfg['exchange'], 'topic', false, true, false);
        $kanal->queue_declare($cfg['antrean'], false, true, false, false);
        $kanal->queue_bind($cfg['antrean'], $cfg['exchange'], $cfg['routing_key']);
        $kanal->basic_qos(null, 1, null);

        $kanal->basic_consume($cfg['antrean'], '', false, false, false, false, function (AMQPMessage $m) use ($pemroses) {
            try {
                $pesan = json_decode($m->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $baru = $pemroses->tangani($pesan);
                $this->info(($baru ? 'Diproses' : 'Duplikat, dilewati').': event '.($pesan['event_id'] ?? '?'));
                $m->ack();
            } catch (\Throwable $e) {
                $this->error('Gagal memproses event: '.$e->getMessage());
                $m->nack(false, false);
            }
        });

        $this->info("Mendengarkan antrean {$cfg['antrean']}. Tekan Ctrl+C untuk berhenti.");

        while ($kanal->is_consuming()) {
            $kanal->wait();
        }

        return self::SUCCESS;
    }
}
