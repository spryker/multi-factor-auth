<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\MultiFactorAuth\BackendApi;

use ArrayObject;
use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueRequestTransfer;
use Generated\Shared\Transfer\GlueRequestUserTransfer;
use Generated\Shared\Transfer\GlueResponseTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTypesCollectionTransfer;
use Generated\Shared\Transfer\RestMultiFactorAuthAttributesTransfer;
use Generated\Shared\Transfer\UserCollectionTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Spryker\Glue\MultiFactorAuth\BackendApi\Activate\MultiFactorAuthTypeActivateProcessor;
use Spryker\Glue\MultiFactorAuth\BackendApi\ResponseBuilder\MultiFactorAuthResponseBuilder;
use Spryker\Glue\MultiFactorAuth\BackendApi\TransferBuilder\MultiFactorAuthTransferBuilder;
use Spryker\Glue\MultiFactorAuth\BackendApi\Trigger\MultiFactorAuthTriggerProcessor;
use Spryker\Glue\MultiFactorAuth\BackendApi\Validator\MultiFactorAuthValidator;
use Spryker\Glue\MultiFactorAuth\Dependency\Facade\MultiFactorAuthToMultiFactorAuthFacadeInterface;
use Spryker\Glue\MultiFactorAuth\Dependency\Facade\MultiFactorAuthToUserFacadeInterface;
use Spryker\Glue\MultiFactorAuth\MultiFactorAuthConfig;
use Spryker\Shared\MultiFactorAuth\MultiFactorAuthConstants;
use Spryker\Zed\MultiFactorAuth\Communication\Plugin\Factors\Email\UserEmailMultiFactorAuthPlugin;
use Symfony\Component\HttpFoundation\Response;

/**
 * The legacy Glue BackendApi processors are not routed in the suite project, so these tests call them directly.
 * The MultiFactorAuth facade is replaced by a stub that answers with the code send limit result.
 *
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group MultiFactorAuth
 * @group BackendApi
 * @group MultiFactorAuthCodeSendLimitBackendApiProcessorTest
 * Add your own group annotations below this line
 */
class MultiFactorAuthCodeSendLimitBackendApiProcessorTest extends Unit
{
    protected const int ID_USER = 42;

    protected const string TYPE_EMAIL = 'email';

    public function testGivenTheCodeSendLimitIsReachedWhenTriggerThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $multiFactorAuthFacade = $this->createMultiFactorAuthFacadeStub(MultiFactorAuthConstants::STATUS_ACTIVE);
        $processor = new MultiFactorAuthTriggerProcessor(...$this->createProcessorDependencies($multiFactorAuthFacade));

        // Act
        $glueResponseTransfer = $processor->triggerMultiFactorAuth($this->createGlueRequest(), $this->createAttributes());

        // Assert
        $this->assertCodeSendLimitReachedError($glueResponseTransfer);
    }

    public function testGivenTheCodeSendLimitIsReachedWhenActivateThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $multiFactorAuthFacade = $this->createMultiFactorAuthFacadeStub(null);
        $processor = new MultiFactorAuthTypeActivateProcessor(...$this->createProcessorDependencies($multiFactorAuthFacade));

        // Act
        $glueResponseTransfer = $processor->activateMultiFactorAuth($this->createGlueRequest(), $this->createAttributes());

        // Assert
        $this->assertCodeSendLimitReachedError($glueResponseTransfer);
    }

    protected function assertCodeSendLimitReachedError(GlueResponseTransfer $glueResponseTransfer): void
    {
        $this->assertSame(Response::HTTP_TOO_MANY_REQUESTS, $glueResponseTransfer->getHttpStatus());
        $this->assertCount(1, $glueResponseTransfer->getErrors());
        $this->assertSame(MultiFactorAuthConfig::RESPONSE_SENDING_CODE_LIMIT_REACHED, $glueResponseTransfer->getErrors()->offsetGet(0)->getCode());
    }

    /**
     * @return array<object>
     */
    protected function createProcessorDependencies(MultiFactorAuthToMultiFactorAuthFacadeInterface $multiFactorAuthFacade): array
    {
        $responseBuilder = new MultiFactorAuthResponseBuilder();

        return [
            $multiFactorAuthFacade,
            Stub::makeEmpty(MultiFactorAuthToUserFacadeInterface::class, [
                'getUserCollection' => (new UserCollectionTransfer())->setUsers(new ArrayObject([(new UserTransfer())->setIdUser(static::ID_USER)])),
            ]),
            $responseBuilder,
            new MultiFactorAuthTransferBuilder(),
            new MultiFactorAuthValidator($multiFactorAuthFacade, [new UserEmailMultiFactorAuthPlugin()], $responseBuilder),
        ];
    }

    protected function createMultiFactorAuthFacadeStub(?int $existingTypeStatus): MultiFactorAuthToMultiFactorAuthFacadeInterface
    {
        $multiFactorAuthTypesCollectionTransfer = new MultiFactorAuthTypesCollectionTransfer();

        if ($existingTypeStatus !== null) {
            $multiFactorAuthTypesCollectionTransfer->addMultiFactorAuth(
                (new MultiFactorAuthTransfer())->setType(static::TYPE_EMAIL)->setStatus($existingTypeStatus),
            );
        }

        return Stub::makeEmpty(MultiFactorAuthToMultiFactorAuthFacadeInterface::class, [
            'getUserMultiFactorAuthTypes' => $multiFactorAuthTypesCollectionTransfer,
            'sendUserCode' => (new MultiFactorAuthTransfer())->setIsCodeSendLimitReached(true),
        ]);
    }

    protected function createGlueRequest(): GlueRequestTransfer
    {
        return (new GlueRequestTransfer())->setRequestUser((new GlueRequestUserTransfer())->setSurrogateIdentifier(static::ID_USER));
    }

    protected function createAttributes(): RestMultiFactorAuthAttributesTransfer
    {
        return (new RestMultiFactorAuthAttributesTransfer())->setType(static::TYPE_EMAIL);
    }
}
