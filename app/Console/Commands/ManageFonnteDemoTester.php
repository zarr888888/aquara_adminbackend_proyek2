<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AuthContact;
use App\Support\FonnteDemo;
use Illuminate\Console\Command;

class ManageFonnteDemoTester extends Command
{
    protected $signature = 'fonnte:demo-tester {action : grant or revoke} {user_id : Demo account ID}';

    protected $description = 'Grant or revoke WhatsApp demo access for an approved account and phone';

    public function handle(FonnteDemo $demo): int
    {
        $action = $this->argument('action');
        $id = filter_var($this->argument('user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (! app()->environment('demo') || ! in_array($action, ['grant', 'revoke'], true) || $id === false
            || ($action === 'grant' && ! FonnteDemo::testerMode())) {
            $this->error('Perintah atau mode demo tidak tersedia.');

            return self::FAILURE;
        }

        $input = $this->secret('Nomor penguji yang disetujui (E.164; input disembunyikan)', false);
        $target = is_string($input) && AuthContact::phone($input) === $input ? $input : null;
        if ($target === null || ($action === 'grant' && ! User::whereKey($id)->exists())) {
            $this->error('Akun demo atau nomor tidak valid.');

            return self::FAILURE;
        }

        if ($action === 'revoke') {
            $demo->revoke($id, $target);
            $this->info('Izin WhatsApp demo dicabut.');

            return self::SUCCESS;
        }

        if (! $demo->grant($id, $target)) {
            $this->error('Izin WhatsApp demo tidak tersimpan.');

            return self::FAILURE;
        }

        $this->info('Izin WhatsApp demo berlaku 24 jam.');

        return self::SUCCESS;
    }
}
