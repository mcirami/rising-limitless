<?php
namespace App { class Privilege {const ROLE_GOD=0;const ROLE_ADMIN=1;const ROLE_MANAGER=2;const ROLE_AFFILIATE=3;} }
namespace LeadMax\TrackYourStats\System {class TestPermissions{public function can($x){return $GLOBALS['case']['can_edit'];}} class Session{static function userID(){return $GLOBALS['case']['actor'];}static function userType(){return $GLOBALS['case']['role'];}static function permissions(){return new TestPermissions;}} }
namespace LeadMax\TrackYourStats\User {class Login {} class Privileges {static function findUserType($x){return $x===1?0:3;}}}
namespace LeadMax\TrackYourStats\Database {class DatabaseConnection {static function getInstance(){throw new \RuntimeException('past_guard');}}}
namespace {
function post($key){if($key==='first_name')throw new \RuntimeException('past_guard');return $GLOBALS['case']['post'][$key]??null;}
function abort($status,$message){throw new \RuntimeException('blocked_'.$status);}
$source = $argv[1] ?? dirname(__DIR__, 2).'/src/User/User.php';
require $source;
$cases=[
 ['affiliate self',2,3,2,2,false,'past_guard'],
 ['posted God ID differs from authorized page',2,3,2,1,false,'blocked_403'],
 ['admin directly targets God',2,1,1,1,true,'blocked_403'],
 ['manager directly targets God',2,2,1,1,true,'blocked_403'],
 ['God self',1,0,1,1,true,'past_guard'],
 ['God edits affiliate',1,0,2,2,true,'past_guard'],
 ['other-account edit without permission',3,3,2,2,false,'blocked_403'],
 ['missing authentication',0,false,1,1,true,'blocked_403'],
 ['invalid submitted target',1,0,1,'1not-an-id',true,'blocked_403'],
];
foreach($cases as [$label,$actor,$role,$get,$post,$can,$expected]){
 $GLOBALS['case']=['actor'=>$actor,'role'=>$role,'post'=>['idrep'=>$post,'button'=>'Update'],'can_edit'=>$can];$_GET=['idrep'=>$get];
 $u=(new \ReflectionClass(\LeadMax\TrackYourStats\User\User::class))->newInstanceWithoutConstructor();
 try{$u->Update('/unused');throw new \Exception('Unexpected completion');}catch(\RuntimeException $e){if($e->getMessage()!==$expected)throw new \Exception($label.': expected '.$expected.' got '.$e->getMessage());}
}
echo 'Passed '.count($cases).' authorization cases for '.basename($source).PHP_EOL;
}
