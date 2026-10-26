<?php
/**
 * SMCstylus_Blog – Block: shared base for the post form's term pickers.
 *
 * Categories, tags and topics are all chosen on the post form by the same
 * control: a Knockout ui-select with a button and a modal for creating a new
 * term beside it. The three renderers held their own copy of that markup and
 * of the lookup turning submitted ids back into existing records.
 *
 * Both live here now. The markup differs only in the names Knockout binds to,
 * which follow from the term's own slug, so a subclass states its slug and the
 * plural the post form submits under, and nothing else about the control.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Form\Element\Multiselect;
use Magento\Framework\UrlInterface;

/**
 * Class AbstractTermMultiselect
 * @package SMCstylus\Blog\Block\Adminhtml\Post\Edit\Tab\Renderer
 */
abstract class AbstractTermMultiselect extends Multiselect
{
    /**
     * The term's collection factory.
     *
     * @var object
     */
    public $collectionFactory;

    /**
     * @var AuthorizationInterface
     */
    public $authorization;

    /**
     * @var UrlInterface
     */
    protected $_urlBuilder;

    /**
     * The term's own name, as it appears in Knockout scopes and element ids.
     *
     * @return string
     */
    abstract protected function termSlug(): string;

    /**
     * The plural the post form submits this term's ids under.
     *
     * @return string
     */
    abstract protected function termPlural(): string;

    /**
     * The terms the picker offers.
     */
    abstract protected function termOptions(): array;

    /**
     * Hidden from an admin whose role may not manage this term.
     */
    public function getNoDisplay()
    {
        return $this->getData('no_display') || !$this->authorization->isAllowed('SMCstylus_Blog::' . $this->termSlug());
    }

    /**
     * The Knockout components behind the picker: the select, the "New <term>"
     * button, and the slide-in modal that loads the term's own create form.
     * Each renderer used to write this out as a hundred lines of JSON in a
     * PHP string, the translated titles spliced in unescaped.
     *
     * @return string
     */
    public function getAfterElementHtml()
    {
        $slug = $this->termSlug();
        $title = (string)__('New ' . ucfirst($slug));
        $create = 'create_' . $slug;

        $components = [
            'blog' . ucfirst($slug) => [
                'component' => 'uiComponent',
                'children' => [
                    'blog_select_' . $slug => [
                        'component' => 'SMCstylus_Blog/js/components/new-category',
                        'config' => [
                            'filterOptions' => true,
                            'disableLabel' => true,
                            'chipsEnabled' => true,
                            'levelsVisibility' => '1',
                            'elementTmpl' => 'ui/grid/filters/elements/ui-select',
                            'options' => $this->termOptions(),
                            'value' => $this->getValues(),
                            'listens' => [
                                "index={$create}:responseData" => 'setParsed',
                                'newOption' => 'toggleOptionSelected',
                            ],
                            'config' => ['dataScope' => 'blog_select_' . $slug, 'sortOrder' => 10],
                        ],
                    ],
                ],
            ],
            "{$create}_button" => [
                'title' => $title,
                'formElement' => 'container',
                'additionalClasses' => 'admin__field-small',
                'componentType' => 'container',
                'component' => 'Magento_Ui/js/form/components/button',
                'template' => 'ui/form/components/button/container',
                'actions' => [
                    ['targetName' => "{$create}_modal", 'actionName' => 'toggleModal'],
                    ['targetName' => "{$create}_modal.{$create}", 'actionName' => 'render'],
                    ['targetName' => "{$create}_modal.{$create}", 'actionName' => 'resetForm'],
                ],
                'additionalForGroup' => true,
                'provider' => false,
                'source' => 'product_details',
                'displayArea' => 'insideGroup',
            ],
            "{$create}_modal" => [
                'config' => [
                    'isTemplate' => false,
                    'componentType' => 'container',
                    'component' => 'Magento_Ui/js/modal/modal-component',
                    'options' => ['title' => $title, 'type' => 'slide'],
                    'imports' => ['state' => "!index={$create}:responseStatus"],
                ],
                'children' => [
                    $create => [
                        'label' => '',
                        'componentType' => 'container',
                        'component' => 'Magento_Ui/js/form/components/insert-form',
                        'dataScope' => '',
                        'update_url' => $this->_urlBuilder->getUrl('mui/index/render'),
                        'render_url' => $this->_urlBuilder->getUrl(
                            'mui/index/render_handle',
                            ['handle' => "smcstylus_blog_{$slug}_create", 'buttons' => 1]
                        ),
                        'autoRender' => false,
                        'ns' => "blog_new_{$slug}_form",
                        'externalProvider' => "blog_new_{$slug}_form.new_{$slug}_form_data_source",
                        'toolbarContainer' => '${ $.parentName }',
                        'formSubmitType' => 'ajax',
                    ],
                ],
            ],
        ];

        // Term names are data: `<` and `&` go out as \u escapes, so a name
        // holding `</script>` cannot end the script it sits in.
        return '<script type="text/x-magento-init">'
            . json_encode(
                ['*' => ['Magento_Ui/js/core/app' => ['components' => $components]]],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            )
            . '</script>';
    }

    /**
     * The picker, its "new term" button and the modal behind it.
     *
     * @return string
     */
    public function getElementHtml()
    {
        $slug = $this->termSlug();

        $html = '<div class="admin__field-control admin__control-grouped">';
        $html .= sprintf(
            '<div id="blog-%s-select" class="admin__field" data-bind="scope:\'blog%s\'" data-index="index">',
            $slug,
            ucfirst($slug)
        );
        $html .= '<!-- ko foreach: elems() -->';
        $html .= sprintf(
            '<input name="post[%s_ids]" data-bind="value: value" style="display: none"/>',
            $this->termPlural()
        );
        $html .= '<!-- ko template: elementTmpl --><!-- /ko -->';
        $html .= '<!-- /ko -->';
        $html .= '</div>';

        $html .= sprintf(
            '<div class="admin__field admin__field-group-additional admin__field-small"'
            . ' data-bind="scope:\'create_%s_button\'">',
            $slug
        );
        $html .= '<div class="admin__field-control">';
        $html .= '<!-- ko template: elementTmpl --><!-- /ko -->';
        $html .= '</div></div></div>';

        $html .= sprintf(
            '<!-- ko scope: \'create_%s_modal\' --><!-- ko template: getTemplate() --><!-- /ko --><!-- /ko -->',
            $slug
        );

        return $html . $this->getAfterElementHtml();
    }

    /**
     * The submitted ids, narrowed to the terms that actually exist.
     *
     * The value arrives as an array from the form and as a comma-separated
     * string when a post is being duplicated or restored.
     *
     * @return array
     */
    public function getValues()
    {
        $values = $this->getValue();

        if (!is_array($values)) {
            $values = explode(',', (string)$values);
        }

        if (!$values) {
            return [];
        }

        $ids = [];
        foreach ($this->collectionFactory->create()->addIdFilter($values) as $term) {
            $ids[] = $term->getId();
        }

        return $ids;
    }
}
