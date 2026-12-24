<?php
namespace app\models;
use yii\db\ActiveRecord;

class Category extends ActiveRecord
{
    public static function tableName() { return '{{%category}}'; }
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'min' => 1, 'max' => 100],
            [['name'], 'unique'],
            [['description'], 'string', 'max' => 500],
        ];
    }
    public function getDocuments() { return $this->hasMany(Document::class, ['category_id' => 'id']); }
}
