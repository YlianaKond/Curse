<?php
namespace app\controllers;
use Yii;
use app\models\Category;
use yii\web\ConflictHttpException;

class CategoryController extends ApiController
{
    public function actionIndex() { return ['data'=>Category::find()->orderBy('name')->asArray()->all()]; }
    public function actionView($id) { $m=Category::findOne($id); if(!$m)$this->notFound(); return ['data'=>$m]; }
    public function actionCreate()
    {
        $this->admin(); $p=$this->jsonBody(); $m=new Category();
        $m->name=$p['name']??null; $m->description=$p['description']??null;
        if(!$m->validate()) return $this->failValidation($m);
        $m->save(false); Yii::$app->response->statusCode=201; return ['data'=>$m];
    }
    public function actionUpdate($id)
    {
        $this->admin(); $m=Category::findOne($id); if(!$m)$this->notFound();
        $p=$this->jsonBody(); foreach(['name','description'] as $f) if(array_key_exists($f,$p))$m->$f=$p[$f];
        if(!$m->validate()) return $this->failValidation($m);
        $m->save(false); return ['data'=>$m];
    }
    public function actionDelete($id)
    {
        $this->admin(); $m=Category::findOne($id); if(!$m)$this->notFound();
        if($m->getDocuments()->exists()) throw new ConflictHttpException('В категории имеются документы');
        $m->delete(); Yii::$app->response->statusCode=204; return null;
    }
}
