<?php

namespace d3system\tests;

use d3system\yii2\web\BaseUrl;
use PHPUnit\Framework\TestCase;
use yii\base\InvalidConfigException;

class BaseUrlTestUser
{
    /** @var bool */
    public $isGuest = false;
    /** @var string[] */
    public $roles = [];

    public function can(string $item): bool
    {
        return in_array($item, $this->roles, true);
    }
}

class BaseUrlTestUrl extends BaseUrl
{
    protected const URL_PATH = '/test/item/';

    /** @var BaseUrlTestUser */
    public static $user;
    /** @var array|null */
    public static $rules;

    public static function accessRules(): array
    {
        return self::$rules ?? [
            ['allow' => true, 'actions' => ['index', 'view'], 'roles' => ['Full', 'Read']],
            ['allow' => false, 'actions' => ['delete'], 'roles' => ['Read']],
            ['allow' => true, 'actions' => ['delete'], 'roles' => ['Full', 'Read']],
            ['allow' => true, 'actions' => ['public'], 'roles' => ['?']],
            ['allow' => true, 'actions' => ['logged']],
        ];
    }

    protected static function getUser()
    {
        return self::$user;
    }

    public function urlIndex(): ?array
    {
        return $this->build('index', [], false);
    }
}

class BaseUrlTest extends TestCase
{
    protected function setUp(): void
    {
        BaseUrlTestUrl::$user = new BaseUrlTestUser();
        BaseUrlTestUrl::$rules = null;
    }

    public function testRoleAllows(): void
    {
        BaseUrlTestUrl::$user->roles = ['Read'];
        $this->assertTrue(BaseUrlTestUrl::canAction('view'));
        $this->assertSame(['/test/item/index'], (new BaseUrlTestUrl())->urlIndex());
    }

    public function testNoMatchingRuleDenies(): void
    {
        BaseUrlTestUrl::$user->roles = ['Other'];
        $this->assertFalse(BaseUrlTestUrl::canAction('view'));
        $this->assertFalse(BaseUrlTestUrl::canAction('unknown'));
        $this->assertNull((new BaseUrlTestUrl())->urlIndex());
    }

    public function testFirstMatchingRuleDecides(): void
    {
        BaseUrlTestUrl::$user->roles = ['Read'];
        $this->assertFalse(BaseUrlTestUrl::canAction('delete'));
        BaseUrlTestUrl::$user->roles = ['Full'];
        $this->assertTrue(BaseUrlTestUrl::canAction('delete'));
    }

    public function testGuestAndEmptyRoles(): void
    {
        $this->assertFalse(BaseUrlTestUrl::canAction('public'));
        $this->assertTrue(BaseUrlTestUrl::canAction('logged'));
        BaseUrlTestUrl::$user->isGuest = true;
        $this->assertTrue(BaseUrlTestUrl::canAction('public'));
    }

    public function testUnsupportedKeyThrows(): void
    {
        BaseUrlTestUrl::$rules = [
            ['allow' => true, 'actions' => ['view'], 'verbs' => ['POST']],
        ];
        $this->expectException(InvalidConfigException::class);
        BaseUrlTestUrl::canAction('view');
    }
}
