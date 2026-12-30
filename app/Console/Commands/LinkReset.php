<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;

/** Jalan terakhir kalau satu-satunya admin lupa password: hanya bisa dijalankan pemegang akses server. */
class LinkReset extends Command
{
    protected $signature = 'app:link-reset {email : Email akun yang lupa password}';

    protected $description = 'Buat link password baru (sekali pakai, 24 jam) untuk satu akun';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Email itu tidak terdaftar.');

            return self::FAILURE;
        }

        $this->line(route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]));
        $user->forceFill(['reset_diminta_at' => null])->save();

        return self::SUCCESS;
    }
}
