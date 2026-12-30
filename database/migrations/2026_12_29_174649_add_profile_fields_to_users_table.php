<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('prenom')->nullable()->after('name');
            $table->string('login')->nullable()->unique()->after('prenom');
            $table->string('contact')->nullable()->unique()->after('login');
            $table->string('matricule')->nullable()->unique()->after('contact');
            $table->string('role')->default('agent')->after('matricule');
            $table->string('avatar')->nullable()->after('role');
            $table->string('code_pin')->nullable()->after('password');
        });

        DB::table('users')
            ->whereNull('login')
            ->orderBy('id')
            ->each(function (object $user): void {
                $base = Str::slug((string) ($user->email ?: $user->name), '');
                $login = $base !== '' ? $base : 'user'.$user->id;
                $candidate = $login;
                $suffix = 1;

                while (DB::table('users')->where('login', $candidate)->where('id', '!=', $user->id)->exists()) {
                    $candidate = $login.$suffix;
                    $suffix++;
                }

                DB::table('users')->where('id', $user->id)->update([
                    'login' => $candidate,
                    'role' => $user->role ?: 'agent',
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['login']);
            $table->dropUnique(['contact']);
            $table->dropUnique(['matricule']);
            $table->dropColumn([
                'prenom',
                'login',
                'contact',
                'matricule',
                'role',
                'avatar',
                'code_pin',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
