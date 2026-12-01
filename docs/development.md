# Development

The dev container starts a disposable WordPress site at `http://localhost:8080`
with local credentials `admin` / `admin` and database service `db`. Its startup
script installs WordPress if necessary, activates this checkout and the Twenty
Twenty-Three theme, and seeds sample posts and pages. Rebuild the container after
changing `.devcontainer/Dockerfile`.

The shared WordPress root is `/srv/wordpress`. From the workspace container:

```bash
wp plugin list --path=/srv/wordpress
wp option get siteurl --path=/srv/wordpress
wp post list --post_type=post,page --fields=ID,post_type,post_title,post_status --path=/srv/wordpress
```

For a site outside the dev container, clone the source from `wp-content/plugins/`
and activate it from WordPress:

```bash
git clone https://github.com/0GiS0/markdown-view-for-agents.git returngis-markdown-view-for-ai-agents
```

From the repository root, `./package-plugin.sh` creates
`dist/returngis-markdown-view-for-ai-agents.zip`.

## Validation

See [repository validation rules](../AGENTS.md#local-validation) for PHP lint,
Plugin Check, and packaging requirements. If PHP development tools are missing,
install them with `composer install`.

Run the HTTP endpoint regression test only against a **disposable local site**
with this checkout activated. It creates and deletes posts and pages, and its
site URL must be reachable from WP-CLI:

```bash
wp --path=/srv/wordpress eval-file /workspaces/returngis-markdown-view-for-ai-agents/tests/test-markdown-endpoint.php
```

The test covers Markdown, headers, password cookies, and cold/warm caches. Do not
run it against production.

Check shell scripts with the `lint bash` VS Code task or:

```bash
shellcheck .devcontainer/post-start.sh install-git-hooks.sh package-plugin.sh .githooks/pre-commit
```

## Hooks and formatting

The dev container installs the git hooks automatically. Elsewhere, run
`./install-git-hooks.sh`. The pre-commit hook checks staged PHP syntax and runs
PHPCS when installed.

PHP auto-format on save is disabled because Intelephense conflicts with the WPCS
ruleset. Use the `fix php style` VS Code task or
`vendor/bin/phpcbf --standard=phpcs.xml.dist` to apply style fixes.
