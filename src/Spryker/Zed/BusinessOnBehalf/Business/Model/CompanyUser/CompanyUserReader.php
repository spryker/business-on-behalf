<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\BusinessOnBehalf\Business\Model\CompanyUser;

use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaFilterTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\BusinessOnBehalf\Persistence\BusinessOnBehalfRepositoryInterface;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;

class CompanyUserReader implements CompanyUserReaderInterface
{
    /**
     * @var \Spryker\Zed\BusinessOnBehalf\Persistence\BusinessOnBehalfRepositoryInterface
     */
    protected $repository;

    /**
     * @var \Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface
     */
    protected $companyUserFacade;

    public function __construct(BusinessOnBehalfRepositoryInterface $repository, CompanyUserFacadeInterface $companyUserFacade)
    {
        $this->repository = $repository;
        $this->companyUserFacade = $companyUserFacade;
    }

    public function findActiveCompanyUsersByCustomerId(CustomerTransfer $customerTransfer): CompanyUserCollectionTransfer
    {
        $customerTransfer->requireIdCustomer();

        $companyUserIds = $this->repository->findActiveCompanyUserIdsByCustomerId($customerTransfer->getIdCustomer());

        return $this->getCompanyUserCollectionByIds($companyUserIds);
    }

    public function getCompanyUserCollection(CompanyUserCriteriaTransfer $companyUserCriteriaTransfer): CompanyUserCollectionTransfer
    {
        if (!$companyUserCriteriaTransfer->getCompanyUserConditions()?->getCustomerIds()) {
            return new CompanyUserCollectionTransfer();
        }

        return $this->repository->getActiveCompanyUserCollection($companyUserCriteriaTransfer);
    }

    /**
     * @param array<int> $companyUserIds
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    protected function getCompanyUserCollectionByIds(array $companyUserIds): CompanyUserCollectionTransfer
    {
        $companyUserCollectionTransfer = new CompanyUserCollectionTransfer();
        if (!$companyUserIds) {
            return $companyUserCollectionTransfer;
        }

        $hydratedCompanyUserCollectionTransfer = $this->companyUserFacade->getCompanyUserCollection(
            (new CompanyUserCriteriaFilterTransfer())
                ->setCompanyUserIds($companyUserIds)
                ->setIncludeAnonymizedCustomers(true),
        );

        $companyUserTransfersIndexedById = [];
        foreach ($hydratedCompanyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            $companyUserTransfersIndexedById[$companyUserTransfer->getIdCompanyUser()] = $companyUserTransfer;
        }

        foreach ($companyUserIds as $idCompanyUser) {
            if (isset($companyUserTransfersIndexedById[$idCompanyUser])) {
                $companyUserCollectionTransfer->addCompanyUser($companyUserTransfersIndexedById[$idCompanyUser]);
            }
        }

        return $companyUserCollectionTransfer;
    }
}
