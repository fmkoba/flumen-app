<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:promote {email : E-mail da conta a promover}', function (string $email): int {
    $matches = User::query()->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))])->limit(2)->get();

    if ($matches->count() !== 1) {
        $this->error('Informe um e-mail que corresponda a uma única conta.');

        return 1;
    }

    $user = $matches->first();

    if (! $user->hasVerifiedEmail() || $user->suspended_at !== null) {
        $this->error('A conta precisa estar ativa e ter o e-mail confirmado.');

        return 1;
    }

    if ($user->is_super_admin) {
        $this->info('A conta já tem acesso de superadministrador.');

        return 0;
    }

    $updated = User::query()
        ->whereKey($user->getKey())
        ->where('is_super_admin', false)
        ->whereNotNull('email_verified_at')
        ->whereNull('suspended_at')
        ->update(['is_super_admin' => true]);

    if ($updated === 0) {
        $this->error('A conta mudou durante a operação. Verifique seu estado e tente novamente.');

        return 1;
    }

    Log::notice('Super admin promoted via Artisan.', ['target_user_id' => $user->getKey()]);
    $this->info('Conta promovida a superadministrador.');

    return 0;
})->purpose('Promove uma conta ativa e verificada a superadministrador');
