<?php
namespace app\models;
use yii\db\ActiveRecord;

class DocumentFile extends ActiveRecord
{
    public static function tableName() { return '{{%document_file}}'; }
    public function rules()
    {
        return [
            [['document_id','file_name','stored_name','file_path','file_size','file_extension'], 'required'],
            [['document_id','file_size'], 'integer'],
            [['file_name','stored_name','file_path'], 'string', 'max'=>255],
            [['file_extension'], 'in', 'range'=>['pdf','doc','docx','txt']],
            [['document_id'], 'unique'],
        ];
    }
    public function getDocument() { return $this->hasOne(Document::class, ['id'=>'document_id']); }
}
