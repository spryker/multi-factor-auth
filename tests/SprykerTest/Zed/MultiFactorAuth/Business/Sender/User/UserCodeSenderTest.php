<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\MultiFactorAuth\Business\Sender\User;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Generated\Shared\Transfer\UserTransfer;
use PHPUnit\Framework\MockObject\MockObject;
use Spryker\Client\SecurityBlocker\Exception\SecurityBlockerException;
use Spryker\Shared\MultiFactorAuthExtension\Dependency\Plugin\SendStrategyPluginInterface;
use Spryker\Zed\MultiFactorAuth\Business\Generator\CodeGeneratorInterface;
use Spryker\Zed\MultiFactorAuth\Business\Limiter\CodeSendLimiterInterface;
use Spryker\Zed\MultiFactorAuth\Business\Sender\User\UserCodeSender;
use Spryker\Zed\MultiFactorAuth\Persistence\MultiFactorAuthEntityManagerInterface;
use SprykerTest\Zed\MultiFactorAuth\MultiFactorAuthBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group MultiFactorAuth
 * @group Business
 * @group Sender
 * @group User
 * @group UserCodeSenderTest
 * Add your own group annotations below this line
 */
class UserCodeSenderTest extends Unit
{
    /**
     * @var int
     */
    protected const CODE_VALIDITY_TTL = 10;

    protected const int ID_USER = 1;

    protected MultiFactorAuthBusinessTester $tester;

    protected MockObject|MultiFactorAuthEntityManagerInterface $entityManagerMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\MultiFactorAuth\Business\Generator\CodeGeneratorInterface
     */
    protected MockObject|CodeGeneratorInterface $codeGeneratorMock;

    /**
     * @var array<\PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\MultiFactorAuth\Business\Strategy\SendStrategyInterface>
     */
    protected array $sendStrategiesMock;

    protected UserCodeSender $userCodeSender;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManagerMock = $this->createMock(MultiFactorAuthEntityManagerInterface::class);
        $this->codeGeneratorMock = $this->createMock(CodeGeneratorInterface::class);
        $codeSendLimiterMock = $this->createMock(CodeSendLimiterInterface::class);
        $codeSendLimiterMock->method('reserveUserCodeSend')->with(static::ID_USER)->willReturn(true);
        $this->sendStrategiesMock = [
            $this->createMock(SendStrategyPluginInterface::class),
        ];

        $this->userCodeSender = new UserCodeSender(
            $this->entityManagerMock,
            $this->codeGeneratorMock,
            $this->sendStrategiesMock,
            $codeSendLimiterMock,
        );
    }

    public function testSendCodeReturnsMultiFactorAuthTransferWhenTypeIsEmail(): void
    {
        $multiFactorAuthTransfer = $this->tester->createMultiFactorAuthTransfer($this->tester::TYPE_EMAIL)
            ->setUser((new UserTransfer())->setIdUser(static::ID_USER));
        $multiFactorAuthCodeTransfer = $this->tester->createMultiFactorAuthCodeTransfer(
            $this->tester::EXPIRATION_DATE_VALID,
            0,
            $this->tester::VALID_CODE,
        );

        $this->codeGeneratorMock->expects($this->once())
            ->method('generateCode')
            ->with($this->isInstanceOf(MultiFactorAuthTransfer::class))
            ->willReturn($multiFactorAuthTransfer->setMultiFactorAuthCode($multiFactorAuthCodeTransfer));

        $this->entityManagerMock->expects($this->once())
            ->method('saveUserCode')
            ->with($this->isInstanceOf(MultiFactorAuthTransfer::class));

        $result = $this->userCodeSender->sendCode($multiFactorAuthTransfer);

        $this->assertInstanceOf(MultiFactorAuthTransfer::class, $result);
        $this->assertEquals($this->tester::VALID_CODE, $result->getMultiFactorAuthCode()->getCode());
    }

    public function testSendCodeReturnsMultiFactorAuthTransferWhenNoStrategyIsApplicable(): void
    {
        $multiFactorAuthTransfer = $this->tester->createMultiFactorAuthTransfer($this->tester::TYPE_EMAIL)
            ->setUser((new UserTransfer())->setIdUser(static::ID_USER));
        $multiFactorAuthCodeTransfer = $this->tester->createMultiFactorAuthCodeTransfer(
            $this->tester::EXPIRATION_DATE_VALID,
            0,
            $this->tester::VALID_CODE,
        );

        $this->codeGeneratorMock->expects($this->once())
            ->method('generateCode')
            ->with($this->isInstanceOf(MultiFactorAuthTransfer::class))
            ->willReturn($multiFactorAuthTransfer->setMultiFactorAuthCode($multiFactorAuthCodeTransfer));

        $this->entityManagerMock->expects($this->once())
            ->method('saveUserCode')
            ->with($this->isInstanceOf(MultiFactorAuthTransfer::class));

        $this->sendStrategiesMock[0]->expects($this->once())
            ->method('isApplicable')
            ->willReturn(false);

        $result = $this->userCodeSender->sendCode($multiFactorAuthTransfer);

        $this->assertInstanceOf(MultiFactorAuthTransfer::class, $result);
        $this->assertEquals($this->tester::VALID_CODE, $result->getMultiFactorAuthCode()->getCode());
    }

    public function testSendCodeReportsLimitReachedAndGeneratesSavesAndSendsNoCodeWhenCodeSendLimitIsReached(): void
    {
        // Arrange
        $multiFactorAuthTransfer = $this->tester->createMultiFactorAuthTransfer($this->tester::TYPE_EMAIL)->setUser((new UserTransfer())->setIdUser(static::ID_USER));
        $userCodeSender = new UserCodeSender($this->entityManagerMock, $this->codeGeneratorMock, $this->sendStrategiesMock, $this->createCodeSendLimiterMockReachedForUser());
        $this->expectNoCodeIsGeneratedSavedOrSent();

        // Act
        $result = $userCodeSender->sendCode($multiFactorAuthTransfer);

        // Assert
        $this->assertTrue($result->getIsCodeSendLimitReached());
    }

    public function testSendCodeThrowsAndGeneratesSavesAndSendsNoCodeWhenTheCodeSendCounterIsNotAvailable(): void
    {
        // Arrange
        $multiFactorAuthTransfer = $this->tester->createMultiFactorAuthTransfer($this->tester::TYPE_EMAIL)->setUser((new UserTransfer())->setIdUser(static::ID_USER));
        $userCodeSender = new UserCodeSender($this->entityManagerMock, $this->codeGeneratorMock, $this->sendStrategiesMock, $this->createCodeSendLimiterMockFailing());
        $this->expectNoCodeIsGeneratedSavedOrSent();

        // Expect
        $this->expectException(SecurityBlockerException::class);

        // Act
        $userCodeSender->sendCode($multiFactorAuthTransfer);
    }

    protected function createCodeSendLimiterMockReachedForUser(): CodeSendLimiterInterface
    {
        $codeSendLimiterMock = $this->createMock(CodeSendLimiterInterface::class);
        $codeSendLimiterMock->expects($this->once())
            ->method('reserveUserCodeSend')
            ->with(static::ID_USER)
            ->willReturn(false);

        return $codeSendLimiterMock;
    }

    protected function createCodeSendLimiterMockFailing(): CodeSendLimiterInterface
    {
        $codeSendLimiterMock = $this->createMock(CodeSendLimiterInterface::class);
        $codeSendLimiterMock->expects($this->once())
            ->method('reserveUserCodeSend')
            ->with(static::ID_USER)
            ->willThrowException(new SecurityBlockerException());

        return $codeSendLimiterMock;
    }

    protected function expectNoCodeIsGeneratedSavedOrSent(): void
    {
        $this->codeGeneratorMock->expects($this->never())->method('generateCode');
        $this->entityManagerMock->expects($this->never())->method('saveUserCode');
        $this->sendStrategiesMock[0]->expects($this->never())->method('isApplicable');
        $this->sendStrategiesMock[0]->expects($this->never())->method('send');
    }
}
