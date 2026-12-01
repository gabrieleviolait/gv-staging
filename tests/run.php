<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=sys_get_temp_dir().'/gvs-test-'.bin2hex(random_bytes(6));mkdir($root);define('ABSPATH',$root.'/');
function wp_normalize_path($p){return str_replace('\\','/',$p);}
require dirname(__DIR__).'/includes/class-replace.php';require dirname(__DIR__).'/includes/class-engine.php';
$n=0;function check($ok,$label){global $n;if(!$ok)throw new RuntimeException('FAIL '.$label);$n++;echo "PASS $label\n";}
function call_private($name,&$j,$end){$m=new ReflectionMethod(GVS_Engine::class,$name);$m->setAccessible(true);return $m->invokeArgs(null,[&$j,$end]);}
function fail_expected($fn,$label){$ok=false;try{$fn();}catch(RuntimeException $e){$ok=true;}check($ok,$label);}
$from='https://example.test';$to=$from.'/gv-stage-test-123456abcdef';$r=new GVS_Replace([$from=>$to,str_replace('/','\\/',$from)=>str_replace('/','\\/',$to),rawurlencode($from)=>rawurlencode($to)]);
check($r->value($from.'/post')===$to.'/post','plain URL');
check($r->value('nothing')==='nothing','unchanged text');
check(unserialize($r->value(serialize(['url'=>$from,'nested'=>['accent'=>'è'.$from],'n'=>4])))===['url'=>$to,'nested'=>['accent'=>'è'.$to],'n'=>4],'nested arrays and UTF-8 byte lengths');
check(unserialize(unserialize($r->value(serialize(serialize($from)))))===$to,'nested serialized string');
check(json_decode($r->value(json_encode(['url'=>$from])),true)['url']===$to,'escaped JSON URL');
check(rawurldecode($r->value(rawurlencode($from)))===$to,'percent encoded URL');
$o=(object)['url'=>$from];check(unserialize($r->value(serialize($o)))->url===$to,'object property (no instantiation by rewriter)');
class GVS_TestObject {private $u;function __construct($u){$this->u=$u;}function get(){return $this->u;}}
check(unserialize($r->value(serialize(new GVS_TestObject($from))))->get()===$to,'private serialized property');
$a=$from;$arr=[&$a,&$a];$out=unserialize($r->value(serialize($arr)));$out[0]='changed';check($out[1]==='changed','serialized references preserved');
fail_expected(fn()=>$r->value('s:2:"'.$from.'";'),'malformed serialized data rejected');
fail_expected(fn()=>$r->value('C:3:"Foo":'.strlen($from).':{'.$from.'}'),'custom serialized payload rejected safely');
fail_expected(fn()=>$r->value(' '.serialize($from)),'ambiguous leading whitespace rejected');
$folder='gv-stage-test-123456abcdef';$p=$root.'/'.$folder;mkdir($p);file_put_contents($p.'/.gv-owner','123456abcdef');file_put_contents($p.'/.htaccess','test');file_put_contents($p.'/.htpasswd','test');mkdir($p.'/wp-content');mkdir($root.'/wp-content');mkdir($root.'/wp-content/uploads');file_put_contents($root.'/wp-content/uploads/large.txt',str_repeat('x',4500000));file_put_contents($root.'/wp-content/uploads/x.php.jpg','no');file_put_contents($root.'/wp-content/uploads/.hidden','no');file_put_contents($root.'/index.php','<?php echo 1;');$linked=@symlink($root.'/index.php',$root.'/wp-content/uploads/link.txt');
$j=['id'=>'123456abcdef','folder'=>$folder,'stack'=>[['rel'=>'','i'=>0,'items'=>['wp-content/uploads','index.php']]],'current'=>null,'files'=>0,'bytes'=>0,'skipped'=>0,'status'=>'copying','created_tables'=>[]];
for($i=0;$i<10&&$j['status']==='copying';$i++)call_private('file_step',$j,microtime(true)+2);
check($j['status']==='database'&&$j['files']===2,'file phase completes');
check(hash_file('sha256',$p.'/wp-content/uploads/large.txt')===hash_file('sha256',$root.'/wp-content/uploads/large.txt'),'large file copied byte for byte');
check(!file_exists($p.'/wp-content/uploads/x.php.jpg')&&!file_exists($p.'/wp-content/uploads/.hidden')&&(!$linked||!file_exists($p.'/wp-content/uploads/link.txt')),'unsafe files and symbolic links skipped');
$escapeLink=@symlink($root.'/wp-content',$p.'/outside');$j['delete_stack']=[['rel'=>'']];check(call_private('delete_step',$j,microtime(true)+5)===true,'owned stage deletion');check(!is_dir($p)&&is_file($root.'/index.php')&&is_file($root.'/wp-content/uploads/large.txt'),'source remains after deletion');
$bad=$j;$bad['folder']='../outside';fail_expected(function()use(&$bad){call_private('file_step',$bad,microtime(true)+2);},'invalid path rejected');
function cleanup($p){if(is_link($p)||is_file($p)){unlink($p);return;}if(is_dir($p)){foreach(scandir($p) as $f)if($f!=='.'&&$f!=='..')cleanup($p.'/'.$f);rmdir($p);}}
cleanup($root);echo "OK $n tests\n";
