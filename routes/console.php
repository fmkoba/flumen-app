<?php

use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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
        $this->info('A conta já tem acesso de administrador do sistema.');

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
    $this->info('Conta promovida a administrador do sistema.');

    return 0;
})->purpose('Promove uma conta ativa e verificada a administrador do sistema');

Artisan::command('contracts:access {number} {email} {role : planning, inspection, validation ou revoke}', function (string $number, string $email, string $role): int {
    if ($role !== 'revoke' && ! isset(Contract::ASSIGNMENT_ROLES[$role])) {
        $this->error('Informe planning, inspection, validation ou revoke.');

        return 1;
    }

    $contract = Contract::query()->where('number', trim($number))->first();
    $users = User::query()->whereRaw('LOWER(email) = ?', [Str::lower(trim($email))])->limit(2)->get();

    if ($contract === null || $users->count() !== 1) {
        $this->error('Informe um contrato existente e um e-mail que corresponda a uma única conta.');

        return 1;
    }

    $user = $users->first();

    if ($role === 'revoke') {
        $user->contracts()->detach($contract);
    } else {
        if (! $user->hasVerifiedEmail() || $user->suspended_at !== null) {
            $this->error('A conta precisa estar ativa e ter o e-mail confirmado.');

            return 1;
        }

        DB::table('contract_user')->upsert([
            'user_id' => $user->getKey(),
            'contract_id' => $contract->getKey(),
            'assignment_role' => $role,
        ], ['user_id', 'contract_id'], ['assignment_role']);
    }

    Log::notice('Contract access set via Artisan.', [
        'contract_id' => $contract->getKey(),
        'target_user_id' => $user->getKey(),
        'role' => $role,
    ]);
    $this->info($role === 'revoke' ? 'Acesso revogado.' : 'Acesso atribuído.');

    return 0;
})->purpose('Atribui, altera ou revoga o acesso de uma conta a um contrato');
