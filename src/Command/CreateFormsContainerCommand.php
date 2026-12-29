<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Command;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Creates a "Forms" container under the content tree root, mirroring
 * Ibexa\Bundle\FormBuilder\Command\CreateFormsContainerCommand.
 *
 * Needed on installations without Ibexa's own FormBuilderBundle, where
 * nothing creates the Forms container the main-menu "Forms" item links
 * to. Run once, then point form_builder.forms_location_id at the
 * created location ID if it differs from the bundle default (55).
 */
#[AsCommand(
    name: 'vardumper:form-builder:create-forms-container',
    description: 'Creates a "Forms" container under the content tree root.',
)]
final class CreateFormsContainerCommand extends Command
{
    private const string DEFAULT_REPOSITORY_USER = 'admin';
    private const string DEFAULT_CONTENT_TYPE = 'folder';
    private const array DEFAULT_FIELD = ['name'];
    private const array DEFAULT_VALUE = ['Forms'];
    private const string SUCCESS_MESSAGE = <<<'EOD'
<info>Location with ID %d has been created.</info>

If %d differs from the configured form_builder.forms_location_id
(bundle default: 55), update it in your configuration, for example:

    ibexa:
        system:
            admin_group:
                form_builder:
                    forms_location_id: %d

EOD;

    public function __construct(
        private readonly ConfigResolverInterface $configResolver,
        private readonly ContentService $contentService,
        private readonly ContentTypeService $contentTypeService,
        private readonly LocationService $locationService,
        private readonly PermissionResolver $permissionResolver,
        private readonly UserService $userService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'user',
            'u',
            InputOption::VALUE_OPTIONAL,
            'Ibexa username',
            self::DEFAULT_REPOSITORY_USER,
        );
        $this->addOption(
            'content-type',
            null,
            InputOption::VALUE_OPTIONAL,
            'Content type of the container',
            self::DEFAULT_CONTENT_TYPE,
        );
        $this->addOption(
            'language-code',
            null,
            InputOption::VALUE_OPTIONAL,
            'Language code. If not provided, the first language from the current SiteAccess will be used',
        );
        $this->addOption(
            'parent-location',
            null,
            InputOption::VALUE_OPTIONAL,
            'Location ID where the container will be created. If not provided, the parent of the Content Tree root for the current SiteAccess will be used',
        );
        $this->addOption(
            'field',
            'f',
            InputOption::VALUE_IS_ARRAY | InputOption::VALUE_OPTIONAL,
            'Content Field identifier',
            self::DEFAULT_FIELD,
        );
        $this->addOption(
            'value',
            'Content Field value',
            InputOption::VALUE_IS_ARRAY | InputOption::VALUE_OPTIONAL,
            '',
            self::DEFAULT_VALUE,
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $login = $input->getOption('user');
        $this->permissionResolver->setCurrentUserReference(
            $this->userService->loadUserByLogin($login),
        );

        $contentType = $this->contentTypeService->loadContentTypeByIdentifier(
            $input->getOption('content-type'),
        );

        $languageCode = $input->getOption('language-code');
        if ($languageCode === null) {
            $languagesCodes = $this->configResolver->getParameter('languages');
            if (empty($languagesCodes)) {
                throw new RuntimeException('Unable to resolve language code based on the current scope. Specify a language code manually using the --language-code option.');
            }

            $languageCode = reset($languagesCodes);
        }

        $contentCreateStruct = $this->contentService->newContentCreateStruct($contentType, $languageCode);

        $fields = $input->getOption('field');
        $values = $input->getOption('value');
        if (\count($fields) !== \count($values)) {
            throw new InvalidArgumentException('Number of passed field/value options must be equal.');
        }

        foreach (\array_combine($fields, $values) ?: [] as $field => $value) {
            $contentCreateStruct->setField($field, $value);
        }

        $parentLocationId = $input->getOption('parent-location');
        if ($parentLocationId === null) {
            $contentTreeRoot = $this->locationService->loadLocation(
                $this->configResolver->getParameter('content.tree_root.location_id'),
            );

            $parentLocationId = $contentTreeRoot->parentLocationId;
        }

        $locationCreateStruct = $this->locationService->newLocationCreateStruct((int) $parentLocationId);

        $content = $this->contentService->publishVersion(
            $this->contentService->createContent($contentCreateStruct, [
                $locationCreateStruct,
            ])->versionInfo,
        );

        $locationId = $content->contentInfo->mainLocationId;

        $output->writeln(\sprintf(self::SUCCESS_MESSAGE, $locationId, $locationId, $locationId));

        return Command::SUCCESS;
    }
}
