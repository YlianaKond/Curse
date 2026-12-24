<?php
namespace app\controllers;
class HealthController extends ApiController {
    public function actionIndex() { return ['data'=>['status'=>'ok','service'=>'documentation-api']]; }
}
