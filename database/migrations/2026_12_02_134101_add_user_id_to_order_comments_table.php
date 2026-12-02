<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('order_comments', function (Blueprint $table) {
            // nullable: komentar lama (anonim dari endpoint public) tetap aman
            $table->unsignedBigInteger('user_id')->nullable()->after('order_id');
        });
    }

    public function down()
    {
        Schema::table('order_comments', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
    }
};