# BaseUrl – module URL class with access rules

`d3system\yii2\web\BaseUrl` is the base for a module's URL classes (e.g. `ProductUrl`, `PackUrl`).

The URL class is the **only place** where a controller's access rules are defined:

- the controller uses `XxxUrl::accessRules()` in its `AccessControl` behavior;
- views get a route from the URL class. The method returns `null` if the current user
  is not allowed to open it, so the view shows text instead of a link that ends with 403.

## Create a URL class

Place it in the module's `controllers/urls/` directory, one class per controller (`ProductController` → `controllers/urls/ProductUrl.php`).

```php
namespace cewood\cwstore\controllers\urls;

use d3system\yii2\web\BaseUrl;

class ProductUrl extends BaseUrl
{
    protected const URL_PATH = '/cwstore/product/';

    public static function accessRules(): array
    {
        return [
            [
                'allow' => true,
                'actions' => ['index', 'view'],
                'roles' => [CwStoreFullUserRole::NAME],
            ],
        ];
    }

    public function urlView(int $id): ?array
    {
        return $this->build('view', ['id' => $id]);   // adds 'ru' (ReturnUrl token)
    }

    public function urlEditable(int $id): ?array
    {
        return $this->build('editable', ['id' => $id], false); // without 'ru'
    }
}
```

## Use it in the controller

```php
public function behaviors(): array
{
    return [
        'access' => [
            'class' => AccessControl::class,
            'rules' => ProductUrl::accessRules(),
        ],
    ];
}
```

## Use it in a view

`ThExternalLink` shows only the encoded text, if `url` is `null`:

```php
echo ThExternalLink::widget([
    'text' => $product->getLabel(),
    'url' => (new ProductUrl())->urlView($product->id),
]);
```

Other widgets/`Html::a()` need a check: `$url ? Html::a($text, $url) : Html::encode($text)`.

Fallback to another module's view:

```php
$url = (new StoreProductUrl())->urlView($id) ?? (new KalteProductUrl())->urlView($id);
```

`ProductUrl::canAction('delete')` checks access without building a URL (e.g. to show a button).

## How access is checked

`canAction()` follows `yii\filters\AccessControl`: rules are checked in order,
the first rule whose `actions` and `roles` match decides (`allow` true/false),
no matching rule means deny. Roles `?` (guest) and `@` (logged in) are supported,
other roles and `permissions` are checked with `Yii::$app->user->can()` (cached per request).
The controller is not created.

## Limitations

Supported rule keys: `allow`, `actions`, `roles`, `permissions`, `denyCallback`.
Keys that need the request (`matchCallback`, `verbs`, `ips`, `controllers`, `roleParams`)
are not evaluated: `canAction()` throws `InvalidConfigException`.
Keep such rules out of `accessRules()` or check them in the action.

Add a test to the module, so a wrong rule is found before deploy:

```php
public function testAccessRulesAreSupported(): void
{
    ProductUrl::validateRules();
}
```
