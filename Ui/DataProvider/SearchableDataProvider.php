<?php
/**
 * SMCstylus_Blog – Listing data provider with keyword search.
 *
 * The admin listings already filter column by column. This adds the
 * search box above them: one term, matched against the handful of
 * fields that identify a record.
 *
 * Two things make this less trivial than it looks:
 *
 *  • Magento's own keyword filter needs a MySQL FULLTEXT index, which
 *    the blog tables do not carry, and it matches nothing at all when
 *    there is none. This matches with LIKE instead, so a partial word
 *    finds a record the way the old grid search did.
 *
 *  • Conditions are combined with OR inside one filter group and with
 *    AND between groups, while the criteria builder puts every filter
 *    in a group of its own. The keyword conditions are therefore
 *    assembled into a single group by hand, or searching for a word
 *    would demand that every field contain it at once.
 *
 * The fields searched per listing are configured in etc/di.xml.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Ui\DataProvider;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;
use Magento\Framework\View\Element\UiComponent\DataProvider\Reporting;

class SearchableDataProvider extends DataProvider
{
    /** The field name the search box sends. */
    private const KEYWORD_FIELD = 'fulltext';

    /**
     * Columns the keyword is matched against, from di.xml.
     *
     * @var string[]
     */
    private array $searchFields;

    /** @var FilterGroupBuilder */
    private FilterGroupBuilder $filterGroupBuilder;

    /** Term typed in the search box, null when the box is empty. */
    private ?string $keyword = null;

    /** Guards against adding the keyword group twice. */
    private bool $keywordApplied = false;

    /**
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param Reporting $reporting
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param RequestInterface $request
     * @param FilterBuilder $filterBuilder
     * @param FilterGroupBuilder $filterGroupBuilder
     * @param array $meta
     * @param array $data
     * @param string[] $searchFields
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        Reporting $reporting,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        RequestInterface $request,
        FilterBuilder $filterBuilder,
        FilterGroupBuilder $filterGroupBuilder,
        array $meta = [],
        array $data = [],
        array $searchFields = []
    ) {
        parent::__construct(
            $name,
            $primaryFieldName,
            $requestFieldName,
            $reporting,
            $searchCriteriaBuilder,
            $request,
            $filterBuilder,
            $meta,
            $data
        );

        $this->filterGroupBuilder = $filterGroupBuilder;
        $this->searchFields = $searchFields;
    }

    /**
     * Hold the keyword back; every other filter goes through untouched.
     *
     * @param Filter $filter
     * @return void
     */
    public function addFilter(Filter $filter)
    {
        if ($filter->getField() !== self::KEYWORD_FIELD || !$this->searchFields) {
            parent::addFilter($filter);

            return;
        }

        $keyword = trim((string)$filter->getValue());
        $this->keyword = $keyword === '' ? null : $keyword;
    }

    /**
     * Append the keyword as one group of OR conditions.
     *
     * @return \Magento\Framework\Api\Search\SearchCriteria
     */
    public function getSearchCriteria()
    {
        $criteria = parent::getSearchCriteria();

        if ($this->keyword === null || $this->keywordApplied) {
            return $criteria;
        }

        $value = '%' . $this->escapeWildcards($this->keyword) . '%';
        foreach ($this->searchFields as $field) {
            $this->filterGroupBuilder->addFilter(
                $this->filterBuilder->setField($field)->setValue($value)->setConditionType('like')->create()
            );
        }

        $groups = $criteria->getFilterGroups();
        $groups[] = $this->filterGroupBuilder->create();
        $criteria->setFilterGroups($groups);
        $this->keywordApplied = true;

        return $criteria;
    }

    /**
     * A per cent or an underscore typed in the search box is a character the
     * user is looking for, not a LIKE wildcard.
     *
     * @param string $keyword
     * @return string
     */
    private function escapeWildcards(string $keyword): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
    }
}
