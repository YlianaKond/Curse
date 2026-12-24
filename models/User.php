<?php
namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

class User extends ActiveRecord implements IdentityInterface
{
    public static function tableName() { return '{{%user}}'; }

    public function rules()
    {
        return [
            [['first_name', 'last_name', 'email', 'password_hash'], 'required'],
            [['first_name', 'last_name'], 'string', 'min' => 1, 'max' => 150],
            [['first_name', 'last_name'], 'match', 'pattern' => '/^[\p{Cyrillic}\p{Latin}\s\-]+$/u'],
            ['email', 'email'],
            ['email', 'string', 'max' => 254],
            ['email', 'unique'],
            [['role'], 'in', 'range' => ['employee', 'admin']],
            [['is_blocked'], 'boolean'],
        ];
    }

    public static function findIdentity($id) { return static::findOne(['id' => $id, 'is_blocked' => 0]); }
    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (!$token) return null;
        return static::find()->where(['access_token' => $token, 'is_blocked' => 0])->one();
    }
    public static function findByUsername($email) { return static::findOne(['email' => $email]); }
    public function getId() { return $this->id; }
    public function getAuthKey() { return null; }
    public function validateAuthKey($authKey) { return false; }
    public function validatePassword($password) { return Yii::$app->security->validatePassword($password, $this->password_hash); }
    public function getDocuments() { return $this->hasMany(Document::class, ['author_id' => 'id']); }

    public function publicData()
    {
        return [
            'id' => (int)$this->id, 'first_name' => $this->first_name,
            'last_name' => $this->last_name, 'email' => $this->email,
            'role' => $this->role, 'is_blocked' => (int)$this->is_blocked,
            'created_at' => $this->created_at,
        ];
    }
}
