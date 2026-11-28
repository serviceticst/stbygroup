# ST Users by Group

[Português (Brasil)](https://github.com/serviceticst/stbygroup/blob/main/README.md) | **English**

![GLPI](https://img.shields.io/badge/GLPI-11%20%7C%2012-36527B) ![GLPI 11](https://img.shields.io/badge/GLPI%2011-v1.0.0-1769AA) ![GLPI 12](https://img.shields.io/badge/GLPI%2012-v2.0.0-1769AA) ![License](https://img.shields.io/badge/license-GPL--3.0--or--later-1B7F4B) ![Languages](https://img.shields.io/badge/languages-4-555555)

**Group-based user selection in native GLPI forms.**

Developed by **[Service TIC Soluções Tecnológicas](https://servicetic.com.br)**.

## About the plugin

**ST Users by Group** adds a question type to native GLPI forms that restricts user selection to eligible direct members of a group configured by an administrator.

The answer can be used in form conditions and in the configuration of native destinations and approval steps. This makes it possible to create service workflows in which requesters select, for example, a manager or responsible person from a predefined list of authorized users, without exposing every user in the platform.

## Features

- **User from a group** question type integrated into the native form editor.
- Configurable allowed group for each question, with an option to make the question mandatory.
- Single-user selection and search by first name, last name, login and email, subject to eligibility and access criteria.
- Use of answers in native GLPI conditions and approval steps, including ticket destination configuration.
- Server-side validation of group membership and applicable access controls.
- Support for cloning, exporting and importing forms that use the same registered question type.
- Command-line diagnostics and plugin event logging.
- Native Gettext translations, with no separate language settings.
- Installation without core modifications, new database tables or additional external dependencies.

## Which version should I install?

| GLPI | Plugin | Minimum PHP for the plugin | ZIP file | Technical reference |
| --- | --- | --- | --- | --- |
| 11.x stable | **1.0.0** | 8.2 | `stusersbygroup-glpi11-v1.0.0.zip` | 11.0.13 |
| 12.x stable | **2.0.0** | 8.3 | `stusersbygroup-glpi12-v2.0.0.zip` | 12.0.2 |

Release documentation: [GLPI 11 — v1.0.0](./README-release-glpi11-v1.0.0.en.md) · [GLPI 12 — v2.0.0](./README-release-glpi12-v2.0.0.en.md).

Download the corresponding file from the **Releases** section of this repository. Also observe the PHP and extension requirements of your own GLPI version.

The distributions are independent and share the `stusersbygroup` identifier. Do not mix their files or attempt to install them side by side in the same instance. The plugin compatibility checker may block a core version whose contracts have changed; listing a GLPI major version does not certify all its future releases.

## Languages

| Language | Locale | Question type label |
| --- | --- | --- |
| Brazilian Portuguese | `pt_BR` | Usuário de um grupo |
| English | `en_GB` / `en_US` | User from a group |
| Spanish | `es_ES` | Usuario de un grupo |
| European Portuguese | `pt_PT` | Utilizador de um grupo |

GLPI loads the `.mo` catalogs according to the user's language preference; the source `.po` files are also provided. Administrator-defined content, such as group names and question text, is not translated automatically. The name displayed in plugin administration may reflect metadata stored or cached by the GLPI core.

## Installation

> [!IMPORTANT]
> If you already use `stusuariosgrupo`, read the **Migrating from the previous plugin identity** section before installing or replacing files.

1. Verify the GLPI major version, PHP version and environment requirements.
2. Download the correct ZIP from **Releases** and extract it into the configured GLPI plugins directory.
3. Ensure there is exactly one `stusersbygroup/` directory directly inside that directory, without an extra parent folder. The service account must be able to read the files.
4. Go to **Setup > Plugins**, then install and enable ST Users by Group.
5. From the actual GLPI root directory, run the following commands as the service account:

   ```bash
   php bin/console cache:clear
   php bin/console plugins:stusersbygroup:diagnose --json
   ```

In Docker environments, extract the files into the corresponding persistent plugins volume. Do not use `chmod 777`. See `INSTALL.md` inside the ZIP for complete instructions.

## Usage

1. Create or verify the group and its members in GLPI.
2. Open **Administration > Forms** and create or edit a form.
3. Add a **User from a group** question and select the allowed group.
4. Configure whether the question is mandatory and, if needed, use its answer in conditions or destination approval steps.
5. Save the form and test it in the service catalog with a user representative of the intended access profile.
6. Verify that only eligible users appear and that the destination and approval workflow run as configured.

## Migrating from the previous plugin identity

ST Users by Group replaces the previous `stusuariosgrupo` identity. Changing the directory and namespace is not a simple folder-replacement upgrade.

> [!WARNING]
> Do not uninstall the old plugin or open/save dependent forms during the transition. Create a restorable backup, validate the procedure on a copy of the database and follow the entire `UPGRADE.md` document for the appropriate distribution. Migrating the plugin identifier is not a GLPI core upgrade procedure.

The new plugin provides an explicit migration procedure with a dry run, a plan and controlled rollback. The following dry run only reads the database and must be performed after the preparation described in `UPGRADE.md`:

```bash
php bin/console plugins:stusersbygroup:migrate-identity --dry-run
```

The procedure is designed to preserve IDs, settings, conditions, destinations, approvals and historical values while updating question type references and answer metadata. Applying the migration requires maintenance mode, a backup, isolation of external database writers and a previously reviewed plan. No automatic migration takes place during installation. Re-export forms after migration.

## Security and privacy

The plugin uses server-side validation, GLPI authentication and CSRF mechanisms, entity and profile restrictions, group membership checks and compatibility checks. On GLPI 12, it retains the URL generation and parameterized query construction fixes from the previous codebase. See `SECURITY.md` for details and security limitations.

## Validation and support

Both packages passed syntax, local logic, language catalog and simulated migration checks. The GLPI 12 edition also passed isolated checks using the actual 12.0.2 distribution, without executing SQL against the user's database. The previous 2.0.2 codebase was confirmed to work in a staging environment; this does not automatically certify the renamed plugin.

Full acceptance testing of the new distributions—including browser and database tests, approval workflows and migration—is still recommended before production deployment. Results and limitations are documented in `TESTING.md` inside each package.

To report problems, use the repository's **Issues** section, when enabled, providing the GLPI, PHP and plugin versions, expected behavior and reproduction steps. Remove credentials, tokens and personal data from logs and screenshots.

## Included documentation

Each ZIP includes `INSTALL.md`, `UPGRADE.md`, `CHANGELOG.md`, `COMPATIBILITY.md`, `SECURITY.md`, `ARCHITECTURE.md`, `TESTING.md`, the license and the `MANIFEST.sha256` integrity manifest.

## License and authorship

Distributed under the **GNU General Public License v3.0 or later (GPL-3.0-or-later)**. See the `LICENSE` file included in the package.

***

### Developed by: Service TIC Technological Solutions

- [![Email](https://img.icons8.com/ios-filled/16/ffffff/mail.png)](mailto:contato@servicetic.com.br) **Email**: [contato@servicetic.com.br](mailto:contato@servicetic.com.br)
- [![Website](https://img.icons8.com/ios-filled/16/ffffff/domain.png)](http://www.servicetic.com.br) **Website**: [www.servicetic.com.br](http://www.servicetic.com.br)
- [![LinkedIn](https://img.icons8.com/ios-filled/16/ffffff/linkedin-circled.png)](https://www.linkedin.com/company/serviceticst) **LinkedIn**: [@serviceticst](https://www.linkedin.com/company/serviceticst)
- [![Instagram](https://img.icons8.com/ios-filled/16/ffffff/instagram-new.png)](https://www.instagram.com/serviceticst) **Instagram**: [@serviceticst](https://www.instagram.com/serviceticst)
- [![Facebook](https://img.icons8.com/ios-filled/16/ffffff/facebook-new.png)](https://www.facebook.com/serviceticst) **Facebook**: [@serviceticst](https://www.facebook.com/serviceticst)
- [![X](https://img.icons8.com/ios-filled/16/ffffff/x.png)](https://x.com/serviceticst) **X (Twitter)**: [@serviceticst](https://x.com/serviceticst)
- [![YouTube](https://img.icons8.com/ios-filled/16/ffffff/youtube-squared.png)](https://youtube.com/c/serviceticst) **YouTube**: [@serviceticst](https://youtube.com/c/serviceticst)
- [![WhatsApp](https://img.icons8.com/ios-filled/16/ffffff/whatsapp.png)](https://whatsapp.com/channel/0029VaAkV3P59PwXAiDepu3N) **WhatsApp Channel**: [Join our channel](https://whatsapp.com/channel/0029VaAkV3P59PwXAiDepu3N)

[![Service TIC Technological Solutions](https://github.com/user-attachments/assets/17192a13-f0b6-4531-add0-99c7f46c24b0)](https://servicetic.com.br/links/)
