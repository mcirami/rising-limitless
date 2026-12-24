<?php
namespace LeadMax\TrackYourStats\Database { class DatabaseConnection { public static function getInstance(){throw new \RuntimeException('Registration reached the database');} } }
namespace LeadMax\TrackYourStats\User { class Create { public static function activateAffiliate(...$args){throw new \RuntimeException('Registration attempted activation');} } }
namespace {
require $argv[1] ?? dirname(__DIR__,2).'/src/User/AffiliateSignUp.php';
$class=\LeadMax\TrackYourStats\User\AffiliateSignUp::class;
$cases=[[],['mid'=>'1'],['mid'=>'2','status'=>'1'],['mid'=>['1'],'tys_username'=>['x']],['tys_username'=>'valid-user','tys_email'=>'person@example.com','tys_password'=>'Example-only-Password-123','tys_confirm_password'=>'Example-only-Password-123','tys_first_name'=>'Example','tys_last_name'=>'Person']];
foreach($cases as $input){$_POST=$input;$signup=new $class;if($signup->getResult()!==$class::REGISTRATION_CLOSED)throw new \RuntimeException('Public signup was not closed');if($signup->registerUser()!==false)throw new \RuntimeException('Direct registration was not blocked');}
$withoutConstructor=(new \ReflectionClass($class))->newInstanceWithoutConstructor();if($withoutConstructor->registerUser()!==false)throw new \RuntimeException('Direct creation bypassed closure');
echo "Passed 11 public-registration closure cases\n";
}
