<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // IMPORTANT: force this migration to MySQL
    protected $connection = 'mysql';

    public function up(): void
    {
        Schema::create('statement_batches', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('usercode', 50);
            $table->string('mode', 20);          // salesperson|region|customers|all
            $table->integer('total')->default(0);

            $table->integer('processed')->default(0);
            $table->integer('completed')->default(0);
            $table->integer('errors')->default(0);

            $table->string('status', 20)->default('queued'); // queued|running|done
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_batches');
    }
};
