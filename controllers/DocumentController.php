<?php
namespace app\controllers;

use Yii;
use app\models\Document;
use app\models\DocumentFile;
use app\models\Category;
use yii\web\ForbiddenHttpException;
use yii\web\ConflictHttpException;
use yii\web\UnprocessableEntityHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class DocumentController extends ApiController
{
    private function currentUser() {
        $h=Yii::$app->request->headers->get('Authorization','');
        if(!$h) return null;
        return $this->user();
    }
    private function visibleQuery($u)
    {
        $q=Document::find()->with(['documentFile','category']);
        if(!$u) return $q->andWhere(['status'=>Document::PUBLISHED,'visibility'=>'public']);
        if($u->role==='admin') return $q;
        return $q->andWhere(['or',
            ['and',['status'=>Document::PUBLISHED],['visibility'=>['public','internal']]],
            ['author_id'=>$u->id]
        ]);
    }
    public function actionIndex()
    {
        $u=$this->currentUser(); $q=$this->visibleQuery($u);
        $p=Yii::$app->request->get();
        if(!empty($p['category_id']))$q->andWhere(['category_id'=>(int)$p['category_id']]);
        if(!empty($p['search']))$q->andWhere(['like','title',mb_substr($p['search'],0,150)]);
        if(isset($p['status'])) {
            if(!$u) throw new ForbiddenHttpException('Фильтр статуса недоступен');
            if($u->role==='admin' || !empty($p['mine'])) $q->andWhere(['status'=>$p['status']]);
        }
        $page=max(1,(int)($p['page']??1)); $per=(int)($p['per_page']??20);
        if($per<1||$per>100)throw new UnprocessableEntityHttpException('per_page: допустимо от 1 до 100');
        $total=(int)(clone $q)->count();
        $items=$q->orderBy(['created_at'=>SORT_DESC])->offset(($page-1)*$per)->limit($per)->all();
        return ['data'=>array_map(fn($x)=>$x->data(),$items),'pagination'=>['page'=>$page,'per_page'=>$per,'total'=>$total,'pages'=>(int)ceil($total/$per)]];
    }
    public function actionView($id)
    {
        $u=$this->currentUser(); $m=$this->visibleQuery($u)->andWhere(['document.id'=>$id])->one();
        if(!$m)$this->notFound('Документ не найден или недоступен');
        return ['data'=>$m->data()];
    }
    private function uploadFor($doc, $file)
    {
        if(!$file || $file->error!==UPLOAD_ERR_OK) throw new UnprocessableEntityHttpException('Необходимо прикрепить файл');
        $ext=strtolower($file->extension);
        $allowedMime = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
            'txt' => ['text/plain', 'application/octet-stream'],
        ];
        $mime = $file->type;
        if(!isset($allowedMime[$ext]) || $file->size>Yii::$app->params['maxUploadBytes'] || !in_array($mime, $allowedMime[$ext], true))
            throw new UnprocessableEntityHttpException('Допустимы PDF, DOC, DOCX, TXT размером не более 10 МБ');
        $dir=Yii::$app->params['uploadPath'];
        if(!is_dir($dir) && !mkdir($dir,0775,true) && !is_dir($dir)) throw new \RuntimeException('Не удалось создать каталог загрузки');
        $stored=Yii::$app->security->generateRandomString(32).'.'.$ext;
        $path=$dir.'/'.$stored;
        if(!$file->saveAs($path)) throw new \RuntimeException('Не удалось сохранить файл');
        $old=DocumentFile::findOne(['document_id'=>$doc->id]);
        if($old) { if(is_file($old->file_path))@unlink($old->file_path); $old->delete(); }
        $f=new DocumentFile([
            'document_id'=>$doc->id,'file_name'=>$file->name,'stored_name'=>$stored,
            'file_path'=>$path,'file_size'=>$file->size,'file_extension'=>$ext
        ]);
        if(!$f->save()) { @unlink($path); throw new \RuntimeException('Не удалось сохранить сведения о файле'); }
    }
    public function actionCreate()
    {
        $u=$this->user(); $p=Yii::$app->request->post();
        $m=new Document(); $m->title=$p['title']??null; $m->description=$p['description']??null;
        $m->category_id=$p['category_id']??null; $m->visibility=$p['visibility']??null;
        $m->author_id=$u->id; $m->status=Document::DRAFT; $m->created_at=date('Y-m-d H:i:s');
        if(!$m->validate()) return $this->failValidation($m);
        $file=UploadedFile::getInstanceByName('file');
        if(!$file) throw new UnprocessableEntityHttpException('Поле file обязательно');
        $tx=Yii::$app->db->beginTransaction();
        try { $m->save(false); $this->uploadFor($m,$file); $tx->commit(); }
        catch(\Throwable $e){$tx->rollBack(); if(YII_DEBUG)throw $e; throw new \RuntimeException('Ошибка сохранения документа');}
        Yii::$app->response->statusCode=201; $m->refresh(); return ['data'=>$m->data()];
    }
    private function editable($id,$u)
    {
        $m=Document::findOne($id); if(!$m)$this->notFound();
        if($u->role!=='admin' && (int)$m->author_id!==(int)$u->id) throw new ForbiddenHttpException('Нельзя изменять чужой документ');
        if($u->role!=='admin' && !in_array($m->status,[Document::DRAFT,Document::REJECTED],true)) throw new ConflictHttpException('Недопустимый статус документа');
        return $m;
    }
    public function actionUpdate($id)
    {
        $u=$this->user(); $m=$this->editable($id,$u); $p=$this->jsonBody();
        foreach(['title','description','category_id','visibility'] as $f) if(array_key_exists($f,$p))$m->$f=$p[$f];
        if(!$m->validate())return $this->failValidation($m);
        $m->save(false); return ['data'=>$m->data()];
    }
    public function actionDelete($id)
    {
        $u=$this->user(); $m=$this->editable($id,$u);
        $f=$m->documentFile; if($f){if(is_file($f->file_path))@unlink($f->file_path);$f->delete();}
        $m->delete(); Yii::$app->response->statusCode=204; return null;
    }
    public function actionUpload($id)
    {
        $u=$this->user(); $m=$this->editable($id,$u);
        $file=UploadedFile::getInstanceByName('file'); $this->uploadFor($m,$file);
        Yii::$app->response->statusCode=204; return null;
    }
    public function actionDownload($id)
    {
        $u=$this->currentUser(); $m=$this->visibleQuery($u)->andWhere(['document.id'=>$id])->one();
        if(!$m || !$m->documentFile || !is_file($m->documentFile->file_path))$this->notFound('Файл недоступен');
        return Yii::$app->response->sendFile($m->documentFile->file_path,$m->documentFile->file_name,['inline'=>false]);
    }
    public function actionSubmit($id)
    {
        $u=$this->user(); $m=Document::findOne($id); if(!$m)$this->notFound();
        if((int)$m->author_id!==(int)$u->id && $u->role!=='admin')throw new ForbiddenHttpException();
        if(!in_array($m->status,[Document::DRAFT,Document::REJECTED],true))throw new ConflictHttpException('Недопустимый переход статуса');
        if(!$m->documentFile)throw new UnprocessableEntityHttpException('Перед отправкой прикрепите файл');
        $m->status=Document::REVIEW; $m->save(false); return ['data'=>$m->data()];
    }
}
