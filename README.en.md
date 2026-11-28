# ST Users by Group v2.0.0 — GLPI 12

[Português (Brasil)](https://github.com/serviceticst/stbygroup/blob/glpi12/README.md) | **English**

![Release](https://img.shields.io/badge/release-v2.0.0-1769AA) ![GLPI](https://img.shields.io/badge/GLPI-12.x-36527B) ![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4) ![License](https://img.shields.io/badge/license-GPL--3.0--or--later-1B7F4B)

**Select users from a specific group in native GLPI forms.**

Developed by **[Service TIC Technological Solutions](https://servicetic.com.br)**.

[Main project documentation](https://github.com/serviceticst/stbygroup/blob/main/README.en.md)

## About this release

**ST Users by Group v2.0.0** is a plugin designed for GLPI 12 that restricts user selection in native forms to eligible members of a group configured by an administrator.

Integration with GLPI 12 includes native form conditions, destinations and approval steps, with CSRF protection, server-side validation and parameterized queries.

## Release highlights

- Identifier and directory: `stusersbygroup`.
- PHP namespace: `GlpiPlugin\Stusersbygroup`.
- Question type for selecting a single user from the allowed group, with search and eligibility validation.
- Integration with native form conditions, destinations and approval steps.
- Access, entity and profile controls and CSRF protection, with server-side validation.
- Support for cloning, importing and exporting forms with the registered question type.
- Internationalization with 115 translation keys across five compiled Gettext catalogs.
- CLI diagnostics.
- No core modifications, new database tables or additional external dependencies.

## Compatibility

| Requirement | Version |
| --- | --- |
| Plugin | **2.0.0** |
| GLPI | **12.x stable** |
| Range | From 12.0.0 up to but not including 13.0.0 |
| Technical reference | 12.0.2 |
| Minimum PHP for the plugin | 8.3+ |
| Directory | `stusersbygroup` |
| License | GPL-3.0-or-later |

Also observe GLPI's own requirements. The contract checker may block incompatible versions. This package must not be installed on the other GLPI generation.

## Languages

| Language | Locale |
| --- | --- |
| Brazilian Portuguese | `pt_BR` |
| English | `en_GB`, `en_US` |
| Spanish | `es_ES` |
| European Portuguese | `pt_PT` |

The `.po` and `.mo` files are included. The language follows the user's GLPI preferences. Group names and administrator-defined form text are not translated automatically, and plugin administration may display metadata stored by the core.

## Download and installation

Download **`stusersbygroup-glpi12-v2.0.0.zip`** from the files attached to this release (Assets).

1. Extract the ZIP into the configured GLPI plugins directory. In Docker environments, use the corresponding persistent volume.
2. Ensure the `stusersbygroup` folder is directly inside the plugins directory and is readable by the service account.
3. Go to **Setup > Plugins**, then install and enable ST Users by Group.
4. From the actual GLPI root directory, run the following commands as the service account:

   ```bash
   php bin/console cache:clear
   php bin/console plugins:stusersbygroup:diagnose --json
   ```

5. Under **Administration > Forms**, add a **User from a group** question, select the allowed group and configure conditions and approval steps where applicable. Test the form in the service catalog.

See `INSTALL.md` inside the ZIP for further details. For existing installations, create a backup before updating and review the package documentation.

## Security and validation

37 PHP files passed syntax checks, along with 45 local logic checks, 6 simulated JavaScript checks, 9 version policy tests and 5 MO catalogs. An additional 128 isolated checks using the actual GLPI 12.0.2 code also passed, without database queries.

Local and simulated checks are not equivalent to full production functional testing. Web installation, approval workflows and all four languages in real sessions must undergo acceptance testing before deployment. See `TESTING.md`, `SECURITY.md` and `COMPATIBILITY.md` inside the package for results and limitations.

## Release files

- `stusersbygroup-glpi12-v2.0.0.zip` — complete plugin, translations and documentation.
- `MANIFEST.sha256` — file integrity manifest, included in the ZIP.
- `LICENSE` — GPL v3 or later, included in the ZIP.

To report bugs, use the repository's **Issues** section, when enabled, providing versions, reproduction steps and sanitized logs.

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

[![Service TIC](https://github.com/user-attachments/assets/17192a13-f0b6-4531-add0-99c7f46c24b0)](https://servicetic.com.br/links/)
