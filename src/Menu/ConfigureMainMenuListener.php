<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Menu;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\AdminUi\Menu\MainMenuBuilder;
use Ibexa\Contracts\AdminUi\Menu\MenuItemFactoryInterface;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use JMS\TranslationBundle\Model\Message;
use JMS\TranslationBundle\Translation\TranslationContainerInterface;

/**
 * Adds the "Forms" item to the Admin UI main menu, mirroring
 * Ibexa\Bundle\FormBuilder\Menu\ConfigureMainMenuListener.
 *
 * Only registered when Ibexa's own FormBuilderBundle is not present
 * (see IbexaFormBuilderExtension), so the item never appears twice.
 * The item is a location link to the Forms container; it is only
 * added when that location exists (create it with
 * vardumper:form-builder:create-forms-container).
 */
final class ConfigureMainMenuListener implements TranslationContainerInterface
{
    public const string ITEM_CONTENT__FORMS = 'main__content__form_builder';
    public const string ITEM_CONTENT__FORMS__SUBMISSIONS = 'main__content__form_builder__submissions';

    public function __construct(
        private readonly MenuItemFactoryInterface $menuItemFactory,
        private readonly ConfigResolverInterface $configResolver,
    ) {
    }

    public function onMenuConfigure(ConfigureMenuEvent $event): void
    {
        if (!$this->configResolver->hasParameter('form_builder.forms_location_id')) {
            return;
        }

        $contentMenu = $event->getMenu()->getChild(MainMenuBuilder::ITEM_CONTENT);
        if (isset($contentMenu->getChildren()[self::ITEM_CONTENT__FORMS])) {
            return;
        }

        $formLocationMenuItem = $this->menuItemFactory->createLocationMenuItem(
            self::ITEM_CONTENT__FORMS,
            $this->configResolver->getParameter('form_builder.forms_location_id'),
            [
                'attributes' => [
                    'data-tooltip-placement' => 'right',
                    'data-tooltip-extra-class' => 'ibexa-tooltip--navigation',
                ],
                'extras' => [
                    'icon' => 'form',
                    'orderNumber' => 45,
                ],
            ],
        );

        if ($formLocationMenuItem !== null) {
            $contentMenu->addChild($formLocationMenuItem);
        }

        // Submissions sit next to Forms, not under it: Ibexa renders
        // any menu item with children as a non-clickable expander, so
        // nesting would make the Forms link itself unusable.
        if (!isset($contentMenu->getChildren()[self::ITEM_CONTENT__FORMS__SUBMISSIONS])) {
            $contentMenu->addChild(
                $this->menuItemFactory->createItem(
                    self::ITEM_CONTENT__FORMS__SUBMISSIONS,
                    [
                        'label' => 'Submissions',
                        'route' => 'ibexa_form_builder.submissions_list',
                        'extras' => ['orderNumber' => 46],
                    ],
                ),
            );
        }
    }

    public static function getTranslationMessages(): array
    {
        return [
            (new Message(self::ITEM_CONTENT__FORMS, 'ibexa_menu'))->setDesc('Forms'),
            (new Message(self::ITEM_CONTENT__FORMS__SUBMISSIONS, 'ibexa_menu'))->setDesc('Submissions'),
        ];
    }
}
