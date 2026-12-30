<?php

declare(strict_types=1);

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\AdminUi\Menu\MainMenuBuilder;
use Ibexa\Contracts\AdminUi\Menu\MenuItemFactoryInterface;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Knp\Menu\MenuFactory;
use Knp\Menu\MenuItem;
use vardumper\IbexaFormBuilderBundle\Menu\ConfigureMainMenuListener;

function makeMenuEvent(): array
{
    $root = new MenuItem('root', new MenuFactory());
    $contentMenu = $root->addChild(MainMenuBuilder::ITEM_CONTENT);

    return [new ConfigureMenuEvent(new MenuFactory(), $root), $contentMenu];
}

it('adds the Forms item under Content when the location is configured', function (): void {
    $factory = testMock(MenuItemFactoryInterface::class);
    $item = new MenuItem(ConfigureMainMenuListener::ITEM_CONTENT__FORMS, new MenuFactory());
    $factory->expects(new \PHPUnit\Framework\MockObject\Rule\InvokedCount(1))
        ->method('createLocationMenuItem')
        ->with(
            ConfigureMainMenuListener::ITEM_CONTENT__FORMS,
            55,
            new \PHPUnit\Framework\Constraint\IsType(\PHPUnit\Framework\NativeType::Array),
        )
        ->willReturn($item);

    $resolver = testMock(ConfigResolverInterface::class);
    $resolver->method('hasParameter')->with('form_builder.forms_location_id')->willReturn(true);
    $resolver->method('getParameter')->with('form_builder.forms_location_id')->willReturn(55);

    [$event, $contentMenu] = makeMenuEvent();
    (new ConfigureMainMenuListener($factory, $resolver))->onMenuConfigure($event);

    expect(isset($contentMenu->getChildren()[ConfigureMainMenuListener::ITEM_CONTENT__FORMS]))->toBeTrue();
});

it('does not add the Forms item when the location parameter is missing', function (): void {
    $factory = testMock(MenuItemFactoryInterface::class);
    $factory->expects(new \PHPUnit\Framework\MockObject\Rule\InvokedCount(0))
        ->method('createLocationMenuItem');

    $resolver = testMock(ConfigResolverInterface::class);
    $resolver->method('hasParameter')->with('form_builder.forms_location_id')->willReturn(false);

    [$event, $contentMenu] = makeMenuEvent();
    (new ConfigureMainMenuListener($factory, $resolver))->onMenuConfigure($event);

    expect(isset($contentMenu->getChildren()[ConfigureMainMenuListener::ITEM_CONTENT__FORMS]))->toBeFalse();
});

it('does not add a duplicate when the Forms item already exists', function (): void {
    $factory = testMock(MenuItemFactoryInterface::class);
    $factory->expects(new \PHPUnit\Framework\MockObject\Rule\InvokedCount(0))
        ->method('createLocationMenuItem');

    $resolver = testMock(ConfigResolverInterface::class);
    $resolver->method('hasParameter')->with('form_builder.forms_location_id')->willReturn(true);

    [$event, $contentMenu] = makeMenuEvent();
    $contentMenu->addChild(ConfigureMainMenuListener::ITEM_CONTENT__FORMS);
    (new ConfigureMainMenuListener($factory, $resolver))->onMenuConfigure($event);

    expect($contentMenu->getChildren())->toHaveCount(1);
});

it('does not add the item when the factory cannot load the location', function (): void {
    $factory = testMock(MenuItemFactoryInterface::class);
    $factory->method('createLocationMenuItem')->willReturn(null);

    $resolver = testMock(ConfigResolverInterface::class);
    $resolver->method('hasParameter')->with('form_builder.forms_location_id')->willReturn(true);
    $resolver->method('getParameter')->with('form_builder.forms_location_id')->willReturn(999);

    [$event, $contentMenu] = makeMenuEvent();
    (new ConfigureMainMenuListener($factory, $resolver))->onMenuConfigure($event);

    expect(isset($contentMenu->getChildren()[ConfigureMainMenuListener::ITEM_CONTENT__FORMS]))->toBeFalse();
});

it('adds Submissions as a sibling of Forms, not as a child', function (): void {
    $factory = testMock(MenuItemFactoryInterface::class);
    $formsItem = new MenuItem(ConfigureMainMenuListener::ITEM_CONTENT__FORMS, new MenuFactory());
    $submissionsItem = new MenuItem(ConfigureMainMenuListener::ITEM_CONTENT__FORMS__SUBMISSIONS, new MenuFactory());
    $factory->method('createLocationMenuItem')->willReturn($formsItem);
    $factory->method('createItem')
        ->with(
            ConfigureMainMenuListener::ITEM_CONTENT__FORMS__SUBMISSIONS,
            ['label' => 'Submissions', 'route' => 'ibexa_form_builder.submissions_list', 'extras' => ['orderNumber' => 46]],
        )
        ->willReturn($submissionsItem);

    $resolver = testMock(ConfigResolverInterface::class);
    $resolver->method('hasParameter')->willReturn(true);
    $resolver->method('getParameter')->willReturn(55);

    [$event, $contentMenu] = makeMenuEvent();
    (new ConfigureMainMenuListener($factory, $resolver))->onMenuConfigure($event);

    expect(isset($contentMenu->getChildren()[ConfigureMainMenuListener::ITEM_CONTENT__FORMS__SUBMISSIONS]))->toBeTrue()
        ->and($formsItem->getChildren())->toBeEmpty();
});
