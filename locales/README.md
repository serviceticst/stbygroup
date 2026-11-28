# Translation catalogs

English source language, gettext domain `stusersbygroup`. 111 source keys from PHP, Twig and JavaScript. Use Poedit or gettext tools to edit each PO and compile a matching MO (e.g. `msgfmt --check -o pt_BR.mo pt_BR.po`). POT template: `stusersbygroup.pot`.

Available: `pt_BR`, `en_GB`, `en_US`, `es_ES`, `pt_PT`. GLPI selects the catalog based on the user locale. Native translation loader is used; no additional language setting is introduced. User-entered content is not automatically translated.

Check all catalogs with `python3 tests/locales.py` from the plugin root. With a complete GLPI distribution, `php tests/locales.php /path/to/glpi` verifies the native translator with representative labels in every locale.
