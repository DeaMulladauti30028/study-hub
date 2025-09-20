
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('study_groups', 'course_id')) {
            Schema::table('study_groups', function (Blueprint $table) {
                // If you had a FK, drop it safely across drivers
                try { $table->dropForeign(['course_id']); } catch (\Throwable $e) {}
                $table->dropColumn('course_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('study_groups', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
        });
    }
};