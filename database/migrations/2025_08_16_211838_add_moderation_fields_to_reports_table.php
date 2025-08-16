<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->foreignIdFor(\App\Models\User::class, 'handled_by')->nullable()->after('status')
                  ->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable()->after('handled_by');
            $table->string('moderator_note', 255)->nullable()->after('handled_at');

            // status already exists; we’ll use: open | dismissed | action_taken
            $table->index(['status', 'handled_at']);
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['status', 'handled_at']);
            $table->dropColumn(['handled_by', 'handled_at', 'moderator_note']);
        });
    }
};
