<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('todos', function (Blueprint $table) {
            $table->boolean('completed')->default(false)->after('folder_id');
            $table->datetime('completed_at')->nullable()->after('completed');

            // Add indexes for better performance
            $table->index('completed');
            $table->index('completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('todos', function (Blueprint $table) {
            $table->dropIndex(['completed']);
            $table->dropIndex(['completed_at']);
            $table->dropColumn(['completed', 'completed_at']);
        });
    }
};
