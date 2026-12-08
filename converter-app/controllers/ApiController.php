<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\User;
use app\services\CoinPaprika\CoinPaprikaServiceInterface;
use yii\captcha\CaptchaAction;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\ContentNegotiator;
use yii\rest\ActiveController;
use yii\web\Application;
use yii\web\ErrorAction;
use yii\web\Response;

class ApiController extends ActiveController
{
    public $modelClass = User::class;
    
    public $enableCsrfValidation = false;

    public function __construct(
        ?string $id,
        ?Application $module,
        private readonly CoinPaprikaServiceInterface $coinPaprikaService,
        array $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }


    public function behaviors(): array
    {
        return [
            'contentNegotiator' => [
                'class' => ContentNegotiator::class,
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                ],
            ],
            'authenticator' => [
                'class' => HttpBearerAuth::class,
                'user' => \Yii::$app->get('apiUser'),
                'except' => ['token'],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
                'transparent' => true,
            ],
        ];
    }

    public function actionDispatch()
    {
        $method = preg_replace('@[^a-z0-9_-]@imu', '', (string) \Yii::$app->request->get('method', ''));
        
        if (!method_exists($this, "{$method}Action")) {
            throw new \yii\web\NotFoundHttpException("Unknown method {$method}");
        }

        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return $this->{"{$method}Action"}();
    }

    public function actionToken(): array
    {
        \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $identity = \Yii::$app->user->getIdentity();

        if ($identity === null) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        return [
            'token' => $identity->accessToken,
        ];
    }

    private function ticketsAction()
    {
        return $this->coinPaprikaService->getTickets();
    }


    private function meAction()
    {
        // Bearer-аутентификация кладёт identity в компонент apiUser, а не user
        $identity = \Yii::$app->get('apiUser')->getIdentity();

        return $identity
            ? ['id' => $identity->id, 'username' => $identity->username]
            : ['status' => 'unauthorized'];
    }

    private function logoutAction()
    {
        \Yii::$app->user->logout();

        return ['status' => 'success'];
    }
}
