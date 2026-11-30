<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\MultiFactorAuth\Processor;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTypesCollectionTransfer;
use Generated\Shared\Transfer\RestMultiFactorAuthAttributesTransfer;
use Generated\Shared\Transfer\RestUserTransfer;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResourceBuilder;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResponseInterface;
use Spryker\Glue\GlueApplication\Rest\Request\Data\RestRequestInterface;
use Spryker\Glue\MultiFactorAuth\Dependency\Client\MultiFactorAuthToCustomerClientInterface;
use Spryker\Glue\MultiFactorAuth\Dependency\Client\MultiFactorAuthToMultiFactorAuthClientInterface;
use Spryker\Glue\MultiFactorAuth\MultiFactorAuthConfig;
use Spryker\Glue\MultiFactorAuth\Processor\Activate\MultiFactorAuthActivateProcessor;
use Spryker\Glue\MultiFactorAuth\Processor\ResponseBuilder\MultiFactorAuthResponseBuilder;
use Spryker\Glue\MultiFactorAuth\Processor\TransferBuilder\MultiFactorAuthTransferBuilder;
use Spryker\Glue\MultiFactorAuth\Processor\Trigger\MultiFactorAuthTriggerProcessor;
use Spryker\Glue\MultiFactorAuth\Processor\Validator\MultiFactorAuthValidator;
use Spryker\Shared\MultiFactorAuth\MultiFactorAuthConstants;
use Spryker\Yves\MultiFactorAuth\Plugin\Factors\Email\CustomerEmailMultiFactorAuthPlugin;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The legacy Glue REST processors are not routed in the suite project, so these tests call them directly.
 * The Zed RPC client is replaced by a stub that answers with the code send limit result.
 *
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group MultiFactorAuth
 * @group Processor
 * @group MultiFactorAuthCodeSendLimitRestProcessorTest
 * Add your own group annotations below this line
 */
class MultiFactorAuthCodeSendLimitRestProcessorTest extends Unit
{
    protected const int ID_CUSTOMER = 42;

    protected const string TYPE_EMAIL = 'email';

    public function testGivenTheCodeSendLimitIsReachedWhenTriggerThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $multiFactorAuthClient = $this->createMultiFactorAuthClientStub(MultiFactorAuthConstants::STATUS_ACTIVE);
        $processor = new MultiFactorAuthTriggerProcessor(...$this->createProcessorDependencies($multiFactorAuthClient));

        // Act
        $restResponse = $processor->triggerMultiFactorAuthCode($this->createRestRequest(), $this->createAttributes());

        // Assert
        $this->assertCodeSendLimitReachedError($restResponse);
    }

    public function testGivenTheCodeSendLimitIsReachedWhenActivateThenItRespondsTooManyRequests(): void
    {
        // Arrange
        $multiFactorAuthClient = $this->createMultiFactorAuthClientStub(null);
        $processor = new MultiFactorAuthActivateProcessor(...$this->createProcessorDependencies($multiFactorAuthClient));

        // Act
        $restResponse = $processor->activateMultiFactorAuth($this->createRestRequest(), $this->createAttributes());

        // Assert
        $this->assertCodeSendLimitReachedError($restResponse);
    }

    protected function assertCodeSendLimitReachedError(RestResponseInterface $restResponse): void
    {
        $this->assertCount(1, $restResponse->getErrors());
        $this->assertSame(MultiFactorAuthConfig::RESPONSE_SENDING_CODE_LIMIT_REACHED, $restResponse->getErrors()[0]->getCode());
        $this->assertSame(Response::HTTP_TOO_MANY_REQUESTS, $restResponse->getErrors()[0]->getStatus());
    }

    /**
     * @return array<object>
     */
    protected function createProcessorDependencies(MultiFactorAuthToMultiFactorAuthClientInterface $multiFactorAuthClient): array
    {
        $responseBuilder = new MultiFactorAuthResponseBuilder(new RestResourceBuilder());

        return [
            $multiFactorAuthClient,
            Stub::makeEmpty(MultiFactorAuthToCustomerClientInterface::class, [
                'getCustomerById' => (new CustomerTransfer())->setIdCustomer(static::ID_CUSTOMER),
            ]),
            $responseBuilder,
            new MultiFactorAuthTransferBuilder(),
            new MultiFactorAuthValidator($multiFactorAuthClient, [new CustomerEmailMultiFactorAuthPlugin()], $responseBuilder),
        ];
    }

    protected function createMultiFactorAuthClientStub(?int $existingTypeStatus): MultiFactorAuthToMultiFactorAuthClientInterface
    {
        $multiFactorAuthTypesCollectionTransfer = new MultiFactorAuthTypesCollectionTransfer();

        if ($existingTypeStatus !== null) {
            $multiFactorAuthTypesCollectionTransfer->addMultiFactorAuth(
                (new MultiFactorAuthTransfer())->setType(static::TYPE_EMAIL)->setStatus($existingTypeStatus),
            );
        }

        return Stub::makeEmpty(MultiFactorAuthToMultiFactorAuthClientInterface::class, [
            'getCustomerMultiFactorAuthTypes' => $multiFactorAuthTypesCollectionTransfer,
            'sendCustomerCode' => (new MultiFactorAuthTransfer())->setIsCodeSendLimitReached(true),
        ]);
    }

    protected function createRestRequest(): RestRequestInterface
    {
        return Stub::makeEmpty(RestRequestInterface::class, [
            'getRestUser' => (new RestUserTransfer())->setSurrogateIdentifier(static::ID_CUSTOMER),
            'getHttpRequest' => new Request(),
        ]);
    }

    protected function createAttributes(): RestMultiFactorAuthAttributesTransfer
    {
        return (new RestMultiFactorAuthAttributesTransfer())->setType(static::TYPE_EMAIL);
    }
}
