<?php
namespace app\controllers;
use Yii;
use app\models\Document;
use yii\web\ConflictHttpException;
class AdminDocumentController extends ApiController
{
    public function actionIndex()
    {
        $this->admin(); $p=Yii::$app->request->get(); $q=Document::find()->with('documentFile');
        if(!empty($p['status']))$q->andWhere(['status'=>$p['status']]);
        $items=$q->orderBy(['created_at'=>SORT_DESC])->all();
        return ['data'=>array_map(fn($x)=>$x->data(),$items)];
    }
    public function actionStatus($id)
    {
        $this->admin(); $m=Document::findOne($id); if(!$m)$this->notFound();
        $p=$this->jsonBody(); $next=$p['status']??'';
        $allowed=[
            Document::REVIEW=>[Document::PUBLISHED,Document::REJECTED],
            Document::PUBLISHED=>[Document::ARCHIVED],
        ];
        if(!isset($allowed[$m->status]) || !in_array($next,$allowed[$m->status],true))
            throw new ConflictHttpException('Недопустимый переход статуса');
        if(!$m->category_id || !$m->documentFile) throw new ConflictHttpException('Для согласования нужны категория и файл');
        if(isset($p['comment']) && mb_strlen($p['comment'])>500) {
            Yii::$app->response->statusCode=422;
            return ['error'=>['code'=>422,'message'=>'Validation error','errors'=>['comment'=>'Не более 500 символов']]];
        }
        $m->status=$next; $m->admin_comment=$p['comment']??null; $m->save(false);
        return ['data'=>$m->data()];
    }
}
