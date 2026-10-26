<?php
/**
 * SMCstylus_Blog – the two things every importer has to do.
 *
 * Six controllers read a file and write records: posts from CSV, posts from
 * JSON, all posts in either format, tags, topics and categories. They each
 * ended up with their own copy of the same two pieces of code, so they live
 * here once instead.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Model\Import;

use Magento\Framework\Model\AbstractModel;

class Rows
{
    /**
     * Columns whose value is text: an empty one means an empty string, and
     * that is a different thing from having no value at all.
     */
    private const TEXT_TYPES = ['char', 'varchar', 'text', 'tinytext', 'mediumtext', 'longtext', 'blob'];

    /** @var array<string, array<string, bool>> */
    private array $nullableByTable = [];

    /**
     * An export writes a column holding NULL as an empty cell, because a CSV
     * has no way to say "nothing". Read straight back, that empty cell is
     * stored as 0 on a numeric column and as a zero date on a date one, so
     * exporting and re-importing a post silently changed `views`, `modifier_id`,
     * `trashed_prev_status` and `translation_group_id` on every record it
     * touched. An empty cell on a column that admits NULL means NULL.
     *
     * Keys the table has no column for are passed through untouched: the
     * resource models read `category_ids`, `tag_ids` and the rest off the
     * model, and dropping them here would quietly drop the relations.
     */
    public function toModelData(AbstractModel $model, array $data): array
    {
        $nullable = $this->nullableColumns($model);

        foreach ($data as $field => $value) {
            if ($value === '' && ($nullable[$field] ?? false)) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * What to add to the success message so an import that left rows out says
     * so. An import that looks like it worked and quietly dropped records is
     * the failure this exists to prevent.
     *
     * @param array<string, int> $skipped reason => how many
     * @param string[] $failed one line per record that threw
     */
    public function describe(array $skipped, array $failed = []): string
    {
        if (!$skipped && !$failed) {
            return '';
        }

        $parts = [];

        foreach ($skipped as $reason => $count) {
            $parts[] = $count . ' ' . $reason;
        }

        $said = $parts ? ' ' . (string)__('Rows left out: %1.', implode(', ', $parts)) : '';

        if ($failed) {
            $said .= ' ' . (string)__('Failed: %1. First: %2', count($failed), $failed[0]);
        }

        return $said;
    }

    /**
     * @return array<string, bool>
     */
    private function nullableColumns(AbstractModel $model): array
    {
        $resource = $model->getResource();
        $table = $resource->getMainTable();

        if (isset($this->nullableByTable[$table])) {
            return $this->nullableByTable[$table];
        }

        $nullable = [];

        foreach ($resource->getConnection()->describeTable($table) as $name => $column) {
            $type = strtolower((string)$column['DATA_TYPE']);
            $nullable[$name] = !empty($column['NULLABLE']) && !in_array($type, self::TEXT_TYPES, true);
        }

        return $this->nullableByTable[$table] = $nullable;
    }
}
