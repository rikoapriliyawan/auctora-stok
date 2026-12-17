<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class KatalogTest extends TestCase {
 use RefreshDatabase;
 public function test_katalog_bisa_diakses_tanpa_token():void{$this->getJson('/api/v1/katalog')->assertOk()->assertJson(['data'=>[]]);}
 public function test_admin_katalog_memerlukan_token():void{$this->postJson('/api/v1/admin/katalog/kategori',['nama'=>'Kaos'])->assertUnauthorized();}
}
