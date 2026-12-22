<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\BusinessOnBehalf;

use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaTransfer;
use Generated\Shared\Transfer\CompanyUserResponseTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;

interface BusinessOnBehalfClientInterface
{
    /**
     * Specification:
     * - Retrieves a collection of active company users related to the provided customer.
     * - Uses customer ID to find company users.
     * - Hydrates company transfer to company user transfer.
     *
     * @api
     *
     * @deprecated Use {@link \Spryker\Client\BusinessOnBehalf\BusinessOnBehalfClientInterface::getCompanyUserCollection()} instead.
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function findActiveCompanyUsersByCustomerId(CustomerTransfer $customerTransfer): CompanyUserCollectionTransfer;

    /**
     * Specification:
     *  - Sets is_default to true for provided company user
     *  - Removes is_default flag for all other company/business unit pairs of a customer
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CompanyUserTransfer $companyUserTransfer
     *
     * @return \Generated\Shared\Transfer\CompanyUserResponseTransfer
     */
    public function setDefaultCompanyUser(CompanyUserTransfer $companyUserTransfer): CompanyUserResponseTransfer;

    /**
     * Specification:
     *  - Removes all isDefault flags from company users that belong to the provided customer
     *  - Returns customer transfer object with company user set as null
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return \Generated\Shared\Transfer\CustomerTransfer
     */
    public function unsetDefaultCompanyUser(CustomerTransfer $customerTransfer): CustomerTransfer;

    /**
     * Specification:
     * - Executes stack of plugins CompanyUserChangeAllowedCheckPluginInterface.
     * - Returns false if at least one plugin returns false.
     * - Returns true by default.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return bool
     */
    public function isCompanyUserChangeAllowed(CustomerTransfer $customerTransfer): bool;

    /**
     * Specification:
     * - Retrieves active company users filtered by criteria.
     * - Makes Zed request.
     * - Returns only active company users of active and approved companies.
     * - Uses `CompanyUserCriteriaTransfer.companyUserConditions.customerIds` to filter by customer IDs.
     * - Returns an empty collection when `CompanyUserCriteriaTransfer.companyUserConditions.customerIds` is empty.
     * - Uses `CompanyUserCriteriaTransfer.companyUserConditions.companyUserIds` to filter by company user IDs when it is not empty.
     * - Uses `CompanyUserCriteriaTransfer.companyUserConditions.searchTerm` to filter by company name or company business unit name when it is not blank.
     * - Matches the search term as a case-insensitive substring and treats `%` and `_` in it as literal characters.
     * - Includes company users of anonymized customers.
     * - Uses `CompanyUserCriteriaTransfer.limit` to return at most this number of company users when it is greater than `0`.
     * - Returns all matching company users when `CompanyUserCriteriaTransfer.limit` is not set or lower than `1`.
     * - Does not apply a maximum to `CompanyUserCriteriaTransfer.limit`. The caller must set a limit.
     * - Sorts company users by ID.
     * - Populates `CompanyUserTransfer.company` with `idCompany`, `name` and `isActive`.
     * - Populates `CompanyUserTransfer.companyBusinessUnit` with `idCompanyBusinessUnit` and `name` when the company user has a business unit.
     * - Populates `CompanyUserTransfer.customer` with `idCustomer`.
     * - Does not execute `CompanyUserHydrationPluginInterface` plugins.
     * - Returns an empty collection when no company user matches the criteria.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CompanyUserCriteriaTransfer $companyUserCriteriaTransfer
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function getCompanyUserCollection(CompanyUserCriteriaTransfer $companyUserCriteriaTransfer): CompanyUserCollectionTransfer;
}
