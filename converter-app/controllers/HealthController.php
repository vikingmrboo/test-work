<?php

declare(strict_types=1);

namespace app\controllers;

use yii\base\Controller;
use yii\web\Response;

final class HealthController extends Controller
{
    public function actionIndex(): Response
    {
        $checks = [
            'redis' => $this->checkRedis(),
            'database' => $this->checkDatabase(),
        ];

        $healthy = !in_array(false, $checks, true);

        $response = \Yii::$app->response;
        $response->format = Response::FORMAT_JSON;
        $response->data = [
            'status' => $healthy ? 'ok' : 'fail',
            'checks' => $checks,
        ];
        $response->setStatusCode($healthy ? 200 : 503);

        return $response;
    }

    private function checkRedis(): bool
    {
        try {
            return \Yii::$app->redis->executeCommand('PING');
        } catch (\Throwable $e) {
            \Yii::error('Redis check: ' . $e->getMessage(), 'health');

            return false;
        }
    }

    private function checkDatabase(): bool
    {
        try {
            \Yii::$app->db->createCommand('SELECT 1')->execute();

            return true;
        } catch (\Throwable $e) {
            \Yii::error('Redis check: ' . $e->getMessage(), 'health');

            return false;
        }
    }
}