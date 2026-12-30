<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Controller;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException as IbexaNotFoundException;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;
use vardumper\IbexaFormBuilderBundle\Event\{FormBuilderEvents, PreValidationEvent};
use vardumper\IbexaFormBuilderBundle\Service\{ContentFormFactory, SubmissionHandler};

#[AsController]
final class FormController extends AbstractController
{
    public function __construct(
        private readonly ContentFormFactory $contentFormFactory,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ContentService $contentService,
        private readonly LocationService $locationService,
        private readonly SearchService $searchService,
        private readonly SubmissionHandler $submissionHandler,
    ) {
    }

    /**
     * Render a form content item identified by exactly one of:
     *   - identifier (string) route value; numeric = contentId or locationId, non-numeric = formName
     *   - contentId  (int)    direct content ID
     *   - locationId (int)    main location ID whose contentInfo.id is used
     *   - formName   (string) value of the form_builder_name field on the form content type
     *   - remoteContentId  (string) remoteId of the form content item
     *   - remoteLocationId (string) remoteId of a location of the form content item
     */
    #[Route(
        path: '/form/{identifier}',
        name: 'render_form',
        methods: ['GET', 'POST'],
    )]
    public function renderForm(
        Request $request,
        ?string $identifier = null,
        ?int $contentId = null,
        ?int $locationId = null,
        ?string $formName = null,
        ?string $remoteContentId = null,
        ?string $remoteLocationId = null,
    ): Response {
        $structure = null;

        if ($identifier !== null && $contentId === null && $locationId === null && $formName === null
            && $remoteContentId === null && $remoteLocationId === null) {
            if (\is_numeric($identifier)) {
                $numericIdentifier = (int) $identifier;

                try {
                    $structure = $this->contentFormFactory->getFormStructure($numericIdentifier);
                    $contentId = $numericIdentifier;
                } catch (Throwable) {
                    $location = $this->locationService->loadLocation($numericIdentifier);
                    $contentId = $location->contentId;
                }
            } else {
                $formName = $identifier;
            }
        }

        $provided = \array_filter(
            [
                'contentId' => $contentId,
                'locationId' => $locationId,
                'formName' => $formName,
                'remoteContentId' => $remoteContentId,
                'remoteLocationId' => $remoteLocationId,
            ],
            static fn (mixed $v): bool => $v !== null,
        );

        if (\count($provided) !== 1) {
            throw $this->createNotFoundException(
                \sprintf(
                    'Exactly one of contentId, locationId, formName, remoteContentId or remoteLocationId must be provided (%d given).',
                    \count($provided),
                ),
            );
        }

        if ($locationId !== null) {
            $location = $this->locationService->loadLocation($locationId);
            $contentId = $location->contentId;
        } elseif ($remoteContentId !== null) {
            try {
                $contentId = $this->contentService->loadContentByRemoteId($remoteContentId)->id;
            } catch (IbexaNotFoundException $e) {
                throw $this->createNotFoundException(\sprintf('Content with remoteId "%s" not found.', $remoteContentId), $e);
            }
        } elseif ($remoteLocationId !== null) {
            try {
                $contentId = $this->locationService->loadLocationByRemoteId($remoteLocationId)->contentId;
            } catch (IbexaNotFoundException $e) {
                throw $this->createNotFoundException(\sprintf('Location with remoteId "%s" not found.', $remoteLocationId), $e);
            }
        } elseif ($formName !== null) {
            $query = new Query();
            $query->filter = new Criterion\LogicalAnd([
                new Criterion\ContentTypeIdentifier('form_builder_form'),
                new Criterion\Field('form_builder_name', Criterion\Operator::EQ, $formName),
            ]);
            $query->limit = 1;

            $results = $this->searchService->findContent($query);

            if ($results->totalCount === 0) {
                throw $this->createNotFoundException(\sprintf('Form with name "%s" not found.', $formName));
            }

            $contentId = $results->searchHits[0]->valueObject->id;
        }

        if ($structure === null) {
            $structure = $this->contentFormFactory->getFormStructure($contentId);
        }

        if ($request->isMethod('GET')) {
            $cacheValidationResponse = new Response();
            /** Cache-validation for direct access / render_esi() — no-op for render() subrequests. */
            $cacheValidationResponse->setSharedMaxAge(3600);
            $cacheValidationResponse->headers->addCacheControlDirective('must-revalidate');
            $cacheValidationResponse->setLastModified($structure['modificationDate']);

            if ($cacheValidationResponse->isNotModified($request)) {
                return $cacheValidationResponse;
            }
        }

        $form = $this->contentFormFactory->createForm(
            $structure,
            $this->generateUrl('render_form', ['identifier' => $identifier ?? (string) $contentId]),
        );
        $form->handleRequest($request);

        if ($request->isMethod('POST') && $form->isSubmitted()) {
            $preValidation = new PreValidationEvent($form, $contentId);
            $this->eventDispatcher->dispatch($preValidation, FormBuilderEvents::PRE_VALIDATION);

            if (!$preValidation->isCancelled() && $form->isValid()) {
                $this->submissionHandler->handle($contentId, $request->request->all(), $request->getClientIp(), $request->getRequestUri());
                $this->addFlash('success', 'Your submission has been received. Thank you!');

                // 303 (not 302): Turbo Drive expects it after a form POST.
                return $this->redirectToRoute('render_form', ['identifier' => $identifier ?? (string) $contentId], Response::HTTP_SEE_OTHER);
            }
        }

        // render() (not renderView()) so an invalid submitted form gets a
        // 422 status code, which Turbo Drive needs to re-render with errors.
        $response = $this->render('@VardumperIbexaFormBuilderBundle/form/form.html.twig', [
            'form' => $form,
            'contentId' => $contentId,
        ]);

        if ($request->isMethod('GET')) {
            $response->setSharedMaxAge(3600);
            $response->headers->addCacheControlDirective('must-revalidate');
            $response->setLastModified($structure['modificationDate']);
        }

        return $response;
    }
}
