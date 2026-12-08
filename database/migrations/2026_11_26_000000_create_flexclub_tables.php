<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->enum('role', ['client', 'trainer', 'admin'])->default('client');
            $table->rememberToken();
            $this->timestamps($table);
        });

        Schema::create('gyms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('address');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps($table);
        });

        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->string('specialty', 120);
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps($table);
        });

        Schema::create('trainer_gym', function (Blueprint $table) {
            $table->foreignId('trainer_id')->constrained('trainers');
            $table->foreignId('gym_id')->constrained('gyms');
            $table->boolean('is_active')->default(true);
            $this->timestamps($table);
            $table->primary(['trainer_id', 'gym_id']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->enum('kind', ['fixed', 'custom']);
            $table->unsignedTinyInteger('duration_months')->nullable();
            $table->unsignedSmallInteger('visits_limit')->nullable();
            $table->unsignedInteger('price_kopecks');
            $table->boolean('is_active')->default(true);
            $this->timestamps($table);
        });

        Schema::create('membership_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('gym_id')->constrained('gyms');
            $table->foreignId('plan_id')->constrained('plans');
            $table->unsignedTinyInteger('duration_months');
            $table->unsignedTinyInteger('visits_per_month')->nullable();
            $table->unsignedSmallInteger('visits_limit');
            $table->unsignedInteger('price_kopecks');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->date('start_on')->nullable();
            $table->date('end_on')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $this->timestamps($table);
            $table->unique(['id', 'user_id']);
            $table->index(['user_id', 'status', 'gym_id', 'start_on', 'end_on'], 'memberships_user_status_period_idx');
        });

        Schema::create('training_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('trainers');
            $table->foreignId('gym_id')->constrained('gyms');
            $table->string('title', 120);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $this->timestamps($table);
            $table->index(['gym_id', 'starts_at']);
            $table->foreign(['trainer_id', 'gym_id'])->references(['trainer_id', 'gym_id'])->on('trainer_gym');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('slot_id')->constrained('training_slots');
            $table->foreignId('membership_id');
            $table->enum('status', ['booked', 'cancelled', 'attended', 'missed'])->default('booked');
            $table->dateTime('attended_at')->nullable();
            $this->timestamps($table);
            $table->unique(['user_id', 'slot_id']);
            $table->index(['slot_id', 'status']);
            $table->index(['membership_id', 'status']);
            $table->foreign(['membership_id', 'user_id'])->references(['id', 'user_id'])->on('membership_requests');
        });

        Schema::create('chat_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('trainer_id')->constrained('trainers');
            $this->timestamps($table);
            $table->unique(['user_id', 'trainer_id']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('chat_threads');
            $table->foreignId('sender_id')->constrained('users');
            $table->string('body', 2000);
            $this->timestamps($table);
            $table->index(['thread_id', 'id']);
        });

        $this->addChecks();
        $this->insertCatalog();
    }

    private function timestamps(Blueprint $table): void
    {
        $table->timestamp('created_at')->useCurrent();
        $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
    }

    private function addChecks(): void
    {
        // Laravel 12 Blueprint has no method for CHECK constraints.
        DB::statement(<<<'SQL'
            ALTER TABLE plans
                ADD CONSTRAINT plans_positive_price CHECK (price_kopecks > 0),
                ADD CONSTRAINT plans_kind_parameters CHECK (
                    (kind = 'fixed' AND duration_months IS NOT NULL AND duration_months BETWEEN 0 AND 12
                        AND visits_limit IS NOT NULL AND visits_limit > 0)
                    OR (kind = 'custom' AND duration_months IS NULL AND visits_limit IS NULL)
                )
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE membership_requests
                ADD CONSTRAINT memberships_positive_values CHECK (duration_months BETWEEN 0 AND 12 AND visits_limit > 0 AND price_kopecks > 0),
                ADD CONSTRAINT memberships_custom_limit CHECK (
                    visits_per_month IS NULL OR (visits_per_month BETWEEN 1 AND 24
                        AND duration_months >= 1 AND visits_limit = visits_per_month * duration_months)
                ),
                ADD CONSTRAINT memberships_approved_period CHECK (
                    (status = 'approved' AND start_on IS NOT NULL AND end_on IS NOT NULL AND end_on > start_on)
                    OR (status <> 'approved' AND start_on IS NULL AND end_on IS NULL)
                ),
                ADD CONSTRAINT memberships_rejection_reason CHECK (
                    status <> 'rejected' OR (rejection_reason IS NOT NULL AND CHAR_LENGTH(TRIM(rejection_reason)) > 0)
                ),
                ADD CONSTRAINT memberships_decision_actor CHECK (
                    (status = 'pending' AND decided_by IS NULL) OR (status <> 'pending' AND decided_by IS NOT NULL)
                )
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE training_slots
                ADD CONSTRAINT slots_valid_period CHECK (ends_at > starts_at),
                ADD CONSTRAINT slots_positive_capacity CHECK (capacity > 0)
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE bookings ADD CONSTRAINT bookings_attendance_timestamp CHECK (
                (status = 'attended' AND attended_at IS NOT NULL) OR (status <> 'attended' AND attended_at IS NULL)
            )
            SQL);
        DB::statement('ALTER TABLE chat_messages ADD CONSTRAINT chat_messages_nonempty CHECK (CHAR_LENGTH(TRIM(body)) > 0)');
    }

    private function insertCatalog(): void
    {
        DB::table('gyms')->insert([
            ['name' => 'Алтайская', 'address' => 'Томск, ул. Алтайская, 159/3'],
            ['name' => 'Киевская', 'address' => 'Томск, ул. Киевская, 139'],
        ]);
        DB::table('plans')->insert([
            ['name' => 'Разовое посещение', 'kind' => 'fixed', 'duration_months' => 0, 'visits_limit' => 1, 'price_kopecks' => 30000],
            ['name' => '4 тренировки в месяц', 'kind' => 'fixed', 'duration_months' => 1, 'visits_limit' => 4, 'price_kopecks' => 100000],
            ['name' => '8 тренировок в месяц', 'kind' => 'fixed', 'duration_months' => 1, 'visits_limit' => 8, 'price_kopecks' => 350000],
            ['name' => '12 тренировок в месяц', 'kind' => 'fixed', 'duration_months' => 1, 'visits_limit' => 12, 'price_kopecks' => 500000],
            ['name' => '8 тренировок за 2 месяца', 'kind' => 'fixed', 'duration_months' => 2, 'visits_limit' => 8, 'price_kopecks' => 550000],
            ['name' => '8 тренировок за 3 месяца', 'kind' => 'fixed', 'duration_months' => 3, 'visits_limit' => 8, 'price_kopecks' => 800000],
            ['name' => 'Настраиваемый абонемент', 'kind' => 'custom', 'duration_months' => null, 'visits_limit' => null, 'price_kopecks' => 45000],
        ]);
    }

    public function down(): void
    {
        foreach (['chat_messages', 'chat_threads', 'bookings', 'training_slots', 'membership_requests',
            'plans', 'trainer_gym', 'trainers', 'gyms', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
