<?php
/**
 * SMCstylus_Blog
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-blog-on-steroids
 */

declare(strict_types=1);

namespace SMCstylus\Blog\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_Blog';
    }

    public function getIconClass(): string
    {
        return 'ri-article-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smcblog']);
    }

    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcstylus_blog/about/index');
    }

    public function getDocSections(): array
    {
        return [
            [
                'id' => 'start',
                'title' => (string)__('Getting started'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The Blog is managed from `Content > Blog on Steroids`; its configuration is at `Stores > Configuration > SMCstylus > Blog on Steroids`. Select the intended configuration scope before changing a value: Default, Website or one Store View.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Open **General** and enable the Blog for the intended scope.'),
                        (string)__('In **Display**, set the route, optional URL suffix, blog name and storefront links.'),
                        (string)__('Create categories, then create a post and assign its categories, tags, topics, author and store views.'),
                    ]],
                    ['type' => 'warn', 'text' => (string)__('Leave **URL Suffix** empty unless the published URLs are meant to end in `.html`. Changing it changes the public URL of every Blog page for that scope.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('Settings reference'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Most Blog settings are scope-aware. A Store View value overrides its Website or Default value, which lets each language or market use a different route, name, sidebar and storefront behaviour.')],
                    ['type' => 'table', 'head' => [(string)__('Setting'), (string)__('What it controls'), (string)__('Group')], 'rows' => [
                        [(string)__('Enable'), (string)__('Turns Blog storefront routes and links on or off for the selected scope.'), (string)__('General')],
                        [(string)__('Let Customers Become Authors'), (string)__('Yes: customers can ask to become authors, and "My Blog" in My Account lets approved authors write and manage their posts. No: none of it for any customer, approved authors included; the posts they published stay.'), (string)__('General')],
                        [(string)__('Blog URL Key and URL Suffix'), (string)__('The public Blog path and optional ending. Empty suffix means no ending.'), (string)__('Display')],
                        [(string)__('Blog Name and menu links'), (string)__('The configured name used by the breadcrumb and optional top/footer navigation links.'), (string)__('Display')],
                        [(string)__('Blog title and list controls'), (string)__('Show the Blog heading, the complete article-list filter, and its count/first-publication date independently. The filter provides Recent/Popular sorting and the page-size selector.'), (string)__('Display')],
                        [(string)__('RSS icon'), (string)__('Optional feed icon on the post list. It is disabled by default.'), (string)__('Display')],
                        [(string)__('Comments'), (string)__('Optional native or Disqus comments. New posts and the feature are disabled by default.'), (string)__('Comments')],
                        [(string)__('Use the Theme\'s Owl Carousel'), (string)__('Yes when the theme already loads Owl Carousel (Porto does): the blog then loads none of its own Owl files, on any page, and its carousels run on the theme\'s.'), (string)__('Display')],
                        [(string)__('Carousel Library'), (string)__('Owl Carousel by default. SMCstylus Slider when the SMCstylus Slider module is installed and enabled: as many cards as fit the width, no autoplay, the title on the left with the dots and the arrows on its right. Without that module Owl Carousel stays. Its motion settings are under Stores > Configuration > SMCstylus > Slider.'), (string)__('Display')],
                        [(string)__('Show Popular Posts'), (string)__('The most-viewed posts beside the recent ones, by real view counts. Off by default.'), (string)__('Recent and Popular Posts')],
                        [(string)__('Share buttons'), (string)__('One Yes/No per button, one under another, each with its own Use Default/Use Website box, so every store view chooses its own. The Share button opens the phone\'s own share menu (TikTok, Messenger, Instagram and the rest); on a computer it copies the link.'), (string)__('Social Sharing')],
                        [(string)__('Helpful votes'), (string)__('Readers mark a post helpful or not. One vote each: clicking the same button again takes it back, the other one changes it. No customer group chosen means everyone may vote.'), (string)__('Post Details')],
                        [(string)__('Don\'t Count My Views'), (string)__('Signed-in blog authors are never counted. For staff, open the link for each store view in the browser you work in; it marks that browser so its visits stop counting, and the other link counts it again.'), (string)__('Post Details')],
                        [(string)__('Don\'t count views from staff browsers automatically'), (string)__('On by default: signing in to the admin marks that browser, on every store view, as one that does not count post views. Stores under the admin\'s own domain are marked straight away; stores on other domains through a hidden image the admin page loads once per session. Signing out does not undo it.'), (string)__('Post Details')],
                        [(string)__('Articles About a Product'), (string)__('The texts of the Articles About This Product widget, per store view: none yet, the number, and the "see all" link. See **Storefront placement**.'), (string)__('Articles About a Product')],
                        [(string)__('Sidebar cards'), (string)__('Enable each widget and choose whether Categories, Topics and Tags use compact scrolling plus the visible-row limit.'), (string)__('Sidebar')],
                        [(string)__('Show Scheduled Posts On Time'), (string)__('A post with a future publish date stays hidden, its own address included. Yes: a cron job every 5 minutes clears the cache when its time comes, so it appears in the lists right away. No: the job does not run at all.'), (string)__('Scheduled Posts')],
                        [(string)__('XML Sitemap'), (string)__('The blog\'s home page, published posts and categories in Magento\'s XML sitemap, with their own priority and frequency. On by default.'), (string)__('XML Sitemap')],
                        [(string)__('Settings transfer'), (string)__('Export all saved `smcblog` settings or import a JSON snapshot that replaces them at every scope.'), (string)__('Advanced Settings')],
                        [(string)__('Enable Blog REST API'), (string)__('Opens the Blog REST routes. While it is off they answer 404, so a closed API does not announce itself. See **API / REST**.'), (string)__('Advanced Settings')],
                        [(string)__('REST API Keys'), (string)__('A way through to `Content > Blog on Steroids > REST API Keys`, where keys are generated, given an expiry and revoked. Keys are no longer a configuration value.'), (string)__('Advanced Settings')],
                        [(string)__('Restrict API Key to Blog Resources'), (string)__('Keep this on. With it off the key authorises every admin REST resource on the installation, not only the Blog.'), (string)__('Advanced Settings')],
                    ]],
                    ['type' => 'note', 'text' => (string)__('Export a settings snapshot before a broad configuration change. Import is intentionally global: it replaces saved Blog values at Default, Website and Store View scopes in one operation.')],
                ],
            ],
            [
                'id' => 'structure',
                'title' => (string)__('Categories, tags, topics and URL keys'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Use categories for the primary structure, tags for keywords and topics for editorial collections. Categories form a tree; tags and topics are flat lists. The **Posts (n)** tab on any of these records shows its related posts.')],
                    ['type' => 'p', 'text' => (string)__('Use **Add Bulk Categories**, **Add Bulk Tags** or **Add Bulk Topics** above the relevant grid to create up to 100 terms per operation. Comma is the default separator; new lines are also supported. The Original, UPPERCASE, LOWERCASE and title-capitalization buttons always convert the unchanged pasted text. Empty entries are ignored, surrounding spaces are removed, and existing names are skipped only when the same term exists in the current taxonomy and overlaps a selected Store View.')],
                    ['type' => 'p', 'text' => (string)__('Terms are store-aware. The same URL key may be used on different Store Views, for example `royal` in FR and RO. In a given store, an exact store-specific record wins; a Global record is only the fallback when no store-specific record exists.')],
                    ['type' => 'note', 'text' => (string)__('A URL key must still be unique among records that overlap in the same store scope. When a key conflicts there, correct the duplicate rather than relying on a numeric suffix.')],
                ],
            ],
            [
                'id' => 'writing',
                'title' => (string)__('Writing, publishing and restoring posts'),
                'blocks' => [
                    ['type' => 'ol', 'items' => [
                        (string)__('Open `Content > Blog on Steroids > Manage Posts` and choose **Add New**.'),
                        (string)__('Write the body with TinyMCE. Use the separate **Style** field above Content for post-specific CSS; it is rendered after the article content styles.'),
                        (string)__('Set the title, URL key, featured image, SEO fields, status, date, author, terms and store views.'),
                        (string)__('Set **Translation Group ID** when translated posts must be linked as one editorial group.'),
                        (string)__('Publish immediately or schedule a future date. A scheduled post stays hidden until its publish time, its own address included. With **Scheduled Posts > Show Scheduled Posts On Time** on, it appears in the lists within five minutes of that time; otherwise when the page cache next expires.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('Each save records a revision up to the configured history limit. Open the History tab to inspect or restore an earlier revision. Use **Bin** for recoverable removal; restore a post there or empty the Bin only when it is no longer needed.')],
                    ['type' => 'p', 'text' => (string)__('A featured image is optional. If it or a local WYSIWYG image is unavailable, the storefront preserves the intended image frame with the Blog fallback instead of breaking the article layout.')],
                ],
            ],
            [
                'id' => 'storefront',
                'title' => (string)__('Storefront placement and sidebar'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The main post list can show a compact header with the article count and first publication date, Recent/Popular controls and a page-size selector. The Blog title, complete header and count/date text each have an independent Display setting.')],
                    ['type' => 'p', 'text' => (string)__('Use the Blog widget in a CMS page, CMS block or layout position. Insert it from the editor widget picker, or use the directive:')],
                    ['type' => 'code', 'text' => "{{widget type=\"SMCstylus\\Blog\\Block\\Widget\\Posts\"\n        title=\"From the blog\"\n        post_count=\"4\"\n        show_type=\"recent\"\n        category_id=\"7\"\n        template=\"widget/posts.phtml\"}}"],
                    ['type' => 'table', 'head' => [(string)__('Parameter'), (string)__('What it does')], 'rows' => [
                        ['title', (string)__('Heading above the list. Leave empty for no heading.')],
                        ['post_count', (string)__('How many posts to show.')],
                        ['show_type', (string)__('Recent, most viewed or a specific list.')],
                        ['category_id', (string)__('Restrict to one category. Omit for all categories.')],
                        ['template', (string)__('Frontend template. `widget/posts.phtml` is supplied by the module.')],
                    ]],
                    ['type' => 'h3', 'text' => (string)__('Articles about a product')],
                    ['type' => 'p', 'text' => (string)__('The **Articles About This Product** widget shows, on a product page, the published posts that have that product in their **Products** tab. Anywhere else, or when no post has the product, it shows nothing, not even its title.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Open a post, go to its **Products** tab, tick the products the post talks about and save.'),
                        (string)__('Put the widget where it should appear. Under the similar products: in **Content > Widgets > Add Widget**, choose **SMCstylus Blog: Articles About This Product** and the theme, display it on **All Product Types** in the container **Under Similar Products (Blog)**, and set its options. Or in a product tab: in **Tab Manager**, add a tab of type **Text / WYSIWYG** and paste the directive below as its content.'),
                        (string)__('Open the product on the storefront: the posts that have it are listed there.'),
                    ]],
                    ['type' => 'h3', 'text' => (string)__('The block under the similar products, step by step')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Go to `Content > Widgets` and choose **Add Widget**.'),
                        (string)__('**Type**: SMCstylus Blog: Articles About This Product. **Design Theme**: the store\'s theme. Press **Continue**.'),
                        (string)__('**Widget Title** is only its name in the admin. Under **Assign to Store Views**, pick the store views it is for; a store view needs its own widget when its title should read in its own language.'),
                        (string)__('Under **Layout Updates**, **Add Layout Update**: **Display on** All Product Types, **Products** All, **Container** Under Similar Products (Blog).'),
                        (string)__('Under **Widget Options**: the heading in **Title** (empty for none), how many posts, **Display** (List, List with Thumbnails or Carousel), and whether to show the number, the "see all" link and the text when there are none.'),
                        (string)__('Save, then refresh the Page Cache in `System > Cache Management`, and open a product that a post lists.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('The container comes with the Blog, not with the theme, so it exists on any theme. It sits right after the theme\'s similar-products block when that block is named `pattern.related`, and at the end of the product page otherwise.')],
                    ['type' => 'note', 'text' => (string)__('The carousel runs on the theme\'s Owl Carousel when **Use the Theme\'s Owl Carousel** is Yes in **Display**, on the Blog\'s own otherwise, so it works without Porto too.')],
                    ['type' => 'note', 'text' => (string)__('With SMCstylus Slider installed, the switch Blog: Articles about This Product in its settings runs this carousel on it instead, with no autoplay.')],
                    ['type' => 'code', 'text' => "{{widget type=\"SMCstylus\\Blog\\Block\\Widget\\ProductPosts\"\n        title=\"Articles about this product\"\n        post_count=\"3\"\n        display=\"carousel\"\n        articles_count=\"1\"\n        show_all=\"1\"\n        no_article_text=\"0\"}}"],
                    ['type' => 'table', 'head' => [(string)__('Parameter'), (string)__('What it does')], 'rows' => [
                        ['post_count', (string)__('How many posts to list.')],
                        ['display', (string)__('`list`: the titles, one under another. `thumbs`: each title and its description beside a 120x120 image. `carousel`: image and title, like the similar products, the full title on hover.')],
                        ['articles_count', (string)__('1 or yes: the number of posts about the product, e.g. "6 articles about this product".')],
                        ['show_all', (string)__('1 or yes: a link to the page with every post about the product, `/blog/product/<product url key>`.')],
                        ['no_article_text', (string)__('1 or yes: a text when no post is about the product, instead of nothing.')],
                    ]],
                    ['type' => 'note', 'text' => (string)__('The number and the link show only when more than one post is about the product, on one line under the posts, the number first. Their texts, and the one for none, are set per store view under **Articles About a Product**; left at the default they read in the store\'s language.')],
                    ['type' => 'note', 'text' => (string)__('A Tab Manager tab is shown even when the widget inside it has nothing to list. If most products have no posts, the widget under the similar products is the tidier choice, since it disappears on its own.')],
                    ['type' => 'p', 'text' => (string)__('Sidebar widgets are enabled individually in **Sidebar**. Categories, Topics and Tags can use a fixed-height native-scroll card; frontend terms with no published post for the current store are hidden.')],
                    ['type' => 'p', 'text' => (string)__('The **Compare** and **Wishlist** boxes in the sidebar list the products the shopper is comparing or has saved to their wishlist, with a link to the comparison page or the wishlist. They bring a reader who browsed the shop back to the products they were weighing up. Both are off by default.')],
                ],
            ],
            [
                'id' => 'comments',
                'title' => (string)__('RSS and comments'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('RSS and comments are opt-in. Enable the RSS icon in **Display** and enable comments in **Comments** only when the store needs them.')],
                    ['type' => 'table', 'head' => [(string)__('Comment system'), (string)__('What it needs'), (string)__('Moderation')], 'rows' => [
                        [(string)__('Native'), (string)__('No external service.'), (string)__('`Content > Blog on Steroids > Manage Comments`.')],
                        ['Disqus', (string)__('The Disqus unique forum name.'), (string)__('The Disqus dashboard.')],
                    ]],
                ],
            ],
            [
                'id' => 'transfer',
                'title' => (string)__('Import, export and backups'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('There are three separate things here, and they are easy to confuse. **Exporting and re-importing your own content** moves posts between environments. **Importing another blog** reads WordPress, AheadWorks, MageFan or Mageplaza directly out of its database. **Transferring settings** moves the configuration and no content at all.')],

                    ['type' => 'h3', 'text' => (string)__('Your own content, out and back')],
                    ['type' => 'p', 'text' => (string)__('Every grid - Posts, Categories, Tags, Topics - has its own **Export CSV** button, and the Posts grid also offers **Export All** as CSV or JSON. Each of these writes a file the matching Import button reads back, so an export is also a backup you can restore.')],
                    ['type' => 'table', 'head' => [(string)__('Format'), (string)__('What it holds'), (string)__('Use it for')], 'rows' => [
                        [(string)__('CSV per entity'), (string)__('Every column the table has, one record per row.'), (string)__('Editing in a spreadsheet, or moving one kind of record.')],
                        [(string)__('All posts as JSON'), (string)__('Everything CSV holds, plus the post body and the links to tags, topics, categories and products.'), (string)__('A real backup, or moving posts between installations.')],
                    ]],
                    ['type' => 'note', 'text' => (string)__('Use JSON when you want a post to arrive complete. CSV carries the columns of the post table, so what it cannot carry is the relations - which tags, topics, categories and products a post is attached to. Those live in their own tables and only the JSON export writes them.')],
                    ['type' => 'note', 'text' => (string)__('An empty cell in a CSV means "no value", and is stored as such rather than as zero. Importing a file you exported changes nothing about the records already there: that is checked, not assumed.')],

                    ['type' => 'h3', 'text' => (string)__('Importing another blog')],
                    ['type' => 'p', 'text' => (string)__('`Content > Blog on Steroids > Import` reads another blog straight out of its database. The menu entry is hidden unless **Show "Import" menu item** is set to Yes in `Advanced Settings`.')],
                    ['type' => 'table', 'head' => [(string)__('Source'), (string)__('What it copies'), (string)__('Connection')], 'rows' => [
                        [(string)__('WordPress'), (string)__('Posts, tags, categories, authors, comments, and the links between them.'), (string)__('Its own database.')],
                        [(string)__('AheadWorks Blog [Magento 1]'), (string)__('Posts, tags, categories, authors, comments, and the category-to-post links.'), (string)__('Its own database.')],
                        [(string)__('MageFan Blog [Magento 2]'), (string)__('Posts, tags, categories, authors, comments.'), (string)__('Its own database.')],
                        [(string)__('Mageplaza Better Blog [Magento 2]'), (string)__('Authors, posts, tags, **topics**, categories, comments.'), (string)__('This installation\'s own database. No connection details needed - use **Autodetect**.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('For the first three, fill in **Database Host**, **Database Name**, **Database User Name**, **Database Password** and the **Table Prefix** the other blog uses. The database user needs read access only. If the other site is on another machine, its MySQL has to accept a connection from this one, which is usually what fails first.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Take a database backup of **this** installation. Not of the one you are importing from - of this one.'),
                        (string)__('Choose the source and fill in the connection. For Mageplaza, press **Autodetect** instead and let it find the tables.'),
                        (string)__('Choose **Import Behaviour**. See the table below; this is the field that can remove content.'),
                        (string)__('Set **Allow update content on existing URL-key**. Yes overwrites a post that already has that URL key; No creates a second post instead.'),
                        (string)__('Run it, and read the result. It reports how many records of each kind it added, and names any record whose content is worth looking at before the page goes live.'),
                        (string)__('Open a handful of the imported posts on the storefront. Images and links are the parts that need attention.'),
                    ]],
                    ['type' => 'table', 'head' => [(string)__('Import Behaviour'), (string)__('What it does')], 'rows' => [
                        [(string)__('Add / Update'), (string)__('Adds what is new and leaves everything else alone. The safe one, and the one to use unless you know you want another.')],
                        [(string)__('Replace'), (string)__('Removes what a previous import from this same kind of source brought in, then imports again. Posts you wrote here are not touched - only records carrying an import stamp from that source type.')],
                        [(string)__('Delete'), (string)__('Removes what a previous import from this kind of source brought in, and imports nothing. This is how you undo an import that went wrong.')],
                    ]],
                    ['type' => 'warn', 'text' => (string)__('**Replace** and **Delete** match on the kind of source, not on the particular database. If you have imported from two different WordPress sites, running either against one of them removes the records from both. Add / Update is the only behaviour that cannot remove anything.')],
                    ['type' => 'warn', 'text' => (string)__('Run an external import on staging before you run it anywhere that matters. Old posts routinely carry the previous theme\'s markup and absolute links back to the site they came from; WordPress image URLs are rewritten to this installation\'s media folder, but the files themselves still have to be copied across.')],

                    ['type' => 'h3', 'text' => (string)__('What an import tells you about the content')],
                    ['type' => 'p', 'text' => (string)__('Every import - a file you uploaded or another blog\'s database - reads each record before storing it and reports anything in it that can run in a reader\'s browser: a script or iframe loaded from another host, named by host; `eval()`, `atob()`, `new Function()`, `document.cookie`; inline `onerror=`-style handlers; `javascript:` links; a `<base>` tag; a PHP open tag; a long base64 blob; a link hidden inside invisible text.')],
                    ['type' => 'note', 'text' => (string)__('**Nothing is removed or rewritten.** JavaScript you put in a post yourself is legitimate, and a post exported with a script in it imports back exactly as it left. The report exists because an import is the one moment content arrives from a system nobody here administers - a database compromised years ago hands over its payload looking like any other post. The message tells you which records to look at; the judgement is yours.')],
                    ['type' => 'note', 'text' => (string)__('Content cannot cause an SQL injection here. Injection comes from how a query is built, not from what is stored in it, and every query the Blog builds binds its parameters.')],

                    ['type' => 'h3', 'text' => (string)__('Settings, separately')],
                    ['type' => 'p', 'text' => (string)__('`Advanced Settings > Import / Export Settings` downloads every explicitly saved Blog setting, at the default, website and store scopes, as one JSON file. Importing that file **replaces all of them** - it is a migration tool, not a merge. Export before a migration; import only into an environment whose Blog configuration you mean to overwrite.')],
                    ['type' => 'note', 'text' => (string)__('REST API keys are deliberately **not** in the settings export. Only a digest of a key is stored, so an exported key could never be used again - and if it could, stage and live would be accepting the same credential. Generate separate keys in each environment.')],
                ],
            ],
            [
                'id' => 'api',
                'title' => (string)__('API / REST'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The Blog publishes 46 REST routes under `/rest/V1/smcstylus_blog/`. They are closed until you open them, they authenticate with a key of their own rather than an administrator account, and by default that key reaches the Blog and nothing else.')],

                    ['type' => 'h3', 'text' => (string)__('Switching it on')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Open `Stores > Configuration > SMCstylus > Blog on Steroids > Advanced Settings`.'),
                        (string)__('Set **Enable Blog REST API** to Yes. Until you do, every route answers `404` - not `401` - so a closed API does not announce that it exists.'),
                        (string)__('Leave **Restrict API Key to Blog Resources** set to Yes unless you have a reason not to.'),
                        (string)__('Flush the configuration cache.'),
                        (string)__('Go to `Content > Blog on Steroids > REST API Keys` and generate a key. Name it after whatever will use it, and choose how long it should last.'),
                        (string)__('Copy the key from the panel that appears and store it with your other credentials. **It is shown once.** Only a digest of it is kept, so there is nothing left to show you afterwards - the screen can only ever show its first and last few characters, enough to recognise which key is which.'),
                    ]],
                    ['type' => 'warn' , 'text' => (string)__('The key is a credential, not an identifier. Anyone holding it can create, change and delete Blog content. Send it only over HTTPS, keep it out of URLs and front-end code, and treat it the way you would treat an administrator password.')],
                    ['type' => 'note', 'text' => (string)__('Generate one key per thing that calls the API. Then a single integration can be cut off without stopping the others, and the **Last used** column tells you which keys are still in service and which can be retired.')],
                    ['type' => 'note', 'text' => (string)__('**Restrict API Key to Blog Resources** should stay on. With it off, the key authorises every admin REST resource on the installation - customers and orders included - which is what the setting\'s own description means by "full admin access".')],

                    ['type' => 'h3', 'text' => (string)__('Authenticating a request')],
                    ['type' => 'p', 'text' => (string)__('Send the key in an `X-Api-Key` header. No token call, no administrator account and no OAuth handshake is involved.')],
                    ['type' => 'code', 'text' => "curl -s https://example.com/rest/V1/smcstylus_blog/post \\\n  -H 'X-Api-Key: 4eb5…your-key…'"],
                    ['type' => 'table', 'head' => [(string)__('Response'), (string)__('What it means')], 'rows' => [
                        [(string)__('`404` with "no route matches"'), (string)__('**Enable Blog REST API** is off, or the path is wrong. Check the setting first.')],
                        [(string)__('`401` "The consumer isn\'t authorized"'), (string)__('No key, a wrong key, or a Blog key asking for something outside the Blog while the restrict setting is on.')],
                        [(string)__('`400` with a message'), (string)__('The request was understood and refused - a post without a name or author, or one naming a category that does not exist. The message says which.')],
                        [(string)__('`200` with `false`'), (string)__('A delete for an id that does not exist. It is not an error, and nothing was deleted.')],
                    ]],

                    ['type' => 'h3', 'text' => (string)__('Reading')],
                    ['type' => 'p', 'text' => (string)__('Each entity has a plain route that returns everything, a `/view/:id` route for one record, and a `/list` route that takes Magento\'s standard `searchCriteria` and returns the usual `items` / `search_criteria` / `total_count` envelope.')],
                    ['type' => 'code', 'text' => "# every published post\ncurl -s \$BASE/rest/V1/smcstylus_blog/post -H \"X-Api-Key: \$KEY\"\n\n# one post\ncurl -s \$BASE/rest/V1/smcstylus_blog/post/view/12 -H \"X-Api-Key: \$KEY\"\n\n# the second page of ten, newest first\ncurl -s \"\$BASE/rest/V1/smcstylus_blog/post/list\\\n?searchCriteria[pageSize]=10\\\n&searchCriteria[currentPage]=2\\\n&searchCriteria[sortOrders][0][field]=publish_date\\\n&searchCriteria[sortOrders][0][direction]=DESC\" \\\n  -H \"X-Api-Key: \$KEY\"\n\n# posts in one category, by id and by url key\ncurl -s \$BASE/rest/V1/smcstylus_blog/category/post/id/3 -H \"X-Api-Key: \$KEY\"\ncurl -s \$BASE/rest/V1/smcstylus_blog/category/post/key/news -H \"X-Api-Key: \$KEY\"\n\n# the months that have posts, and one month's posts\ncurl -s \$BASE/rest/V1/smcstylus_blog/monthly -H \"X-Api-Key: \$KEY\"\ncurl -s \$BASE/rest/V1/smcstylus_blog/monthly/10/2026 -H \"X-Api-Key: \$KEY\"\n\n# the storefront configuration the Blog is running with\ncurl -s \$BASE/rest/V1/smcstylus_blog/config -H \"X-Api-Key: \$KEY\""],

                    ['type' => 'h3', 'text' => (string)__('Creating, changing and removing')],
                    ['type' => 'p', 'text' => (string)__('Writing uses `/create`, `/update/:id` and `/delete/:id` rather than the bare path. A create returns the stored record, an update returns it as it now stands, and a delete returns `true` or `false`.')],
                    ['type' => 'code', 'text' => "# a post, with two categories and a tag\ncurl -s -X POST \$BASE/rest/V1/smcstylus_blog/post/create \\\n  -H \"X-Api-Key: \$KEY\" -H 'Content-Type: application/json' \\\n  -d '{\n    \"post\": {\n      \"name\": \"Hello\",\n      \"url_key\": \"hello\",\n      \"author_id\": 1,\n      \"post_content\": \"<p>First paragraph.</p>\",\n      \"short_description\": \"A summary.\",\n      \"category_ids\": [2, 3],\n      \"tag_ids\": [7],\n      \"enabled\": 1,\n      \"store_ids\": \"0\"\n    }\n  }'\n\n# change it\ncurl -s -X PUT \$BASE/rest/V1/smcstylus_blog/post/update/12 \\\n  -H \"X-Api-Key: \$KEY\" -H 'Content-Type: application/json' \\\n  -d '{\"post\": {\"name\": \"Hello again\"}}'\n\n# remove it\ncurl -s -X DELETE \$BASE/rest/V1/smcstylus_blog/post/delete/12 -H \"X-Api-Key: \$KEY\"\n\n# a category under another category\ncurl -s -X POST \$BASE/rest/V1/smcstylus_blog/category/create \\\n  -H \"X-Api-Key: \$KEY\" -H 'Content-Type: application/json' \\\n  -d '{\"category\": {\"name\": \"Guides\", \"parent_id\": 2}}'\n\n# a comment on a post\ncurl -s -X POST \$BASE/rest/V1/smcstylus_blog/post/comment/add/12 \\\n  -H \"X-Api-Key: \$KEY\" -H 'Content-Type: application/json' \\\n  -d '{\"commentData\": {\"content\": \"Thanks.\", \"user_name\": \"Ana\", \"user_email\": \"ana@example.com\", \"status\": 2}}'"],
                    ['type' => 'note', 'text' => (string)__('Name a post\'s categories, tags and topics with `category_ids`, `tag_ids` and `topic_ids` - an array of ids, or a comma separated string. Those are the names the API exposes. When you read a post back, the same fields tell you what it is actually attached to.')],
                    ['type' => 'warn', 'text' => (string)__('A post is refused unless it has a name and an `author_id` that exists, and every category, tag and topic it names exists too. An author id is the author\'s own id, which is the same number as the administrator\'s user id for authors created from the admin panel.')],
                    ['type' => 'p', 'text' => (string)__('A created post is disabled unless you say `"enabled": 1`, is visible to every store unless you give `store_ids`, gets `INDEX,FOLLOW` for robots and `empty` for its layout, and is stamped with the current time as its publish date if you do not supply one. A created tag, topic or category is enabled by default; a category with no `parent_id` hangs under the root.')],

                    ['type' => 'h3', 'text' => (string)__('Every route')],
                    ['type' => 'table', 'head' => [(string)__('Method'), (string)__('Route under `/rest/V1/smcstylus_blog`'), (string)__('What it answers')], 'rows' => [
                        ['GET', '`/post`', (string)__('Every published post.')],
                        ['GET', '`/post/list`', (string)__('Posts, by `searchCriteria`.')],
                        ['GET', '`/post/view/:post_id`', (string)__('One post.')],
                        ['GET', '`/post/related/:post_id`', (string)__('The posts related to one post.')],
                        ['GET', '`/post/product/:post_id`', (string)__('The products attached to one post.')],
                        ['GET', '`/post/category/:post_id`', (string)__('The categories one post belongs to.')],
                        ['GET', '`/post/comment/:post_id`', (string)__('The comments on one post.')],
                        ['GET', '`/post/like/:post_id`', (string)__('The likes on one post.')],
                        ['GET', '`/post/author/id/:author_id`', (string)__('Posts by one author, by id.')],
                        ['GET', '`/post/author/name/:author_name`', (string)__('Posts by one author, by name.')],
                        ['GET', '`/post/tag/name/:tag_name`', (string)__('Posts carrying one tag, by name.')],
                        ['POST', '`/post/create`', (string)__('Creates a post.')],
                        ['PUT', '`/post/update/:post_id`', (string)__('Changes a post.')],
                        ['DELETE', '`/post/delete/:post_id`', (string)__('Removes a post.')],
                        ['POST', '`/post/comment/add/:post_id`', (string)__('Adds a comment to a post.')],
                        ['GET', '`/comment`', (string)__('Every comment.')],
                        ['GET', '`/comment/list`', (string)__('Comments, by `searchCriteria`.')],
                        ['GET', '`/comment/view/:commentId`', (string)__('One comment.')],
                        ['GET', '`/category`', (string)__('Every category.')],
                        ['GET', '`/category/list`', (string)__('Categories, by `searchCriteria`.')],
                        ['GET', '`/category/view/:category_id`', (string)__('One category.')],
                        ['GET', '`/category/post/id/:category_id`', (string)__('Posts in one category, by id.')],
                        ['GET', '`/category/post/key/:category_key`', (string)__('Posts in one category, by url key.')],
                        ['POST', '`/category/create`', (string)__('Creates a category.')],
                        ['PUT', '`/category/update/:category_id`', (string)__('Changes a category.')],
                        ['DELETE', '`/category/delete/:category_id`', (string)__('Removes a category and everything below it.')],
                        ['GET', '`/tag`', (string)__('Every tag.')],
                        ['GET', '`/tag/list`', (string)__('Tags, by `searchCriteria`.')],
                        ['GET', '`/tag/view/:tag_id`', (string)__('One tag.')],
                        ['POST', '`/tag/create`', (string)__('Creates a tag.')],
                        ['PUT', '`/tag/update/:tag_id`', (string)__('Changes a tag.')],
                        ['DELETE', '`/tag/delete/:tag_id`', (string)__('Removes a tag.')],
                        ['GET', '`/topic`', (string)__('Every topic.')],
                        ['GET', '`/topic/list`', (string)__('Topics, by `searchCriteria`.')],
                        ['GET', '`/topic/view/:topic_id`', (string)__('One topic.')],
                        ['GET', '`/topic/post/:topicId`', (string)__('Posts under one topic.')],
                        ['POST', '`/topic/create`', (string)__('Creates a topic.')],
                        ['PUT', '`/topic/update/:topic_id`', (string)__('Changes a topic.')],
                        ['DELETE', '`/topic/delete/:topic_id`', (string)__('Removes a topic.')],
                        ['GET', '`/author`', (string)__('Every author.')],
                        ['POST', '`/author/create`', (string)__('Creates an author. A customer may be an author only once.')],
                        ['PUT', '`/author/update/:author_id`', (string)__('Changes an author.')],
                        ['DELETE', '`/author/delete/:author_id`', (string)__('Removes an author.')],
                        ['GET', '`/monthly`', (string)__('The months that have posts.')],
                        ['GET', '`/monthly/:monthly/:year`', (string)__('The posts published in one month.')],
                        ['GET', '`/config`', (string)__('The storefront configuration the Blog is running with.')],
                    ]],

                    ['type' => 'h3', 'text' => (string)__('Looking after the keys')],
                    ['type' => 'p', 'text' => (string)__('Everything below is on `Content > Blog on Steroids > REST API Keys`.')],
                    ['type' => 'table', 'head' => [(string)__('Column'), (string)__('What it tells you')], 'rows' => [
                        [(string)__('Name'), (string)__('What the key is for. Yours to choose, and the only way to tell keys apart.')],
                        [(string)__('Key'), (string)__('Its first and last characters, which is all that can be shown. Enough to match a key you hold against a row here.')],
                        [(string)__('Status'), (string)__('Active, Expired or Revoked. Only an Active key authenticates anything.')],
                        [(string)__('Expires'), (string)__('When it stops working by itself, or Never.')],
                        [(string)__('Last used'), (string)__('When a request last arrived with it. Empty means it has never been used - which is worth asking about.')],
                        [(string)__('Generated'), (string)__('When it was made, and by which administrator.')],
                    ]],
                    ['type' => 'ul', 'items' => [
                        (string)__('**New key** keeps the name and replaces the key. The old one stops working immediately, so change the client in the same maintenance window. The replacement is shown once, like the first one.'),
                        (string)__('**Revoke** stops one key at once and leaves everything else working. The row stays, so you keep the record of what existed and when it was last used.'),
                        (string)__('**Remove record** is only offered for a key that is already revoked. Removing an active key would stop it working with nothing left to say why.'),
                        (string)__('**Expiry** is set when the key is generated: 7, 30, 60, 90 days, a year, a date of your choosing, or never. A key that never expires is a credential that outlives whoever knew about it.'),
                        (string)__('**To close the API entirely**, set **Enable Blog REST API** to No. Every route goes back to `404` at once, whatever key is sent.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('What is stored is a SHA-256 digest of the key and its first and last few characters - never the key. A copy of the database yields nothing a caller could use. A key is read from a header rather than a query string, so it does not reach web-server access logs either.')],
                    ['type' => 'warn', 'text' => (string)__('Do not put the key in a browser, a mobile app or anything else you hand to a user: a credential shipped to a client is a published credential. Call the Blog API from your own server and let your own front end talk to that.')],
                ],
            ],
            [
                'id' => 'trouble',
                'title' => (string)__('Troubleshooting'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Symptom'), (string)__('Cause and fix')], 'rows' => [
                        [(string)__('`/blog` returns 404'), (string)__('Check Blog Enable, Blog URL Key and URL Suffix for the active store scope, then clean configuration and page cache.')],
                        [(string)__('A post is missing'), (string)__('Check status, publish date and store assignment. It may be scheduled, in Bin, disabled or assigned to another store.')],
                        [(string)__('A term opens the wrong page'), (string)__('Check URL key and store assignment. A matching store-specific term takes precedence over the Global fallback.')],
                        [(string)__('A sidebar term is hidden'), (string)__('The frontend hides categories, topics and tags with zero published posts in the current store.')],
                        [(string)__('A just-saved post is not visible'), (string)__('A post save invalidates the Blog full-page cache tag. If another cache or CDN is in front of Magento, purge that layer as well.')],
                        [(string)__('Import or Export is missing'), (string)__('Check **Admin Menu Visibility** and the administrator ACL role.')],
                    ]],
                ],
            ],
        ];
    }
}
