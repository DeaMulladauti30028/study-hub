<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            // Link to group (keeps naming consistent with your other tables: study_group_id)
            $table->foreignIdFor(\App\Models\StudyGroup::class)
                  ->constrained()
                  ->cascadeOnDelete();

            // Polymorphic target (Contribution | ContributionComment | GroupMaterial)
            $table->morphs('reportable'); // reportable_type (string), reportable_id (bigint)

            // Who reported
            $table->foreignIdFor(\App\Models\User::class, 'reporter_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Minimal fields for v1
            $table->string('reason', 50)->nullable();     // e.g., spam/offensive/off-topic
            $table->string('status', 20)->default('open'); // keep string for SQLite compatibility

            $table->timestamps();

            // Prevent duplicate reports by the same user on the same item
            $table->unique(['reporter_id', 'reportable_type', 'reportable_id'], 'uniq_report_once_per_user');

            // Helpful indexes for queue filtering
            $table->index(['study_group_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
