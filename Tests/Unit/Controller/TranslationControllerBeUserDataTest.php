<?php

namespace Netresearch\NrTextdb\Tests\Unit\Controller;

use Netresearch\NrTextdb\Controller\TranslationController;
use Netresearch\NrTextdb\Domain\Repository\ComponentRepository;
use Netresearch\NrTextdb\Domain\Repository\EnvironmentRepository;
use Netresearch\NrTextdb\Domain\Repository\TranslationRepository;
use Netresearch\NrTextdb\Domain\Repository\TypeRepository;
use Netresearch\NrTextdb\Service\TranslationService;
use TYPO3\CMS\Backend\View\BackendTemplateView;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Extbase\Mvc\Request;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * The filter settings of the list module are stored in the module data of the
 * backend user. A backend user can write that value through the usersettings
 * endpoint of the core, so the controller must not instantiate classes from it.
 *
 * @author Rico Sonntag <rico.sonntag@netresearch.de>
 */
class TranslationControllerBeUserDataTest extends UnitTestCase
{
    /**
     * @var BackendUserAuthentication|\PHPUnit\Framework\MockObject\MockObject
     */
    private $backendUser;

    /**
     * @var TranslationRepository|\PHPUnit\Framework\MockObject\MockObject
     */
    private $translationRepository;

    protected function setUp(): void
    {
        parent::setUp();

        BeUserDataProbe::$wokenUp = false;

        $this->backendUser = $this->getMockBuilder(BackendUserAuthentication::class)
            ->setMethods(['getModuleData', 'pushModuleData'])
            ->disableOriginalConstructor()
            ->getMock();

        $GLOBALS['BE_USER'] = $this->backendUser;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['BE_USER']);

        parent::tearDown();
    }

    /**
     * @test
     */
    public function listActionDoesNotInstantiateObjectsFromStoredModuleData(): void
    {
        $this->backendUser
            ->method('getModuleData')
            ->willReturn(serialize(new BeUserDataProbe()));

        $this->backendUser
            ->expects(self::once())
            ->method('pushModuleData');

        $this->buildController()->listAction();

        self::assertFalse(
            BeUserDataProbe::$wokenUp,
            'A class named in the stored module data was instantiated.'
        );
    }

    /**
     * @test
     */
    public function listActionIgnoresStoredModuleDataThatIsNotAnArray(): void
    {
        $this->backendUser
            ->method('getModuleData')
            ->willReturn(serialize('not an array'));

        $controller = $this->buildController();

        $this->translationRepository
            ->expects(self::once())
            ->method('getAllRecordsByIdentifier')
            ->with(null, null, null, null);

        $controller->listAction();
    }

    /**
     * @test
     */
    public function listActionUsesStoredFilterValues(): void
    {
        $this->backendUser
            ->method('getModuleData')
            ->willReturn(serialize([
                'component'   => 3,
                'type'        => 4,
                'placeholder' => 'greeting',
                'value'       => 'Hello',
            ]));

        $controller = $this->buildController();

        $this->translationRepository
            ->expects(self::once())
            ->method('getAllRecordsByIdentifier')
            ->with(3, 4, 'greeting', 'Hello');

        $controller->listAction();
    }

    /**
     * @test
     */
    public function listActionReadsFilterKeysThatAreNotStoredWithoutNotice(): void
    {
        $this->backendUser
            ->method('getModuleData')
            ->willReturn(serialize([]));

        $controller = $this->buildController();

        $this->translationRepository
            ->expects(self::once())
            ->method('getAllRecordsByIdentifier')
            ->with(null, null, null, null);

        $notices = [];
        set_error_handler(
            static function (int $severity, string $message) use (&$notices): bool {
                $notices[] = $message;

                return true;
            },
            E_NOTICE | E_WARNING
        );

        try {
            $controller->listAction();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $notices);
    }

    /**
     * Builds the controller with its constructor dependencies as mocks and
     * sets the request and the view that the Extbase dispatcher provides.
     *
     * @return TranslationController|\PHPUnit\Framework\MockObject\MockObject
     */
    private function buildController()
    {
        $this->translationRepository = $this->getMockBuilder(TranslationRepository::class)
            ->setMethods(['setCreateIfMissing', 'getAllRecordsByIdentifier'])
            ->disableOriginalConstructor()
            ->getMock();

        $queryResult = $this->getMockBuilder(QueryResultInterface::class)->getMock();
        $queryResult->method('toArray')->willReturn([]);

        $componentRepository = $this->getMockBuilder(ComponentRepository::class)
            ->setMethods(['setCreateIfMissing', 'findByUid', 'findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $componentRepository->method('findAll')->willReturn($queryResult);

        $typeRepository = $this->getMockBuilder(TypeRepository::class)
            ->setMethods(['setCreateIfMissing', 'findByUid', 'findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $typeRepository->method('findAll')->willReturn($queryResult);

        $environmentRepository = $this->getMockBuilder(EnvironmentRepository::class)
            ->setMethods(['setCreateIfMissing'])
            ->disableOriginalConstructor()
            ->getMock();

        $controller = $this->getAccessibleMock(
            TranslationController::class,
            ['getConfiguredPageId'],
            [
                $environmentRepository,
                $this->translationRepository,
                $this->getMockBuilder(TranslationService::class)->disableOriginalConstructor()->getMock(),
                $this->getMockBuilder(PersistenceManager::class)->disableOriginalConstructor()->getMock(),
                $componentRepository,
                $typeRepository,
                $this->getMockBuilder(LanguageService::class)->disableOriginalConstructor()->getMock(),
            ]
        );

        $request = $this->getMockBuilder(Request::class)
            ->setMethods(['hasArgument'])
            ->disableOriginalConstructor()
            ->getMock();
        $request->method('hasArgument')->willReturn(false);

        $controller->_set('request', $request);
        $controller->_set('view', $this->getMockBuilder(BackendTemplateView::class)->disableOriginalConstructor()->getMock());

        return $controller;
    }
}

/**
 * Records that PHP instantiated it from a serialized payload.
 */
class BeUserDataProbe
{
    /**
     * @var bool
     */
    public static $wokenUp = false;

    public function __wakeup(): void
    {
        self::$wokenUp = true;
    }
}
