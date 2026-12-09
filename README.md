<div align="center">

<img src="view/base/web/media/images/smcstylus-blog-on-steroids-logo.svg" alt="Blog on Steroids" width="220">

# Blog on Steroids

**A complete, store-aware blog for Magento 2 — posts, authors, comments, votes, product links, widgets, a REST API and importers.**

[![Magento](https://img.shields.io/badge/Magento-2.4.5%20–%202.4.6--p15-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.2-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
[![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)](#features)

[Highlights](#highlights) · [Screenshots](#screenshots) · [Features](#features) · [Install](#install) · [Where things are](#where-things-are) · [Documentation](https://github.com/smcstylus/magento2-blog-on-steroids#readme)

<br>

<a href="media/readme/blog-list.png"><img src="media/readme/blog-list.png" alt="The blog list on the storefront" width="900"></a>

<sub>The blog on a Romanian store view: recent or popular posts, search, categories, archive and tags.</sub>

</div>

---

## Highlights

<table>
<tr>
<td width="33%" valign="top">

### ✍️ Writing
TinyMCE editor, per-post CSS, scheduling, featured images, revision history with preview and
restore, and a recoverable bin.

</td>
<td width="33%" valign="top">

### 🌍 Store-aware
Every page per store view; translation groups link a post's versions across languages; URL keys
may repeat across store views.

</td>
<td width="33%" valign="top">

### 🛍️ Sells products
Link posts to products; *Articles About This Product* lists them on the product page as a list,
thumbnails or a carousel.

</td>
</tr>
<tr>
<td valign="top">

### 💬 Readers
Native or Disqus comments with replies, "was it helpful?" votes, share buttons, view counts that
leave staff out (an admin sign-in marks the browser by itself, on every store domain).

</td>
<td valign="top">

### 📥 Moves in easily
Importers from WordPress, AheadWorks (M1), MageFan and Mageplaza; CSV and JSON export and import
of your own content.

</td>
<td valign="top">

### 🔌 REST API
Closed until switched on, with keys of its own that reach the blog only.

</td>
</tr>
</table>

## Screenshots

Click any screenshot to view it at full size. The storefront shots show a Romanian store view.

<table>
<tr>
<td width="50%" valign="top">

**A post**

<a href="media/readme/blog-post.png"><img src="media/readme/blog-post.png" alt="A blog post on the storefront"></a>

<sub>Content, categories and tags, "was it helpful?" votes and share buttons.</sub>

</td>
<td width="50%" valign="top">

**Products and related posts**

<a href="media/readme/blog-related.png"><img src="media/readme/blog-related.png" alt="Products from the post and related posts"></a>

<sub>The products linked to the post and similar articles, as carousels.</sub>

</td>
</tr>
<tr>
<td valign="top">

**Posts in the admin**

<a href="media/readme/posts-grid.png"><img src="media/readme/posts-grid.png" alt="The posts grid in the admin"></a>

<sub>Counts per store view, content export and import, and the posts grid.</sub>

</td>
<td valign="top">

**Editing a post**

<a href="media/readme/post-edit.png"><img src="media/readme/post-edit.png" alt="The post editor in the admin"></a>

<sub>Content, related products, store views, author, featured image, categories and topics.</sub>

</td>
</tr>
</table>

## Features

- **Writing:** TinyMCE editor, per-post CSS, scheduling (a scheduled post stays hidden until its date, its own page included; an optional cron job shows it in the lists on time), featured images, revision history with preview and restore, a recoverable bin, translation groups linking a post's versions across store views.
- **Structure:** categories in a tree, tags and topics, bulk creation of terms, URL keys that may repeat across store views.
- **Authors:** admin authors and, optionally, customers who write from their account (`My Blog`), with or without approval.
- **Readers:** native or Disqus comments with replies, "was it helpful?" votes (one per reader), share buttons per store view (the phone's share menu, WhatsApp, Facebook, X, Pinterest, LinkedIn, Telegram, email), view counts that leave staff and authors out, popular and related posts.
- **Products:** link posts to products; the *Articles About This Product* widget lists them on the product page as a list, a list with thumbnails or a carousel.
- **Sidebar and widgets:** search with suggestions, recent and popular posts, categories, topics, tags, monthly archive, compare and wishlist boxes, and a posts widget for CMS pages and blocks.
- **XML sitemap:** the blog's home page, its published posts and its categories go into the sitemap Magento generates for each store view, with their own priority and frequency.
- **Data:** CSV and JSON export and import of your own content; importers from WordPress, AheadWorks Blog (Magento 1), MageFan Blog and Mageplaza Better Blog (Magento 2), which report anything executable they find; settings export and import.
- **REST API:** closed until switched on, authenticated with keys of its own that reach the blog only.
- **Languages:** English, Romanian, French, German and Italian.

## Requirements

- Magento Open Source 2.4.5 – 2.4.6-p15
- PHP 8.1 – 8.2
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.8.9 or later

## Install

```bash
composer require smcstylus/module-blog-on-steroids
bin/magento module:enable SMCstylus_MainCore SMCstylus_Blog
bin/magento setup:upgrade
bin/magento setup:di:compile            # production mode
bin/magento setup:static-content:deploy # production mode
bin/magento cache:flush
```

Composer also installs SMCstylus Main Core, which the module needs.

<details>
<summary>Without Composer</summary>

Into `app/code`, then run the `bin/magento` commands above from `module:enable` on:

```bash
mkdir -p app/code/SMCstylus
git clone https://github.com/smcstylus/magento2-main-core.git app/code/SMCstylus/MainCore
git clone https://github.com/smcstylus/magento2-blog-on-steroids.git app/code/SMCstylus/Blog
```

</details>

**Update:** `composer update smcstylus/module-blog-on-steroids`, then `setup:upgrade`, `setup:di:compile` and
`setup:static-content:deploy` (production mode) and `cache:flush`.

## Where things are

- **Admin:** `Content > Blog On Steroids` — posts, the bin, categories, tags, topics, authors, comments, REST API keys, import, and the module's **Help** and **About** pages.
- **Settings:** `Stores > Configuration > SMCstylus > Blog on Steroids`. Most are set per store view.
- **Storefront**, with the default `blog` route and no URL suffix:

| Page | Address |
|---|---|
| All posts | `/blog` |
| A post | `/blog/post/<url-key>` |
| A category, tag, topic or author | `/blog/category/<url-key>`, `/blog/tag/…`, `/blog/topic/…`, `/blog/author/…` |
| A month | `/blog/month/<yyyy-mm>` |
| Every post about a product | `/blog/product/<product url-key>` |
| RSS | `/blog/post/rss` |

The admin **Help** page documents every setting and feature in detail; this file is only the start.

## Links

- Repository: <https://github.com/smcstylus/magento2-blog-on-steroids>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-blog-on-steroids/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-blog-on-steroids>

## License

MIT. See [LICENSE](LICENSE), and [NOTICE](NOTICE) for the parts that come from others.

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
