<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {Schema::table('projects',fn(Blueprint $table)=>$table->boolean('hide_preview_gallery')->default(false));}
    public function down(): void {Schema::table('projects',fn(Blueprint $table)=>$table->dropColumn('hide_preview_gallery'));}
};
