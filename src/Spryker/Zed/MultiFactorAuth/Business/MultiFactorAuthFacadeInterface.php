<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\MultiFactorAuth\Business;

use Generated\Shared\Transfer\MultiFactorAuthCodeCriteriaTransfer;
use Generated\Shared\Transfer\MultiFactorAuthCodeTransfer;
use Generated\Shared\Transfer\MultiFactorAuthCriteriaTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTransfer;
use Generated\Shared\Transfer\MultiFactorAuthTypesCollectionTransfer;
use Generated\Shared\Transfer\MultiFactorAuthValidationRequestTransfer;
use Generated\Shared\Transfer\MultiFactorAuthValidationResponseTransfer;

interface MultiFactorAuthFacadeInterface
{
    /**
     * Specification:
     * - Validates a multi-factor authentication code for a customer.
     * - The validation will be handled by a selected multi-factor authentication strategy.
     *
     * @api
     */
    public function validateCustomerCode(MultiFactorAuthTransfer $multiFactorAuthTransfer): MultiFactorAuthValidationResponseTransfer;

    /**
     * Specification:
     * - Validates whether the multi-factor authentication method is enabled for the provided customer.
     * - The validation will be handled by a selected multi-factor authentication strategy.
     *
     * @api
     */
    public function validateCustomerMultiFactorAuthStatus(
        MultiFactorAuthValidationRequestTransfer $multiFactorAuthValidationRequestTransfer
    ): MultiFactorAuthValidationResponseTransfer;

    /**
     * Specification:
     * - Activates multi-factor authentication for a customer.
     *
     * @api
     */
    public function activateCustomerMultiFactorAuth(MultiFactorAuthTransfer $multiFactorAuthTransfer): void;

    /**
     * Specification:
     * - Deactivates multi-factor authentication for a customer.
     *
     * @api
     */
    public function deactivateCustomerMultiFactorAuth(MultiFactorAuthTransfer $multiFactorAuthTransfer): void;

    /**
     * Specification:
     * - Sends a multi-factor authentication code to the customer.
     * - Requires `MultiFactorAuthTransfer.customer.idCustomer` to be set.
     * - Counts the send request against `MultiFactorAuthConfig::getCustomerCodeSendLimit()` per customer in a fixed window of `MultiFactorAuthConfig::getCustomerCodeSendLimitTtl()` seconds.
     * - Sets `MultiFactorAuthTransfer.isCodeSendLimitReached=true` on the given transfer and returns it when the limit is exceeded; does not generate, save or send a code then.
     * - Sets `MultiFactorAuthTransfer.isCodeSendLimitReached=false` on the given transfer otherwise.
     * - Throws an exception when the send counter storage is not available; does not send a code then.
     *
     * @api
     *
     * @throws \Spryker\Client\SecurityBlocker\Exception\SecurityBlockerException
     */
    public function sendCustomerCode(MultiFactorAuthTransfer $multiFactorAuthTransfer): MultiFactorAuthTransfer;

    /**
     * Specification:
     * - Returns multi-factor authentication code by criteria.
     * - Searches from the end of the codes list.
     * - If no code found, returns empty transfer object.
     *
     * @api
     */
    public function findCustomerMultiFactorAuthType(
        MultiFactorAuthCodeCriteriaTransfer $multiFactorAuthCodeCriteriaTransfer
    ): MultiFactorAuthCodeTransfer;

    /**
     * Specification:
     * - Validates a multi-factor authentication code for a user.
     *
     * @api
     */
    public function validateUserCode(MultiFactorAuthTransfer $multiFactorAuthTransfer): MultiFactorAuthValidationResponseTransfer;

    /**
     * Specification:
     * - Validates whether the multi-factor authentication method is enabled for the provided user.
     *
     * @api
     *
     * @param array<int> $statuses
     */
    public function validateUserMultiFactorAuthStatus(
        MultiFactorAuthValidationRequestTransfer $multiFactorAuthValidationRequestTransfer,
        array $statuses = []
    ): MultiFactorAuthValidationResponseTransfer;

    /**
     * Specification:
     * - Activates multi-factor authentication for a user.
     *
     * @api
     */
    public function activateUserMultiFactorAuth(MultiFactorAuthTransfer $multiFactorAuthTransfer): void;

    /**
     * Specification:
     * - Deactivates multi-factor authentication for a user.
     *
     * @api
     */
    public function deactivateUserMultiFactorAuth(MultiFactorAuthTransfer $multiFactorAuthTransfer): void;

    /**
     * Specification:
     * - Sends a multi-factor authentication code to the user.
     * - Requires `MultiFactorAuthTransfer.user.idUser` to be set.
     * - Counts the send request against `MultiFactorAuthConfig::getUserCodeSendLimit()` per user in a fixed window of `MultiFactorAuthConfig::getUserCodeSendLimitTtl()` seconds.
     * - Sets `MultiFactorAuthTransfer.isCodeSendLimitReached=true` on the given transfer and returns it when the limit is exceeded; does not generate, save or send a code then.
     * - Sets `MultiFactorAuthTransfer.isCodeSendLimitReached=false` on the given transfer otherwise.
     * - Throws an exception when the send counter storage is not available; does not send a code then.
     *
     * @api
     *
     * @throws \Spryker\Client\SecurityBlocker\Exception\SecurityBlockerException
     */
    public function sendUserCode(MultiFactorAuthTransfer $multiFactorAuthTransfer): MultiFactorAuthTransfer;

    /**
     * Specification:
     * - Returns available multi-factor authentication types for the provided user.
     *
     * @api
     */
    public function getAvailableUserMultiFactorAuthTypes(
        MultiFactorAuthCriteriaTransfer $multiFactorAuthCriteriaTransfer
    ): MultiFactorAuthTypesCollectionTransfer;

    /**
     * Specification:
     * - Returns enabled multi-factor authentication types for the provided user.
     *
     * @api
     */
    public function getEnabledUserMultiFactorAuthTypes(
        MultiFactorAuthCriteriaTransfer $multiFactorAuthCriteriaTransfer
    ): MultiFactorAuthTypesCollectionTransfer;

    /**
     * Specification:
     * - Returns multi-factor authentication code by criteria for a user.
     * - Searches from the end of the codes list.
     * - If no code found, returns empty transfer object.
     *
     * @api
     */
    public function findUserMultiFactorAuthType(
        MultiFactorAuthCodeCriteriaTransfer $multiFactorAuthCodeCriteriaTransfer
    ): MultiFactorAuthCodeTransfer;

    /**
     * Specification:
     * - Returns multi-factor authentication types for the provided user.
     * - Optionally filters by additional statuses.
     *
     * @api
     */
    public function getUserMultiFactorAuthTypes(MultiFactorAuthCriteriaTransfer $multiFactorAuthCriteriaTransfer): MultiFactorAuthTypesCollectionTransfer;

    /**
     * Specification:
     * - Invalidates all active multi-factor authentication codes for a user.
     * - Sets all active codes status to invalidated.
     * - Called before login MFA flow to ensure fresh codes.
     *
     * @api
     */
    public function invalidateUserCodes(MultiFactorAuthTransfer $multiFactorAuthTransfer): void;

    /**
     * Specification:
     * - Invalidates all active multi-factor authentication codes for a customer.
     * - Sets all active codes status to invalidated.
     * - Called before login MFA flow to ensure fresh codes.
     *
     * @api
     */
    public function invalidateCustomerCodes(MultiFactorAuthTransfer $multiFactorAuthTransfer): void;
}
