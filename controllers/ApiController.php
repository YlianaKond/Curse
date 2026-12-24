<?php
namespace app\controllers;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class ApiController extends Controller
{
    public $enableCsrfValidation = false;
    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $origin = Yii::$app->request->headers->get('Origin');
        $allowed = Yii::$app->params['allowedOrigins'] ?? [];
        if ($origin && in_array($origin, $allowed, true)) {
            Yii::$app->response->headers->set('Access-Control-Allow-Origin', $origin);
            Yii::$app->response->headers->set('Vary', 'Origin');
        }
        Yii::$app->response->headers->set('Access-Control-Allow-Headers', 'Authorization, Content-Type');
        Yii::$app->response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        if (Yii::$app->request->isOptions) { Yii::$app->response->statusCode=204; return false; }
        return parent::beforeAction($action);
    }
    protected function user()
    {
        $header = Yii::$app->request->headers->get('Authorization', '');
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) throw new UnauthorizedHttpException('Требуется Bearer-токен');
        $user = \app\models\User::findIdentityByAccessToken(trim($m[1]));
        if (!$user) throw new UnauthorizedHttpException('Недействительный токен');
        return $user;
    }
    protected function admin()
    {
        $u=$this->user();
        if ($u->role !== 'admin') throw new ForbiddenHttpException('Недостаточно прав');
        return $u;
    }
    protected function failValidation($model)
    {
        Yii::$app->response->statusCode=422;
        $errors=[];
        foreach ($model->getErrors() as $field=>$messages) $errors[$field]=implode('; ', $messages);
        return ['error'=>['code'=>422,'message'=>'Validation error','errors'=>$errors]];
    }
    protected function notFound($message='Ресурс не найден') { throw new NotFoundHttpException($message); }
    protected function jsonBody() { return Yii::$app->request->bodyParams; }
}
