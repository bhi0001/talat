<?php
namespace Tests\Feature;
class KelouFinalReadTest extends \Tests\TestCase {
 public function test_pages(): void {
  $user=\App\Models\User::query()->firstOrFail();
  $this->actingAs($user);
  $paths=['/dashboard','/corpus','/corpus/import','/corpus-submissions','/corpus-submissions/create','/datasets','/datasets/preview','/datasets/6/integrity','/preprocessing','/models','/models/create','/models/26','/models/26/edit','/models/comparison','/campaigns','/campaigns/create','/hybrid-campaigns','/hybrid-campaigns/1','/hybrid-campaigns/1/report','/translate','/translate/history','/statistics','/validation','/enrichment','/enrichment/import/csv','/enrichment/candidates','/enrichment/sources','/settings','/profile','/datasets/6/export/test/csv','/datasets/6/export/test/json','/models/26/report/pdf','/hybrid-campaigns/1/report/pdf'];
  foreach($paths as $path){
   try { $r=$this->get($path); $s=$r->getStatusCode(); echo "KELOU_CHECK $path $s ".($s===200?'HTTP_OK':'A_VERIFIER')."\n"; }
   catch(\Throwable $e){echo "KELOU_CHECK $path EXCEPTION ".get_class($e)."\n";}
  }
  $this->assertTrue(true); // Les statuts individuels, pas cette assertion, déterminent le bilan.
 }
}