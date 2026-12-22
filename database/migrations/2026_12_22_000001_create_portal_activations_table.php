<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_activations', function (Blueprint $table) {
            $table->id();
            $table->char('key_hash', 64)->nullable();
            $table->timestamp('activated_at');
        });

        // A portal that is already in use was installed before keys existed; an update must not lock it.
        if (DB::table('users')->exists()) {
            DB::table('portal_activations')->insert(['key_hash' => null, 'activated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_activations');
    }
};
