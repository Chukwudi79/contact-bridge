<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_sources', function (Blueprint $table) {
            $table->string('acknowledgement_subject', 255)->nullable();
            $table->text('acknowledgement_body')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contact_sources', function (Blueprint $table) {
            $table->dropColumn(['acknowledgement_subject', 'acknowledgement_body']);
        });
    }
};
