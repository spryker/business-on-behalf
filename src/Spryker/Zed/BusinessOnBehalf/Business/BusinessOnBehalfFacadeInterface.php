<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\BusinessOnBehalf\Business;

use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaTransfer;
use Generated\Shared\Transfer\CompanyUserResponseTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;

interface BusinessOnBehalfFacadeInterface
{
    /**
     * Specification:
     * - Sets IsOnBehalf property as true when the provided customer has multiple company users connected.
     * - Sets IsOnBehalf property as false otherwise.
     * - Uses provided customer ID to find company users.
     * - Ignores Company user/Customer activity flags.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return \Generated\Shared\Transfer\CustomerTransfer
     */
    public function expandCustomerWithIsOnBehalf(CustomerTransfer $customerTransfer): CustomerTransfer;

    /**
     * Specification:
     * - Retrieves a collection of active company users related to the provided customer.
     * - Uses customer ID to find company users.
     * - Hydrates company transfer to company user transfer.
     *
     * @api
     *
     * @deprecated Use {@link \Spryker\Zed\BusinessOnBehalf\Business\BusinessOnBehalfFacadeInterface::getCompanyUserCollection()} instead.
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function findActiveCompanyUsersByCustomerId(CustomerTransfer $customerTransfer): CompanyUserCollectionTransfer;

    /**
     * Specification:
     * - Deselects default company user is_default option.
     * - Makes sent company user to be a default one.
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
     * - Removes company user default flags for the provided customer.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return \Generated\Shared\Transfer\CustomerTransfer
     */
    public function unsetDefaultCompanyUserByCustomer(CustomerTransfer $customerTransfer): CustomerTransfer;

    /**
     * Specification:
     * - Finds a company user by idCustomer and is_default = true
     * - Doesn't set anything when a default record does not exist
     * - Doesn't set anything when CustomerTransfer::companyUserTransfer is not null
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @return \Generated\Shared\Transfer\CustomerTransfer
     */
    public function setDefaultCompanyUserToCustomer(CustomerTransfer $customerTransfer): CustomerTransfer;

    /**
     * Specification:
     * - Retrieves active company users filtered by criteria.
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
