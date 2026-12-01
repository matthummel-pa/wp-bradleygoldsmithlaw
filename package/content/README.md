# Content for the staging install

This folder holds the starting content for the site. Its files are **not in git**, because they belong to the client and some photos are licensed stock:

| File | What it is |
| --- | --- |
| `theme-content.json` | Every page, article, attorney bio, category and testimonial from the live site, as the importer reads them. |
| `media/` | The photos, logos and headshots the importer adds to the media library. Only files the site uses. |

`package/build-package.sh` fills this folder from an export of the live site (made by `tools/export-live.py`). If you were given the package as a zip, the two items above are already inside it.

## Without these files

The installer stops with a clear message. The theme still works without content: install it from `theme/` and build the pages in the editor.

## Why they are not committed

The repository is public. The copy and photos are the client's, and the licence on the stock photos does not allow handing them out. To keep them with the code, make the repository private first, or attach the package archive to a private release or storage.
