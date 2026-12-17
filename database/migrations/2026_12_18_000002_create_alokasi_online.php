<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('alokasi_online',function(Blueprint $t){$t->uuid('id')->primary();$t->string('fingerprint',64);$t->json('item');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('alokasi_online');}
};
