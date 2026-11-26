<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->string('form_key', 100)->nullable()->index();
            $table->string('form_title', 200)->nullable();
            $table->string('organization', 200)->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->json('structured_payload')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->string('acknowledgement_status', 30)->default('not_requested');
        });
    }

    public function down(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->dropIndex(['form_key']);
            $table->dropColumn([
                'form_key', 'form_title', 'organization', 'contact_name', 'structured_payload',
                'pdf_path', 'acknowledgement_status',
            ]);
        });
    }
};
