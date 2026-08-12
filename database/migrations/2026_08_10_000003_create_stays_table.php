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
        Schema::create('stays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->onDelete('restrict')->onUpdate('cascade');
            $table->foreignId('room_id')->constrained('rooms')->onDelete('restrict')->onUpdate('cascade');
            $table->foreignId('primary_guest_id')->constrained('guests')->onDelete('restrict')->onUpdate('cascade');
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->string('status')->default('checked_in');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index justifiés pour les recherches fréquentes
            $table->index('reservation_id');
            $table->index('room_id');
            $table->index('primary_guest_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stays');
    }
};