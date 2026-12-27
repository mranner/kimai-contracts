# Contracts - Kimai plugin

Manages **recurring customer contracts** (hosting, domains, SSL certificates, plugin
licenses) with their invoicing cycle, plus a separate list of **purchased licenses**
with purchase prices. One license can cover many contracts.

- **Storage:** tables `kimai2_contracts` and `kimai2_contracts_licenses`, the Kimai
  tables stay unchanged. A contract optionally references a Kimai customer and a
  license (foreign keys with `ON DELETE SET NULL`). The customer can also be plain
  text (`customer_name`); when a Kimai customer is linked and the text is empty, the
  text is filled with its name, so it survives a deletion of the customer.
- **Due date:** last invoice plus term in months, calculated, not stored.
- **Duplicates:** saving a contract with the same customer, name and comment as an existing one
  shows a warning with "Save anyway"; the API rejects it with `400` unless
  `allowDuplicate` is `true`.
- **UI:** main menu "Contracts" with the contract list (filter by customer, active,
  due date, term, license; Excel export) and the license list. Editing happens in a
  modal like customers and projects.
- **API (JSON):** `/api/contracts` and `/api/contracts/licenses` with `GET` (list,
  filters as in the UI plus `external_id`), `GET /{id}`, `POST`, `PATCH /{id}` and
  `DELETE /{id}`, authenticated with an API token like the core API, documented
  under `/api/doc`. `external_id` (unique) makes an import repeatable.
- **Access:** own permission section "Contracts":

  | Permission | Super-Admin | Admin |
  |---|---|---|
  | `view_contracts`, `edit_contracts`, `delete_contracts` | ✓ | ✓ |
  | `view_contracts_licenses` (incl. purchase prices) | ✓ | ✓ |
  | `edit_contracts_licenses`, `delete_contracts_licenses` | ✓ | - |

- **i18n:** English source strings, German translation in `Resources/translations/`.

## Compatibility

Tested with Kimai **2.78.0**, PHP 8.3, MariaDB 10.11.

## Installation

Clone the plugin to `<kimai>/var/plugins/ContractsBundle/`, then clear the cache and
create the tables:

```sh
cd <kimai>/var/plugins
git clone https://github.com/mranner/kimai-contracts.git ContractsBundle
cd <kimai>
bin/console kimai:reload --env=prod
bin/console kimai:bundle:contracts:install
```

`kimai:update` does not run plugin migrations: after updating the plugin, run
`kimai:bundle:contracts:install` again.

## Development

Enable the pre-commit hook (PHP syntax, XLIFF syntax, translation ids and keys):

```sh
git config core.hooksPath .githooks
```

Translation ids are the first 7 characters of the SHA-1 of the key.

## License

BSD 2-Clause License - see [LICENSE](LICENSE).
