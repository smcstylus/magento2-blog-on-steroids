<?php
/**
 * SMCstylus_Blog – Frontend block: the posts belonging to one record.
 *
 * A category, a tag, a topic and an author each show the same page: the posts
 * that belong to one record, named by the `id` in the request. The four blocks
 * carried four copies of that, identical but for the kind of record and the
 * name of the property they cached it in.
 *
 * Two faults came with the copies and are fixed here. The breadcrumb read the
 * record's name one line above the test for whether there was a record at all,
 * so the guard could never do its job. And the name was passed through
 * `preg_replace('/[^A-Za-z0-9\-]/', ' ', ...)`, which runs byte by byte: every
 * byte of a multi-byte letter became its own space, so "cărămidă aparentă"
 * reached the page as "c  r  mid   aparent  ". It is still translated, because
 * the stock root category is named in English and localised from there.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block;

use Magento\Framework\DataObject;
use SMCstylus\Blog\Model\ResourceModel\Post\Collection;

/**
 * Class AbstractTermListpost
 * @package SMCstylus\Blog\Block
 */
abstract class AbstractTermListpost extends Listpost
{
    /**
     * The record this page belongs to, once it has been looked up.
     *
     * @var DataObject|null
     */
    protected $blogObject;

    /**
     * Which kind of record this page lists the posts of.
     *
     * @return string
     */
    abstract protected function getBlogType();

    /**
     * The record named by the request, or null when there is none.
     *
     * @return DataObject|null
     */
    protected function getBlogObject()
    {
        if ($this->blogObject) {
            return $this->blogObject;
        }

        $id = $this->getRequest()->getParam('id');

        if ($id) {
            $record = $this->helperData->getObjectByParam($id, null, $this->getBlogType());

            if ($record && $record->getId()) {
                $this->blogObject = $record;
            }
        }

        return $this->blogObject;
    }

    /**
     * @return Collection|null
     */
    protected function getCollection()
    {
        $record = $this->getBlogObject();

        if (!$record) {
            return null;
        }

        return $this->helperData->getPostCollection($this->getBlogType(), $record->getId());
    }

    /**
     * @return void
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');

        if (!$breadcrumbs) {
            return;
        }

        // Read after the check, not before it.
        $record = $this->getBlogObject();

        if (!$record) {
            return;
        }

        $label = $this->getBreadcrumbLabel($record);

        $breadcrumbs->addCrumb($record->getUrlKey(), [
            'label' => $label,
            'title' => $label
        ]);
    }

    /**
     * What the breadcrumb says. Most pages name the record; an author page
     * says only what it is.
     *
     * @param DataObject $record
     *
     * @return \Magento\Framework\Phrase|string
     */
    protected function getBreadcrumbLabel($record)
    {
        return __($record->getName());
    }

    /**
     * @param bool $meta
     *
     * @return array|string
     */
    public function getBlogTitle($meta = false)
    {
        $blogTitle = parent::getBlogTitle($meta);
        $record = $this->getBlogObject();

        if (!$record) {
            return $blogTitle;
        }

        if (!$meta) {
            return ucfirst((string)$record->getName());
        }

        $blogTitle[] = $this->getRecordMetaTitle($record) ?: ucfirst((string)$record->getName());

        return $blogTitle;
    }

    /**
     * The meta title stored against the record for this store, where the kind
     * of record has one.
     *
     * @param DataObject $record
     *
     * @return string|null
     */
    protected function getRecordMetaTitle($record)
    {
        return $this->helperData->getMetaTitleByStoreId($record->getMetaTitle());
    }
}
