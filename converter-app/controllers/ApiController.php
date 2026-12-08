<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\RateModel;
use app\models\ResponseModel;
use app\models\User;
use app\services\CoinPaprika\CoinPaprikaServiceInterface;
use app\services\CoinPaprika\TicketModel;
use yii\captcha\CaptchaAction;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\ContentNegotiator;
use yii\rest\ActiveController;
use yii\web\Application;
use yii\web\BadRequestHttpException;
use yii\web\ErrorAction;
use yii\web\Response;

class ApiController extends ActiveController
{
    private const COMMISSION = 0.02;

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
            'status' => 'success',
            'code' => 200,
            'token' => $identity->accessToken,
        ];
    }

    private function convertAction()
    {
        $currencyFrom = strtoupper((string) \Yii::$app->request->get('currency_from', ''));
        $currencyTo = strtoupper((string) \Yii::$app->request->get('currency_to', ''));
        $value = filter_var(
            \Yii::$app->request->get('value'),
            FILTER_VALIDATE_FLOAT,
        );
        $prices = $this->coinPaprikaService->getTickets();

        if (!isset($prices[$currencyFrom])) {
            throw new BadRequestHttpException('Invalid currency_from');
        }

        if (!isset($prices[$currencyTo])) {
            throw new BadRequestHttpException('Invalid currency_to');
        }

        $priceFrom = (float)($currencyFrom === 'USD' ? 1.0 : $prices[$currencyFrom]->quotes['USD']->price);
        $priceTo = (float)($currencyTo === 'USD' ? 1.0 : $prices[$currencyTo]->quotes['USD']->price);

        if ($currencyFrom === '' || $currencyTo === '' || $value === false || $value <= 0) {
            throw new BadRequestHttpException('Invalid values given');
        }

        if ($priceFrom === null || $priceTo === null) {
            return null;
        }

        $marketRate = $priceTo / $priceFrom;

        $rate = $marketRate * (1 - self::COMMISSION);
        $convertedValue = self::roundFor($currencyTo, $value * $rate);

        return $this->asJson([
            'status' => 'success',
            'code' => 200,
            'data' => [
                'currency_from' => $currencyFrom,
                'currency_to' => $currencyTo,
                'value' => $value,
                'rate' => $rate,
                'converted_value' => $convertedValue,
            ],
        ]);

    }

    private function ticketsAction()
    {
        return new ResponseModel(
            'success', 
            200, 
            new \ArrayIterator(
                array_map (
                    fn(TicketModel $item): RateModel => new RateModel(
                        $item->name, 
                        self::roundFor('USD', self::effectiveRate('USD', $item->quotes['USD']->price))
                    ), 
                    iterator_to_array($this->coinPaprikaService->getTickets())
                )
            )
        );
    }

    private function logoutAction()
    {
        \Yii::$app->user->logout();

        return ['status' => 'success'];
    }

    private static function effectiveRate(string $currencyFrom, float $price): float
    {
        $marketRate = $currencyFrom === 'USD' ? 1 / $price : $price;

        return $marketRate * (1 - self::COMMISSION);
    }

    private static function roundFor(string $currencyTo, float $value): float
    {
        return $currencyTo === 'USD'
            ? round($value, 2)
            : round($value, 10);
    }

}
