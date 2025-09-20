<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('courses')) {
            Schema::drop('courses');
        }
    }

    public function down(): void
    {
        // Intentionally left empty (we're deprecating courses entirely).
    }
};
