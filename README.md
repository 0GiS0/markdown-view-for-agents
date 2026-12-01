# return(GiS); Markdown View for AI Agents

![WordPress, in Markdown. # Hello, agents. Made with ♥ by return(GiS);](.wordpress-org/source/wp-markdown-for-agents-banner.png)

[![WordPress.org plugin version](https://img.shields.io/wordpress/plugin/v/returngis-markdown-view-for-ai-agents)](https://wordpress.org/plugins/returngis-markdown-view-for-ai-agents/)
[![Latest GitHub release](https://img.shields.io/github/v/release/0GiS0/markdown-view-for-agents?display_name=tag&label=latest%20release)](https://github.com/0GiS0/markdown-view-for-agents/releases/latest)
[![CI](https://img.shields.io/github/actions/workflow/status/0GiS0/markdown-view-for-agents/ci.yml?branch=main&label=ci)](https://github.com/0GiS0/markdown-view-for-agents/actions/workflows/ci.yml)
[![License: GPL-2.0 or later](https://img.shields.io/badge/license-GPL--2.0%2B-blue)](LICENSE)

Serve WordPress posts and pages as Markdown for AI agents, automation, and readers.
Add `?format=markdown` to a supported URL to receive the content with YAML frontmatter.

**[Install from the WordPress.org Plugin Directory](https://wordpress.org/plugins/returngis-markdown-view-for-ai-agents/)**.

## Installation

1. In WordPress, go to Plugins > Add New Plugin.
2. Search for "return(GiS); Markdown View for AI Agents".
3. Select Install Now, then Activate.

Alternatively, [download the latest GitHub ZIP](https://github.com/0GiS0/markdown-view-for-agents/releases/latest/download/returngis-markdown-view-for-ai-agents.zip)
and install it through Plugins > Add New Plugin > Upload Plugin.

Requires WordPress 5.0 or later and PHP 7.4 or later.

## Access Markdown

Append `?format=markdown` to a published post or page URL. If the URL already
has a query string, append `&format=markdown` instead.

```bash
curl -L 'https://example.com/my-post/?format=markdown'
```

The response uses `text/markdown; charset=utf-8` and includes the
`X-Robots-Tag: noindex` header. It starts with YAML frontmatter:

```markdown
---
title: "My post"
author: "Gisela Torres"
date: "2026-03-08"
url: "https://example.com/my-post/"
---

# My post

Article content in Markdown.
```

Categories and tags are included when present. Common headings, links, images,
lists, code blocks, blockquotes, and tables are converted to Markdown. Output is
cached for one hour and refreshed when the post is updated.

Password-protected posts and pages return HTTP 403 until the visitor supplies the
password through WordPress. Authorized requests use the WordPress password cookie;
protected responses are not cacheable by shared page caches.

The plugin also adds a "View as Markdown" button. Its text, icon, classes, and
position can be changed under Settings > Markdown View; the button can be hidden
without disabling the endpoint.

## Project resources

- [Development and local checks](docs/development.md)
- [Release and WordPress.org asset workflow](docs/releasing.md)
- [WordPress.org readme](readme.txt)
- [GitHub releases](https://github.com/0GiS0/markdown-view-for-agents/releases)
- [License](LICENSE)

Created by [Gisela Torres](https://github.com/0GiS0).
