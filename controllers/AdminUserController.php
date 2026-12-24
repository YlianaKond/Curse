<?php
namespace app\controllers;
use Yii;
use app\models\User;
use yii\web\NotFoundHttpException;
class AdminUserController extends ApiController
{
    public function actionIndex()
    {
        $this->admin(); $items=User::find()->orderBy(['id'=>SORT_ASC])->all();
        return ['data'=>array_map(fn($u)=>$u->publicData(),$items)];
    }
    public function actionView($id)
    {
        $this->admin(); $u=User::findOne($id); if(!$u)$this->notFound('Пользователь не найден');
        $docs=$u->getDocuments()->with(['category','documentFile'])->orderBy(['created_at'=>SORT_DESC])->all();
        return ['data'=>array_merge($u->publicData(),['documents'=>array_map(function($d){
            $x=$d->data(); $x['category']=$d->category?->name; return $x;
        },$docs)])];
    }
    public function actionUpdate($id)
    {
        $this->admin(); $u=User::findOne($id); if(!$u)$this->notFound('Пользователь не найден');
        $p=$this->jsonBody();
        if(isset($p['role'])) {
            if(!in_array($p['role'],['employee','admin'],true)) {
                Yii::$app->response->statusCode=422;
                return ['error'=>['code'=>422,'message'=>'Validation error','errors'=>['role'=>'Допустимы employee или admin']]];
            }
            $u->role=$p['role'];
        }
        if(isset($p['is_blocked'])) {
            if(!in_array((int)$p['is_blocked'],[0,1],true)) {
                Yii::$app->response->statusCode=422;
                return ['error'=>['code'=>422,'message'=>'Validation error','errors'=>['is_blocked'=>'Допустимы 0 или 1']]];
            }
            $u->is_blocked=(int)$p['is_blocked'];
            if($u->is_blocked)$u->access_token=null;
        }
        $u->save(false); return ['data'=>$u->publicData()];
    }
}
