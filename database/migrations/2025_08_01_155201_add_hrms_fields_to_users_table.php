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
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_id')->unique()->nullable()->after('email');
            $table->string('phone')->nullable()->after('employee_id');
            $table->date('date_of_birth')->nullable()->after('phone');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('date_of_birth');
            $table->text('address')->nullable()->after('gender');
            $table->string('emergency_contact')->nullable()->after('address');
            $table->string('emergency_phone')->nullable()->after('emergency_contact');
            $table->date('joining_date')->nullable()->after('emergency_phone');
            $table->decimal('salary', 10, 2)->nullable()->after('joining_date');
            $table->foreignId('department_id')->nullable()->constrained()->after('salary');
            $table->foreignId('designation_id')->nullable()->constrained()->after('department_id');
            $table->foreignId('manager_id')->nullable()->constrained('users')->after('designation_id');
            $table->boolean('is_active')->default(true)->after('manager_id');
            $table->string('profile_photo')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('profile_photo');
            $table->string('last_login_ip')->nullable()->after('last_login_at');
            $table->text('last_login_device')->nullable()->after('last_login_ip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['designation_id']);
            $table->dropForeign(['manager_id']);
            $table->dropColumn([
                'employee_id',
                'phone',
                'date_of_birth',
                'gender',
                'address',
                'emergency_contact',
                'emergency_phone',
                'joining_date',
                'salary',
                'department_id',
                'designation_id',
                'manager_id',
                'is_active',
                'profile_photo',
                'last_login_at',
                'last_login_ip',
                'last_login_device',
            ]);
        });
    }
};

