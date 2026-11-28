<?php
/** Isolated identity migration regression: in-memory database double; no live DB. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); }
function __(string $s, string $d='glpi'): string { return $s; }
class Plugin {
    public static bool $old = false;
    public static bool $new = true;
    public static function isPluginActive($name): bool { return $name === 'stusersbygroup' ? self::$new : self::$old; }
}
define('GLPI_VERSION', $argv[1] ?? '12.0.2');
require dirname(__DIR__) . '/src/IdentityMigration.php';
use GlpiPlugin\Stusersbygroup\IdentityMigration as M;
$checks=0;
function check(bool $value,string $message): void { global $checks; if (!$value) throw new RuntimeException($message); ++$checks; }
function rejects(callable $f): bool { try { $f(); } catch (Throwable) { return true; } return false; }
$old=M::OLD; $new=M::NEW;
$native='Glpi\\Form\\QuestionType\\QuestionTypeShortText';
$oldLabel='Keep label ' . $old . ' "raw_question_type":' . json_encode($old);
$data=[['question_id'=>3,'question_label'=>$oldLabel,'raw_question_type'=>$old,'raw_answer'=>['itemtype'=>'User','items_id'=>21,'label'=>$oldLabel]],['question_id'=>4,'question_label'=>'X','raw_question_type'=>$native,'raw_answer'=>$old]];
$raw=json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
[$result,$count]=M::rewriteAnswers($raw,$old,$new);
$expected=$data; $expected[0]['raw_question_type']=$new;
check($count===1,'count'); check(json_decode($result,true)===$expected,'only metadata changes');
check(M::rewriteAnswers($result,$new,$old)===[$raw,1],'byte-perfect round trip');
check(M::rewriteAnswers(json_encode([$data[1]]),$old,$new)[1]===0,'native answer unchanged');
check(M::rewriteAnswers('[]',$old,$new)===['[]',0],'empty list');
check(rejects(fn()=>M::rewriteAnswers('{broken',$old,$new)),'invalid JSON');
$nested=$data; $nested[0]['raw_answer']['raw_question_type']=$old;
check(rejects(fn()=>M::rewriteAnswers(json_encode($nested),$old,$new)),'ambiguous nested metadata refused');
$large='[{"question_id":3,"raw_question_type":'.json_encode($old).',"raw_answer":123456789012345678901234567890}]';
check(str_contains(M::rewriteAnswers($large,$old,$new)[0], '123456789012345678901234567890'),'large integer preserved verbatim');
class FakeDb {
    public string $dbhost='test'; public string $dbdefault='test'; public bool $slave=false; public string $mode='1'; public string $engine='InnoDB';
    public array $rows; public ?array $snapshot=null; public int $writes=0; public int $last=0; public int $failAt=0;
    function __construct($raw,$native) { $this->rows=['glpi_forms_questions'=>[3=>['id'=>3,'type'=>M::OLD,'extra_data'=>'{"groups_id":9}'],4=>['id'=>4,'type'=>$native]],'glpi_forms_answerssets'=>[20=>['id'=>20,'answers'=>$raw],21=>['id'=>21,'answers'=>'[]']]]; }
    function tableExists($t) { return isset($this->rows[$t]); }
    function fieldExists($t,$c) { return isset(reset($this->rows[$t])[$c]); }
    function isSlave() { return $this->slave; }
    function request($q) {
        $table=$q['FROM'];
        if ($table==='glpi_configs') return [['value'=>$this->mode]];
        if ($table==='information_schema.TABLES') return array_map(fn($t)=>['TABLE_NAME'=>$t,'ENGINE'=>$this->engine],array_keys(M::TABLES));
        $rows=$this->rows[$table];
        foreach ($q['WHERE'] as $k=>$v) { $rows=array_filter($rows,fn($row)=>is_array($v)?$row[$k]>$v[1]:$row[$k]===$v); }
        return array_slice(array_values($rows),0,$q['LIMIT']??count($rows));
    }
    function beginTransaction() { $this->snapshot=$this->rows; }
    function commit() { $this->snapshot=null; }
    function rollBack() { $this->rows=$this->snapshot; $this->snapshot=null; }
    function update($t,$params,$where) { ++$this->writes; if ($this->failAt===$this->writes) return false; $this->rows[$t][$where['id']]=array_replace($this->rows[$t][$where['id']],$params); $this->last=1; return true; }
    function affectedRows() { return $this->last; }
}
$db=new FakeDb($raw,$native); $original=$db->rows; $plan=M::plan($db);
check(count($plan['rows'])===2 && $db->writes===0,'dry run');
check(!str_contains(json_encode($plan),$oldLabel),'plan does not contain historical user values');
$db->mode='0'; check(rejects(fn()=>M::execute($db,$plan,false))&&$db->writes===0,'maintenance guard'); $db->mode='1';
Plugin::$old=true; check(rejects(fn()=>M::execute($db,$plan,false))&&$db->writes===0,'old plugin active guard'); Plugin::$old=false;
$db->slave=true; check(rejects(fn()=>M::execute($db,$plan,false)),'replica refused'); $db->slave=false;
$db->engine='MyISAM'; check(rejects(fn()=>M::execute($db,$plan,false)),'nontransactional table refused'); $db->engine='InnoDB';
$db->rows['glpi_forms_answerssets'][20]['answers']='[]'; check(rejects(fn()=>M::execute($db,$plan,false))&&$db->writes===0,'stale plan'); $db->rows=$original;
$db->failAt=2; check(rejects(fn()=>M::execute($db,$plan,false))&&$db->rows===$original,'rollback on second write failure'); $db->failAt=0;
check(M::execute($db,$plan,false)===2,'apply');
check($db->rows['glpi_forms_questions'][3]['type']===$new && $db->rows['glpi_forms_questions'][3]['extra_data']===$original['glpi_forms_questions'][3]['extra_data'],'question group preserved');
check(json_decode($db->rows['glpi_forms_answerssets'][20]['answers'],true)===$expected,'answer snapshot preserved');
check(M::plan($db)['rows']===[],'migration idempotent dry run');
check(rejects(fn()=>M::execute($db,$plan,false)),'old plan cannot be reapplied');
$migrated=$db->rows; $db->rows['glpi_forms_answerssets'][20]['answers']='[]'; check(rejects(fn()=>M::execute($db,$plan,true))&&$db->rows['glpi_forms_questions'][3]['type']===$new,'rollback refuses drift and reverts partial work'); $db->rows=$migrated;
$db->rows['glpi_forms_questions'][99]=['id'=>99,'type'=>$new]; check(rejects(fn()=>M::execute($db,$plan,true)),'rollback refuses new references after cutover'); unset($db->rows['glpi_forms_questions'][99]);
check(M::execute($db,$plan,true)===2 && $db->rows===$original,'exact rollback');
$other=new FakeDb($raw,$native); $other->dbdefault='other'; check(rejects(fn()=>M::execute($other,$plan,false)),'wrong database refused');
$mixed=$data; $mixed[1]['raw_question_type']=$new; $db->rows['glpi_forms_answerssets'][20]['answers']=json_encode($mixed); check(rejects(fn()=>M::plan($db)),'mixed identities in one answer-set refused');
echo "OK $checks migration checks using simulated DB; no real database or HTTP.\n";
