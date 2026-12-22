# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-22

### Added
- Three icon sets, generated from pinned upstream sources: `material-symbols-outlined` and `material-symbols-filled`
  (Material Symbols, 4,157 glyphs each, Apache-2.0) and `lucide` (Lucide, 2,199 glyphs, ISC).
- `Api\IconSetPoolInterface` (`@api`): the sets by code. Another module adds a set with an item in the pool's `sets`
  argument, or glyphs to a set with an item in that set's `files` argument.
- `Api\SvgIconRendererInterface` (`@api`): a glyph as inline SVG for a server-rendered page, decorative unless labelled.
- `Api\PageGlyphsInterface` (`@api`): the glyphs an area's pages print once for their browser code, declared in `di.xml`
  or by a `Api\GlyphNamesProviderInterface` for names known only at run time.
- `Api\IconCatalogueInterface` (`@api`): the sets a person may choose an icon from, and the icons of a set found by words
  in their names, tags and aliases, a page at a time.
- The generator (`generator/`, Node 22.18 or later) that writes the data from the pinned sources and proves that the
  committed data is what they generate.
- Dictionaries for 26 locales. Most of the rows are machine-translated.
