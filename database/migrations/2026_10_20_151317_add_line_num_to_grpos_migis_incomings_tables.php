<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grpos', function (Blueprint $table) {
            $table->unsignedInteger('line_num')->nullable()->after('grpo_no');
            $table->index(['grpo_no', 'line_num'], 'grpos_grpo_no_line_num_idx');
        });

        Schema::table('migis', function (Blueprint $table) {
            $table->unsignedInteger('line_num')->nullable()->after('doc_no');
            $table->index(['doc_no', 'line_num'], 'migis_doc_no_line_num_idx');
        });

        Schema::table('incomings', function (Blueprint $table) {
            $table->unsignedInteger('line_num')->nullable()->after('doc_no');
            $table->index(['doc_no', 'line_num'], 'incomings_doc_no_line_num_idx');
        });
    }

    public function down(): void
    {
        Schema::table('grpos', function (Blueprint $table) {
            $table->dropIndex('grpos_grpo_no_line_num_idx');
            $table->dropColumn('line_num');
        });

        Schema::table('migis', function (Blueprint $table) {
            $table->dropIndex('migis_doc_no_line_num_idx');
            $table->dropColumn('line_num');
        });

        Schema::table('incomings', function (Blueprint $table) {
            $table->dropIndex('incomings_doc_no_line_num_idx');
            $table->dropColumn('line_num');
        });
    }
};
