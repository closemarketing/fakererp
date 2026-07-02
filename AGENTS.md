# AGENTS.md

Guidance for AI agents (and humans) extending `fakererp` with a new ERP
connector. `fakererp` is a PHP CLI that seeds ERP systems with realistic,
made-up test data through their public APIs. Every connector must follow
the same shape so the CLI and documentation stay consistent.

## Project layout

```
bin/fakererp                       CLI entry point
src/Console/Application.php        Registers all commands
src/Console/Commands/              One Symfony Console command per action
src/Config/EnvConfig.php           .env loading + interactive prompts for missing values
src/Erp/ErpConnectorInterface.php  Contract every connector implements
src/Erp/<Erp>/                     One folder per ERP (Client, Connector, factories, enums)
src/Support/                       Cross-ERP helpers (e.g. fiscal id generators)
docs/<erp>/<api-version>.md        API reference notes for that connector
tests/                             PHPUnit tests
```

## Checklist for adding a new ERP connector

1. **Document the API first**, in `docs/<erp>/<api-version>.md`: base URL,
   authentication scheme, the exact resources/endpoints you will call, and
   the request/response field names for each. Follow the structure used in
   [`docs/holded/api-v2.md`](docs/holded/api-v2.md). If you could not
   verify a detail against the live reference, say so explicitly instead
   of presenting a guess as fact — a future run against a real account is
   how these get caught.
2. Add a row for the new ERP to the table in [`docs/README.md`](docs/README.md).
3. Create `src/Erp/<Erp>/`:
   - `<Erp>Client.php` — thin HTTP wrapper (auth header, base URL, error
     surfacing). Keep HTTP concerns out of the connector/factories.
   - `<Erp>Connector.php` — implements `ErpConnectorInterface`, orchestrates
     the client + factories, reports progress via the `onProgress` callback.
   - `<Erp>ContactFactory.php`, `<Erp>DocumentFactory.php` (or equivalent) —
     build fake payloads using `fakerphp/faker`.
   - Any enums for controlled vocabularies the ERP exposes (contact types,
     document types, tax rates, etc.).
4. Add one Symfony Console command per action under
   `src/Console/Commands/` (e.g. `<erp>:contacts`, `<erp>:estimates`,
   `<erp>:invoices`, `<erp>:seed`), and register them in
   `src/Console/Application.php`. Reuse `AbstractHoldedCommand`'s pattern
   (extract a shared `Abstract<Erp>Command` if a second ERP is added) for
   resolving counts/config and prompting for missing values.
5. Add `.env` keys to `.env.example` under a `# --- <Erp> ---` section,
   with inline comments on where to obtain credentials.
6. Add PHPUnit tests for: fiscal id / identifier validity if applicable,
   factories producing complete and varied payloads, and the HTTP client
   sending the right method/path/headers/body (mock the HTTP layer, never
   hit a real API in tests).
7. Update `README.md` with the new commands.

## What "types of data" a connector must cover

When generating fake data for an ERP, always account for these
dimensions — they are why a naive "create N contacts" script produces
unrealistic test fixtures:

- **Contacts of different types.** Most ERPs distinguish clients,
  suppliers, leads and other roles. Generate a realistic *mix*, not just
  clients — weight common types higher but include the rest (see
  `HoldedContactType::random()`).
- **Mix of individuals and companies.** Use the ERP's own flag/field for
  this (e.g. Holded's `isperson`), and make sure the generated fiscal id
  matches (a company needs a CIF-equivalent, not a person's ID).
- **Locale-correct, checksum-valid fiscal identifiers.** Never emit random
  digits for a NIF/CIF/VAT number/tax id — implement the real checksum
  algorithm (see `src/Support/SpanishTaxId.php`) so the ERP's own
  validation doesn't reject the record, and so the data looks credible.
  If a new ERP/country needs a different identifier format, add a sibling
  class in `src/Support/`, not a special case inside the ERP connector.
- **Documents reference real contacts.** Estimates/invoices/orders must
  carry a valid `contactId` from a contact that actually exists in that
  run (created moments earlier, or fetched from the account) — never a
  fabricated id.
- **Line items with realistic commercial data.** Units, unit price and
  tax rate should use the country's real tax rates (e.g. Spanish IVA:
  21/10/4/0), not arbitrary numbers.
- **Invented but plausible names.** Use `fakerphp/faker` with the correct
  locale (e.g. `es_ES` for Spain) for people, companies, addresses and
  emails — never real third-party names or data.
- **Everything in English**, except the generated *data itself*, which
  should be locale-appropriate (e.g. Spanish names/addresses for a
  Spanish ERP). Code, comments, docs, commit messages and CLI output must
  be in English.

## Conventions

- PHP 8.1+, `declare(strict_types=1)` in every file, PSR-4 autoloading
  under the `FakeRerp\` namespace.
- No secrets in code or commits — everything sensitive goes through
  `.env` / `EnvConfig`.
- Commands must never hard-fail on a missing setting they can reasonably
  ask for interactively (see `EnvConfig::require()`); only fail outright
  under `--no-interaction` with no default available.
- Keep connectors independent: a bug or outage in one ERP's API must not
  affect another connector's commands.
