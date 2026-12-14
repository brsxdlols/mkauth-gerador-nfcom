<?php
/* Resolve the native public API by signature; method names vary by release. */
function bf_nfcom_native_method($class,$required,$total){
    if(!class_exists($class))throw new RuntimeException('Interface nativa indisponivel: '.$class);
    $matches=array();
    foreach((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method){
        if($method->isStatic()&&!$method->isConstructor()&&$method->getNumberOfRequiredParameters()===$required&&$method->getNumberOfParameters()===$total)$matches[]=$method->getName();
    }
    if(count($matches)!==1)throw new RuntimeException('Interface nativa desta versao nao reconhecida: '.$class);
    return array($class,$matches[0]);
}
function bf_nfcom_native_permission($operator,$permission){
    if(!is_string($operator)||$operator==='')return false;
    return (bool)call_user_func(bf_nfcom_native_method('MKAC_PERMISSAO',2,2),$operator,$permission);
}
function bf_nfcom_native_option($name){
    return (string)call_user_func(bf_nfcom_native_method('MKAC_OPCAO',1,2),$name);
}
