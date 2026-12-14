<?php
require __DIR__.'/../addon/nfcom_native_api.php';
class MKAC_PERMISSAO {public static function name_changes_per_release($operator,$permission){return $operator==='allowed'&&$permission==='perm_config';}}
class MKAC_OPCAO {
 public static function read_for_this_release($name,$optional=null){return $name==='realname'?'Fixture':'';}
 public static function write_for_this_release($name,$value){throw new RuntimeException('Writer must never run');}
}
if(!bf_nfcom_native_permission('allowed','perm_config'))throw new Exception('Allowed permission lost');
if(bf_nfcom_native_permission('denied','perm_config')||bf_nfcom_native_permission('','perm_config')||bf_nfcom_native_permission('allowed','perm_mensagem'))throw new Exception('Permission expanded');
if(bf_nfcom_native_option('realname')!=='Fixture')throw new Exception('Wrong option method');
class AmbiguousNative {public static function a($x,$y){} public static function b($x,$y){}}
try{bf_nfcom_native_method('AmbiguousNative',2,2);throw new Exception('Ambiguous interface accepted');}catch(RuntimeException $expected){}
echo "OK: nomes variaveis, getter sem escrita, permissoes negadas preservadas e interface ambigua recusada.\n";
