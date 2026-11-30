<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace Spryker\Glue\MultiFactorAuth\Processor\ResponseBuilder;

use Generated\Shared\Transfer\RestErrorMessageTransfer;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResourceBuilderInterface;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResponseInterface;
use Spryker\Glue\MultiFactorAuth\MultiFactorAuthConfig;
use Symfony\Component\HttpFoundation\Response;

/**
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class MultiFactorAuthResponseBuilder implements MultiFactorAuthResponseBuilderInterface
{
    public function __construct(
        protected RestResourceBuilderInterface $restResourceBuilder
    ) {
    }

    public function createNoCustomerIdentifierErrorResponse(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::RESPONSE_CODE_NO_CUSTOMER_IDENTIFIER)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::RESPONSE_DETAIL_NO_CUSTOMER_IDENTIFIER),
        );

        return $restResponse;
    }

    public function createCustomerNotFoundResponse(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::RESPONSE_CUSTOMER_NOT_FOUND)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::RESPONSE_DETAIL_CUSTOMER_NOT_FOUND),
        );

        return $restResponse;
    }

    public function createMissingTypeErrorResponse(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_MISSING)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_MISSING),
        );

        return $restResponse;
    }

    public function createNotFoundTypeErrorResponse(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_TYPE_NOT_FOUND),
        );

        return $restResponse;
    }

    public function createMissingMultiFactorAuthCodeError(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_CODE_MISSING)
                ->setStatus(Response::HTTP_FORBIDDEN)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_CODE_MISSING),
        );

        return $restResponse;
    }

    public function createInvalidMultiFactorAuthCodeError(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_CODE_INVALID)
                ->setStatus(Response::HTTP_FORBIDDEN)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_CODE_INVALID),
        );

        return $restResponse;
    }

    public function createDeactivationFailedError(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_DEACTIVATION_FAILED)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_DEACTIVATION_FAILED),
        );

        return $restResponse;
    }

    public function createAlreadyActivatedMultiFactorAuthError(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::ERROR_CODE_MULTI_FACTOR_AUTH_VERIFY_FAILED)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_MULTI_FACTOR_AUTH_VERIFY_FAILED),
        );

        return $restResponse;
    }

    public function createSendingCodeError(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::RESPONSE_SENDING_CODE_ERROR)
                ->setStatus(Response::HTTP_BAD_REQUEST)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_SENDING_CODE_ERROR),
        );

        return $restResponse;
    }

    public function createCodeSendLimitReachedError(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->addError(
            (new RestErrorMessageTransfer())
                ->setCode(MultiFactorAuthConfig::RESPONSE_SENDING_CODE_LIMIT_REACHED)
                ->setStatus(Response::HTTP_TOO_MANY_REQUESTS)
                ->setDetail(MultiFactorAuthConfig::ERROR_MESSAGE_SENDING_CODE_LIMIT_REACHED),
        );

        return $restResponse;
    }

    public function createSuccessResponse(): RestResponseInterface
    {
        $restResponse = $this->restResourceBuilder->createRestResponse();
        $restResponse->setStatus(Response::HTTP_NO_CONTENT);

        return $restResponse;
    }
}
