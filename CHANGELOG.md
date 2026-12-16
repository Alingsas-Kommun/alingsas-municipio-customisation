# Changelog

All notable changes to this plugin are documented in this file, based on the project's git history.
Format loosely follows [Keep a Changelog](https://keepachangelog.com/).

## [Unreleased]

## [1.3.1] - 2026-12-16

### Fixed

- Uploading a large-format PDF (a plan drawing or map of several metres) no longer produces a gigantic preview JPG in the media library. WordPress renders the first page at a fixed 128 dpi, which gave images of tens of thousands of pixels that could not be turned into thumbnails within the memory limit. The preview is now rendered at a resolution derived from the page size, so its longest side is at most 2560 px (filter `alingsas/pdf_preview_max_side`). Ordinary PDFs are unaffected, and existing previews are not changed; regenerate them with `wp media regenerate <attachment id>`.

## [1.3.0] - 2026-12-15

### Added

- Modularity module **Inläggslista** (`mod-posts-list`) backed by Municipio's native `municipio/posts-list-block`, so editors can place schema-backed event, job, and post lists on classic Modularity pages without using Gutenberg. Settings map 1:1 to the block, keep async filtering, search, taxonomy facets, pagination, and per-module anchor isolation, and load designs, date formats, meta keys, taxonomies, and schema presets (such as `Event` → `schema` / `startDate` / `asc`) dynamically from Municipio at runtime.
- Admin drift warning on the **Inläggslista** edit screen when a future Municipio update adds or removes attributes on `municipio/posts-list-block`.

### Changed

- Nginx page-cache purging (`ModuleCachePurge`) also purges published pages that embed an **Inläggslista** (`mod-posts-list`) module for a changed or synced post type.

## [1.2.8] - 2026-12-14

### Fixed

- Blockquotes show their quote icon again, in the primary green. Styleguide 3.x draws the icon as a CSS mask pointing at an SVG that 404s in Municipio's build, so the plugin now ships its own inline icon.
- Blockquote text keeps the plain text colour with no background. Styleguide 3.x colours every child element and adds a right margin and border radius.

## [1.2.7] - 2026-12-09

### Changed

- The same header item can use one margin on mobile and another on desktop. Mobile applies below 1248px. Desktop applies from 1248px. No margin, left, right, and both all follow the size you set them on.
- The collapsible search button uses the same tight horizontal padding as the other header buttons.

## [1.2.6] - 2026-12-09

### Changed

- The mobile menu button keeps the Meny label. It was hidden below 500px.
- Header item spacing follows the customizer margin. No margin is tight, and left, right, and both add the theme's 16px utility. The flexible header's fixed gap and the header buttons' horizontal padding no longer sit on top of that.

### Fixed

- The search modal close button is white. Stäng and the cross inherited the green alpha contrast colour.

## [1.2.5] - 2026-12-08

### Changed

- Notice colours follow the customiser. Warning and danger notices no longer use hardcoded orange and red.

### Fixed

- The card chevron lines up with the first line of the title. A fixed top margin left it in the gap above the glyphs.
- The link under a notice is left-aligned. Styleguide v3 nests the below-layout rules so they never match the notice, and the actions stayed on the right.
- Video thumbnails show behind the GDPR acceptance box. The opaque surface colour override now only applies to non-video acceptance boxes, so the video box keeps Municipio's default overlay.
- Files-list modules show the real file size instead of 0 B. Municipio only formats a float, and ACF stores the size as an integer.
- Recommend modules show the Rek.ai filters (current page, URL level, include and exclude pages). The RekAI field group is still marked hidden in modularity-recommend.

## [1.2.4] - 2026-11-26

### Fixed

- The header collapsible search button uses the same green as the other header buttons.
- Search result cards load their component CSS. Typesense prints the cards inside a template, so the styleguide never saw them on the page.
- On a narrow screen the search modal field and submit button are full pills with space between them. The joined desktop layout is unchanged.

## [1.2.3] - 2026-11-25

### Fixed

- Lediga jobb pages render when a job has no ethics policy. Municipio 7.67 passes null to wpautop. The shim can go once Municipio is 7.76.23 or newer.

## [1.2.2] - 2026-11-24

### Changed

- The right sidebar is no longer forced active on single event pages. It only shows there when it holds modules.

## [1.2.1] - 2026-11-24

### Changed

- Event pagination uses a filled black button for the current page and a black outline for the other pages. The start page keeps its existing buttons.

### Fixed

- The event archive search field says "Sök evenemang", and the category filter lists event keywords under "Kategorier". The archive was still reading the old `event_categories` taxonomy and WordPress' "Search Posts" label.
- Drawer menu chevrons are black. The white contrast on the green header was also painting the toggle icon. The close button is unchanged.
- The Event component keeps working on Municipio 7.67. Component Library now requires a PHP config, and the old Material icon, menu wrapper class and button colour token are gone. The gallery lightbox size override is removed; Component Library 5.43.2 paints the picture itself.
- Logged-in pages no longer leave a gap under the admin bar or pull the breadcrumb over the header. The theme offset the sticky header by 32px even though the header stays in normal flow, and WordPress already clears the admin bar.
- The footer's white quick-link band goes edge to edge again. Styleguide v3 padded the footer wrapper, which left gray gutters beside the links on pages.
- Recommend buttons above the article use production's 32px side padding, so the long links wrap onto their own row again.
- Menu listings show the icon stored on the menu item beside the heading again. Municipio 7 draws `arrow_forward` after the title instead. The "Visa alla" dropdown stays.
- Pages that list a post type through a Posts module, such as Driftinformation, are purged from the Nginx page cache when a post of that type is published, updated, unpublished, trashed or deleted. Nginx Helper only purged the post itself and real archives, so new posts could stay hidden from the list until the cache expired. Posts modules inserted as blocks or shortcodes are not covered.

## [1.2.0] - 2026-11-11

### Added

- Manual Input modules can be shown as a Splide slider (same `@slider` component as Posts). Enable **Visa som slider** in the module settings; column count controls how many slides are visible. Card display only.
- Manual Input setting **Centrera allt textinnehåll** centers card heading, body text and button.
- Manual Input slider follows the page theme. On themed pages, the read-more button, the slider arrows and the active page dot use the theme's button colours (**Knappar** tab).

### Changed

- Manual Input settings **Visa som slider**, **Centrera allt textinnehåll** and **Dölj pil-ikon i rubrik** only show while **Visa som** is Card, and only take effect for Card.
- Manual Input slider cards sit the read-more button closer to the text. The footer's top padding and the last paragraph's bottom margin are removed.
- The WYSIWYG **Knapp** dialog is replaced with a native TinyMCE dialog. It offers only **Mörkgrön** and **Ljusgrön**, and its preview uses the site's design tokens. Municipio 6's dialog showed styleguide defaults and a grey "default" option. The inserted markup is unchanged.
- WYSIWYG buttons in the editor show the brand colours and pill shape. The editor iframe doesn't load Municipio's design tokens, so primary buttons used to show as near-black.

### Fixed

- Modularity modules inserted as Gutenberg blocks (e.g. on the one-page template) follow särprofiler like widget-area modules. Card headers use the page theme, and Manual Input and Posts get the content-area styling. Recommend blocks look like the button row above the article: pill buttons in the theme's button colours (**Knappar** tab), brand green without a theme. Blocks also get the module classes added through `Modularity/Display/BeforeModule::classes`, such as Manual Input slider/search/arrow and Inlay list appearance, plus the Manual Input search form. Modularity only runs that filter for widget modules. Background stripes in a custom colour or a theme colour, and the custom module anchor, now work on blocks too. They hang off the before/after-module filters, which blocks also skip.
- Recommend modules in the content area under the article keep the column gap. The no-margin option was pulling them flush against neighbouring modules. The button row above the article is unchanged.
- Inlay list links are black on every colour profile. External-link buttons keep their profile colours. The external-links heading is black as well, including on profiles that set a white heading.
- Manual Input headings keep production's 24px space under the title. Municipio 6's `u-margin--0` on the module title had closed that gap.
- Breadcrumbs on wide screens use production's 32px vertical margin again. The wide-screen container margin had been zeroed, leaving 16px.
- On narrow screens, the gap between the top content buttons and the page title matches the pre-migration spacing. The -15px prediction-mount pull stays from 56em up, where the column gap is larger.
- Customer feedback bar no longer sits under footer details on regular pages. The page footer is pulled up 48px; that offset is skipped when `#customer-feedback` is present.
- Gallery lightbox images are visible again. Municipio's gallery modal sizes the figure with `fit-content` while the injected image uses `max-width: 100%`, which collapsed the picture to 0×0 (the request still showed in Network). Override gives the image a viewport-relative max size and writes intrinsic width/height after load.
- Inlay list uses the page profile again. Styleguide v3 paints collection links with `--c-collection--color--surface-contrast` on the anchor, which beat the colour set on `.c-collection__content`. Header uses the page theme, list links use the profile link colour, and the button stripe uses the external-links colours.
- Manual Input **Betona första inlägget** (Card display) uses white heading and body text on the large first block so it stays readable on the image. Styleguide v3 paints that block from `--color--alpha`, which was no longer a dark overlay.
- Search hit badges use the same corner radius as mark highlights (`0.15em`). Typesense’s unlayered token lost to cascade order, and Styleguide v3 then zeros radius on every `.c-group` child (`border-radius: 0 !important` in `@layer components`), which also beats unlayered `!important`.
- Särprofilens färger på knappar, kort och fält målas solida igen. Styleguide v3 `color-mix` tintade dem, och knapp-tokens sattes för högt upp i kaskaden. Outlined hero-knappar använder bakgrundsfärgen (inte textkontrasten) så att svart/vitt i inställningarna inte byter plats.
- Posts modules saved with the legacy `items` display (Driftinformation, Digital anslagstavla) render as Card again on Municipio 7; the theme now rejects that slug and fell back to List, dropping dates, excerpts and the "Anslaget/Arkiveras" labels.
- Heading scale matches production: the Municipio 6 Kirki sizes (h1 38px, h2 24px, h3 18.72px, h4–h6 16px) with the old `clamp(min, 3vw, max)` fluid step are set through the Styleguide `--c-typography--h*-font-size` tokens instead of the v3 1.25 modular scale, and h2/h3 keep medium weight and body line-height. Drops the global `--font-size-700` override. Sidebar text-module, footer and noticeboard headings reference the same heading tokens; menu-module headings follow the label class now that Modularity renders them as h4.
- List bullets no longer fall back to Helsingborg red after the Municipio design-token rename (`--color-primary` → `--color--primary`).
- Reduced the gap between breadcrumbs and the page title (extra `nav-helper` margins, and empty Recommend modules still occupying space).
- Content links are green again (`#236151`) in article body, text modules, split/two-column segment text and Gutenberg columns only; new Municipio `color-mix` link styles were rendering them gray. Design-module anchors (cards, collections, nav, menu module) keep their own colours.
## [1.1.2] - 2026-11-03

### Added

- Iframes from `mediaflow.com` and any of its subdomains now survive kses filtering, so users without `unfiltered_html` (everyone but super admins) can save Mediaflow video embeds. Iframes from other hosts are still removed.

## [1.1.1] - 2026-10-14

### Changed

- Moved `DriftInformationDatePostObject` from `src/Decorators/` to `includes/decorators/` next to the other decorator and removed the now-redundant manual `require_once` fallbacks. No functional change.

## [1.1.0] - 2026-10-14

### Added

- Theme setting "Manual input → Buttons" (Utseende → Alingsås) controlling the button colors of all buttons in the Manual input module, including Segment buttons. Themes that don't set it keep the current button colors.

### Changed

- Driftinformation posts now show "Publicerad <date>, uppdaterad <date>" as their date (next to the date icon, e.g. on cards in the Posts module) instead of the published date and time; only the published date if never updated afterwards. The dates are shown on separate lines with bold labels ("**Publicerad:** …" / "**Uppdaterad:** …").

## [1.0.6] - 2026-08-17

### Fixed

- Article content tables' horizontal-scroll fix is now scoped to narrow viewports only; it was previously also overriding desktop table layout.

## [1.0.5] - 2026-08-11

### Fixed

- Recommend module preload buttons no longer stay stuck showing "loading" when analytics cookies are declined (they were waiting on a RekAI script blocked by cookie consent).
- Article content tables no longer squeeze their columns into an unreadable wrap on narrow screens; they scroll horizontally instead, with a fade hinting there's more to scroll.

## [1.0.4] - 2026-08-11

### Fixed

- Event that runs 00:00–23:59 is now displayed as "All day"; links to the proper instance of a recurring event.
- Removed empty event categories from the filter list.

## [1.0.3] - 2026-08-10

### Fixed

- Orphaned page filter no longer hides menu category headers.
- Search page heading styling now applies regardless of which WordPress search engine is active.

### Added

- Extra Typesense metadata for Worddown export.

### Changed

- Fixes for search appearance.
- Removed admin styles.
- Removed shadow on manual input icon.

## [1.0.2] - 2026-06-19

### Fixed

- Publish the Vite manifest in `dist`.

### Changed

- Docs: use unprefixed release tags.

## [1.0.1] - 2026-06-19

### Changed

- Loosened the `symfony/http-client` version constraint so it no longer requires a specific version.

## [1.0.0] - 2026-06-19

### Changed

- Site search is now provided by the `considbrs-webdev/typesense-search` plugin instead of this plugin's own
  search template; the custom search template was removed.
- Tweaks to work properly with the Typesense search plugin.
- Horizontal layout for the card heading container in manual input styles.

### Added

- `considbrs-webdev/typesense-search` included as a Composer dependency.
- Admin list columns (meeting date, archived date) for Announcements.
