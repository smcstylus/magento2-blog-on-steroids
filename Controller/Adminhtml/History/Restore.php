<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Restore.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\History;

use Exception;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultInterface;
use SMCstylus\Blog\Controller\Adminhtml\History;
use SMCstylus\Blog\Helper\Data;
use SMCstylus\Blog\Model\PostHistory;

/**
 * Class Restore
 * @package SMCstylus\Blog\Controller\Adminhtml\Restore
 */
class Restore extends History
{
    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {
        // The revision says which post it belongs to. The post_id in the URL
        // was trusted instead, so a revision could be written over another
        // post; a missing revision was "restored" as an empty one.
        $history = $this->postHistoryFactory->create()->load((int)$this->getRequest()->getParam('id'));
        $post = $this->postFactory->create()->load((int)$history->getPostId());

        if (!$history->getId() || !$post->getId()) {
            $this->messageManager->addErrorMessage(__('Post History to restore was not found.'));

            return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/post/');
        }

        try {
            $post->addData($this->prepareData($history))->save();
            $this->messageManager->addSuccessMessage(__('The post is back to this revision.'));
        } catch (Exception $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->resultRedirectFactory->create()->setPath('smcstylus_blog/post/edit', ['id' => $post->getId()]);
    }

    /**
     * @param PostHistory $history
     *
     * @return array
     */
    protected function prepareData($history)
    {
        // A revision keeps its relations as comma lists and a json map in
        // single columns; the post wants them as arrays under the names the
        // post form submits. The column forms are dropped so they cannot be
        // written back over the post's own.
        $split = static fn($ids): array => $ids ? explode(',', (string)$ids) : [];

        $history->setUpdatedAt($this->date->date())
            ->setData('categories_ids', $split($history->getCategoryIds()))
            ->setData('tags_ids', $split($history->getTagIds()))
            ->setData('topics_ids', $split($history->getTopicIds()))
            ->setData('products_data', $history->getProductIds() ? (array)Data::jsonDecode($history->getProductIds()) : []);

        return array_diff_key($history->getData(), array_flip([
            'post_id', 'history_id', 'category_ids', 'tag_ids', 'topic_ids', 'product_ids',
        ]));
    }
}
