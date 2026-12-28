<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['trainings', 'administrative_documents', 'training_assignments'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->softDeletes();
                });
            }
        }

        if (Schema::hasTable('administrative_documents') && ! Schema::hasColumn('administrative_documents', 'completed_at')) {
            Schema::table('administrative_documents', function (Blueprint $table): void {
                $table->timestamp('completed_at')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('administrative_documents') && Schema::hasColumn('administrative_documents', 'completed_at')) {
            Schema::table('administrative_documents', function (Blueprint $table): void {
                $table->dropColumn('completed_at');
            });
        }

        foreach (['trainings', 'administrative_documents', 'training_assignments'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
