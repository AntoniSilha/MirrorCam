<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'google_id')) {
            return;
        }

        $hasIndex = collect(Schema::getIndexes('users'))
            ->contains(fn (array $index) => $index['name'] === 'users_google_id_index');

        if ($hasIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['google_id']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('google_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'google_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->index()->after('id_akun');
        });
    }
};
