<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('whatsapp_number', 16)->nullable();
            $table->timestamp('whatsapp_opted_in_at')->nullable();
            $table->foreignId('whatsapp_opted_in_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('whatsapp_consent_note')->nullable();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->restrictOnDelete();
            $table->string('name', 128);
            $table->string('language', 20);
            $table->timestamps();
            $table->unique(['institute_id', 'name', 'language']);
        });

        Schema::create('whatsapp_reminder_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('whatsapp_template_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('hour')->default(9);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('whatsapp_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_fee_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('whatsapp_template_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('recipient_last_four', 4)->nullable();
            $table->string('provider_message_id')->nullable();
            $table->string('outcome', 255)->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->date('attempt_local_date')->nullable();
            $table->timestamps();
            $table->index(['institute_id', 'created_at']);
            $table->index(['institute_id', 'attempt_local_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_reminders');
        Schema::dropIfExists('whatsapp_reminder_settings');
        Schema::dropIfExists('whatsapp_templates');
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('whatsapp_opted_in_by');
            $table->dropColumn(['whatsapp_number', 'whatsapp_opted_in_at', 'whatsapp_consent_note']);
        });
    }
};
