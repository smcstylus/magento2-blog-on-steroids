<?php
/**
 * SMCstylus_Blog – Controller: Adminhtml controller for managing Import.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Controller\Adminhtml\Import;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Messages;
use SMCstylus\Blog\Helper\Data as BlogHelper;
use SMCstylus\Blog\Model\Import\AheadWorksM1;
use SMCstylus\Blog\Model\Import\MageFanM2;
use SMCstylus\Blog\Model\Import\MageplazaBlog;
use SMCstylus\Blog\Model\Import\WordPress;

/**
 * Class Import
 * @package SMCstylus\Blog\Controller\Adminhtml\Import
 */
class Import extends Action
{
    /**
     * Without it, any admin user could reach this, blog rights or not.
     */
    const ADMIN_RESOURCE = 'SMCstylus_Blog::import';

    /**
     * @var WordPress
     */
    protected $_wordpressModel;

    /**
     * @var AheadWorksM1
     */
    protected $_aheadWorksM1Model;

    /**
     * @var MageFanM2
     */
    protected $_mageFanM2Model;

    /**
     * @var MageplazaBlog
     */
    protected $_mageplazaBlogModel;

    /**
     * @var BlogHelper
     */
    public $blogHelper;

    /**
     * @var Registry
     */
    public $registry;

    /**
     * Import constructor.
     *
     * @param Context $context
     * @param WordPress $wordPress
     * @param AheadWorksM1 $aheadWorksM1
     * @param MageFanM2 $mageFanM2
     * @param MageplazaBlog $mageplazaBlog
     * @param BlogHelper $blogHelper
     * @param Registry $registry
     */
    public function __construct(
        Action\Context $context,
        WordPress $wordPress,
        AheadWorksM1 $aheadWorksM1,
        MageFanM2 $mageFanM2,
        MageplazaBlog $mageplazaBlog,
        BlogHelper $blogHelper,
        Registry $registry
    ) {
        $this->blogHelper           = $blogHelper;
        $this->_wordpressModel      = $wordPress;
        $this->_aheadWorksM1Model   = $aheadWorksM1;
        $this->_mageFanM2Model      = $mageFanM2;
        $this->_mageplazaBlogModel  = $mageplazaBlog;
        $this->registry             = $registry;

        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|ResultInterface|mixed
     */
    public function execute()
    {
        // Read once and cleared: it holds the other blog's database password,
        // which had no reason to stay in the admin session after the import.
        $data = $this->_getSession()->getData('smcstylus_blog_import_data', true);

        if (!is_array($data) || empty($data['type'])) {
            return $this->getResponse()->representJson(BlogHelper::jsonEncode([
                'statistic' => (string)__('Check the connection first, then import.'),
                'status' => 'false',
            ]));
        }

        switch ($data['type']) {
            case 'wordpress':
                $response = $this->processImport($this->_wordpressModel, $data);
                break;
            case 'aheadworksm1':
                $response = $this->processImport($this->_aheadWorksM1Model, $data);
                break;
            case 'magefan':
                $response = $this->processImport($this->_mageFanM2Model, $data);
                break;
            case 'mageplaza_better_blog':
                $response = $this->processMageplazaImport($this->_mageplazaBlogModel, $data);
                break;
            default:
                $response = $this->processImport($this->_wordpressModel, $data);
        }

        return $response;
    }

    /**
     * @param array $statisticData
     * @param Object $messagesBlock
     * @param array $data
     *
     * @return mixed
     */
    protected function getStatistic($statisticData, $messagesBlock, $data)
    {
        $counts = [$statisticData['success_count'], $statisticData['type'], $statisticData['error_count']];

        // The three outcomes differ only in what was done. Each phrase stays a
        // literal so the translation collector still finds it.
        $message = match ($data['behaviour'] ?? '') {
            'replace' => __('You have replaced and updated %1 %2 successful. Skipped %3 %2.', ...$counts),
            'delete' => __('You have deleted %1 %2 successful. Skipped %3 %2.', ...$counts),
            default => __('You have imported %1 %2 successful. Skipped %3 %2.', ...$counts),
        };

        return $messagesBlock->{'addsuccess'}($message)->toHtml();
    }

    /**
     * Process import for Mageplaza Better Blog (same DB – no external connection needed).
     *
     * @param MageplazaBlog $object
     * @param array         $data
     * @return mixed
     */
    protected function processMageplazaImport(MageplazaBlog $object, array $data)
    {
        $statisticHtml = '';
        $messagesBlock = $this->_view->getLayout()->createBlock(\Magento\Framework\View\Element\Messages::class);

        if ($object->run($data, null)) {
            $postStatistic = $this->registry->registry('smcstylus_import_post_statistic');
            if ($postStatistic && $postStatistic['has_data']) {
                $statisticHtml .= $this->getStatistic($postStatistic, $messagesBlock, $data);
            }

            $tagStatistic = $this->registry->registry('smcstylus_import_tag_statistic');
            if ($tagStatistic && $tagStatistic['has_data']) {
                $statisticHtml .= $this->getStatistic($tagStatistic, $messagesBlock, $data);
            }

            $categoryStatistic = $this->registry->registry('smcstylus_import_category_statistic');
            if ($categoryStatistic && $categoryStatistic['has_data']) {
                $statisticHtml .= $this->getStatistic($categoryStatistic, $messagesBlock, $data);
            }

            $authorStatistic = $this->registry->registry('smcstylus_import_user_statistic');
            if ($authorStatistic && $authorStatistic['has_data']) {
                $statisticHtml .= $this->getStatistic($authorStatistic, $messagesBlock, $data);
            }

            $commentStatistic = $this->registry->registry('smcstylus_import_comment_statistic');
            if ($commentStatistic && $commentStatistic['has_data']) {
                $statisticHtml .= $this->getStatistic($commentStatistic, $messagesBlock, $data);
            }


            // What the other blog's records were carrying. A notice, not a
            // refusal: an import from a system nobody here administers is the
            // one place a payload can arrive looking ordinary, and the person
            // who chose to run it is the one who can tell.
            $statisticHtml .= $this->describeFlaggedContent($object, $messagesBlock);
            if ($statisticHtml === '') {
                $statisticHtml = $messagesBlock
                    ->{'addsuccess'}(__('Import completed. No new records to add.'))
                    ->toHtml();
            }
        } else {
            $statisticHtml = $messagesBlock
                ->{'adderror'}(__('Mageplaza Better Blog tables not found. Please run Autodetect first.'))
                ->toHtml();
        }

        $result = ['statistic' => $statisticHtml, 'status' => 'ok'];
        return $this->getResponse()->representJson(BlogHelper::jsonEncode($result));
    }

    /**
     * Renders what `AbstractImport` noticed in the records it stored.
     */
    private function describeFlaggedContent($object, $messagesBlock): string
    {
        if (!method_exists($object, 'getFlaggedContent')) {
            return '';
        }

        $flagged = $object->getFlaggedContent();

        if ($flagged === []) {
            return '';
        }

        $said = [];

        foreach (array_slice($flagged, 0, 5, true) as $label => $found) {
            $said[] = sprintf('%s (%s)', $label, implode(', ', array_slice($found, 0, 3)));
        }

        $more = count($flagged) - count($said);

        return $messagesBlock
            ->{'addnotice'}(__(
                'Imported as given. %1 record(s) carry code worth a look before these pages go live: %2%3',
                count($flagged),
                implode('; ', $said),
                $more > 0 ? (string)__(' and %1 more.', $more) : '.'
            ))
            ->toHtml();
    }

    /**
     * @param Object $object
     * @param array $data
     *
     * @return mixed
     */
    protected function processImport($object, $data)
    {
        // phpcs:disable Magento2.Functions.DiscouragedFunction
        $statisticHtml = '';
        $connection    = mysqli_connect($data['host'], $data['user_name'], $data['password'], $data['database']);
        $messagesBlock = $this->_view->getLayout()->createBlock(Messages::class);
        if ($object->run($data, $connection)) {
            $postStatistic = $this->registry->registry('smcstylus_import_post_statistic');
            if ($postStatistic && $postStatistic['has_data']) {
                $statisticHtml = $this->getStatistic($postStatistic, $messagesBlock, $data);
            }

            $tagStatistic = $this->registry->registry('smcstylus_import_tag_statistic');
            if ($tagStatistic && $tagStatistic['has_data']) {
                $statisticHtml = $this->getStatistic($tagStatistic, $messagesBlock, $data);
            }

            $categoryStatistic = $this->registry->registry('smcstylus_import_category_statistic');
            if ($categoryStatistic && $categoryStatistic['has_data']) {
                $statisticHtml = $this->getStatistic($categoryStatistic, $messagesBlock, $data);
            }

            $authorStatistic = $this->registry->registry('smcstylus_import_user_statistic');
            if ($authorStatistic && $authorStatistic['has_data']) {
                $statisticHtml = $this->getStatistic($authorStatistic, $messagesBlock, $data);
            }

            $commentStatistic = $this->registry->registry('smcstylus_import_comment_statistic');
            if ($commentStatistic && $commentStatistic['has_data']) {
                $statisticHtml = $this->getStatistic($commentStatistic, $messagesBlock, $data);
            }


            // What the other blog's records were carrying. A notice, not a
            // refusal: an import from a system nobody here administers is the
            // one place a payload can arrive looking ordinary, and the person
            // who chose to run it is the one who can tell.
            $statisticHtml .= $this->describeFlaggedContent($object, $messagesBlock);
            if ($statisticHtml == '' && $data['behaviour'] == 'update') {
                $statisticHtml = $messagesBlock
                    ->{'addsuccess'}(__('There are no records are updated.'))
                    ->toHtml();
            }

            $result = ['statistic' => $statisticHtml, 'status' => 'ok'];
            mysqli_close($connection);

            return $this->getResponse()->representJson(BlogHelper::jsonEncode($result));
        } else {
            $statisticHtml = $messagesBlock
                ->{'adderror'}(__('Can not make import, please check your table prefix OR import type and try again.'))
                ->toHtml();
            $result        = ['statistic' => $statisticHtml, 'status' => 'ok'];

            return $this->getResponse()->representJson(BlogHelper::jsonEncode($result));
        }
    }
}
