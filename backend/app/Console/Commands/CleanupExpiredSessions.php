<?php

namespace App\Console\Commands;

use App\Models\SessionUtilisateur;
use Illuminate\Console\Command;

class CleanupExpiredSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sessions:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nettoie les sessions utilisateur expirées en les marquant comme révoquées';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = SessionUtilisateur::query()
            ->whereNull('revoquee_le')
            ->where('expire_le', '<', now())
            ->update([
                'revoquee_le' => now(),
                'revoquee_par' => null,
            ]);

        $this->info("{$count} session(s) expirée(s) nettoyée(s).");

        return self::SUCCESS;
    }
}
