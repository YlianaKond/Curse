<?php
namespace app\controllers;

use Yii;
use app\models\User;
use yii\web\UnauthorizedHttpException;

class AuthController extends ApiController
{
    public function actionRegister()
    {
        $p=$this->jsonBody(); $m=new User();
        $m->first_name=$p['first_name']??null; $m->last_name=$p['last_name']??null;
        $m->email=isset($p['email'])?mb_strtolower(trim($p['email'])):null;
        $password=$p['password']??'';
        $m->password_hash=Yii::$app->security->generatePasswordHash(is_string($password)?$password:'invalid');
        $m->role='employee'; $m->is_blocked=0; $m->created_at=date('Y-m-d H:i:s');
        if (!$m->validate()) return $this->failValidation($m);
        if (!is_string($password) || strlen($password)<6 || !preg_match('/^[A-Za-z0-9]+$/',$password)) {
            $m->addError('password','Пароль: не менее 6 символов, только латинские буквы и цифры');
            return $this->failValidation($m);
        }
        $m->save(false); Yii::$app->response->statusCode=204; return null;
    }
    public function actionLogin()
    {
        $p=$this->jsonBody(); $u=User::findByUsername($p['email']??'');
        if (!$u || !$u->validatePassword($p['password']??'') || $u->is_blocked) throw new UnauthorizedHttpException('Неверная почта или пароль');
        $u->access_token=Yii::$app->security->generateRandomString(64); $u->save(false);
        return ['data'=>['token'=>$u->access_token,'role'=>$u->role]];
    }
    public function actionLogout()
    {
        $u=$this->user(); $u->access_token=null; $u->save(false);
        Yii::$app->response->statusCode=204; return null;
    }
}
