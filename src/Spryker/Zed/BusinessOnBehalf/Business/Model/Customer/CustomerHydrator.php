<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\BusinessOnBehalf\Business\Model\Customer;

use Generated\Shared\Transfer\CompanyUserCriteriaFilterTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Zed\BusinessOnBehalf\Persistence\BusinessOnBehalfRepositoryInterface;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;

class CustomerHydrator implements CustomerHydratorInterface
{
    /**
     * @var \Spryker\Zed\BusinessOnBehalf\Persistence\BusinessOnBehalfRepositoryInterface
     */
    protected $businessOnBehalfRepository;

    /**
     * @var \Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface
     */
    protected $companyUserFacade;

    public function __construct(
        BusinessOnBehalfRepositoryInterface $businessOnBehalfRepository,
        CompanyUserFacadeInterface $companyUserFacade
    ) {
        $this->businessOnBehalfRepository = $businessOnBehalfRepository;
        $this->companyUserFacade = $companyUserFacade;
    }

    public function hydrateCustomerWithCompanyUser(CustomerTransfer $customerTransfer): CustomerTransfer
    {
        if ($customerTransfer->getCompanyUserTransfer()) {
            return $customerTransfer;
        }

        $customerTransfer->requireIdCustomer();
        $defaultCompanyUser = $this->businessOnBehalfRepository->findDefaultCompanyUserByCustomerId($customerTransfer->getIdCustomer());
        if ($defaultCompanyUser) {
            $defaultCompanyUser = $this->findCompanyUserById($defaultCompanyUser->getIdCompanyUserOrFail());
        }

        $customerTransfer->setCompanyUserTransfer($defaultCompanyUser);

        return $customerTransfer;
    }

    protected function findCompanyUserById(int $idCompanyUser): ?CompanyUserTransfer
    {
        $companyUserCollectionTransfer = $this->companyUserFacade->getCompanyUserCollection(
            (new CompanyUserCriteriaFilterTransfer())
                ->setCompanyUserIds([$idCompanyUser])
                ->setIncludeAnonymizedCustomers(true),
        );

        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            return $companyUserTransfer;
        }

        return null;
    }
}
