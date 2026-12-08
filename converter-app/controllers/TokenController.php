<?php

declare(strict_types=1);

namespace app\controllers;

use yii\web\Controller;
use yii\web\UnauthorizedHttpException;

final class TokenController extends Controller
{
    public function actionIndex(): array
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $identity = \Yii::$app->user->getIdentity();

        if ($identity === null) {
            throw new UnauthorizedHttpException('Гтфгерщкшяув');
        }

        return [
            'token' => $identity->accessToken,
        ];
    }
}
