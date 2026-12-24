<?php
namespace app\models;
use yii\db\ActiveRecord;

class Document extends ActiveRecord
{
    const DRAFT='draft', REVIEW='review', PUBLISHED='published', REJECTED='rejected', ARCHIVED='archived';
    public static function tableName() { return '{{%document}}'; }
    public function rules()
    {
        return [
            [['title','category_id','visibility'], 'required'],
            [['title'], 'string', 'min'=>1, 'max'=>200],
            [['description'], 'string', 'max'=>2000],
            [['category_id','author_id'], 'integer'],
            [['category_id'], 'exist', 'targetClass'=>Category::class, 'targetAttribute'=>['category_id'=>'id']],
            [['visibility'], 'in', 'range'=>['public','internal']],
            [['status'], 'in', 'range'=>[self::DRAFT,self::REVIEW,self::PUBLISHED,self::REJECTED,self::ARCHIVED]],
        ];
    }
    public function getCategory() { return $this->hasOne(Category::class, ['id'=>'category_id']); }
    public function getAuthor() { return $this->hasOne(User::class, ['id'=>'author_id']); }
    public function getDocumentFile() { return $this->hasOne(DocumentFile::class, ['document_id'=>'id']); }
    public function data()
    {
        $f = $this->documentFile;
        return [
            'id'=>(int)$this->id, 'title'=>$this->title, 'description'=>$this->description,
            'category_id'=>(int)$this->category_id, 'author_id'=>(int)$this->author_id,
            'status'=>$this->status, 'visibility'=>$this->visibility,
            'created_at'=>$this->created_at,
            'file'=>$f ? ['file_name'=>$f->file_name,'file_size'=>(int)$f->file_size,'file_extension'=>$f->file_extension] : null,
        ];
    }
}
