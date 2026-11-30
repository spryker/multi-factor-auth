<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerTest\Zed\MultiFactorAuth\Communication\Plugin\Factors\Email;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use ReflectionClass;
use Spryker\Zed\MultiFactorAuth\Business\MultiFactorAuthFacade;
use Spryker\Zed\MultiFactorAuth\Communication\Plugin\Factors\Email\UserEmailMultiFactorAuthPlugin;
use SprykerTest\Zed\MultiFactorAuth\MultiFactorAuthCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group MultiFactorAuth
 * @group Communication
 * @group Plugin
 * @group Factors
 * @group Email
 * @group UserEmailMultiFactorAuthPluginTest
 * Add your own group annotations below this line
 */
class UserEmailMultiFactorAuthPluginTest extends Unit
{
    /**
     * @var string
     */
    protected const EMAIL_MULTI_FACTOR_AUTH_METHOD = 'email';

    protected MultiFactorAuthCommunicationTester $tester;

    protected UserEmailMultiFactorAuthPlugin $userEmailMultiFactorAuthPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userEmailMultiFactorAuthPlugin = new UserEmailMultiFactorAuthPlugin();
    }

    public function testGetNameReturnsCorrectValue(): void
    {
        // Act
        $name = $this->userEmailMultiFactorAuthPlugin->getName();

        // Assert
        $this->assertSame(static::EMAIL_MULTI_FACTOR_AUTH_METHOD, $name);
    }

    public function testIsApplicableReturnsTrueForEmailMethod(): void
    {
        // Act
        $isApplicable = $this->userEmailMultiFactorAuthPlugin->isApplicable(static::EMAIL_MULTI_FACTOR_AUTH_METHOD);

        // Assert
        $this->assertTrue($isApplicable);
    }

    public function testIsApplicableReturnsFalseForNonEmailMethod(): void
    {
        // Act
        $isApplicable = $this->userEmailMultiFactorAuthPlugin->isApplicable('non-email');

        // Assert
        $this->assertFalse($isApplicable);
    }

    public function testGetConfigurationReturnsEmptyString(): void
    {
        // Arrange
        $multiFactorAuthTransfer = new MultiFactorAuthTransfer();

        // Act
        $configuration = $this->userEmailMultiFactorAuthPlugin->getConfiguration($multiFactorAuthTransfer);

        // Assert
        $this->assertSame('', $configuration);
    }

    public function testSendCodeCallsFacadeMethod(): void
    {
        // Arrange
        $multiFactorAuthTransfer = $this->tester->createMultiFactorAuthTransfer($this->tester::TYPE_EMAIL);

        $facadeMock = $this->getMockBuilder(MultiFactorAuthFacade::class)
            ->disableOriginalConstructor()
            ->getMock();

        $facadeMock->expects($this->once())
            ->method('sendUserCode')
            ->with($this->equalTo($multiFactorAuthTransfer));

        $userEmailMultiFactorAuthPluginReflection = new ReflectionClass(UserEmailMultiFactorAuthPlugin::class);

        $facadeProperty = $userEmailMultiFactorAuthPluginReflection->getProperty('facade');
        $facadeProperty->setValue($this->userEmailMultiFactorAuthPlugin, $facadeMock);

        // Act
        $this->userEmailMultiFactorAuthPlugin->sendCode($multiFactorAuthTransfer);
    }

    /**
     * The plugin interface returns void, so the Back Office and Merchant Portal controllers read the facade result from the transfer they passed in.
     * The facade returns a new instance and the given transfer starts with the opposite value, so the test fails when the plugin does not copy the result.
     *
     * @dataProvider provideCodeSendLimitResults
     */
    public function testSendCodeCopiesTheCodeSendLimitResultOfTheFacadeToTheGivenTransfer(bool $isCodeSendLimitReached): void
    {
        // Arrange
        $multiFactorAuthTransfer = $this->tester->createMultiFactorAuthTransfer($this->tester::TYPE_EMAIL)->setIsCodeSendLimitReached(!$isCodeSendLimitReached);
        $facadeMock = $this->createMock(MultiFactorAuthFacade::class);
        $facadeMock->method('sendUserCode')->willReturn((new MultiFactorAuthTransfer())->setIsCodeSendLimitReached($isCodeSendLimitReached));
        $this->userEmailMultiFactorAuthPlugin->setFacade($facadeMock);

        // Act
        $this->userEmailMultiFactorAuthPlugin->sendCode($multiFactorAuthTransfer);

        // Assert
        $this->assertSame($isCodeSendLimitReached, $multiFactorAuthTransfer->getIsCodeSendLimitReached());
    }

    /**
     * @return array<string, array<bool>>
     */
    public function provideCodeSendLimitResults(): array
    {
        return [
            'limit reached' => [true],
            'limit not reached' => [false],
        ];
    }
}
