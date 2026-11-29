<?php

namespace d3system\yii2\web;

use cornernote\returnurl\ReturnUrl;
use Yii;
use yii\base\InvalidConfigException;
use yii\web\User;

/**
 * Base class for module URL classes.
 *
 * The URL class is the single source of the controller's access rules:
 * the controller uses `XxxUrl::accessRules()` in its AccessControl behavior,
 * and views get a URL from the URL class only when the current user is
 * allowed to open it (otherwise `null`).
 *
 * Only the `allow`, `actions`, `roles`, `permissions` and `denyCallback`
 * rule keys are supported. Rules that depend on the request
 * (`matchCallback`, `verbs`, `ips`, `controllers`, `roleParams`) cannot be
 * evaluated without the request, so canAction() throws InvalidConfigException.
 */
abstract class BaseUrl
{
    /**
     * Route prefix, e.g. '/cwstore/product/'
     */
    protected const URL_PATH = '';

    private const SUPPORTED_RULE_KEYS = [
        'allow',
        'actions',
        'roles',
        'permissions',
        'denyCallback',
    ];

    /** @var string|null */
    private ?string $ru = null;

    /**
     * Access rules in yii\filters\AccessControl format.
     * Used by the controller behaviors() and by canAction().
     */
    abstract public static function accessRules(): array;

    /**
     * Is the current user allowed to run the controller action.
     * Same logic as AccessControl: the first matching rule decides,
     * no matching rule means deny.
     *
     * @throws InvalidConfigException
     */
    public static function canAction(string $actionId): bool
    {
        static::validateRules();
        $user = static::getUser();
        foreach (static::accessRules() as $rule) {
            if (!empty($rule['actions'])
                && !in_array($actionId, $rule['actions'], true)
            ) {
                continue;
            }
            if (static::matchRole($rule, $user)) {
                return (bool)($rule['allow'] ?? false);
            }
        }
        return false;
    }

    /**
     * Throws an exception, if a rule uses keys, which canAction() can not evaluate
     *
     * @throws InvalidConfigException
     */
    public static function validateRules(): void
    {
        foreach (static::accessRules() as $i => $rule) {
            $unsupported = array_diff(array_keys($rule), self::SUPPORTED_RULE_KEYS);
            if ($unsupported) {
                throw new InvalidConfigException(
                    static::class . '::accessRules() rule #' . $i
                    . ' has unsupported keys: ' . implode(', ', $unsupported)
                );
            }
        }
    }

    /**
     * Same logic as yii\filters\AccessRule::matchRole()
     *
     * @param array $rule
     * @param User|object $user
     * @return bool
     */
    protected static function matchRole(array $rule, $user): bool
    {
        $items = array_merge($rule['roles'] ?? [], $rule['permissions'] ?? []);
        if (!$items) {
            return true;
        }
        foreach ($items as $item) {
            if ($item === '?') {
                if ($user->isGuest) {
                    return true;
                }
            } elseif ($item === '@') {
                if (!$user->isGuest) {
                    return true;
                }
            } elseif ($user->can($item)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return User|object object with isGuest and can()
     */
    protected static function getUser()
    {
        return Yii::$app->user;
    }

    /**
     * Route array for Url::to()/widgets or null, if the user has no access
     *
     * @throws InvalidConfigException
     */
    protected function build(string $actionId, array $params = [], bool $addReturnUrl = true): ?array
    {
        if (!static::canAction($actionId)) {
            return null;
        }
        if ($addReturnUrl) {
            $params['ru'] = $this->getReturnUrl();
        }
        return array_merge([static::URL_PATH . $actionId], $params);
    }

    protected function getReturnUrl(): string
    {
        if ($this->ru === null) {
            $this->ru = ReturnUrl::getToken();
        }
        return $this->ru;
    }
}
