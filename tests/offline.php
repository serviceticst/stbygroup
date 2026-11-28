<?php
/** Isolated GLPI 11 logic checks with small contract doubles, no DB or HTTP. */
namespace { if (PHP_SAPI !== 'cli') { http_response_code(404); exit(2); } class User {} }
namespace Glpi\DBAL { interface JsonFieldInterface extends \JsonSerializable { public static function jsonDeserialize(array $data): self; } }
namespace Glpi\Form\Condition { enum ValueOperator { case EQUALS; case NOT_EQUALS; case CONTAINS; } class ConditionData {} }
namespace Glpi\Form\Condition\ConditionHandler {
    interface ConditionHandlerInterface {
        public function getSupportedValueOperators(): array;
        public function getTemplate(): ?string;
        public function getTemplateParameters(\Glpi\Form\Condition\ConditionData $condition): array;
        public function applyValueOperator(mixed $a, \Glpi\Form\Condition\ValueOperator $operator, mixed $b): bool;
    }
}
namespace {
    use Glpi\Form\Condition\ValueOperator as Op;
    use GlpiPlugin\Stusersbygroup\Input;
    use GlpiPlugin\Stusersbygroup\QuestionType\GroupConfig;
    use GlpiPlugin\Stusersbygroup\Condition\UserConditionHandler;
    foreach (['Input.php','QuestionType/GroupConfig.php','Condition/UserConditionHandler.php'] as $file) require dirname(__DIR__).'/src/'.$file;
    $checks=0;
    function same($a,$b):void { global $checks; if ($a!==$b) throw new \RuntimeException('Unexpected result'); ++$checks; }
    same(['groups_id'=>17], GroupConfig::jsonDeserialize(['groups_id'=>'17'])->jsonSerialize());
    same(0,GroupConfig::jsonDeserialize(['groups_id'=>17,'extra'=>1])->getGroupId());
    foreach ([null,false,true,0,-1,1.0,'','01',' 1','1e2',[],str_repeat('9',80)] as $bad) {
        same(null,Input::positiveId($bad)); same(0,GroupConfig::jsonDeserialize(['groups_id'=>$bad])->getGroupId());
    }
    $h=new UserConditionHandler(); $ref=['itemtype'=>'User','items_id'=>17]; $answer=$ref+['label'=>'Name'];
    same(true,$h->applyValueOperator('17',Op::EQUALS,$ref));
    same(true,$h->applyValueOperator($answer,Op::EQUALS,$ref));
    same(false,$h->applyValueOperator($answer,Op::NOT_EQUALS,$ref));
    same(true,$h->applyValueOperator('18',Op::NOT_EQUALS,$ref));
    same(false,$h->applyValueOperator('18',Op::EQUALS,$ref));
    same(false,$h->applyValueOperator('17',Op::CONTAINS,$ref));
    same(false,$h->applyValueOperator('17',Op::EQUALS,['itemtype'=>'Group','items_id'=>17]));
    same(false,$h->applyValueOperator('01',Op::NOT_EQUALS,$ref));
    same(false,$h->applyValueOperator('',Op::EQUALS,$ref));
    same(true,$h->applyValueOperator('',Op::NOT_EQUALS,$ref));
    echo "OK $checks local checks with simulated GLPI 11 contracts; no real core, DB or HTTP.\n";
}
