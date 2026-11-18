<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('password');
            $table->string('role')->nullable(); // null, operator, admin
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('turbine_caches', function (Blueprint $table) {
            $table->id();
            $table->integer('turbine_id');
            $table->string('field_name');
            $table->string('value')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['turbine_id', 'field_name']);
        });

        Schema::create('actions', function (Blueprint $table) {
            $table->id();
            $table->integer('turbine_id');
            $table->string('type');
            $table->string('username');
            $table->integer('pitch')->nullable();
            $table->integer('yaw')->nullable();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->integer('turbine_id');
            $table->string('type');
            $table->string('status');
            $table->string('acknowledged')->default('unacknowledged');
            $table->timestamps();
        });

        Schema::create('logs', function (Blueprint $table) {
            $table->id();
            $table->integer('turbine_id');
            $table->timestamp('timestamp')->nullable();
            $table->string('level');
            $table->text('message');
            $table->char('message_hash', 64);
            $table->timestamps();

            $table->unique(['turbine_id', 'timestamp', 'message_hash'], 'log_unique_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logs');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('actions');
        Schema::dropIfExists('turbine_caches');
        Schema::dropIfExists('users');
    }
};
