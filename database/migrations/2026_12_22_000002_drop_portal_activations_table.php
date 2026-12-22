<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The activation key moved to a file; only portals that ran the first version have this table. */
    public function up(): void
    {
        Schema::dropIfExists('portal_activations');
    }

    public function down(): void {}
};
