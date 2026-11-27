# wp-seo-schema-toolkit

A small WordPress plugin with the technical SEO basics, written without any dependencies. Portfolio sample, not tied to a client site, and it makes no ranking claims.

## What it does
- **Structured data (JSON-LD):** one `@graph` with Organization, WebSite and, on posts, Article (author, dates, language). Organization name, logo and profile links come from Settings > SEO Schema Toolkit.
- **Meta description fallback:** uses the excerpt or the first 155 characters of the content when no other plugin sets one.
- **`/llms.txt`:** a plain text summary of the site and its key pages, a format some AI search tools read.
- **robots.txt:** optional allow rules for common search and answer crawlers, plus the core sitemap URL (`/wp-sitemap.xml`).
- Arabic and other RTL content works: output uses UTF-8 and `JSON_UNESCAPED_UNICODE`.

## Install
Copy the folder to `wp-content/plugins/wp-seo-schema-toolkit`, activate it, then open Settings > SEO Schema Toolkit. After activation, visit `/llms.txt` and view the page source of a post to see the JSON-LD. You can test the output with Google's Rich Results Test.

## Status
Written against WordPress 6.x. Not yet run on a live WordPress site, so test it on a staging copy first.
