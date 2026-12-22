<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\BusinessOnBehalf\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Orm\Zed\CompanyUser\Persistence\SpyCompanyUser;

class CompanyUserMapper
{
    /**
     * @param array<\Orm\Zed\CompanyUser\Persistence\SpyCompanyUser> $companyUserEntities
     * @param \Generated\Shared\Transfer\CompanyUserCollectionTransfer $companyUserCollectionTransfer
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function mapCompanyUserEntitiesToCompanyUserCollectionTransfer(
        array $companyUserEntities,
        CompanyUserCollectionTransfer $companyUserCollectionTransfer
    ): CompanyUserCollectionTransfer {
        foreach ($companyUserEntities as $companyUserEntity) {
            $companyUserCollectionTransfer->addCompanyUser(
                $this->mapCompanyUserEntityToCompanyUserTransfer($companyUserEntity, new CompanyUserTransfer()),
            );
        }

        return $companyUserCollectionTransfer;
    }

    public function mapCompanyUserEntityToCompanyUserTransfer(
        SpyCompanyUser $companyUserEntity,
        CompanyUserTransfer $companyUserTransfer
    ): CompanyUserTransfer {
        $companyUserTransfer
            ->fromArray($companyUserEntity->toArray(), true)
            ->setCustomer((new CustomerTransfer())->setIdCustomer($companyUserEntity->getFkCustomer()))
            ->setCompany((new CompanyTransfer())->fromArray($companyUserEntity->getCompany()->toArray(), true));

        $companyBusinessUnitEntity = $companyUserEntity->getCompanyBusinessUnit();
        if ($companyBusinessUnitEntity === null) {
            return $companyUserTransfer;
        }

        return $companyUserTransfer->setCompanyBusinessUnit(
            (new CompanyBusinessUnitTransfer())->fromArray($companyBusinessUnitEntity->toArray(), true),
        );
    }
}
