<?php

declare(strict_types=1);

namespace vardumper\IbexaFormBuilderBundle\Controller\Admin;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Ibexa\Contracts\AdminUi\Controller\Controller;
use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use vardumper\IbexaFormBuilderBundle\Form\Type\FormSubmissionFilterType;
use vardumper\IbexaFormBuilderBundle\Repository\FormSubmissionRepository;

#[Route('/admin/form-submissions', name: 'ibexa_form_builder.')]
final class FormSubmissionsController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(
        private readonly FormSubmissionRepository $repository,
        private readonly EntityManagerInterface $entityManager,
        private readonly SearchService $searchService,
        private readonly ContentService $contentService,
    ) {
    }

    #[Route('', name: 'submissions_list', methods: ['GET'])]
    public function listAction(Request $request): Response
    {
        $filterForm = $this->createForm(FormSubmissionFilterType::class, null, [
            'action' => $this->generateUrl('ibexa_form_builder.submissions_list'),
            'form_choices' => $this->formChoices(),
        ]);
        $filterForm->handleRequest($request);

        $contentId = null;
        $dateFrom = null;
        $dateTo = null;
        /** Query params to carry into pagination links so paging keeps the filter. */
        $filterQuery = [];
        if ($filterForm->isSubmitted() && $filterForm->isValid()) {
            $contentId = $filterForm->get('contentId')->getData();
            $dateFrom = $filterForm->get('dateFrom')->getData();
            // DateType single_text yields a DateTime at midnight; the
            // "to" day is inclusive, so bound it to end-of-day.
            if (($dateToValue = $filterForm->get('dateTo')->getData()) instanceof \DateTimeInterface) {
                $dateTo = DateTimeImmutable::createFromInterface($dateToValue)->setTime(23, 59, 59);
            }
            $formName = $filterForm->getName();
            if ($contentId !== null) {
                $filterQuery[$formName]['contentId'] = $contentId;
            }
            if ($dateFrom instanceof \DateTimeInterface) {
                $filterQuery[$formName]['dateFrom'] = $dateFrom->format('Y-m-d');
            }
            if ($dateToValue instanceof \DateTimeInterface) {
                $filterQuery[$formName]['dateTo'] = $dateToValue->format('Y-m-d');
            }
        }

        $sort = (string) $request->query->get('sort', 'submittedAt');
        if (!\in_array($sort, ['form', 'submittedAt', 'ipAddress'], true)) {
            $sort = 'submittedAt';
        }
        $direction = \strtolower((string) $request->query->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $submissions = $this->repository->findFiltered($contentId, $dateFrom, $dateTo);
        $names = $this->formNamesFor($submissions);
        self::sortSubmissions($submissions, $sort, $direction, $names);

        $pagerfanta = new Pagerfanta(new ArrayAdapter($submissions));
        $pagerfanta->setMaxPerPage(self::PER_PAGE);
        $pagerfanta->setCurrentPage(\max(1, (int) $request->query->get('page', 1)));

        $sortQuery = ['sort' => $sort, 'direction' => $direction];

        return $this->render('@VardumperIbexaFormBuilderBundle/admin/form_submissions/list.html.twig', [
            'submissions' => $pagerfanta,
            'filterForm' => $filterForm->createView(),
            'formNames' => $names,
            'filterQuery' => $filterQuery,
            'sort' => $sort,
            'direction' => $direction,
            'sortQuery' => $sortQuery,
        ]);
    }

    /** @param list<\vardumper\IbexaFormBuilderBundle\Entity\FormSubmission> $submissions
     *  @return array<int, string> content ID => form name */
    private function formNamesFor(array $submissions): array
    {
        $names = [];
        foreach ($submissions as $submission) {
            $id = $submission->getContentId();
            if (!\array_key_exists($id, $names)) {
                try {
                    $names[$id] = $this->contentService->loadContent($id)->getName() ?? ('#' . $id);
                } catch (\Throwable) {
                    $names[$id] = '#' . $id;
                }
            }
        }

        return $names;
    }

    /** @param array<int, string> $names */
    private static function sortSubmissions(array &$submissions, string $sort, string $direction, array $names): void
    {
        $multiplier = $direction === 'asc' ? 1 : -1;
        \usort($submissions, static function ($a, $b) use ($sort, $multiplier, $names): int {
            $result = match ($sort) {
                'form' => \strcasecmp($names[$a->getContentId()] ?? '', $names[$b->getContentId()] ?? ''),
                'ipAddress' => \strcmp($a->getIpAddress() ?? '', $b->getIpAddress() ?? ''),
                default => $a->getSubmittedAt() <=> $b->getSubmittedAt(),
            };

            return $result !== 0 ? $result * $multiplier : $b->getId() <=> $a->getId();
        });
    }

    #[Route('/{id}', name: 'submission_view', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function viewAction(int $id): Response
    {
        $submission = $this->repository->find($id);
        if ($submission === null) {
            throw $this->createNotFoundException(sprintf('Form submission #%d not found.', $id));
        }

        $formName = '#' . $submission->getContentId();
        $formUrl = null;
        try {
            $form = $this->contentService->loadContent($submission->getContentId());
            $formName = $form->getName() ?? $formName;
            $mainLocation = $form->contentInfo->getMainLocation();
            if ($mainLocation !== null) {
                $formUrl = $this->generateUrl('ibexa.content.view', [
                    'contentId' => $form->id,
                    'locationId' => $mainLocation->id,
                ]);
            }
        } catch (\Throwable) {
            // Form content was deleted: fall back to the raw ID.
        }

        return $this->render('@VardumperIbexaFormBuilderBundle/admin/form_submissions/view.html.twig', [
            'submission' => $submission,
            'dataRows' => self::flattenData($submission->getData()),
            'formName' => $formName,
            'formUrl' => $formUrl,
        ]);
    }

    /** @return array<string, int> form name => content ID, sorted by name */
    private function formChoices(): array
    {
        $query = new Query();
        $query->filter = new Criterion\ContentTypeIdentifier('form_builder_form');
        $query->limit = 100;

        $choices = [];
        foreach ($this->searchService->findContent($query)->searchHits as $hit) {
            $content = $hit->valueObject;
            $choices[$content->getName() ?? ('#' . $content->id)] = $content->id;
        }
        \ksort($choices, SORT_FLAG_CASE);

        return $choices;
    }

    /**
     * Flatten nested submission data into one [label, value] row per
     * leaf field, e.g. form > Step_3:_Review_and_Submit > Order_Now.
     * Scalar lists (checkbox groups) stay on one row, joined by ", ".
     *
     * @param array<array-key, mixed> $data
     * @return list<array{label: string, value: string}>
     */
    private static function flattenData(array $data, array $path = []): array
    {
        $rows = [];
        foreach ($data as $key => $value) {
            $segment = \is_int($key) ? null : \ucwords(\str_replace(['_', '-'], ' ', (string) $key));
            $currentPath = $segment === null ? $path : [...$path, $segment];
            if (\is_array($value) && $value !== [] && !\array_is_list($value)) {
                $rows = [...$rows, ...self::flattenData($value, $currentPath)];
                continue;
            }
            $rows[] = [
                'label' => \implode(' › ', $currentPath),
                'value' => self::stringifyLeaf($value),
            ];
        }

        return $rows;
    }

    private static function stringifyLeaf(mixed $value): string
    {
        if (\is_array($value)) {
            return \implode(', ', \array_map(static fn (mixed $item): string => self::stringifyLeaf($item), $value));
        }
        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return $value === null || $value === '' ? '—' : (string) $value;
    }

    #[Route('/{id}/delete', name: 'submission_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteAction(Request $request, int $id): RedirectResponse
    {
        $submission = $this->repository->find($id);
        if ($submission === null) {
            throw $this->createNotFoundException(sprintf('Form submission #%d not found.', $id));
        }

        $this->entityManager->remove($submission);
        $this->entityManager->flush();

        $this->addFlash('success', \sprintf('Submission #%d has been deleted.', $id));

        return $this->redirectToRoute('ibexa_form_builder.submissions_list');
    }
}
