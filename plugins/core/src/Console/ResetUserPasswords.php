<?php

namespace Lasabro\Core\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Lasabro\Core\Models\User;

class ResetUserPasswords extends Command
{
    protected $signature = 'lasabro:users:reset-passwords {--email=* : only these addresses} {--force : do not ask for confirmation}';

    protected $description = 'Give every user (or the chosen ones) a new random password and show it once';

    public function handle(): int
    {
        $users = User::query()
            ->when($this->option('email'), fn ($q, $emails) => $q->whereIn('email', $emails))
            ->get();

        if ($users->isEmpty()) {
            $this->error('No matching users.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Reset the password of {$users->count()} user(s)?")) {
            return self::SUCCESS;
        }

        $rows = [];
        foreach ($users as $user) {
            $plain = Str::password(16, symbols: false).'#7';   // 16 random characters + a symbol and a digit
            $user->forceFill(['password' => $plain]);            // the model's "hashed" cast hashes it
            if (Schema::hasColumn($user->getTable(), 'must_change_password')) {
                $user->must_change_password = true;
            }
            $user->save();
            if (Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')) {
                DB::table('sessions')->where('user_id', $user->getKey())->delete();   // end old browser sessions
            }
            $rows[] = [$user->id, $user->email, $plain];
        }

        $this->table(['id', 'email', 'new password (shown once)'], $rows);
        $this->warn('Copy these now. They are not stored anywhere.');

        return self::SUCCESS;
    }
}
