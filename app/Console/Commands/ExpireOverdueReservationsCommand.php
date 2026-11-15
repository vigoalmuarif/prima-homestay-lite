<?php

namespace App\Console\Commands;

use App\Actions\Reservations\ExpireReservationAction;
use Illuminate\Console\Command;

class ExpireOverdueReservationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:expire-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memeriksa dan menandai reservasi yang melewati jadwal check-out tanpa check-in sebagai hangus (expired/no-show)';

    /**
     * Execute the console command.
     */
    public function handle(ExpireReservationAction $action): int
    {
        $this->info('Memeriksa reservasi yang telah melewati batas waktu check-out...');

        $count = $action->expireAllOverdue();

        if ($count > 0) {
            $this->info("Berhasil menandai {$count} reservasi yang kedaluwarsa sebagai Hangus (No-Show).");
        } else {
            $this->info('Tidak ada reservasi kedaluwarsa yang perlu ditandai.');
        }

        return self::SUCCESS;
    }
}
