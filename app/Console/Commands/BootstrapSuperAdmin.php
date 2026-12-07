<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'admin:bootstrap-super';

    protected $description = 'Promove, com confirmação explícita, a conta verificada autorizada a administrador geral.';

    private const ADMIN_EMAIL = 'netopedromiranda22@gmail.com';

    public function handle(): int
    {
        $email = mb_strtolower(trim(self::ADMIN_EMAIL));
        $matches = User::query()->whereRaw('LOWER(email) = ?', [$email])->limit(2)->get();

        if ($matches->count() > 1) {
            $this->error('Existem várias contas com este endereço, ignorando diferenças entre maiúsculas e minúsculas. Nenhuma foi alterada.');

            return self::FAILURE;
        }

        /** @var User|null $user */
        $user = $matches->first();
        if (!$user) {
            $this->error('A conta ainda não existe. Registe-a pelo fluxo normal, confirme o endereço de email e execute novamente este comando.');

            return self::FAILURE;
        }

        if ($user->is_admin && $user->admin_level === 'super') {
            $this->info('A conta autorizada já está configurada como administradora geral. Nenhuma alteração foi feita.');

            return self::SUCCESS;
        }

        if (!$user->hasVerifiedEmail()) {
            $this->error('A conta ainda não tem o email verificado. Nenhuma alteração foi feita.');

            return self::FAILURE;
        }

        if (!$this->confirm('Confirma que esta conta verificada pertence ao administrador geral autorizado?')) {
            $this->warn('Operação cancelada. Nenhuma alteração foi feita.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedUser->is_admin = true;
            $lockedUser->admin_level = 'super';
            $lockedUser->save();
        });

        $this->info('A conta verificada foi promovida. Nenhuma palavra-passe ou outro utilizador foi alterado.');

        return self::SUCCESS;
    }
}
