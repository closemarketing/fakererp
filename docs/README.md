# ERP documentation

This folder documents, per ERP, the API surface that `fakererp` relies on
to generate test data. When a new ERP connector is added to the project,
its documentation must be added here as `docs/<erp>/<api-version>.md`,
following the same structure as the existing ones (base URL, auth,
resources used, request/response field reference, and known limits or
caveats).

## Supported ERPs

| ERP | API version | Docs | Status |
|---|---|---|---|
| [Holded](https://www.holded.com) | v2 | [holded/api-v2.md](holded/api-v2.md) | Implemented |

See [`AGENTS.md`](../AGENTS.md) at the repository root for the checklist
to follow when adding a new ERP connector.
