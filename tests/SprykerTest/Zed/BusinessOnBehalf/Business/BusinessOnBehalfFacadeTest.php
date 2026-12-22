<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\BusinessOnBehalf\Business;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyBusinessUnitTransfer;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserConditionsTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Orm\Zed\Company\Persistence\Map\SpyCompanyTableMap;
use Orm\Zed\Customer\Persistence\SpyCustomerQuery;
use Spryker\Zed\CompanyUser\Business\CompanyUserFacadeInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group BusinessOnBehalf
 * @group Business
 * @group Facade
 * @group BusinessOnBehalfFacadeTest
 * Add your own group annotations below this line
 */
class BusinessOnBehalfFacadeTest extends Unit
{
    protected const string SEARCH_SUFFIX = 'Xq7Zr';

    /**
     * @var \SprykerTest\Zed\BusinessOnBehalf\BusinessOnBehalfBusinessTester
     */
    protected $tester;

    /**
     * @var \Generated\Shared\Transfer\CustomerTransfer
     */
    protected $customer;

    /**
     * @var \Generated\Shared\Transfer\CompanyTransfer
     */
    protected $activeCompany;

    /**
     * @var \Generated\Shared\Transfer\CompanyTransfer
     */
    protected $inactiveCompany;

    public function setUp(): void
    {
        parent::setUp();
        $this->customer = $this->tester->haveCustomer([CustomerTransfer::IS_ON_BEHALF => null]);
        $this->activeCompany = $this->tester->haveActiveCompany();
        $this->inactiveCompany = $this->tester->haveInactiveCompany();
    }

    public function testExpandCustomerWithIsOnBehalf(): void
    {
        //Arrange
        $expectedCustomer = clone $this->customer;
        $expectedCustomer->setIsOnBehalf(true);

        $companyUserSeed = [
            CompanyUserTransfer::FK_COMPANY => $this->activeCompany->getIdCompany(),
            CompanyUserTransfer::CUSTOMER => $this->customer,
        ];
        $this->haveCompanyUsers(2, $companyUserSeed);

        //Act
        $actualCustomer = $this->tester->getFacade()->expandCustomerWithIsOnBehalf($this->customer);

        //Assert
        $this->tester->assertInstanceOf(CustomerTransfer::class, $actualCustomer);
        $this->tester->assertTransferEquals($expectedCustomer, $actualCustomer);
    }

    public function testExpandCustomerWithIsOnBehalfHavingNoCompanyUsers(): void
    {
        //Arrange
        $expectedCustomer = clone $this->customer;
        $expectedCustomer->setIsOnBehalf(false);

        //Act
        $actualCustomer = $this->tester->getFacade()->expandCustomerWithIsOnBehalf($this->customer);

        //Assert
        $this->tester->assertInstanceOf(CustomerTransfer::class, $actualCustomer);
        $this->tester->assertTransferEquals($actualCustomer, $expectedCustomer);
    }

    public function testFindActiveCompanyUsersByCustomerId(): void
    {
        //Arrange
        $expectedCompanyUserAmount = 1;
        $activeness = [true, false];
        $statuses = [
            SpyCompanyTableMap::COL_STATUS_APPROVED,
            SpyCompanyTableMap::COL_STATUS_PENDING,
            SpyCompanyTableMap::COL_STATUS_DENIED,
        ];

        foreach ($activeness as $isActive) {
            foreach ($statuses as $status) {
                $company = $this->tester->haveCompany(['isActive' => $isActive, 'status' => $status]);
                $this->tester->haveCompanyUser([
                    CompanyUserTransfer::FK_COMPANY => $company->getIdCompany(),
                    CompanyUserTransfer::CUSTOMER => $this->customer,
                ]);
            }
        }

        //Act
        $actualCompanyUserCollection = $this->tester->getFacade()->findActiveCompanyUsersByCustomerId($this->customer);

        //Assert
        $this->tester->assertInstanceOf(CompanyUserCollectionTransfer::class, $actualCompanyUserCollection);
        $this->tester->assertCount($expectedCompanyUserAmount, $actualCompanyUserCollection->getCompanyUsers());
    }

    public function testSetDefaultCompanyUserPersistsData(): void
    {
        //Arrange
        $company = $this->tester->haveCompany(['isActive' => true]);
        $seedDataWithCompany = [
            'fkCompany' => $company->getIdCompany(),
            'customer' => $this->customer,
        ];
        $companyUser = $this->tester->haveCompanyUser($seedDataWithCompany);
        $companyUser->setCustomer($this->customer);

        //Act
        $this->tester->getFacade()->setDefaultCompanyUser($companyUser);
        $companyUserFromDataBase = $this->getCompanyUserFacade()->getCompanyUserById($companyUser->getIdCompanyUser());

        //Assert
        $this->assertTrue($companyUserFromDataBase->getIsDefault());
    }

    public function testSetDefaultCompanyUserToCustomerIfCompanyUserDefault(): void
    {
        //Arrange
        $company = $this->tester->haveCompany(['isActive' => true]);
        $seedData = [
            'isDefault' => true,
            'fkCompany' => $company->getIdCompany(),
            'customer' => $this->customer,
        ];
        $this->tester->haveCompanyUser($seedData);

        //Act
        $customerTransfer = $this->tester->getFacade()->setDefaultCompanyUserToCustomer($this->customer);

        //Assert
        $this->assertSame(
            $this->customer->getCompanyUserTransfer()->getIdCompanyUser(),
            $customerTransfer->getCompanyUserTransfer()->getIdCompanyUser(),
        );
    }

    public function testSetDefaultCompanyUserToCustomerIfCompanyUserNotDefault(): void
    {
        //Arrange
        $company = $this->tester->haveCompany(['isActive' => true]);
        $seedData = [
            'isDefault' => false,
            'fkCompany' => $company->getIdCompany(),
            'customer' => $this->customer,
        ];
        $this->tester->haveCompanyUser($seedData);

        //Act
        $customerTransfer = $this->tester->getFacade()->setDefaultCompanyUserToCustomer($this->customer);

        //Assert
        $this->assertNull($customerTransfer->getCompanyUserTransfer());
    }

    public function testUnsetDefaultCompanyUserByCustomer(): void
    {
        //Arrange
        $company = $this->tester->haveCompany(['isActive' => true]);
        $seedData = [
            'isDefault' => true,
            'fkCompany' => $company->getIdCompany(),
            'customer' => $this->customer,
        ];
        $testDefaultCompanyUser = $this->tester->haveCompanyUser($seedData);
        $seedData = [
            'fkCompany' => $company->getIdCompany(),
            'customer' => $this->customer,
        ];
        $testCompanyUser = $this->tester->haveCompanyUser($seedData);

        //Act
        $this->tester->getFacade()->unsetDefaultCompanyUserByCustomer($this->customer);
        $defaultCompanyUserFromDataBase = $this->getCompanyUserFacade()->getCompanyUserById($testDefaultCompanyUser->getIdCompanyUser());
        $companyUserFromDataBase = $this->getCompanyUserFacade()->getCompanyUserById($testCompanyUser->getIdCompanyUser());

        //Assert
        $this->assertFalse($defaultCompanyUserFromDataBase->getIsDefault());
        $this->assertFalse($companyUserFromDataBase->getIsDefault());
    }

    public function testGetCompanyUserCollectionReturnsOnlyActiveCompanyUsersOfActiveApprovedCompaniesOfTheCustomer(): void
    {
        // Arrange
        $expectedCompanyUserIds = $this->haveCompanyUsersExcludedByTheCriteriaAndReturnExpectedIds();

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($this->createCompanyUserCriteriaTransfer());

        // Assert
        $this->assertSame($expectedCompanyUserIds, $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testGetCompanyUserCollectionReturnsTheFirstCompanyUsersUpToTheLimit(): void
    {
        // Arrange
        $companyUserIds = $this->extractIds($this->haveCompanyUsers(3, $this->createApprovedCompanyUserSeed()));

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($this->createCompanyUserCriteriaTransfer(2));

        // Assert
        $this->assertSame(array_slice($companyUserIds, 0, 2), $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    /**
     * @dataProvider getLimitLowerThanOneDataProvider
     */
    public function testGetCompanyUserCollectionReturnsAllCompanyUsersWhenTheLimitIsLowerThanOne(int $limit): void
    {
        // Arrange
        $companyUserIds = $this->extractIds($this->haveCompanyUsers(3, $this->createApprovedCompanyUserSeed()));

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($this->createCompanyUserCriteriaTransfer($limit));

        // Assert
        $this->assertSame($companyUserIds, $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    /**
     * @return array<string, array<int>>
     */
    public function getLimitLowerThanOneDataProvider(): array
    {
        return [
            'limit zero' => [0],
            'negative limit' => [-1],
        ];
    }

    public function testGetCompanyUserCollectionPopulatesCompanyAndCompanyBusinessUnit(): void
    {
        // Arrange
        $companyUserSeed = $this->createApprovedCompanyUserSeed();
        $companyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnit([CompanyBusinessUnitTransfer::FK_COMPANY => $companyUserSeed[CompanyUserTransfer::FK_COMPANY]]);
        $this->tester->haveCompanyUser([CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $companyBusinessUnitTransfer->getIdCompanyBusinessUnit()] + $companyUserSeed);

        // Act
        $companyUserTransfer = $this->tester->getFacade()->getCompanyUserCollection($this->createCompanyUserCriteriaTransfer())->getCompanyUsers()->offsetGet(0);

        // Assert
        $this->assertSame($companyUserSeed[CompanyUserTransfer::FK_COMPANY], $companyUserTransfer->getCompanyOrFail()->getIdCompany());
        $this->assertNotEmpty($companyUserTransfer->getCompanyOrFail()->getName());
        $this->assertSame($companyBusinessUnitTransfer->getName(), $companyUserTransfer->getCompanyBusinessUnitOrFail()->getName());
        $this->assertSame($this->customer->getIdCustomer(), $companyUserTransfer->getCustomerOrFail()->getIdCustomer());
    }

    public function testGetCompanyUserCollectionReturnsCompanyUsersOfAnonymizedCustomer(): void
    {
        // Arrange
        $expectedCompanyUserIds = $this->extractIds($this->haveCompanyUsers(1, $this->createApprovedCompanyUserSeed()));
        $this->anonymizeCustomer($this->customer);

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($this->createCompanyUserCriteriaTransfer());

        // Assert
        $this->assertSame($expectedCompanyUserIds, $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testSetDefaultCompanyUserToCustomerSetsDefaultCompanyUserOfAnonymizedCustomer(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUser([CompanyUserTransfer::IS_DEFAULT => true] + $this->createApprovedCompanyUserSeed());
        $this->anonymizeCustomer($this->customer);

        // Act
        $customerTransfer = $this->tester->getFacade()->setDefaultCompanyUserToCustomer($this->customer);

        // Assert
        $this->assertSame($companyUserTransfer->getIdCompanyUser(), $customerTransfer->getCompanyUserTransferOrFail()->getIdCompanyUser());
    }

    public function testGetCompanyUserCollectionReturnsEmptyCollectionWhenNoCustomerIdIsGiven(): void
    {
        // Arrange
        $this->haveCompanyUsers(1, $this->createApprovedCompanyUserSeed());

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection(
            (new CompanyUserCriteriaTransfer())->setCompanyUserConditions(new CompanyUserConditionsTransfer()),
        );

        // Assert
        $this->assertCount(0, $companyUserCollectionTransfer->getCompanyUsers());
    }

    public function testGetCompanyUserCollectionReturnsCompanyUsersOfEveryGivenCustomer(): void
    {
        // Arrange
        $otherCustomerTransfer = $this->tester->haveCustomer();
        $expectedCompanyUserIds = $this->extractIds($this->haveCompanyUsers(1, $this->createApprovedCompanyUserSeed()));
        $expectedCompanyUserIds[] = $this->tester->haveCompanyUser([CompanyUserTransfer::CUSTOMER => $otherCustomerTransfer] + $this->createApprovedCompanyUserSeed())->getIdCompanyUserOrFail();

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection(
            (new CompanyUserCriteriaTransfer())->setCompanyUserConditions(
                (new CompanyUserConditionsTransfer())->setCustomerIds([$this->customer->getIdCustomerOrFail(), $otherCustomerTransfer->getIdCustomerOrFail()]),
            ),
        );

        // Assert
        $this->assertSame($expectedCompanyUserIds, $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testGetCompanyUserCollectionReturnsOnlyCompanyUsersWithTheGivenIds(): void
    {
        // Arrange
        $companyUserIds = $this->extractIds($this->haveCompanyUsers(3, $this->createApprovedCompanyUserSeed()));
        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer();
        $companyUserCriteriaTransfer->getCompanyUserConditionsOrFail()->setCompanyUserIds([$companyUserIds[0], $companyUserIds[2]]);

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($companyUserCriteriaTransfer);

        // Assert
        $this->assertSame([$companyUserIds[0], $companyUserIds[2]], $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testGetCompanyUserCollectionDoesNotReturnCompanyUserOfAnotherCustomerWhenItsIdIsGiven(): void
    {
        // Arrange
        $companyUserTransfer = $this->tester->haveCompanyUser([CompanyUserTransfer::CUSTOMER => $this->tester->haveCustomer()] + $this->createApprovedCompanyUserSeed());
        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer();
        $companyUserCriteriaTransfer->getCompanyUserConditionsOrFail()->addIdCompanyUser($companyUserTransfer->getIdCompanyUserOrFail());

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($companyUserCriteriaTransfer);

        // Assert
        $this->assertCount(0, $companyUserCollectionTransfer->getCompanyUsers());
    }

    /**
     * @dataProvider getSearchTermDataProvider
     *
     * @param array<string> $expectedKeys
     */
    public function testGetCompanyUserCollectionReturnsCompanyUsersWhoseCompanyOrBusinessUnitNameContainsTheSearchTerm(
        string $searchTerm,
        array $expectedKeys
    ): void {
        // Arrange
        $companyUserIdsByKey = $this->haveCompanyUsersWithNames();
        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer();
        $companyUserCriteriaTransfer->getCompanyUserConditionsOrFail()->setSearchTerm($searchTerm);

        // Act
        $companyUserCollectionTransfer = $this->tester->getFacade()->getCompanyUserCollection($companyUserCriteriaTransfer);

        // Assert
        $this->assertSame(array_values(array_intersect_key($companyUserIdsByKey, array_flip($expectedKeys))), $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getSearchTermDataProvider(): array
    {
        return [
            'company name in another letter case' => ['ACME-' . static::SEARCH_SUFFIX, ['acme']],
            'business unit name' => ['berlin-' . static::SEARCH_SUFFIX, ['berlin']],
            'part of both names' => [static::SEARCH_SUFFIX, ['acme', 'berlin', 'percent']],
            'percent sign is a literal character' => ['100%', ['percent']],
            'underscore is a literal character' => ['_' . static::SEARCH_SUFFIX, []],
            'blank search term is ignored' => ['  ', ['acme', 'berlin', 'percent']],
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function haveCompanyUsersWithNames(): array
    {
        $acmeCompanyUserSeed = $this->createApprovedCompanyUserSeed([CompanyTransfer::NAME => 'Acme-' . static::SEARCH_SUFFIX]);
        $otherCompanyUserSeed = $this->createApprovedCompanyUserSeed([CompanyTransfer::NAME => 'Other company']);
        $percentCompanyUserSeed = $this->createApprovedCompanyUserSeed([CompanyTransfer::NAME => '100% company ' . static::SEARCH_SUFFIX]);
        $berlinCompanyBusinessUnitTransfer = $this->tester->haveCompanyBusinessUnit([
            CompanyBusinessUnitTransfer::FK_COMPANY => $otherCompanyUserSeed[CompanyUserTransfer::FK_COMPANY],
            CompanyBusinessUnitTransfer::NAME => 'Berlin-' . static::SEARCH_SUFFIX,
        ]);

        return [
            'acme' => $this->tester->haveCompanyUser($acmeCompanyUserSeed)->getIdCompanyUserOrFail(),
            'berlin' => $this->tester->haveCompanyUser([CompanyUserTransfer::FK_COMPANY_BUSINESS_UNIT => $berlinCompanyBusinessUnitTransfer->getIdCompanyBusinessUnit()] + $otherCompanyUserSeed)->getIdCompanyUserOrFail(),
            'percent' => $this->tester->haveCompanyUser($percentCompanyUserSeed)->getIdCompanyUserOrFail(),
        ];
    }

    /**
     * @return array<int>
     */
    protected function haveCompanyUsersExcludedByTheCriteriaAndReturnExpectedIds(): array
    {
        $approvedCompanyUserSeed = $this->createApprovedCompanyUserSeed();
        $expectedCompanyUserIds = $this->extractIds($this->haveCompanyUsers(2, $approvedCompanyUserSeed));

        $this->tester->haveCompanyUser([CompanyUserTransfer::IS_ACTIVE => false] + $approvedCompanyUserSeed);
        $this->tester->haveCompanyUser([CompanyUserTransfer::CUSTOMER => $this->tester->haveCustomer()] + $approvedCompanyUserSeed);
        $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $this->inactiveCompany->getIdCompany(),
            CompanyUserTransfer::CUSTOMER => $this->customer,
        ]);
        $this->tester->haveCompanyUser([
            CompanyUserTransfer::FK_COMPANY => $this->tester->haveCompany([
                CompanyTransfer::IS_ACTIVE => true,
                CompanyTransfer::STATUS => SpyCompanyTableMap::COL_STATUS_PENDING,
            ])->getIdCompany(),
            CompanyUserTransfer::CUSTOMER => $this->customer,
        ]);

        return $expectedCompanyUserIds;
    }

    /**
     * @param array<string, mixed> $companySeed
     *
     * @return array<string, mixed>
     */
    protected function createApprovedCompanyUserSeed(array $companySeed = []): array
    {
        $companyTransfer = $this->tester->haveCompany([
            CompanyTransfer::IS_ACTIVE => true,
            CompanyTransfer::STATUS => SpyCompanyTableMap::COL_STATUS_APPROVED,
        ] + $companySeed);

        return [
            CompanyUserTransfer::FK_COMPANY => $companyTransfer->getIdCompany(),
            CompanyUserTransfer::CUSTOMER => $this->customer,
            CompanyUserTransfer::IS_ACTIVE => true,
        ];
    }

    protected function createCompanyUserCriteriaTransfer(?int $limit = null): CompanyUserCriteriaTransfer
    {
        return (new CompanyUserCriteriaTransfer())
            ->setCompanyUserConditions((new CompanyUserConditionsTransfer())->addIdCustomer($this->customer->getIdCustomerOrFail()))
            ->setLimit($limit);
    }

    /**
     * @return array<int>
     */
    protected function extractCompanyUserIds(CompanyUserCollectionTransfer $companyUserCollectionTransfer): array
    {
        return $this->extractIds($companyUserCollectionTransfer->getCompanyUsers()->getArrayCopy());
    }

    /**
     * @param array<\Generated\Shared\Transfer\CompanyUserTransfer> $companyUserTransfers
     *
     * @return array<int>
     */
    protected function extractIds(array $companyUserTransfers): array
    {
        return array_map(
            static fn (CompanyUserTransfer $companyUserTransfer): int => $companyUserTransfer->getIdCompanyUserOrFail(),
            $companyUserTransfers,
        );
    }

    protected function anonymizeCustomer(CustomerTransfer $customerTransfer): void
    {
        SpyCustomerQuery::create()
            ->filterByIdCustomer($customerTransfer->getIdCustomerOrFail())
            ->update(['AnonymizedAt' => date('Y-m-d H:i:s')]);
    }

    protected function getCompanyUserFacade(): CompanyUserFacadeInterface
    {
        return $this->tester->getLocator()->companyUser()->facade();
    }

    protected function haveCompanyUsers(int $amount, array $seed = []): array
    {
        $companyUsers = [];

        for ($i = 0; $i < $amount; $i++) {
            $companyUsers[] = $this->tester->haveCompanyUser($seed);
        }

        return $companyUsers;
    }
}
