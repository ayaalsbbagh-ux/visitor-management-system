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
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('national_id')->unique(); // الرقم الوطني فريد لمنع التكرار
            $table->string('first_name');
            $table->string('last_name');
            $table->string('father_name')->nullable(); // اسم الأب
            $table->string('mother_name')->nullable(); // اسم الأم
            $table->string('address')->nullable();     // السكن / العنوان
            $table->string('phone')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
