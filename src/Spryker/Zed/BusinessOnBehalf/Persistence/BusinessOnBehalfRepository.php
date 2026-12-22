<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\BusinessOnBehalf\Persistence;

use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserConditionsTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\CompanyBusinessUnit\Persistence\Map\SpyCompanyBusinessUnitTableMap;
use Orm\Zed\CompanyUser\Persistence\Map\SpyCompanyUserTableMap;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery;
use PDO;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;

/**
 * @method \Spryker\Zed\BusinessOnBehalf\Persistence\BusinessOnBehalfPersistenceFactory getFactory()
 */
class BusinessOnBehalfRepository extends AbstractRepository implements BusinessOnBehalfRepositoryInterface
{
    protected const string RELATION_COMPANY = 'Company';

    protected const string CONDITION_COMPANY_NAME = 'companyName';

    protected const string CONDITION_COMPANY_BUSINESS_UNIT_NAME = 'companyBusinessUnitName';

    protected const string LIKE_SPECIAL_CHARACTERS = '%_\\';

    /**
     * @uses \Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery
     * @uses \Orm\Zed\CompanyUser\Persistence\Map\SpyCompanyUserTableMap
     *
     * @param int $idCustomer
     *
     * @return bool
     */
    public function isOnBehalfByCustomerId(int $idCustomer): bool
    {
        $query = $this->getFactory()->getCompanyUserQuery();
        $query->filterByFkCustomer($idCustomer);

        return $query->count() > 1;
    }

    /**
     * @module Company
     * @module CompanyUser
     *
     * @uses \Orm\Zed\Company\Persistence\SpyCompanyQuery
     * @uses \Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery
     * @uses \Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery::filterByIsActive()
     * @uses \Orm\Zed\CompanyUser\Persistence\Map\SpyCompanyUserTableMap
     * @uses \Orm\Zed\CompanyUser\Persistence\Map\SpyCompanyTableMap
     *
     * @param int $idCustomer
     *
     * @return array<int>
     */
    public function findActiveCompanyUserIdsByCustomerId(int $idCustomer): array
    {
        /** @var \Propel\Runtime\Collection\ArrayCollection $companyUserIds */
        $companyUserIds = $this->createActiveCompanyUserIdQuery()
            ->filterByFkCustomer($idCustomer)
            ->find();

        return $companyUserIds->toArray();
    }

    public function getActiveCompanyUserCollection(CompanyUserCriteriaTransfer $companyUserCriteriaTransfer): CompanyUserCollectionTransfer
    {
        $companyUserQuery = $this->createActiveCompanyUserQuery()
            ->with(static::RELATION_COMPANY)
            ->leftJoinWithCompanyBusinessUnit();
        $companyUserQuery = $this->applyCompanyUserConditions($companyUserQuery, $companyUserCriteriaTransfer->getCompanyUserConditionsOrFail());

        if ($companyUserCriteriaTransfer->getLimit() > 0) {
            $companyUserQuery->setLimit($companyUserCriteriaTransfer->getLimit());
        }

        return $this->getFactory()
            ->createCompanyUserMapper()
            ->mapCompanyUserEntitiesToCompanyUserCollectionTransfer(
                $companyUserQuery->find()->getData(),
                new CompanyUserCollectionTransfer(),
            );
    }

    protected function applyCompanyUserConditions(
        SpyCompanyUserQuery $companyUserQuery,
        CompanyUserConditionsTransfer $companyUserConditionsTransfer
    ): SpyCompanyUserQuery {
        $companyUserQuery->filterByFkCustomer_In($companyUserConditionsTransfer->getCustomerIds());

        if ($companyUserConditionsTransfer->getCompanyUserIds()) {
            $companyUserQuery->filterByIdCompanyUser_In($companyUserConditionsTransfer->getCompanyUserIds());
        }

        $searchTerm = trim((string)$companyUserConditionsTransfer->getSearchTerm());
        if ($searchTerm === '') {
            return $companyUserQuery;
        }

        return $this->applySearchTermFilter($companyUserQuery, $searchTerm);
    }

    /**
     * @module Company
     * @module CompanyBusinessUnit
     */
    protected function applySearchTermFilter(SpyCompanyUserQuery $companyUserQuery, string $searchTerm): SpyCompanyUserQuery
    {
        $searchTermPattern = sprintf('%%%s%%', addcslashes(mb_strtolower($searchTerm), static::LIKE_SPECIAL_CHARACTERS));

        return $companyUserQuery
            ->condition(
                static::CONDITION_COMPANY_NAME,
                sprintf('LOWER(%s) LIKE ?', SpyCompanyTableMap::COL_NAME),
                $searchTermPattern,
                PDO::PARAM_STR,
            )
            ->condition(
                static::CONDITION_COMPANY_BUSINESS_UNIT_NAME,
                sprintf('LOWER(%s) LIKE ?', SpyCompanyBusinessUnitTableMap::COL_NAME),
                $searchTermPattern,
                PDO::PARAM_STR,
            )
            ->where([static::CONDITION_COMPANY_NAME, static::CONDITION_COMPANY_BUSINESS_UNIT_NAME], Criteria::LOGICAL_OR);
    }

    /**
     * @module Company
     * @module CompanyUser
     *
     * @uses \Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery::filterByIsActive()
     */
    protected function createActiveCompanyUserIdQuery(): SpyCompanyUserQuery
    {
        return $this->createActiveCompanyUserQuery()->select(SpyCompanyUserTableMap::COL_ID_COMPANY_USER);
    }

    protected function createActiveCompanyUserQuery(): SpyCompanyUserQuery
    {
        $companyUserQuery = $this->getFactory()->getCompanyUserQuery();
        // For BC reasons
        /** @phpstan-ignore function.alreadyNarrowedType */
        if (method_exists($companyUserQuery, 'filterByIsActive')) {
            $companyUserQuery->filterByIsActive(true);
        }

        $companyUserQuery
            ->orderByIdCompanyUser()
            ->joinCompany(static::RELATION_COMPANY)
            ->useCompanyQuery()
                ->filterByIsActive(true)
                ->filterByStatus(SpyCompanyTableMap::COL_STATUS_APPROVED)
            ->endUse();

        return $companyUserQuery;
    }

    /**
     * @uses \Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery
     * @uses \Orm\Zed\CompanyUser\Persistence\SpyCompanyUserQuery::filterByIsActive()
     *
     * @param int $idCustomer
     *
     * @return \Generated\Shared\Transfer\CompanyUserTransfer|null
     */
    public function findDefaultCompanyUserByCustomerId(int $idCustomer): ?CompanyUserTransfer
    {
        $companyUserQuery = $this->getFactory()->getCompanyUserQuery();
        // For BC reasons
        /** @phpstan-ignore function.alreadyNarrowedType */
        if (method_exists($companyUserQuery, 'filterByIsActive')) {
            $companyUserQuery->filterByIsActive(true);
        }

        $spyCompanyUser = $companyUserQuery
            ->filterByFkCustomer($idCustomer)
            ->filterByIsDefault(true)
            ->findOne();

        if (!$spyCompanyUser) {
            return null;
        }

        return (new CompanyUserTransfer())->fromArray($spyCompanyUser->toArray());
    }
}
